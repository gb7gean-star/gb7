<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/gb7store/libraries/Gb7store_telegram.php';
require_once APPPATH . 'modules/gb7store/libraries/Gb7store_mp.php';

/**
 * VIP BOT +18 — Fluxo dos dois bots e regras da assinatura.
 *
 * - Bot de divulgação: /start envia vídeo + mensagem + botão para o
 *   bot de vendas (deep link t.me/<vendas>?start=vip).
 * - Bot de vendas: confirmação de maioridade -> plano -> e-mail ->
 *   Pix Mercado Pago -> convite único (createChatInviteLink,
 *   member_limit=1, 24h) -> assinatura com vencimento.
 * - Ativação idempotente por mp_payment_id: o mesmo pagamento nunca
 *   ativa duas vezes. Renovação estende a assinatura ativa.
 * - Rotina de vencidos: remove do grupo (ban + unban) quem venceu.
 *
 * Privacidade: os dois bots só funcionam no chat privado.
 */
class Vipbot_flow
{
    private $model;

    /**
     * Fábrica do cliente Telegram (callable que recebe o token).
     * Existe para os testes locais injetarem um cliente falso;
     * em produção fica null e o cliente real é usado.
     */
    public $telegram_factory = null;

    public function __construct($model)
    {
        $this->model = $model;
    }

    /* ---------------- Utilidades ---------------- */

    private function make_telegram($token)
    {
        if ($this->telegram_factory !== null) {
            $tg = call_user_func($this->telegram_factory, $token);
        } else {
            $tg = new Gb7store_telegram($token);
        }
        $tg->set_protect_content($this->model->protect_content());
        return $tg;
    }

    public function promo_bot()
    {
        $token = trim((string)$this->model->get_setting('promo_bot_token', ''));
        if ($token === '') {
            return null;
        }
        return $this->make_telegram($token);
    }

    public function sales_bot()
    {
        $token = trim((string)$this->model->get_setting('sales_bot_token', ''));
        if ($token === '') {
            return null;
        }
        return $this->make_telegram($token);
    }

    /** Bot de upload: recebe as mídias do admin e alimenta a fila. */
    public function upload_bot()
    {
        $token = trim((string)$this->model->get_setting('upload_bot_token', ''));
        if ($token === '') {
            return null;
        }
        return $this->make_telegram($token);
    }

    public function sales_username()
    {
        return ltrim(trim((string)$this->model->get_setting('sales_bot_username', '')), '@');
    }

    public function vip_chat_id()
    {
        return trim((string)$this->model->get_setting('vip_chat_id', ''));
    }

    private function money($value)
    {
        return 'R$ ' . number_format((float)$value, 2, ',', '.');
    }

    /* ---------------- Desconto fixo de 50% (sem prazo) ---------------- */

    /** Preço cheio de referência do plano. Sem cheio cadastrado, vale o preço. */
    public static function full_price($plan)
    {
        $full = isset($plan->full_price) ? (float)$plan->full_price : 0;
        return $full > 0 ? $full : (float)$plan->price;
    }

    /** Percentual de desconto do plano (0 quando não há desconto). */
    public static function discount_pct($plan)
    {
        $full = self::full_price($plan);
        $price = (float)$plan->price;
        if ($full <= $price || $full <= 0) {
            return 0;
        }
        return (int)round((1 - ($price / $full)) * 100);
    }

    /** Preço cobrado: o valor com desconto é fixo e vale a qualquer hora. */
    public static function effective_price($plan)
    {
        return (float)$plan->price;
    }

    /**
     * Descrição enviada ao Mercado Pago — NEUTRA e discreta, pois é
     * o texto que aparece no app do banco/MP do comprador e do
     * vendedor. Nunca incluir nome do plano, termos adultos, "+18",
     * "VIP" ou emojis. Só a duração, em linguagem genérica.
     */
    public static function payment_description($plan)
    {
        $days = isset($plan->days) ? (int)$plan->days : 0;
        if ($days <= 0) {
            return 'Plano digital GB7 - acesso permanente';
        }
        return 'Plano digital GB7 - ' . $days . ($days === 1 ? ' dia' : ' dias');
    }

    /** Rótulo do botão do plano, no formato do print (preço com ponto). */
    public static function plan_button_label($plan)
    {
        $price = self::effective_price($plan);
        $label = $plan->name . ' - R$ ' . number_format($price, 2, '.', '');
        $pct = self::discount_pct($plan);
        if ($pct > 0) {
            $label .= ' (-' . $pct . '%)';
        }
        return $label;
    }

