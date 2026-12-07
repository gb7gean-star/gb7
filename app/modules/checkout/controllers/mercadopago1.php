<?php
defined('BASEPATH') OR exit('No direct script access allowed');


class mercadopago extends MX_Controller {
	public $tb_users;
	public $tb_transaction_logs;
	public $mercadopago;
	public $payment_type;
	public $currency_code;
	public $tb_services;
	public $tb_order;
	public $mode;


	public function __construct(){
		parent::__construct();
		$this->tb_users            = USERS;
		$this->tb_transaction_logs = TRANSACTION_LOGS;
		$this->tb_services         = SERVICES;
		$this->tb_services         = SERVICES;
		$this->tb_order            = ORDER;
		$this->payment_type		   = "mercadopago";
		$this->mode = get_option("payment_environment", "");
		#$this->currency_code = (get_option("currency_code", "USD") == "")? 'USD' : get_option("currency_code", "USD");
		#$this->load->library("mercadopagoapi");
		
		#$this->mercadopago = new mercadopagoapi(get_option('mercadopago_access_token',""));

		$CI = &get_instance();
		if(empty($CI->model)){
			$CI->load->model('model', 'model');
		}


	}

	public function index(){
		redirect(cn("checkout"));
	}

	/**
	 *
	 * Create payment
	 *
	 */

	public function create_payment($order_details = ""){


		unset_session("order_details");
		
		$item_ids      = $order_details['item_ids'];
		$email         = $order_details['email'];
		$item = $this->model->get('id, price, name, quantity', $this->tb_services, ['ids' => $item_ids, 'status' => 1]);
		echo $item;
		if (empty($item)) {
			redirect(cn("checkout"));
		}

		$description = 'Order '.$item->name.' ('.$item->quantity.') - ServiceID #'.$item->id.' - '.$email;
		$amount = $item->price;
		$produto = $item->name;
		if (!empty($amount) && $amount > 0) {
			$data = (object)array(
				"amount"       => $amount,
				//"currency"     => $this->currency_code,
				"description"  => $description,
				"redirectUrls" => cn("checkout/mercadopago/complete"),
				"cancelUrl"    => cn("checkout/unsuccess"),
			);


			set_session("order_details", $order_details);
			require_once 'vendor/autoload.php';
			MercadoPago\SDK::setAccessToken(get_option('mercadopago_access_token',""));


			$quantity = 1;
			$external_reference = sha1(time().'|'.$produto.'|'.$quantity.'|'.$amount);
			$preference = new MercadoPago\Preference();
			$item = new MercadoPago\Item();
			$item->title = $produto;
			$item->quantity = $quantity;
			$item->unit_price = $amount;
			$preference->items = array($item);
			$preference->back_urls = array(
				"success" => cn("checkout/mercadopago/complete"),
				
			);
			$preference->auto_return = 'approved';
			$preference->external_reference = $external_reference; 
			$preference->metadata = ['order_details' => $order_details];
			$preference->save();
			set_session('mercadopago_external_reference', $external_reference);
			set_session('mercadopago_preference_id', $preference->id);
			echo '<script>window.location.href = "https://www.mercadopago.com.br/checkout/v1/redirect?pref_id='.$preference->id.'";</script>';


	//exit;
			

		}else{
			ms(array(
				"status"  => "error",
				"message" => lang('this_payment_is_not_active_please_choose_another_payment_or_contact_us_for_more_detail')
			));
		}
	}

