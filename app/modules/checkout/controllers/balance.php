<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pagamento com saldo (ganhos de afiliado).
 *
 * O método aparece no checkout porque este arquivo existe em
 * app/modules/checkout/controllers/ (get_payments_method() varre a
 * pasta) e a opção is_active_balance está ligada. A opção só é
 * exibida para o usuário logado com saldo > 0 (view do checkout).
 *
 * Fluxo: valida login + e-mail + saldo, debita o saldo, grava a
 * transação (type 'balance') e cria o pedido via save_order() — tudo
 * dentro de UMA transação de banco (o CI3 aninha transações por
 * contador de profundidade: só o commit/rollback mais externo é
 * real). Se o save_order falhar, o débito é desfeito junto.
 * A comissão de afiliado (se a compra veio de um link ?ref=) é
 * creditada dentro do save_order, como no Pix.
 */
class balance extends MX_Controller {
	public $tb_users;
	public $tb_transaction_logs;
	public $tb_services;
	public $tb_order;

	public function __construct(){
		parent::__construct();
		$this->tb_users            = USERS;
		$this->tb_transaction_logs = TRANSACTION_LOGS;
		$this->tb_services         = SERVICES;
		$this->tb_order            = ORDER;

		$CI = &get_instance();
		if (empty($CI->model)) {
			$CI->load->model('model', 'model');
		}
	}

