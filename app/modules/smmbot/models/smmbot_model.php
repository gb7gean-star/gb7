<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SMM BOT — Model (tabelas smm_bots, smm_bot_state, smm_bot_orders).
 *
 * O bot Guest tem uma linha em smm_bots (slug 'guest'); o token/secret
 * dele continuam tendo como fonte da verdade o gb7store_settings — ao
 * salvar o bot 'guest' aqui, os dois lados são sincronizados.
 * Logs reutilizam gb7store_logs, com tipos prefixados 'smm_'.
 */
class smmbot_model extends MY_Model
{
    public $tb_bots   = 'smm_bots';
    public $tb_state  = 'smm_bot_state';
    public $tb_orders = 'smm_bot_orders';
    public $tb_logs   = 'gb7store_logs';

    /* ---------------- Bots ---------------- */

    public function get_bot($slug)
    {
        return $this->get('*', $this->tb_bots, array('slug' => (string)$slug));
    }

    public function get_bot_by_id($bot_id)
    {
        return $this->get('*', $this->tb_bots, array('id' => (int)$bot_id));
    }

    public function get_bots()
    {
        return $this->fetch('*', $this->tb_bots, '', 'id', 'ASC');
    }

    public function get_active_smm_bots()
    {
        return $this->fetch('*', $this->tb_bots, array('status' => 1, 'module_smm' => 1), 'id', 'ASC');
    }

    /**
     * Cria ou atualiza um bot. Campos de senha (bot_token,
     * bot_secret_token): se vierem vazios na edição, mantêm o salvo.
     * Salvar o bot 'guest' sincroniza token/secret/username/suporte/
     * notify também em gb7store_settings (fonte da verdade do Guest).
     * Retorna o id do bot ou false.
     */
    public function save_bot($data, $bot_id = null)
    {
        $row = null;
        if ($bot_id !== null) {
            $row = $this->get_bot_by_id($bot_id);
        } elseif (!empty($data['slug'])) {
            $row = $this->get_bot($data['slug']);
        }

        // Só os campos informados em $data são atualizados — uma chamada
        // parcial (ex.: só gerar o secret) não apaga o resto.
        $save = array('changed' => NOW);
        if (isset($data['slug'])) {
            $save['slug'] = trim((string)$data['slug']);
        }
        if (isset($data['name'])) {
            $save['name'] = trim((string)$data['name']);
        }
        if (isset($data['bot_username'])) {
            $save['bot_username'] = trim(ltrim((string)$data['bot_username'], '@'));
        }
        if (isset($data['module_guest'])) {
            $save['module_guest'] = !empty($data['module_guest']) ? 1 : 0;
        }
        if (isset($data['module_smm'])) {
            $save['module_smm'] = !empty($data['module_smm']) ? 1 : 0;
        }
        if (isset($data['support_username'])) {
            $save['support_username'] = trim(ltrim((string)$data['support_username'], '@'));
        }
        if (isset($data['notify_chat_id'])) {
            $save['notify_chat_id'] = trim((string)$data['notify_chat_id']);
        }
        if (isset($data['status'])) {
            $save['status'] = (int)$data['status'];
        }
        // Senhas: vazio mantém o salvo.
        if (!empty($data['bot_token'])) {
            $save['bot_token'] = trim((string)$data['bot_token']);
        } elseif (empty($row)) {
            return false;
        }
        if (!empty($data['bot_secret_token'])) {
            $save['bot_secret_token'] = trim((string)$data['bot_secret_token']);
        }

        if (!empty($row)) {
            $this->db->update($this->tb_bots, $save, array('id' => (int)$row->id));
            $bot_id = (int)$row->id;
        } else {
            $save['slug'] = isset($save['slug']) ? $save['slug'] : '';
            $save['name'] = isset($save['name']) ? $save['name'] : $save['slug'];
            if (!isset($save['module_guest'])) {
                $save['module_guest'] = 0;
            }
            if (!isset($save['module_smm'])) {
                $save['module_smm'] = 1;
            }
            if (!isset($save['status'])) {
                $save['status'] = 1;
            }
            $save['created'] = NOW;
            $this->db->insert($this->tb_bots, $save);
            $bot_id = (int)$this->db->insert_id();
        }

        $bot = $this->get_bot_by_id($bot_id);
        if (!empty($bot) && $bot->slug === 'guest') {
            $this->sync_guest_settings($bot_id);
        }
        return $bot_id;
    }

