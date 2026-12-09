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
    // Link de afiliado (?ref=<id>): registra o clique e o cookie.
    affiliate_capture_ref();
    $id = post('item_id');
    $quantity = post('quantity');

    if (!$id) {
        $id = $_GET['ser_id'] ?? null;
    }
    // Quantidade personalizada (vitrine ou digitada): vem por POST do
    // sheet ou por GET (?qty=). Validada no servidor; inválida cai
    // no modo de pacote fixo.
    $custom_raw = post('custom_quantity');
    if ($custom_raw === null || $custom_raw === '') {
        $custom_raw = $_GET['qty'] ?? null;
    }

    $item = $this->model->get_service_detail_by($id);
    $items = $this->model->get_services_by_category($id);
    $video_tutorial  = $this->model->get("video_tutorial, sncate_id", $this->tb_categories, ['id' => $item->cate_id]);

    $social_network_icon  = $this->model->get("image", $this->tb_social_network, ['id' => $video_tutorial->sncate_id]);

    if (empty($item)) {
        redirect(cn());
    }

    // Serviço-base da quantidade personalizada: o pacote de menor
    // quantidade do grupo (mesmo api_service_id do fornecedor).
    $base_service = $item;
    if (!empty($items)) {
        foreach ($items as $svc) {
            if ((int)$svc->quantity > 0 && (int)$svc->quantity < (int)$base_service->quantity) {
                $base_service = $svc;
            }
        }
    }
    $custom_bounds = custom_quantity_bounds($base_service, $items);
    $custom_data = array(
        'quantity' => null,
        'min'      => $custom_bounds[0],
        'max'      => $custom_bounds[1],
        'unit'     => custom_unit_price($base_service),
        'total'    => 0.0,
        'base_ids' => $base_service->ids,
    );
    if ($custom_raw !== null && $custom_raw !== '') {
        $custom_check = validate_custom_quantity($base_service, $items, $custom_raw);
        if ($custom_check['valid']) {
            $custom_data['quantity'] = $custom_check['quantity'];
            $custom_data['total']    = $custom_check['total'];
            $custom_data['unit']     = $custom_check['unit'];
        }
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

    // Saldo do usuário logado (para a opção "Pagar com saldo").
    $logged_uid   = (int)session('uid');
    $is_logged_in = false;
    $user_balance = 0.0;
    if ($logged_uid > 0) {
        $logged_user = $this->model->get('id, balance, email', $this->tb_users, ['id' => $logged_uid]);
        if (!empty($logged_user)) {
            $is_logged_in = true;
            $user_balance = (float)$logged_user->balance;
        }
    }

    $data = array(
        "module"               => get_class($this),
        "item"                 => $item,
        "video_tutorial"       => $video_tutorial->video_tutorial,
        "social_network_icon"       => $social_network_icon->image,
        "json_products" => $data['json_products'], // Passar os dados para a view
        "custom"               => $custom_data,
        "is_logged_in"         => $is_logged_in,
        "user_balance"         => $user_balance,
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

		$item = $this->model->get('id, ids, price, discount, quantity, min, max', $this->tb_services, ['ids' => $ids, 'status' => 1]);
		if (empty($item)) {
			ms(array(
				"status"  => "error",
				"message" => lang('services_does_not_exists')
			));
		}

		/*----------  Quantidade personalizada (validada no servidor)  ----------
		   O total é recalculado aqui a partir do serviço-base; o valor que
		   vem do navegador nunca é confiado. Sem quantidade personalizada,
		   o fluxo de pacote fixo continua exatamente como antes. */
		$custom_quantity = null;
		$custom_total    = 0.0;
		$custom_raw      = post('custom_quantity');
		if ($custom_raw !== null && trim((string)$custom_raw) !== '') {
			$group_services = $this->model->get_services_by_category($item->id);
			$base_service = $item;
			if (!empty($group_services)) {
				foreach ($group_services as $svc) {
					if ((int)$svc->quantity > 0 && (int)$svc->quantity < (int)$base_service->quantity) {
						$base_service = $svc;
					}
				}
			}
			$custom_check = validate_custom_quantity($base_service, $group_services, $custom_raw);
			if (!$custom_check['valid']) {
				ms(array(
					"status"  => "error",
					"message" => $custom_check['message']
				));
			}
			$custom_quantity = $custom_check['quantity'];
			$custom_total    = $custom_check['total'];
		}

		/*----------  Cupom de desconto: validado no servidor  ----------*/
		$coupon_code     = strtoupper(trim((string)post("coupon_code")));
		$coupon_discount = 0;
		if ($coupon_code !== '') {
			$base_price   = ($custom_quantity !== null) ? $custom_total : service_final_price($item->price, $item->discount);
			$coupon_check = validate_coupon($coupon_code, $base_price);
			if (!$coupon_check['valid']) {
				ms(array(
					"status"  => "error",
					"message" => $coupon_check['message']
				));
			}
			$coupon_discount = $coupon_check['discount'];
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

		/* Quantidade personalizada só é suportada pelo Mercado Pago (Pix)
		   e pelo pagamento com saldo, os únicos que recalculam o total
		   personalizado no servidor; os demais recalculam o preço do
		   pacote fixo e cobrariam o valor errado. */
		if ($custom_quantity !== null && !in_array($payment_method, array('mercadopago', 'balance'))) {
			ms(array(
				"status"  => "error",
				"message" => "Quantidade personalizada disponível apenas com pagamento via Pix."
			));
		}

		$data = array(
			"module"             => get_class($this),
			'link'               => $link,
			'email'              => $email,
			'whatsapp'           => $whatsapp,
			'item_ids'           => $item->ids,
			'price'              => ($custom_quantity !== null ? $custom_total : service_final_price($item->price, $item->discount)) - $coupon_discount,
			'custom_quantity'    => $custom_quantity,
			'coupon_code'        => $coupon_code,
			'coupon_discount'    => $coupon_discount,
			'payment_method'     => $payment_method,
		);
		require $payment_method.'.php';
		$payment_module = new $payment_method();
		$payment_module->create_payment($data);
	}

	/*----------  Cupom de desconto (validação para o checkout)  ----------*/
	public function ajax_apply_coupon(){
		$code     = post("code");
		$item_ids = post("item_ids");
		$item = $this->model->get('id, ids, price, discount, quantity, min, max', $this->tb_services, ['ids' => $item_ids, 'status' => 1]);
		if (empty($item)) {
			ms(array(
				"status"  => "error",
				"message" => "Serviço não encontrado."
			));
		}
		// Quantidade personalizada ativa: o desconto do cupom incide
		// sobre o total personalizado, não sobre o pacote fixo.
		$base_price = service_final_price($item->price, $item->discount);
		$custom_raw = post("custom_quantity");
		if ($custom_raw !== null && trim((string)$custom_raw) !== '') {
			$group_services = $this->model->get_services_by_category($item->id);
			$base_service = $item;
			if (!empty($group_services)) {
				foreach ($group_services as $svc) {
					if ((int)$svc->quantity > 0 && (int)$svc->quantity < (int)$base_service->quantity) {
						$base_service = $svc;
					}
				}
			}
			$custom_check = validate_custom_quantity($base_service, $group_services, $custom_raw);
			if (!$custom_check['valid']) {
				ms(array(
					"status"  => "error",
					"message" => $custom_check['message']
				));
			}
			$base_price = $custom_check['total'];
		}
		$result = validate_coupon($code, $base_price);
		if (!$result['valid']) {
			ms(array(
				"status"  => "error",
				"message" => $result['message']
			));
		}
		ms(array(
			"status"   => "success",
			"message"  => $result['message'],
			"code"     => $result['coupon']->code,
			"type"     => $result['coupon']->type,
			"value"    => (float)$result['coupon']->value,
			"discount" => $result['discount'],
			"final"    => $result['final'],
			"base"     => $base_price,
		));
	}

	/*----------  Preço da quantidade personalizada (AJAX)  ----------
	   O checkout pede o total validado ao servidor ao digitar a
	   quantidade; o valor exibido no resumo e no Pix vem daqui
	   (e é recalculado de novo no process). */
	public function ajax_custom_price(){
		$item_ids   = post("item_ids");
		$custom_raw = post("custom_quantity");
		$item = $this->model->get('id, ids, price, discount, quantity, min, max', $this->tb_services, ['ids' => $item_ids, 'status' => 1]);
		if (empty($item)) {
			ms(array(
				"status"  => "error",
				"message" => "Serviço não encontrado."
			));
		}
		$group_services = $this->model->get_services_by_category($item->id);
		$base_service = $item;
		if (!empty($group_services)) {
			foreach ($group_services as $svc) {
				if ((int)$svc->quantity > 0 && (int)$svc->quantity < (int)$base_service->quantity) {
					$base_service = $svc;
				}
			}
		}
		$check = validate_custom_quantity($base_service, $group_services, $custom_raw);
		if (!$check['valid']) {
			ms(array(
				"status"   => "error",
				"message"  => $check['message'],
				"min"      => $check['min'],
				"max"      => $check['max'],
				"unit"     => $check['unit'],
			));
		}
		ms(array(
			"status"   => "success",
			"quantity" => $check['quantity'],
			"unit"     => $check['unit'],
			"total"    => $check['total'],
			"min"      => $check['min'],
			"max"      => $check['max'],
		));
	}

	/*----------  Verificação do link do Instagram  ----------*/
	public function ajax_verify_link(){
		$link = trim((string)post("link"));
		if ($link === '') {
			ms(array(
				"status"  => "error",
				"message" => "Cole o link do perfil ou da postagem."
			));
		}
		ms($this->verify_instagram_link($link));
	}

	private function verify_instagram_link($link){
		if (!preg_match('#^https?://#i', $link)) $link = 'https://' . $link;
		$host = strtolower((string)parse_url($link, PHP_URL_HOST));
		if (!in_array($host, array('instagram.com', 'www.instagram.com'))) {
			return array(
				"status"  => "invalid",
				"message" => "O link precisa ser do Instagram (instagram.com)."
			);
		}
		$path  = trim((string)parse_url($link, PHP_URL_PATH), '/');
		$parts = array_values(array_filter(explode('/', $path)));
		if (empty($parts)) {
			return array(
				"status"  => "invalid",
				"message" => "Cole o link do perfil ou da postagem."
			);
		}
		$post_kinds = array('p', 'reel', 'reels', 'tv');
		$is_post = in_array(strtolower($parts[0]), $post_kinds);
		if ($is_post) {
			if (empty($parts[1])) {
				return array(
					"status"  => "invalid",
					"message" => "O link da postagem está incompleto. Confira o link."
				);
			}
			$check_url = 'https://www.instagram.com/p/' . $parts[1] . '/';
		} else {
			$username = $parts[0];
			if (!preg_match('/^[A-Za-z0-9._]{1,30}$/', $username)
				|| in_array(strtolower($username), array('explore','accounts','reels','stories','direct','p','tv','about','legal','developer','settings'))) {
				return array(
					"status"  => "invalid",
					"message" => "Não consegui identificar o perfil nesse link. Confira o @ ou o link."
				);
			}
			$check_url = 'https://www.instagram.com/' . $username . '/';
		}

		// Consulta o Instagram (curta). O Instagram bloqueia consultas de
		// servidor (IP de datacenter) e devolve uma página de erro genérica
		// sem os dados do perfil — por isso só afirmamos que existe quando
		// há evidência positiva no corpo da página. Sem ela, a resposta é
		// "unknown" (não foi possível verificar), nunca "invalid" sem certeza.
		$ch = curl_init();
		curl_setopt_array($ch, array(
			CURLOPT_URL            => $check_url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 3,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT        => 10,
			CURLOPT_USERAGENT      => 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36',
			CURLOPT_HTTPHEADER     => array('Accept-Language: pt-BR,pt;q=0.9,en;q=0.8', 'Accept: text/html'),
		));
		$body = curl_exec($ch);
		$http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$err  = curl_error($ch);
		curl_close($ch);

		if ($body === false || $err !== '' || $http === 0) {
			return array(
				"status"  => "unknown",
				"message" => "Não foi possível verificar agora. Confira o link e tente de novo."
			);
		}
		// Página de "não disponível" explícita: não existe.
		if ($http === 404
			|| stripos($body, "Sorry, this page isn't available") !== false
			|| stripos($body, "Esta página não está disponível") !== false
			|| stripos($body, "page isn't available") !== false) {
			return array(
				"status"  => "invalid",
				"message" => "Não encontrei esse perfil/postagem no Instagram. Confira o link."
			);
		}
		// Página de erro genérica do Instagram (bloqueio de servidor):
		// não dá para saber se existe ou não.
		if (stripos($body, 'httpErrorPage') !== false
			|| stripos($body, 'PolarisErrorRoot') !== false
			|| stripos($body, 'Log in to Instagram') !== false) {
			return array(
				"status"  => "unknown",
				"message" => "Não foi possível verificar agora. Confira o link e tente de novo."
			);
		}
		// Evidência positiva de existência (dados do perfil/post na página).
		if ($is_post) {
			$found = stripos($body, '"shortcode":"' . $parts[1] . '"') !== false
				|| stripos($body, 'instagram.com/p/' . $parts[1] . '/') !== false
				|| stripos($body, 'instagram.com/reel/' . $parts[1] . '/') !== false;
		} else {
			$found = stripos($body, '"username":"' . $username . '"') !== false
				|| stripos($body, '(@' . $username . ')') !== false;
		}
		if (!$found) {
			return array(
				"status"  => "unknown",
				"message" => "Não foi possível verificar agora. Confira o link e tente de novo."
			);
		}
		// Perfil existe mas é privado: o pedido não seria entregue.
		if (stripos($body, 'This Account is Private') !== false
			|| stripos($body, 'Esta conta é privada') !== false
			|| stripos($body, 'is_private":true') !== false) {
			return array(
				"status"  => "private",
				"message" => "Perfil encontrado, mas está PRIVADO. Deixe o perfil público para receber o pedido."
			);
		}
		if ($is_post) {
			return array(
				"status"  => "valid",
				"message" => "Postagem encontrada! Confira se o perfil está público."
			);
		}
		return array(
			"status"  => "valid",
			"message" => "Perfil encontrado e público! Pode continuar."
		);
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