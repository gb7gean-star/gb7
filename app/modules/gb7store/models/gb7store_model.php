<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'modules/gb7store/libraries/Gb7store_telegram.php';

/**
 * GB7 STORE — Model (tabelas gb7store_*).
 *
 * As tabelas novas usam AUTO_INCREMENT (TiDB suporta) e a coluna `ids`
 * (md5) segue o padrão do painel para URLs públicas.
 */
class gb7store_model extends MY_Model
{
    public $tb_products = 'gb7store_products';
    public $tb_files    = 'gb7store_files';
    public $tb_variations = 'gb7store_variations';
    public $tb_stock_items = 'gb7store_stock_items';
    public $tb_orders   = 'gb7store_orders';
    public $tb_settings = 'gb7store_settings';
    public $tb_logs     = 'gb7store_logs';
    public $tb_bot_state = 'gb7store_bot_state';

    /* ---------------- Estado do bot (fluxo de compra) ---------------- */

    /** Estado por usuário do Telegram (ex.: aguardando e-mail). */
    public function get_bot_state($telegram_user_id)
    {
        return $this->get('*', $this->tb_bot_state, array('telegram_user_id' => (int)$telegram_user_id));
    }

    public function set_bot_state($telegram_user_id, $state, $order_id = null, $product_ids = null)
    {
        $data = array(
            'telegram_user_id' => (int)$telegram_user_id,
            'state'            => $state,
            'order_id'         => ($order_id === null) ? null : (int)$order_id,
            'product_ids'      => $product_ids,
            'updated'          => NOW,
        );
        $existing = $this->get_bot_state($telegram_user_id);
        if (empty($existing)) {
            $this->db->insert($this->tb_bot_state, $data);
        } else {
            $this->db->update($this->tb_bot_state, $data, array('telegram_user_id' => (int)$telegram_user_id));
        }
    }

    public function clear_bot_state($telegram_user_id)
    {
        $this->db->delete($this->tb_bot_state, array('telegram_user_id' => (int)$telegram_user_id));
    }

    /** Cancela pedidos pendentes sem Pix de um usuário (compra abandonada). */
    public function cancel_unpaid_pending_orders($telegram_user_id)
    {
        $this->db->set('status', 'cancelled');
        $this->db->set('changed', NOW);
        $this->db->where('telegram_user_id', (int)$telegram_user_id);
        $this->db->where('status', 'pending');
        $this->db->where('mp_payment_id IS NULL', null, false);
        $this->db->update($this->tb_orders);
    }

    /* ---------------- Configurações ---------------- */

    public function get_setting($key, $default = '')
    {
        $row = $this->get('value', $this->tb_settings, array('key' => $key));
        if (empty($row)) {
            return $default;
        }
        return $row->value;
    }

    public function set_setting($key, $value)
    {
        $row = $this->get('id', $this->tb_settings, array('key' => $key));
        $data = array('key' => $key, 'value' => $value, 'changed' => NOW);
        if (empty($row)) {
            $this->db->insert($this->tb_settings, $data);
        } else {
            $this->db->update($this->tb_settings, $data, array('id' => $row->id));
        }
    }

    /** Access Token do MP: o da loja tem prioridade; sem ele, usa o do painel SMM. */
    public function mp_access_token()
    {
        $token = trim((string)$this->get_setting('mp_access_token', ''));
        if ($token !== '') {
            return $token;
        }
        return trim((string)get_option('mercadopago_access_token', ''));
    }

    public function bot_token()
    {
        return trim((string)$this->get_setting('bot_token', ''));
    }

    /* ---------------- Logs ---------------- */

    public function log($type, $message, $data = null)
    {
        $data_str = null;
        if ($data !== null) {
            $data_str = is_string($data) ? $data : json_encode($data);
            if (strlen($data_str) > 4000) {
                $data_str = substr($data_str, 0, 4000);
            }
        }
        $this->db->insert($this->tb_logs, array(
            'type'    => substr((string)$type, 0, 50),
            'message' => (string)$message,
            'data'    => $data_str,
            'created' => NOW,
        ));
    }

