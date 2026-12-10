<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/smmbot/libraries/Smmbot_flow.php';

/**
 * SMM BOT — Webhook público por slug (sem login de admin).
 *
 * POST /checkout/smmbot/telegram/<slug>
 *   Resolve o bot em smm_bots (slug + status=1), valida o header
 *   X-Telegram-Bot-Api-Secret-Token e despacha para o handler
 *   compartilhado Smmbot_flow. Bot inexistente/inativo: responde OK
 *   e ignora (sem erro, sem log de token). Secret divergente: 403.
 *
 * Privacidade: o bot só funciona no chat privado. Grupo recebe uma
 * recusa curta (/start) ou alerta (callback); nenhum produto, Pix ou
 * pedido aparece em grupo — mesma guarda do GB7 STORE (commit 44bf211).
 */
class webhook extends MX_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('smmbot_model', 'model');
    }

    public function telegram($slug = '')
    {
        $raw = file_get_contents('php://input');
        $update = json_decode($raw, true);
        if (!is_array($update)) {
            echo 'OK';
            return;
        }

        $bot = $this->model->get_bot((string)$slug);
        if (empty($bot) || (int)$bot->status !== 1 || (int)$bot->module_smm !== 1) {
            echo 'OK';
            return;
        }

        $secret = trim((string)$bot->bot_secret_token);
        if ($secret !== '') {
            $header = isset($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'])
                ? $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] : '';
            if (!hash_equals($secret, (string)$header)) {
                $this->model->log('telegram_webhook', 'Bot @' . $bot->bot_username . ': secret do Telegram inválido — update ignorado', null);
                http_response_code(403);
                echo 'Forbidden';
                return;
            }
        }

        $token = trim((string)$bot->bot_token);
        if ($token === '') {
            echo 'OK';
            return;
        }
        $tg = new Gb7store_telegram($token);
        $flow = new Smmbot_flow();

        if (isset($update['callback_query'])) {
            $this->handle_callback($tg, $flow, $bot, $update['callback_query']);
        } elseif (isset($update['message'])) {
            $this->handle_message($tg, $flow, $bot, $update['message']);
        }

        echo 'OK';
    }

    private function handle_message($tg, $flow, $bot, $message)
    {
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        if ($chat_id === null) {
            return;
        }
        $text = isset($message['text']) ? trim((string)$message['text']) : '';
        $chat_type = isset($message['chat']['type']) ? (string)$message['chat']['type'] : 'private';

        // Privacidade: só chat privado. /start em grupo recebe UMA
        // mensagem curta com o link do privado; resto é ignorado.
        if ($chat_type !== 'private') {
            if (strpos($text, '/start') === 0) {
                $username = ltrim(trim((string)$bot->bot_username), '@');
                $tg->send_message($chat_id, "👋 Olá! Este bot só funciona no chat privado.\n\nPara comprar, abra o bot no privado: https://t.me/" . $username);
                $this->model->log('telegram_webhook', 'Bot @' . $bot->bot_username . ' usado em grupo (' . $chat_type . ') — /start recusado', null);
            }
            return;
        }

        $flow->handle_message($tg, $bot, $message);
    }

    private function handle_callback($tg, $flow, $bot, $callback)
    {
        $message = isset($callback['message']) ? $callback['message'] : array();
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        if ($chat_id === null) {
            return;
        }
        $callback_id = isset($callback['id']) ? (string)$callback['id'] : '';
        $chat_type = isset($message['chat']['type']) ? (string)$message['chat']['type'] : 'private';

        // Privacidade: em grupo, o botão só recebe o alerta.
        if ($chat_type !== 'private') {
            $username = ltrim(trim((string)$bot->bot_username), '@');
            $tg->answer_callback($callback_id, 'Este bot só funciona no chat privado. Abra @' . $username . ' no privado.', true);
            return;
        }

        $flow->handle_callback($tg, $bot, $callback);
    }
}