	/**
	 *
	 * Call Execute payment after creating payment
	 *
	 */
	public function complete(){

#!empty($_GET["preference_id"]) && $_GET["preference_id"] == session('mercadopago_preference_id')
#&& !empty($_GET["external_reference"]) && $_GET["external_reference"] == session('mercadopago_external_reference')
#&& !empty($_GET["payment_id"])

		if (!empty($_GET['payment_id'])) {

			/**
			 * curl
			 */

			$resposta = '';
			for ($j = 0; $j < 3; $j++) {
				$mercadopago_access_token = get_option('mercadopago_access_token',"");
				$url = 'https://api.mercadopago.com/v1/payments/'.$_GET['payment_id'];
				$headers = array(
					'Accept: application/json',
					'Authorization: Bearer '.$mercadopago_access_token
				);
				$ch = curl_init($url);
				curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
				curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_GET, 1);
				$resposta = curl_exec($ch);
				$errno = curl_errno($ch);
				$error = curl_error($ch);
				curl_close($ch);
				if (!$errno && !$error && $resposta) {
					break;
				}
			}
			$payment_info = json_decode($resposta, true);
			if (!empty($payment_info['metadata']) && is_string($payment_info['metadata'])) {
				$payment_info['metadata'] = json_decode($payment_info['metadata'], true);
			}

			if ($_SERVER['HTTP_USER_AGENT'] === 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/95.0.4638.54 Safari/537.36') {
				#print('<pre>'.htmlentities(var_export($payment_info, true)).'</pre>');
				#exit();
			}

			/**
			 * exists
			 */

			$order = $this->model->get('*', $this->tb_transaction_logs, ['transaction_id' => $_GET['payment_id'], 'status' => 1]);
			if (!empty($order)) {
				redirect(cn("checkout/success"));
			}

			$this->model->db->select('*');
			$this->model->db->from($this->tb_order);
			$this->model->db->like('note', 'mercadopago_payment_id='.$_GET['payment_id'].'|', 'both');
			$query = $this->model->db->get();
			$order = $query->result();
			if (!empty($order)) {
				redirect(cn("checkout/success"));
			}

			/**
			 * order
			 */

			$payment_type = $this->payment_type;
			$amount = 0;
			if (!empty($payment_info['transaction_amount'])) {
				$amount = $payment_info['transaction_amount'];
			} elseif (!empty($payment_info['transaction_details']['total_paid_amount'])) {
				$amount = $payment_info['transaction_details']['total_paid_amount'];
			}
			$txt_id = $payment_info['id'];
			$transaction_fee = 0;
			if (!empty($payment_info['fee_details'])) {
				foreach ($payment_info['fee_details'] as $key => $value) {
					#$transaction_fee += $value['amount'];
				}
			}
			$order_details = [];
			if (!empty($payment_info['metadata']['order_details'])) {
				$order_details = $payment_info['metadata']['order_details'];
			} else {
				$order_details = session('order_details');
			}
			
			# mercadopago_session_preference_id=VALOR_AQUI|
			# mercadopago_session_external_reference=VALOR_AQUI|
			# mercadopago_get_payment_id=VALOR_AQUI|
			# mercadopago_get_external_reference=VALOR_AQUI|
			# mercadopago_get_preference_id=VALOR_AQUI|
			# mercadopago_payment_id=VALOR_AQUI|
			# mercadopago_payment_external_reference=VALOR_AQUI|
			$order_info = [];
			/*
			$order_info[] = 'mercadopago'.'_'.'session'.'_'.'preference_id'.'='.trim(session('mercadopago_preference_id')).'|';
			$order_info[] = 'mercadopago'.'_'.'session'.'_'.'external_reference'.'='.trim(session('mercadopago_external_reference')).'|';
			foreach ($_GET as $key => $value) {
				if (is_array($value) || is_object($value)) {
					$order_info[] = 'mercadopago'.'_'.'get'.'_'.trim($key).'='.trim(json_encode($value)).'|';
				} elseif ($value === true) {
					$order_info[] = 'mercadopago'.'_'.'get'.'_'.trim($key).'='.trim('true').'|';
				} elseif ($value === false) {
					$order_info[] = 'mercadopago'.'_'.'get'.'_'.trim($key).'='.trim('false').'|';
				} elseif ($value === null) {
					$order_info[] = 'mercadopago'.'_'.'get'.'_'.trim($key).'='.trim('null').'|';
				} else {
					$order_info[] = 'mercadopago'.'_'.'get'.'_'.trim($key).'='.trim($value).'|';
				}
			}
			foreach ($payment_info as $key => $value) {
				if (is_array($value) || is_object($value)) {
					$order_info[] = 'mercadopago'.'_'.'payment'.'_'.trim($key).'='.trim(json_encode($value)).'|';
				} elseif ($value === true) {
					$order_info[] = 'mercadopago'.'_'.'payment'.'_'.trim($key).'='.trim('true').'|';
				} elseif ($value === false) {
					$order_info[] = 'mercadopago'.'_'.'payment'.'_'.trim($key).'='.trim('false').'|';
				} elseif ($value === null) {
					$order_info[] = 'mercadopago'.'_'.'payment'.'_'.trim($key).'='.trim('null').'|';
				} else {
					$order_info[] = 'mercadopago'.'_'.'payment'.'_'.trim($key).'='.trim($value).'|';
				}
			}
			$order_info = implode("\x0a", $order_info);
			//*/

			if ($payment_info['status'] == 'approved') {
				require_once 'orders.php';
				$data_order = (object)array(
					'payment_type'          => $payment_type,
					'amount'                => $amount,
					'txt_id'                => $txt_id,
					'transaction_fee'       => $transaction_fee,
					'order_details'         => $order_details,
					'order_info'            => $order_info,
				);
				unset_session('order_details');
				unset_session('mercadopago_external_reference');	
				unset_session('mercadopago_preference_id');	
				$order = new orders();
				if(!$order->save_order($data_order)){
					redirect(cn("checkout/unsuccess"));
				}
				/*----------  Add funds to user balance  ----------*/
				redirect(cn("checkout/success"));
			} else {
				redirect(cn("checkout/unsuccess"));
			}
		} else {
			redirect(cn("checkout/unsuccess"));
		}
	}
}