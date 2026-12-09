<?php
defined('BASEPATH') OR exit('No direct script access allowed');
 
class orders extends MX_Controller {
	public $tb_users;
	public $tb_order;
	public $tb_categories;
	public $tb_services;
	public $tb_api_providers;
	public $tb_social_network;

	public function __construct(){
		parent::__construct();
		// O model "orders_model" não existe no projeto; carregar o model do
		// módulo checkout (MY_Model), que tem get() e send_mail_template().
		// Sem isso, "new orders()" morria e o webhook nunca criava o pedido.
		$this->load->model('checkout_model', 'model');
		//Config Module
		$this->tb_categories       = CATEGORIES;
		$this->tb_users            = USERS;
		$this->tb_order            = ORDER;
		$this->tb_services         = SERVICES;
		$this->tb_api_providers    = API_PROVIDERS;
		$this->tb_social_network   = SOCIAL_NETWORK_CATEGORIES;
		$this->tb_transaction_logs = TRANSACTION_LOGS;
				
	}

	public function save_order($data_order = ""){
		if (!is_object($data_order) && $data_order->amount < 0) {
			return false;
		}
	   //	$order_detail       = $data_order->order_details;
	   	$transaction_id     = $data_order->transaction_id;

		// Proteção contra webhooks duplicados (corrida): a linha da
		// transação é travada (FOR UPDATE) dentro de uma transação de
		// banco. Duas notificações do mesmo pagamento chegando juntas:
		// a primeira trava a linha, cria o pedido e marca status=1; a
		// segunda espera a trava, vê status=1 e retorna false sem criar
		// pedido. Sem a trava, as duas liam status=0 antes de qualquer
		// escrita e criavam 2 pedidos (bug do pedido #3/#4).
		$this->db->trans_begin();
		$transaction        = $this->db->query(
			"SELECT * FROM " . $this->tb_transaction_logs . " WHERE transaction_id = ? FOR UPDATE",
			array($transaction_id)
		)->row();
		if (empty($transaction) || (int)$transaction->status !== 0) {
			$this->db->trans_rollback();
			$GLOBALS['aff_bail'] = 'tx_not_found';
			log_message('error', 'save_order: transação não encontrada ou já processada: ' . $transaction_id);
			return false;
		}
        $user10               = $this->model->get('email', $this->tb_users, ['id' => $transaction->uid]);
		if (empty($user10)) {
			$this->db->trans_rollback();
			$GLOBALS['aff_bail'] = 'user_not_found';
			log_message('error', 'save_order: usuário não encontrado (uid ' . $transaction->uid . ')');
			return false;
		}
        $order_details = json_decode($transaction->order_details);
        
        $item_ids           = $order_details->item_ids;
	    $amount             = $transaction->amount;
	    $email              = $user10->email;
		$link               = $order_details->link;
		// Cupom usado no checkout (já validado no process() e no create_payment).
		$coupon_code        = isset($order_details->coupon_code) ? strtoupper(trim((string)$order_details->coupon_code)) : '';
		$coupon_discount    = isset($order_details->coupon_discount) ? (float)$order_details->coupon_discount : 0;
	   
	   // $item_ids           = $data_order->item_ids;
	  //  $amount             = $data_order->amount;
	  //  $email              = $data_order->email;
	//	$link               = $data_order->link;
	//	$transaction_fee    = $data_order->transaction_fee;
	//	$payment_type       = $data_order->payment_type;
		
		$order_status       = (isset($data_order->order_status) && $data_order->order_status == 0) ? 'awaiting' : 'pending';
		$order_note         = (isset($data_order->order_note)) ? $data_order->order_note : '';
		$transaction_status = (isset($data_order->transaction_status) && $data_order->transaction_status == 0) ? 0 : 1;

		//update customer informations
		$user = $this->model->get('id, total_orders, total_spent', $this->tb_users, ['email' => $email]);
		if (empty($user)) {
			// general_users.id não tem auto_increment: usar MAX(id)+1
			$max_user_row = $this->db->select("MAX(id) as max_id")->from($this->tb_users)->get()->row();
			$next_user_id = (!empty($max_user_row) && $max_user_row->max_id !== null) ? ((int)$max_user_row->max_id + 1) : 1;
			$data_user = array(
				"id"                  => $next_user_id,
				"ids" 	        	  => ids(),
				'email'               => $email,
				'total_orders'        => 1,
				'total_spent'         => $amount,
				'history_ip'          => get_client_ip(),
				'changed'             => NOW,
				'created'             => NOW,
			);
			$this->db->insert($this->tb_users, $data_user);
			$user_id = $next_user_id;
		}else{
			$data_user = array(
				'total_orders'   => $user->total_orders + 1,
				'total_spent'    => $user->total_spent + $amount,
				'history_ip'     => get_client_ip(),
				'changed'        => NOW,
			);
			$this->db->update($this->tb_users, $data_user,  ['id' => $user->id]);
			$user_id = $user->id;
		}

		// insert new order
		$service = $this->model->get('*', $this->tb_services, ['ids' => $item_ids, 'status' => 1]);
		if (empty($service)) {
			$this->db->trans_rollback();
			$GLOBALS['aff_bail'] = 'service_not_found';
			log_message('error', 'save_order: serviço não encontrado ou inativo: ' . $item_ids);
			return false;
		}
		// Quantidade personalizada: a transação (order_details) traz a
		// quantidade validada no process()/create_payment. Revalida-se
		// aqui por segurança; se inválida, cai no pacote fixo.
		// charge = total personalizado antes do cupom (o valor pago
		// $amount já vem com o cupom descontado).
		$order_quantity = (int)$service->quantity;
		$order_charge   = $service->price;
		$custom_quantity = isset($order_details->custom_quantity) ? $order_details->custom_quantity : null;
		if ($custom_quantity !== null && trim((string)$custom_quantity) !== '') {
			$group_services = $this->model->fetch("id, price, discount, quantity, min, max", $this->tb_services, ['cate_id' => $service->cate_id, 'status' => 1]);
			$base_service = $service;
			if (!empty($group_services)) {
				foreach ($group_services as $svc) {
					if ((int)$svc->quantity > 0 && (int)$svc->quantity < (int)$base_service->quantity) {
						$base_service = $svc;
					}
				}
			}
			$custom_check = validate_custom_quantity($base_service, $group_services, $custom_quantity);
			if ($custom_check['valid']) {
				$order_quantity = $custom_check['quantity'];
				$order_charge   = round($amount + $coupon_discount, 2);
			}
		}
		// orders.id não tem auto_increment: usar MAX(id)+1
		$max_order_row = $this->db->select("MAX(id) as max_id")->from($this->tb_order)->get()->row();
		$next_order_id = (!empty($max_order_row) && $max_order_row->max_id !== null) ? ((int)$max_order_row->max_id + 1) : 1;
		$data_order = array(
			"id"                => $next_order_id,
			"ids" 	        	=> ids(),
			"uid" 	        	=> $user_id,
			"cate_id" 	    	=> $service->cate_id,
			"service_id" 		=> $service->id,
			"service_type" 		=> $service->type,
			"link" 	        	=> $link,
			"quantity" 	    	=> $order_quantity,
			"charge" 	    	=> $order_charge,
			"coupon_code" 	=> ($coupon_code !== '') ? $coupon_code : null,
			"coupon_discount" => ($coupon_discount > 0) ? $coupon_discount : null,
			"api_provider_id"  	=> $service->api_provider_id,
			"api_service_id"  	=> $service->api_service_id,
			"api_order_id"  	=> -1,
			"note"  	        => $order_note,
			"status"			=> $order_status,
			"changed" 	    	=> NOW,
			"created" 	    	=> NOW,
		);
		$this->db->insert($this->tb_order, $data_order);
		$order_id = $next_order_id;

		// Conta 1 uso do cupom (só chega aqui se o pedido foi criado;
		// a transação já processada retorna antes, sem contar 2x).
		if ($coupon_code !== '' && $coupon_discount > 0) {
			increment_coupon_uses($coupon_code);
		}

		// Comissão do afiliado (10% do valor pago, configurável no admin):
		// creditada 1x, dentro da mesma transação de banco do pedido e
		// sob a trava FOR UPDATE da transação. Webhook duplicado não
		// credita 2x (a transação já processada retorna antes; e a
		// indicação tem UNIQUE por transaction_id como 2ª trava).
		// Self-referral também é bloqueado aqui (afiliado comprando
		// pelo próprio link não ganha).
		$affiliate_id = isset($order_details->affiliate_id) ? (int)$order_details->affiliate_id : 0;
		if ($affiliate_id > 0) {
			affiliate_credit_for_order($affiliate_id, $transaction_id, $order_id, $user_id, (float)$amount);
		}

		/*----------  Insert to Transaction table  ----------*/
	
		
		
		    $data_transaction = array(
		    "status" 	        => 1,
		    "order_id" 	        => $order_id,
			);
			$this->db->update($this->tb_transaction_logs, $data_transaction,  ['transaction_id' => $transaction_id]);

		// Fim da seção crítica: confirma a transação de banco (pedido +
		// contadores + transação status=1) ANTES das notificações
		// (e-mail/Telegram), que são efeitos externos e não devem
		// segurar a trava da linha.
		$GLOBALS['aff_dbg'] = 'queries=' . count($this->db->queries) . ' tail=' . json_encode(array_slice($this->db->queries, -5));
		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$GLOBALS['aff_bail'] = 'trans_failed';
			log_message('error', 'save_order: falha ao confirmar o pedido para a transação: ' . $transaction_id);
			return false;
		}
		$this->db->trans_commit();
		
		
		//$transaction_log_id = $this->db->insert_id();
    //	set_session("transaction_log_id", $transaction_id);