    /**
     * Formata texto para o parse_mode HTML do Telegram de forma segura.
     *
     * Só sobrevivem as tags permitidas (b, strong, i, em, u, s, code,
     * pre, blockquote e a com href http/https). Todo o resto — texto,
     * tags desconhecidas, atributos e links inválidos — é escapado,
     * para o Telegram nunca recusar a mensagem por HTML quebrado.
     * Tags abertas sem fechamento são fechadas no fim; fechamentos
     * sem abertura viram texto literal escapado.
     */
    public static function format_html($text)
    {
        $text = (string)$text;
        $allowed = array('b', 'strong', 'i', 'em', 'u', 's', 'code', 'pre', 'blockquote', 'a');
        $escape = function ($chunk) {
            return htmlspecialchars((string)$chunk, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        $parts = preg_split('/(<[^>]*>)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $escape($text);
        }

        $out = '';
        $stack = array();
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if ($part[0] !== '<' || substr($part, -1) !== '>') {
                $out .= $escape($part);
                continue;
            }

            if (!preg_match('/^<\s*(\/?)\s*([a-zA-Z][a-zA-Z0-9-]*)\b([^>]*?)(\/?)\s*>$/s', $part, $m)) {
                $out .= $escape($part);
                continue;
            }
            $closing = ($m[1] === '/');
            $tag = strtolower($m[2]);
            $attrs = $m[3];
            $self_closing = ($m[4] === '/');

            if (!in_array($tag, $allowed, true)) {
                $out .= $escape($part);
                continue;
            }

            if ($closing) {
                // Última abertura dessa tag (suporta tags aninhadas iguais).
                $pos = false;
                for ($i = count($stack) - 1; $i >= 0; $i--) {
                    if ($stack[$i] === $tag) {
                        $pos = $i;
                        break;
                    }
                }
                if ($pos === false) {
                    $out .= $escape($part);
                    continue;
                }
                // Fecha as tags abertas depois dela antes de fechar esta.
                while (count($stack) > $pos) {
                    $out .= '</' . array_pop($stack) . '>';
                }
                continue;
            }

            if ($tag === 'a') {
                $href = '';
                if (preg_match('/\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $am)) {
                    $href = isset($am[1]) && $am[1] !== '' ? $am[1] : (isset($am[2]) && $am[2] !== '' ? $am[2] : (isset($am[3]) ? $am[3] : ''));
                }
                $href = trim(html_entity_decode($href, ENT_QUOTES, 'UTF-8'));
                if (!preg_match('#^https?://[^\s<>"\']+$#i', $href)) {
                    $out .= $escape($part);
                    continue;
                }
                $out .= '<a href="' . $escape($href) . '">';
            } else {
                $out .= '<' . $tag . '>';
            }

            if ($self_closing) {
                $out .= '</' . $tag . '>';
            } else {
                $stack[] = $tag;
            }
        }

        while (!empty($stack)) {
            $out .= '</' . array_pop($stack) . '>';
        }
        return $out;
    }

    /** Envia mensagem com formatação HTML segura do Telegram. */
    private function send_html($tg, $chat_id, $text, $keyboard = null)
    {
        return $tg->send_message($chat_id, self::format_html($text), $keyboard, 'HTML');
    }

    /** Comprimento visível do texto já formatado (limite de legenda). */
    private function visible_length($formatted)
    {
        $plain = html_entity_decode(strip_tags($formatted), ENT_QUOTES, 'UTF-8');
        return mb_strlen($plain, 'UTF-8');
    }

    private function user_label($sub)
    {
        $name = trim((string)$sub->telegram_name);
        $user = trim((string)$sub->telegram_username);
        $label = $name !== '' ? $name : ('ID ' . $sub->telegram_user_id);
        if ($user !== '') {
            $label .= ' (@' . $user . ')';
        }
        return $label;
    }

    private function notify_admin($text)
    {
        $chat_id = trim((string)$this->model->get_setting('notify_chat_id', ''));
        if ($chat_id === '') {
            return;
        }
        $tg = $this->sales_bot();
        if ($tg === null) {
            $tg = $this->promo_bot();
        }
        if ($tg !== null) {
            $this->send_html($tg, $chat_id, $text);
        }
    }

    /* ---------------- Bot de divulgação ---------------- */

    public function handle_promo_message($message)
    {
        $tg = $this->promo_bot();
        if ($tg === null) {
            return;
        }
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        $chat_type = isset($message['chat']['type']) ? (string)$message['chat']['type'] : 'private';
        $user_id = isset($message['from']['id']) ? (int)$message['from']['id'] : 0;
        $text = isset($message['text']) ? trim((string)$message['text']) : '';
        if ($chat_id === null) {
            return;
        }
        if ($chat_type !== 'private') {
            if (strpos($text, '/start') === 0) {
                $username = ltrim(trim((string)$this->model->get_setting('promo_bot_username', '')), '@');
                $this->send_html($tg, $chat_id, "👋 Olá! Para acessar o VIP, abra o bot no chat privado: https://t.me/" . $username);
            }
            return;
        }

        // Admin (chat de avisos) despejando mídias da pasta do celular:
        // vídeo/foto no privado do bot entra na fila automática.
        if ($this->is_admin_user($user_id)) {
            if ($this->handle_admin_media($tg, $message, true)) {
                return;
            }
            if (strpos($text, '/fila') === 0) {
                $this->send_html($tg, $chat_id, $this->queue_status_text());
                return;
            }
        }

        $this->send_promo($tg, $chat_id);
    }

    /** O remetente é o admin (chat de avisos configurado no painel)? */
    private function is_admin_user($user_id)
    {
        $admin_id = trim((string)$this->model->get_setting('notify_chat_id', ''));
        return $admin_id !== '' && (int)$user_id === (int)$admin_id && (int)$user_id > 0;
    }

    /**
     * Mídia enviada pelo admin no privado de um bot entra na fila
     * automática. Retorna true se a mensagem era mídia.
     * Mídia de qualquer outra pessoa nunca chega aqui (is_admin_user).
     *
     * $from_promo_bot: true quando quem recebeu foi o próprio bot de
     * divulgação (quem posta). O file_id do Telegram só vale para o
     * bot que recebeu o arquivo — o bot de divulgação NÃO consegue
     * postar de forma confiável usando o file_id do bot de upload.
     * Por isso, mídia vinda do bot de upload só entra na fila com o
     * arquivo baixado e guardado no banco (o bot de divulgação sobe
     * o arquivo na primeira postagem e guarda o file_id dele).
     * Acima de 20 MB a Bot API não deixa baixar: nesse caso o admin
     * é avisado na hora para subir pelo painel (MP4 até 45 MB) ou
     * mandar direto no privado do bot de divulgação, em vez de a
     * mídia entrar quebrada e sair do ciclo após 3 falhas.
     */
    private function handle_admin_media($tg, $message, $from_promo_bot = false)
    {
        $chat_id = $message['chat']['id'];
        $media = $this->extract_message_media($message);
        if ($media === null) {
            return false;
        }

        // Tenta baixar sempre (download_file confere o tamanho real
        // via getFile e recusa acima de 20 MB). O file_size da
        // mensagem é opcional no Telegram, então não dá para
        // decidir só por ele.
        $data = null;
        $size = (int)$media['size'];
        $dl = $tg->download_file($media['file_id']);
        if (!empty($dl['ok'])) {
            $data = $dl['data'];
            $size = (int)$dl['size'];
        } elseif (!empty($dl['size'])) {
            $size = (int)$dl['size'];
        }

        if ($data === null && !$from_promo_bot) {
            $too_big = $size > 20971520 || (isset($dl['error']) && strpos((string)$dl['error'], '20 MB') !== false);
            $this->model->log('queue_reject', 'Mídia do bot de upload recusada (' . ($too_big ? 'acima de 20 MB' : 'download falhou') . '): ' . (isset($dl['error']) ? $dl['error'] : 'erro desconhecido'), null);
            if ($too_big) {
                $this->send_html($tg, $chat_id, "⚠️ Esse arquivo <b>não entrou na fila</b>: ele passa de 20 MB e o Telegram não deixa o bot de divulgação postar arquivo grande recebido por outro bot.\n\nSobe esse arquivo pelo <b>painel</b> (VIP BOT → Fila automática → Enviar arquivos, MP4 até 45 MB) ou manda ele direto no <b>privado do bot de divulgação</b>. Os próximos arquivos pode continuar mandando aqui.");
            } else {
                $this->send_html($tg, $chat_id, "⚠️ Não consegui baixar esse arquivo agora, então ele <b>não entrou na fila</b> (pra não travar a postagem depois).\n\nManda ele de novo ou sobe pelo <b>painel</b> (VIP BOT → Fila automática → Enviar arquivos). Os próximos arquivos pode continuar mandando aqui.");
            }
            return true;
        }

        $item_id = $this->model->add_queue_item(
            $media['filename'],
            $media['mime'],
            $media['media_type'],
            $size,
            $data,
            // file_id de outro bot não é aproveitável pelo bot de
            // divulgação: só guarda quando quem recebeu foi ele.
            $from_promo_bot ? $media['file_id'] : null,
            'telegram'
        );
        $position = $this->model->queue_position($item_id);
        $counts = $this->model->queue_counts();
        $this->model->log('queue_add', 'Mídia #' . $item_id . ' adicionada à fila pelo Telegram (' . $media['media_type'] . ', posição ' . $position . ')', null);

        $next_text = $this->queue_next_text();
        $this->send_html($tg, $chat_id, "✅ Adicionado à fila automática!\n\n📍 Posição no ciclo: " . $position . " de " . $counts['waiting'] . "\n" . $next_text . "\n\nPode mandar os próximos vídeos e fotos que eu vou enfileirando. Envie /fila para ver o status.");
        return true;
    }

    /* ---------------- Bot de upload ---------------- */

    /**
     * Bot de upload: o admin manda vídeos/fotos no privado dele e
     * cada mídia entra na fila automática (o bot de divulgação posta
     * depois, com texto + botão). Só o chat_id do admin é aceito.
     * Comandos: /fila, /pausar, /retomar.
     */
    public function handle_upload_message($message)
    {
        $tg = $this->upload_bot();
        if ($tg === null) {
            return;
        }
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        $chat_type = isset($message['chat']['type']) ? (string)$message['chat']['type'] : 'private';
        $user_id = isset($message['from']['id']) ? (int)$message['from']['id'] : 0;
        $text = isset($message['text']) ? trim((string)$message['text']) : '';
        if ($chat_id === null || $chat_type !== 'private') {
            return;
        }
        if (!$this->is_admin_user($user_id)) {
            $this->send_html($tg, $chat_id, "🔒 Este bot é privado, só para o administrador enviar mídias.");
            return;
        }

        if ($this->handle_admin_media($tg, $message)) {
            return;
        }
        if (strpos($text, '/fila') === 0) {
            $this->send_html($tg, $chat_id, $this->queue_status_text());
            return;
        }
        if (strpos($text, '/pausar') === 0) {
            $this->model->set_setting('queue_enabled', '0');
            $this->model->log('queue_pause', 'Automação da fila pausada pelo bot de upload', null);
            $this->send_html($tg, $chat_id, "⏸️ Automação pausada. A fila continua guardada — envie /retomar para voltar a postar.");
            return;
        }
        if (strpos($text, '/retomar') === 0) {
            $this->model->set_setting('queue_enabled', '1');
            $this->model->log('queue_resume', 'Automação da fila retomada pelo bot de upload', null);
            $this->send_html($tg, $chat_id, "▶️ Automação retomada!\n\n" . $this->queue_next_text());
            return;
        }

        $this->send_html($tg, $chat_id, "🎞️ Bot de upload da fila automática\n\nMande vídeos e fotos aqui (pode despejar a pasta inteira do celular) que eu coloco cada um na fila, na ordem. O bot de divulgação posta sozinho nos grupos, com o texto e o botão.\n\nVídeo acima de 20 MB não entra por aqui (limite do Telegram entre bots): sobe ele pelo painel (MP4 até 45 MB) ou manda no privado do bot de divulgação.\n\nComandos:\n/fila — status e próximas mídias\n/pausar — pausa a postagem automática\n/retomar — volta a postar\n\n" . $this->queue_next_text());
    }

    /** Extrai vídeo/foto/documento de mídia de uma mensagem do Telegram. */
    private function extract_message_media($message)
    {
        if (!empty($message['video'])) {
            $v = $message['video'];
            return array(
                'media_type' => 'video',
                'file_id' => (string)$v['file_id'],
                'size' => isset($v['file_size']) ? (int)$v['file_size'] : 0,
                'mime' => !empty($v['mime_type']) ? (string)$v['mime_type'] : 'video/mp4',
                'filename' => !empty($v['file_name']) ? (string)$v['file_name'] : 'video-telegram.mp4',
            );
        }
        if (!empty($message['photo']) && is_array($message['photo'])) {
            $largest = end($message['photo']);
            return array(
                'media_type' => 'image',
                'file_id' => (string)$largest['file_id'],
                'size' => isset($largest['file_size']) ? (int)$largest['file_size'] : 0,
                'mime' => 'image/jpeg',
                'filename' => 'foto-telegram.jpg',
            );
        }
        if (!empty($message['document'])) {
            $d = $message['document'];
            $mime = !empty($d['mime_type']) ? (string)$d['mime_type'] : '';
            $name = !empty($d['file_name']) ? (string)$d['file_name'] : '';
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($mime === 'video/mp4' || $ext === 'mp4') {
                return array(
                    'media_type' => 'video',
                    'file_id' => (string)$d['file_id'],
                    'size' => isset($d['file_size']) ? (int)$d['file_size'] : 0,
                    'mime' => 'video/mp4',
                    'filename' => $name !== '' ? $name : 'video-telegram.mp4',
                );
            }
            if (in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), true) || in_array($ext, array('jpg', 'jpeg', 'png', 'webp'), true)) {
                return array(
                    'media_type' => 'image',
                    'file_id' => (string)$d['file_id'],
                    'size' => isset($d['file_size']) ? (int)$d['file_size'] : 0,
                    'mime' => $mime !== '' ? $mime : 'image/jpeg',
                    'filename' => $name !== '' ? $name : 'foto-telegram.jpg',
                );
            }
        }
        return null;
    }

