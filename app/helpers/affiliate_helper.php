<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sistema de afiliados — SEGUE INSTAA.
 *
 * Fluxo:
 *  - O afiliado divulga https://segueinstaa.onrender.com/?ref=<id-do-usuario>.
 *  - affiliate_capture_ref() (chamado na home, nas páginas sociais e no
 *    checkout) valida o id, grava o cookie de atribuição e registra o clique.
 *  - No checkout, affiliate_resolve_for_buyer() devolve o afiliado do
 *    cookie (nunca o próprio comprador) e o id vai para o order_details
 *    da transação.
 *  - No pagamento aprovado (save_order, dentro da mesma transação de
 *    banco e sob a trava FOR UPDATE), affiliate_credit_for_order()
 *    cria a indicação (UNIQUE por transaction_id = 2ª trava contra
 *    webhook duplicado) e credita a comissão no saldo do afiliado.
 *  - O afiliado gasta o saldo comprando serviços (pagamento "balance").
 *  - Se o pedido for cancelado/estornado no admin,
 *    affiliate_reverse_for_order() estorna a comissão.
 */

if (!function_exists('affiliate_enabled')) {
	function affiliate_enabled(){
		return (int)get_option('affiliate_enabled', 1) === 1;
	}
}

if (!function_exists('affiliate_commission_percent')) {
	function affiliate_commission_percent(){
		$p = (float)get_option('affiliate_commission_percent', 10);
		if ($p < 0) $p = 0;
		if ($p > 100) $p = 100;
		return $p;
	}
}

if (!function_exists('affiliate_cookie_days')) {
	function affiliate_cookie_days(){
		$d = (int)get_option('affiliate_cookie_days', 30);
		if ($d < 1) $d = 1;
		if ($d > 365) $d = 365;
		return $d;
	}
}

if (!function_exists('affiliate_cookie_name')) {
	function affiliate_cookie_name(){
		return 'aff_ref';
	}
}

if (!function_exists('affiliate_link')) {
	function affiliate_link($affiliate_id){
		return cn('?ref=' . (int)$affiliate_id);
	}
}

if (!function_exists('affiliate_brl')) {
	function affiliate_brl($value){
		return 'R$ ' . number_format((float)$value, 2, ',', '.');
	}
}

if (!function_exists('affiliate_click_count')) {
	/**
	 * Contagem de cliques de UM afiliado — fonte única usada pelo painel
	 * do cliente e pelo admin (lista e detalhe). Conta linhas de
	 * affiliate_clicks do afiliado; os dois lados sempre mostram o mesmo
	 * número para o mesmo afiliado.
	 */
	function affiliate_click_count($affiliate_id){
		$CI = &get_instance();
		return (int)$CI->db->where('affiliate_id', (int)$affiliate_id)
			->count_all_results(AFFILIATE_CLICKS);
	}
}

if (!function_exists('affiliate_is_valid')) {
	/**
	 * O id é de um usuário afiliado ativo? (0 = não)
	 */
	function affiliate_is_valid($affiliate_id){
		$affiliate_id = (int)$affiliate_id;
		if ($affiliate_id <= 0 || !affiliate_enabled()) return 0;
		$CI = &get_instance();
		$row = $CI->db->select('id')->from(USERS)
			->where('id', $affiliate_id)->where('is_affiliate', 1)->where('status', 1)
			->get()->row();
		return !empty($row) ? $affiliate_id : 0;
	}
}

if (!function_exists('affiliate_capture_ref')) {
	/**
	 * Captura ?ref=<id> na chegada: valida, grava o cookie de atribuição
	 * (30 dias, configurável) e registra 1 clique (no máximo 1 por IP
	 * por hora, para o contador não inflar com refresh/bot).
	 * Nunca quebra a página: qualquer erro é silencioso.
	 */
	function affiliate_capture_ref(){
		try {
			if (!affiliate_enabled()) return;
			if (empty($_GET['ref'])) return;
			$affiliate_id = affiliate_is_valid($_GET['ref']);
			if ($affiliate_id <= 0) return;

			$days = affiliate_cookie_days();
			// Cookie de atribuição (helper 'cookie' está no autoload).
			set_cookie(affiliate_cookie_name(), (string)$affiliate_id, $days * 86400);

			$CI = &get_instance();
			$ip = get_client_ip();
			$one_hour_ago = date('Y-m-d H:i:s', time() - 3600);
			$recent = $CI->db->select('id')->from(AFFILIATE_CLICKS)
				->where('affiliate_id', $affiliate_id)
				->where('ip', $ip)
				->where('created >=', $one_hour_ago)
				->get()->row();
			if (!empty($recent)) return;

			$ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string)$_SERVER['HTTP_USER_AGENT'], 0, 255) : '';
			$CI->db->insert(AFFILIATE_CLICKS, array(
				'affiliate_id' => $affiliate_id,
				'ip'           => substr((string)$ip, 0, 45),
				'user_agent'   => $ua,
				'created'      => NOW,
			));
		} catch (Throwable $e) {
			log_message('error', 'affiliate_capture_ref: ' . $e->getMessage());
		}
	}
}

if (!function_exists('affiliate_get_ref_id')) {
	/**
	 * Afiliado do cookie de atribuição (validado agora). 0 = nenhum.
	 */
	function affiliate_get_ref_id(){
		$raw = get_cookie(affiliate_cookie_name());
		if ($raw === null || trim((string)$raw) === '') return 0;
		return affiliate_is_valid($raw);
	}
}

