<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/gb7store/libraries/Gb7store_telegram.php';
require_once APPPATH . 'modules/gb7store/libraries/Gb7store_mp.php';
require_once APPPATH . 'modules/smmbot/helpers/smm_link_helper.php';

/**
 * SMM BOT — Handler compartilhado da conversa SMM.
 *
 * Usado pelos dois webhooks: o webhook próprio (smmbot/webhook, por slug)
 * e o webhook do Guest (gb7store/webhook, que delega callbacks `smm_*`
 * e mensagens com state SMM ativo, com o contexto do bot 'guest').
 *
 * O bot NÃO cria pedido SMM diretamente: coleta rede → categoria →
 * serviço → quantidade → link → e-mail, cria a cobrança Pix via Mercado
 * Pago e grava a transação (status 0) como create_payment() faz. A
 * aprovação chega pelo webhook já existente checkout/mercadopago/cron,
 * que chama save_order() — o mesmo caminho dos pedidos do site.
 *
 * Privacidade: este handler NUNCA é chamado para chat de grupo — a
 * guarda vive nos webhooks, antes da delegação.
 */
class Smmbot_flow
{
    private $ci;
    private $model;

    public function __construct()
    {
        $this->ci = &get_instance();
        if (!isset($this->ci->smmbot_model)) {
            $this->ci->load->model('smmbot/smmbot_model', 'smmbot_model');
        }
        $this->model = $this->ci->smmbot_model;
    }

    /* ================= Entrada (webhooks) ================= */

    /** O usuário tem state SMM ativo neste bot? (delegação no webhook Guest) */
    public function has_smm_state($bot, $telegram_user_id)
    {
        if (empty($bot)) {
            return false;
        }
        $state = $this->model->get_state((int)$bot->id, (int)$telegram_user_id);
        return !empty($state);
    }

    /** Menu SMM (ponto de entrada do fluxo). */
    public function send_smm_menu($tg, $bot, $chat_id, $telegram_user_id)
    {
        // Troca de produto: abandona o fluxo SMM sem Pix gerado.
        $this->model->cancel_unpaid_pending((int)$bot->id, (int)$telegram_user_id);
        $this->model->clear_state((int)$bot->id, (int)$telegram_user_id);
        $text = "🛒 SEGUE INSTAA — Seguidores, curtidas e views\n\n"
            . "Escolha uma opção abaixo para comprar. Pagamento via Pix e entrega automática.";
        $tg->send_message($chat_id, $text, $this->smm_menu_keyboard());
    }

    public function handle_message($tg, $bot, $message)
    {
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        if ($chat_id === null || empty($bot)) {
            return;
        }
        $user_id = isset($message['from']['id']) ? (int)$message['from']['id'] : 0;
        $username = isset($message['from']['username']) ? (string)$message['from']['username'] : null;
        $text = isset($message['text']) ? trim((string)$message['text']) : '';

        if ($text === '/start' || $text === '') {
            $this->send_smm_menu($tg, $bot, $chat_id, $user_id);
            return;
        }

        $state = $this->model->get_state((int)$bot->id, $user_id);
        if (empty($state)) {
            $this->send_smm_menu($tg, $bot, $chat_id, $user_id);
            return;
        }

        switch ($state->state) {
            case 'awaiting_custom_quantity':
                $this->process_custom_quantity($tg, $bot, $chat_id, $user_id, $username, $text, $state);
                return;
            case 'awaiting_link':
                $this->process_link($tg, $bot, $chat_id, $user_id, $username, $text, $state);
                return;
            case 'awaiting_email':
                $this->process_email($tg, $bot, $chat_id, $user_id, $username, $text, $state);
                return;
            case 'awaiting_payment':
                $this->resend_pix_or_menu($tg, $bot, $chat_id, $user_id, $state);
                return;
            default:
                // choosing_network/category/service: texto não faz nada aqui.
                $this->send_smm_menu($tg, $bot, $chat_id, $user_id);
                return;
        }
    }

