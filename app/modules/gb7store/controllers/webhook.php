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
            $tg->send_message(
                $chat_id,
                "👋 Olá! Bem-vindo(a) à GB7 STORE!\n\nAqui você compra produtos digitais e recebe na hora após a confirmação do pagamento via Pix. Escolha uma opção abaixo:",
                Gb7store_telegram::main_menu_keyboard()
            );
            return;
        }

        // Fluxo de compra: o bot está aguardando o e-mail para gerar o Pix.
        $state = $this->model->get_bot_state($user_id);
        if (!empty($state) && $state->state === 'awaiting_email') {
            $this->process_email($tg, $chat_id, $user_id, $text, $state);
            return;
        }

        $tg->send_message(
            $chat_id,
            "Escolha uma opção no menu abaixo:",
            Gb7store_telegram::main_menu_keyboard()
        );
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
            $tg->send_message($chat_id, "❌ Pedido expirado ou inválido. Escolha o produto novamente no catálogo.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $product = $this->model->get_product((int)$order->product_id);
        if (empty($product)) {
            $this->model->clear_bot_state($user_id);
            $tg->send_message($chat_id, "❌ Produto não encontrado. Escolha novamente no catálogo.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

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
            'GB7 STORE — ' . $product->name . ' (pedido #' . $order->id . ')',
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

        $text_out = "🧾 Pedido #" . $order->id . " — " . $product->name . "\n"
            . "💰 Valor: R$ " . number_format((float)$order->amount, 2, ',', '.') . "\n\n"
            . "Escaneie o QR Code ou copie o código Pix abaixo:\n\n"
            . $copia_cola . "\n\n"
            . "⏰ O Pix expira em alguns minutos. Assim que o pagamento for confirmado, o produto é enviado aqui mesmo, automaticamente.";

        if ($qr_base64 !== '') {
            $tmp = tempnam(sys_get_temp_dir(), 'gb7qr_');
            file_put_contents($tmp, base64_decode($qr_base64));
            $tg->send_photo($chat_id, $tmp, $text_out);
            @unlink($tmp);
        } else {
            $tg->send_message($chat_id, $text_out, Gb7store_telegram::back_menu_keyboard());
        }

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
            $tg->send_message(
                $chat_id,
                "🏠 Menu principal — GB7 STORE\n\nEscolha uma opção:",
                Gb7store_telegram::main_menu_keyboard()
            );
            return;
        }

        if ($data === 'catalog') {
            $this->send_catalog($tg, $chat_id);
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
    }

    private function send_catalog($tg, $chat_id)
    {
        $products = $this->model->get_products(true);
        $available = array();
        foreach ($products as $p) {
            if ($p->stock !== null && (int)$p->stock <= 0) {
                continue;
            }
            $available[] = $p;
        }

        if (empty($available)) {
            $tg->send_message($chat_id, "🛍️ Catálogo GB7 STORE\n\nNenhum produto disponível no momento. Volte em breve!", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $lines = array("🛍️ Catálogo GB7 STORE\n");
        $keyboard = array();
        foreach ($available as $p) {
            $lines[] = "📦 " . $p->name . " — R$ " . number_format((float)$p->price, 2, ',', '.');
            if (!empty($p->description)) {
                $lines[] = "   " . $p->description;
            }
            $lines[] = "";
            $keyboard[] = array(array(
                'text' => '🛒 Comprar ' . $p->name . ' — R$ ' . number_format((float)$p->price, 2, ',', '.'),
                'callback_data' => 'buy_' . $p->ids,
            ));
        }
        $keyboard[] = array(array('text' => '⬅️ Voltar ao menu', 'callback_data' => 'menu'));

        $tg->send_message($chat_id, implode("\n", $lines), array('inline_keyboard' => $keyboard));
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
            $tg->send_message($chat_id, "📦 Minhas compras\n\nVocê ainda não tem compras. Veja o catálogo e escolha um produto!", Gb7store_telegram::back_menu_keyboard());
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
            $lines[] = "#" . $o->id . " — " . (!empty($o->product_name) ? $o->product_name : 'Produto') . " — R$ " . number_format((float)$o->amount, 2, ',', '.');
            $lines[] = "   " . $status . " • " . date('d/m/Y H:i', strtotime($o->created));
            $lines[] = "";
        }
        $tg->send_message($chat_id, implode("\n", $lines), Gb7store_telegram::back_menu_keyboard());
    }

    /**
     * Inicia a compra: cria o pedido e pede o e-mail do comprador.
     * O Pix só é gerado depois do e-mail (o Mercado Pago exige payer.email).
     */
    private function start_purchase($tg, $chat_id, $callback, $product_ids)
    {
        $product = $this->model->get_product($product_ids);
        if (empty($product) || (int)$product->status !== 1) {
            $tg->send_message($chat_id, "❌ Produto indisponível no momento.", Gb7store_telegram::back_menu_keyboard());
            return;
        }
        if ($product->stock !== null && (int)$product->stock <= 0) {
            $tg->send_message($chat_id, "❌ Produto esgotado no momento.", Gb7store_telegram::back_menu_keyboard());
            return;
        }

        $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
        $telegram_username = isset($callback['from']['username']) ? (string)$callback['from']['username'] : null;

        // Cancela compras anteriores abandonadas (sem Pix gerado).
        $this->model->cancel_unpaid_pending_orders($telegram_user_id);

        $order_id = $this->model->create_order(array(
            'telegram_user_id' => $telegram_user_id,
            'telegram_username' => $telegram_username,
            'product_id' => (int)$product->id,
            'amount' => (float)$product->price,
        ));
        $external_reference = 'gb7store_' . $this->model->get_order($order_id)->ids;
        $this->model->update_order($order_id, array('mp_external_reference' => $external_reference));
        $this->model->set_bot_state($telegram_user_id, 'awaiting_email', $order_id, $product->ids);

        $tg->send_message(
            $chat_id,
            "🛒 Pedido #" . $order_id . " — " . $product->name . "\n"
            . "💰 Valor: R$ " . number_format((float)$product->price, 2, ',', '.') . "\n\n"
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

        if (!$this->model->decrement_stock($order->product_id)) {
            $this->model->log('mp_webhook', 'Pedido #' . $order->id . ' aprovado mas SEM ESTOQUE — entrega pendente de decisão do admin', null);
            $this->notify_admin('⚠️ GB7 STORE — pedido #' . $order->id . ' pago (R$ ' . number_format($paid, 2, ',', '.') . ') mas o produto está SEM ESTOQUE. Verifique no painel.');
            echo 'OK';
            return;
        }

        $delivery = $this->model->deliver_order($order->id);
        if (!$delivery['ok']) {
            $this->notify_admin('⚠️ GB7 STORE — pedido #' . $order->id . ' aprovado mas a entrega falhou: ' . $delivery['message'] . ' Use o reenvio manual no painel.');
        } else {
            $this->notify_admin('✅ GB7 STORE — venda #' . $order->id . ' — R$ ' . number_format($paid, 2, ',', '.') . ' — produto entregue no Telegram.');
        }

        echo 'OK';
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
