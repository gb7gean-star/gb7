<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/vipbot/libraries/Vipbot_flow.php';

/**
 * VIP BOT +18 — Webhooks públicos (sem login de admin).
 *
 * - promo()       : POST /checkout/vipbot/promo      (bot de divulgação)
 * - sales()       : POST /checkout/vipbot/sales      (bot de vendas)
 * - upload()      : POST /checkout/vipbot/upload     (bot de upload da fila)
 * - mercadopago() : POST /checkout/vipbot/mercadopago (Pix aprovado)
 * - cron()        : GET  /cron/vipbot                (remove vencidos)
 *
 * Secrets do Telegram validados quando configurados. No MP, a fonte
 * da verdade é a API (nunca só o webhook) e a ativação é idempotente.
 */
class webhook extends MX_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('vipbot_model', 'model');
    }

    private function flow()
    {
        return new Vipbot_flow($this->model);
    }

    private function read_update()
    {
        $raw = file_get_contents('php://input');
        $update = json_decode($raw, true);
        return is_array($update) ? $update : null;
    }

    private function check_secret($setting_key)
    {
        $secret = trim((string)$this->model->get_setting($setting_key, ''));
        if ($secret === '') {
            return true;
        }
        $header = isset($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'])
            ? $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] : '';
        return hash_equals($secret, (string)$header);
    }

    public function promo()
    {
        $update = $this->read_update();
        if ($update === null) {
            echo 'OK';
            return;
        }
        if (!$this->check_secret('promo_secret')) {
            $this->model->log('webhook', 'Secret inválido no webhook do bot de divulgação — update ignorado', null);
            http_response_code(403);
            echo 'Forbidden';
            return;
        }
        if (isset($update['message'])) {
            $this->flow()->handle_promo_message($update['message']);
        }
        $this->flow()->process_expired_throttled();
        $this->flow()->process_queue_throttled();
        echo 'OK';
    }

    public function sales()
    {
        $update = $this->read_update();
        if ($update === null) {
            echo 'OK';
            return;
        }
        if (!$this->check_secret('sales_secret')) {
            $this->model->log('webhook', 'Secret inválido no webhook do bot de vendas — update ignorado', null);
            http_response_code(403);
            echo 'Forbidden';
            return;
        }
        $flow = $this->flow();
        if (isset($update['callback_query'])) {
            $flow->handle_sales_callback($update['callback_query']);
        } elseif (isset($update['message'])) {
            $flow->handle_sales_message($update['message']);
        }
        $flow->process_expired_throttled();
        $flow->process_queue_throttled();
        echo 'OK';
    }

    public function upload()
    {
        $update = $this->read_update();
        if ($update === null) {
            echo 'OK';
            return;
        }
        if (!$this->check_secret('upload_secret')) {
            $this->model->log('webhook', 'Secret inválido no webhook do bot de upload — update ignorado', null);
            http_response_code(403);
            echo 'Forbidden';
            return;
        }
        if (isset($update['message'])) {
            $this->flow()->handle_upload_message($update['message']);
        }
        $this->flow()->process_queue_throttled();
        echo 'OK';
    }

    public function mercadopago()
    {
        $raw = file_get_contents('php://input');
        $x_signature = isset($_SERVER['HTTP_X_SIGNATURE']) ? $_SERVER['HTTP_X_SIGNATURE'] : '';
        $x_request_id = isset($_SERVER['HTTP_X_REQUEST_ID']) ? $_SERVER['HTTP_X_REQUEST_ID'] : '';

        $body = json_decode($raw);
        $type = '';
        $data_id = '';
        if (!empty($body) && isset($body->type)) {
            $type = (string)$body->type;
        }
        if (!empty($body) && isset($body->data->id)) {
            $data_id = (string)$body->data->id;
        }
        if ($type === '' && isset($_GET['topic'])) {
            $type = (string)$_GET['topic'];
        }
        if ($data_id === '' && isset($_GET['id'])) {
            $data_id = (string)$_GET['id'];
        }

        if ($type === '' || $data_id === '') {
            $this->model->log('mp_webhook', 'Notificação inválida (sem type/data.id)', substr((string)$raw, 0, 500));
            echo 'Notificação inválida.';
            return;
        }
        if ($type !== 'payment') {
            echo 'Tópico ignorado: ' . $type;
            return;
        }

        $mp = new Gb7store_mp($this->model->mp_access_token(), $this->model->mp_webhook_secret());
        $sig = $mp->validate_signature($x_signature, $x_request_id, $data_id);
        if ($sig === false) {
            $this->model->log('mp_webhook', 'Assinatura x-signature inválida para o pagamento ' . $data_id, null);
            http_response_code(401);
            echo 'Assinatura inválida.';
            return;
        }

        // A fonte da verdade é a API do Mercado Pago.
        $payment = $mp->get_payment($data_id);
        if (empty($payment)) {
            $this->model->log('mp_webhook', 'Pagamento ' . $data_id . ' não encontrado na API do MP', null);
            echo 'Pagamento não encontrado.';
            return;
        }

        $sub = $this->model->get_subscription_by_mp($data_id);
        if (empty($sub) && !empty($payment->external_reference)) {
            $sub = $this->model->get_subscription_by_reference((string)$payment->external_reference);
        }
        if (empty($sub)) {
            $this->model->log('mp_webhook', 'Pagamento ' . $data_id . ' sem assinatura VIP correspondente', null);
            echo 'Assinatura não encontrada.';
            return;
        }

        if ($payment->status === 'approved') {
            // Confere o valor antes de ativar.
            if (abs((float)$payment->transaction_amount - (float)$sub->amount) > 0.01) {
                $this->model->log('mp_webhook', 'Valor divergente no pagamento ' . $data_id . ' da assinatura #' . (int)$sub->id . ' — ativação recusada', null);
                echo 'Valor divergente.';
                return;
            }
            $this->flow()->activate($sub, $data_id);
            echo 'Assinatura ativada.';
            return;
        }

        if (in_array($payment->status, array('cancelled', 'rejected', 'refunded', 'charged_back'), true)) {
            if ($sub->status === 'awaiting_payment') {
                $this->model->update_subscription((int)$sub->id, array('status' => 'cancelled', 'note' => 'MP: ' . $payment->status));
            }
            echo 'Pagamento ' . $payment->status . '.';
            return;
        }

        echo 'Status: ' . $payment->status;
    }

    public function cron()
    {
        // Postar mídia pode demorar mais que o timeout de quem
        // chamou o cron: não aborta no meio da postagem.
        ignore_user_abort(true);
        set_time_limit(300);
        $this->model->ensure_tables();
        $removed = $this->flow()->process_expired();
        $queue = $this->flow()->post_next_from_queue(false);
        $queue_text = isset($queue['status']) ? $queue['status'] : 'ok';
        echo 'VIPBOT cron OK — removidos: ' . (int)$removed . ' — fila: ' . $queue_text;
    }
}
