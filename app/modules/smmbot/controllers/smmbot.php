<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/gb7store/libraries/Gb7store_telegram.php';

/**
 * SMM BOT — Painel administrativo (dentro do admin do painel SMM).
 *
 * Rotas (HMVC): /smmbot/bots, /smmbot/orders.
 * Acesso por URL direta, como o GB7 STORE (sem registro na sidebar).
 * Todo o admin exige login de admin/suporte.
 *
 * O bot Guest (slug 'guest') também é gerenciado aqui: ao salvá-lo, o
 * token/secret/username/suporte/notify são espelhados em
 * gb7store_settings (fonte da verdade do Guest). O botão "Definir
 * webhook" do Guest aponta para a URL ATUAL dele
 * (checkout/gb7store/telegram) e não a altera.
 */
class smmbot extends MX_Controller
{
    public $module = 'smmbot';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('smmbot_model', 'model');

        if (!get_role('admin') && !get_role('supporter')) {
            redirect(cn('admin'));
        }
    }

    public function index()
    {
        redirect(cn('smmbot/bots'));
    }

    /* ---------------- Bots ---------------- */

    public function bots()
    {
        $bots = $this->model->get_bots();
        foreach ($bots as $b) {
            $b->token_masked = $this->model->mask_secret($b->bot_token);
            $b->secret_masked = $this->model->mask_secret($b->bot_secret_token);
            $b->webhook_url = ($b->slug === 'guest')
                ? cn('checkout/gb7store/telegram')
                : cn('checkout/smmbot/telegram/' . $b->slug);
        }
        $data = array(
            'module' => $this->module,
            'bots'   => $bots,
            'saved'  => get('saved'),
            'error'  => get('error'),
        );
        $this->template->build('bots', $data);
    }

    public function ajax_save_bot()
    {
        $bot_id = (int)$this->input->post('bot_id');
        $slug = strtolower(trim((string)$this->input->post('slug')));
        $slug = preg_replace('/[^a-z0-9_-]/', '', $slug);
        if ($slug === '') {
            ms(array('status' => 'error', 'message' => 'Informe o slug do bot (ex.: smm1, só letras, números, - e _)'));
        }
        $name = trim((string)$this->input->post('name'));
        if ($name === '') {
            $name = $slug;
        }
        // Slug em uso por outro bot?
        $other = $this->model->get_bot($slug);
        if (!empty($other) && (int)$other->id !== $bot_id) {
            ms(array('status' => 'error', 'message' => 'Esse slug já está em uso por outro bot'));
        }

        $bot_token = trim((string)$this->input->post('bot_token'));
        $bot_secret_token = trim((string)$this->input->post('bot_secret_token'));
        if ($bot_id <= 0 && $bot_token === '') {
            ms(array('status' => 'error', 'message' => 'Cole o token do bot criado no @BotFather'));
        }

        $saved_id = $this->model->save_bot(array(
            'slug'             => $slug,
            'name'             => $name,
            'bot_token'        => $bot_token,
            'bot_secret_token' => $bot_secret_token,
            'bot_username'     => trim((string)$this->input->post('bot_username')),
            'module_guest'     => $this->input->post('module_guest') ? 1 : 0,
            'module_smm'       => $this->input->post('module_smm') ? 1 : 0,
            'support_username' => trim((string)$this->input->post('support_username')),
            'notify_chat_id'   => trim((string)$this->input->post('notify_chat_id')),
        ), $bot_id > 0 ? $bot_id : null);

        if ($saved_id === false) {
            ms(array('status' => 'error', 'message' => 'Não foi possível salvar o bot'));
        }

        // Secret do webhook: gera um se ainda não existir.
        $bot = $this->model->get_bot_by_id($saved_id);
        if (empty($bot->bot_secret_token)) {
            $secret = bin2hex(random_bytes(24));
            $this->model->save_bot(array('slug' => $slug, 'bot_secret_token' => $secret), $saved_id);
        }

        $this->model->log('settings', 'Bot @' . $bot->bot_username . ' (' . $slug . ') salvo no admin', null);
        ms(array('status' => 'success', 'message' => 'Bot salvo'));
    }

    /** Define o webhook do Telegram apontando para o endpoint do bot. */
    public function ajax_set_webhook()
    {
        $bot_id = (int)$this->input->post('bot_id');
        $bot = $this->model->get_bot_by_id($bot_id);
        if (empty($bot)) {
            ms(array('status' => 'error', 'message' => 'Bot não encontrado'));
        }
        if (trim((string)$bot->bot_token) === '') {
            ms(array('status' => 'error', 'message' => 'Cole o token do bot primeiro e salve'));
        }

        $secret = trim((string)$bot->bot_secret_token);
        if ($secret === '') {
            $secret = bin2hex(random_bytes(24));
            $this->model->save_bot(array('slug' => $bot->slug, 'bot_secret_token' => $secret), $bot_id);
            $bot = $this->model->get_bot_by_id($bot_id);
        }

        // O Guest mantém a URL atual dele; bots SMM usam o endpoint por slug.
        $url = ($bot->slug === 'guest')
            ? cn('checkout/gb7store/telegram')
            : cn('checkout/smmbot/telegram/' . $bot->slug);

        $tg = new Gb7store_telegram($bot->bot_token);
        $result = $tg->set_webhook($url, $secret);

        if (!empty($result['ok'])) {
            $this->model->log('settings', 'Webhook do bot @' . $bot->bot_username . ' definido: ' . $url, null);
            ms(array('status' => 'success', 'message' => 'Webhook definido com sucesso! O bot já pode receber mensagens.'));
        }

        $desc = isset($result['description']) ? (string)$result['description'] : 'erro desconhecido';
        $this->model->log('settings', 'Falha ao definir webhook do bot @' . $bot->bot_username . ': ' . $desc, null);
        ms(array('status' => 'error', 'message' => 'Falha ao definir o webhook: ' . $desc));
    }

    public function ajax_toggle_bot()
    {
        $bot_id = (int)$this->input->post('bot_id');
        $new = $this->model->toggle_bot($bot_id);
        if ($new === false) {
            ms(array('status' => 'error', 'message' => 'Bot não encontrado'));
        }
        $this->model->log('settings', 'Bot #' . $bot_id . ($new ? ' ativado' : ' desativado'), null);
        ms(array('status' => 'success', 'message' => $new ? 'Bot ativado' : 'Bot desativado'));
    }

    public function ajax_delete_bot()
    {
        $bot_id = (int)$this->input->post('bot_id');
        $bot = $this->model->get_bot_by_id($bot_id);
        if (empty($bot)) {
            ms(array('status' => 'error', 'message' => 'Bot não encontrado'));
        }
        if ($bot->slug === 'guest') {
            ms(array('status' => 'error', 'message' => 'O bot Guest não pode ser excluído — desative-o se precisar'));
        }
        $result = $this->model->delete_bot($bot_id);
        if ($result === 'deleted') {
            $this->model->log('settings', 'Bot @' . $bot->bot_username . ' excluído', null);
            ms(array('status' => 'success', 'message' => 'Bot excluído'));
        }
        if ($result === 'deactivated') {
            $this->model->log('settings', 'Bot @' . $bot->bot_username . ' desativado (tinha pedidos)', null);
            ms(array('status' => 'success', 'message' => 'Bot desativado (ele já tinha pedidos, então o histórico foi preservado)'));
        }
        ms(array('status' => 'error', 'message' => 'Não foi possível excluir o bot'));
    }

    /* ---------------- Pedidos (ledger SMM) ---------------- */

    public function orders($status = '')
    {
        $allowed = array('', 'awaiting_payment', 'approved', 'cancelled', 'expired');
        if (!in_array($status, $allowed, true)) {
            $status = '';
        }
        $bot_id = (int)$this->input->get('bot_id');
        $data = array(
            'module' => $this->module,
            'orders' => $this->model->get_ledgers($bot_id > 0 ? $bot_id : null, $status, 100),
            'bots'   => $this->model->get_bots(),
            'status' => $status,
            'bot_id' => $bot_id,
            'saved'  => get('saved'),
            'error'  => get('error'),
        );
        $this->template->build('orders', $data);
    }
}
