<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/gb7store/libraries/Gb7store_telegram.php';
require_once APPPATH . 'modules/gb7store/libraries/Gb7store_mp.php';

/**
 * GB7 STORE — Webhooks públicos (sem login de admin).
 *
 * - telegram()    : POST /checkout/gb7store/telegram
 *   Recebe updates do bot. Valida o header X-Telegram-Bot-Api-Secret-Token
 *   quando o secret está configurado nas configurações da loja.
 *
 * - mercadopago() : POST /checkout/gb7store/mercadopago
 *   Recebe notificações de pagamento. Valida a assinatura x-signature
 *   (HMAC-SHA256) quando o webhook secret está configurado e, sempre,
 *   confirma o pagamento consultando a API do Mercado Pago antes de
 *   aprovar o pedido e entregar o produto. Nunca confia só no webhook.
 */
class webhook extends MX_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('gb7store_model', 'model');
    }

    /* ================= TELEGRAM ================= */

    public function telegram()
    {
        $raw = file_get_contents('php://input');
        $update = json_decode($raw, true);
        if (!is_array($update)) {
            echo 'OK';
            return;
        }

        // Valida o secret do webhook do Telegram, se configurado.
        $secret = trim((string)$this->model->get_setting('bot_secret_token', ''));
        if ($secret !== '') {
            $header = isset($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'])
                ? $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] : '';
            if (!hash_equals($secret, (string)$header)) {
                $this->model->log('telegram_webhook', 'Secret do Telegram inválido — update ignorado', null);
                http_response_code(403);
                echo 'Forbidden';
                return;
            }
        }

        $token = $this->model->bot_token();
        if ($token === '') {
            $this->model->log('telegram_webhook', 'Update recebido sem bot_token configurado', null);
            echo 'OK';
            return;
        }
        $tg = new Gb7store_telegram($token);

        if (isset($update['callback_query'])) {
            $this->handle_callback($tg, $update['callback_query']);
        } elseif (isset($update['message'])) {
            $this->handle_message($tg, $update['message']);
        }

        echo 'OK';
    }

    private function handle_message($tg, $message)
    {
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        if ($chat_id === null) {
            return;
        }
        $user_id = isset($message['from']['id']) ? (int)$message['from']['id'] : 0;
        $text = isset($message['text']) ? trim((string)$message['text']) : '';

        if ($text === '/start' || $text === '') {
            $this->model->clear_bot_state($user_id);
            $this->send_product($tg, $chat_id);
            return;
        }

        // Fluxo de compra: o bot está aguardando o e-mail para gerar o Pix.
        $state = $this->model->get_bot_state($user_id);
        if (!empty($state) && $state->state === 'awaiting_email') {
            $this->process_email($tg, $chat_id, $user_id, $text, $state);
            return;
        }

        $this->send_product($tg, $chat_id);
    }

    /**
     * Mostra o produto único direto (sem catálogo). Com capa, envia a
     * foto com a legenda; sem capa, envia a mensagem de texto.
     * Sem produto ativo: avisa e oferece o suporte.
     */
    private function send_product($tg, $chat_id)
    {
        $product = $this->model->get_first_active_product();
        if (empty($product)) {
            $tg->send_message(
                $chat_id,
                "👋 Olá! Bem-vindo(a) à GB7 STORE!\n\nNenhum produto disponível no momento. Volte em breve ou fale com o suporte:",
                Gb7store_telegram::main_menu_keyboard()
            );
            return;
        }

        $lines = array(
            "👋 Olá! Bem-vindo(a) à GB7 STORE!",
            "",
            "📦 " . $product->name . " — R$ " . number_format((float)$product->price, 2, ',', '.'),
        );
        if (!empty($product->description)) {
            $lines[] = $product->description;
        }
        $variations = $this->model->get_variations((int)$product->id, true);
        $in_stock = true;
        if (!empty($variations)) {
            $in_stock = false;
            $min = null;
            foreach ($variations as $v) {
                if ($this->model->is_in_stock((int)$product->id, (int)$v->id)) {
                    $in_stock = true;
                }
                if ($min === null || (float)$v->price < $min) {
                    $min = (float)$v->price;
                }
            }
            if ($in_stock) {
                $lines[] = "";
                $lines[] = "💰 Opções a partir de R$ " . number_format($min, 2, ',', '.') . " — escolha na hora de comprar.";
            }
        } else {
            $in_stock = $this->model->is_in_stock((int)$product->id, null);
        }
        $lines[] = "";
        if ($in_stock) {
            $lines[] = "✅ Compra automática: pague no Pix e receba o produto na hora, aqui mesmo no Telegram.";
            $keyboard = Gb7store_telegram::product_keyboard($product);
        } else {
            $lines[] = "❌ Esgotado no momento. Volte em breve!";
            $keyboard = Gb7store_telegram::main_menu_keyboard();
        }
        $caption = implode("\n", $lines);

        $cover = $this->model->get_product_cover((int)$product->id);
        if (!empty($cover)) {
            // Legenda de foto do Telegram: no máximo 1024 caracteres.
            if (mb_strlen($caption, 'UTF-8') > 1000) {
                $caption = mb_substr($caption, 0, 1000, 'UTF-8');
            }
            $tmp = tempnam(sys_get_temp_dir(), 'gb7cover_');
            file_put_contents($tmp, $cover->data);
            $result = $tg->send_photo($chat_id, $tmp, $caption, $keyboard, $cover->mime, $cover->original_name);
            @unlink($tmp);
            if (!empty($result['ok'])) {
                return;
            }
            // A foto falhou (ex.: erro do Telegram): registra e cai para o texto.
            $desc = isset($result['description']) ? (string)$result['description'] : 'erro desconhecido';
            $this->model->log('telegram_error', 'Falha ao enviar capa do produto no /start: ' . $desc, null);
        }

        $tg->send_message($chat_id, $caption, $keyboard);
    }

    /**
     * Recebe o e-mail do comprador e gera o Pix.
     * O Mercado Pago exige o e-mail do pagador (sem ele, 400 payer_cannot_be_nil).
     */
    private function process_email($tg, $chat_id, $user_id, $text, $state)
    {
        $email = trim((string)$text);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $tg->send_message($chat_id, "❌ Esse e-mail não parece válido. Digite um e-mail válido para gerar o Pix (ex.: voce@email.com).", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $order = $this->model->get_order((int)$state->order_id);
        if (empty($order) || $order->status !== 'pending' || !empty($order->mp_payment_id)) {
            $this->model->clear_bot_state($user_id);
            $tg->send_message($chat_id, "❌ Pedido expirado ou inválido. Volte ao menu e escolha o produto novamente.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $product = $this->model->get_product((int)$order->product_id);
        if (empty($product)) {
            $this->model->clear_bot_state($user_id);
            $tg->send_message($chat_id, "❌ Produto não encontrado. Volte ao menu e escolha o produto novamente.", Gb7store_telegram::back_menu_keyboard());
            return;
        }
        $display_name = $product->name . (!empty($order->variation_name) ? ' — ' . $order->variation_name : '');

        $mp = new Gb7store_mp(
            $this->model->mp_access_token(),
            trim((string)$this->model->get_setting('mp_webhook_secret', ''))
        );
        if (!$mp->has_token()) {
            $this->model->log('purchase_error', 'Compra sem Access Token do Mercado Pago configurado', null);
            $tg->send_message($chat_id, "❌ Pagamento indisponível no momento. Tente novamente mais tarde.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $payment = $mp->create_pix_payment(
            (float)$order->amount,
            'GB7 STORE — ' . $display_name . ' (pedido #' . $order->id . ')',
            $order->mp_external_reference,
            cn('checkout/gb7store/mercadopago'),
            $email
        );

        if (empty($payment)) {
            $this->model->log('purchase_error', 'Pedido #' . $order->id . ': falha ao criar Pix — ' . $mp->last_error, null);
            $tg->send_message($chat_id, "❌ Não foi possível gerar o Pix agora (" . $mp->last_error . "). Tente novamente em instantes.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $tx = isset($payment->point_of_interaction->transaction_data)
            ? $payment->point_of_interaction->transaction_data : null;
        $copia_cola = (!empty($tx->qr_code)) ? (string)$tx->qr_code : '';
        $qr_base64 = (!empty($tx->qr_code_base64)) ? (string)$tx->qr_code_base64 : '';

        if ($copia_cola === '') {
            $this->model->log('purchase_error', 'Pedido #' . $order->id . ': MP não devolveu QR Code Pix', null);
            $tg->send_message($chat_id, "❌ Não foi possível gerar o Pix agora. Tente novamente em instantes.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $this->model->update_order($order->id, array(
            'mp_payment_id' => (string)$payment->id,
            'pix_qr_code'   => $qr_base64,
            'pix_copia_cola' => $copia_cola,
        ));
        $this->model->clear_bot_state($user_id);

        $text_out = "🧾 Pedido #" . $order->id . " — " . $display_name . "\n"
            . "💰 Valor: R$ " . number_format((float)$order->amount, 2, ',', '.') . "\n\n"
            . "Escaneie o QR Code ou toque em ✅ Copiar Pix.\n\n"
            . "⏰ O Pix expira em alguns minutos. Assim que o pagamento for confirmado, o produto é enviado aqui mesmo, automaticamente.";

        $pix_keyboard = Gb7store_telegram::pix_keyboard((int)$order->id, $copia_cola);
        if ($qr_base64 !== '') {
            $tmp = tempnam(sys_get_temp_dir(), 'gb7qr_');
            file_put_contents($tmp, base64_decode($qr_base64));
            $result = $tg->send_photo($chat_id, $tmp, $text_out, $pix_keyboard);
            @unlink($tmp);
            if (empty($result['ok'])) {
                $desc = isset($result['description']) ? (string)$result['description'] : 'erro desconhecido';
                $this->model->log('telegram_error', 'Falha ao enviar foto do QR do pedido #' . $order->id . ': ' . $desc, null);
                $tg->send_message($chat_id, $text_out, $pix_keyboard);
            }
        } else {
            $tg->send_message($chat_id, $text_out, $pix_keyboard);
        }

        // Código em bloco separado (fallback para clientes sem o botão copiar).
        $tg->send_message($chat_id, "Código Pix (copia e cola):\n<code>" . htmlspecialchars($copia_cola, ENT_QUOTES, 'UTF-8') . "</code>", null, 'HTML');

        $this->model->log('purchase', 'Pedido #' . $order->id . ' — Pix gerado (R$ ' . number_format((float)$order->amount, 2, ',', '.') . ')', null);
    }

    private function handle_callback($tg, $callback)
    {
        $data = isset($callback['data']) ? (string)$callback['data'] : '';
        $callback_id = isset($callback['id']) ? $callback['id'] : '';
        $message = isset($callback['message']) ? $callback['message'] : array();
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        $message_id = isset($message['message_id']) ? $message['message_id'] : null;
        if ($chat_id === null) {
            return;
        }

        $tg->answer_callback($callback_id);

        // Navegar pelo menu abandona o passo do e-mail (pedido sem Pix é cancelado).
        if ($data !== '' && strpos($data, 'buy_') !== 0) {
            $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
            $this->model->clear_bot_state($telegram_user_id);
            $this->model->cancel_unpaid_pending_orders($telegram_user_id);
        }

        if ($data === 'menu') {
            $this->send_product($tg, $chat_id);
            return;
        }

        if ($data === 'myorders') {
            $this->send_my_orders($tg, $chat_id, $callback);
            return;
        }

        if ($data === 'support') {
            $support = trim((string)$this->model->get_setting('support_username', ''));
            if ($support !== '') {
                $support = ltrim($support, '@');
                $text = "💬 Suporte GB7 STORE\n\nFale com a gente no Telegram: https://t.me/" . $support . "\n\nInforme o número do seu pedido para agilizar o atendimento.";
            } else {
                $text = "💬 Suporte GB7 STORE\n\nFale com a gente pelo site: " . base_url() . "\n\nInforme o número do seu pedido para agilizar o atendimento.";
            }
            $tg->send_message($chat_id, $text, Gb7store_telegram::back_menu_keyboard());
            return;
        }

        if (strpos($data, 'buy_') === 0) {
            $ids = substr($data, 4);
            $this->start_purchase($tg, $chat_id, $callback, $ids);
            return;
        }

        if (strpos($data, 'var_') === 0) {
            $variation_id = (int)substr($data, 4);
            $this->start_purchase_variation($tg, $chat_id, $callback, $variation_id);
            return;
        }

        if (strpos($data, 'cancel_order_') === 0) {
            $order_id = (int)substr($data, 13);
            $this->handle_cancel_order($tg, $chat_id, $callback, $order_id);
            return;
        }
    }

    /**
     * Cancela um pedido pendente pelo botão "Cancelar pedido" da mensagem
     * do Pix. Só o dono do pedido pode cancelar. Se o pagamento já foi
     * aprovado no Mercado Pago, não cancela — o produto está a caminho.
     */
    private function handle_cancel_order($tg, $chat_id, $callback, $order_id)
    {
        $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
        $order = $this->model->get_order($order_id);
        if (empty($order) || (int)$order->telegram_user_id !== $telegram_user_id) {
            $tg->send_message($chat_id, "❌ Pedido não encontrado.", Gb7store_telegram::back_menu_keyboard());
            return;
        }
        if ($order->status !== 'pending') {
            $tg->send_message($chat_id, "Esse pedido já foi processado e não pode mais ser cancelado.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        // Pagamento já aprovado no MP? Não cancela: a entrega está a caminho.
        if (!empty($order->mp_payment_id)) {
            $mp = new Gb7store_mp(
                $this->model->mp_access_token(),
                trim((string)$this->model->get_setting('mp_webhook_secret', ''))
            );
            $payment = $mp->has_token() ? $mp->get_payment((string)$order->mp_payment_id) : null;
            if (!empty($payment) && $payment->status === 'approved') {
                $tg->send_message($chat_id, "✅ O pagamento deste pedido já foi confirmado! O produto está sendo enviado.", Gb7store_telegram::back_menu_keyboard());
                return;
            }
        }

        if ($this->model->cancel_order($order_id, $telegram_user_id)) {
            $this->model->clear_bot_state($telegram_user_id);
            $tg->send_message($chat_id, "❌ Pedido #" . $order_id . " cancelado.");
            $this->send_product($tg, $chat_id);
        } else {
            $tg->send_message($chat_id, "Não foi possível cancelar este pedido. Ele pode já ter sido processado.", Gb7store_telegram::back_menu_keyboard());
        }
    }

    private function send_my_orders($tg, $chat_id, $callback)
    {
        $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
        $this->db->select('o.*, p.name AS product_name');
        $this->db->from('gb7store_orders o');
        $this->db->join('gb7store_products p', 'p.id = o.product_id', 'left');
        $this->db->where('o.telegram_user_id', $telegram_user_id);
        $this->db->order_by('o.id', 'DESC');
        $this->db->limit(5);
        $orders = $this->db->get()->result();

        if (empty($orders)) {
            $tg->send_message($chat_id, "📦 Minhas compras\n\nVocê ainda não tem compras. Volte ao menu e garanta o produto!", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $labels = array(
            'pending'   => '⏳ Aguardando pagamento',
            'approved'  => '✅ Pagamento aprovado',
            'delivered' => '📬 Entregue',
            'cancelled' => '❌ Cancelado',
        );
        $lines = array("📦 Minhas compras\n");
        foreach ($orders as $o) {
            $status = isset($labels[$o->status]) ? $labels[$o->status] : $o->status;
            $name = !empty($o->product_name) ? $o->product_name : 'Produto';
            if (!empty($o->variation_name)) {
                $name .= ' — ' . $o->variation_name;
            }
            $lines[] = "#" . $o->id . " — " . $name . " — R$ " . number_format((float)$o->amount, 2, ',', '.');
            $lines[] = "   " . $status . " • " . date('d/m/Y H:i', strtotime($o->created));
            $lines[] = "";
        }
        $tg->send_message($chat_id, implode("\n", $lines), Gb7store_telegram::back_menu_keyboard());
    }

    /**
     * Inicia a compra: com variações ativas, mostra primeiro as opções
     * (nome — preço) que têm estoque; sem variações, cria o pedido com
     * o preço do produto. O Pix só é gerado depois do e-mail (o Mercado
     * Pago exige payer.email).
     */
    private function start_purchase($tg, $chat_id, $callback, $product_ids)
    {
        $product = $this->model->get_product($product_ids);
        if (empty($product) || (int)$product->status !== 1) {
            $tg->send_message($chat_id, "❌ Produto indisponível no momento.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $variations = $this->model->get_variations((int)$product->id, true);
        if (!empty($variations)) {
            // Só lista as opções com estoque (dinâmico ou numérico).
            $in_stock = array();
            foreach ($variations as $v) {
                if ($this->model->is_in_stock((int)$product->id, (int)$v->id)) {
                    $in_stock[] = $v;
                }
            }
            if (empty($in_stock)) {
                $tg->send_message($chat_id, "❌ Produto esgotado no momento.", Gb7store_telegram::back_menu_keyboard());
                return;
            }
            $lines = array("📦 " . $product->name . "\n", "Escolha uma opção:");
            $keyboard = array();
            foreach ($in_stock as $v) {
                $lines[] = "• " . $v->name . " — R$ " . number_format((float)$v->price, 2, ',', '.');
                $keyboard[] = array(array(
                    'text' => $v->name . " — R$ " . number_format((float)$v->price, 2, ',', '.'),
                    'callback_data' => 'var_' . (int)$v->id,
                ));
            }
            $keyboard[] = array(array('text' => '⬅️ Voltar ao menu', 'callback_data' => 'menu'));
            $tg->send_message($chat_id, implode("\n", $lines), array('inline_keyboard' => $keyboard));
            return;
        }

        if (!$this->model->is_in_stock((int)$product->id, null)) {
            $tg->send_message($chat_id, "❌ Produto esgotado no momento.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $this->create_purchase_order($tg, $chat_id, $callback, $product, null);
    }

    /** Compra de uma variação: o pedido usa o preço e o nome da variação. */
    private function start_purchase_variation($tg, $chat_id, $callback, $variation_id)
    {
        $variation = $this->model->get_variation($variation_id);
        if (empty($variation) || (int)$variation->status !== 1) {
            $tg->send_message($chat_id, "❌ Opção indisponível no momento.", Gb7store_telegram::back_menu_keyboard());
            return;
        }
        $product = $this->model->get_product((int)$variation->product_id);
        if (empty($product) || (int)$product->status !== 1) {
            $tg->send_message($chat_id, "❌ Produto indisponível no momento.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        // Estoque efetivo da variação (dinâmico tem prioridade; senão,
        // o numérico da variação ou do produto; sem nenhum, ilimitado).
        if (!$this->model->is_in_stock((int)$product->id, (int)$variation->id)) {
            $tg->send_message($chat_id, "❌ Opção esgotada no momento.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $this->create_purchase_order($tg, $chat_id, $callback, $product, $variation);
    }

    /** Cria o pedido (produto ou variação) e pede o e-mail do comprador. */
    private function create_purchase_order($tg, $chat_id, $callback, $product, $variation)
    {
        $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
        $telegram_username = isset($callback['from']['username']) ? (string)$callback['from']['username'] : null;

        // Cancela compras anteriores abandonadas (sem Pix gerado).
        $this->model->cancel_unpaid_pending_orders($telegram_user_id);

        $amount = ($variation !== null) ? (float)$variation->price : (float)$product->price;
        $display_name = $product->name . (($variation !== null) ? ' — ' . $variation->name : '');
        $order_data = array(
            'telegram_user_id' => $telegram_user_id,
            'telegram_username' => $telegram_username,
            'product_id' => (int)$product->id,
            'amount' => $amount,
        );
        if ($variation !== null) {
            $order_data['variation_id'] = (int)$variation->id;
            $order_data['variation_name'] = $variation->name;
        }
        $order_id = $this->model->create_order($order_data);
        $external_reference = 'gb7store_' . $this->model->get_order($order_id)->ids;
        $this->model->update_order($order_id, array('mp_external_reference' => $external_reference));
        $this->model->set_bot_state($telegram_user_id, 'awaiting_email', $order_id, $product->ids);

        $tg->send_message(
            $chat_id,
            "🛒 Pedido #" . $order_id . " — " . $display_name . "\n"
            . "💰 Valor: R$ " . number_format($amount, 2, ',', '.') . "\n\n"
            . "Para gerar o Pix, digite seu e-mail:",
            Gb7store_telegram::back_menu_keyboard()
        );

        $this->model->log('purchase', 'Pedido #' . $order_id . ' criado — aguardando e-mail do comprador', null);
    }

    /* ================= MERCADO PAGO ================= */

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
        // Formato legado (query string): ?topic=payment&id=123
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

        $mp = new Gb7store_mp(
            $this->model->mp_access_token(),
            trim((string)$this->model->get_setting('mp_webhook_secret', ''))
        );

        // 1) Validação da assinatura (quando o secret está configurado).
        $sig = $mp->validate_signature($x_signature, $x_request_id, $data_id);
        if ($sig === false) {
            $this->model->log('mp_webhook', 'Assinatura x-signature inválida para o pagamento ' . $data_id, null);
            http_response_code(401);
            echo 'Assinatura inválida.';
            return;
        }
        if ($sig === null) {
            $this->model->log('mp_webhook', 'Webhook secret do MP não configurado — validação só pela consulta à API', null);
        }

        // 2) A fonte da verdade é a API do Mercado Pago, nunca o webhook.
        $payment = $mp->get_payment($data_id);
        if (empty($payment)) {
            $this->model->log('mp_webhook', 'Pagamento ' . $data_id . ' não encontrado na API do MP', null);
            echo 'Pagamento não encontrado.';
            return;
        }

        // Localiza o pedido pela referência externa (ou pelo id do pagamento).
        $order = null;
        if (!empty($payment->external_reference)) {
            $order = $this->model->get_order_by_ref((string)$payment->external_reference);
        }
        if (empty($order)) {
            $order = $this->model->get_order_by_mp_payment((string)$payment->id);
        }
        if (empty($order)) {
            $this->model->log('mp_webhook', 'Pagamento ' . $data_id . ' sem pedido GB7 STORE (ref: ' . (isset($payment->external_reference) ? $payment->external_reference : '-') . ')', null);
            echo 'Pedido não encontrado.';
            return;
        }

        // Pagamento não aprovado: registra cancelamento/rejeição quando for o caso.
        if ($payment->status !== 'approved') {
            if (in_array($payment->status, array('cancelled', 'rejected'), true) && $order->status === 'pending') {
                $this->model->update_order($order->id, array('status' => 'cancelled'));
                $this->model->log('mp_webhook', 'Pedido #' . $order->id . ' cancelado (pagamento ' . $payment->status . ')', null);
            }
            echo 'Pagamento com status ' . $payment->status . ' — aguardando aprovação.';
            return;
        }

        // 3) Idempotência: pedido já aprovado/entregue não processa de novo.
        if ($order->status === 'approved' || $order->status === 'delivered') {
            echo 'Pedido já processado.';
            return;
        }
        if ($order->status !== 'pending') {
            $this->model->log('mp_webhook', 'Pedido #' . $order->id . ' com status "' . $order->status . '" recebeu pagamento aprovado', null);
            echo 'Pedido com status inválido para aprovação.';
            return;
        }

        // 4) Confere o valor pago (anti-fraude).
        $paid = isset($payment->transaction_amount) ? (float)$payment->transaction_amount : 0;
        if (abs($paid - (float)$order->amount) > 0.01) {
            $this->model->log('mp_webhook', 'Pedido #' . $order->id . ': valor pago R$ ' . $paid . ' diferente do pedido R$ ' . $order->amount . ' — entrega bloqueada', null);
            echo 'Valor divergente.';
            return;
        }

        // 5) Aprova, baixa estoque e entrega.
        $this->model->update_order($order->id, array(
            'status' => 'approved',
            'mp_payment_id' => (string)$payment->id,
        ));
        $this->model->log('mp_webhook', 'Pedido #' . $order->id . ' aprovado — pagamento ' . $payment->id . ' (R$ ' . number_format($paid, 2, ',', '.') . ')', null);

        if (!$this->model->decrement_stock($order->product_id, $order->variation_id)) {
            $this->model->log('mp_webhook', 'Pedido #' . $order->id . ' aprovado mas SEM ESTOQUE — entrega pendente de decisão do admin', null);
            $this->notify_admin('⚠️ GB7 STORE — pedido #' . $order->id . ' pago (R$ ' . number_format($paid, 2, ',', '.') . ') mas o produto está SEM ESTOQUE. Verifique no painel.');
            $this->notify_buyer((int)$order->telegram_user_id, "✅ Pagamento aprovado! Recebemos seu Pix de R$ " . number_format($paid, 2, ',', '.') . " (pedido #" . $order->id . "), mas o produto está sem estoque no momento. Fale com o suporte que a gente resolve.");
            echo 'OK';
            return;
        }

        $delivery = $this->model->deliver_order($order->id);
        if (!$delivery['ok']) {
            $this->notify_admin('⚠️ GB7 STORE — pedido #' . $order->id . ' aprovado mas a entrega falhou: ' . $delivery['message'] . ' Use o reenvio manual no painel.');
            $this->notify_buyer((int)$order->telegram_user_id, "✅ Pagamento aprovado! Recebemos seu Pix de R$ " . number_format($paid, 2, ',', '.') . " (pedido #" . $order->id . "), mas não conseguimos enviar o produto agora. Fale com o suporte que a gente resolve.");
        } else {
            $this->notify_admin('✅ GB7 STORE — venda #' . $order->id . ' — R$ ' . number_format($paid, 2, ',', '.') . ' — produto entregue no Telegram.');
        }

        echo 'OK';
    }

    /** Aviso ao comprador (melhor esforço, nunca quebra o webhook). */
    private function notify_buyer($chat_id, $message)
    {
        $token = $this->model->bot_token();
        if (empty($chat_id) || $token === '') {
            return;
        }
        $tg = new Gb7store_telegram($token);
        $tg->send_message($chat_id, $message, Gb7store_telegram::back_menu_keyboard());
    }

    /** Notificação do admin no chat configurado (melhor esforço, nunca quebra o webhook). */
    private function notify_admin($message)
    {
        $chat_id = trim((string)$this->model->get_setting('notify_chat_id', ''));
        $token = $this->model->bot_token();
        if ($chat_id === '' || $token === '') {
            return;
        }
        $tg = new Gb7store_telegram($token);
        $tg->send_message($chat_id, $message);
    }
}