if (!function_exists('affiliate_resolve_for_buyer')) {
	/**
	 * Afiliado a atribuir a esta compra (0 = nenhum).
	 * Bloqueia self-referral: o afiliado nunca ganha comprando pelo
	 * próprio link (compara o id do comprador por e-mail e por sessão).
	 */
	function affiliate_resolve_for_buyer($buyer_email, $buyer_uid = 0){
		$affiliate_id = affiliate_get_ref_id();
		if ($affiliate_id <= 0) return 0;

		$buyer_uid = (int)$buyer_uid;
		if ($buyer_uid <= 0 && !empty($buyer_email)) {
			$CI = &get_instance();
			$buyer = $CI->db->select('id')->from(USERS)->where('email', trim((string)$buyer_email))->get()->row();
			if (!empty($buyer)) $buyer_uid = (int)$buyer->id;
		}
		$session_uid = (int)session('uid');
		if ($session_uid > 0) $buyer_uid = $session_uid;

		if ($buyer_uid > 0 && $buyer_uid === $affiliate_id) return 0;
		return $affiliate_id;
	}
}

if (!function_exists('affiliate_credit_for_order')) {
	/**
	 * Credita a comissão de um pedido pago (chamado dentro de save_order,
	 * na mesma transação de banco e sob a trava FOR UPDATE da transação).
	 * Idempotente: a indicação tem UNIQUE(transaction_id); se já existir,
	 * nada é creditado de novo (webhook duplicado vira no-op).
	 * Retorna a comissão creditada (0 quando não há afiliado/comissão).
	 */
	function affiliate_credit_for_order($affiliate_id, $transaction_id, $order_id, $buyer_uid, $amount){
		$affiliate_id = (int)$affiliate_id;
		if ($affiliate_id <= 0 || !affiliate_enabled()) return 0;
		if ((int)$buyer_uid > 0 && (int)$buyer_uid === $affiliate_id) return 0;

		$CI = &get_instance();
		$aff = $CI->db->select('id, is_affiliate')->from(USERS)->where('id', $affiliate_id)->get()->row();
		if (empty($aff) || (int)$aff->is_affiliate !== 1) return 0;

		// Já creditado para esta transação? (2ª trava, além da FOR UPDATE)
		$existing = $CI->db->select('id')->from(AFFILIATE_REFERRALS)
			->where('transaction_id', $transaction_id)->get()->row();
		if (!empty($existing)) return 0;

		$percent    = affiliate_commission_percent();
		$commission = round((float)$amount * $percent / 100, 2);

		$CI->db->insert(AFFILIATE_REFERRALS, array(
			'affiliate_id'   => $affiliate_id,
			'buyer_uid'      => (int)$buyer_uid,
			'order_id'       => (int)$order_id,
			'transaction_id' => $transaction_id,
			'amount'         => round((float)$amount, 2),
			'commission'     => $commission,
			'status'         => 'approved',
			'created'        => NOW,
			'changed'        => NOW,
		));

		if ($commission > 0) {
			$CI->db->query(
				'UPDATE ' . USERS . ' SET balance = balance + ? WHERE id = ?',
				array($commission, $affiliate_id)
			);
			if ($CI->db->affected_rows() === 1) {
				$CI->db->insert(AFFILIATE_LEDGER, array(
					'uid'            => $affiliate_id,
					'type'           => 'credit',
					'amount'         => $commission,
					'transaction_id' => $transaction_id,
					'description'    => 'Comissão do pedido #' . (int)$order_id . ' (' . $percent . '% de ' . affiliate_brl($amount) . ')',
					'created'        => NOW,
				));
			}
		}
		return $commission;
	}
}

if (!function_exists('affiliate_reverse_for_order')) {
	/**
	 * Estorna a comissão de um pedido cancelado/estornado no admin.
	 * Debita do saldo o que houver (no máximo a comissão) e marca a
	 * indicação como 'reversed'. Retorna true quando havia indicação.
	 */
	function affiliate_reverse_for_order($order_id){
		$CI = &get_instance();
		$ref = $CI->db->select('*')->from(AFFILIATE_REFERRALS)
			->where('order_id', (int)$order_id)->where('status', 'approved')->get()->row();
		if (empty($ref)) return false;

		$commission = (float)$ref->commission;
		if ($commission > 0) {
			$aff = $CI->db->select('id, balance')->from(USERS)->where('id', (int)$ref->affiliate_id)->get()->row();
			if (!empty($aff)) {
				$debit = min((float)$aff->balance, $commission);
				if ($debit > 0) {
					$CI->db->query(
						'UPDATE ' . USERS . ' SET balance = balance - ? WHERE id = ? AND balance >= ?',
						array($debit, (int)$ref->affiliate_id, $debit)
					);
					if ($CI->db->affected_rows() === 1) {
						$CI->db->insert(AFFILIATE_LEDGER, array(
							'uid'            => (int)$ref->affiliate_id,
							'type'           => 'debit',
							'amount'         => -$debit,
							'transaction_id' => $ref->transaction_id,
							'description'    => 'Estorno da comissão do pedido #' . (int)$order_id . ' (cancelado/estornado)',
							'created'        => NOW,
						));
					}
				}
			}
		}
		$CI->db->update(AFFILIATE_REFERRALS,
			array('status' => 'reversed', 'changed' => NOW),
			array('id' => (int)$ref->id));
		return true;
	}
}

if (!function_exists('affiliate_user_balance')) {
	function affiliate_user_balance($uid){
		$CI = &get_instance();
		$row = $CI->db->select('balance')->from(USERS)->where('id', (int)$uid)->get()->row();
		return !empty($row) ? (float)$row->balance : 0.0;
	}
}
