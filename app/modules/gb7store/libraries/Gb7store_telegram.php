<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * GB7 STORE — Cliente da API do Telegram (Bot API, via cURL).
 *
 * Uso: new Gb7store_telegram($token)
 *
 * Regras de segurança:
 * - O token NUNCA aparece em logs, mensagens de erro ou respostas.
 * - Timeouts curtos: falha de rede nunca pode travar o webhook.
 */
class Gb7store_telegram
{
    private $token;
    private $api_base;
    private $protect_content = false;

    /** Métodos de envio que aceitam protect_content na Bot API. */
    private static $protectable_methods = array(
        'sendMessage', 'sendPhoto', 'sendVideo', 'sendAnimation',
        'sendAudio', 'sendDocument', 'sendSticker', 'sendVideoNote',
        'sendVoice', 'sendLocation', 'sendVenue', 'sendContact',
        'sendPoll', 'sendDice', 'sendMediaGroup', 'copyMessage',
        'forwardMessage', 'sendInvoice', 'sendGame',
    );

    public function __construct($token = '')
    {
        $this->token = (string)$token;
        $this->api_base = 'https://api.telegram.org/bot' . $this->token . '/';
    }

    public function has_token()
    {
        return $this->token !== '';
    }

    /**
     * Liga/desliga a proteção de conteúdo (protect_content) em todos
     * os envios deste cliente: o Telegram bloqueia encaminhar, salvar
     * mídia e copiar o conteúdo nos clientes oficiais (e screenshot
     * no Android onde o cliente respeita a flag). Padrão: desligado —
     * só quem chama este método ativa (ex.: VIP BOT).
     */
    public function set_protect_content($enabled)
    {
        $this->protect_content = (bool)$enabled;
    }

    public function protect_content_enabled()
    {
        return $this->protect_content;
    }

    /** Injeta protect_content nos métodos de envio, se ligado. */
    protected function prepare_params($method, $params)
    {
        if ($this->protect_content
            && in_array($method, self::$protectable_methods, true)
            && !isset($params['protect_content'])) {
            $params['protect_content'] = true;
        }
        return $params;
    }

    /**
     * Chamada genérica à Bot API. $files = ['campo' => CURLFile].
     * Retorna o array decodificado ou array('ok' => false, 'error' => ...).
     */
    public function api($method, $params = array(), $files = array())
    {
        if ($this->token === '') {
            return array('ok' => false, 'error' => 'bot_token vazio');
        }

        $params = $this->prepare_params($method, $params);

        $url = $this->api_base . $method;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_POST, true);