		// send email to user and admin enable_new_order_notification_send_to_customer
		if (get_option("enable_new_order_notification_send_to_customer")) {
			$subject = get_option('new_order_notification_send_to_customer_subject');
			$message = get_option('new_order_notification_send_to_customer_content');
			$merge_fields = array(
				"{{customer_email}}"      => $email,
	            "{{order_id}}"            => $order_id,
	            "{{amount}}"              => $amount,
	            "{{package_name}}"        => $order_quantity . $service->name,
	            "{{manage_orders_link}}"  => cn('client'),
			);
			$template = [ 'subject' => $subject, 'message' => $message, 'merge_fields' => $merge_fields];
			$check_send_email_issue = $this->model->send_mail_template($template, $user_id);
		}		

		if (get_option("enable_new_order_notification_send_to_admin")) {
			$subject = get_option('new_order_notification_send_to_admin_subject');
			$message = get_option('new_order_notification_send_to_admin_content');
			$template = [ 'subject' => $subject, 'message' => $message, 'merge_fields' => $merge_fields];
			$admin_id = $this->model->get("id", $this->tb_users, "role = 'admin'", "id","ASC")->id;
			if ($admin_id) {
				$check_send_email_issue = $this->model->send_mail_template($template, $admin_id);
			}
		}

		// Notificação no Telegram do admin (não trava o pedido se falhar:
		// telegram_notify() retorna false em silêncio sem token/chat ID
		// configurados ou se o envio falhar).
		$package_name = $order_quantity . ' ' . $service->name;
		telegram_notify("🛒 Novo pedido #" . $order_id . " — R$ " . number_format((float)$amount, 2, ',', '.') . " — " . $package_name . " — cliente " . $email);

		return true;
	}
}