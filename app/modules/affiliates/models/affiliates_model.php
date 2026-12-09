<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class affiliates_model extends MY_Model {

	public function __construct(){
		parent::__construct();
	}

	function get_stats(){
		$row = $this->db->query("
			SELECT
				(SELECT COUNT(*) FROM " . USERS . " WHERE is_affiliate = 1) AS affiliates,
				(SELECT COUNT(*) FROM " . AFFILIATE_CLICKS . ") AS clicks,
				(SELECT COUNT(*) FROM " . AFFILIATE_REFERRALS . " WHERE status = 'approved') AS orders_count,
				(SELECT COALESCE(SUM(commission), 0) FROM " . AFFILIATE_REFERRALS . " WHERE status = 'approved') AS earned
		")->row();
		return $row;
	}

	function get_affiliates(){
		$this->db->select('u.id, u.email, u.first_name, u.last_name, u.balance, u.is_affiliate, u.created,
			(SELECT COUNT(*) FROM ' . AFFILIATE_CLICKS . ' c WHERE c.affiliate_id = u.id) AS clicks,
			(SELECT COUNT(*) FROM ' . AFFILIATE_REFERRALS . ' r WHERE r.affiliate_id = u.id AND r.status = \'approved\') AS orders_count,
			(SELECT COALESCE(SUM(r2.commission), 0) FROM ' . AFFILIATE_REFERRALS . ' r2 WHERE r2.affiliate_id = u.id AND r2.status = \'approved\') AS earned');
		$this->db->from(USERS . ' u');
		$this->db->where('u.is_affiliate', 1);
		$this->db->order_by('earned', 'DESC');
		return $this->db->get()->result();
	}

	function get_affiliate($id){
		$id = (int)$id;
		$user = $this->db->select('u.*,
			(SELECT COUNT(*) FROM ' . AFFILIATE_REFERRALS . ' r WHERE r.affiliate_id = u.id AND r.status = \'approved\') AS orders_count,
			(SELECT COALESCE(SUM(r2.commission), 0) FROM ' . AFFILIATE_REFERRALS . ' r2 WHERE r2.affiliate_id = u.id AND r2.status = \'approved\') AS earned')
			->from(USERS . ' u')->where('u.id', $id)->get()->row();
		if (!empty($user)) {
			// Mesma fonte do painel do cliente (affiliate_click_count).
			$user->clicks = affiliate_click_count($id);
		}
		return $user;
	}

	function get_referrals($uid){
		$this->db->select('r.*, o.status as order_status, o.quantity, o.charge, o.created as order_created, s.name as service_name, u.email as buyer_email');
		$this->db->from(AFFILIATE_REFERRALS . ' r');
		$this->db->join(ORDER . ' o', 'o.id = r.order_id', 'left');
		$this->db->join(SERVICES . ' s', 's.id = o.service_id', 'left');
		$this->db->join(USERS . ' u', 'u.id = r.buyer_uid', 'left');
		$this->db->where('r.affiliate_id', (int)$uid);
		$this->db->order_by('r.id', 'DESC');
		return $this->db->get()->result();
	}

	function get_ledger($uid){
		$this->db->select('*')->from(AFFILIATE_LEDGER)->where('uid', (int)$uid)->order_by('id', 'DESC')->limit(100);
		return $this->db->get()->result();
	}

	/**
	 * Ajuste manual de saldo feito pelo admin no detalhe do afiliado.
	 * - $action: 'add' (adicionar) ou 'remove' (remover).
	 * - $amount: valor em R$ (aceita "10,50" ou "10.50").
	 * - $reason: motivo/observação opcional, vai para o extrato.
	 * Remover nunca deixa o saldo negativo: se o valor for maior que o
	 * saldo, nada é alterado. O ajuste é atômico (trava FOR UPDATE na
	 * linha do usuário + inserção no extrato na mesma transação) e fica
	 * registrado no affiliate_ledger como "Ajuste manual do admin",
	 * para o afiliado ver de onde veio o valor no painel dele.
	 * Retorna array('status' => 'success'|'error', 'message' => ..., 'balance' => novo saldo).
	 */
	function adjust_balance($uid, $action, $amount, $reason = ''){
		$uid    = (int)$uid;
		$action = ($action === 'remove') ? 'remove' : 'add';
		// Aceita "10,50" (BR) e "10.50": com vírgula, o ponto é milhar.
		$raw = trim((string)$amount);
		if (strpos($raw, ',') !== false) {
			$raw = str_replace('.', '', $raw);
			$raw = str_replace(',', '.', $raw);
		}
		$amount = round((float)$raw, 2);
		$reason = trim((string)$reason);

		if ($uid <= 0) {
			return array('status' => 'error', 'message' => 'Usuário não encontrado.');
		}
		if ($amount <= 0) {
			return array('status' => 'error', 'message' => 'Informe um valor maior que zero.');
		}

		$this->db->trans_begin();
		$user = $this->db->query('SELECT id, balance FROM ' . USERS . ' WHERE id = ? FOR UPDATE', array($uid))->row();
		if (empty($user)) {
			$this->db->trans_rollback();
			return array('status' => 'error', 'message' => 'Usuário não encontrado.');
		}
		$balance = (float)$user->balance;
		if ($action === 'remove' && $amount > $balance) {
			$this->db->trans_rollback();
			return array('status' => 'error', 'message' => 'Saldo insuficiente: o saldo atual é ' . affiliate_brl($balance) . '. Nada foi alterado.');
		}

		$delta = ($action === 'remove') ? -$amount : $amount;
		$this->db->query('UPDATE ' . USERS . ' SET balance = balance + ? WHERE id = ?', array($delta, $uid));
		if ($this->db->affected_rows() !== 1) {
			$this->db->trans_rollback();
			return array('status' => 'error', 'message' => 'Não foi possível ajustar o saldo. Tente de novo.');
		}
		$tx   = 'ADJ-' . $uid . '-' . date('YmdHis') . '-' . substr(md5(uniqid((string)mt_rand(), true)), 0, 6);
		$desc = 'Ajuste manual do admin: ' . ($action === 'remove' ? '-' : '+') . affiliate_brl($amount);
		if ($reason !== '') {
			$desc .= ' — ' . mb_substr($reason, 0, 120);
		}
		$this->db->insert(AFFILIATE_LEDGER, array(
			'uid'            => $uid,
			'type'           => ($action === 'remove') ? 'debit' : 'credit',
			'amount'         => $delta,
			'transaction_id' => $tx,
			'description'    => $desc,
			'created'        => NOW,
		));
		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return array('status' => 'error', 'message' => 'Não foi possível ajustar o saldo. Tente de novo.');
		}
		$this->db->trans_commit();
		$new_balance = round($balance + $delta, 2);
		return array(
			'status'  => 'success',
			'message' => ($action === 'remove' ? 'Saldo removido: ' : 'Saldo adicionado: ') . affiliate_brl($amount) . '. Novo saldo: ' . affiliate_brl($new_balance) . '.',
			'balance' => $new_balance,
		);
	}
}