        if (!empty($files)) {
            // Multipart: valores array (ex.: reply_markup) precisam ir como
            // string JSON, senão o cURL envia "Array" e o Telegram rejeita (400).
            $post = array();
            foreach ($params as $key => $value) {
                if (is_array($value)) {
                    $post[$key] = json_encode($value);
                } elseif (is_bool($value)) {
                    // Multipart: boolean vai como "true"/"false" (ex.: protect_content).
                    $post[$key] = $value ? 'true' : 'false';
                } else {
                    $post[$key] = $value;
                }
            }
            foreach ($files as $field => $file) {
                $post[$field] = $file;
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        }

        $response = curl_exec($ch);
        $http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curl_error !== '') {
            return array('ok' => false, 'error' => 'curl: ' . $curl_error, 'http_code' => $http_code);
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return array('ok' => false, 'error' => 'resposta invalida do Telegram', 'http_code' => $http_code);
        }
        return $decoded;
    }

    /**
     * Baixa um arquivo recebido pelo bot (getFile + download).
     * A Bot API só permite baixar arquivos de até 20 MB; acima disso
     * retorna ok=false e o chamador deve guardar só o file_id.
     * Retorna array('ok' => bool, 'data' => string, 'size' => int, 'error' => string).
     */
    public function download_file($file_id, $max_bytes = 20971520)
    {
        if ($this->token === '' || trim((string)$file_id) === '') {
            return array('ok' => false, 'error' => 'file_id vazio');
        }
        $info = $this->api('getFile', array('file_id' => (string)$file_id));
        if (empty($info['ok']) || empty($info['result']['file_path'])) {
            $desc = isset($info['description']) ? $info['description'] : (isset($info['error']) ? $info['error'] : 'erro desconhecido');
            return array('ok' => false, 'error' => 'getFile: ' . $desc);
        }
        $size = isset($info['result']['file_size']) ? (int)$info['result']['file_size'] : 0;
        if ($size > (int)$max_bytes) {
            return array('ok' => false, 'error' => 'arquivo acima do limite de download da Bot API (20 MB)', 'size' => $size);
        }
        $url = 'https://api.telegram.org/file/bot' . $this->token . '/' . $info['result']['file_path'];
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $data = curl_exec($ch);
        $http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        if ($data === false || $curl_error !== '' || $http_code !== 200 || $data === '') {
            return array('ok' => false, 'error' => 'download falhou (HTTP ' . $http_code . ')');
        }
        return array('ok' => true, 'data' => $data, 'size' => strlen($data));
    }

    public function send_message($chat_id, $text, $reply_markup = null, $parse_mode = null)
    {
        $params = array('chat_id' => $chat_id, 'text' => $text);
        if ($reply_markup !== null) {
            $params['reply_markup'] = $reply_markup;
        }
        if ($parse_mode !== null && $parse_mode !== '') {
            $params['parse_mode'] = $parse_mode;
        }
        return $this->api('sendMessage', $params);
    }

    public function send_photo($chat_id, $file_path, $caption = null, $reply_markup = null, $mime = 'image/png', $filename = 'photo.png', $parse_mode = null)
    {
        $params = array('chat_id' => $chat_id);
        if ($caption !== null && $caption !== '') {
            $params['caption'] = $caption;
        }
        if ($parse_mode !== null && $parse_mode !== '') {
            $params['parse_mode'] = $parse_mode;
        }
        if ($reply_markup !== null) {
            $params['reply_markup'] = $reply_markup;
        }
        $files = array('photo' => new CURLFile($file_path, $mime, $filename));
        return $this->api('sendPhoto', $params, $files);
    }

    public function send_document($chat_id, $file_path, $filename, $mime = 'application/octet-stream', $caption = null)
    {
        $params = array('chat_id' => $chat_id);
        if ($caption !== null && $caption !== '') {
            $params['caption'] = $caption;
        }
        $files = array('document' => new CURLFile($file_path, $mime, $filename));
        return $this->api('sendDocument', $params, $files);
    }

    public function answer_callback($callback_query_id, $text = null, $show_alert = false)
    {
        $params = array('callback_query_id' => $callback_query_id);
        if ($text !== null && $text !== '') {
            $params['text'] = $text;
        }
        if ($show_alert) {
            $params['show_alert'] = true;
        }
        return $this->api('answerCallbackQuery', $params);
    }

    public function edit_message_text($chat_id, $message_id, $text, $reply_markup = null)
    {
        $params = array(
            'chat_id'    => $chat_id,
            'message_id' => $message_id,
            'text'       => $text,
        );
        if ($reply_markup !== null) {
            $params['reply_markup'] = $reply_markup;
        }
        return $this->api('editMessageText', $params);
    }

    public function set_webhook($url, $secret_token = '')
    {
        $params = array(
            'url' => $url,
            'allowed_updates' => array('message', 'callback_query'),
        );
        if ($secret_token !== '') {
            $params['secret_token'] = $secret_token;
        }
        return $this->api('setWebhook', $params);
    }

    /** Teclado inline principal do bot (sem catálogo: produto único). */
    public static function main_menu_keyboard()
    {
        return array(
            'inline_keyboard' => array(
                array(array('text' => '🚀 Seguidores, curtidas e views', 'callback_data' => 'smm_menu')),
                array(array('text' => '📦 Minhas compras', 'callback_data' => 'myorders')),
                array(array('text' => '💬 Suporte', 'callback_data' => 'support')),
            ),
        );
    }

    /** Teclado do produto único: comprar + minhas compras + suporte. */
    public static function product_keyboard($product)
    {
        return array(
            'inline_keyboard' => array(
                array(array('text' => '🛒 Comprar agora', 'callback_data' => 'buy_' . $product->ids)),
                array(array('text' => '🚀 Seguidores, curtidas e views', 'callback_data' => 'smm_menu')),
                array(array('text' => '📦 Minhas compras', 'callback_data' => 'myorders')),
                array(array('text' => '💬 Suporte', 'callback_data' => 'support')),
            ),
        );
    }

    /** Teclado da mensagem do Pix: copiar o código, cancelar ou voltar. */
    public static function pix_keyboard($order_id, $copia_cola = '')
    {
        $keyboard = array();
        $copia_cola = trim((string)$copia_cola);
        // Botão copy_text (limite da Bot API: 256 caracteres). Sem ele,
        // o código segue na mensagem separada em bloco de código.
        if ($copia_cola !== '' && mb_strlen($copia_cola, 'UTF-8') <= 256) {
            $keyboard[] = array(array('text' => '✅ Copiar Pix', 'copy_text' => array('text' => $copia_cola)));
        }
        $keyboard[] = array(array('text' => '❌ Cancelar pedido', 'callback_data' => 'cancel_order_' . (int)$order_id));
        $keyboard[] = array(array('text' => '⬅️ Voltar ao menu', 'callback_data' => 'menu'));
        return array('inline_keyboard' => $keyboard);
    }

    /** Teclado com um botão de copiar por conteúdo (copy_text, limite 256 caracteres). */
    public static function copy_keyboard($contents)
    {
        $contents = is_array($contents) ? array_values($contents) : array($contents);
        $n = count($contents);
        $keyboard = array();
        foreach ($contents as $i => $c) {
            $c = trim((string)$c);
            // Nunca truncar o conteúdo para caber: sem botão se passar de 256.
            if ($c === '' || mb_strlen($c, 'UTF-8') > 256) {
                continue;
            }
            $label = ($n > 1) ? ('📋 Copiar ' . ($i + 1)) : '📋 Copiar';
            $keyboard[] = array(array('text' => $label, 'copy_text' => array('text' => $c)));
        }
        return empty($keyboard) ? null : array('inline_keyboard' => $keyboard);
    }

    /** Teclado com botão "Voltar ao menu". */
    public static function back_menu_keyboard()
    {
        return array(
            'inline_keyboard' => array(
                array(array('text' => '⬅️ Voltar ao menu', 'callback_data' => 'menu')),
            ),
        );
    }
}
