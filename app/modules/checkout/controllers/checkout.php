<?php
defined('BASEPATH') OR exit('No direct script access allowed');
 
class checkout extends MX_Controller {
	public $tb_users;
	public $tb_categories;
	public $tb_services;
	public $tb_order;
	public $tb_api_providers;
	public $tb_social_network;
	public $columns;
	public $module_name;
	public $module_icon;

	public function __construct(){
		parent::__construct();
		$this->load->model(get_class($this).'_model', 'model');
		//Config Module
		$this->tb_categories       = CATEGORIES;
		$this->tb_services         = SERVICES;
		$this->tb_api_providers    = API_PROVIDERS;
		$this->tb_order            = ORDER;
		$this->tb_social_network   = SOCIAL_NETWORK_CATEGORIES;
		$this->tb_transaction_logs = TRANSACTION_LOGS;
		$this->tb_users            = USERS;
		$this->module_name         = 'Services';
		$this->module_icon         = "fa ft-users";

        if (get_role("admin") || get_role("supporter")) {
			$this->columns = array(
				"name"             => lang("Name"),
				"price"            => 'Price',
				"quantity"         => 'Quantity',
				"add_type"         => lang("Type"),
				"provider"         => lang("api_provider"),
				"api_service_id"   => lang("api_service_id"),
				"original_price"   => lang("rate_per_1000")."(".get_option("currency_symbol","").")",
				"min_max"          => lang("min__max_order"),
				"status"           => lang("Status"),
			);
		}				
	}

public function index() {
    $id = post('item_id'); 
    $quantity = post('quantity');

    if (!$id) { 
        $id = $_GET['ser_id'] ?? null;
    }

    $item = $this->model->get_service_detail_by($id);
    $items = $this->model->get_services_by_category($id);
    $video_tutorial  = $this->model->get("video_tutorial, sncate_id", $this->tb_categories, ['id' => $item->cate_id]);
    
    $social_network_icon  = $this->model->get("image", $this->tb_social_network, ['id' => $video_tutorial->sncate_id]);
    
    if (empty($item)) {
        redirect(cn());
    }

    $json_products = [];
    foreach ($items as $service) {
        $json_products[] = [
            "item_ids" => $service->ids, // ID do serviço
            "discount" => $service->discount ?? null, // Desconto
            "quantity" => $service->quantity, // A quantidade que você deseja usar, ou outra lógica
            "price" => service_final_price($service->price, $service->discount) // Preço final com desconto
            
        ];
    }
    
    $data['json_products'] = json_encode($json_products);

    $data = array(
        "module"               => get_class($this),
        "item"                 => $item,
        "video_tutorial"       => $video_tutorial->video_tutorial,
        "social_network_icon"       => $social_network_icon->image,
        "json_products" => $data['json_products'], // Passar os dados para a view
    );

    $this->template->set_layout('user');
    $this->template->build("index", $data);
}

	
public function myorders() {
    if ($this->input->server('REQUEST_METHOD') === 'POST') {
        $email = $this->input->post('email');
        
        // Busca o usuário com base no email
        $user = $this->model->get('id', $this->tb_users, ['email' => $email]);

        if ($user) {
            // Obtém todos os pedidos com o nome do serviço usando o uid
            $orders = $this->model->get_orders_with_service_name_by_uid($user->id);
            
            // Passa os pedidos para a view
            $this->load->view("orders", ['orders' => $orders]);
        } else {
            ms(array(
                'status'  => 'error',
                'message' => lang("E-mail não foi encontrado!"),
            ));
        }
    } else {
        // Acesso direto pela URL: página completa com o layout do site.
        // Carga via ajaxModal (checkout) continua devolvendo só o fragmento do modal.
        if ($this->input->is_ajax_request()) {
            $this->load->view("orders_history");
        } else {
            $data = array("module" => get_class($this));
            $this->template->set_layout('user');
            $this->template->build("orders_history", $data);
        }
    }
}









	public function process(){
		$link      = post("link");
		$email     = post("email");
		$whatsapp  = post("whatsapp");
		$agree     = post("agree");
		$ids       = post('item_ids');
		$quantity = post('quantity');

		$payment_method = post('payment_method');
		
		if ($link  == "" || $email == "" || $whatsapp == "") {
			ms(array(
				"status"  => "error", 
				"message" => lang('please_fill_in_the_required_fields')
			)); 
		}
		$link = strip_tags($link);
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
	      	ms(array(
				'status'  => 'error',
				'message' => lang("invalid_email_format"),
			));
	    }

		if (!$agree) {
			ms(array(
				"status"  => "error",
				"message" => lang('please_agree_to_our_terms_of_services_before_placing_an_order')
			));
		}

		$item = $this->model->get('id, ids, price, discount', $this->tb_services, ['ids' => $ids, 'status' => 1]);
		if (empty($item)) {
			ms(array(
				"status"  => "error",
				"message" => lang('services_does_not_exists')
			));
		}

		/*----------  Check payment method exists or non  ----------*/
		if ($payment_method == "" || $payment_method == "empty") {
			ms(array(
				"status"  => "error",
				"message" => lang('payments_method_do_not_exists_now_please_contact_us_for_more_details')
			));
		}
		
		$exists_payment_methods = get_payments_method();
		if (!in_array($payment_method, $exists_payment_methods)) {
			ms(array(
				"status"  => "error",
				"message" => lang('this_payment_does_not_exists_please_choose_another_payment')
			));
		}

		$is_active_payment = get_option('is_active_'.$payment_method, 0);
		if (!$is_active_payment) {
			ms(array(
				"status"  => "error",
				"message" => lang('this_payment_is_not_active_please_choose_another_payment_or_contact_us_for_more_detail')
			));
		}
		
		$data = array(
			"module"             => get_class($this),
			'link'               => $link,
			'email'              => $email,
			'whatsapp'           => $whatsapp,
			'item_ids'           => $item->ids,
			'price'              => service_final_price($item->price, $item->discount),
			'payment_method'     => $payment_method,
		);
		require $payment_method.'.php';
		$payment_module = new $payment_method();
		$payment_module->create_payment($data);
	}

public function success($ids = ""){
    // Buscar os dados da transação com o ID fornecido
    $transaction  = $this->model->get("id, ids, uid, amount, order_id, transaction_id, transaction_fee, status", $this->tb_transaction_logs, ['ids' => $ids]);
    $order_detail = $this->model->get("link, status, quantity, created, id, start_counter, remains, service_id", $this->tb_order, ['id' => $transaction->order_id]);
    $service_name = $this->model->get("name", $this->tb_services, ['id' => $order_detail->service_id]);
    

    // Verificar se a transação existe
    if (!empty($transaction)) {
        // Se o status for 0, redirecionar
        if ($transaction->status == 0) {
            // Redirecionar para a página principal ou qualquer outra URL desejada
            redirect(cn());
        }


        // Preparar dados para a view
        $data = array(
            "module"        => get_class($this),
            "transaction"   => $transaction,
            "order_detail"  => $order_detail,
            "service_name"  => $service_name,
        );

        // Carregar a página de sucesso
      //  unset_session("transaction_log_id");
        $this->template->set_layout('user');
        $this->template->build("payment_successfully", $data);
    } else {
        // Se a transação não existir, redirecionar
        redirect(cn());
    }
}


	public function unsuccess(){
		$data = array(
			"module"        => get_class($this),
		);
		$this->template->set_layout('user');
		$this->template->build("payment_unsuccessfully", $data);
	}
}