    public function get_logs($limit = 100)
    {
        $this->db->select('*');
        $this->db->from($this->tb_logs);
        $this->db->order_by('id', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    /* ---------------- Produtos ---------------- */

    public function get_products($active_only = false)
    {
        $this->db->select('p.*, (SELECT COUNT(*) FROM ' . $this->tb_files . ' f WHERE f.product_id = p.id AND f.kind = \'file\') AS has_file, (SELECT COUNT(*) FROM ' . $this->tb_files . ' f WHERE f.product_id = p.id AND f.kind = \'cover\') AS has_cover, (SELECT COUNT(*) FROM ' . $this->tb_variations . ' v WHERE v.product_id = p.id) AS variations_count, (SELECT COUNT(*) FROM ' . $this->tb_stock_items . ' s WHERE s.product_id = p.id AND s.status = \'available\' AND (s.variation_id IS NULL OR EXISTS (SELECT 1 FROM ' . $this->tb_variations . ' vv WHERE vv.id = s.variation_id AND vv.product_id = s.product_id))) AS dynamic_available, (SELECT COUNT(*) FROM ' . $this->tb_stock_items . ' s WHERE s.product_id = p.id) AS dynamic_total');
        $this->db->from($this->tb_products . ' p');
        if ($active_only) {
            $this->db->where('p.status', 1);
        }
        $this->db->order_by('p.created', 'DESC');
        return $this->db->get()->result();
    }

    /** Primeiro produto ativo (menor id) — o bot trabalha com produto único. */
    public function get_first_active_product()
    {
        $this->db->select('*');
        $this->db->from($this->tb_products);
        $this->db->where('status', 1);
        $this->db->order_by('id', 'ASC');
        $this->db->limit(1);
        return $this->db->get()->row();
    }

    public function get_product($id_or_ids)
    {
        $this->db->select('*');
        $this->db->from($this->tb_products);
        if (ctype_digit((string)$id_or_ids)) {
            $this->db->where('id', (int)$id_or_ids);
        } else {
            $this->db->where('ids', $id_or_ids);
        }
        return $this->db->get()->row();
    }

    /** Arquivo digital do produto (kind='file'). A capa nunca é entregue. */
    public function get_product_file($product_id)
    {
        $this->db->select('*');
        $this->db->from($this->tb_files);
        $this->db->where('product_id', (int)$product_id);
        $this->db->where('kind', 'file');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        return $this->db->get()->row();
    }

    public function save_product_file($product_id, $original_name, $mime, $size, $data)
    {
        $this->db->delete($this->tb_files, array('product_id' => (int)$product_id, 'kind' => 'file'));
        $this->db->insert($this->tb_files, array(
            'product_id'    => (int)$product_id,
            'kind'          => 'file',
            'original_name' => $original_name,
            'mime'          => $mime,
            'size'          => (int)$size,
            'data'          => $data,
            'created'       => NOW,
        ));
        return $this->db->insert_id();
    }

    /** Capa do produto (kind='cover', uma por produto). */
    public function get_product_cover($product_id)
    {
        $this->db->select('*');
        $this->db->from($this->tb_files);
        $this->db->where('product_id', (int)$product_id);
        $this->db->where('kind', 'cover');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        return $this->db->get()->row();
    }

    public function save_product_cover($product_id, $original_name, $mime, $size, $data)
    {
        $this->db->delete($this->tb_files, array('product_id' => (int)$product_id, 'kind' => 'cover'));
        $this->db->insert($this->tb_files, array(
            'product_id'    => (int)$product_id,
            'kind'          => 'cover',
            'original_name' => $original_name,
            'mime'          => $mime,
            'size'          => (int)$size,
            'data'          => $data,
            'created'       => NOW,
        ));
        return $this->db->insert_id();
    }

    public function delete_product_cover($product_id)
    {
        $this->db->delete($this->tb_files, array('product_id' => (int)$product_id, 'kind' => 'cover'));
        return $this->db->affected_rows();
    }

    /* ---------------- Variações ---------------- */

    /** Variações de um produto, na ordem cadastrada. Máximo 4 por produto. */
    public function get_variations($product_id, $active_only = false)
    {
        $this->db->select('*');
        $this->db->from($this->tb_variations);
        $this->db->where('product_id', (int)$product_id);
        if ($active_only) {
            $this->db->where('status', 1);
        }
        $this->db->order_by('sort_order', 'ASC');
        $this->db->order_by('id', 'ASC');
        return $this->db->get()->result();
    }

    public function get_variation($variation_id)
    {
        $this->db->select('*');
        $this->db->from($this->tb_variations);
        $this->db->where('id', (int)$variation_id);
        return $this->db->get()->row();
    }

    /**
     * Salva as variações do produto PRESERVANDO os ids por nome.
     * $rows = array de array('name'=>, 'price'=>, 'stock'=>null|int, 'status'=>0|1).
     * Corta silenciosamente em 4 (o controller já valida e recusa a 5ª).
     *
     * Trava anti-apagão: variação existente com o mesmo nome é ATUALIZADA
     * no lugar (mesmo id), então o estoque dinâmico vinculado a ela nunca
     * fica órfão. Variação que saiu do formulário é DESATIVADA (status 0),
     * nunca apagada — o estoque dela continua no banco, fora de venda,
     * até o admin decidir o que fazer.
     */
    public function save_variations($product_id, $rows)
    {
        $rows = array_slice((array)$rows, 0, 4);
        $existing = $this->get_variations($product_id);
        $by_name = array();
        foreach ($existing as $v) {
            $by_name[mb_strtolower(trim((string)$v->name), 'UTF-8')] = $v;
        }
        $kept_ids = array();
        $order = 0;
        foreach ($rows as $r) {
            $name = trim((string)$r['name']);
            $key = mb_strtolower($name, 'UTF-8');
            $data = array(
                'product_id' => (int)$product_id,
                'name'       => $name,
                'price'      => (float)$r['price'],
                'stock'      => ($r['stock'] === null) ? null : max(0, (int)$r['stock']),
                'status'     => ((int)$r['status'] === 1) ? 1 : 0,
                'sort_order' => $order++,
            );
            if (isset($by_name[$key]) && !isset($kept_ids[(int)$by_name[$key]->id])) {
                $vid = (int)$by_name[$key]->id;
                $this->db->update($this->tb_variations, $data, array('id' => $vid));
                $kept_ids[$vid] = true;
            } else {
                $data['created'] = NOW;
                $this->db->insert($this->tb_variations, $data);
                $kept_ids[(int)$this->db->insert_id()] = true;
            }
        }
        foreach ($existing as $v) {
            if (!isset($kept_ids[(int)$v->id])) {
                $this->db->update($this->tb_variations, array('status' => 0), array('id' => (int)$v->id));
            }
        }
        return true;
    }

    /* ---------------- Estoque dinâmico (um link/código por linha) ---------------- */

    /**
     * Normaliza linhas coladas no admin: uma por linha, sem brancos,
     * sem duplicadas (mantém a ordem). Aceita string ou array.
     */
    public function normalize_stock_lines($lines)
    {
        if (is_string($lines)) {
            $lines = preg_split('/\r\n|\r|\n/', $lines);
        }
        $out = array();
        $seen = array();
        foreach ((array)$lines as $line) {
            $line = trim((string)$line);
            if ($line === '') {
                continue;
            }
            if (isset($seen[$line])) {
                continue;
            }
            $seen[$line] = true;
            $out[] = $line;
        }
        return $out;
    }

    /** Itens de estoque de um escopo (produto, ou produto + variação). */
    public function get_stock_items($product_id, $variation_id = null, $status = null)
    {
        $this->db->select('*');
        $this->db->from($this->tb_stock_items);
        $this->db->where('product_id', (int)$product_id);
        if ($variation_id === null) {
            $this->db->where('variation_id IS NULL', null, false);
        } else {
            $this->db->where('variation_id', (int)$variation_id);
        }
        if ($status !== null) {
            $this->db->where('status', $status);
        }
        $this->db->order_by('id', 'ASC');
        return $this->db->get()->result();
    }

    /** Conteúdos ainda disponíveis de um escopo (para o textarea do admin). */
    public function get_available_stock_lines($product_id, $variation_id = null)
    {
        $rows = $this->get_stock_items($product_id, $variation_id, 'available');
        $lines = array();
        foreach ($rows as $r) {
            $lines[] = $r->content;
        }
        return $lines;
    }

    /** Quantidade disponível de um escopo. */
    public function count_available_stock($product_id, $variation_id = null)
    {
        $this->db->select('COUNT(*) AS total');
        $this->db->from($this->tb_stock_items);
        $this->db->where('product_id', (int)$product_id);
        if ($variation_id === null) {
            $this->db->where('variation_id IS NULL', null, false);
        } else {
            $this->db->where('variation_id', (int)$variation_id);
        }
        $this->db->where('status', 'available');
        $row = $this->db->get()->row();
        return !empty($row) ? (int)$row->total : 0;
    }

    /** Já houve algum item dinâmico cadastrado neste escopo? */
    public function has_dynamic_stock($product_id, $variation_id = null)
    {
        $this->db->select('COUNT(*) AS total');
        $this->db->from($this->tb_stock_items);
        $this->db->where('product_id', (int)$product_id);
        if ($variation_id === null) {
            $this->db->where('variation_id IS NULL', null, false);
        } else {
            $this->db->where('variation_id', (int)$variation_id);
        }
        $row = $this->db->get()->row();
        return !empty($row) && (int)$row->total > 0;
    }

    /**
     * Estoque efetivo de um escopo: dinâmico tem prioridade quando existe;
     * sem ele, vale o numérico (variação, senão produto); sem nenhum, ilimitado.
     * Retorna array('mode' => 'dynamic'|'numeric'|'unlimited', 'available' => int|null).
     */
    public function effective_stock($product_id, $variation_id = null)
    {
        if ($this->has_dynamic_stock($product_id, $variation_id)) {
            return array('mode' => 'dynamic', 'available' => $this->count_available_stock($product_id, $variation_id));
        }
        if ($variation_id !== null) {
            $var = $this->get_variation($variation_id);
            if (!empty($var) && $var->stock !== null) {
                return array('mode' => 'numeric', 'available' => (int)$var->stock);
            }
            // Variação sem controle próprio: cai para o estoque do produto.
        }
        $product = $this->get_product($product_id);
        if (!empty($product) && $product->stock !== null) {
            return array('mode' => 'numeric', 'available' => (int)$product->stock);
        }
        return array('mode' => 'unlimited', 'available' => null);
    }

    /** Há unidade para vender neste escopo? */
    public function is_in_stock($product_id, $variation_id = null)
    {
        $st = $this->effective_stock($product_id, $variation_id);
        return $st['available'] === null || $st['available'] > 0;
    }

    /**
     * Substitui os itens DISPONÍVEIS de um escopo pelas linhas coladas.
     * Os vendidos ficam no banco como histórico. Retorna quantos ficaram.
     */
    public function save_stock_items($product_id, $variation_id, $lines)
    {
        $lines = $this->normalize_stock_lines($lines);
        $this->db->where('product_id', (int)$product_id);
        if ($variation_id === null) {
            $this->db->where('variation_id IS NULL', null, false);
        } else {
            $this->db->where('variation_id', (int)$variation_id);
        }
        $this->db->where('status', 'available');
        $this->db->delete($this->tb_stock_items);
        foreach ($lines as $line) {
            $this->db->insert($this->tb_stock_items, array(
                'product_id'   => (int)$product_id,
                'variation_id' => ($variation_id === null) ? null : (int)$variation_id,
                'content'      => $line,
                'status'       => 'available',
                'created'      => NOW,
            ));
        }
        return count($lines);
    }

    /**
     * ADICIONA linhas ao estoque de um escopo sem apagar as existentes
     * (cadastro em lote). Linhas que já existem no escopo — disponíveis
     * OU já vendidas — são ignoradas, para a mesma conta nunca ser
     * entregue a dois clientes. Retorna quantas entraram.
     */
    public function add_stock_items($product_id, $variation_id, $lines)
    {
        $lines = $this->normalize_stock_lines($lines);
        if (empty($lines)) {
            return 0;
        }
        $seen = array();
        foreach ($this->get_stock_items($product_id, $variation_id) as $r) {
            $seen[trim((string)$r->content)] = true;
        }
        $added = 0;
        foreach ($lines as $line) {
            if (isset($seen[$line])) {
                continue;
            }
            $this->db->insert($this->tb_stock_items, array(
                'product_id'   => (int)$product_id,
                'variation_id' => ($variation_id === null) ? null : (int)$variation_id,
                'content'      => $line,
                'status'       => 'available',
                'created'      => NOW,
            ));
            $seen[$line] = true;
            $added++;
        }
        return $added;
    }

    /** Quantidade já vendida de um escopo (histórico). */
    public function count_sold_stock($product_id, $variation_id = null)
    {
        $this->db->select('COUNT(*) AS total');
        $this->db->from($this->tb_stock_items);
        $this->db->where('product_id', (int)$product_id);
        if ($variation_id === null) {
            $this->db->where('variation_id IS NULL', null, false);
        } else {
            $this->db->where('variation_id', (int)$variation_id);
        }
        $this->db->where('status', 'sold');
        $row = $this->db->get()->row();
        return !empty($row) ? (int)$row->total : 0;
    }

    /**
     * Itens de estoque ÓRFÃOS de um produto: variation_id aponta para
     * uma variação que não existe mais (apagada por salvamentos antigos).
     * Só leitura — quem decide o destino é o admin, no painel.
     */
    public function get_orphan_stock_items($product_id)
    {
        $this->db->select('s.*');
        $this->db->from($this->tb_stock_items . ' s');
        $this->db->join($this->tb_variations . ' v', 'v.id = s.variation_id AND v.product_id = s.product_id', 'left');
        $this->db->where('s.product_id', (int)$product_id);
        $this->db->where('s.variation_id IS NOT NULL', null, false);
        $this->db->where('v.id IS NULL', null, false);
        $this->db->order_by('s.id', 'ASC');
        return $this->db->get()->result();
    }

    /* ---------------- Avisos de estoque ---------------- */

    /** Limiar do aviso de estoque baixo (configurável no admin). */
    public function stock_low_threshold()
    {
        $v = (int)$this->get_setting('stock_low_threshold', '3');
        return ($v >= 0) ? $v : 3;
    }

    /** Aviso ao admin no Telegram (melhor esforço, nunca quebra o fluxo). */
    public function notify_admin_telegram($message)
    {
        $chat_id = trim((string)$this->get_setting('notify_chat_id', ''));
        $token = $this->bot_token();
        if ($chat_id === '' || $token === '') {
            return false;
        }
        $tg = new Gb7store_telegram($token);
        $r = $tg->send_message($chat_id, $message);
        return !empty($r['ok']);
    }

    /**
     * Aviso de estoque baixo/zerado de um escopo dinâmico. Chamado após
     * cada entrega: como o estoque só desce de 1 em 1 por venda, cada
     * nível (3, 2, 1, 0) avisa uma vez; repôs e desceu de novo, avisa de novo.
     */
    public function check_low_stock_alert($product_id, $variation_id, $product_name = '', $variation_name = '')
    {
        if (!$this->has_dynamic_stock($product_id, $variation_id)) {
            return;
        }
        $remaining = $this->count_available_stock($product_id, $variation_id);
        if ($remaining > $this->stock_low_threshold()) {
            return;
        }
        $label = ($product_name !== '') ? $product_name : ('Produto #' . (int)$product_id);
        if ($variation_name !== '') {
            $label .= ' — ' . $variation_name;
        }
        if ($remaining === 0) {
            $msg = '🚨 GB7 STORE — ESTOQUE ZERADO: ' . $label . '. Reponha as contas no painel (GB7 STORE → Produtos → Editar) para voltar a vender essa opção.';
        } else {
            $msg = '⚠️ GB7 STORE — estoque baixo: ' . $label . ' — restam ' . $remaining . ' conta(s). Reponha no painel antes de zerar.';
        }
        $this->log('stock_low', $msg, null);
        $this->notify_admin_telegram($msg);
    }

    /**
     * Reivindica ATOMICAMENTE o item disponível mais antigo de um escopo
     * para um pedido. Retorna a linha reivindicada ou null (esgotado).
     * Só um processo consegue cada item: o UPDATE com LIMIT 1 só afeta
     * uma linha e só vale para itens ainda 'available'.
     */
    public function claim_stock_item($product_id, $variation_id, $order_id)
    {
        $sql = "UPDATE " . $this->tb_stock_items . " SET status = 'sold', order_id = ?, sold_at = NOW() WHERE status = 'available' AND product_id = ? AND ";
        $params = array((int)$order_id, (int)$product_id);
        if ($variation_id === null) {
            $sql .= "variation_id IS NULL ";
        } else {
            $sql .= "variation_id = ? ";
            $params[] = (int)$variation_id;
        }
        $sql .= "ORDER BY id ASC LIMIT 1";
        $this->db->query($sql, $params);
        if ($this->db->affected_rows() === 0) {
            return null;
        }
        $this->db->select('*');
        $this->db->from($this->tb_stock_items);
        $this->db->where('order_id', (int)$order_id);
        $this->db->where('status', 'sold');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        return $this->db->get()->row();
    }

    /** Devolve um item vendido para 'available' (envio falhou). */
    public function release_stock_item($item_id)
    {
        $this->db->set('status', 'available');
        $this->db->set('order_id', null);
        $this->db->set('sold_at', null);
        $this->db->where('id', (int)$item_id);
        $this->db->where('status', 'sold');
        $this->db->update($this->tb_stock_items);
        return $this->db->affected_rows() > 0;
    }

    /* ---------------- Pedidos ---------------- */

    public function create_order($data)
    {
        $data['ids'] = ids();
        $data['status'] = 'pending';
        $data['created'] = NOW;
        $data['changed'] = NOW;
        $this->db->insert($this->tb_orders, $data);
        return $this->db->insert_id();
    }

    public function get_order($order_id)
    {
        $this->db->select('o.*, p.name AS product_name, p.type AS product_type, p.content AS product_content');
        $this->db->from($this->tb_orders . ' o');
        $this->db->join($this->tb_products . ' p', 'p.id = o.product_id', 'left');
        $this->db->where('o.id', (int)$order_id);
        return $this->db->get()->row();
    }

    public function get_order_by_ref($external_reference)
    {
        $this->db->select('o.*, p.name AS product_name, p.type AS product_type, p.content AS product_content');
        $this->db->from($this->tb_orders . ' o');
        $this->db->join($this->tb_products . ' p', 'p.id = o.product_id', 'left');
        $this->db->where('o.mp_external_reference', $external_reference);
        return $this->db->get()->row();
    }

    public function get_order_by_mp_payment($mp_payment_id)
    {
        $this->db->select('o.*, p.name AS product_name, p.type AS product_type, p.content AS product_content');
        $this->db->from($this->tb_orders . ' o');
        $this->db->join($this->tb_products . ' p', 'p.id = o.product_id', 'left');
        $this->db->where('o.mp_payment_id', $mp_payment_id);
        return $this->db->get()->row();
    }

    public function update_order($order_id, $data)
    {
        $data['changed'] = NOW;
        $this->db->update($this->tb_orders, $data, array('id' => (int)$order_id));
        return $this->db->affected_rows();
    }

    /**
     * Reivindica ATOMICAMENTE um pedido pendente para aprovação.
     * Só o primeiro processo que rodar o UPDATE consegue: o WHERE
     * exige status 'pending', então uma segunda notificação do MP
     * (o MP dispara 2x para o mesmo pagamento) não afeta nenhuma
     * linha e retorna false. Sem isso, o handler aprovava de novo
     * um pedido já entregue e a entrega duplicava (pedido #14).
     */
    public function claim_order_for_approval($order_id, $mp_payment_id)
    {
        $this->db->set('status', 'approved');
        $this->db->set('mp_payment_id', (string)$mp_payment_id);
        $this->db->set('changed', NOW);
        $this->db->where('id', (int)$order_id);
        $this->db->where('status', 'pending');
        $this->db->update($this->tb_orders);
        return $this->db->affected_rows() > 0;
    }

    public function get_orders($status = '', $limit = 50)
    {
        $this->db->select('o.*, p.name AS product_name');
        $this->db->from($this->tb_orders . ' o');
        $this->db->join($this->tb_products . ' p', 'p.id = o.product_id', 'left');
        if ($status !== '') {
            $this->db->where('o.status', $status);
        }
        $this->db->order_by('o.id', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    public function get_stats()
    {
        $stats = array(
            'revenue'       => 0,
            'total_orders'  => 0,
            'pending'       => 0,
            'approved'      => 0,
            'delivered'     => 0,
            'products'      => 0,
        );

        $row = $this->db->select("COALESCE(SUM(amount),0) AS total")
            ->from($this->tb_orders)
            ->where_in('status', array('approved', 'delivered'))
            ->get()->row();
        if (!empty($row)) $stats['revenue'] = (float)$row->total;

        $row = $this->db->select('COUNT(*) AS total')->from($this->tb_orders)->get()->row();
        if (!empty($row)) $stats['total_orders'] = (int)$row->total;

        $rows = $this->db->select('status, COUNT(*) AS total')->from($this->tb_orders)->group_by('status')->get()->result();
        foreach ($rows as $r) {
            if (isset($stats[$r->status])) $stats[$r->status] = (int)$r->total;
        }

        $row = $this->db->select('COUNT(*) AS total')->from($this->tb_products)->get()->row();
        if (!empty($row)) $stats['products'] = (int)$row->total;

        return $stats;
    }

    /**
     * Baixa o estoque de forma atômica. Retorna false se não há estoque.
     * Com variação: baixa o estoque da variação quando ela tem controle
     * de estoque; senão, baixa o estoque do produto (como antes).
     * Com estoque dinâmico no escopo, não baixa o numérico: o consumo
     * é a reivindicação do item na entrega (deliver_order).
     * $quantity baixa N unidades de uma vez (compra com quantidade).
     */
    public function decrement_stock($product_id, $variation_id = null, $quantity = 1)
    {
        $quantity = max(1, (int)$quantity);
        if ($this->has_dynamic_stock($product_id, $variation_id)) {
            return true;
        }
        if (!empty($variation_id)) {
            $var = $this->get_variation($variation_id);
            if (!empty($var) && $var->stock !== null) {
                $this->db->set('stock', 'stock - ' . $quantity, false);
                $this->db->where('id', (int)$variation_id);
                $this->db->where('stock >=', $quantity);
                $this->db->update($this->tb_variations);
                return $this->db->affected_rows() > 0;
            }
            // Variação sem controle de estoque: cai para o estoque do produto.
        }
        $product = $this->get_product($product_id);
        if (empty($product) || $product->stock === null) {
            return true; // estoque ilimitado
        }
        $this->db->set('stock', 'stock - ' . $quantity, false);
        $this->db->where('id', (int)$product_id);
        $this->db->where('stock >=', $quantity);
        $this->db->update($this->tb_products);
        return $this->db->affected_rows() > 0;
    }

    /**
     * Resumo de estoque de um produto para a lista do admin: soma a
     * disponibilidade das variações quando o produto tem variações;
     * senão, o estoque efetivo do próprio produto (legado).
     * Retorna array('mode' => 'dynamic'|'numeric'|'unlimited', 'available' => int|null, 'dynamic' => bool).
     */
    public function get_product_stock_summary($product_id)
    {
        $variations = $this->get_variations((int)$product_id, true);
        if (empty($variations)) {
            $variations = $this->get_variations((int)$product_id);
        }
        if (empty($variations)) {
            $st = $this->effective_stock((int)$product_id, null);
            return array('mode' => $st['mode'], 'available' => $st['available'], 'dynamic' => $st['mode'] === 'dynamic');
        }
        $total = 0;
        $dynamic_total = 0;
        $unlimited = false;
        $any_dynamic = false;
        foreach ($variations as $v) {
            $st = $this->effective_stock((int)$product_id, (int)$v->id);
            if ($st['mode'] === 'dynamic') {
                $any_dynamic = true;
                $dynamic_total += (int)$st['available'];
            } elseif ($st['mode'] === 'unlimited') {
                $unlimited = true;
            } else {
                $total += (int)$st['available'];
            }
        }
        if ($any_dynamic) {
            // Com estoque dinâmico em alguma variação, o número que
            // importa é o de contas disponíveis (entrega em segundos).
            return array('mode' => 'dynamic', 'available' => $dynamic_total, 'dynamic' => true);
        }
        return array(
            'mode'      => $unlimited ? 'unlimited' : 'numeric',
            'available' => $unlimited ? null : $total,
            'dynamic'   => false,
        );
    }

    /**
     * Cancela um pedido pendente do próprio usuário, de forma atômica.
     * Só cancela se ainda estiver pendente (pedido pago/aprovado não
     * pode ser cancelado por aqui). Retorna true se cancelou.
     */
    public function cancel_order($order_id, $telegram_user_id)
    {
        $this->db->set('status', 'cancelled');
        $this->db->set('changed', NOW);
        $this->db->where('id', (int)$order_id);
        $this->db->where('telegram_user_id', (int)$telegram_user_id);
        $this->db->where('status', 'pending');
        $this->db->update($this->tb_orders);
        if ($this->db->affected_rows() > 0) {
            $this->log('purchase', 'Pedido #' . (int)$order_id . ' cancelado pelo comprador no bot', null);
            return true;
        }
        return false;
    }

    /* ---------------- Entrega ---------------- */

    /**
     * Entrega o produto de um pedido aprovado ao comprador no Telegram.
     *
     * Idempotência: a entrega é "reivindicada" com um UPDATE atômico
     * (status approved -> delivered). Se outro processo já entregou, o
     * UPDATE não afeta nenhuma linha e nada é reenviado. Se o envio ao
     * Telegram falhar, o pedido volta para "approved" para reenvio manual.
     *
     * Retorna array('ok' => bool, 'message' => string).
     */
    public function deliver_order($order_id)
    {
        $order = $this->get_order($order_id);
        if (empty($order)) {
            return array('ok' => false, 'message' => 'Pedido não encontrado');
        }
        if ($order->status === 'delivered') {
            return array('ok' => true, 'message' => 'Pedido já entregue');
        }
        if ($order->status !== 'approved') {
            return array('ok' => false, 'message' => 'Pedido com status "' . $order->status . '" — só pedidos aprovados podem ser entregues');
        }

        // Reivindicação atômica da entrega.
        $this->db->set('status', 'delivered');
        $this->db->set('delivered_at', NOW);
        $this->db->set('changed', NOW);
        $this->db->where('id', (int)$order_id);
        $this->db->where('status', 'approved');
        $this->db->update($this->tb_orders);
        if ($this->db->affected_rows() === 0) {
            return array('ok' => true, 'message' => 'Pedido já entregue por outro processo');
        }

        $token = $this->bot_token();
        if ($token === '') {
            $this->revert_delivery_claim($order_id);
            return array('ok' => false, 'message' => 'Token do bot não configurado');
        }

        $tg = new Gb7store_telegram($token);
        $chat_id = $order->telegram_user_id;
        $product_name = !empty($order->product_name) ? $order->product_name : ('Produto #' . $order->product_id);
        $qty = isset($order->quantity) ? max(1, (int)$order->quantity) : 1;
        $result = null;
        $claimed_item_ids = array();
        $partial = false;
        $fallback_used = false;
        $remaining_stock = null;

        if ($order->product_type === 'file') {
            $file = $this->get_product_file($order->product_id);
            if (empty($file)) {
                $this->revert_delivery_claim($order_id);
                $this->log('delivery_error', 'Pedido #' . $order_id . ': produto sem arquivo cadastrado', null);
                return array('ok' => false, 'message' => 'Produto sem arquivo cadastrado');
            }
            $tmp = tempnam(sys_get_temp_dir(), 'gb7store_');
            file_put_contents($tmp, $file->data);
            $result = $tg->send_document($chat_id, $tmp, $file->original_name, $file->mime, '✅ Pagamento aprovado! Aqui está o seu produto: ' . $product_name);
            @unlink($tmp);
        } elseif ($order->product_type === 'text' && $this->has_dynamic_stock((int)$order->product_id, $order->variation_id)) {
            // Estoque dinâmico: reivindica UMA linha por unidade comprada
            // (claims atômicos, um por um) e envia TODAS numa só mensagem.
            $contents = array();
            for ($i = 0; $i < $qty; $i++) {
                $item = $this->claim_stock_item((int)$order->product_id, $order->variation_id, (int)$order_id);
                if (empty($item)) {
                    break;
                }
                $claimed_item_ids[] = (int)$item->id;
                $contents[] = $item->content;
            }
            if (empty($contents)) {
                // Estoque dinâmico zerou entre a compra e o pagamento:
                // cai no fluxo manual atual (mensagem do produto, ex.:
                // chamar no WhatsApp) e avisa o admin para repor.
                $fallback = !empty($order->product_content)
                    ? $order->product_content
                    : 'Chama no WhatsApp desse site para receber o seu pedido https://segueinstaa.onrender.com';
                $text = "✅ Pagamento aprovado!\n\n📦 " . $product_name . "\n\n" . $fallback . "\n\nObrigado pela compra! 🙏";
                $result = $tg->send_message($chat_id, $text, Gb7store_telegram::copy_keyboard($fallback));
                $fallback_used = true;
                $remaining_stock = 0;
            } else {
                $text = "✅ Pagamento aprovado!\n\n📦 " . $product_name . "\n\n⚡ Entrega automática — sua conta:\n" . implode("\n", $contents) . "\n\nObrigado pela compra! 🙏";
                $result = $tg->send_message($chat_id, $text, Gb7store_telegram::copy_keyboard($contents));
                $partial = count($contents) < $qty;
                $remaining_stock = $this->count_available_stock((int)$order->product_id, $order->variation_id);
            }
        } else {
            $content = !empty($order->product_content) ? $order->product_content : '';
            $label = ($order->product_type === 'link') ? 'Link de acesso' : 'Seu produto';
            $text = "✅ Pagamento aprovado!\n\n📦 " . $product_name . "\n\n" . $label . ":\n" . $content . "\n\nObrigado pela compra! 🙏";
            $result = $tg->send_message($chat_id, $text, Gb7store_telegram::copy_keyboard($content));
            $partial = false;
        }

        if (empty($result['ok'])) {
            foreach ($claimed_item_ids as $item_id) {
                $this->release_stock_item($item_id);
            }
            $this->revert_delivery_claim($order_id);
            $err = isset($result['description']) ? $result['description'] : (isset($result['error']) ? $result['error'] : 'erro desconhecido');
            $this->log('delivery_error', 'Pedido #' . $order_id . ': falha ao enviar no Telegram — ' . $err, null);
            return array('ok' => false, 'message' => 'Falha ao enviar no Telegram: ' . $err);
        }

        $variation_name = !empty($order->variation_name) ? (string)$order->variation_name : '';
        if ($fallback_used) {
            $this->log('delivery', 'Pedido #' . $order_id . ' entregue pelo fluxo manual (' . $product_name . ($variation_name !== '' ? ' — ' . $variation_name : '') . '): estoque dinâmico zerado na entrega', null);
            $this->notify_admin_telegram('⚠️ GB7 STORE — pedido #' . $order_id . ' (' . $product_name . ($variation_name !== '' ? ' — ' . $variation_name : '') . ') pago sem estoque dinâmico: entreguei a mensagem manual (WhatsApp). Reponha as contas no painel.');
            $this->check_low_stock_alert((int)$order->product_id, $order->variation_id, $product_name, $variation_name);
            return array('ok' => true, 'message' => 'Produto entregue pelo fluxo manual (sem estoque)', 'partial' => false, 'fallback' => true, 'delivered_qty' => 0, 'requested_qty' => $qty, 'remaining_stock' => 0);
        }

        if (!empty($claimed_item_ids)) {
            $this->check_low_stock_alert((int)$order->product_id, $order->variation_id, $product_name, $variation_name);
        }

        if (!empty($partial)) {
            $this->log('delivery', 'Pedido #' . $order_id . ' entregue PARCIAL no Telegram (' . $product_name . '): ' . count($claimed_item_ids) . ' de ' . $qty . ' itens — estoque acabou durante a entrega', null);
            return array('ok' => true, 'message' => 'Produto entregue parcialmente', 'partial' => true, 'fallback' => false, 'delivered_qty' => count($claimed_item_ids), 'requested_qty' => $qty, 'remaining_stock' => $remaining_stock);
        }

        $this->log('delivery', 'Pedido #' . $order_id . ' entregue no Telegram (' . $product_name . ')', null);
        return array('ok' => true, 'message' => 'Produto entregue', 'partial' => false, 'fallback' => false, 'delivered_qty' => $qty, 'requested_qty' => $qty, 'remaining_stock' => $remaining_stock);
    }

    private function revert_delivery_claim($order_id)
    {
        $this->db->set('status', 'approved');
        $this->db->set('delivered_at', null);
        $this->db->set('changed', NOW);
        $this->db->where('id', (int)$order_id);
        $this->db->where('status', 'delivered');
        $this->db->update($this->tb_orders);
    }
}