    public function handle_callback($tg, $bot, $callback)
    {
        $data = isset($callback['data']) ? (string)$callback['data'] : '';
        $callback_id = isset($callback['id']) ? (string)$callback['id'] : '';
        $message = isset($callback['message']) ? $callback['message'] : array();
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        if ($chat_id === null || empty($bot) || $data === '') {
            return false;
        }
        $user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
        $username = isset($callback['from']['username']) ? (string)$callback['from']['username'] : null;

        $tg->answer_callback($callback_id);

        if ($data === 'smm_menu' || $data === 'smm_networks') {
            $this->send_smm_menu($tg, $bot, $chat_id, $user_id);
            if ($data === 'smm_networks') {
                $this->show_networks($tg, $bot, $chat_id, $user_id);
            }
            return true;
        }

        if (strpos($data, 'smm_n_') === 0) {
            $network_id = (int)substr($data, 6);
            $this->show_categories($tg, $bot, $chat_id, $user_id, $network_id);
            return true;
        }

        if (strpos($data, 'smm_c_') === 0) {
            $category_id = (int)substr($data, 6);
            $this->show_services($tg, $bot, $chat_id, $user_id, $category_id);
            return true;
        }

        if (strpos($data, 'smm_s_') === 0) {
            $ids = substr($data, 6);
            $this->choose_service($tg, $bot, $chat_id, $user_id, $ids);
            return true;
        }

        if ($data === 'smm_custom') {
            $this->ask_custom_quantity($tg, $bot, $chat_id, $user_id);
            return true;
        }

        if ($data === 'smm_okqty') {
            $this->confirm_custom_quantity($tg, $bot, $chat_id, $user_id);
            return true;
        }

        if ($data === 'smm_orders') {
            $this->send_my_orders($tg, $bot, $chat_id, $user_id);
            return true;
        }

        if ($data === 'smm_support') {
            $this->send_support($tg, $bot, $chat_id);
            return true;
        }

        if (strpos($data, 'smm_cancel_') === 0) {
            $ledger_id = (int)substr($data, 11);
            $this->cancel_ledger($tg, $bot, $chat_id, $user_id, $ledger_id);
            return true;
        }

        if (strpos($data, 'smm_pix_') === 0) {
            $ledger_id = (int)substr($data, 8);
            $this->resend_pix($tg, $bot, $chat_id, $user_id, $ledger_id);
            return true;
        }

        return false;
    }

    /* ================= Telas ================= */

    private function smm_menu_keyboard()
    {
        return array(
            'inline_keyboard' => array(
                array(array('text' => '🛒 Comprar seguidores, curtidas e views', 'callback_data' => 'smm_networks')),
                array(array('text' => '📦 Meus pedidos', 'callback_data' => 'smm_orders')),
                array(array('text' => '💬 Suporte', 'callback_data' => 'smm_support')),
            ),
        );
    }

    private function smm_back_menu_keyboard()
    {
        return array(
            'inline_keyboard' => array(
                array(array('text' => '⬅️ Voltar ao menu', 'callback_data' => 'smm_menu')),
            ),
        );
    }

    private function show_networks($tg, $bot, $chat_id, $user_id)
    {
        $networks = $this->model->get_networks();
        if (empty($networks)) {
            $tg->send_message($chat_id, "❌ Nenhuma rede disponível no momento. Volte em breve!", $this->smm_back_menu_keyboard());
            return;
        }
        $this->model->set_state((int)$bot->id, $user_id, array(
            'state' => 'choosing_network', 'network_id' => null, 'category_id' => null,
            'service_ids' => null, 'quantity' => null, 'is_custom_quantity' => 0,
            'link' => null, 'email' => null, 'smm_order_id' => null, 'page' => 0,
        ));
        $keyboard = array();
        foreach ($networks as $n) {
            $keyboard[] = array(array('text' => $n->name, 'callback_data' => 'smm_n_' . (int)$n->id));
        }
        $keyboard[] = array(array('text' => '⬅️ Voltar ao menu', 'callback_data' => 'smm_menu'));
        $tg->send_message($chat_id, "🛒 Comprar\n\nEscolha a rede:", array('inline_keyboard' => $keyboard));
    }

    private function show_categories($tg, $bot, $chat_id, $user_id, $network_id)
    {
        $network = $this->model->get_network($network_id);
        if (empty($network)) {
            $tg->send_message($chat_id, "❌ Rede indisponível. Volte ao menu e tente novamente.", $this->smm_back_menu_keyboard());
            return;
        }
        $categories = $this->model->get_categories($network_id);
        if (empty($categories)) {
            $tg->send_message($chat_id, "❌ Nenhuma categoria disponível para " . $network->name . " no momento.", $this->smm_back_menu_keyboard());
            return;
        }
        $this->model->set_state((int)$bot->id, $user_id, array(
            'state' => 'choosing_category', 'network_id' => $network_id, 'category_id' => null,
            'service_ids' => null, 'quantity' => null, 'is_custom_quantity' => 0,
            'link' => null, 'email' => null, 'smm_order_id' => null, 'page' => 0,
        ));
        $keyboard = array();
        foreach ($categories as $c) {
            $keyboard[] = array(array('text' => $c->name, 'callback_data' => 'smm_c_' . (int)$c->id));
        }
        $keyboard[] = array(array('text' => '⬅️ Redes', 'callback_data' => 'smm_networks'));
        $tg->send_message($chat_id, "📱 " . $network->name . "\n\nEscolha a categoria:", array('inline_keyboard' => $keyboard));
    }