    /** Espelha o bot 'guest' em gb7store_settings (fonte da verdade do Guest). */
    public function sync_guest_settings($bot_id)
    {
        $bot = $this->get_bot_by_id($bot_id);
        if (empty($bot) || $bot->slug !== 'guest') {
            return;
        }
        $map = array(
            'bot_token'        => $bot->bot_token,
            'bot_username'     => $bot->bot_username,
            'bot_secret_token' => $bot->bot_secret_token,
            'support_username' => $bot->support_username,
            'notify_chat_id'   => $bot->notify_chat_id,
        );
        foreach ($map as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $existing = $this->get('id', 'gb7store_settings', array('key' => $key));
            if (empty($existing)) {
                $this->db->insert('gb7store_settings', array('key' => $key, 'value' => $value, 'changed' => NOW));
            } else {
                $this->db->update('gb7store_settings', array('value' => $value, 'changed' => NOW), array('id' => $existing->id));
            }
        }
    }

    /** Lê gb7store_settings para o bot Guest (usado na migração/sincronização). */
    public function get_guest_settings()
    {
        $rows = $this->fetch('*', 'gb7store_settings', '', 'id', 'ASC');
        $out = array();
        if (!empty($rows)) {
            foreach ($rows as $r) {
                $out[$r->key] = $r->value;
            }
        }
        return $out;
    }

    public function toggle_bot($bot_id)
    {
        $bot = $this->get_bot_by_id($bot_id);
        if (empty($bot)) {
            return false;
        }
        $new = ((int)$bot->status === 1) ? 0 : 1;
        $this->db->update($this->tb_bots, array('status' => $new, 'changed' => NOW), array('id' => (int)$bot_id));
        return $new;
    }

    /**
     * Excluir: com ledger, só desativa (preserva o histórico);
     * sem ledger, apaga a linha. Retorna 'deleted', 'deactivated' ou false.
     */
    public function delete_bot($bot_id)
    {
        $bot = $this->get_bot_by_id($bot_id);
        if (empty($bot)) {
            return false;
        }
        $count = $this->db->where('bot_id', (int)$bot_id)->from($this->tb_orders)->count_all_results();
        if ($count > 0) {
            $this->db->update($this->tb_bots, array('status' => 0, 'changed' => NOW), array('id' => (int)$bot_id));
            return 'deactivated';
        }
        $this->db->delete($this->tb_bots, array('id' => (int)$bot_id));
        return 'deleted';
    }

    /** Últimos 4 caracteres (o admin nunca exibe token/secret inteiros). */
    public function mask_secret($value)
    {
        $value = (string)$value;
        if ($value === '') {
            return '—';
        }
        return '••••' . substr($value, -4);
    }

    /* ---------------- Estado da conversa ---------------- */

    public function get_state($bot_id, $telegram_user_id)
    {
        return $this->get('*', $this->tb_state, array(
            'bot_id' => (int)$bot_id,
            'telegram_user_id' => (int)$telegram_user_id,
        ));
    }

    public function set_state($bot_id, $telegram_user_id, $data)
    {
        $data['bot_id'] = (int)$bot_id;
        $data['telegram_user_id'] = (int)$telegram_user_id;
        $data['updated'] = NOW;
        $existing = $this->get_state($bot_id, $telegram_user_id);
        if (empty($existing)) {
            $this->db->insert($this->tb_state, $data);
        } else {
            $this->db->update($this->tb_state, $data, array(
                'bot_id' => (int)$bot_id,
                'telegram_user_id' => (int)$telegram_user_id,
            ));
        }
    }

    public function clear_state($bot_id, $telegram_user_id)
    {
        $this->db->delete($this->tb_state, array(
            'bot_id' => (int)$bot_id,
            'telegram_user_id' => (int)$telegram_user_id,
        ));
    }

    /** Limpa o state SMM do usuário em TODOS os bots (troca de produto). */
    public function clear_user_state($telegram_user_id)
    {
        $this->db->delete($this->tb_state, array('telegram_user_id' => (int)$telegram_user_id));
    }

    /* ---------------- Ledger (smm_bot_orders) ---------------- */

    public function create_ledger($data)
    {
        $data['created'] = NOW;
        $data['changed'] = NOW;
        $this->db->insert($this->tb_orders, $data);
        return (int)$this->db->insert_id();
    }

    public function get_ledger($ledger_id)
    {
        return $this->get('*', $this->tb_orders, array('id' => (int)$ledger_id));
    }

    public function get_ledger_by_tx($transaction_id)
    {
        return $this->get('*', $this->tb_orders, array('transaction_id' => (string)$transaction_id));
    }

    public function get_ledger_by_mp_payment($mp_payment_id)
    {
        return $this->get('*', $this->tb_orders, array('mp_payment_id' => (string)$mp_payment_id));
    }

    /** Ledger aguardando pagamento já criado para este state (anti-duplo-toque). */
    public function get_pending_ledger_for_state($bot_id, $telegram_user_id)
    {
        $state = $this->get_state($bot_id, $telegram_user_id);
        if (empty($state) || empty($state->smm_order_id)) {
            return null;
        }
        $ledger = $this->get_ledger((int)$state->smm_order_id);
        if (!empty($ledger) && $ledger->status === 'awaiting_payment' && !empty($ledger->mp_payment_id)) {
            return $ledger;
        }
        return null;
    }