    /** Envia vídeo (se houver) + mensagem de venda + botão para o bot de vendas. */
    public function send_promo($tg, $chat_id)
    {
        $sales_user = $this->sales_username();
        $keyboard = null;
        if ($sales_user !== '') {
            $keyboard = array('inline_keyboard' => array(
                array(array('text' => $this->model->button_text(), 'url' => 'https://t.me/' . $sales_user . '?start=vip')),
            ));
        }

        $message_text = self::format_html($this->model->sales_message());
        $video = $this->model->get_video_meta();

        if (!empty($video)) {
            $caption = ($this->visible_length($message_text) <= 1024) ? $message_text : null;
            $res = $this->send_media($tg, $chat_id, $video, $caption, $keyboard);
            if (!empty($res['ok'])) {
                if ($caption === null) {
                    $tg->send_message($chat_id, $message_text, $keyboard, 'HTML');
                }
                return $res;
            }
            $this->model->log('promo_error', 'Falha ao enviar mídia de divulgação: ' . (isset($res['description']) ? $res['description'] : 'erro desconhecido'), null);
        }

        return $tg->send_message($chat_id, $message_text, $keyboard, 'HTML');
    }

    /**
     * Envia uma mídia (imagem ou vídeo) com legenda e botão.
     * Reusa o file_id do Telegram quando existe; senão sobe o blob.
     * Retorna a resposta da API + 'new_file_id' quando um upload
     * novo gerou um file_id aproveitável.
     */
    private function send_media_blob($tg, $chat_id, $media_type, $mime, $filename, $data, $file_id, $caption, $keyboard)
    {
        $is_image = ($media_type === 'image');
        $method = $is_image ? 'sendPhoto' : 'sendVideo';
        $field = $is_image ? 'photo' : 'video';

        if (!empty($file_id)) {
            $params = array('chat_id' => $chat_id, $field => $file_id);
            if ($caption !== null) {
                $params['caption'] = $caption;
                $params['parse_mode'] = 'HTML';
            }
            if ($keyboard !== null) {
                $params['reply_markup'] = $keyboard;
            }
            $res = $tg->api($method, $params);
            if (!empty($res['ok'])) {
                return $res;
            }
            if ($data === null || $data === '') {
                return $res;
            }
            // file_id inválido: cai para o upload abaixo.
        }

        if ($data === null || $data === '') {
            return array('ok' => false, 'description' => 'mídia sem dados');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'vipbot_');
        file_put_contents($tmp, $data);
        $params = array('chat_id' => $chat_id);
        if (!$is_image) {
            $params['supports_streaming'] = true;
        }
        if ($caption !== null) {
            $params['caption'] = $caption;
            $params['parse_mode'] = 'HTML';
        }
        if ($keyboard !== null) {
            $params['reply_markup'] = $keyboard;
        }
        $default_name = $is_image ? 'imagem.jpg' : 'video.mp4';
        $default_mime = $is_image ? 'image/jpeg' : 'video/mp4';
        $files = array($field => new CURLFile($tmp, !empty($mime) ? $mime : $default_mime, !empty($filename) ? $filename : $default_name));
        $res = $tg->api($method, $params, $files);
        @unlink($tmp);

        if (!empty($res['ok'])) {
            $new_file_id = '';
            if ($is_image && !empty($res['result']['photo']) && is_array($res['result']['photo'])) {
                $largest = end($res['result']['photo']);
                $new_file_id = isset($largest['file_id']) ? $largest['file_id'] : '';
            } elseif (!$is_image && !empty($res['result']['video']['file_id'])) {
                $new_file_id = $res['result']['video']['file_id'];
            }
            if ($new_file_id !== '') {
                $res['new_file_id'] = $new_file_id;
            }
        }
        return $res;
    }

    /** Envia a mídia atual: sendPhoto para imagem, sendVideo para vídeo. */
    private function send_media($tg, $chat_id, $video, $caption, $keyboard)
    {
        $is_image = $this->model->media_type($video) === 'image';
        $data = null;
        if (empty($video->telegram_file_id)) {
            $full = $this->model->get_video_data();
            $data = (!empty($full) && !empty($full->data)) ? $full->data : null;
        }
        $res = $this->send_media_blob(
            $tg,
            $chat_id,
            $is_image ? 'image' : 'video',
            !empty($video->mime) ? $video->mime : null,
            !empty($video->filename) ? $video->filename : null,
            $data,
            !empty($video->telegram_file_id) ? $video->telegram_file_id : null,
            $caption,
            $keyboard
        );
        if (!empty($res['new_file_id'])) {
            $this->model->set_video_file_id($res['new_file_id']);
        }
        // file_id salvo falhou mas o blob existe: tenta o upload uma vez.
        if (empty($res['ok']) && !empty($video->telegram_file_id) && $data === null) {
            $full = $this->model->get_video_data();
            if (!empty($full) && !empty($full->data)) {
                $res = $this->send_media_blob($tg, $chat_id, $is_image ? 'image' : 'video', $full->mime, $full->filename, $full->data, null, $caption, $keyboard);
                if (!empty($res['new_file_id'])) {
                    $this->model->set_video_file_id($res['new_file_id']);
                }
            }
        }
        return $res;
    }