    private function show_services($tg, $bot, $chat_id, $user_id, $category_id)
    {
        $category = $this->model->get_category($category_id);
        if (empty($category)) {
            $tg->send_message($chat_id, "❌ Categoria indisponível. Volte ao menu e tente novamente.", $this->smm_back_menu_keyboard());
            return;
        }
        $services = $this->model->get_services_by_category($category_id);
        if (empty($services)) {
            $tg->send_message($chat_id, "❌ Nenhum pacote disponível nesta categoria no momento.", $this->smm_back_menu_keyboard());
            return;
        }
        $network_id = (int)$category->sncate_id;
        $this->model->set_state((int)$bot->id, $user_id, array(
            'state' => 'choosing_service', 'network_id' => $network_id, 'category_id' => $category_id,
            'service_ids' => null, 'quantity' => null, 'is_custom_quantity' => 0,
            'link' => null, 'email' => null, 'smm_order_id' => null, 'page' => 0,
        ));
        $keyboard = array();
        foreach ($services as $s) {
            $price = service_final_price($s->price, $s->discount);
            $keyboard[] = array(array(
                'text' => number_format((int)$s->quantity, 0, ',', '.') . ' — R$ ' . number_format($price, 2, ',', '.'),
                'callback_data' => 'smm_s_' . $s->ids,
            ));
        }
        $keyboard[] = array(array('text' => '✏️ Outra quantidade', 'callback_data' => 'smm_custom'));
        $keyboard[] = array(array('text' => '⬅️ Categorias', 'callback_data' => 'smm_n_' . $network_id));
        $text = "📦 " . $category->name . "\n\nEscolha o pacote (valores por pacote):";
        $tg->send_message($chat_id, $text, array('inline_keyboard' => $keyboard));
    }

    private function choose_service($tg, $bot, $chat_id, $user_id, $ids)
    {
        $service = $this->model->get_service_by_ids($ids);
        if (empty($service)) {
            $tg->send_message($chat_id, "❌ Pacote indisponível. Volte ao menu e tente novamente.", $this->smm_back_menu_keyboard());
            return;
        }
        $price = service_final_price($service->price, $service->discount);
        // set_state faz update parcial: só os campos passados mudam;
        // rede/categoria do passo anterior são preservados.
        $this->model->set_state((int)$bot->id, $user_id, array(
            'state' => 'awaiting_link',
            'service_ids' => $service->ids,
            'quantity' => (int)$service->quantity,
            'is_custom_quantity' => 0,
        ));
        $state = $this->model->get_state((int)$bot->id, $user_id);
        $network_id = !empty($state->network_id) ? (int)$state->network_id : $this->network_id_for_service($service);
        $name = sg_short_name($service->name);
        $text = "🛒 " . $name . "\n"
            . "📦 Quantidade: " . number_format((int)$service->quantity, 0, ',', '.') . "\n"
            . "💰 Valor: R$ " . number_format($price, 2, ',', '.') . "\n\n"
            . "Agora cole o link do perfil ou da postagem que vai receber:\n\n"
            . "⚠️ Deixe o perfil/vídeo público, senão o pedido não é entregue.";
        $tg->send_message($chat_id, $text, $this->smm_back_menu_keyboard());
    }

    private function network_id_for_service($service)
    {
        $cat = $this->model->get_category((int)$service->cate_id);
        return !empty($cat) ? (int)$cat->sncate_id : 1;
    }

    private function ask_custom_quantity($tg, $bot, $chat_id, $user_id)
    {
        $state = $this->model->get_state((int)$bot->id, $user_id);
        if (empty($state) || empty($state->category_id)) {
            $tg->send_message($chat_id, "❌ Escolha a categoria novamente.", $this->smm_back_menu_keyboard());
            return;
        }
        $group = $this->model->get_services_by_category((int)$state->category_id);
        if (empty($group)) {
            $tg->send_message($chat_id, "❌ Nenhum pacote disponível nesta categoria no momento.", $this->smm_back_menu_keyboard());
            return;
        }
        $base = $this->base_service($group);
        list($min, $max) = custom_quantity_bounds($base, $group);
        $this->model->set_state((int)$bot->id, $user_id, array('state' => 'awaiting_custom_quantity'));
        $tg->send_message(
            $chat_id,
            "✏️ Outra quantidade\n\nDigite a quantidade desejada (somente números).\n"
            . "Mínimo: " . number_format($min, 0, ',', '.') . " • Máximo: " . number_format($max, 0, ',', '.') . ".",
            $this->smm_back_menu_keyboard()
        );
    }

    /** Serviço-base do grupo: o de menor quantidade (regra do site). */
    private function base_service($group_services)
    {
        $base = $group_services[0];
        foreach ($group_services as $svc) {
            if ((int)$svc->quantity > 0 && (int)$svc->quantity < (int)$base->quantity) {
                $base = $svc;
            }
        }
        return $base;
    }

