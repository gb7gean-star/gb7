<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/gb7store/libraries/Gb7store_telegram.php';
require_once APPPATH . 'modules/gb7store/libraries/Gb7store_mp.php';
require_once APPPATH . 'modules/smmbot/libraries/Smmbot_flow.php';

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

        // Privacidade: o bot só funciona no chat privado. Num grupo,
        // produto, Pix e entrega ficariam visíveis para todos os membros.
        // /start em grupo recebe UMA mensagem curta com o link do privado;
        // qualquer outro texto em grupo é ignorado em silêncio.
        $chat_type = isset($message['chat']['type']) ? (string)$message['chat']['type'] : 'private';
        if ($chat_type !== 'private') {
            if (strpos($text, '/start') === 0) {
                $tg->send_message($chat_id, "👋 Olá! Este bot só funciona no chat privado.\n\nPara comprar, abra o bot no privado: https://t.me/" . $this->bot_username());
                $this->model->log('telegram_webhook', 'Bot usado em grupo (' . $chat_type . ') — /start recusado', null);
            }
            return;
        }

        if ($text === '/start' || $text === '') {
            $this->model->clear_bot_state($user_id);
            $this->clear_smm_state($user_id);
            $this->send_product($tg, $chat_id);
            return;
        }

        // SMM: o usuário está no meio do fluxo de seguidores/curtidas
        // neste mesmo bot — delega ao handler compartilhado.
        if ($this->smm_delegate_message($tg, $user_id, $message)) {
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

    /** Username do bot (config) com fallback — usado nos avisos de grupo. */
    private function bot_username()
    {
        $username = ltrim(trim((string)$this->model->get_setting('bot_username', '')), '@');
        return ($username !== '') ? $username : 'ContasGuestFF_bot';
    }

    /* ================= SMM (delegação ao handler compartilhado) ================= */

    /** Linha do bot Guest em smm_bots (ou null se o módulo SMM não estiver ativo). */
    private function smm_bot()
    {
        try {
            if (!isset($this->smmbot_model)) {
                $this->load->model('smmbot/smmbot_model', 'smmbot_model');
            }
            $bot = $this->smmbot_model->get_bot('guest');
            if (empty($bot) || (int)$bot->status !== 1 || (int)$bot->module_smm !== 1) {
                return null;
            }
            return $bot;
        } catch (Exception $e) {
            log_message('error', 'gb7store webhook: falha ao carregar smm_bot: ' . $e->getMessage());
            return null;
        }
    }

    /** Limpa o state SMM do usuário em todos os bots (troca de produto). */
    private function clear_smm_state($telegram_user_id)
    {
        try {
            if (!isset($this->smmbot_model)) {
                $this->load->model('smmbot/smmbot_model', 'smmbot_model');
            }
            $this->smmbot_model->clear_user_state((int)$telegram_user_id);
        } catch (Exception $e) {
            log_message('error', 'gb7store webhook: falha ao limpar state SMM: ' . $e->getMessage());
        }
    }

    /**
     * Mensagem com state SMM ativo neste bot → delega ao handler SMM.
     * Retorna true quando delegou (o webhook não continua no fluxo Guest).
     */
    private function smm_delegate_message($tg, $telegram_user_id, $message)
    {
        $bot = $this->smm_bot();
        if (empty($bot)) {
            return false;
        }
        $flow = new Smmbot_flow();
        if (!$flow->has_smm_state($bot, (int)$telegram_user_id)) {
            return false;
        }
        $flow->handle_message($tg, $bot, $message);
        return true;
    }

    /** Callback smm_* → delega ao handler SMM. */
    private function smm_delegate_callback($tg, $callback)
    {
        $bot = $this->smm_bot();
        if (empty($bot)) {
            return;
        }
        $flow = new Smmbot_flow();
        $flow->handle_callback($tg, $bot, $callback);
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
        $dynamic_available = false;
        if (!empty($variations)) {
            $in_stock = false;
            $min = null;
            foreach ($variations as $v) {
                if ($this->model->is_in_stock((int)$product->id, (int)$v->id)) {
                    $in_stock = true;
                }
                $vst = $this->model->effective_stock((int)$product->id, (int)$v->id);
                if ($vst['mode'] === 'dynamic' && (int)$vst['available'] > 0) {
                    $dynamic_available = true;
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
            $pst = $this->model->effective_stock((int)$product->id, null);
            $dynamic_available = ($pst['mode'] === 'dynamic' && (int)$pst['available'] > 0);
        }
        $lines[] = "";
        if ($in_stock) {
            $lines[] = $dynamic_available
                ? "⚡ Entrega automática em segundos: pague no Pix e receba sua conta na hora, aqui mesmo no Telegram."
                : "✅ Compra automática: pague no Pix e receba o produto na hora, aqui mesmo no Telegram.";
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

        // Privacidade: o bot só funciona no chat privado. Em grupo, o
        // botão só recebe o alerta — nada é processado (nem produto, nem
        // compra, nem "Minhas compras") e nenhuma mensagem vai ao grupo.
        // O guarda vem antes do bloco abaixo, que cancelaria os pedidos
        // pendentes de quem tocou no botão.
        $chat_type = isset($message['chat']['type']) ? (string)$message['chat']['type'] : 'private';
        if ($chat_type !== 'private') {
            $tg->answer_callback($callback_id, 'Este bot só funciona no chat privado. Abra @' . $this->bot_username() . ' no privado.', true);
            return;
        }

        $tg->answer_callback($callback_id);

        // Navegar pelo menu abandona o passo do e-mail (pedido sem Pix é cancelado).
        // Os botões de quantidade (qty_) NÃO abandonam: eles operam sobre
        // o pedido pendente que a tela de quantidade acabou de criar.
        if ($data !== '' && strpos($data, 'buy_') !== 0 && strpos($data, 'qty_') !== 0) {
            $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
            $this->model->clear_bot_state($telegram_user_id);
            $this->model->cancel_unpaid_pending_orders($telegram_user_id);
        }

        // SMM: callbacks smm_* vão para o handler compartilhado (o bot
        // Guest vende Guest + SMM). A limpeza do estado Guest acima já
        // aconteceu para eles — trocar de produto abandona o fluxo Guest.
        if (strpos($data, 'smm_') === 0) {
            $this->smm_delegate_callback($tg, $callback);
            return;
        }

        if ($data === 'menu') {
            $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
            $this->clear_smm_state($telegram_user_id);
            $this->send_product($tg, $chat_id);
            return;
        }

        if ($data === 'myorders') {
            $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
            $this->clear_smm_state($telegram_user_id);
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
            // Trocar para a compra Guest abandona o fluxo SMM: sem isso,
            // a próxima mensagem do usuário (o e-mail) seria desviada
            // para o handler SMM por causa do state pendente.
            $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
            $this->clear_smm_state($telegram_user_id);
            $ids = substr($data, 4);
            $this->start_purchase($tg, $chat_id, $callback, $ids);
            return;
        }

        if (strpos($data, 'var_') === 0) {
            $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
            $this->clear_smm_state($telegram_user_id);
            $variation_id = (int)substr($data, 4);
            $this->start_purchase_variation($tg, $chat_id, $callback, $variation_id);
            return;
        }

        if (strpos($data, 'qty_') === 0) {
            $this->handle_quantity($tg, $chat_id, $callback, $data);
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
            if (!empty($o->quantity) && (int)$o->quantity > 1) {
                $name .= ' ×' . (int)$o->quantity;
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
            $any_dynamic = false;
            foreach ($in_stock as $v) {
                $vst = $this->model->effective_stock((int)$product->id, (int)$v->id);
                $instant = ($vst['mode'] === 'dynamic' && (int)$vst['available'] > 0);
                if ($instant) {
                    $any_dynamic = true;
                }
                $lines[] = "• " . $v->name . " — R$ " . number_format((float)$v->price, 2, ',', '.') . ($instant ? " ⚡ entrega em segundos" : "");
                $keyboard[] = array(array(
                    'text' => $v->name . " — R$ " . number_format((float)$v->price, 2, ',', '.'),
                    'callback_data' => 'var_' . (int)$v->id,
                ));
            }
            if ($any_dynamic) {
                $lines[] = "";
                $lines[] = "⚡ Opções com entrega automática em segundos após o Pix — pagou, recebeu, sem esperar atendimento.";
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

    /**
     * Cria o pedido (produto ou variação, quantidade 1) e mostra a tela
     * de quantidade. O Pix só é gerado depois do e-mail (o Mercado Pago
     * exige payer.email).
     */
    private function create_purchase_order($tg, $chat_id, $callback, $product, $variation)
    {
        $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
        $telegram_username = isset($callback['from']['username']) ? (string)$callback['from']['username'] : null;

        // Cancela compras anteriores abandonadas (sem Pix gerado).
        $this->model->cancel_unpaid_pending_orders($telegram_user_id);

        $amount = ($variation !== null) ? (float)$variation->price : (float)$product->price;
        $order_data = array(
            'telegram_user_id' => $telegram_user_id,
            'telegram_username' => $telegram_username,
            'product_id' => (int)$product->id,
            'amount' => $amount,
            'quantity' => 1,
        );
        if ($variation !== null) {
            $order_data['variation_id'] = (int)$variation->id;
            $order_data['variation_name'] = $variation->name;
        }
        $order_id = $this->model->create_order($order_data);
        $external_reference = 'gb7store_' . $this->model->get_order($order_id)->ids;
        $this->model->update_order($order_id, array('mp_external_reference' => $external_reference));
        $this->model->set_bot_state($telegram_user_id, 'awaiting_quantity', $order_id, $product->ids);

        $order = $this->model->get_order($order_id);
        $this->show_quantity_screen($tg, $chat_id, $order);

        $this->model->log('purchase', 'Pedido #' . $order_id . ' criado — aguardando quantidade', null);
    }

    /** Preço unitário do pedido (variação, senão produto). */
    private function unit_price_for_order($order)
    {
        if (!empty($order->variation_id)) {
            $var = $this->model->get_variation((int)$order->variation_id);
            if (!empty($var)) {
                return (float)$var->price;
            }
        }
        $prod = $this->model->get_product((int)$order->product_id);
        return !empty($prod) ? (float)$prod->price : 0;
    }

    /**
     * Quantidade máxima que dá para comprar: estoque disponível do
     * escopo (dinâmico tem prioridade; senão numérico). Ilimitado: 10.
     */
    private function max_quantity($order)
    {
        $st = $this->model->effective_stock((int)$order->product_id, $order->variation_id);
        if ($st['available'] === null) {
            return 10;
        }
        return (int)$st['available'];
    }

    /** Texto + teclado da tela de quantidade. */
    private function quantity_screen($order)
    {
        $display_name = $order->product_name . (!empty($order->variation_name) ? ' — ' . $order->variation_name : '');
        $unit = $this->unit_price_for_order($order);
        $qty = isset($order->quantity) ? max(1, (int)$order->quantity) : 1;
        $total = round($unit * $qty, 2);
        $text = "🛒 " . $display_name . "\n\n"
            . "💰 Preço unitário: R$ " . number_format($unit, 2, ',', '.') . "\n"
            . "📦 Quantidade: " . $qty . "\n"
            . "💵 Total: R$ " . number_format($total, 2, ',', '.') . "\n\n"
            . "Toque em + ou − para mudar a quantidade:";
        $keyboard = array('inline_keyboard' => array(
            array(
                array('text' => '➖', 'callback_data' => 'qty_dec'),
                array('text' => '➕', 'callback_data' => 'qty_inc'),
            ),
            array(array('text' => '✅ Comprar ' . $qty . ' por R$ ' . number_format($total, 2, ',', '.'), 'callback_data' => 'qty_ok')),
            array(array('text' => '⬅️ Voltar ao menu', 'callback_data' => 'menu')),
        ));
        return array($text, $keyboard);
    }

    /**
     * Mostra (ou atualiza) a tela de quantidade. Sem estoque, cancela
     * o pedido e avisa que esgotou (pode ter acabado entre a escolha
     * da variação e esta tela).
     */
    private function show_quantity_screen($tg, $chat_id, $order, $message_id = null)
    {
        $max = $this->max_quantity($order);
        if ($max < 1) {
            $this->model->cancel_order((int)$order->id, (int)$order->telegram_user_id);
            $this->model->clear_bot_state((int)$order->telegram_user_id);
            $tg->send_message($chat_id, "❌ Opção esgotada no momento.", Gb7store_telegram::back_menu_keyboard());
            return;
        }
        list($text, $keyboard) = $this->quantity_screen($order);
        if ($message_id !== null) {
            $tg->edit_message_text($chat_id, $message_id, $text, $keyboard);
        } else {
            $tg->send_message($chat_id, $text, $keyboard);
        }
    }

    /** Botões + / − / confirmar da tela de quantidade. */
    private function handle_quantity($tg, $chat_id, $callback, $data)
    {
        $telegram_user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
        $callback_id = isset($callback['id']) ? $callback['id'] : '';
        $message_id = isset($callback['message']['message_id']) ? $callback['message']['message_id'] : null;

        $state = $this->model->get_bot_state($telegram_user_id);
        if (empty($state) || $state->state !== 'awaiting_quantity' || empty($state->order_id)) {
            $tg->answer_callback($callback_id, 'Pedido expirado. Comece novamente.');
            return;
        }
        $order = $this->model->get_order((int)$state->order_id);
        if (empty($order) || $order->status !== 'pending' || (int)$order->telegram_user_id !== $telegram_user_id) {
            $tg->answer_callback($callback_id, 'Pedido expirado. Comece novamente.');
            return;
        }

        $qty = isset($order->quantity) ? max(1, (int)$order->quantity) : 1;
        $max = $this->max_quantity($order);

        if ($data === 'qty_inc') {
            if ($qty >= $max) {
                $tg->answer_callback($callback_id, 'Só há ' . $max . ' em estoque.', true);
                return;
            }
            $qty++;
        } elseif ($data === 'qty_dec') {
            if ($qty <= 1) {
                $tg->answer_callback($callback_id, 'Quantidade mínima é 1.', true);
                return;
            }
            $qty--;
        } elseif ($data === 'qty_ok') {
            $this->ask_email_for_order($tg, $chat_id, $order);
            if ($message_id !== null) {
                $display_name = $order->product_name . (!empty($order->variation_name) ? ' — ' . $order->variation_name : '');
                $tg->edit_message_text(
                    $chat_id,
                    $message_id,
                    "🛒 " . $display_name . "\n📦 Quantidade: " . $qty . "\n💵 Total: R$ " . number_format((float)$order->amount, 2, ',', '.'),
                    array('inline_keyboard' => array())
                );
            }
            return;
        } else {
            return;
        }

        $unit = $this->unit_price_for_order($order);
        $this->model->update_order((int)$order->id, array(
            'quantity' => $qty,
            'amount'   => round($unit * $qty, 2),
        ));
        $order = $this->model->get_order((int)$order->id);
        $tg->answer_callback($callback_id);
        $this->show_quantity_screen($tg, $chat_id, $order, $message_id);
    }

    /** Quantidade confirmada: pede o e-mail para gerar o Pix. */
    private function ask_email_for_order($tg, $chat_id, $order)
    {
        $telegram_user_id = (int)$order->telegram_user_id;
        $display_name = $order->product_name . (!empty($order->variation_name) ? ' — ' . $order->variation_name : '');
        $qty = isset($order->quantity) ? max(1, (int)$order->quantity) : 1;
        $this->model->set_bot_state($telegram_user_id, 'awaiting_email', (int)$order->id, null);
        $tg->send_message(
            $chat_id,
            "🛒 Pedido #" . (int)$order->id . " — " . $display_name . "\n"
            . "📦 Quantidade: " . $qty . "\n"
            . "💰 Valor: R$ " . number_format((float)$order->amount, 2, ',', '.') . "\n\n"
            . "Para gerar o Pix, digite seu e-mail:",
            Gb7store_telegram::back_menu_keyboard()
        );
        $this->model->log('purchase', 'Pedido #' . (int)$order->id . ' confirmado (' . $qty . ' un.) — aguardando e-mail do comprador', null);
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

        // 5) Aprova de forma ATÔMICA (idempotência): só quem reivindicar
        // o pedido pendente continua. O MP dispara a notificação 2x para
        // o mesmo pagamento; sem o claim, a segunda chamada resetava o
        // status para 'approved' DEPOIS da primeira entrega e entregava
        // de novo (foi o que duplicou o pedido #14). Se o claim falhar,
        // outro processo já está cuidando (ou cuidou) do pedido.
        if (!$this->model->claim_order_for_approval($order->id, (string)$payment->id)) {
            echo 'Pedido já processado.';
            return;
        }
        $this->model->log('mp_webhook', 'Pedido #' . $order->id . ' aprovado — pagamento ' . $payment->id . ' (R$ ' . number_format($paid, 2, ',', '.') . ')', null);

        $qty = isset($order->quantity) ? max(1, (int)$order->quantity) : 1;
        if (!$this->model->decrement_stock($order->product_id, $order->variation_id, $qty)) {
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
        } elseif (!empty($delivery['partial'])) {
            $this->notify_admin('⚠️ GB7 STORE — venda #' . $order->id . ' — entrega PARCIAL: ' . (int)$delivery['delivered_qty'] . ' de ' . (int)$delivery['requested_qty'] . ' itens (o estoque acabou durante a entrega). Verifique no painel.');
            $this->notify_buyer((int)$order->telegram_user_id, "✅ Pagamento aprovado! Recebemos seu Pix de R$ " . number_format($paid, 2, ',', '.') . " (pedido #" . $order->id . "), mas só conseguimos enviar " . (int)$delivery['delivered_qty'] . " de " . (int)$delivery['requested_qty'] . " itens — o estoque acabou. Fale com o suporte que a gente resolve.");
        } elseif (!empty($delivery['fallback'])) {
            $this->notify_admin('⚠️ GB7 STORE — venda #' . $order->id . ' — R$ ' . number_format($paid, 2, ',', '.') . ' — pago SEM estoque dinâmico: entreguei a mensagem manual (WhatsApp) ao comprador. Reponha as contas no painel.');
        } else {
            $sale_label = $order->product_name . (!empty($order->variation_name) ? ' — ' . $order->variation_name : '');
            $stock_note = '';
            if (isset($delivery['remaining_stock']) && $delivery['remaining_stock'] !== null) {
                $stock_note = ' Estoque restante da opção: ' . (int)$delivery['remaining_stock'] . ' conta(s).';
            }
            $this->notify_admin('✅ GB7 STORE — venda #' . $order->id . ' (' . $sale_label . ($qty > 1 ? ', ' . $qty . ' un.' : '') . ') — R$ ' . number_format($paid, 2, ',', '.') . ' — conta entregue automaticamente no Telegram.' . $stock_note);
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