    /**
     * Ledger aguardando pagamento SEM Pix ainda (geração em andamento —
     * outra mensagem igual chegou enquanto a 1ª chamava o MP).
     * Sem Pix há mais de 60s = geração travada: cancela e libera nova
     * tentativa, para o usuário não ficar preso no "aguarde".
     */
    public function get_inflight_ledger_for_state($bot_id, $telegram_user_id)
    {
        $state = $this->get_state($bot_id, $telegram_user_id);
        if (empty($state) || empty($state->smm_order_id)) {
            return null;
        }
        $ledger = $this->get_ledger((int)$state->smm_order_id);
        if (empty($ledger) || $ledger->status !== 'awaiting_payment' || !empty($ledger->mp_payment_id)) {
            return null;
        }
        $created = !empty($ledger->created) ? strtotime($ledger->created) : 0;
        if ($created > 0 && (time() - $created) > 60) {
            $this->update_ledger((int)$ledger->id, array('status' => 'cancelled'));
            $this->log('purchase_error', 'Ledger #' . (int)$ledger->id . ' travado sem Pix há mais de 60s — cancelado para nova tentativa', null);
            return null;
        }
        return $ledger;
    }

    public function update_ledger($ledger_id, $data)
    {
        $data['changed'] = NOW;
        $this->db->update($this->tb_orders, $data, array('id' => (int)$ledger_id));
    }

    /** Cancela ledgers pendentes SEM Pix gerado (compra abandonada). */
    public function cancel_unpaid_pending($bot_id, $telegram_user_id)
    {
        $this->db->set('status', 'cancelled');
        $this->db->set('changed', NOW);
        $this->db->where('bot_id', (int)$bot_id);
        $this->db->where('telegram_user_id', (int)$telegram_user_id);
        $this->db->where('status', 'awaiting_payment');
        $this->db->where('mp_payment_id IS NULL', null, false);
        $this->db->update($this->tb_orders);
    }

    /** Últimos ledgers do usuário neste bot, com o status do pedido do painel. */
    public function get_user_ledgers($bot_id, $telegram_user_id, $limit = 5)
    {
        $this->db->select('l.*, s.name AS service_name, o.status AS panel_status, o.id AS panel_order_id');
        $this->db->from($this->tb_orders . ' l');
        $this->db->join('services s', 's.id = l.service_id', 'left');
        $this->db->join('orders o', 'o.id = l.smm_order_id', 'left');
        $this->db->where('l.bot_id', (int)$bot_id);
        $this->db->where('l.telegram_user_id', (int)$telegram_user_id);
        $this->db->order_by('l.id', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    /** Ledger para o admin (filtro opcional por bot/status). */
    public function get_ledgers($bot_id = null, $status = '', $limit = 100)
    {
        $this->db->select('l.*, b.slug AS bot_slug, b.bot_username, s.name AS service_name');
        $this->db->from($this->tb_orders . ' l');
        $this->db->join($this->tb_bots . ' b', 'b.id = l.bot_id', 'left');
        $this->db->join('services s', 's.id = l.service_id', 'left');
        if ($bot_id !== null) {
            $this->db->where('l.bot_id', (int)$bot_id);
        }
        if ($status !== '') {
            $this->db->where('l.status', $status);
        }
        $this->db->order_by('l.id', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    /* ---------------- Catálogo SMM (leitura) ---------------- */

    public function get_networks()
    {
        return $this->fetch('*', 'social_network_categories', array('status' => 1), 'sort', 'ASC');
    }

    public function get_network($network_id)
    {
        return $this->get('*', 'social_network_categories', array('id' => (int)$network_id, 'status' => 1));
    }

    public function get_categories($network_id)
    {
        return $this->fetch('*', 'categories', array('sncate_id' => (int)$network_id, 'status' => 1), 'id', 'ASC');
    }

    public function get_category($category_id)
    {
        return $this->get('*', 'categories', array('id' => (int)$category_id, 'status' => 1));
    }

    public function get_services_by_category($category_id)
    {
        // Ordena por id: os pacotes foram criados em ordem crescente de
        // quantidade (100–1900) e `quantity` é VARCHAR — ordenar por ela
        // embaralharia os botões (100, 1100, 1300, ..., 300, 500...).
        return $this->fetch('*', 'services', array('cate_id' => (int)$category_id, 'status' => 1), 'id', 'ASC');
    }

    public function get_service_by_ids($ids)
    {
        return $this->get('*', 'services', array('ids' => (string)$ids, 'status' => 1));
    }

    public function get_service($service_id)
    {
        return $this->get('*', 'services', array('id' => (int)$service_id, 'status' => 1));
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
            'type'    => substr('smm_' . (string)$type, 0, 50),
            'message' => (string)$message,
            'data'    => $data_str,
            'created' => NOW,
        ));
    }
}
