<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/vipbot/libraries/Vipbot_flow.php';

/**
 * VIP BOT +18 — Painel administrativo.
 *
 * Rotas: /vipbot (dashboard + assinantes), /vipbot/settings (bots,
 * vídeo, mensagens), /vipbot/plans (planos).
 * Exige login de admin/suporte. Tokens nunca exibidos inteiros.
 */
class vipbot extends MX_Controller
{
    public $module = 'vipbot';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('vipbot_model', 'model');
        $this->model->ensure_tables();

        if (!get_role('admin') && !get_role('supporter')) {
            redirect(cn('admin'));
        }
    }

    private function flow()
    {
        return new Vipbot_flow($this->model);
    }

    /* ---------------- Dashboard / Assinantes ---------------- */

    public function index()
    {
        $this->flow()->process_expired_throttled();
        $status = (string)get('status');
        $data = array(
            'module' => $this->module,
            'stats' => $this->model->stats(),
            'subs' => $this->model->get_subscriptions($status, 200),
            'queue' => $this->model->get_awaiting_deliveries(100),
            'delivery_mode' => $this->model->delivery_mode(),
            'status_filter' => $status,
            'saved' => get('saved'),
            'error' => get('error'),
        );
        $this->template->build('index', $data);
    }

    public function ajax_extend()
    {
        $sub_id = (int)$this->input->post('sub_id');
        $days = (int)$this->input->post('days');
        $sub = $this->model->get_subscription($sub_id);
        if (empty($sub)) {
            ms(array('status' => 'error', 'message' => 'Assinatura não encontrada'));
        }
        if ($days <= 0) {
            ms(array('status' => 'error', 'message' => 'Informe quantos dias estender'));
        }
        $base = (!empty($sub->expires_at) && strtotime($sub->expires_at) > time()) ? strtotime($sub->expires_at) : time();
        $new_expiry = date('Y-m-d H:i:s', $base + ($days * 86400));
        $this->model->update_subscription($sub_id, array(
            'status' => 'active',
            'expires_at' => $new_expiry,
            'starts_at' => empty($sub->starts_at) ? NOW : $sub->starts_at,
        ));
        $this->model->log('extended', 'Assinatura #' . $sub_id . ' estendida em ' . $days . ' dias pelo admin', null);
        ms(array('status' => 'success', 'message' => 'Assinatura estendida até ' . date('d/m/Y', strtotime($new_expiry))));
    }

    /** Entrega manual: envia convite único ou texto de acesso ao comprador. */
    public function ajax_deliver()
    {
        $sub_id = (int)$this->input->post('sub_id');
        $access_text = trim((string)$this->input->post('access_text', false));
        $sub = $this->model->get_subscription($sub_id);
        if (empty($sub)) {
            ms(array('status' => 'error', 'message' => 'Assinatura não encontrada'));
        }
        $res = $this->flow()->deliver_now($sub, $access_text);
        ms(array('status' => $res['ok'] ? 'success' : 'error', 'message' => $res['message']));
    }

    public function ajax_remove_member()
    {
        $sub_id = (int)$this->input->post('sub_id');
        $sub = $this->model->get_subscription($sub_id);
        if (empty($sub)) {
            ms(array('status' => 'error', 'message' => 'Assinatura não encontrada'));
        }
        $res = $this->flow()->remove_member($sub);
        ms(array('status' => $res['ok'] ? 'success' : 'error', 'message' => $res['message']));
    }

    public function ajax_resend_link()
    {
        $sub_id = (int)$this->input->post('sub_id');
        $sub = $this->model->get_subscription($sub_id);
        if (empty($sub)) {
            ms(array('status' => 'error', 'message' => 'Assinatura não encontrada'));
        }
        if ($sub->status !== 'active') {
            ms(array('status' => 'error', 'message' => 'Assinatura não está ativa'));
        }
        $ok = $this->flow()->deliver_access($sub);
        if ($ok) {
            ms(array('status' => 'success', 'message' => 'Novo link enviado ao assinante'));
        }
        ms(array('status' => 'error', 'message' => 'Não foi possível gerar o link — confira se o bot de vendas é admin do grupo'));
    }

    /* ---------------- Planos ---------------- */

    public function plans()
    {
        $data = array(
            'module' => $this->module,
            'plans' => $this->model->get_plans(false),
            'saved' => get('saved'),
            'error' => get('error'),
        );
        $this->template->build('plans', $data);
    }

    public function ajax_save_plan()
    {
        $plan_id = (int)$this->input->post('plan_id');
        $name = trim((string)$this->input->post('name'));
        $days = (int)$this->input->post('days');
        $price_raw = str_replace(',', '.', trim((string)$this->input->post('price')));
        $price = (float)$price_raw;
        $full_raw = str_replace(',', '.', trim((string)$this->input->post('full_price')));
        $full_price = (float)$full_raw;
        if ($name === '') {
            ms(array('status' => 'error', 'message' => 'Informe o nome do plano'));
        }
        if ($days < 0) {
            ms(array('status' => 'error', 'message' => 'Dias inválidos (0 = vitalício)'));
        }
        if ($price <= 0) {
            ms(array('status' => 'error', 'message' => 'Informe um preço válido'));
        }
        if ($full_price <= 0) {
            $full_price = $price;
        }
        if ($full_price < $price) {
            ms(array('status' => 'error', 'message' => 'O preço cheio não pode ser menor que o preço com desconto'));
        }
        $this->model->save_plan(array(
            'name' => $name,
            'days' => $days,
            'price' => number_format($price, 2, '.', ''),
            'full_price' => number_format($full_price, 2, '.', ''),
            'status' => $this->input->post('status') ? 1 : 0,
            'sort' => (int)$this->input->post('sort'),
        ), $plan_id > 0 ? $plan_id : null);
        $this->model->log('plan', 'Plano salvo: ' . $name . ' (' . $days . ' dias, R$ ' . number_format($price, 2, ',', '.') . ' / cheio R$ ' . number_format($full_price, 2, ',', '.') . ')', null);
        ms(array('status' => 'success', 'message' => 'Plano salvo'));
    }

    public function ajax_delete_plan()
    {
        $plan_id = (int)$this->input->post('plan_id');
        $this->model->delete_plan($plan_id);
        ms(array('status' => 'success', 'message' => 'Plano excluído'));
    }

    /* ---------------- Configurações / Vídeo / Mensagens ---------------- */

    public function settings()
    {
        $s = $this->model->get_settings();
        $data = array(
            'module' => $this->module,
            's' => $s,
            'promo_token_masked' => $this->model->mask_secret(isset($s['promo_bot_token']) ? $s['promo_bot_token'] : ''),
            'sales_token_masked' => $this->model->mask_secret(isset($s['sales_bot_token']) ? $s['sales_bot_token'] : ''),
            'upload_token_masked' => $this->model->mask_secret(isset($s['upload_bot_token']) ? $s['upload_bot_token'] : ''),
            'sales_message' => $this->model->sales_message(),
            'plans_message' => $this->model->plans_message(),
            'delivery_mode' => $this->model->delivery_mode(),
            'protect_content' => $this->model->protect_content(),
            'support_hours' => $this->model->support_hours(),
            'delivery_deadline' => $this->model->delivery_deadline(),
            'button_text' => $this->model->button_text(),
            'post_payment_message' => $this->model->post_payment_message(),
            'video' => $this->model->get_video_meta(),
            'media_type' => $this->model->media_type(),
            'promo_groups' => $this->model->promo_groups(),
            'broadcasts' => $this->model->get_broadcasts(50),
            'queue' => $this->model->get_queue(300),
            'queue_counts' => $this->model->queue_counts(),
            'queue_enabled' => $this->model->queue_enabled(),
            'queue_loop' => $this->model->queue_loop(),
            'queue_interval_min' => $this->model->queue_interval_min(),
            'queue_next_text' => $this->flow()->queue_next_text(),
            'queue_last_post_at' => $this->model->queue_last_post_at(),
            'saved' => get('saved'),
            'error' => get('error'),
        );
        $this->template->build('settings', $data);
    }

    public function ajax_save_settings()
    {
        $fields = array(
            'promo_bot_username', 'sales_bot_username', 'upload_bot_username', 'vip_chat_id',
            'support_username', 'notify_chat_id', 'promo_group_ids',
            'sales_message', 'plans_message', 'button_text', 'post_payment_message',
            'delivery_mode', 'support_hours', 'delivery_deadline',
            'protect_content', 'queue_enabled', 'queue_loop', 'queue_interval_min',
        );
        foreach ($fields as $f) {
            // Mensagens do bot podem conter formatação HTML do Telegram
            // (ex.: <blockquote>): preserva as tags no salvamento. A
            // limpeza segura acontece no envio (Vipbot_flow::format_html)
            // e a exibição no painel escapa o texto.
            $keep_tags = ($f === 'sales_message' || $f === 'plans_message' || $f === 'post_payment_message');
            $v = $keep_tags ? $this->input->post($f, false) : $this->input->post($f);
            if ($v !== null) {
                if ($f === 'promo_bot_username' || $f === 'sales_bot_username' || $f === 'upload_bot_username' || $f === 'support_username') {
                    $v = ltrim(trim((string)$v), '@');
                }
                if ($f === 'protect_content') {
                    $v = trim((string)$v) === '0' ? '0' : '1';
                }
                if ($f === 'queue_enabled') {
                    $v = trim((string)$v) === '1' ? '1' : '0';
                }
                if ($f === 'queue_loop') {
                    $v = trim((string)$v) === '0' ? '0' : '1';
                }
                if ($f === 'queue_interval_min') {
                    $mins = (int)$v;
                    if ($mins < 1) {
                        $mins = 20;
                    }
                    if ($mins > 1440) {
                        $mins = 1440;
                    }
                    $v = (string)$mins;
                }
                $this->model->set_setting($f, trim((string)$v));
            }
        }
        // Tokens: vazio mantém o salvo.
        $promo_token = trim((string)$this->input->post('promo_bot_token'));
        if ($promo_token !== '') {
            $this->model->set_setting('promo_bot_token', $promo_token);
        }
        $sales_token = trim((string)$this->input->post('sales_bot_token'));
        if ($sales_token !== '') {
            $this->model->set_setting('sales_bot_token', $sales_token);
        }
        $upload_token = trim((string)$this->input->post('upload_bot_token'));
        if ($upload_token !== '') {
            $this->model->set_setting('upload_bot_token', $upload_token);
        }
        // Secrets dos webhooks: gera se ainda não existirem.
        if (trim((string)$this->model->get_setting('promo_secret', '')) === '') {
            $this->model->set_setting('promo_secret', bin2hex(random_bytes(24)));
        }
        if (trim((string)$this->model->get_setting('sales_secret', '')) === '') {
            $this->model->set_setting('sales_secret', bin2hex(random_bytes(24)));
        }
        if (trim((string)$this->model->get_setting('upload_secret', '')) === '') {
            $this->model->set_setting('upload_secret', bin2hex(random_bytes(24)));
        }
        $this->model->log('settings', 'Configurações do VIP BOT salvas no admin', null);
        ms(array('status' => 'success', 'message' => 'Configurações salvas'));
    }

    public function ajax_set_webhook()
    {
        $which = (string)$this->input->post('which');
        $flow = $this->flow();
        if ($which === 'promo') {
            $tg = $flow->promo_bot();
            $url = cn('checkout/vipbot/promo');
            $secret = trim((string)$this->model->get_setting('promo_secret', ''));
            $label = 'divulgação';
            $secret_key = 'promo_secret';
        } elseif ($which === 'upload') {
            $tg = $flow->upload_bot();
            $url = cn('checkout/vipbot/upload');
            $secret = trim((string)$this->model->get_setting('upload_secret', ''));
            $label = 'upload';
            $secret_key = 'upload_secret';
        } else {
            $tg = $flow->sales_bot();
            $url = cn('checkout/vipbot/sales');
            $secret = trim((string)$this->model->get_setting('sales_secret', ''));
            $label = 'vendas';
            $secret_key = 'sales_secret';
        }
        if ($tg === null) {
            ms(array('status' => 'error', 'message' => 'Cole o token do bot de ' . $label . ' primeiro e salve'));
        }
        if ($secret === '') {
            $secret = bin2hex(random_bytes(24));
            $this->model->set_setting($secret_key, $secret);
        }
        $res = $tg->set_webhook($url, $secret);
        if (!empty($res['ok'])) {
            $this->model->log('webhook', 'Webhook do bot de ' . $label . ' definido', null);
            ms(array('status' => 'success', 'message' => 'Webhook do bot de ' . $label . ' definido'));
        }
        $desc = isset($res['description']) ? $res['description'] : 'erro desconhecido';
        ms(array('status' => 'error', 'message' => 'Telegram recusou: ' . $desc));
    }

    public function ajax_test_send()
    {
        $chat_id = trim((string)$this->input->post('chat_id'));
        if ($chat_id === '') {
            $chat_id = trim((string)$this->model->get_setting('notify_chat_id', ''));
        }
        if ($chat_id === '') {
            ms(array('status' => 'error', 'message' => 'Informe o chat ID de teste (ou configure o chat de avisos)'));
        }
        $tg = $this->flow()->promo_bot();
        if ($tg === null) {
            ms(array('status' => 'error', 'message' => 'Cole o token do bot de divulgação primeiro e salve'));
        }
        $res = $this->flow()->send_promo($tg, $chat_id);
        if (!empty($res['ok'])) {
            ms(array('status' => 'success', 'message' => 'Divulgação de teste enviada'));
        }
        $desc = isset($res['description']) ? $res['description'] : 'erro desconhecido';
        ms(array('status' => 'error', 'message' => 'Falha no envio: ' . $desc));
    }

    /** Envia a divulgação (vídeo atual + texto + botão) para os grupos. */
    public function ajax_broadcast()
    {
        $res = $this->flow()->broadcast_to_groups();
        $msg = $res['message'];
        if (!empty($res['results'])) {
            $fails = array();
            foreach ($res['results'] as $r) {
                if (!$r['ok']) {
                    $fails[] = $r['chat_id'] . ': ' . $r['error'];
                }
            }
            if (!empty($fails)) {
                $msg .= ' — falhas: ' . implode(' | ', $fails);
            }
        }
        ms(array('status' => $res['ok'] ? 'success' : 'error', 'message' => $msg));
    }

    /* ---------------- Fila automática de mídias ---------------- */

    /** Posta a próxima mídia da fila agora (ignora o intervalo). */
    public function ajax_queue_post_now()
    {
        $res = $this->flow()->post_next_from_queue(true);
        ms(array('status' => !empty($res['ok']) ? 'success' : 'error', 'message' => $res['message']));
    }

    public function ajax_queue_move()
    {
        $item_id = (int)$this->input->post('item_id');
        $direction = (int)$this->input->post('direction');
        if ($this->model->move_queue_item($item_id, $direction)) {
            ms(array('status' => 'success', 'message' => 'Ordem do ciclo atualizada'));
        }
        ms(array('status' => 'error', 'message' => 'Não foi possível mover (item já está na ponta ou fora do ciclo)'));
    }

    public function ajax_queue_delete()
    {
        $item_id = (int)$this->input->post('item_id');
        $this->model->delete_queue_item($item_id);
        $this->model->log('queue_delete', 'Mídia #' . $item_id . ' removida da fila pelo painel', null);
        ms(array('status' => 'success', 'message' => 'Mídia removida da fila'));
    }

    /** Apaga de uma vez só as mídias marcadas nas caixinhas da fila. */
    public function ajax_queue_delete_selected()
    {
        $item_ids = $this->input->post('item_ids');
        if (!is_array($item_ids)) {
            $item_ids = ($item_ids === null || $item_ids === '') ? array() : array($item_ids);
        }
        $ids = array();
        foreach ($item_ids as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        if (empty($ids)) {
            ms(array('status' => 'error', 'message' => 'Selecione pelo menos uma mídia para apagar'));
        }
        $removed = $this->model->delete_queue_items($ids);
        $this->model->log('queue_delete_selected', $removed . ' mídia(s) selecionada(s) removida(s) da fila pelo painel (IDs: ' . implode(',', $ids) . ')', null);
        $counts = $this->model->queue_counts();
        $total = $counts['waiting'] + $counts['posted'] + $counts['error'];
        ms(array('status' => 'success', 'message' => $removed . ' mídia(s) selecionada(s) apagada(s). Restam ' . $total . ' na fila.'));
    }

    /** Limpa a fila inteira (todos os status). O histórico de envios fica. */
    public function ajax_queue_clear_all()
    {
        $removed = $this->model->clear_queue();
        $this->model->log('queue_clear_all', 'Fila de mídias limpa pelo painel (' . $removed . ' mídia(s) removida(s))', null);
        ms(array('status' => 'success', 'message' => 'Fila limpa: ' . $removed . ' mídia(s) apagada(s).'));
    }

    public function ajax_queue_requeue()
    {
        $item_id = (int)$this->input->post('item_id');
        $this->model->requeue_queue_item($item_id);
        ms(array('status' => 'success', 'message' => 'Mídia de volta ao ciclo (fim da fila)'));
    }

    public function ajax_queue_clear_posted()
    {
        $removed = $this->model->clear_posted_queue();
        ms(array('status' => 'success', 'message' => $removed . ' mídia(s) postada(s) removida(s) da lista'));
    }

    /** Upload de vários arquivos de uma vez para a fila. */
    public function upload_queue()
    {
        if (empty($_FILES['queue_files']) || !isset($_FILES['queue_files']['name']) || !is_array($_FILES['queue_files']['name'])) {
            redirect(cn('vipbot/settings?error=' . urlencode('Nenhum arquivo enviado para a fila')));
            return;
        }
        $files = $_FILES['queue_files'];
        $added = 0;
        $errors = array();
        $total = count($files['name']);
        for ($i = 0; $i < $total; $i++) {
            if (!isset($files['error'][$i]) || $files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $name = basename((string)$files['name'][$i]);
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = $name . ': falha no upload (arquivo grande demais?)';
                continue;
            }
            $up = $this->handle_video_upload(array(
                'name' => $files['name'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'size' => $files['size'][$i],
                'error' => $files['error'][$i],
            ));
            if (!$up['ok']) {
                $errors[] = $name . ': ' . $up['message'];
                continue;
            }
            $media_type = strpos((string)$up['mime'], 'image/') === 0 ? 'image' : 'video';
            $this->model->add_queue_item($up['original_name'], $up['mime'], $media_type, $up['size'], $up['data'], null, 'panel');
            $added++;
        }
        if ($added > 0) {
            $this->model->log('queue_add', $added . ' mídia(s) adicionada(s) à fila pelo painel', null);
        }
        if ($added === 0) {
            $msg = !empty($errors) ? implode(' | ', $errors) : 'Nenhum arquivo válido';
            redirect(cn('vipbot/settings?error=' . urlencode($msg)));
            return;
        }
        if (!empty($errors)) {
            redirect(cn('vipbot/settings?error=' . urlencode($added . ' mídia(s) na fila. Recusadas: ' . implode(' | ', $errors))));
            return;
        }
        redirect(cn('vipbot/settings?saved=1'));
    }

    /** Prévia de uma mídia da fila (só admin logado; exige blob no banco). */
    public function queue_preview($item_id = 0)
    {
        $item = $this->model->get_queue_item((int)$item_id, true);
        if (empty($item) || empty($item->data)) {
            http_response_code(404);
            echo 'Sem prévia';
            return;
        }
        header('Content-Type: ' . (!empty($item->mime) ? $item->mime : ($item->media_type === 'image' ? 'image/jpeg' : 'video/mp4')));
        header('Content-Length: ' . strlen($item->data));
        header('Cache-Control: private, max-age=0');
        echo $item->data;
    }

    /* ---------------- Upload do vídeo ---------------- */

    public function upload_video()
    {
        if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            $up = $this->handle_video_upload($_FILES['video_file']);
            if (!$up['ok']) {
                redirect(cn('vipbot/settings?error=' . urlencode($up['message'])));
                return;
            }
            $this->model->save_video($up['original_name'], $up['mime'], $up['size'], $up['data']);
            $this->model->log('video', 'Vídeo de divulgação enviado (' . $up['original_name'] . ', ' . round($up['size'] / 1048576, 1) . ' MB)', null);
            redirect(cn('vipbot/settings?saved=1'));
            return;
        }
        if ((int)$this->input->post('remove_video') === 1) {
            $this->model->delete_video();
            $this->model->log('video', 'Vídeo de divulgação removido', null);
            redirect(cn('vipbot/settings?saved=1'));
            return;
        }
        redirect(cn('vipbot/settings?error=' . urlencode('Nenhum vídeo enviado')));
    }

    private function handle_video_upload($file)
    {
        if ($file['size'] <= 0) {
            return array('ok' => false, 'message' => 'Arquivo vazio ou inválido');
        }
        $original_name = basename((string)$file['name']);
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if ($ext === 'mp4') {
            if ($file['size'] > 45 * 1024 * 1024) {
                return array('ok' => false, 'message' => 'O vídeo passa de 45 MB');
            }
            if ($mime === false || strpos($mime, 'video/') !== 0) {
                return array('ok' => false, 'message' => 'Arquivo não é um vídeo válido');
            }
        } elseif (in_array($ext, array('jpg', 'jpeg', 'png', 'webp'), true)) {
            if ($file['size'] > 10 * 1024 * 1024) {
                return array('ok' => false, 'message' => 'A imagem passa de 10 MB');
            }
            if ($mime === false || !in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), true)) {
                return array('ok' => false, 'message' => 'Arquivo não é uma imagem JPG, PNG ou WEBP válida');
            }
        } else {
            return array('ok' => false, 'message' => 'Envie um vídeo MP4 ou uma imagem JPG, PNG ou WEBP');
        }

        $data = file_get_contents($file['tmp_name']);
        if ($data === false || $data === '') {
            return array('ok' => false, 'message' => 'Não foi possível ler o arquivo enviado');
        }
        return array(
            'ok' => true,
            'original_name' => $original_name,
            'mime' => $mime,
            'size' => (int)$file['size'],
            'data' => $data,
        );
    }

    /** Prévia do vídeo atual (só admin logado). */
    public function video_preview()
    {
        $video = $this->model->get_video_data();
        if (empty($video) || empty($video->data)) {
            http_response_code(404);
            echo 'Sem vídeo';
            return;
        }
        header('Content-Type: ' . (!empty($video->mime) ? $video->mime : 'video/mp4'));
        header('Content-Length: ' . strlen($video->data));
        header('Cache-Control: private, max-age=0');
        echo $video->data;
    }
}