    /**
     * Envia a divulgação para todos os grupos configurados: cada envio
     * é uma mensagem NOVA (vídeo atual + texto fixo + botão fixo).
     * Nunca apaga nem edita postagens anteriores. Registra o histórico.
     * Retorna array de resultados por grupo.
     */
    public function broadcast_to_groups()
    {
        $tg = $this->promo_bot();
        if ($tg === null) {
            return array('ok' => false, 'message' => 'Token do bot de divulgação não configurado', 'results' => array());
        }
        $groups = $this->model->promo_groups();
        if (empty($groups)) {
            return array('ok' => false, 'message' => 'Nenhum grupo de divulgação configurado', 'results' => array());
        }
        $video = $this->model->get_video_meta();
        $media_type = $this->model->media_type($video);
        $results = array();
        $sent = 0;
        foreach ($groups as $chat_id) {
            $res = $this->send_promo($tg, $chat_id);
            if (!empty($res['ok'])) {
                $message_id = isset($res['result']['message_id']) ? (int)$res['result']['message_id'] : null;
                $this->model->add_broadcast($chat_id, $media_type, !empty($video) ? $video->filename : null, !empty($video) ? (int)$video->size : 0, $message_id, 'sent');
                $results[] = array('chat_id' => $chat_id, 'ok' => true);
                $sent++;
            } else {
                $desc = isset($res['description']) ? $res['description'] : 'erro desconhecido';
                $this->model->add_broadcast($chat_id, $media_type, !empty($video) ? $video->filename : null, !empty($video) ? (int)$video->size : 0, null, 'error', $desc);
                $this->model->log('broadcast_error', 'Falha ao enviar divulgação para ' . $chat_id . ': ' . $desc, null);
                $results[] = array('chat_id' => $chat_id, 'ok' => false, 'error' => $desc);
            }
        }
        $this->model->log('broadcast', 'Divulgação enviada para ' . $sent . '/' . count($groups) . ' grupo(s)', null);
        return array(
            'ok' => $sent > 0,
            'message' => 'Divulgação enviada para ' . $sent . ' de ' . count($groups) . ' grupo(s)',
            'results' => $results,
        );
    }

    /* ---------------- Fila automática de mídias ---------------- */

    /** Segundos até a próxima postagem automática (0 = já vencida). */
    public function queue_seconds_until_next()
    {
        $last = $this->model->queue_last_post_at();
        if ($last <= 0) {
            return 0;
        }
        $due = $last + ($this->model->queue_interval_min() * 60);
        return max(0, $due - time());
    }

    /** Texto curto sobre a próxima postagem (painel e /fila). */
    public function queue_next_text()
    {
        if (!$this->model->queue_enabled()) {
            return '⏸️ Automação desligada — ligue no painel para começar a postar.';
        }
        $counts = $this->model->queue_counts();
        if ($counts['waiting'] === 0) {
            return '📭 Fila vazia — aguardando novas mídias.';
        }
        $secs = $this->queue_seconds_until_next();
        if ($secs <= 0) {
            return '⏰ Próxima postagem: a qualquer momento.';
        }
        $min = (int)ceil($secs / 60);
        return '⏰ Próxima postagem em ~' . $min . ' min.';
    }

    /** Status completo da fila (comando /fila do admin). */
    public function queue_status_text()
    {
        $counts = $this->model->queue_counts();
        $next = $this->model->next_queue_item();
        $text = "🎞️ Fila automática de mídias\n\n"
            . '• No ciclo: ' . $counts['waiting'] . "\n"
            . '• Com erro: ' . $counts['error'] . "\n"
            . '• Intervalo: ' . $this->model->queue_interval_min() . " min\n"
            . '• Loop: ' . ($this->model->queue_loop() ? 'ligado (postou, volta pro fim)' : 'desligado (postou, sai)') . "\n";
        if (!empty($next)) {
            $text .= '• Próxima: ' . (!empty($next->filename) ? $next->filename : ('mídia #' . (int)$next->id)) . ' (' . ($next->media_type === 'image' ? 'imagem' : 'vídeo') . ")\n";
        }
        $text .= "\n" . $this->queue_next_text();
        return $text;
    }

    /**
     * Posta a próxima mídia da fila em todos os grupos de divulgação
     * (texto único + botão único, proteção de conteúdo conforme o
     * cliente). No modo loop, a mídia postada volta para o fim do
     * ciclo; sem loop, sai da fila de espera. Erro num grupo é
     * registrado e o envio segue para os demais. Se TODOS os grupos
     * falharem, o item vai para o fim do ciclo e, após 3 falhas
     * seguidas, sai do ciclo como erro (sem travar a fila).
     *
     * $force ignora a chave liga/desliga e o intervalo (botão
     * "Postar próxima agora" do painel).
     */
    public function post_next_from_queue($force = false)
    {
        $this->model->ensure_tables();
        if (!$force) {
            if (!$this->model->queue_enabled()) {
                return array('ok' => false, 'status' => 'disabled', 'message' => 'Automação desligada');
            }
            if ($this->queue_seconds_until_next() > 0) {
                return array('ok' => false, 'status' => 'not_due', 'message' => 'Intervalo ainda não venceu');
            }
        }

        $item = $this->model->next_queue_item();
        if (empty($item)) {
            return array('ok' => false, 'status' => 'empty', 'message' => 'Fila vazia');
        }

        $tg = $this->promo_bot();
        if ($tg === null) {
            return array('ok' => false, 'status' => 'no_bot', 'message' => 'Token do bot de divulgação não configurado');
        }
        $groups = $this->model->promo_groups();
        if (empty($groups)) {
            return array('ok' => false, 'status' => 'no_groups', 'message' => 'Nenhum grupo de divulgação configurado');
        }

        // Reserva o horário antes de postar: cron e webhook chegando
        // juntos não postam a mesma mídia duas vezes.
        $this->model->set_queue_last_post_at(time());

        $sales_user = $this->sales_username();
        $keyboard = null;
        if ($sales_user !== '') {
            $keyboard = array('inline_keyboard' => array(
                array(array('text' => $this->model->button_text(), 'url' => 'https://t.me/' . $sales_user . '?start=vip')),
            ));
        }
        $message_text = self::format_html($this->model->sales_message());
        $caption = ($this->visible_length($message_text) <= 1024) ? $message_text : null;

        $sent = 0;
        $last_error = '';
        foreach ($groups as $chat_id) {
            $res = $this->send_media_blob(
                $tg,
                $chat_id,
                $item->media_type === 'image' ? 'image' : 'video',
                !empty($item->mime) ? $item->mime : null,
                !empty($item->filename) ? $item->filename : null,
                !empty($item->data) ? $item->data : null,
                !empty($item->telegram_file_id) ? $item->telegram_file_id : null,
                $caption,
                $keyboard
            );
            if (!empty($res['new_file_id'])) {
                $this->model->update_queue_item((int)$item->id, array('telegram_file_id' => $res['new_file_id']));
                $item->telegram_file_id = $res['new_file_id'];
            }
            if (!empty($res['ok'])) {
                if ($caption === null) {
                    $tg->send_message($chat_id, $message_text, $keyboard, 'HTML');
                }
                $message_id = isset($res['result']['message_id']) ? (int)$res['result']['message_id'] : null;
                $this->model->add_broadcast($chat_id, $item->media_type, $item->filename, (int)$item->size, $message_id, 'sent', null, (int)$item->id);
                $sent++;
            } else {
                $desc = isset($res['description']) ? $res['description'] : (isset($res['error']) ? $res['error'] : 'erro desconhecido');
                $last_error = $desc;
                $this->model->add_broadcast($chat_id, $item->media_type, $item->filename, (int)$item->size, null, 'error', $desc, (int)$item->id);
                $this->model->log('queue_error', 'Falha ao postar mídia #' . (int)$item->id . ' em ' . $chat_id . ': ' . $desc, null);
            }
        }

        if ($sent > 0) {
            $update = array(
                'posted_count' => (int)$item->posted_count + 1,
                'fail_count' => 0,
                'error' => null,
                'posted_at' => NOW,
            );
            if ($this->model->queue_loop()) {
                $this->model->update_queue_item((int)$item->id, $update);
                $this->model->rotate_queue_item((int)$item->id);
            } else {
                $update['status'] = 'posted';
                $this->model->update_queue_item((int)$item->id, $update);
            }
            $this->model->log('queue_post', 'Mídia #' . (int)$item->id . ' postada em ' . $sent . '/' . count($groups) . ' grupo(s)' . ($this->model->queue_loop() ? ' (voltou pro fim do ciclo)' : ''), null);
            return array('ok' => true, 'status' => 'posted', 'message' => 'Mídia postada em ' . $sent . ' de ' . count($groups) . ' grupo(s)', 'item_id' => (int)$item->id, 'sent' => $sent);
        }

        // Todos os grupos falharam: fim do ciclo + contagem de falhas.
        $fails = (int)$item->fail_count + 1;
        if ($fails >= 3) {
            $this->model->update_queue_item((int)$item->id, array('status' => 'error', 'fail_count' => $fails, 'error' => substr($last_error, 0, 500)));
            $this->model->log('queue_error', 'Mídia #' . (int)$item->id . ' saiu do ciclo após 3 falhas: ' . $last_error, null);
            return array('ok' => false, 'status' => 'error', 'message' => 'Mídia falhou em todos os grupos e saiu do ciclo: ' . $last_error, 'item_id' => (int)$item->id);
        }
        $this->model->update_queue_item((int)$item->id, array('fail_count' => $fails, 'error' => substr($last_error, 0, 500)));
        $this->model->rotate_queue_item((int)$item->id);
        return array('ok' => false, 'status' => 'error', 'message' => 'Mídia falhou em todos os grupos (foi pro fim do ciclo): ' . $last_error, 'item_id' => (int)$item->id);
    }

