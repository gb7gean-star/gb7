<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/gb7store/libraries/Gb7store_telegram.php';
require_once APPPATH . 'modules/gb7store/libraries/Gb7store_mp.php';

/**
 * GB7 STORE — Painel administrativo (dentro do admin do painel SMM).
 *
 * Rotas (HMVC): /gb7store, /gb7store/products, /gb7store/product_update,
 * /gb7store/orders, /gb7store/settings, /gb7store/logs.
 *
 * Todo o admin exige login de admin/suporte, como os outros módulos.
 * Os webhooks ficam no controller `webhook` (público) e não passam por aqui.
 */
class gb7store extends MX_Controller
{
    public $module = 'gb7store';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('gb7store_model', 'model');

        if (!get_role('admin') && !get_role('supporter')) {
            redirect(cn('admin'));
        }
    }

    /* ---------------- Dashboard ---------------- */

    public function index()
    {
        $data = array(
            'module'       => $this->module,
            'stats'        => $this->model->get_stats(),
            'recent_orders' => $this->model->get_orders('', 10),
            'recent_logs'  => $this->model->get_logs(10),
            'webhook_tg'   => cn('checkout/gb7store/telegram'),
            'webhook_mp'   => cn('checkout/gb7store/mercadopago'),
            'bot_configured' => $this->model->bot_token() !== '',
        );
        $this->template->build('index', $data);
    }

    /* ---------------- Produtos ---------------- */

    public function products()
    {
        $data = array(
            'module'   => $this->module,
            'products' => $this->model->get_products(false),
            'saved'    => get('saved'),
            'error'    => get('error'),
        );
        $this->template->build('products', $data);
    }

    public function product_update($ids = '')
    {
        $product = null;
        $file = null;
        $cover = null;
        $variations = array();
        $stock_lines_text = '';
        $stock_available = 0;
        if ($ids !== '') {
            $product = $this->model->get_product($ids);
            if (!empty($product)) {
                $file = $this->model->get_product_file($product->id);
                $cover = $this->model->get_product_cover($product->id);
                $variations = $this->model->get_variations($product->id);
                $stock_lines_text = implode("\n", $this->model->get_available_stock_lines($product->id, null));
                $stock_available = $this->model->count_available_stock($product->id, null);
                foreach ($variations as $v) {
                    $vlines = $this->model->get_available_stock_lines($product->id, (int)$v->id);
                    $v->stock_lines_text = implode("\n", $vlines);
                    $v->stock_available = count($vlines);
                }
            }
        }
        $data = array(
            'module'           => $this->module,
            'product'          => $product,
            'file'             => $file,
            'cover'            => $cover,
            'variations'       => $variations,
            'stock_lines_text' => $stock_lines_text,
            'stock_available'  => $stock_available,
        );
        $this->template->build('product_update', $data);
    }

    /**
     * Salva o produto (POST comum com multipart, por causa do upload).
     * Redireciona para a lista com ?saved=1 ou ?error=mensagem.
     */
    public function product_save($ids = '')
    {
        $name = trim((string)$this->input->post('name'));
        $description = trim((string)$this->input->post('description'));
        $price_raw = str_replace(',', '.', trim((string)$this->input->post('price')));
        $price = (float)$price_raw;
        $type = $this->input->post('type');
        $type = in_array($type, array('file', 'text', 'link'), true) ? $type : 'file';
        $content = trim((string)$this->input->post('content'));
        $stock_raw = trim((string)$this->input->post('stock'));
        $stock = ($stock_raw === '') ? null : max(0, (int)$stock_raw);
        $status = (int)$this->input->post('status') === 1 ? 1 : 0;

        $fail = function ($msg) {
            redirect(cn('gb7store/products?error=' . urlencode($msg)));
        };

        if ($name === '') {
            $fail('O nome do produto é obrigatório');
            return;
        }
        if ($price <= 0) {
            $fail('O preço precisa ser maior que zero');
            return;
        }
        if (($type === 'text' || $type === 'link') && $content === '') {
            $fail('Informe o conteúdo (código ou link) do produto');
            return;
        }
        if ($type === 'link' && strpos($content, 'http') !== 0) {
            $fail('O link precisa começar com http:// ou https://');
            return;
        }

        // Variações (no máximo 4): linhas com nome preenchido.
        $var_names = $this->input->post('var_name');
        $var_prices = $this->input->post('var_price');
        $var_stocks = $this->input->post('var_stock');
        $var_actives = $this->input->post('var_active');
        $variations = array();
        if (is_array($var_names)) {
            foreach ($var_names as $i => $vname) {
                $vname = trim((string)$vname);
                $vprice_raw = isset($var_prices[$i]) ? str_replace(',', '.', trim((string)$var_prices[$i])) : '';
                $vstock_raw = isset($var_stocks[$i]) ? trim((string)$var_stocks[$i]) : '';
                if ($vname === '' && $vprice_raw === '') {
                    continue; // linha vazia
                }
                if ($vname === '') {
                    $fail('Toda variação precisa de um nome');
                    return;
                }
                $vprice = (float)$vprice_raw;
                if ($vprice <= 0) {
                    $fail('A variação "' . $vname . '" precisa de um preço maior que zero');
                    return;
                }
                $variations[] = array(
                    'name'       => $vname,
                    'price'      => $vprice,
                    'stock'      => ($vstock_raw === '') ? null : max(0, (int)$vstock_raw),
                    'status'     => (isset($var_actives[$i]) && (int)$var_actives[$i] === 1) ? 1 : 0,
                    'form_index' => (int)$i,
                );
            }
        }
        if (count($variations) > 4) {
            $fail('No máximo 4 variações por produto');
            return;
        }

        // Estoque dinâmico (um link/código por linha): valida o tamanho.
        $stock_lines = $this->model->normalize_stock_lines((string)$this->input->post('stock_lines'));
        foreach ($stock_lines as $line) {
            if (mb_strlen($line, 'UTF-8') > 2000) {
                $fail('Cada linha do estoque dinâmico pode ter no máximo 2000 caracteres');
                return;
            }
        }
        $var_stock_lines_raw = $this->input->post('var_stock_lines');
        $var_stock_lines = array();
        if (is_array($var_stock_lines_raw)) {
            foreach ($var_stock_lines_raw as $i => $txt) {
                $parsed = $this->model->normalize_stock_lines((string)$txt);
                foreach ($parsed as $line) {
                    if (mb_strlen($line, 'UTF-8') > 2000) {
                        $fail('Cada linha do estoque dinâmico pode ter no máximo 2000 caracteres');
                        return;
                    }
                }
                $var_stock_lines[(int)$i] = $parsed;
            }
        }
        // Guarda a posição original de cada variação no formulário, para
        // ligar as linhas de estoque à variação certa depois de salvar
        // (save_variations recria as variações com ids novos).
        // (form_index já vem do loop de variações acima.)

        $is_new = ($ids === '');
        $product = $is_new ? null : $this->model->get_product($ids);
        if (!$is_new && empty($product)) {
            $fail('Produto não encontrado');
            return;
        }

        $data = array(
            'name'        => $name,
            'description' => $description,
            'price'       => $price,
            'type'        => $type,
            'content'     => ($type === 'file') ? null : $content,
            'stock'       => $stock,
            'status'      => $status,
            'changed'     => NOW,
        );

        if ($is_new) {
            $data['ids'] = ids();
            $data['created'] = NOW;
            $this->db->insert($this->model->tb_products, $data);
            $product_id = (int)$this->db->insert_id();
        } else {
            $product_id = (int)$product->id;
            $this->db->update($this->model->tb_products, $data, array('id' => $product_id));
        }

        // Upload do arquivo digital (só para produtos do tipo arquivo).
        if ($type === 'file' && isset($_FILES['digital_file']) && $_FILES['digital_file']['error'] === UPLOAD_ERR_OK) {
            $up = $this->handle_upload($_FILES['digital_file']);
            if (!$up['ok']) {
                $fail($up['message']);
                return;
            }
            $this->model->save_product_file(
                $product_id,
                $up['original_name'],
                $up['mime'],
                $up['size'],
                $up['data']
            );
        }

        // Capa do produto (JPG/PNG, até 5 MB, guardada como está).
        if ((int)$this->input->post('remove_cover') === 1) {
            $this->model->delete_product_cover($product_id);
        }
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $up = $this->handle_cover_upload($_FILES['cover_image']);
            if (!$up['ok']) {
                $fail($up['message']);
                return;
            }
            $this->model->save_product_cover(
                $product_id,
                $up['original_name'],
                $up['mime'],
                $up['size'],
                $up['data']
            );
        }

        // Variações (substitui todas: no máximo 4, já validadas acima).
        $this->model->save_variations($product_id, $variations);

        // Estoque dinâmico: substitui os itens disponíveis pelas linhas
        // coladas (produto + cada variação, pela posição no formulário).
        $this->model->save_stock_items($product_id, null, $stock_lines);
        $fresh_variations = $this->model->get_variations($product_id);
        foreach ($variations as $idx => $var) {
            $fi = isset($var['form_index']) ? (int)$var['form_index'] : $idx;
            $lines = isset($var_stock_lines[$fi]) ? $var_stock_lines[$fi] : array();
            if (isset($fresh_variations[$idx])) {
                $this->model->save_stock_items($product_id, (int)$fresh_variations[$idx]->id, $lines);
            }
        }

        $this->model->log('product', ($is_new ? 'Produto criado: ' : 'Produto atualizado: ') . $name . ' (R$ ' . number_format($price, 2, ',', '.') . ')', null);
        redirect(cn('gb7store/products?saved=1'));
    }

    /**
     * Valida a imagem de capa. JPG/PNG até 5 MB, guardada como está
     * (sem redimensionar — a capa do GGMax já vem no tamanho certo).
     */
    private function handle_cover_upload($file)
    {
        $max_size = 5 * 1024 * 1024; // 5 MB
        $allowed_ext = array('jpg', 'jpeg', 'png');
        $allowed_mime = array('image/jpeg', 'image/png');

        if ($file['size'] > $max_size) {
            return array('ok' => false, 'message' => 'A capa passa de 5 MB');
        }
        if ($file['size'] <= 0) {
            return array('ok' => false, 'message' => 'Imagem de capa vazia ou inválida');
        }

        $original_name = basename((string)$file['name']);
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext, true)) {
            return array('ok' => false, 'message' => 'A capa precisa ser JPG ou PNG');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if ($mime === false || !in_array($mime, $allowed_mime, true)) {
            return array('ok' => false, 'message' => 'A capa precisa ser uma imagem JPG ou PNG válida');
        }

        $data = file_get_contents($file['tmp_name']);
        if ($data === false || $data === '') {
            return array('ok' => false, 'message' => 'Não foi possível ler a imagem de capa enviada');
        }

        return array(
            'ok' => true,
            'original_name' => $original_name,
            'mime' => $mime,
            'size' => (int)$file['size'],
            'data' => $data,
        );
    }

    /**
     * Valida e lê o arquivo enviado. Nunca executa o upload nem o salva
     * em disco permanente: o conteúdo vai para o banco (MEDIUMBLOB).
     */
    private function handle_upload($file)
    {
        $max_size = 16 * 1024 * 1024; // 16 MB (limite do MEDIUMBLOB)
        $allowed_ext = array('zip', 'pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt');

        if ($file['size'] > $max_size) {
            return array('ok' => false, 'message' => 'O arquivo passa de 16 MB');
        }
        if ($file['size'] <= 0) {
            return array('ok' => false, 'message' => 'Arquivo vazio ou inválido');
        }

        $original_name = basename((string)$file['name']);
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext, true)) {
            return array('ok' => false, 'message' => 'Tipo de arquivo não permitido. Use: ' . implode(', ', $allowed_ext));
        }

        // Bloqueia qualquer coisa executável disfarçada.
        $blocked = array('php', 'phtml', 'exe', 'sh', 'js', 'html', 'htm', 'svg');
        if (in_array($ext, $blocked, true)) {
            return array('ok' => false, 'message' => 'Tipo de arquivo não permitido');
        }

        $data = file_get_contents($file['tmp_name']);
        if ($data === false || $data === '') {
            return array('ok' => false, 'message' => 'Não foi possível ler o arquivo enviado');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if ($mime === false || $mime === '') {
            $mime = 'application/octet-stream';
        }

        return array(
            'ok' => true,
            'original_name' => $original_name,
            'mime' => $mime,
            'size' => (int)$file['size'],
            'data' => $data,
        );
    }

    public function ajax_toggle_product($ids = '')
    {
        $product = $this->model->get_product($ids);
        if (empty($product)) {
            redirect(cn('gb7store/products?error=' . urlencode('Produto não encontrado')));
            return;
        }
        $new_status = ((int)$product->status === 1) ? 0 : 1;
        $this->db->update($this->model->tb_products, array('status' => $new_status, 'changed' => NOW), array('id' => (int)$product->id));
        redirect(cn('gb7store/products?saved=1'));
    }

    public function ajax_delete_product($ids = '')
    {
        if (!get_role('admin')) {
            ms(array('status' => 'error', 'message' => 'Sem permissão para excluir'));
        }
        $product = $this->model->get_product($ids);
        if (empty($product)) {
            ms(array('status' => 'error', 'message' => 'Produto não encontrado'));
        }
        $orders = $this->db->select('COUNT(*) AS total')->from($this->model->tb_orders)->where('product_id', (int)$product->id)->get()->row();
        if (!empty($orders) && (int)$orders->total > 0) {
            ms(array('status' => 'error', 'message' => 'Este produto já tem pedidos — desative-o em vez de excluir'));
        }
        $this->db->delete($this->model->tb_files, array('product_id' => (int)$product->id));
        $this->db->delete($this->model->tb_variations, array('product_id' => (int)$product->id));
        $this->db->delete($this->model->tb_stock_items, array('product_id' => (int)$product->id));
        $this->db->delete($this->model->tb_products, array('id' => (int)$product->id));
        $this->model->log('product', 'Produto excluído: ' . $product->name, null);
        ms(array('status' => 'success', 'ids' => $ids, 'message' => 'Excluído com sucesso'));
    }

    /* ---------------- Pedidos ---------------- */

    public function orders($status = '')
    {
        $allowed = array('', 'pending', 'approved', 'delivered', 'cancelled');
        if (!in_array($status, $allowed, true)) {
            $status = '';
        }
        $data = array(
            'module' => $this->module,
            'orders' => $this->model->get_orders($status, 100),
            'status' => $status,
            'saved'  => get('saved'),
            'error'  => get('error'),
        );
        $this->template->build('orders', $data);
    }

    /** Reenvio manual do produto de um pedido aprovado. */
    public function ajax_resend($order_id = '')
    {
        $order_id = (int)$order_id;
        if ($order_id <= 0) {
            ms(array('status' => 'error', 'message' => 'Pedido inválido'));
        }
        $order = $this->model->get_order($order_id);
        if (empty($order)) {
            ms(array('status' => 'error', 'message' => 'Pedido não encontrado'));
        }
        if ($order->status === 'delivered') {
            ms(array('status' => 'success', 'message' => 'Pedido já estava entregue'));
        }
        $result = $this->model->deliver_order($order_id);
        if ($result['ok']) {
            ms(array('status' => 'success', 'message' => $result['message']));
        } else {
            ms(array('status' => 'error', 'message' => $result['message']));
        }
    }

    /* ---------------- Configurações ---------------- */

    public function settings()
    {
        $data = array(
            'module'   => $this->module,
            'settings' => array(
                'bot_token'        => $this->model->get_setting('bot_token', ''),
                'bot_username'     => $this->model->get_setting('bot_username', ''),
                'bot_secret_token' => $this->model->get_setting('bot_secret_token', ''),
                'support_username' => $this->model->get_setting('support_username', ''),
                'notify_chat_id'   => $this->model->get_setting('notify_chat_id', ''),
                'mp_access_token'  => $this->model->get_setting('mp_access_token', ''),
                'mp_webhook_secret' => $this->model->get_setting('mp_webhook_secret', ''),
            ),
            'webhook_tg' => cn('checkout/gb7store/telegram'),
            'webhook_mp' => cn('checkout/gb7store/mercadopago'),
        );
        $this->template->build('settings', $data);
    }

    public function ajax_settings()
    {
        $bot_token = trim((string)$this->input->post('bot_token'));
        $bot_username = trim(ltrim((string)$this->input->post('bot_username'), '@'));
        $support_username = trim(ltrim((string)$this->input->post('support_username'), '@'));
        $notify_chat_id = trim((string)$this->input->post('notify_chat_id'));
        $mp_access_token = trim((string)$this->input->post('mp_access_token'));
        $mp_webhook_secret = trim((string)$this->input->post('mp_webhook_secret'));

        // Campos de senha: se vier vazio, mantém o valor salvo (não apaga).
        if ($bot_token !== '') {
            $this->model->set_setting('bot_token', $bot_token);
        }
        if ($mp_access_token !== '') {
            $this->model->set_setting('mp_access_token', $mp_access_token);
        }
        if ($mp_webhook_secret !== '') {
            $this->model->set_setting('mp_webhook_secret', $mp_webhook_secret);
        }

        $this->model->set_setting('bot_username', $bot_username);
        $this->model->set_setting('support_username', $support_username);
        $this->model->set_setting('notify_chat_id', $notify_chat_id);

        // Secret do webhook do Telegram: gera um se ainda não existir.
        $secret = trim((string)$this->model->get_setting('bot_secret_token', ''));
        if ($secret === '') {
            $secret = bin2hex(random_bytes(24));
            $this->model->set_setting('bot_secret_token', $secret);
        }

        $this->model->log('settings', 'Configurações da GB7 STORE atualizadas', null);
        ms(array('status' => 'success', 'message' => 'Configurações salvas'));
    }

    /** Define o webhook do Telegram apontando para o endpoint do módulo. */
    public function ajax_set_webhook()
    {
        $token = $this->model->bot_token();
        if ($token === '') {
            ms(array('status' => 'error', 'message' => 'Cole o token do bot primeiro e salve as configurações'));
        }

        $secret = trim((string)$this->model->get_setting('bot_secret_token', ''));
        if ($secret === '') {
            $secret = bin2hex(random_bytes(24));
            $this->model->set_setting('bot_secret_token', $secret);
        }

        $tg = new Gb7store_telegram($token);
        $result = $tg->set_webhook(cn('checkout/gb7store/telegram'), $secret);

        if (!empty($result['ok'])) {
            $this->model->log('settings', 'Webhook do Telegram definido: ' . cn('checkout/gb7store/telegram'), null);
            ms(array('status' => 'success', 'message' => 'Webhook definido com sucesso! O bot já pode receber mensagens.'));
        }

        $desc = isset($result['description']) ? $result['description'] : 'erro desconhecido';
        $this->model->log('settings', 'Falha ao definir webhook do Telegram: ' . $desc, null);
        ms(array('status' => 'error', 'message' => 'Falha ao definir o webhook: ' . $desc));
    }

    /* ---------------- Logs ---------------- */

    public function logs()
    {
        $data = array(
            'module' => $this->module,
            'logs'   => $this->model->get_logs(200),
        );
        $this->template->build('logs', $data);
    }
}