	public function create_payment($order_details = ""){
		// Só o usuário logado paga com saldo, e o e-mail do pedido tem
		// que ser o da conta logada (senão qualquer um gastaria o saldo
		// de outro digitando o e-mail dele).
		$uid = (int)session('uid');
		if ($uid <= 0) {
			ms(array(
				'status'  => 'error',
				'message' => 'Faça login na sua conta para pagar com saldo.',
			));
		}
		$user = $this->model->get('id, email, balance', $this->tb_users, ['id' => $uid]);
		if (empty($user) || strtolower(trim((string)$user->email)) !== strtolower(trim((string)$order_details['email']))) {
			ms(array(
				'status'  => 'error',
				'message' => 'O e-mail do pedido precisa ser o da conta logada para pagar com saldo.',
			));
		}

		$item_ids = $order_details['item_ids'];
		$link     = isset($order_details['link']) ? $order_details['link'] : '';
		$item = $this->model->get(
			'id, price, discount, name, quantity, cate_id, min, max',
			$this->tb_services,
			['ids' => $item_ids, 'status' => 1]
		);
		if (empty($item)) {
			ms(array(
				'status'  => 'error',
				'message' => lang('services_does_not_exists'),
			));
		}

		// Recalcular o total no servidor (mesma regra do Mercado Pago):
		// pacote fixo ou quantidade personalizada, depois o cupom.
		$amount = service_final_price($item->price, $item->discount);
		$custom_quantity = isset($order_details['custom_quantity']) ? $order_details['custom_quantity'] : null;
		if ($custom_quantity !== null && trim((string)$custom_quantity) !== '') {
			$group_services = $this->model->fetch('id, price, discount, quantity, min, max', $this->tb_services, ['cate_id' => $item->cate_id, 'status' => 1]);
			$base_service = $item;
			if (!empty($group_services)) {
				foreach ($group_services as $svc) {
					if ((int)$svc->quantity > 0 && (int)$svc->quantity < (int)$base_service->quantity) {
						$base_service = $svc;
					}
				}
			}
			$custom_check = validate_custom_quantity($base_service, $group_services, $custom_quantity);
			if (!$custom_check['valid']) {
				ms(array(
					'status'  => 'error',
					'message' => $custom_check['message'],
				));
			}
			$custom_quantity = $custom_check['quantity'];
			$amount = $custom_check['total'];
		}
		$coupon_code     = isset($order_details['coupon_code']) ? strtoupper(trim((string)$order_details['coupon_code'])) : '';
		$coupon_discount = 0;
		if ($coupon_code !== '') {
			$coupon_check = validate_coupon($coupon_code, $amount);
			if (!$coupon_check['valid']) {
				ms(array(
					'status'  => 'error',
					'message' => $coupon_check['message'] . ' Remova o cupom e tente novamente.',
				));
			}
			$coupon_discount = $coupon_check['discount'];
			$amount = $coupon_check['final'];
		}
		$amount = (float)$amount;
		if ($amount <= 0) {
			ms(array(
				'status'  => 'error',
				'message' => 'Valor do pedido inválido.',
			));
		}
		if ((float)$user->balance < $amount) {
			ms(array(
				'status'  => 'error',
				'message' => 'Saldo insuficiente. Seu saldo é ' . affiliate_brl($user->balance) . ' e o pedido custa ' . affiliate_brl($amount) . '.',
			));
		}

		$external_reference = 'BAL-' . sha1(time() . '|' . $user->email . '|' . $amount . '|' . uniqid());
		$affiliate_id = affiliate_resolve_for_buyer($order_details['email'], $uid);
		$product_details = array(
			'item_ids'        => $item_ids,
			'link'            => $link,
			'coupon_code'     => $coupon_code,
			'coupon_discount' => $coupon_discount,
			'custom_quantity' => $custom_quantity,
			'affiliate_id'    => $affiliate_id,
		);
		$json_order_details = json_encode($product_details);
		$idsgenerated = ids();

		$this->db->trans_begin();

		// Debitar o saldo com guarda (só debita se o saldo cobrir).
		$this->db->query(
			'UPDATE ' . $this->tb_users . ' SET balance = balance - ? WHERE id = ? AND balance >= ?',
			array($amount, $uid, $amount)
		);
		// TEMPORARIO (diagnostico): registrar cada passo.
		$diag_debit = 'affected=' . $this->db->affected_rows() . ' err=' . json_encode($this->db->error());
		if ($this->db->affected_rows() !== 1) {
			$this->db->trans_rollback();
			ms(array(
				'status'  => 'error',
				'message' => 'Saldo insuficiente.',
			));
		}
		$this->db->insert(AFFILIATE_LEDGER, array(
			'uid'            => $uid,
			'type'           => 'debit',
			'amount'         => -$amount,
			'transaction_id' => $external_reference,
			'description'    => 'Compra com saldo — ' . $item->name,
			'created'        => NOW,
		));
		$diag_ledger = 'err=' . json_encode($this->db->error());

		// Transação (status 0) para o save_order() processar.
		$max_tx_row = $this->db->select('MAX(id) as max_id')->from($this->tb_transaction_logs)->get()->row();
		$next_tx_id = (!empty($max_tx_row) && $max_tx_row->max_id !== null) ? ((int)$max_tx_row->max_id + 1) : 1;
		$this->db->insert($this->tb_transaction_logs, array(
			'id'             => $next_tx_id,
			'ids'            => $idsgenerated,
			'uid'            => $uid,
			'order_id'       => null,
			'type'           => 'balance',
			'transaction_id' => $external_reference,
			'transaction_fee' => null,
			'order_details'  => $json_order_details,
			'amount'         => $amount,
			'status'         => 0,
			'created'        => NOW,
		));
		// TEMPORARIO (diagnostico).
		$diag_tx = 'next_id=' . $next_tx_id . ' err=' . json_encode($this->db->error());
		$tx_check = $this->db->select('id, status')->from($this->tb_transaction_logs)->where('transaction_id', $external_reference)->get()->row();
		$diag_tx .= ' found=' . (!empty($tx_check) ? ('id=' . $tx_check->id . ' status=' . $tx_check->status) : 'NADA');

		// Criar o pedido (marca a transação como status=1 e, se houver
		// afiliado, credita a comissão — tudo na mesma transação).
		require_once 'orders.php';
		$order = new orders();
		$ok = $order->save_order((object)array('transaction_id' => $external_reference));
		if (!$ok || $this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			// TEMPORARIO (diagnostico): expor o motivo real da falha.
			$db_err = $this->db->error();
			ms(array(
				'status'  => 'error',
				'message' => 'Não foi possível criar o pedido com saldo. Tente de novo. [debug ok=' . var_export($ok, true) . ' trans_status=' . var_export($this->db->trans_status(), true) . ' db_errno=' . (isset($db_err['code']) ? $db_err['code'] : '?') . ' db_error=' . (isset($db_err['message']) ? $db_err['message'] : '?') . ' | debit: ' . $diag_debit . ' | ledger: ' . $diag_ledger . ' | tx: ' . $diag_tx . ' | bail=' . (isset($GLOBALS['aff_bail']) ? $GLOBALS['aff_bail'] : '?') . ' | ' . (isset($GLOBALS['aff_dbg']) ? $GLOBALS['aff_dbg'] : '?') . ']',
			));
		}
		$this->db->trans_commit();

		// Sucesso: o checkout injeta este HTML no lugar do formulário
		// (o submit é via AJAX) e redireciona para a página de sucesso.
		echo '<div class="checkout-left-content form-content">';
		echo '<fieldset class="form-fieldset"><div id="alert-message"></div>';
		echo '<div style="text-align:center; padding: 30px 15px;">';
		echo '<div style="font-size:48px; color:#16a34a;">✅</div>';
		echo '<h1 style="font-size:24px; margin: 10px 0;">Pedido criado com saldo!</h1>';
		echo '<p style="font-size:16px;">Você pagou <strong>' . affiliate_brl($amount) . '</strong> com o saldo da sua conta.</p>';
		echo '<p style="font-size:14px; color:#64748b;">Redirecionando para os detalhes do pedido...</p>';
		echo '<p><a href="' . cn('checkout/success/' . $idsgenerated) . '" class="btn btn-primary">Ver meu pedido</a></p>';
		echo '</div></fieldset></div>';
		echo '<script>setTimeout(function(){ window.location.href = ' . json_encode(cn('checkout/success/' . $idsgenerated)) . '; }, 2000);</script>';
	}
}