    private function process_custom_quantity($tg, $bot, $chat_id, $user_id, $username, $text, $state)
    {
        if (empty($state->category_id)) {
            $this->model->clear_state((int)$bot->id, $user_id);
            $tg->send_message($chat_id, "❌ Escolha a categoria novamente.", $this->smm_back_menu_keyboard());
            return;
        }
        $group = $this->model->get_services_by_category((int)$state->category_id);
        $base = $this->base_service($group);
        $check = validate_custom_quantity($base, $group, $text);
        if (!$check['valid']) {
            $tg->send_message(
                $chat_id,
                "❌ " . $check['message'] . "\nDigite outra quantidade (mín. "
                . number_format($check['min'], 0, ',', '.') . ", máx. "
                . number_format($check['max'], 0, ',', '.') . ").",
                $this->smm_back_menu_keyboard()
            );
            return;
        }
        $this->model->set_state((int)$bot->id, $user_id, array(
            'state' => 'awaiting_link',
            'service_ids' => $base->ids,
            'quantity' => (int)$check['quantity'],
            'is_custom_quantity' => 1,
        ));
        $name = sg_short_name($base->name);
        $text_out = "🛒 " . $name . "\n"
            . "📦 Quantidade: " . number_format((int)$check['quantity'], 0, ',', '.') . "\n"
            . "💰 Valor: R$ " . number_format((float)$check['total'], 2, ',', '.') . "\n\n"
            . "Agora cole o link do perfil ou da postagem que vai receber:\n\n"
            . "⚠️ Deixe o perfil/vídeo público, senão o pedido não é entregue.";
        $tg->send_message($chat_id, $text_out, $this->smm_back_menu_keyboard());
    }

    private function confirm_custom_quantity($tg, $bot, $chat_id, $user_id)
    {
        // O passo de quantidade personalizada já valida ao digitar e vai
        // direto para o link; este callback só existe como segurança caso
        // o usuário toque num botão antigo.
        $state = $this->model->get_state((int)$bot->id, $user_id);
        if (empty($state) || $state->state !== 'awaiting_custom_quantity') {
            $this->send_smm_menu($tg, $bot, $chat_id, $user_id);
            return;
        }
        $tg->send_message($chat_id, "Digite a quantidade desejada (somente números).", $this->smm_back_menu_keyboard());
    }

    /* ================= Link / e-mail / Pix ================= */

    private function process_link($tg, $bot, $chat_id, $user_id, $username, $text, $state)
    {
        $network_id = !empty($state->network_id) ? (int)$state->network_id : 1;
        $check = smm_validate_link($network_id, $text);
        if ($check['status'] === 'invalid' || $check['status'] === 'private') {
            $tg->send_message($chat_id, "❌ " . $check['message'], $this->smm_back_menu_keyboard());
            return;
        }
        $this->model->set_state((int)$bot->id, $user_id, array(
            'state' => 'awaiting_email',
            'link' => $check['link'],
        ));
        $msg = "🔗 Link recebido!";
        if ($check['status'] === 'unknown') {
            $msg .= "\n⚠️ " . $check['message'] . " Vou seguir mesmo assim — confira se o link está certo.";
        } elseif (!empty($check['message'])) {
            $msg .= "\n" . $check['message'];
        }
        $msg .= "\n\nPara gerar o Pix, digite seu e-mail:";
        $tg->send_message($chat_id, $msg, $this->smm_back_menu_keyboard());
    }

