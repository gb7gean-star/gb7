<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * VIP BOT +18 — Model (tabelas vipbot_*).
 *
 * Funil: bot de divulgação (vídeo + mensagem + botão) -> bot de vendas
 * (maioridade -> plano -> Pix Mercado Pago -> convite único do grupo
 * privado). Logs reutilizam gb7store_logs com tipos prefixados 'vip_'.
 * Tokens dos bots ficam só em vipbot_settings (nunca no git/chat).
 */
class vipbot_model extends MY_Model
{
    public $tb_settings = 'vipbot_settings';
    public $tb_plans    = 'vipbot_plans';
    public $tb_subs     = 'vipbot_subscriptions';
    public $tb_state    = 'vipbot_state';
    public $tb_video    = 'vipbot_video';
    public $tb_broadcasts = 'vipbot_broadcasts';
    public $tb_logs     = 'gb7store_logs';

    /** Cria as tabelas se não existirem (auto-cura; idempotente). */
    public function ensure_tables()
    {
        $sqls = array(
            "CREATE TABLE IF NOT EXISTS vipbot_settings (id INT NOT NULL AUTO_INCREMENT, `key` VARCHAR(100) NOT NULL, value TEXT NULL, changed DATETIME NOT NULL, PRIMARY KEY(id), UNIQUE KEY uk_key(`key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS vipbot_plans (id INT NOT NULL AUTO_INCREMENT, name VARCHAR(100) NOT NULL, days INT NOT NULL DEFAULT 30, price DECIMAL(10,2) NOT NULL DEFAULT 0, full_price DECIMAL(10,2) NOT NULL DEFAULT 0, status TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0, created DATETIME NOT NULL, changed DATETIME NOT NULL, PRIMARY KEY(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS vipbot_subscriptions (id INT NOT NULL AUTO_INCREMENT, telegram_user_id BIGINT NOT NULL, telegram_username VARCHAR(100) NULL, telegram_name VARCHAR(150) NULL, plan_id INT NULL, plan_name VARCHAR(100) NULL, plan_days INT NULL, amount DECIMAL(10,2) NOT NULL DEFAULT 0, status VARCHAR(30) NOT NULL DEFAULT 'awaiting_payment', mp_payment_id VARCHAR(50) NULL, external_reference VARCHAR(100) NULL, payer_email VARCHAR(150) NULL, pix_copia_cola TEXT NULL, invite_link VARCHAR(255) NULL, invite_expires DATETIME NULL, starts_at DATETIME NULL, expires_at DATETIME NULL, note VARCHAR(255) NULL, created DATETIME NOT NULL, changed DATETIME NOT NULL, PRIMARY KEY(id), UNIQUE KEY uk_mp(mp_payment_id), KEY idx_user(telegram_user_id), KEY idx_status(status), KEY idx_expires(expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS vipbot_state (telegram_user_id BIGINT NOT NULL, step VARCHAR(50) NULL, plan_id INT NULL, subscription_id INT NULL, promo_until DATETIME NULL, updated DATETIME NOT NULL, PRIMARY KEY(telegram_user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS vipbot_video (id INT NOT NULL, filename VARCHAR(255) NULL, mime VARCHAR(100) NULL, size INT NOT NULL DEFAULT 0, data LONGBLOB NULL, telegram_file_id VARCHAR(255) NULL, created DATETIME NOT NULL, changed DATETIME NOT NULL, PRIMARY KEY(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS vipbot_broadcasts (id INT NOT NULL AUTO_INCREMENT, chat_id VARCHAR(100) NOT NULL, media_type VARCHAR(10) NOT NULL DEFAULT 'video', video_filename VARCHAR(255) NULL, video_size INT NOT NULL DEFAULT 0, message_id BIGINT NULL, status VARCHAR(20) NOT NULL DEFAULT 'sent', error VARCHAR(500) NULL, created DATETIME NOT NULL, PRIMARY KEY(id), KEY idx_created(created)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        );
        foreach ($sqls as $sql) {
            $this->db->query($sql);
        }
        // Migrações aditivas (bancos criados antes do cupom).
        if (!$this->db->field_exists('full_price', $this->tb_plans)) {
            $this->db->query("ALTER TABLE vipbot_plans ADD COLUMN full_price DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER price");
        }
        if (!$this->db->field_exists('promo_until', $this->tb_state)) {
            $this->db->query("ALTER TABLE vipbot_state ADD COLUMN promo_until DATETIME NULL AFTER subscription_id");
        }
        $this->seed_coupon_plans();
    }

    /** Planos padrão do cupom de 50% (preço com desconto x preço cheio). */
    public function canonical_plans()
    {
        return array(
            array('name' => '3 DIAS 🔞', 'days' => 3, 'price' => '18.00', 'full_price' => '36.00', 'sort' => 1),
            array('name' => '30 DIAS 🔞', 'days' => 30, 'price' => '22.00', 'full_price' => '44.00', 'sort' => 2),
            array('name' => 'VITALÍCIO 🔞', 'days' => 0, 'price' => '25.00', 'full_price' => '50.00', 'sort' => 3),
            array('name' => 'VIP+CASAIS+FAMOSAS 🔞', 'days' => 0, 'price' => '35.00', 'full_price' => '70.00', 'sort' => 4),
        );
    }

    /**
     * Semeia os planos do cupom uma única vez: atualiza os planos
     * existentes (por ordem) e desativa os que não fazem parte da
     * lista. Depois disso, o painel manda — nada é sobrescrito.
     */
    private function seed_coupon_plans()
    {
        if (trim((string)$this->get_setting('plans_coupon_v2', '')) === '1') {
            return;
        }
        $canonical = $this->canonical_plans();
        $existing = $this->fetch('*', $this->tb_plans, '', 'sort', 'ASC');
        $existing = !empty($existing) ? $existing : array();
        $used_ids = array();

        foreach ($canonical as $i => $c) {
            $target = null;
            foreach ($existing as $p) {
                if ((string)$p->name === $c['name']) {
                    $target = $p;
                    break;
                }
            }
            if ($target === null && isset($existing[$i])) {
                $target = $existing[$i];
            }
            $data = array(
                'name' => $c['name'],
                'days' => $c['days'],
                'price' => $c['price'],
                'full_price' => $c['full_price'],
                'status' => 1,
                'sort' => $c['sort'],
                'changed' => NOW,
            );
            if ($target !== null) {
                $this->db->update($this->tb_plans, $data, array('id' => (int)$target->id));
                $used_ids[] = (int)$target->id;
            } else {
                $data['created'] = NOW;
                $this->db->insert($this->tb_plans, $data);
                $used_ids[] = (int)$this->db->insert_id();
            }
        }
        foreach ($existing as $p) {
            if (!in_array((int)$p->id, $used_ids, true)) {
                $this->db->update($this->tb_plans, array('status' => 0, 'changed' => NOW), array('id' => (int)$p->id));
            }
        }
        $this->set_setting('plans_coupon_v2', '1');
        $this->log('plan', 'Planos do cupom de 50% aplicados (3 dias R$ 18, 30 dias R$ 22, vitalício R$ 25, VIP+Casais+Famosas R$ 35)', null);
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

    public function get_settings()
    {
        $rows = $this->fetch('*', $this->tb_settings, '', 'id', 'ASC');
        $out = array();
        if (!empty($rows)) {
            foreach ($rows as $r) {
                $out[$r->key] = $r->value;
            }
        }
        return $out;
    }

    public function mask_secret($value)
    {
        $value = (string)$value;
        if ($value === '') {
            return '—';
        }
        return '••••' . substr($value, -4);
    }

    /** Access Token do MP: o da GB7 STORE tem prioridade; sem ele, o do painel. */
    public function mp_access_token()
    {
        $row = $this->get('value', 'gb7store_settings', array('key' => 'mp_access_token'));
        if (!empty($row) && trim((string)$row->value) !== '') {
            return trim((string)$row->value);
        }
        return trim((string)get_option('mercadopago_access_token', ''));
    }

    /** Webhook secret do MP: o próprio, ou o já configurado na GB7 STORE. */
    public function mp_webhook_secret()
    {
        $own = trim((string)$this->get_setting('mp_webhook_secret', ''));
        if ($own !== '') {
            return $own;
        }
        $row = $this->get('value', 'gb7store_settings', array('key' => 'mp_webhook_secret'));
        return !empty($row) ? trim((string)$row->value) : '';
    }

    /* ---------------- Textos padrão ---------------- */

    public function sales_message()
    {
        $msg = trim((string)$this->get_setting('sales_message', ''));
        if ($msg !== '') {
            return $msg;
        }
        return "🔥 VIP +18 — conteúdo adulto exclusivo, lives, amadoras e muito mais. Acesso imediato após o pagamento, sigilo total. Escolha seu plano e libere o acesso agora:";
    }

    /** Mensagem do bot de vendas exibida junto aos planos (cupom). */
    public function plans_message()
    {
        $msg = trim((string)$this->get_setting('plans_message', ''));
        if ($msg !== '') {
            return $msg;
        }
        return "Oi, tudo bem? 😊\n\nULTIMA oportunidade de voce participar do GRUPO VIP 🎁\n\nPra ficar melhor, vou te dar um CUPOM com 50% de DESCONTO 🤩\n\nEai ? Vai perder essa oportunidade ? 🔥\n\nEsse cupom expira em 5 minutos, CORREEEE ⏳\n\n50% de desconto nos planos abaixo:";
    }

    public function button_text()
    {
        $t = trim((string)$this->get_setting('button_text', ''));
        return $t !== '' ? $t : '🔞 Acessar grupo VIP';
    }

    public function post_payment_message()
    {
        $msg = trim((string)$this->get_setting('post_payment_message', ''));
        if ($msg !== '') {
            return $msg;
        }
        if ($this->delivery_mode() === 'manual') {
            return "✅ Pagamento aprovado! Obrigado pela compra 🎉\n\nSeu acesso VIP será entregue {prazo}. Nosso horário de atendimento é {horarios} — geralmente respondo na hora! Assim que eu entregar, você recebe o link de entrada aqui mesmo. 🔞";
        }
        return "✅ Pagamento aprovado! Seu acesso VIP está liberado. Toque no botão abaixo para entrar no grupo — o link é único, só seu, e vale por 24 horas.";
    }

    /* ---------------- Entrega (manual com prazo / automática) ---------------- */

    /** 'manual' (padrão: Gean entrega pelo painel) ou 'auto' (imediata). */
    public function delivery_mode()
    {
        return trim((string)$this->get_setting('delivery_mode', 'manual')) === 'auto' ? 'auto' : 'manual';
    }

    public function support_hours()
    {
        $v = trim((string)$this->get_setting('support_hours', ''));
        return $v !== '' ? $v : 'Seg a Sáb, 08h às 23h';
    }

    public function delivery_deadline()
    {
        $v = trim((string)$this->get_setting('delivery_deadline', ''));
        return $v !== '' ? $v : 'em até 1 hora dentro do horário de atendimento';
    }

    /** Troca {prazo}, {horarios}, {plano} e {validade} na mensagem. */
    public function render_message($text, $sub = null)
    {
        $validade = 'vitalício';
        if (!empty($sub) && !empty($sub->expires_at)) {
            $validade = date('d/m/Y', strtotime($sub->expires_at));
        }
        return strtr((string)$text, array(
            '{prazo}' => $this->delivery_deadline(),
            '{horarios}' => $this->support_hours(),
            '{plano}' => !empty($sub) ? (string)$sub->plan_name : '',
            '{validade}' => $validade,
        ));
    }

    /** Assinatura paga aguardando entrega manual do usuário, se houver. */
    public function get_pending_delivery($telegram_user_id)
    {
        $this->db->select('*');
        $this->db->from($this->tb_subs);
        $this->db->where('telegram_user_id', (int)$telegram_user_id);
        $this->db->where('status', 'awaiting_delivery');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        $row = $this->db->get()->row();
        return !empty($row) ? $row : null;
    }

    /** Fila de entregas pendentes (mais antigas primeiro). */
    public function get_awaiting_deliveries($limit = 100)
    {
        $this->db->select('*');
        $this->db->from($this->tb_subs);
        $this->db->where('status', 'awaiting_delivery');
        $this->db->order_by('id', 'ASC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    /* ---------------- Planos ---------------- */

    public function get_plans($active_only = false)
    {
        $where = $active_only ? array('status' => 1) : '';
        return $this->fetch('*', $this->tb_plans, $where, 'sort', 'ASC');
    }

    public function get_plan($plan_id)
    {
        return $this->get('*', $this->tb_plans, array('id' => (int)$plan_id));
    }

    public function save_plan($data, $plan_id = null)
    {
        $data['changed'] = NOW;
        if ($plan_id !== null && (int)$plan_id > 0) {
            $this->db->update($this->tb_plans, $data, array('id' => (int)$plan_id));
            return (int)$plan_id;
        }
        $data['created'] = NOW;
        $this->db->insert($this->tb_plans, $data);
        return (int)$this->db->insert_id();
    }

    public function delete_plan($plan_id)
    {
        $this->db->delete($this->tb_plans, array('id' => (int)$plan_id));
    }

    /* ---------------- Vídeo de divulgação ---------------- */

    public function get_video_meta()
    {
        return $this->get('id, filename, mime, size, telegram_file_id, created, changed', $this->tb_video, array('id' => 1));
    }

    public function get_video_data()
    {
        return $this->get('*', $this->tb_video, array('id' => 1));
    }

    /** Tipo da mídia atual: 'image' ou 'video' (pelo mime salvo). */
    public function media_type($video = null)
    {
        if ($video === null) {
            $video = $this->get_video_meta();
        }
        if (empty($video) || empty($video->mime)) {
            return 'video';
        }
        return strpos((string)$video->mime, 'image/') === 0 ? 'image' : 'video';
    }

    public function save_video($filename, $mime, $size, $data)
    {
        $existing = $this->get_video_meta();
        $row = array(
            'id' => 1,
            'filename' => $filename,
            'mime' => $mime,
            'size' => (int)$size,
            'data' => $data,
            'telegram_file_id' => null,
            'changed' => NOW,
        );
        if (empty($existing)) {
            $row['created'] = NOW;
            $this->db->insert($this->tb_video, $row);
        } else {
            $this->db->update($this->tb_video, $row, array('id' => 1));
        }
    }

    public function delete_video()
    {
        $this->db->delete($this->tb_video, array('id' => 1));
    }

    public function set_video_file_id($file_id)
    {
        $this->db->update($this->tb_video, array('telegram_file_id' => $file_id, 'changed' => NOW), array('id' => 1));
    }

    /* ---------------- Grupos de divulgação / envios ---------------- */

    /** Grupos de divulgação: um chat_id ou @ por linha (ou separados por vírgula). */
    public function promo_groups()
    {
        $raw = (string)$this->get_setting('promo_group_ids', '');
        $parts = preg_split('/[\s,;]+/', $raw);
        $out = array();
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p !== '') {
                $out[] = $p;
            }
        }
        return $out;
    }

    public function add_broadcast($chat_id, $media_type, $video_filename, $video_size, $message_id, $status, $error = null)
    {
        $this->db->insert($this->tb_broadcasts, array(
            'chat_id' => (string)$chat_id,
            'media_type' => $media_type === 'image' ? 'image' : 'video',
            'video_filename' => $video_filename,
            'video_size' => (int)$video_size,
            'message_id' => $message_id === null ? null : (int)$message_id,
            'status' => $status,
            'error' => $error === null ? null : substr((string)$error, 0, 500),
            'created' => NOW,
        ));
        return (int)$this->db->insert_id();
    }

    public function get_broadcasts($limit = 50)
    {
        return $this->fetch('*', $this->tb_broadcasts, '', 'id', 'DESC', 0, (int)$limit);
    }

    /* ---------------- Estado da conversa ---------------- */

    public function get_state($telegram_user_id)
    {
        return $this->get('*', $this->tb_state, array('telegram_user_id' => (int)$telegram_user_id));
    }

    public function set_state($telegram_user_id, $step, $plan_id = null, $subscription_id = null)
    {
        $data = array(
            'telegram_user_id' => (int)$telegram_user_id,
            'step' => $step,
            'plan_id' => $plan_id === null ? null : (int)$plan_id,
            'subscription_id' => $subscription_id === null ? null : (int)$subscription_id,
            'updated' => NOW,
        );
        if (empty($this->get_state($telegram_user_id))) {
            $this->db->insert($this->tb_state, $data);
        } else {
            $this->db->update($this->tb_state, $data, array('telegram_user_id' => (int)$telegram_user_id));
        }
    }

    public function clear_state($telegram_user_id)
    {
        $this->db->delete($this->tb_state, array('telegram_user_id' => (int)$telegram_user_id));
    }

    /* ---------------- Cupom de 5 minutos ---------------- */

    /** Timestamp até quando o cupom do usuário vale (0 = sem cupom). */
    public function get_promo_until($telegram_user_id)
    {
        $state = $this->get_state($telegram_user_id);
        if (empty($state) || empty($state->promo_until)) {
            return 0;
        }
        $ts = strtotime($state->promo_until);
        return $ts === false ? 0 : $ts;
    }

    /** Grava o vencimento do cupom sem mexer no passo da conversa. */
    public function set_promo_until($telegram_user_id, $timestamp)
    {
        $value = $timestamp > 0 ? date('Y-m-d H:i:s', (int)$timestamp) : null;
        if (empty($this->get_state($telegram_user_id))) {
            $this->db->insert($this->tb_state, array(
                'telegram_user_id' => (int)$telegram_user_id,
                'step' => null,
                'plan_id' => null,
                'subscription_id' => null,
                'promo_until' => $value,
                'updated' => NOW,
            ));
        } else {
            $this->db->update($this->tb_state, array('promo_until' => $value, 'updated' => NOW), array('telegram_user_id' => (int)$telegram_user_id));
        }
    }

    /* ---------------- Assinaturas ---------------- */

    public function create_subscription($data)
    {
        $data['created'] = NOW;
        $data['changed'] = NOW;
        $this->db->insert($this->tb_subs, $data);
        return (int)$this->db->insert_id();
    }

    public function get_subscription($sub_id)
    {
        return $this->get('*', $this->tb_subs, array('id' => (int)$sub_id));
    }

    public function get_subscription_by_mp($mp_payment_id)
    {
        return $this->get('*', $this->tb_subs, array('mp_payment_id' => (string)$mp_payment_id));
    }

    public function get_subscription_by_reference($reference)
    {
        return $this->get('*', $this->tb_subs, array('external_reference' => (string)$reference));
    }

    public function update_subscription($sub_id, $data)
    {
        $data['changed'] = NOW;
        $this->db->update($this->tb_subs, $data, array('id' => (int)$sub_id));
    }

    /** Assinatura ativa (não vencida) do usuário, se houver. */
    public function get_active_subscription($telegram_user_id)
    {
        $this->db->select('*');
        $this->db->from($this->tb_subs);
        $this->db->where('telegram_user_id', (int)$telegram_user_id);
        $this->db->where('status', 'active');
        $this->db->group_start();
        $this->db->where('expires_at IS NULL', null, false);
        $this->db->or_where('expires_at >', NOW);
        $this->db->group_end();
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        $row = $this->db->get()->row();
        return !empty($row) ? $row : null;
    }

    /** Cancela assinaturas aguardando pagamento sem Pix (compra abandonada). */
    public function cancel_unpaid_pending($telegram_user_id)
    {
        $this->db->set('status', 'cancelled');
        $this->db->set('changed', NOW);
        $this->db->where('telegram_user_id', (int)$telegram_user_id);
        $this->db->where('status', 'awaiting_payment');
        $this->db->where('mp_payment_id IS NULL', null, false);
        $this->db->update($this->tb_subs);
    }

    public function get_subscriptions($status = '', $limit = 200)
    {
        $this->db->select('*');
        $this->db->from($this->tb_subs);
        if ($status !== '') {
            $this->db->where('status', $status);
        }
        $this->db->order_by('id', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    /** Ativas vencidas (para a rotina de remoção). */
    public function get_expired_active($limit = 50)
    {
        $this->db->select('*');
        $this->db->from($this->tb_subs);
        $this->db->where('status', 'active');
        $this->db->where('expires_at IS NOT NULL', null, false);
        $this->db->where('expires_at <=', NOW);
        $this->db->order_by('expires_at', 'ASC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    public function stats()
    {
        $active = $this->db->where('status', 'active')->from($this->tb_subs)->count_all_results();
        $awaiting = $this->db->where('status', 'awaiting_payment')->from($this->tb_subs)->count_all_results();
        $awaiting_delivery = $this->db->where('status', 'awaiting_delivery')->from($this->tb_subs)->count_all_results();
        $expired = $this->db->where('status', 'expired')->from($this->tb_subs)->count_all_results();

        $this->db->select('plan_name, COUNT(*) AS total, SUM(amount) AS revenue');
        $this->db->from($this->tb_subs);
        $this->db->where_in('status', array('active', 'expired', 'renewed'));
        $this->db->group_by('plan_name');
        $by_plan = $this->db->get()->result();

        return array(
            'active' => (int)$active,
            'awaiting' => (int)$awaiting,
            'awaiting_delivery' => (int)$awaiting_delivery,
            'expired' => (int)$expired,
            'by_plan' => $by_plan,
        );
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
            'type'    => substr('vip_' . (string)$type, 0, 50),
            'message' => (string)$message,
            'data'    => $data_str,
            'created' => NOW,
        ));
    }
}