    /**
     * Verifica a fila no máximo 1x por minuto (oportunístico, a cada
     * webhook): se o intervalo venceu, posta a próxima mídia.
     */
    public function process_queue_throttled()
    {
        $last = (int)$this->model->get_setting('queue_last_check', '0');
        if (time() - $last < 60) {
            return null;
        }
        $this->model->set_setting('queue_last_check', (string)time());
        return $this->post_next_from_queue(false);
    }

    /* ---------------- Bot de vendas ---------------- */

    public function handle_sales_message($message)
    {
        $tg = $this->sales_bot();
        if ($tg === null) {
            return;
        }
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        $chat_type = isset($message['chat']['type']) ? (string)$message['chat']['type'] : 'private';
        $user_id = isset($message['from']['id']) ? (int)$message['from']['id'] : 0;
        $text = isset($message['text']) ? trim((string)$message['text']) : '';
        if ($chat_id === null || $user_id === 0) {
            return;
        }
        if ($chat_type !== 'private') {
            if (strpos($text, '/start') === 0) {
                $this->send_html($tg, $chat_id, "👋 Olá! Para assinar o VIP, abra o bot no chat privado: https://t.me/" . $this->sales_username());
            }
            return;
        }

        $state = $this->model->get_state($user_id);
        if (!empty($state) && $state->step === 'awaiting_email' && strpos($text, '/start') !== 0) {
            $this->handle_email($tg, $message, $state);
            return;
        }

        $this->show_start($tg, $message);
    }

    public function handle_sales_callback($callback)
    {
        $tg = $this->sales_bot();
        if ($tg === null) {
            return;
        }
        $message = isset($callback['message']) ? $callback['message'] : array();
        $chat_id = isset($message['chat']['id']) ? $message['chat']['id'] : null;
        $chat_type = isset($message['chat']['type']) ? (string)$message['chat']['type'] : 'private';
        $user_id = isset($callback['from']['id']) ? (int)$callback['from']['id'] : 0;
        $callback_id = isset($callback['id']) ? (string)$callback['id'] : '';
        $data = isset($callback['data']) ? (string)$callback['data'] : '';
        if ($chat_id === null || $user_id === 0) {
            return;
        }
        if ($chat_type !== 'private') {
            $tg->answer_callback($callback_id, 'Este bot só funciona no chat privado.', true);
            return;
        }
        $tg->answer_callback($callback_id);

        if ($data === 'age_ok') {
            $this->show_plans($tg, $chat_id, $user_id);
        } elseif ($data === 'age_no') {
            $this->model->clear_state($user_id);
            $this->send_html($tg, $chat_id, "🔞 Este conteúdo é exclusivo para maiores de 18 anos. Obrigado pela visita!");
        } elseif (strpos($data, 'plan_') === 0) {
            $this->choose_plan($tg, $callback, (int)substr($data, 5));
        } elseif (strpos($data, 'check_') === 0) {
            $this->check_payment($tg, $chat_id, $user_id, (int)substr($data, 6));
        } elseif (strpos($data, 'cancel_') === 0) {
            $sub_id = (int)substr($data, 7);
            $sub = $this->model->get_subscription($sub_id);
            if (!empty($sub) && (int)$sub->telegram_user_id === $user_id && $sub->status === 'awaiting_payment') {
                $this->model->update_subscription($sub_id, array('status' => 'cancelled'));
            }
            $this->model->set_state($user_id, null, null, null);
            $this->show_plans($tg, $chat_id, $user_id);
        } elseif ($data === 'myaccess') {
            $this->show_my_access($tg, $chat_id, $user_id);
        } elseif ($data === 'resend_link') {
            $this->resend_link($tg, $chat_id, $user_id);
        } elseif ($data === 'plans') {
            $this->show_plans($tg, $chat_id, $user_id);
        }
    }

    private function show_start($tg, $message)
    {
        $chat_id = $message['chat']['id'];
        $user_id = (int)$message['from']['id'];

        $active = $this->model->get_active_subscription($user_id);
        if (!empty($active) || !empty($this->model->get_pending_delivery($user_id))) {
            $this->show_my_access($tg, $chat_id, $user_id);
            return;
        }

        $this->model->clear_state($user_id);
        $keyboard = array('inline_keyboard' => array(
            array(array('text' => '✅ Sou maior de 18 anos', 'callback_data' => 'age_ok')),
            array(array('text' => '❌ Sou menor de 18 anos', 'callback_data' => 'age_no')),
        ));
        $this->send_html($tg, $chat_id, "🔞 Conteúdo exclusivo para maiores de 18 anos.\n\nAntes de continuar, confirme sua idade:", $keyboard);
    }

    private function show_plans($tg, $chat_id, $user_id)
    {
        $plans = $this->model->get_plans(true);
        if (empty($plans)) {
            $this->send_html($tg, $chat_id, "⚠️ Nenhum plano disponível no momento. Tente novamente mais tarde.");
            return;
        }
        $rows = array();
        foreach ($plans as $plan) {
            $rows[] = array(array(
                'text' => self::plan_button_label($plan),
                'callback_data' => 'plan_' . (int)$plan->id,
            ));
        }
        $active = $this->model->get_active_subscription($user_id);
        if (!empty($active)) {
            $rows[] = array(array('text' => '🎫 Meu acesso VIP', 'callback_data' => 'myaccess'));
        }
        $text = $this->model->plans_message();
        $this->send_html($tg, $chat_id, $text, array('inline_keyboard' => $rows));
    }

    private function choose_plan($tg, $callback, $plan_id)
    {
        $chat_id = $callback['message']['chat']['id'];
        $user_id = (int)$callback['from']['id'];
        $plan = $this->model->get_plan($plan_id);
        if (empty($plan) || (int)$plan->status !== 1) {
            $this->send_html($tg, $chat_id, "⚠️ Plano indisponível. Escolha outro plano:");
            $this->show_plans($tg, $chat_id, $user_id);
            return;
        }
        $price = self::effective_price($plan);
        $this->model->set_state($user_id, 'awaiting_email', $plan_id, null);
        $note = '';
        if (self::discount_pct($plan) > 0) {
            $note = "\n\n🎟️ Desconto de 50% aplicado!";
        }
        $this->send_html($tg, $chat_id, "🔥 Plano escolhido: " . $plan->name . " — " . $this->money($price) . $note . "\n\n📧 Para gerar o Pix, envie seu e-mail (o Mercado Pago exige um e-mail para a cobrança). É só digitar aqui:");
    }

    private function handle_email($tg, $message, $state)
    {
        $chat_id = $message['chat']['id'];
        $user_id = (int)$message['from']['id'];
        $email = trim((string)$message['text']);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->send_html($tg, $chat_id, "⚠️ E-mail inválido. Envie um e-mail válido, ex.: nome@email.com");
            return;
        }
        $plan = $this->model->get_plan((int)$state->plan_id);
        if (empty($plan)) {
            $this->model->clear_state($user_id);
            $this->show_plans($tg, $chat_id, $user_id);
            return;
        }

        $from = isset($message['from']) ? $message['from'] : array();
        $name = trim(((isset($from['first_name']) ? $from['first_name'] : '') . ' ' . (isset($from['last_name']) ? $from['last_name'] : '')));
        $username = isset($from['username']) ? (string)$from['username'] : '';

        // O preço com desconto é fixo: o Pix sempre sai por ele,
        // sem prazo nem janela de expiração.
        $amount = self::effective_price($plan);
        $discounted = self::discount_pct($plan) > 0;

