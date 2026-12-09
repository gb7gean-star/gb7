<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * TEMPORÁRIO — controlador de teste do sistema de afiliados.
 *
 * REMOVER ANTES DO COMMIT FINAL. Não faz parte do sistema.
 *
 * Uso (GET, com o token abaixo na URL):
 *   ?token=81df1b41a2eda7583b5113311dd20f9b&action=ping
 *   ?token=...&action=approve&tx=<transaction_id>
 *       Simula a aprovação de um pagamento: chama save_order() como o
 *       webhook do Mercado Pago faria. Notificações do Telegram são
 *       suprimidas (constante SUPPRESS_TELEGRAM_NOTIFY).
 *   ?token=...&action=reverse&order=<id do pedido>
 *       Chama affiliate_reverse_for_order() diretamente.
 *   ?token=...&action=dashboard&uid=<id do usuário>
 *       Devolve o painel do afiliado (cliques, indicações, ganhos, extrato).
 *   ?token=...&action=balance&uid=<id do usuário>
 *       Devolve saldo e is_affiliate do usuário.
 */
class affiliate_test extends MX_Controller {
	const TOKEN = '81df1b41a2eda7583b5113311dd20f9b';

	public function __construct(){
		parent::__construct();
		if ($this->input->get('token') !== self::TOKEN) {
			show_404();
		}
	}

	public function index(){
		$action = $this->input->get('action');
		header('Content-Type: application/json; charset=utf-8');

		if ($action === 'ping') {
			echo json_encode(array('ok' => true));
			return;
		}

		if ($action === 'approve') {
			$tx = (string)$this->input->get('tx');
			if ($tx === '') {
				echo json_encode(array('ok' => false, 'error' => 'tx vazio'));
				return;
			}
			if (!defined('SUPPRESS_TELEGRAM_NOTIFY')) {
				define('SUPPRESS_TELEGRAM_NOTIFY', true);
			}
			require_once 'orders.php';
			$order = new orders();
			$result = $order->save_order((object)array('transaction_id' => $tx));
			$txrow = $this->db->select('order_id, status')->from(TRANSACTION_LOGS)->where('transaction_id', $tx)->get()->row();
			echo json_encode(array(
				'ok' => (bool)$result,
				'save_order' => $result,
				'order_id' => !empty($txrow) ? (int)$txrow->order_id : null,
				'transaction_status' => !empty($txrow) ? (int)$txrow->status : null,
			));
			return;
		}

		if ($action === 'balance_sim') {
			// Reproduz o fluxo de pagamento com saldo (transacao externa +
			// save_order aninhado) e devolve o diagnostico: o que falhou.
			$uid = (int)$this->input->get('uid');
			$amount = 0.07;
			$ref = 'BAL-sim-' . time() . '-' . $uid;
			if (!defined('SUPPRESS_TELEGRAM_NOTIFY')) {
				define('SUPPRESS_TELEGRAM_NOTIFY', true);
			}
			$this->db->trans_begin();
			$this->db->query(
				'UPDATE ' . USERS . ' SET balance = balance - ? WHERE id = ? AND balance >= ?',
				array($amount, $uid, $amount)
			);
			$debit = $this->db->affected_rows();
			$this->db->insert(AFFILIATE_LEDGER, array(
				'uid' => $uid, 'type' => 'debit', 'amount' => -$amount,
				'transaction_id' => $ref,
				// Descricao EXATA do fluxo real (nome do servico com emojis).
				'description' => 'Compra com saldo — Visualizações em Reels (Ajuda na recomendação) | ⭐ | 💧 | ⚡️ - 100',
				'created' => NOW,
			));
			$ledger_err = $this->db->error();
			$max_tx = $this->db->select('MAX(id) as max_id')->from(TRANSACTION_LOGS)->get()->row();
			$txid = (!empty($max_tx) && $max_tx->max_id !== null) ? ((int)$max_tx->max_id + 1) : 1;
			$details = json_encode(array(
				'item_ids' => '34c012e47b7c5d9d3264e4493181d5fe',
				'link' => 'https://www.instagram.com/salsichonildo/',
				'coupon_code' => '', 'coupon_discount' => 0,
				'custom_quantity' => null, 'affiliate_id' => 0,
			));
			$this->db->insert(TRANSACTION_LOGS, array(
				'id' => $txid, 'ids' => ids(), 'uid' => $uid, 'order_id' => null,
				'type' => 'balance', 'transaction_id' => $ref, 'transaction_fee' => null,
				'order_details' => $details, 'amount' => $amount, 'status' => 0, 'created' => NOW,
			));
			$tx_err = $this->db->error();
			require_once 'orders.php';
			$order = new orders();
			$ok = $order->save_order((object)array('transaction_id' => $ref));
			$status_after_save = $this->db->trans_status();
			$err_after_save = $this->db->error();
			if (!$ok || $status_after_save === FALSE) {
				$this->db->trans_rollback();
				$committed = false;
			} else {
				$this->db->trans_commit();
				$committed = true;
			}
			echo json_encode(array(
				'ok' => (bool)$ok,
				'trans_status_after_save' => $status_after_save,
				'committed' => $committed,
				'debit_affected' => $debit,
				'ledger_err' => $ledger_err,
				'tx_err' => $tx_err,
				'err_after_save' => $err_after_save,
				'ref' => $ref,
			));
			return;
		}

		if ($action === 'reverse') {
			$order_id = (int)$this->input->get('order');
			$result = affiliate_reverse_for_order($order_id);
			echo json_encode(array('ok' => (bool)$result, 'reversed' => $result));
			return;
		}

		if ($action === 'dashboard') {
			$uid = (int)$this->input->get('uid');
			$this->load->model('client/client_model', 'client_model');
			$dash = $this->client_model->get_affiliate_dashboard($uid);
			if (empty($dash)) {
				echo json_encode(array('ok' => false, 'error' => 'usuario nao encontrado'));
				return;
			}
			echo json_encode(array(
				'ok' => true,
				'clicks' => $dash['clicks'],
				'earned' => $dash['earned'],
				'reversed' => $dash['reversed'],
				'balance' => (float)$dash['user']->balance,
				'is_affiliate' => (int)$dash['user']->is_affiliate,
				'referrals' => array_map(function($r){
					return array(
						'order_id' => (int)$r->order_id,
						'amount' => (float)$r->amount,
						'commission' => (float)$r->commission,
						'status' => $r->status,
						'service' => $r->service_name,
					);
				}, $dash['referrals']),
				'ledger' => array_map(function($e){
					return array('type' => $e->type, 'amount' => (float)$e->amount, 'description' => $e->description);
				}, $dash['ledger']),
			));
			return;
		}

		if ($action === 'balance') {
			$uid = (int)$this->input->get('uid');
			$row = $this->db->select('id, balance, is_affiliate')->from(USERS)->where('id', $uid)->get()->row();
			if (empty($row)) {
				echo json_encode(array('ok' => false, 'error' => 'usuario nao encontrado'));
				return;
			}
			echo json_encode(array('ok' => true, 'balance' => (float)$row->balance, 'is_affiliate' => (int)$row->is_affiliate));
			return;
		}

		echo json_encode(array('ok' => false, 'error' => 'acao desconhecida'));
	}
}