    private function process_email($tg, $bot, $chat_id, $user_id, $username, $text, $state)
    {
        $email = trim((string)$text);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $tg->send_message($chat_id, "❌ Esse e-mail não parece válido. Digite um e-mail válido para gerar o Pix (ex.: voce@email.com).", $this->smm_back_menu_keyboard());
            return;
        }
        $this->model->set_state((int)$bot->id, $user_id, array('email' => $email));
        $this->create_pix($tg, $bot, $chat_id, $user_id, $username, $email);
    }

    /**
     * Gera o Pix: (a) usuário em general_users se novo; (b) transação
     * status 0 em general_transaction_logs com order_details do bot;
     * (c) Pix no MP com notification_url = checkout/mercadopago/cron;
     * (d) ledger smm_bot_orders. Duplo toque reexibe o Pix existente.
     */
    private function create_pix($tg, $bot, $chat_id, $user_id, $username, $email)
    {
        $state = $this->model->get_state((int)$bot->id, $user_id);
        if (empty($state) || empty($state->service_ids) || empty($state->quantity) || empty($state->link)) {
            $this->model->clear_state((int)$bot->id, $user_id);
            $tg->send_message($chat_id, "❌ Pedido expirado ou inválido. Volte ao menu e comece novamente.", $this->smm_back_menu_keyboard());
            return;
        }

        // Duplo toque no confirmar: Pix já existe → só reexibe.
        $existing = $this->model->get_pending_ledger_for_state((int)$bot->id, $user_id);
        if (!empty($existing)) {
            $this->send_pix($tg, $chat_id, $existing);
            return;
        }

        // Pix em geração por outra mensagem igual simultânea (o e-mail
        // chegou 2x enquanto a 1ª chamada ainda falava com o MP): não
        // criar um segundo Pix — avisa e aguarda o primeiro terminar.
        $inflight = $this->model->get_inflight_ledger_for_state((int)$bot->id, $user_id);
        if (!empty($inflight)) {
            $tg->send_message($chat_id, "⏳ Gerando seu Pix, aguarde um instante...", $this->smm_back_menu_keyboard());
            return;
        }

        $service = $this->model->get_service_by_ids($state->service_ids);
        if (empty($service)) {
            $tg->send_message($chat_id, "❌ Serviço indisponível no momento. Volte ao menu e tente novamente.", $this->smm_back_menu_keyboard());
            return;
        }
        $group = $this->model->get_services_by_category((int)$service->cate_id);
        $base = $this->base_service($group);
        $is_custom = !empty($state->is_custom_quantity);
        if ($is_custom) {
            $check = validate_custom_quantity($base, $group, (string)$state->quantity);
            if (!$check['valid']) {
                $tg->send_message($chat_id, "❌ " . $check['message'], $this->smm_back_menu_keyboard());
                return;
            }
            $amount = (float)$check['total'];
            $custom_quantity = (int)$check['quantity'];
        } else {
            $amount = (float)service_final_price($service->price, $service->discount);
            $custom_quantity = null;
        }
        if ($amount <= 0) {
            $tg->send_message($chat_id, "❌ Não foi possível calcular o valor. Tente novamente.", $this->smm_back_menu_keyboard());
            return;
        }
        $quantity = (int)$state->quantity;

        // (a) Usuário do painel (mesmo padrão de create_payment()).
        $user_row = $this->ci->db->select('id')->from('general_users')->where('email', $email)->get()->row();
        if (empty($user_row)) {
            $max_row = $this->ci->db->select('MAX(id) as max_id')->from('general_users')->get()->row();
            $next_user_id = (!empty($max_row) && $max_row->max_id !== null) ? ((int)$max_row->max_id + 1) : 1;
            $this->ci->db->insert('general_users', array(
                'id' => $next_user_id,
                'ids' => ids(),
                'whatsapp' => '',
                'email' => $email,
                'total_orders' => 0,
                'total_spent' => 0,
                'history_ip' => get_client_ip(),
                'changed' => NOW,
                'created' => NOW,
            ));
            $panel_user_id = $next_user_id;
        } else {
            $panel_user_id = (int)$user_row->id;
        }

        // (b) Transação status 0 (o pedido nasce no cron do MP).
        // Entropia aleatória na referência: dois Pix do mesmo
        // serviço/valor no mesmo segundo teriam a mesma referência.
        $transaction_id = sha1(time() . '|' . $service->name . '|1|' . $amount . '|' . bin2hex(random_bytes(8)));
        $order_details = array(
            'item_ids' => $service->ids,
            'link' => $state->link,
            'coupon_code' => '',
            'coupon_discount' => 0,
            'custom_quantity' => $custom_quantity,
            'affiliate_id' => 0,
            'source' => 'telegram_bot',
            'bot_slug' => $bot->slug,
            'bot_id' => (int)$bot->id,
            'bot_username' => $bot->bot_username,
            'telegram_user_id' => $user_id,
            'telegram_username' => $username,
        );
        $max_tx = $this->ci->db->select('MAX(id) as max_id')->from('general_transaction_logs')->get()->row();
        $next_tx_id = (!empty($max_tx) && $max_tx->max_id !== null) ? ((int)$max_tx->max_id + 1) : 1;
        $this->ci->db->insert('general_transaction_logs', array(
            'id' => $next_tx_id,
            'ids' => ids(),
            'uid' => $panel_user_id,
            'order_id' => null,
            'type' => 'mercadopagopix',
            'transaction_id' => $transaction_id,
            'transaction_fee' => null,
            'order_details' => json_encode($order_details),
            'amount' => $amount,
            'status' => 0,
            'created' => NOW,
        ));

        // (d) Ledger antes do MP — a idempotency key usa o id dele.
        $ledger_id = $this->model->create_ledger(array(
            'bot_id' => (int)$bot->id,
            'telegram_user_id' => $user_id,
            'telegram_username' => $username,
            'service_id' => (int)$service->id,
            'service_ids' => $service->ids,
            'quantity' => $quantity,
            'amount' => $amount,
            'link' => $state->link,
            'email' => $email,
            'mp_external_reference' => $transaction_id,
            'transaction_id' => $transaction_id,
            'status' => 'awaiting_payment',
        ));
        $this->model->set_state((int)$bot->id, $user_id, array('smm_order_id' => $ledger_id));

        // (c) Pix no Mercado Pago.
        $mp = new Gb7store_mp($this->mp_access_token(), '');
        if (!$mp->has_token()) {
            $this->model->update_ledger($ledger_id, array('status' => 'cancelled'));
            $this->model->log('purchase_error', 'Ledger #' . $ledger_id . ': sem Access Token do Mercado Pago', null);
            $tg->send_message($chat_id, "❌ Pagamento indisponível no momento. Tente novamente mais tarde.", $this->smm_back_menu_keyboard());
            return;
        }
        $display = sg_short_name($service->name) . ' (' . number_format($quantity, 0, ',', '.') . ') (pedido SMM)';
        $payment = $mp->create_pix_payment(
            $amount,
            'SEGUE INSTAA — ' . $display,
            $transaction_id,
            cn('checkout/mercadopago/cron'),
            $email,
            'smmbot_' . $ledger_id
        );
        if (empty($payment)) {
            $this->model->update_ledger($ledger_id, array('status' => 'cancelled'));
            $this->model->log('purchase_error', 'Ledger #' . $ledger_id . ': falha ao criar Pix — ' . $mp->last_error, null);
            $tg->send_message($chat_id, "❌ Não foi possível gerar o Pix agora (" . $mp->last_error . "). Tente novamente em instantes.", $this->smm_back_menu_keyboard());
            return;
        }
        $tx = isset($payment->point_of_interaction->transaction_data)
            ? $payment->point_of_interaction->transaction_data : null;
        $copia_cola = (!empty($tx->qr_code)) ? (string)$tx->qr_code : '';
        $qr_base64 = (!empty($tx->qr_code_base64)) ? (string)$tx->qr_code_base64 : '';
        if ($copia_cola === '') {
            $this->model->update_ledger($ledger_id, array('status' => 'cancelled'));
            $this->model->log('purchase_error', 'Ledger #' . $ledger_id . ': MP não devolveu QR Code Pix', null);
            $tg->send_message($chat_id, "❌ Não foi possível gerar o Pix agora. Tente novamente em instantes.", $this->smm_back_menu_keyboard());
            return;
        }

        $this->model->update_ledger($ledger_id, array(
            'mp_payment_id' => (string)$payment->id,
            'pix_qr_code' => $qr_base64,
            'pix_copia_cola' => $copia_cola,
        ));
        $this->model->set_state((int)$bot->id, $user_id, array('state' => 'awaiting_payment'));

        $ledger = $this->model->get_ledger($ledger_id);
        $this->send_pix($tg, $chat_id, $ledger);
        telegram_notify("🧾 Pix gerado [BOT @" . $bot->bot_username . "] — R$ " . number_format($amount, 2, ',', '.') . " — " . $display . " — @" . ($username !== null && $username !== '' ? $username : $user_id) . " (aguardando pagamento)");
        $this->model->log('purchase', 'Ledger #' . $ledger_id . ' — Pix gerado (R$ ' . number_format($amount, 2, ',', '.') . ')', null);
    }

    /** Access Token do MP: o da GB7 STORE tem prioridade; senão, o do painel. */
    private function mp_access_token()
    {
        $row = $this->ci->db->select('value')->from('gb7store_settings')->where('key', 'mp_access_token')->get()->row();
        if (!empty($row) && trim((string)$row->value) !== '') {
            return trim((string)$row->value);
        }
        return trim((string)get_option('mercadopago_access_token', ''));
    }

    private function send_pix($tg, $chat_id, $ledger)
    {
        $service = $this->model->get_service((int)$ledger->service_id);
        $name = !empty($service) ? sg_short_name($service->name) : 'Serviço SMM';
        $text_out = "🧾 Pedido SMM #" . (int)$ledger->id . " — " . $name . "\n"
            . "📦 Quantidade: " . number_format((int)$ledger->quantity, 0, ',', '.') . "\n"
            . "💰 Valor: R$ " . number_format((float)$ledger->amount, 2, ',', '.') . "\n\n"
            . "Escaneie o QR Code ou toque em ✅ Copiar Pix.\n\n"
            . "⏰ O Pix expira em alguns minutos. Assim que o pagamento for confirmado, o pedido é enviado automaticamente.";
        $keyboard = $this->smm_pix_keyboard($ledger);
        if (!empty($ledger->pix_qr_code)) {
            $tmp = tempnam(sys_get_temp_dir(), 'smmqr_');
            file_put_contents($tmp, base64_decode($ledger->pix_qr_code));
            $result = $tg->send_photo($chat_id, $tmp, $text_out, $keyboard);
            @unlink($tmp);
            if (empty($result['ok'])) {
                $desc = isset($result['description']) ? (string)$result['description'] : 'erro desconhecido';
                $this->model->log('telegram_error', 'Falha ao enviar foto do QR do ledger #' . $ledger->id . ': ' . $desc, null);
                $tg->send_message($chat_id, $text_out, $keyboard);
            }
        } else {
            $tg->send_message($chat_id, $text_out, $keyboard);
        }
        if (!empty($ledger->pix_copia_cola)) {
            $tg->send_message($chat_id, "Código Pix (copia e cola):\n<code>" . htmlspecialchars($ledger->pix_copia_cola, ENT_QUOTES, 'UTF-8') . "</code>", null, 'HTML');
        }
    }

    private function smm_pix_keyboard($ledger)
    {
        $keyboard = array();
        $copia_cola = trim((string)$ledger->pix_copia_cola);
        if ($copia_cola !== '' && mb_strlen($copia_cola, 'UTF-8') <= 256) {
            $keyboard[] = array(array('text' => '✅ Copiar Pix', 'copy_text' => array('text' => $copia_cola)));
        }
        $keyboard[] = array(array('text' => '❌ Cancelar pedido', 'callback_data' => 'smm_cancel_' . (int)$ledger->id));
        $keyboard[] = array(array('text' => '⬅️ Voltar ao menu', 'callback_data' => 'smm_menu'));
        return array('inline_keyboard' => $keyboard);
    }

    private function resend_pix_or_menu($tg, $bot, $chat_id, $user_id, $state)
    {
        $ledger = $this->model->get_pending_ledger_for_state((int)$bot->id, $user_id);
        if (!empty($ledger)) {
            $this->send_pix($tg, $chat_id, $ledger);
            return;
        }
        $this->send_smm_menu($tg, $bot, $chat_id, $user_id);
    }

    private function resend_pix($tg, $bot, $chat_id, $user_id, $ledger_id)
    {
        $ledger = $this->model->get_ledger($ledger_id);
        if (empty($ledger) || (int)$ledger->telegram_user_id !== $user_id || (int)$ledger->bot_id !== (int)$bot->id) {
            $tg->send_message($chat_id, "❌ Pedido não encontrado.", $this->smm_back_menu_keyboard());
            return;
        }
        if ($ledger->status !== 'awaiting_payment' || empty($ledger->pix_copia_cola)) {
            $tg->send_message($chat_id, "Esse Pix não está mais disponível. Faça um novo pedido no menu.", $this->smm_back_menu_keyboard());
            return;
        }
        $this->send_pix($tg, $chat_id, $ledger);
    }

    /* ================= Meus pedidos / suporte / cancelar ================= */

    private function send_my_orders($tg, $bot, $chat_id, $user_id)
    {
        $ledgers = $this->model->get_user_ledgers((int)$bot->id, $user_id, 5);
        if (empty($ledgers)) {
            $tg->send_message($chat_id, "📦 Meus pedidos\n\nVocê ainda não tem pedidos neste bot. Volte ao menu e faça sua primeira compra!", $this->smm_back_menu_keyboard());
            return;
        }
        $labels = array(
            'pending'    => '⏳ Aguardando envio',
            'processing' => '🚀 Em andamento',
            'inprogress' => '🚀 Em andamento',
            'active'     => '🚀 Em andamento',
            'completed'  => '✅ Concluído',
            'partial'    => '⚠️ Parcial',
            'canceled'   => '❌ Cancelado',
            'refunded'   => '❌ Reembolsado',
            'awaiting'   => '⏳ Aguardando pagamento',
        );
        $lines = array("📦 Meus pedidos\n");
        $keyboard = array();
        foreach ($ledgers as $l) {
            $name = !empty($l->service_name) ? sg_short_name($l->service_name) : 'Serviço SMM';
            if ($l->status === 'awaiting_payment') {
                $status = '⏳ Aguardando pagamento';
                $keyboard[] = array(array('text' => '🧾 Ver Pix do pedido #' . (int)$l->id, 'callback_data' => 'smm_pix_' . (int)$l->id));
            } elseif ($l->status === 'approved' && !empty($l->panel_status)) {
                $status = isset($labels[$l->panel_status]) ? $labels[$l->panel_status] : $l->panel_status;
            } elseif ($l->status === 'approved') {
                $status = '✅ Pagamento aprovado';
            } elseif ($l->status === 'cancelled') {
                $status = '❌ Cancelado';
            } else {
                $status = '⏳ Expirado';
            }
            $lines[] = "#" . (int)$l->id . " — " . $name . " (" . number_format((int)$l->quantity, 0, ',', '.') . ") — R$ " . number_format((float)$l->amount, 2, ',', '.');
            $lines[] = "   " . $status . (!empty($l->smm_order_id) ? " • pedido #" . (int)$l->smm_order_id : "") . " • " . date('d/m/Y H:i', strtotime($l->created));
            $lines[] = "";
        }
        $keyboard[] = array(array('text' => '⬅️ Voltar ao menu', 'callback_data' => 'smm_menu'));
        $tg->send_message($chat_id, implode("\n", $lines), array('inline_keyboard' => $keyboard));
    }

    private function send_support($tg, $bot, $chat_id)
    {
        $support = trim((string)$bot->support_username);
        if ($support === '') {
            $row = $this->ci->db->select('value')->from('gb7store_settings')->where('key', 'support_username')->get()->row();
            $support = !empty($row) ? trim((string)$row->value) : '';
        }
        if ($support !== '') {
            $support = ltrim($support, '@');
            $text = "💬 Suporte\n\nFale com a gente no Telegram: https://t.me/" . $support . "\n\nInforme o número do seu pedido para agilizar o atendimento.";
        } else {
            $text = "💬 Suporte\n\nFale com a gente pelo site: " . base_url() . "\n\nInforme o número do seu pedido para agilizar o atendimento.";
        }
        $tg->send_message($chat_id, $text, $this->smm_back_menu_keyboard());
    }

    private function cancel_ledger($tg, $bot, $chat_id, $user_id, $ledger_id)
    {
        $ledger = $this->model->get_ledger($ledger_id);
        if (empty($ledger) || (int)$ledger->telegram_user_id !== $user_id || (int)$ledger->bot_id !== (int)$bot->id) {
            $tg->send_message($chat_id, "❌ Pedido não encontrado.", $this->smm_back_menu_keyboard());
            return;
        }
        if ($ledger->status !== 'awaiting_payment') {
            $tg->send_message($chat_id, "Esse pedido já foi processado e não pode mais ser cancelado.", $this->smm_back_menu_keyboard());
            return;
        }
        if (!empty($ledger->mp_payment_id)) {
            $mp = new Gb7store_mp($this->mp_access_token(), '');
            $payment = $mp->has_token() ? $mp->get_payment((string)$ledger->mp_payment_id) : null;
            if (!empty($payment) && $payment->status === 'approved') {
                $tg->send_message($chat_id, "✅ O pagamento deste pedido já foi confirmado! O pedido está a caminho.", $this->smm_back_menu_keyboard());
                return;
            }
        }
        $this->model->update_ledger($ledger_id, array('status' => 'cancelled'));
        $this->model->clear_state((int)$bot->id, $user_id);
        $tg->send_message($chat_id, "❌ Pedido SMM #" . $ledger_id . " cancelado.");
        $this->send_smm_menu($tg, $bot, $chat_id, $user_id);
    }

    /* ================= Gancho do cron() do MP ================= */

    /**
     * Chamado por checkout/mercadopago/cron() após save_order() com
     * sucesso, só quando order_details.source = 'telegram_bot'.
     * Atualiza o ledger (approved + vínculo com orders.id) e avisa o
     * comprador no Telegram. Best-effort: nunca lança exceção.
     */
    public function handle_payment_approved($transaction_id, $order_id)
    {
        try {
            $ledger = $this->model->get_ledger_by_tx((string)$transaction_id);
            if (empty($ledger)) {
                return;
            }
            // Idempotente: cron() + reprocess() manual do mesmo pagamento
            // não avisam o comprador duas vezes nem regravam o ledger.
            if ($ledger->status === 'approved' && (int)$ledger->smm_order_id === (int)$order_id) {
                return;
            }
            $this->model->update_ledger((int)$ledger->id, array(
                'status' => 'approved',
                'smm_order_id' => (int)$order_id,
            ));
            $this->model->clear_state((int)$ledger->bot_id, (int)$ledger->telegram_user_id);
            $bot = $this->model->get_bot_by_id((int)$ledger->bot_id);
            if (empty($bot) || (int)$bot->status !== 1 || trim((string)$bot->bot_token) === '') {
                return;
            }
            $service = $this->model->get_service((int)$ledger->service_id);
            $name = !empty($service) ? sg_short_name($service->name) : 'Serviço SMM';
            $tg = new Gb7store_telegram($bot->bot_token);
            $tg->send_message(
                (int)$ledger->telegram_user_id,
                "✅ Pagamento aprovado! Pedido #" . (int)$order_id . " — " . $name
                . " (" . number_format((int)$ledger->quantity, 0, ',', '.') . ") — a caminho 🚀\n\n"
                . "Acompanhe em 📦 Meus pedidos.",
                $this->smm_back_menu_keyboard()
            );
        } catch (Exception $e) {
            // Best-effort: o pedido já foi criado; não quebrar o cron().
            log_message('error', 'smmbot handle_payment_approved falhou: ' . $e->getMessage());
        }
    }
}
