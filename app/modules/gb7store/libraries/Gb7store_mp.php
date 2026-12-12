<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * GB7 STORE — Cliente da API do Mercado Pago (cURL direto, mesmo padrão
 * do gateway existente em app/modules/checkout/controllers/mercadopago.php).
 *
 * - Criação de cobrança Pix (POST /v1/payments).
 * - Consulta de pagamento (GET /v1/payments/{id}).
 * - Validação da assinatura x-signature do webhook (HMAC-SHA256).
 *
 * O Access Token NUNCA aparece em logs ou mensagens de erro.
 */
class Gb7store_mp
{
    private $access_token;
    private $webhook_secret;
    public $last_error = '';

    public function __construct($access_token = '', $webhook_secret = '')
    {
        $this->access_token = (string)$access_token;
        $this->webhook_secret = (string)$webhook_secret;
    }

    public function has_token()
    {
        return $this->access_token !== '';
    }

    /**
     * Cria uma cobrança Pix.
     * O Mercado Pago exige o e-mail do pagador (payer.email) — sem ele a
     * API devolve 400 "payer_cannot_be_nil". O bot pede o e-mail ao
     * comprador antes de gerar o Pix.
     * Retorna o objeto do pagamento (stdClass) ou null em caso de erro
     * (detalhe em $this->last_error, sem o token).
     */
    public function create_pix_payment($amount, $description, $external_reference, $notification_url, $payer_email = '', $idempotency_key = null, $statement_descriptor = null)
    {
        $this->last_error = '';
        if ($this->access_token === '') {
            $this->last_error = 'Access Token do Mercado Pago vazio';
            return null;
        }
        if (trim($payer_email) === '' || filter_var(trim($payer_email), FILTER_VALIDATE_EMAIL) === false) {
            $this->last_error = 'E-mail do pagador inválido';
            return null;
        }

        // Chave de idempotência determinística (ex.: o bot SMM passa
        // 'smmbot_<ledger_id>'): um retry não cria um segundo pagamento.
        // Sem ela, mantém o comportamento atual (uniqid).
        if ($idempotency_key === null || trim((string)$idempotency_key) === '') {
            $idempotency_key = uniqid('gb7store_', true);
        }

        $payload = array(
            'transaction_amount' => (float)$amount,
            'payment_method_id'  => 'pix',
            'external_reference' => $external_reference,
            'notification_url'   => $notification_url,
            'description'        => $description,
            'payer'              => array('email' => trim($payer_email)),
        );
        if ($statement_descriptor !== null && trim((string)$statement_descriptor) !== '') {
            $payload['statement_descriptor'] = trim((string)$statement_descriptor);
        }

        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => 'https://api.mercadopago.com/v1/payments',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->access_token,
                'X-Idempotency-Key: ' . $idempotency_key,
            ),
        ));

        $response = curl_exec($ch);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curl_error !== '') {
            $this->last_error = 'Falha de conexão com o Mercado Pago';
            return null;
        }

        $payment = json_decode($response);
        if (empty($payment) || !is_object($payment) || empty($payment->id)) {
            $msg = 'Resposta inválida do Mercado Pago';
            if (!empty($payment->message)) {
                $msg .= ': ' . $payment->message;
            }
            if (!empty($payment->cause) && is_array($payment->cause) && !empty($payment->cause[0]->description)) {
                $msg .= ' — ' . $payment->cause[0]->description;
            }
            $this->last_error = $msg;
            return null;
        }

        return $payment;
    }

    /**
     * Busca um pagamento na API. Só aceita a resposta se o id for o
     * pedido (a resposta de erro do MP também traz "status").
     */
    public function get_payment($payment_id)
    {
        $this->last_error = '';
        if ($this->access_token === '') {
            $this->last_error = 'Access Token do Mercado Pago vazio';
            return null;
        }

        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => 'https://api.mercadopago.com/v1/payments/' . urlencode((string)$payment_id),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $this->access_token,
            ),
        ));
        $response = curl_exec($ch);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curl_error !== '') {
            $this->last_error = 'Falha de conexão com o Mercado Pago';
            return null;
        }

        $payment = json_decode($response);
        if (
            !empty($payment) && is_object($payment)
            && isset($payment->id) && (string)$payment->id === (string)$payment_id
            && !empty($payment->status) && is_string($payment->status)
        ) {
            return $payment;
        }

        $this->last_error = 'Pagamento não encontrado na API do Mercado Pago';
        return null;
    }

    /**
     * Valida a assinatura do webhook do Mercado Pago.
     *
     * Cabeçalhos: x-signature ("ts=...,v1=...") e x-request-id.
     * String canônica: "id:{data.id};request-id:{x-request-id};ts:{ts};"
     * v1 = HMAC-SHA256(canônica, webhook secret) em hex.
     *
     * Retorna: true (válida), false (inválida) ou null (secret não
     * configurado — a validação fica por conta da consulta à API).
     */
    public function validate_signature($x_signature, $x_request_id, $data_id)
    {
        if ($this->webhook_secret === '') {
            return null;
        }
        if ($x_signature === '' || $x_request_id === '' || $data_id === '') {
            return false;
        }

        $ts = '';
        $v1 = '';
        foreach (explode(',', $x_signature) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) === 2) {
                if ($kv[0] === 'ts') $ts = trim($kv[1]);
                if ($kv[0] === 'v1') $v1 = trim($kv[1]);
            }
        }
        if ($ts === '' || $v1 === '') {
            return false;
        }

        $canonical = 'id:' . $data_id . ';request-id:' . $x_request_id . ';ts:' . $ts . ';';
        $expected = hash_hmac('sha256', $canonical, $this->webhook_secret);

        if (strlen($expected) !== strlen($v1)) {
            return false;
        }
        return hash_equals($expected, strtolower($v1));
    }
}
