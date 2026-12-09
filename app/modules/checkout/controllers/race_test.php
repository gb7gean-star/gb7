<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Controlador TEMPORÁRIO — teste de corrida em save_order().
// NÃO é parte do produto: será removido logo após o teste.
// Só responde com ?token= correto; sem ele, 404.
class race_test extends MX_Controller {

	private $token = '9f3a7c21e5b84d6a8c1f0e3b7a5d9c42';

	public function __construct(){
		parent::__construct();
		$this->load->model('checkout_model', 'model');
		$this->tb_transaction_logs = TRANSACTION_LOGS;
		$this->tb_order            = ORDER;
		$this->tb_users            = USERS;
		$this->tb_services         = SERVICES;
		if (empty($_GET['token']) || $_GET['token'] !== $this->token) {
			show_404();
		}
	}

	// Cria usuário + transação de teste (status=0). GET ?token=...
	public function setup(){
		$email = 'race-test-' . substr(md5(uniqid('', true)), 0, 8) . '@exemplo.invalid';
		$max_user_row = $this->db->select("MAX(id) as max_id")->from($this->tb_users)->get()->row();
		$next_user_id = (!empty($max_user_row) && $max_user_row->max_id !== null) ? ((int)$max_user_row->max_id + 1) : 1;
		$this->db->insert($this->tb_users, array(
			"id"           => $next_user_id,
			"ids"          => ids(),
			'email'        => $email,
			'total_orders' => 0,
			'total_spent'  => 0,
			'history_ip'   => get_client_ip(),
			'changed'      => NOW,
			'created'      => NOW,
		));
		$tx = sha1(uniqid('race', true) . microtime(true));
		$max_tx_row = $this->db->select("MAX(id) as max_id")->from($this->tb_transaction_logs)->get()->row();
		$next_tx_id = (!empty($max_tx_row) && $max_tx_row->max_id !== null) ? ((int)$max_tx_row->max_id + 1) : 1;
		$order_details = json_encode(array(
			'item_ids'        => '271accc803653596a33075b476ee8ad1',
			'link'            => 'https://www.instagram.com/race-test/',
			'coupon_code'     => '',
			'coupon_discount' => 0,
		));
		$this->db->insert($this->tb_transaction_logs, array(
			"id"             => $next_tx_id,
			"ids"            => ids(),
			"uid"            => $next_user_id,
			"order_id"       => null,
			"type"           => "mercadopagopix",
			"transaction_id" => $tx,
			"transaction_fee" => null,
			"order_details"  => $order_details,
			"amount"         => 2.94,
			"status"         => 0,
			"created"        => NOW,
		));
		header('Content-Type: application/json');
		echo json_encode(array('transaction_id' => $tx, 'tx_row_id' => $next_tx_id, 'user_id' => $next_user_id, 'email' => $email));
	}

	// Executa save_order(tx) e cancela o pedido criado na mesma hora
	// (pedidos=1 + status cancelado) para o cron.php nunca enviá-lo
	// ao fornecedor. GET ?token=...&tx=...
	public function run(){
		$tx = isset($_GET['tx']) ? trim($_GET['tx']) : '';
		if ($tx === '') {
			header('Content-Type: application/json');
			echo json_encode(array('saved' => false, 'error' => 'tx vazio'));
			return;
		}
		require_once "orders.php";
		$order = new orders();
		$saved = false;
		try {
			$saved = $order->save_order((object)array('transaction_id' => $tx));
		} catch (Throwable $e) {
			$saved = false;
		}
		$tx_row = $this->model->get('*', $this->tb_transaction_logs, ['transaction_id' => $tx]);
		$order_id = !empty($tx_row->order_id) ? (int)$tx_row->order_id : null;
		if ($order_id) {
			// Blindar contra o cron.php (ele envia pedidos com
			// pedidos=0 e transação status=1, sem filtrar status).
			$this->db->update($this->tb_order, array('pedidos' => 1, 'status' => 'cancelled'), array('id' => $order_id));
		}
		header('Content-Type: application/json');
		echo json_encode(array('saved' => (bool)$saved, 'order_id' => $order_id, 'tx_status' => !empty($tx_row->status) ? (int)$tx_row->status : null));
	}

	// Conta pedidos criados para o link de teste e limpa tudo.
	// GET ?token=...&tx=...
	public function verify(){
		$tx = isset($_GET['tx']) ? trim($_GET['tx']) : '';
		$link = 'https://www.instagram.com/race-test/';
		$count = 0;
		$order_ids = array();
		if ($tx !== '') {
			$rows = $this->db->select('id, pedidos, status')->from($this->tb_order)->where('link', $link)->get()->result();
			foreach ($rows as $r) { $count++; $order_ids[] = (int)$r->id; }
		}
		$tx_row = ($tx !== '') ? $this->model->get('*', $this->tb_transaction_logs, ['transaction_id' => $tx]) : null;
		$tx_status = !empty($tx_row->status) ? (int)$tx_row->status : null;
		$tx_order_id = !empty($tx_row->order_id) ? (int)$tx_row->order_id : null;
		$tx_row_id = !empty($tx_row->id) ? (int)$tx_row->id : null;
		$uid = !empty($tx_row->uid) ? (int)$tx_row->uid : null;
		// Limpeza
		if (!empty($order_ids)) {
			$this->db->where_in('id', $order_ids)->delete($this->tb_order);
		}
		if ($tx_row_id) {
			$this->db->delete($this->tb_transaction_logs, array('id' => $tx_row_id));
		}
		if ($uid) {
			$this->db->delete($this->tb_users, array('id' => $uid));
		}
		header('Content-Type: application/json');
		echo json_encode(array(
			'orders_created' => $count,
			'order_ids'      => $order_ids,
			'tx_status'      => $tx_status,
			'tx_order_id'    => $tx_order_id,
			'cleaned'        => true,
		));
	}
}