        $this->model->cancel_unpaid_pending($user_id);
        $sub_id = $this->model->create_subscription(array(
            'telegram_user_id' => $user_id,
            'telegram_username' => $username,
            'telegram_name' => $name,
            'plan_id' => (int)$plan->id,
            'plan_name' => $plan->name,
            'plan_days' => (int)$plan->days,
            'amount' => number_format($amount, 2, '.', ''),
            'status' => 'awaiting_payment',
            'payer_email' => $email,
            'note' => $discounted ? 'Desconto fixo de 50% aplicado' : null,
        ));
        $reference = 'vipbot_' . $sub_id;
        $this->model->update_subscription($sub_id, array('external_reference' => $reference));
        $this->model->set_state($user_id, 'awaiting_payment', (int)$plan->id, $sub_id);

        $mp = new Gb7store_mp($this->model->mp_access_token(), $this->model->mp_webhook_secret());
        // Descrição do pagamento NEUTRA: é o texto que aparece no
        // Mercado Pago/banco do comprador e do vendedor. Nada de
        // termos adultos, "+18", "VIP" ou emojis aqui — o nome do
        // plano continua aparecendo só dentro do bot e do painel.
        $payment = $mp->create_pix_payment(
            $amount,
            self::payment_description($plan),
            $reference,
            cn('checkout/vipbot/mercadopago'),
            $email,
            'vipbot_' . $sub_id,
            'GB7 DIGITAL'
        );
        if (empty($payment)) {
            $this->model->log('pix_error', 'Falha ao criar Pix da assinatura #' . $sub_id . ': ' . $mp->last_error, null);
            $this->send_html($tg, $chat_id, "⚠️ Não consegui gerar o Pix agora. Tente novamente em instantes tocando no plano de novo.");
            $this->model->clear_state($user_id);
            $this->show_plans($tg, $chat_id, $user_id);
            return;
        }

        $copia_cola = '';
        $qr_base64 = '';
        if (!empty($payment->point_of_interaction->transaction_data->qr_code)) {
            $copia_cola = (string)$payment->point_of_interaction->transaction_data->qr_code;
        }
        if (!empty($payment->point_of_interaction->transaction_data->qr_code_base64)) {
            $qr_base64 = (string)$payment->point_of_interaction->transaction_data->qr_code_base64;
        }
        $this->model->update_subscription($sub_id, array(
            'mp_payment_id' => (string)$payment->id,
            'pix_copia_cola' => $copia_cola,
        ));
        $this->model->log('pix_created', 'Pix criado para assinatura #' . $sub_id . ' (' . $plan->name . ', ' . $this->money($amount) . ($discounted ? ', desconto fixo de 50%' : ', sem desconto') . ')', null);

        $keyboard_rows = array();
        if ($copia_cola !== '' && mb_strlen($copia_cola, 'UTF-8') <= 256) {
            $keyboard_rows[] = array(array('text' => '✅ Copiar Pix', 'copy_text' => array('text' => $copia_cola)));
        }
        $keyboard_rows[] = array(array('text' => '🔄 Já paguei — verificar', 'callback_data' => 'check_' . $sub_id));
        $keyboard_rows[] = array(array('text' => '❌ Cancelar', 'callback_data' => 'cancel_' . $sub_id));
        $keyboard = array('inline_keyboard' => $keyboard_rows);

        $caption = "💳 Pix gerado — " . $plan->name . " (" . $this->money($amount) . ($discounted ? ', com desconto de 50% 🎟️' : '') . ")\n\nEscaneie o QR Code ou copie o código abaixo. Assim que o pagamento for aprovado, seu acesso é liberado automaticamente aqui.";
        if ($qr_base64 !== '') {
            $tmp = tempnam(sys_get_temp_dir(), 'vipqr_') . '.png';
            file_put_contents($tmp, base64_decode($qr_base64));
            $tg->send_photo($chat_id, $tmp, self::format_html($caption), $keyboard, 'image/png', 'photo.png', 'HTML');
            @unlink($tmp);
        } else {
            $this->send_html($tg, $chat_id, $caption, $keyboard);
        }
        if ($copia_cola !== '') {
            $tg->send_message($chat_id, "`" . $copia_cola . "`", null, 'Markdown');
        }
    }

    private function check_payment($tg, $chat_id, $user_id, $sub_id)
    {
        $sub = $this->model->get_subscription($sub_id);
        if (empty($sub) || (int)$sub->telegram_user_id !== $user_id) {
            $this->send_html($tg, $chat_id, "⚠️ Assinatura não encontrada.");
            return;
        }
        if ($sub->status === 'active') {
            $this->show_my_access($tg, $chat_id, $user_id);
            return;
        }
        if ($sub->status === 'awaiting_delivery') {
            $this->show_my_access($tg, $chat_id, $user_id);
            return;
        }
        if (empty($sub->mp_payment_id)) {
            $this->send_html($tg, $chat_id, "⚠️ Pix ainda não gerado. Escolha o plano novamente.");
            $this->show_plans($tg, $chat_id, $user_id);
            return;
        }
        $mp = new Gb7store_mp($this->model->mp_access_token(), $this->model->mp_webhook_secret());
        $payment = $mp->get_payment($sub->mp_payment_id);
        if (!empty($payment) && $payment->status === 'approved') {
            $this->activate($sub, (string)$payment->id);
            return;
        }
        $this->send_html($tg, $chat_id, "⏳ Pagamento ainda não confirmado. Se você já pagou, aguarde alguns segundos e toque em verificar de novo.");
    }

    /* ---------------- Ativação / convite ---------------- */

    /**
     * Ativa a assinatura após pagamento aprovado (idempotente por
     * mp_payment_id). Renovação estende a assinatura ativa existente.
     * Retorna a assinatura ativa resultante ou null.
     */
    public function activate($sub, $mp_payment_id)
    {
        if (empty($sub)) {
            return null;
        }
        // Relê do banco: webhook e botão "verificar" podem chegar juntos.
        $fresh = $this->model->get_subscription((int)$sub->id);
        if (!empty($fresh)) {
            $sub = $fresh;
        }
        // Idempotência: este pagamento já ativou antes?
        if ($sub->status === 'active' && (string)$sub->mp_payment_id === (string)$mp_payment_id) {
            return $sub;
        }
        if ($sub->status === 'renewed') {
            return $this->model->get_active_subscription((int)$sub->telegram_user_id);
        }

        $days = (int)$sub->plan_days;
        $active = $this->model->get_active_subscription((int)$sub->telegram_user_id);
        $manual = $this->model->delivery_mode() === 'manual';

        if ($manual) {
            // Entrega manual: pagamento aprovado entra na fila. A
            // contagem da assinatura só começa na entrega pelo painel.
            if ($sub->status === 'awaiting_delivery') {
                return $sub;
            }
            $note = 'Aguardando entrega manual';
            if (!empty($active) && (int)$active->id !== (int)$sub->id) {
                $note = 'Renovação da assinatura #' . (int)$active->id . ' (aguardando entrega)';
            }
            $this->model->update_subscription((int)$sub->id, array(
                'status' => 'awaiting_delivery',
                'mp_payment_id' => (string)$mp_payment_id,
                'note' => $note,
            ));
            $result = $this->model->get_subscription((int)$sub->id);
            $this->model->log('awaiting_delivery', 'Assinatura #' . (int)$sub->id . ' paga e aguardando entrega (' . $this->user_label($sub) . ', ' . $sub->plan_name . ')', null);
            $this->model->clear_state((int)$sub->telegram_user_id);
            $this->send_awaiting_delivery($result);
            $this->notify_admin("🔞 Nova venda VIP +18 aguardando entrega: " . $this->user_label($sub) . " — " . $sub->plan_name . " (" . $this->money($sub->amount) . "). Entregue pelo painel: " . cn('vipbot'));
            return $result;
        }

        if (!empty($active) && (int)$active->id !== (int)$sub->id) {
            // Renovação: estende a assinatura ativa e marca este pagamento.
            $new_expiry = $active->expires_at;
            if ($days === 0) {
                $new_expiry = null;
            } elseif (!empty($active->expires_at)) {
                $new_expiry = date('Y-m-d H:i:s', strtotime($active->expires_at) + ($days * 86400));
            }
            $this->model->update_subscription((int)$active->id, array('expires_at' => $new_expiry));
            $this->model->update_subscription((int)$sub->id, array(
                'status' => 'renewed',
                'mp_payment_id' => (string)$mp_payment_id,
                'note' => 'Renovação da assinatura #' . (int)$active->id,
            ));
            $result = $this->model->get_subscription((int)$active->id);
            $this->model->log('renewed', 'Assinatura #' . (int)$active->id . ' renovada (' . $this->user_label($sub) . ', ' . $sub->plan_name . ')', null);
        } else {
            $expires = ($days === 0) ? null : date('Y-m-d H:i:s', time() + ($days * 86400));
            $this->model->update_subscription((int)$sub->id, array(
                'status' => 'active',
                'mp_payment_id' => (string)$mp_payment_id,
                'starts_at' => NOW,
                'expires_at' => $expires,
            ));
            $result = $this->model->get_subscription((int)$sub->id);
            $this->model->log('activated', 'Assinatura #' . (int)$sub->id . ' ativada (' . $this->user_label($sub) . ', ' . $sub->plan_name . ')', null);
        }

        $this->model->clear_state((int)$sub->telegram_user_id);
        $this->deliver_access($result);
        $this->notify_admin("🔞 Nova assinatura VIP +18: " . $this->user_label($sub) . " — " . $sub->plan_name . " (" . $this->money($sub->amount) . ")");
        return $result;
    }

    /** Gera convite único e envia o acesso ao assinante. */
    public function deliver_access($sub)
    {
        $tg = $this->sales_bot();
        if ($tg === null || empty($sub)) {
            return false;
        }
        $chat_id = (int)$sub->telegram_user_id;
        $link = $this->create_invite($sub);
        $expiry_text = empty($sub->expires_at) ? 'vitalício' : ('válido até ' . date('d/m/Y', strtotime($sub->expires_at)));

        if ($link !== '') {
            $keyboard = array('inline_keyboard' => array(
                array(array('text' => '🔞 Entrar no grupo VIP', 'url' => $link)),
                array(array('text' => '🎫 Meu acesso', 'callback_data' => 'myaccess')),
            ));
            $this->send_html($tg, $chat_id, $this->model->render_message($this->model->post_payment_message(), $sub) . "\n\nPlano: " . $sub->plan_name . " (" . $expiry_text . ")", $keyboard);
            return true;
        }

        $this->send_html($tg, $chat_id, "✅ Pagamento aprovado! Seu acesso VIP está liberado (" . $expiry_text . "). O link de entrada será enviado aqui em instantes — se demorar, toque em Meu acesso.");
        $this->notify_admin("⚠️ VIP +18: não consegui gerar o convite da assinatura #" . (int)$sub->id . " (" . $this->user_label($sub) . "). Confira se o bot de vendas é admin do grupo e reenvie o link pelo painel.");
        return false;
    }

    /** Avisa o comprador que o pagamento foi aprovado e a entrega está a caminho. */
    public function send_awaiting_delivery($sub)
    {
        $tg = $this->sales_bot();
        if ($tg === null || empty($sub)) {
            return false;
        }
        $text = $this->model->render_message($this->model->post_payment_message(), $sub)
            . "\n\nPlano: " . $sub->plan_name
            . "\n⏰ Prazo de entrega: " . $this->model->delivery_deadline()
            . "\n🕐 Horários de atendimento: " . $this->model->support_hours();
        $keyboard = array('inline_keyboard' => array(
            array(array('text' => '🎫 Meu acesso', 'callback_data' => 'myaccess')),
        ));
        $res = $this->send_html($tg, (int)$sub->telegram_user_id, $text, $keyboard);
        return !empty($res['ok']);
    }

    /**
     * Entrega manual pelo painel: ativa a assinatura a partir de agora
     * e envia o convite único (ou o texto de acesso colado pelo Gean).
     * Renovação estende a assinatura ativa. Só marca entregue se a
     * mensagem ao comprador sair.
     */
    public function deliver_now($sub, $access_text = '')
    {
        $tg = $this->sales_bot();
        if ($tg === null) {
            return array('ok' => false, 'message' => 'Token do bot de vendas não configurado');
        }
        if (empty($sub) || $sub->status !== 'awaiting_delivery') {
            return array('ok' => false, 'message' => 'Assinatura não está aguardando entrega');
        }
        $access_text = trim((string)$access_text);
        $days = (int)$sub->plan_days;
        $renewal_of = 0;
        if (!empty($sub->note) && preg_match('/Renovação da assinatura #(\d+)/', (string)$sub->note, $m)) {
            $renewal_of = (int)$m[1];
        }

        if ($renewal_of > 0) {
            $target = $this->model->get_subscription($renewal_of);
            if (empty($target)) {
                return array('ok' => false, 'message' => 'Assinatura original da renovação não encontrada');
            }
            if ($days === 0) {
                $new_expiry = null;
            } else {
                $base = (!empty($target->expires_at) && strtotime($target->expires_at) > time()) ? strtotime($target->expires_at) : time();
                $new_expiry = date('Y-m-d H:i:s', $base + ($days * 86400));
            }
            $expiry_text = $new_expiry === null ? 'vitalício' : ('válido até ' . date('d/m/Y', strtotime($new_expiry)));
            $text = "✅ Acesso entregue! Sua assinatura VIP foi renovada.\n\nPlano: " . $sub->plan_name . " (" . $expiry_text . ")";
            if ($access_text !== '') {
                $text .= "\n\n" . $access_text;
            }
            $keyboard = array('inline_keyboard' => array(
                array(array('text' => '🎫 Meu acesso', 'callback_data' => 'myaccess')),
            ));
            $res = $this->send_html($tg, (int)$sub->telegram_user_id, $text, $keyboard);
            if (empty($res['ok'])) {
                $desc = isset($res['description']) ? $res['description'] : 'erro desconhecido';
                return array('ok' => false, 'message' => 'Não consegui enviar ao comprador: ' . $desc);
            }
            $this->model->update_subscription($renewal_of, array('status' => 'active', 'expires_at' => $new_expiry));
            $this->model->update_subscription((int)$sub->id, array('status' => 'renewed', 'note' => 'Renovação entregue da assinatura #' . $renewal_of));
            $this->model->log('delivered', 'Renovação #' . (int)$sub->id . ' entregue (' . $this->user_label($sub) . ')', null);
            return array('ok' => true, 'message' => 'Renovação entregue ao comprador');
        }

        // Entrega nova: contagem começa agora.
        $expires = ($days === 0) ? null : date('Y-m-d H:i:s', time() + ($days * 86400));
        $expiry_text = $expires === null ? 'vitalício' : ('válido até ' . date('d/m/Y', strtotime($expires)));

        if ($access_text !== '') {
            $text = "✅ Acesso entregue! Seu VIP está liberado.\n\nPlano: " . $sub->plan_name . " (" . $expiry_text . ")\n\n" . $access_text;
            $keyboard = array('inline_keyboard' => array(
                array(array('text' => '🎫 Meu acesso', 'callback_data' => 'myaccess')),
            ));
            $res = $this->send_html($tg, (int)$sub->telegram_user_id, $text, $keyboard);
            if (empty($res['ok'])) {
                $desc = isset($res['description']) ? $res['description'] : 'erro desconhecido';
                return array('ok' => false, 'message' => 'Não consegui enviar ao comprador: ' . $desc);
            }
            $this->model->update_subscription((int)$sub->id, array(
                'status' => 'active',
                'starts_at' => NOW,
                'expires_at' => $expires,
                'note' => 'Entregue manualmente (texto de acesso)',
            ));
            $this->model->log('delivered', 'Assinatura #' . (int)$sub->id . ' entregue com texto de acesso (' . $this->user_label($sub) . ')', null);
            return array('ok' => true, 'message' => 'Acesso entregue ao comprador');
        }

        if ($this->vip_chat_id() === '') {
            return array('ok' => false, 'message' => 'Configure o ID do grupo VIP ou cole um texto de acesso para entregar');
        }
        // Ativa antes de gerar o convite (o convite grava na assinatura).
        $this->model->update_subscription((int)$sub->id, array(
            'status' => 'active',
            'starts_at' => NOW,
            'expires_at' => $expires,
            'note' => 'Entregue manualmente (convite único)',
        ));
        $fresh = $this->model->get_subscription((int)$sub->id);
        $link = $this->create_invite($fresh);
        if ($link === '') {
            $this->model->update_subscription((int)$sub->id, array('status' => 'awaiting_delivery', 'starts_at' => null, 'expires_at' => null, 'note' => 'Aguardando entrega manual'));
            return array('ok' => false, 'message' => 'Não consegui gerar o convite — confira se o bot de vendas é admin do grupo, ou cole um texto de acesso');
        }
        $keyboard = array('inline_keyboard' => array(
            array(array('text' => '🔞 Entrar no grupo VIP', 'url' => $link)),
            array(array('text' => '🎫 Meu acesso', 'callback_data' => 'myaccess')),
        ));
        $text = $this->model->render_message($this->model->post_payment_message(), $fresh)
            . "\n\n✅ Acesso entregue! Plano: " . $sub->plan_name . " (" . $expiry_text . "). O link abaixo é único, só seu, e vale por 24 horas.";
        $res = $this->send_html($tg, (int)$sub->telegram_user_id, $text, $keyboard);
        if (empty($res['ok'])) {
            $this->model->update_subscription((int)$sub->id, array('status' => 'awaiting_delivery', 'starts_at' => null, 'expires_at' => null, 'note' => 'Aguardando entrega manual'));
            $desc = isset($res['description']) ? $res['description'] : 'erro desconhecido';
            return array('ok' => false, 'message' => 'Convite gerado, mas não consegui enviar ao comprador: ' . $desc);
        }
        $this->model->log('delivered', 'Assinatura #' . (int)$sub->id . ' entregue com convite único (' . $this->user_label($sub) . ')', null);
        return array('ok' => true, 'message' => 'Convite entregue ao comprador');
    }

    /** Cria link de convite único (1 uso, 24h). Retorna a URL ou ''. */
    public function create_invite($sub)
    {
        $tg = $this->sales_bot();
        $vip_chat = $this->vip_chat_id();
        if ($tg === null || $vip_chat === '') {
            $this->model->log('invite_error', 'Convite não gerado: bot de vendas ou ID do grupo não configurado', null);
            return '';
        }
        $res = $tg->api('createChatInviteLink', array(
            'chat_id' => $vip_chat,
            'member_limit' => 1,
            'expire_date' => time() + 86400,
            'name' => 'VIP #' . (int)$sub->id,
        ));
        if (empty($res['ok']) || empty($res['result']['invite_link'])) {
            $desc = isset($res['description']) ? $res['description'] : 'erro desconhecido';
            $this->model->log('invite_error', 'Falha ao criar convite da assinatura #' . (int)$sub->id . ': ' . $desc, null);
            return '';
        }
        $link = (string)$res['result']['invite_link'];
        $this->model->update_subscription((int)$sub->id, array(
            'invite_link' => $link,
            'invite_expires' => date('Y-m-d H:i:s', time() + 86400),
        ));
        return $link;
    }

    private function show_my_access($tg, $chat_id, $user_id)
    {
        $active = $this->model->get_active_subscription($user_id);
        if (empty($active)) {
            $pending = $this->model->get_pending_delivery($user_id);
            if (!empty($pending)) {
                $this->send_html($tg, $chat_id, "🎫 Seu pagamento foi aprovado e seu acesso está na fila de entrega.\n\nPlano: " . $pending->plan_name . "\n⏰ Prazo de entrega: " . $this->model->delivery_deadline() . "\n🕐 Horários de atendimento: " . $this->model->support_hours() . "\n\nAssim que a entrega for feita, o link de entrada chega aqui. Geralmente respondo na hora! 🔞");
                return;
            }
            $this->send_html($tg, $chat_id, "🎫 Você ainda não tem assinatura ativa.");
            $this->show_plans($tg, $chat_id, $user_id);
            return;
        }
        $expiry = empty($active->expires_at) ? 'vitalício' : ('vence em ' . date('d/m/Y', strtotime($active->expires_at)));
        $rows = array(
            array(array('text' => '🔗 Reenviar link de entrada', 'callback_data' => 'resend_link')),
            array(array('text' => '🔄 Renovar / trocar de plano', 'callback_data' => 'plans')),
        );
        $this->send_html($tg, $chat_id, "🎫 Seu acesso VIP está ativo!\n\nPlano: " . $active->plan_name . "\nStatus: " . $expiry, array('inline_keyboard' => $rows));
    }

    private function resend_link($tg, $chat_id, $user_id)
    {
        $active = $this->model->get_active_subscription($user_id);
        if (empty($active)) {
            $this->send_html($tg, $chat_id, "🎫 Você ainda não tem assinatura ativa.");
            $this->show_plans($tg, $chat_id, $user_id);
            return;
        }
        $link = $this->create_invite($active);
        if ($link === '') {
            $this->send_html($tg, $chat_id, "⚠️ Não consegui gerar o link agora. Tente novamente em instantes.");
            return;
        }
        $keyboard = array('inline_keyboard' => array(
            array(array('text' => '🔞 Entrar no grupo VIP', 'url' => $link)),
        ));
        $this->send_html($tg, $chat_id, "🔗 Aqui está seu novo link de entrada (único, vale por 24h):", $keyboard);
    }

    /* ---------------- Vencidos ---------------- */

    /** Remove do grupo quem venceu (ban + unban). Retorna quantos removeu. */
    public function process_expired()
    {
        $tg = $this->sales_bot();
        $vip_chat = $this->vip_chat_id();
        $expired = $this->model->get_expired_active(50);
        $removed = 0;
        foreach ($expired as $sub) {
            $ok = true;
            if ($tg !== null && $vip_chat !== '') {
                $ban = $tg->api('banChatMember', array('chat_id' => $vip_chat, 'user_id' => (int)$sub->telegram_user_id));
                if (!empty($ban['ok'])) {
                    $tg->api('unbanChatMember', array('chat_id' => $vip_chat, 'user_id' => (int)$sub->telegram_user_id, 'only_if_banned' => true));
                } else {
                    $ok = false;
                    $desc = isset($ban['description']) ? $ban['description'] : 'erro desconhecido';
                    // Usuário já fora do grupo não é erro fatal.
                    if (stripos($desc, 'not found') === false && stripos($desc, 'not a member') === false && stripos($desc, 'user not found') === false) {
                        $this->model->log('remove_error', 'Falha ao remover vencido #' . (int)$sub->id . ': ' . $desc, null);
                    }
                }
            }
            $this->model->update_subscription((int)$sub->id, array('status' => 'expired'));
            $this->model->log('expired', 'Assinatura #' . (int)$sub->id . ' vencida e removida (' . $this->user_label($sub) . ')', null);
            if ($tg !== null) {
                $this->send_html($tg, (int)$sub->telegram_user_id, "⏰ Sua assinatura VIP +18 venceu e o acesso ao grupo foi encerrado.\n\nQuer continuar? Toque abaixo e renove em segundos:", array('inline_keyboard' => array(
                    array(array('text' => '🔄 Renovar agora', 'callback_data' => 'plans')),
                )));
            }
            $removed++;
        }
        return $removed;
    }

    /** Roda a rotina de vencidos no máximo 1x a cada 5 minutos (oportunístico). */
    public function process_expired_throttled()
    {
        $last = (int)$this->model->get_setting('last_expiry_run', '0');
        if (time() - $last < 300) {
            return 0;
        }
        $this->model->set_setting('last_expiry_run', (string)time());
        return $this->process_expired();
    }

    /** Remoção manual pelo admin. */
    public function remove_member($sub)
    {
        $tg = $this->sales_bot();
        $vip_chat = $this->vip_chat_id();
        if ($tg === null || $vip_chat === '') {
            return array('ok' => false, 'message' => 'Bot de vendas ou ID do grupo não configurado');
        }
        $ban = $tg->api('banChatMember', array('chat_id' => $vip_chat, 'user_id' => (int)$sub->telegram_user_id));
        if (empty($ban['ok'])) {
            $desc = isset($ban['description']) ? $ban['description'] : 'erro desconhecido';
            return array('ok' => false, 'message' => 'Telegram recusou: ' . $desc);
        }
        $tg->api('unbanChatMember', array('chat_id' => $vip_chat, 'user_id' => (int)$sub->telegram_user_id, 'only_if_banned' => true));
        $this->model->update_subscription((int)$sub->id, array('status' => 'removed'));
        $this->model->log('removed', 'Assinatura #' . (int)$sub->id . ' removida manualmente (' . $this->user_label($sub) . ')', null);
        return array('ok' => true, 'message' => 'Membro removido do grupo');
    }
}
