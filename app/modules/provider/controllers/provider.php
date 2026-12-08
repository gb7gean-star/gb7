<?php
defined('BASEPATH') OR exit('No direct script access allowed');
 
class provider extends MX_Controller {
	public $tb_users;
	public $tb_categories;
	public $tb_services;
	public $tb_social_network;
	public $tb_api_providers;
	public $tb_orders;
	public $columns;
	public $module_name;
	public $module_icon;

	public function __construct(){
		parent::__construct();
		$this->load->model(get_class($this).'_model', 'model');
		//Config Module
		$this->tb_users       		= USERS;
		$this->tb_categories 		= CATEGORIES;
		$this->tb_services   		= SERVICES;
		$this->tb_api_providers   	= API_PROVIDERS;
		$this->tb_social_network    = SOCIAL_NETWORK_CATEGORIES;
		$this->tb_orders     		= ORDER;
		$this->columns = array(
			"name"             => lang("Name"),
			"balance"          => lang("Balance"),
			"desc"             => lang("Description"),
			"status"           => lang("Status"),
		);
	}

	public function index(){

		if (!get_role('admin') || !session('uid')) {
			redirect(cn('statistics'));
		}

		$api_lists = $this->model->get_api_lists();
		$data = array(
			"module"       => get_class($this),
			"columns"      => $this->columns,
			"api_lists"    => $api_lists,
		);

		$this->template->build('index', $data);
	}

	/**
	 *
	 * Update API
	 *
	 */
	public function update($ids = ""){
		$api    = $this->model->get("*", $this->tb_api_providers, "ids = '{$ids}' ");
		$data = array(
			"module"   		=> get_class($this),
			"api" 			=> $api,
		);
		$this->load->view('update', $data);
	}

	public function ajax_update($ids = ""){
		$name 			= post("name");
		$api_url  		= trim(post("api_url"));
		$api_key 		= trim(post("api_key"));
		$status 		= (int)post("status");
		$description    = $this->input->post('description');
		$description    = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');

		if($name == ""){
			ms(array(
				"status"  => "error",
				"message" => lang("name_is_required")
			));
		}

		if($api_url == ""){
			ms(array(
				"status"  => "error",
				"message" => lang("api_url_is_required")
			));
		}

		if($api_key == ""){
			ms(array(
				"status"  => "error",
				"message" => lang("api_key_is_required")
			));
		}

		//
		$data = array(
			"uid"             => session('uid'),
			"name"            => $name,
			"key"         	  => $api_key,
			"url"         	  => $api_url,
			"description"     => $description,
			"status"          => $status,
		);

		/*----------  Check API status   ----------*/
		if (!empty($api_key) && !empty($api_url)) {
			$data_post = array(
				'key' => $api_key,
	            'action' => 'balance',
			);

			$data_connect = $this->connect_api($api_url, $data_post);
			$data_connect = json_decode($data_connect);

			if (empty($data_connect) || !isset($data_connect->balance)) {
				ms(array(
					"status"  => "error",
					"message" => lang("there_seems_to_be_an_issue_connecting_to_api_provider_please_check_api_key_and_token_again")
				));
			}else{
				$data["balance"]  = $data_connect->balance;
			}
		}

		$check_item = $this->model->get("ids, id", $this->tb_api_providers, "ids = '{$ids}'");
		if(empty($check_item)){
			$data["ids"]     = ids();
			$data["changed"] = NOW;
			$data["created"] = NOW;
			$this->db->insert($this->tb_api_providers, $data);
		}else{
			$data["changed"] = NOW;
			$this->db->update($this->tb_api_providers, $data, array("ids" => $check_item->ids));
			$this->db->update($this->tb_services, ["status" => $status], array("api_provider_id" => $check_item->id));
		}
		
		ms(array(
			"status"  => "success",
			"message" => lang("Update_successfully")
		));
	}

	public function ajax_update_api_provider($ids){
		if ($ids != "" ) {
			$api = $this->model->get("*", $this->tb_api_providers, ["ids" => $ids]);
			if (!empty($api)) {
				$data_post = array(
					'key' => $api->key,
		            'action' => 'balance',
				);

				$data_connect = $this->connect_api($api->url, $data_post);
				$data_connect = json_decode($data_connect);

				if (empty($data_connect) || !isset($data_connect->balance)) {
					ms(array(
						"status"  => "error",
						"message" => lang("there_seems_to_be_an_issue_connecting_to_api_provider_please_check_api_key_and_token_again")
					));
				}else{
					$data = array(
						"balance" 	        => $data_connect->balance,
						"currency_code" 	=> $data_connect->currency,
					);

					$this->db->update($this->tb_api_providers, $data, ["ids" => $api->ids]);

					ms(array(
						"status"  => "success",
						"message" => lang("Update_successfully")
					));
				}

			}else{
				ms(array(
					"status"  => "error",
					"message" => lang("api_provider_does_not_exists")
				));
			}
		}
	}

	public function ajax_delete_item($ids = ""){
		$this->model->delete($this->tb_api_providers, $ids, true);
	}

	/**
	 *
	 * Get Services List from API
	 *
	 */
	public function services(){
		$api_lists = $this->model->get_api_lists(true);
		$data = array(
			"module"       => get_class($this),
			"api_lists"    => $api_lists,
			"categories_by_social_network" => $this->model->get_categories_list_by_social_network(),
			
		);

		$this->template->build('get_services', $data);
	}

	/**
	 *
	 * Página única para adicionar serviços em massa com rede, categoria
	 * e desconto por serviço. Item de menu abaixo de "Serviços".
	 *
	 */
	public function bulk_add(){
		if (!get_role('admin') || !session('uid')) {
			redirect(cn('statistics'));
		}
		$api_lists = $this->model->get_api_lists(true);
		$categories_by_social_network = $this->model->get_categories_list_by_social_network();
		// Fornecedor padrão: Machine SMM (id 3)
		$default_api = $this->model->get("ids", $this->tb_api_providers, ["id" => 3, "status" => 1]);
		$data = array(
			"module"                       => get_class($this),
			"api_lists"                    => $api_lists,
			"categories_by_social_network" => $categories_by_social_network,
			"default_api_ids"              => !empty($default_api) ? $default_api->ids : "",
			"checkout_description"         => get_option('checkout_description', ''),
		);
		$this->template->build('bulk_add', $data);
	}

	public function ajax_get_services_list_by_api($ids = ""){
		if (!empty($ids)) {
			$api = $this->model->get("id, name, ids, url, key",  $this->tb_api_providers, "ids = '{$ids}'");
			if (!empty($api)) {
				$force_refresh = (post("refresh") == "1");
				$refresh_result = "";
				// Cache da lista do fornecedor no banco (general_options, LONGTEXT):
				// sobrevive a deploys e reinicios (o disco da Render e efemero).
				// Validade: 1 hora. Sem cache valido, busca na API e grava o cache.
				$cache_key = "api_services_cache_" . (int)$api->id;
				$cache_ttl = 3600;
				$data_services = null;
				$from_cache = false;
				$cache_updated_at = 0;

				if (!$force_refresh) {
					$cached_raw = get_option($cache_key, "");
					if (!empty($cached_raw)) {
						$cached = json_decode($cached_raw);
						if (!empty($cached) && !empty($cached->services) && is_array($cached->services)
							&& !empty($cached->updated_at) && (time() - (int)$cached->updated_at) < $cache_ttl) {
							$data_services = $cached->services;
							$from_cache = true;
							$cache_updated_at = (int)$cached->updated_at;
						}
					}
				}

				if ($data_services === null) {
					$data_post = array(
						'key' => $api->key,
						'action' => 'services',
					);
					$data_services = $this->connect_api($api->url, $data_post);
					$data_services = json_decode($data_services);

					if (!empty($data_services) && is_array($data_services)) {
						update_option($cache_key, json_encode(array(
							"updated_at" => time(),
							"services"   => $data_services,
						)));
						$cache_updated_at = time();
						if ($force_refresh) $refresh_result = "updated";
					} else {
						// API falhou: usa o cache vencido se houver (melhor que erro)
						$cached_raw = get_option($cache_key, "");
						if (!empty($cached_raw)) {
							$cached = json_decode($cached_raw);
							if (!empty($cached) && !empty($cached->services) && is_array($cached->services)) {
								$data_services = $cached->services;
								$from_cache = true;
								$cache_updated_at = (int)$cached->updated_at;
								if ($force_refresh) $refresh_result = "stale";
							}
						}
						if ($force_refresh && $refresh_result == "") $refresh_result = "error";
					}
				}

				if (empty($data_services) || !is_array($data_services)) {
					$message = '<div class="alert alert-icon alert-danger" role="alert"> <i class="fe fe-alert-triangle mr-2" aria-hidden="true"></i> '.lang("there_seems_to_be_an_issue_connecting_to_api_provider_please_check_api_key_and_token_again").'</div>';
					echo $message;
				}

				$data_columns = array(
					"service_id"       => lang("service_id"),
					"name"             => lang("Name"),
					"category"         => lang("Category"),
					"price"            => lang("rate_per_1000"),
					"min_max"          => lang("min__max_order"),
					"type"             => lang("Type"),
				);
				
				$categories_by_social_network = $this->model->get_categories_list_by_social_network();
				$data = array(
					"api_id"	                        => $api->id,
					"api_ids"	                        => $api->ids,
					"module"                            => get_class($this),
					"columns"                           => $data_columns,
					"services"                          => $data_services,
					"categories_by_social_network"      => $categories_by_social_network,
					"bulk_page"                         => (post("bulk_page") == "1"),
					"from_cache"                        => $from_cache,
					"cache_updated_at"                  => $cache_updated_at,
					"refresh_result"                    => $refresh_result,
				);
				$this->load->view("ajax/get_services_list", $data);
			}else{
				$message = '<div class="alert alert-icon alert-danger" role="alert"> <i class="fe fe-alert-triangle mr-2" aria-hidden="true"></i> '.lang("there_seems_to_be_an_issue_connecting_to_api_provider_please_check_api_key_and_token_again").'</div>';
				echo $message;
			}
		}else{
			$message = '<div class="alert alert-icon alert-danger" role="alert"> <i class="fe fe-alert-triangle mr-2" aria-hidden="true"></i> '.lang("there_seems_to_be_an_issue_connecting_to_api_provider_please_check_api_key_and_token_again").'</div>';
			echo $message;
		}
	}

	// Lista do fornecedor em JSON (mesmo cache do endpoint HTML, 1h no
	// banco). A versao HTML renderiza 2.359 linhas (~4,2 MB) e o navegador
	// levava ~70s para inserir tudo no DOM, mesmo com o cache. O JSON tem
	// ~450 KB e a pagina renderiza so as primeiras 100 linhas, com busca,
	// filtro e paginacao no cliente — a lista aparece em ~1-2s.
	public function ajax_get_services_list_json($ids = ""){
		if (empty($ids)) {
			ms(array("status" => "error", "message" => "invalid"));
		}
		$api = $this->model->get("id, name, ids, url, key", $this->tb_api_providers, "ids = '{$ids}'");
		if (empty($api)) {
			ms(array("status" => "error", "message" => "invalid"));
		}
		$force_refresh = (post("refresh") == "1");
		$refresh_result = "";
		$cache_key = "api_services_cache_" . (int)$api->id;
		$cache_ttl = 3600;
		$data_services = null;
		$from_cache = false;
		$cache_updated_at = 0;

		if (!$force_refresh) {
			$cached_raw = get_option($cache_key, "");
			if (!empty($cached_raw)) {
				$cached = json_decode($cached_raw);
				if (!empty($cached) && !empty($cached->services) && is_array($cached->services)
					&& !empty($cached->updated_at) && (time() - (int)$cached->updated_at) < $cache_ttl) {
					$data_services = $cached->services;
					$from_cache = true;
					$cache_updated_at = (int)$cached->updated_at;
				}
			}
		}

		if ($data_services === null) {
			$data_post = array(
				'key' => $api->key,
				'action' => 'services',
			);
			$data_services = $this->connect_api($api->url, $data_post);
			$data_services = json_decode($data_services);

			if (!empty($data_services) && is_array($data_services)) {
				update_option($cache_key, json_encode(array(
					"updated_at" => time(),
					"services"   => $data_services,
				)));
				$cache_updated_at = time();
				if ($force_refresh) $refresh_result = "updated";
			} else {
				// API falhou: usa o cache vencido se houver (melhor que erro)
				$cached_raw = get_option($cache_key, "");
				if (!empty($cached_raw)) {
					$cached = json_decode($cached_raw);
					if (!empty($cached) && !empty($cached->services) && is_array($cached->services)) {
						$data_services = $cached->services;
						$from_cache = true;
						$cache_updated_at = (int)$cached->updated_at;
						if ($force_refresh) $refresh_result = "stale";
					}
				}
				if ($force_refresh && $refresh_result == "") $refresh_result = "error";
			}
		}

		if (empty($data_services) || !is_array($data_services)) {
			ms(array(
				"status"  => "error",
				"message" => lang("there_seems_to_be_an_issue_connecting_to_api_provider_please_check_api_key_and_token_again")
			));
		}

		// Resposta enxuta: so os campos que a lista usa (sem HTML por linha).
		$services = array();
		foreach ($data_services as $row) {
			$services[] = array(
				"service"  => isset($row->service) ? (string)$row->service : "",
				"name"     => isset($row->name) ? (string)$row->name : "",
				"category" => isset($row->category) ? (string)$row->category : "",
				"rate"     => isset($row->rate) ? (string)$row->rate : "",
				"min"      => isset($row->min) ? (string)$row->min : "",
				"max"      => isset($row->max) ? (string)$row->max : "",
				"type"     => isset($row->type) ? strtolower((string)$row->type) : "default",
			);
		}
		ms(array(
			"status"           => "success",
			"total"            => count($services),
			"api_id"           => (int)$api->id,
			"from_cache"       => $from_cache,
			"cache_updated_at" => $cache_updated_at,
			"refresh_result"   => $refresh_result,
			"services"         => $services,
		));
	}

	public function ajax_add_api_provider_service(){
		$api_provider_id    = post("api_provider_id");
		$api_service_id 	= post("service_id");
		$type 	            = post("type");
		$type               = strtolower(str_replace(" ", "_", $type));
		$name 				= post("name");
		$category			= post("category");
		$min	    		= post("min");
		$quantity	        = post("quantity");
		$max	    		= post("max");
		$price_raw          = post("price");
		$price	    		= (double)$price_raw;
		$original_price	    = (double)post("original_price");
		$desc 				= post("desc");

		if($name == ""){
			ms(array(
				"status"  => "error",
				"message" => lang("name_is_required")
			));
		}

		if($category == ""){
			ms(array(
				"status"  => "error",
				"message" => lang("category_is_required")
			));
		}

		if($quantity == ""){
			ms(array(
				"status"  => "error",
				"message" => 'Quantity is required'
			));
		}

		if($quantity < $min){
			ms(array(
				"status"  => "error",
				"message" => "Quantity must to be greater than min order"
			));
		}

		if($quantity > $max){
			ms(array(
				"status"  => "error",
				"message" => "Quantity must to be less than max order"
			));
		}

		if($price_raw == "" || $price_raw === null || $price <= 0){
			ms(array(
				"status"  => "error",
				"message" => lang("price_invalid")
			));
		}

		// id e PK sem auto_increment: usa MAX(id)+1
		$max_id_row = $this->db->select("MAX(id) as max_id")->from($this->tb_services)->get()->row();
		$next_id = (!empty($max_id_row) && $max_id_row->max_id !== null) ? ((int)$max_id_row->max_id + 1) : 1;

		$data = array(
			"id"               => $next_id,
			"ids"              => ids(),
			"name"             => $name,
			"uid"              => session('uid'),
			"cate_id"          => $category,
			"desc"             => $desc,
			"min"              => $min,
			"max"              => $max,
			"quantity"         => $quantity,
			"price"            => $price,
			"original_price"   => $original_price,
			"add_type"         => 'api',
			"type"             => $type,
			"api_provider_id"  => $api_provider_id,
			"api_service_id"   => $api_service_id,
			"status"           => 1,
			"changed"          => NOW,
			"created"          => NOW,
		);
		$this->db->insert($this->tb_services, $data);

		ms(array(
			"status"  => "success",
			"message" => lang("Update_successfully")
		));
		
	}

	/**
	 *
	 * Add multiple API provider services at once (bulk, max 10 per batch).
	 * Reaproveita a mesma logica do ajax_add_api_provider_service, com
	 * valores padrao iguais aos do modal de adicionar 1 por vez:
	 * quantidade = 100 (ajustada ao min/max do servico) e categoria
	 * resolvida pelo nome (ou a primeira categoria).
	 * Preco: por padrao = default_price_per_1k (0.80). Se o parametro
	 * opcional "margin" (em %) for enviado, preco = rate do fornecedor
	 * x (1 + margin/100), arredondado para 2 casas (ex.: margin 100 =
	 * preco em dobro, lucro de 100%). Se a rate for 0 ou invalida, usa
	 * o preco padrao.
	 * Servicos ja cadastrados (mesmo api_provider_id + api_service_id)
	 * sao pulados e contados como "ja existiam".
	 *
	 */
	public function ajax_add_api_provider_services_bulk(){
		$api_provider_id = post("api_provider_id");
		$services        = post("services");
		$max_per_batch   = 10;

		if (empty($services) || !is_array($services)) {
			ms(array(
				"status"  => "error",
				"message" => "Selecione ao menos um serviço"
			));
		}

		// Limite de 10 servicos por lote
		$services = array_slice($services, 0, $max_per_batch);

		// Preco padrao igual ao do modal de adicionar 1 por vez
		$default_price = (double)get_option('default_price_per_1k', "0.80");

		// Margem opcional (em %): quando enviada, preco = rate x (1 + margin/100)
		$margin_param = post("margin");
		$use_margin = ($margin_param !== null && $margin_param !== "" && is_numeric($margin_param) && (double)$margin_param >= 0);
		$margin = $use_margin ? min((double)$margin_param, 10000) : 0;

		// Mapa de categorias locais (nome em minusculo => id) + primeira categoria
		$categories = $this->db->select("id, name")->from($this->tb_categories)->order_by("id", "ASC")->get()->result();
		$category_by_name  = array();
		$first_category_id = "";
		if (!empty($categories)) {
			foreach ($categories as $cat) {
				$category_by_name[strtolower(trim($cat->name))] = $cat->id;
				if ($first_category_id == "") $first_category_id = $cat->id;
			}
		}

		$added   = 0;
		$skipped = 0;
		$failed  = 0;
		$details = array();

		foreach ($services as $item) {
			$name           = isset($item['name']) ? trim($item['name']) : "";
			$api_service_id = isset($item['service_id']) ? trim($item['service_id']) : "";
			$category_name  = isset($item['category']) ? trim($item['category']) : "";
			$type           = isset($item['type']) ? strtolower(str_replace(" ", "_", $item['type'])) : "default";
			$min            = (isset($item['min']) && $item['min'] !== "") ? (int)$item['min'] : 0;
			$max            = (isset($item['max']) && $item['max'] !== "") ? (int)$item['max'] : 0;
			$original_price = isset($item['rate']) ? (double)$item['rate'] : 0;

			if ($name == "" || $api_service_id == "") {
				$failed++;
				$details[] = array("name" => $name, "reason" => "Dados incompletos");
				continue;
			}

			// Ja cadastrado? Pula e conta como "ja existia"
			$exists = $this->db->select("id")->from($this->tb_services)->where("api_provider_id", $api_provider_id)->where("api_service_id", $api_service_id)->get()->row();
			if (!empty($exists)) {
				$skipped++;
				$details[] = array("name" => $name, "reason" => "Já existe");
				continue;
			}

			// Categoria: tenta pelo nome do fornecedor, senao usa a primeira
			$cate_id = "";
			if ($category_name != "" && isset($category_by_name[strtolower($category_name)])) {
				$cate_id = $category_by_name[strtolower($category_name)];
			} else {
				$cate_id = $first_category_id;
			}
			if ($cate_id == "") {
				$failed++;
				$details[] = array("name" => $name, "reason" => "Nenhuma categoria cadastrada");
				continue;
			}

			// Quantidade padrao 100, ajustada ao intervalo min/max do servico
			$quantity = 100;
			if ($quantity < $min) $quantity = $min;
			if ($max > 0 && $quantity > $max) $quantity = $max;

			// Preco: com margem, preco = rate x (1 + margin/100); sem margem, preco padrao
			$price = $default_price;
			if ($use_margin) {
				$price_with_margin = round($original_price * (1 + $margin / 100), 2);
				if ($price_with_margin > 0) $price = $price_with_margin;
			}

			// id e PK sem auto_increment: usa MAX(id)+1 (um id novo por item)
			$max_id_row = $this->db->select("MAX(id) as max_id")->from($this->tb_services)->get()->row();
			$next_id = (!empty($max_id_row) && $max_id_row->max_id !== null) ? ((int)$max_id_row->max_id + 1) : 1;

			$data = array(
				"id"               => $next_id,
				"ids"              => ids(),
				"name"             => $name,
				"uid"              => session('uid'),
				"cate_id"          => $cate_id,
				"desc"             => "",
				"min"              => $min,
				"max"              => $max,
				"quantity"         => $quantity,
				"price"            => $price,
				"original_price"   => $original_price,
				"add_type"         => 'api',
				"type"             => $type,
				"api_provider_id"  => $api_provider_id,
				"api_service_id"   => $api_service_id,
				"status"           => 1,
				"changed"          => NOW,
				"created"          => NOW,
			);
			$this->db->insert($this->tb_services, $data);
			$added++;
		}

		$message = $added . " serviço(s) adicionado(s)";
		if ($skipped > 0) $message .= ", " . $skipped . " já existia(m)";
		if ($failed > 0)  $message .= ", " . $failed . " falhou(aram)";
		$message .= " (lote de até 10).";

		ms(array(
			"status"  => ($added > 0) ? "success" : "error",
			"message" => $message,
			"added"   => $added,
			"skipped" => $skipped,
			"failed"  => $failed,
			"details" => $details,
		));
	}

	/**
	 *
	 * Adicionar serviços em massa pela página nova (provider/bulk_add).
	 * Diferente do bulk antigo: cada serviço traz a categoria do site
	 * (cate_id) e a rede escolhida (Instagram/TikTok), validadas no
	 * servidor; preço base = rate x (1 + margem/100) e o desconto %
	 * do lote é salvo em services.discount (o preço final com desconto
	 * é calculado na vitrine/checkout pelo helper service_final_price).
	 * 1 pacote por serviço (quantidade 100, ajustada ao min/max).
	 * Limite de 50 serviços por envio.
	 *
	 */
	public function ajax_bulk_add_services_new(){
		if (!get_role('admin') || !session('uid')) {
			ms(array(
				"status"  => "error",
				"message" => "Acesso negado"
			));
		}

		$api_provider_id = (int)post("api_provider_id");
		$services        = post("services");
		$max_per_batch   = 50;

		if (empty($services) || !is_array($services)) {
			ms(array(
				"status"  => "error",
				"message" => "Selecione ao menos um serviço"
			));
		}

		$services = array_slice($services, 0, $max_per_batch);

		$api = $this->model->get("id, name", $this->tb_api_providers, ["id" => $api_provider_id, "status" => 1]);
		if (empty($api)) {
			ms(array(
				"status"  => "error",
				"message" => "Fornecedor não encontrado"
			));
		}

		// Margem % (padrão 100) e desconto % do lote (padrão 0)
		$margin_param = post("margin");
		$margin = ($margin_param !== null && $margin_param !== "" && is_numeric($margin_param) && (double)$margin_param >= 0) ? min((double)$margin_param, 10000) : 100;
		$discount_param = post("discount");
		$discount = ($discount_param !== null && $discount_param !== "" && is_numeric($discount_param)) ? max(0, min(100, (int)$discount_param)) : 0;

		// Mapa categoria do site => rede (sncate_id vem do banco: 1 = Instagram, 2 = TikTok, 3 = Twitch, 4 = YouTube, 5 = Kwai, 6 = Facebook)
		$categories = $this->db->select("id, sncate_id")->from($this->tb_categories)->get()->result();
		$cate_network = array();
		if (!empty($categories)) {
			foreach ($categories as $cat) {
				$cate_network[(int)$cat->id] = (int)$cat->sncate_id;
			}
		}
		// Redes válidas: todas as que têm categoria cadastrada
		$allowed_networks = array_unique(array_values($cate_network));

		$added   = 0;
		$skipped = 0;
		$failed  = 0;
		$details = array();

		foreach ($services as $item) {
			$name           = isset($item['name']) ? trim($item['name']) : "";
			$api_service_id = isset($item['service_id']) ? trim($item['service_id']) : "";
			$category_name  = isset($item['category']) ? trim($item['category']) : "";
			$type           = isset($item['type']) ? strtolower(str_replace(" ", "_", $item['type'])) : "default";
			$min            = (isset($item['min']) && $item['min'] !== "") ? (int)$item['min'] : 0;
			$max            = (isset($item['max']) && $item['max'] !== "") ? (int)$item['max'] : 0;
			$original_price = isset($item['rate']) ? (double)$item['rate'] : 0;
			// cate_id 0 e uma categoria valida ("Curtidas"): "" (vazio) e que
			// significa "sem categoria". Nao usar $cate_id <= 0 aqui, senao a
			// categoria id 0 e rejeitada como "Dados incompletos".
			$cate_id_raw = isset($item['cate_id']) ? trim((string)$item['cate_id']) : "";
			$cate_id = ($cate_id_raw !== "" && is_numeric($cate_id_raw)) ? (int)$cate_id_raw : -1;
			$network        = isset($item['network']) ? (int)$item['network'] : 0;

			if ($name == "" || $api_service_id == "" || $cate_id < 0 || !in_array($network, $allowed_networks)) {
				$failed++;
				$details[] = array("name" => $name, "reason" => "Dados incompletos");
				continue;
			}

			// Categoria precisa existir e pertencer à rede escolhida
			if (!isset($cate_network[$cate_id])) {
				$failed++;
				$details[] = array("name" => $name, "reason" => "Categoria não encontrada");
				continue;
			}
			if ($cate_network[$cate_id] !== $network) {
				$failed++;
				$details[] = array("name" => $name, "reason" => "Categoria não é dessa rede");
				continue;
			}

			// 10 pacotes por serviço, igual ao gerador do formulário /services:
			// quantidades base, base+200, ..., base+1800 (base 100, ajustada
			// ao min/max do fornecedor).
			// Preço com lucro de verdade: custo do pacote = taxa (por 1000)
			// x quantidade/1000; preço = custo x (1 + margem/100). Margem
			// 100 = lucro de 100% sobre o custo (ex.: taxa 10,00 e
			// quantidade 100 -> custo R$ 1,00 -> preço R$ 2,00). O desconto
			// fica em services.discount e é aplicado na vitrine/checkout.
			if ($original_price <= 0) {
				$failed++;
				$details[] = array("name" => $name, "reason" => "Preço inválido");
				continue;
			}
			$base_quantity = 100;
			$base_qty = $base_quantity;
			if ($base_qty < $min) $base_qty = $min;
			if ($max > 0 && $base_qty > $max) $base_qty = $max;
			$seen_quantities = array();
			for ($i = 0; $i < 10; $i++) {
				$final_qty = $base_qty + 200 * $i;
				if ($final_qty < $min) $final_qty = $min;
				if ($max > 0 && $final_qty > $max) $final_qty = $max;
				if (in_array($final_qty, $seen_quantities)) {
					$skipped++;
					$details[] = array("name" => $name . " - " . $final_qty, "reason" => "Quantidade repetida após ajuste");
					continue;
				}
				$seen_quantities[] = $final_qty;

				$pkg_price = round($original_price * ($final_qty / 1000) * (1 + $margin / 100), 2);
				if ($pkg_price <= 0) $pkg_price = 0.01;
				$pkg_name = $name . " - " . $final_qty;

				// Pacote já cadastrado? (mesmo fornecedor + serviço + quantidade)
				$exists = $this->db->select("id")->from($this->tb_services)->where("api_provider_id", $api_provider_id)->where("api_service_id", $api_service_id)->where("quantity", $final_qty)->get()->row();
				if (!empty($exists)) {
					$skipped++;
					$details[] = array("name" => $pkg_name, "reason" => "Já existe");
					continue;
				}

				// id é PK sem auto_increment: usa MAX(id)+1
				$max_id_row = $this->db->select("MAX(id) as max_id")->from($this->tb_services)->get()->row();
				$next_id = (!empty($max_id_row) && $max_id_row->max_id !== null) ? ((int)$max_id_row->max_id + 1) : 1;

				$data = array(
					"id"               => $next_id,
					"ids"              => ids(),
					"name"             => $pkg_name,
					"uid"              => session('uid'),
					"cate_id"          => $cate_id,
					"desc"             => "",
					"min"              => $min,
					"max"              => $max,
					"quantity"         => $final_qty,
					"price"            => $pkg_price,
					"original_price"   => $original_price,
					"discount"         => $discount,
					"add_type"         => 'api',
					"type"             => $type,
					"api_provider_id"  => $api_provider_id,
					"api_service_id"   => $api_service_id,
					"status"           => 1,
					"changed"          => NOW,
					"created"          => NOW,
				);
				$this->db->insert($this->tb_services, $data);
				$added++;
			}
		}

		$message = $added . " pacote(s) criado(s)";
		if ($skipped > 0) $message .= ", " . $skipped . " já existia(m)";
		if ($failed > 0)  $message .= ", " . $failed . " falhou(aram)";
		$message .= " (lote de até 50 serviços, 10 pacotes cada).";

		ms(array(
			"status"  => ($added > 0) ? "success" : "error",
			"message" => $message,
			"added"   => $added,
			"skipped" => $skipped,
			"failed"  => $failed,
			"details" => $details,
		));
	}

	/**
	 *
	 * Salva a descrição global do checkout (opção checkout_description),
	 * exibida na página de checkout para todos os serviços.
	 *
	 */
	public function ajax_save_checkout_description(){
		if (!get_role('admin') || !session('uid')) {
			ms(array(
				"status"  => "error",
				"message" => "Acesso negado"
			));
		}
		$description = trim((string)post("description"));
		update_option('checkout_description', $description);
		ms(array(
			"status"  => "success",
			"message" => "Descrição do checkout salva"
		));
	}


	/**
	 *
	 * Generate 10 service packages from one API provider service.
	 * Quantities: 100, 300, 500, 700, 900, 1100, 1300, 1500, 1700, 1900.
	 * Price of each package = base_price x (quantity / base_quantity),
	 * rounded to 2 decimals (ex.: base 100 = R$ 3,00 -> 300 = R$ 9,00).
	 * Quantities outside the provider min/max are clamped to the limit
	 * and reported. Packages already registered (same api_provider_id +
	 * api_service_id + quantity) are skipped and counted as "already existed".
	 * Reuses the same insert fields as ajax_add_api_provider_service.
	 * NOTE: services.id is PK without auto_increment, so each insert uses
	 * MAX(id)+1.
	 *
	 */
	public function ajax_generate_service_packages(){
		$api_provider_id = post("api_provider_id");
		$api_service_id  = trim(post("service_id"));
		$type            = post("type");
		$type            = strtolower(str_replace(" ", "_", $type));
		$name            = trim(post("name"));
		$category        = post("category");
		$min             = (post("min") !== null && post("min") !== "") ? (int)post("min") : 0;
		$max             = (post("max") !== null && post("max") !== "") ? (int)post("max") : 0;
		$original_price  = (double)post("original_price");
		$base_quantity   = (int)post("base_quantity");
		$base_price_raw  = post("base_price");
		$base_price      = (double)$base_price_raw;

		if($name == ""){
			ms(array(
				"status"  => "error",
				"message" => lang("name_is_required")
			));
		}

		if($category == ""){
			ms(array(
				"status"  => "error",
				"message" => lang("category_is_required")
			));
		}

		if($api_service_id == ""){
			ms(array(
				"status"  => "error",
				"message" => "Selecione um serviço do fornecedor"
			));
		}

		if($base_quantity <= 0){
			ms(array(
				"status"  => "error",
				"message" => "Quantidade base inválida"
			));
		}

		if($base_price_raw == "" || $base_price_raw === null || $base_price <= 0){
			ms(array(
				"status"  => "error",
				"message" => lang("price_invalid")
			));
		}

		if($min > 0 && $base_quantity < $min){
			ms(array(
				"status"  => "error",
				"message" => "Quantidade base (" . $base_quantity . ") menor que o mínimo do fornecedor (" . $min . ")"
			));
		}

		if($max > 0 && $base_quantity > $max){
			ms(array(
				"status"  => "error",
				"message" => "Quantidade base (" . $base_quantity . ") maior que o máximo do fornecedor (" . $max . ")"
			));
		}

		$quantities = array(100, 300, 500, 700, 900, 1100, 1300, 1500, 1700, 1900);
		$created  = 0;
		$skipped  = 0;
		$adjusted = array();
		$packages = array();
		$seen_quantities = array();

		foreach ($quantities as $qty) {
			$final_qty    = $qty;
			$was_adjusted = false;
			if ($min > 0 && $final_qty < $min) { $final_qty = $min; $was_adjusted = true; }
			if ($max > 0 && $final_qty > $max) { $final_qty = $max; $was_adjusted = true; }

			if (in_array($final_qty, $seen_quantities)) {
				$skipped++;
				$adjusted[] = array("quantity" => $qty, "adjusted_to" => $final_qty, "price" => 0, "reason" => "Quantidade repetida após ajuste");
				continue;
			}
			$seen_quantities[] = $final_qty;

			$price = round($base_price * ($final_qty / $base_quantity), 2);
			if ($price <= 0) $price = 0.01;
			$package_name = $name . " - " . $final_qty;

			// Ja cadastrado com a mesma quantidade? Pula e conta como "ja existia"
			$exists = $this->db->select("id")->from($this->tb_services)->where("api_provider_id", $api_provider_id)->where("api_service_id", $api_service_id)->where("quantity", $final_qty)->get()->row();
			if (!empty($exists)) {
				$skipped++;
				$adjusted[] = array("quantity" => $qty, "adjusted_to" => $final_qty, "price" => $price, "reason" => "Já existe");
				continue;
			}

			// id e PK sem auto_increment: usa MAX(id)+1
			$max_id_row = $this->db->select("MAX(id) as max_id")->from($this->tb_services)->get()->row();
			$next_id = (!empty($max_id_row) && $max_id_row->max_id !== null) ? ((int)$max_id_row->max_id + 1) : 1;

			$data = array(
				"id"               => $next_id,
				"ids"              => ids(),
				"name"             => $package_name,
				"uid"              => session('uid'),
				"cate_id"          => $category,
				"desc"             => "",
				"min"              => $min,
				"max"              => $max,
				"quantity"         => $final_qty,
				"price"            => $price,
				"original_price"   => $original_price,
				"add_type"         => 'api',
				"type"             => $type,
				"api_provider_id"  => $api_provider_id,
				"api_service_id"   => $api_service_id,
				"status"           => 1,
				"changed"          => NOW,
				"created"          => NOW,
			);
			$this->db->insert($this->tb_services, $data);
			$created++;
			$packages[] = array("quantity" => $final_qty, "price" => $price, "name" => $package_name);
			if ($was_adjusted) {
				$adjusted[] = array("quantity" => $qty, "adjusted_to" => $final_qty, "price" => $price, "reason" => "Ajustado ao limite do fornecedor");
			}
		}

		$message = $created . " pacote(s) criado(s)";
		if ($skipped > 0) $message .= ", " . $skipped . " já existia(m) ou repetido(s)";
		if (!empty($adjusted)) $message .= " (algumas quantidades foram ajustadas ao limite do fornecedor)";

		ms(array(
			"status"   => ($created > 0) ? "success" : "error",
			"message"  => $message,
			"created"  => $created,
			"skipped"  => $skipped,
			"packages" => $packages,
			"adjusted" => $adjusted,
		));
	}


	/**
	 *
	 * Sync services
	 *
	 */
	public function sync_services($ids = ""){
		if (!empty($ids)) {
			$api = $this->model->get("id, name, ids, url, key",  $this->tb_api_providers, "ids = '{$ids}'");
			if (!empty($api)) {
				$data = array(
					"module"       => get_class($this),
					"api"          => $api,
				);
				$this->load->view('sync_services', $data);
			}
		}
	}

	public function ajax_sync_services($ids){
		$price_percentage_increase = 0;
		$request = 0;
		$decimal_places = get_option("auto_rounding_x_decimal_places", 2);

		// Check convert Currency or not
		$is_convert_to_new_currency = post("is_convert_to_new_currency");
		$is_enable_sync_price       = post("is_enable_sync_price");

		$new_currency_rate         = 1;
		$is_enable_sync_price      = 0;
		$price_percentage_increase = 0;

		if ($ids != "") {

			$api = $this->model->get("id, name, ids, url, key",  $this->tb_api_providers, ["ids" => $ids, "status" => 1]);

			if (!empty($api)) {
				$data_post = array(
					'key' => $api->key,
		            'action' => 'services',
				);

				$data_services = $this->connect_api($api->url, $data_post);
				$api_services  = json_decode($data_services);
				if (empty($api_services) || !is_array($api_services)) {
					ms(array(
						"status"  => "error",
						"message" => lang("there_seems_to_be_an_issue_connecting_to_api_provider_please_check_api_key_and_token_again")
					));
				}

				$services = $this->model->fetch("`id`, `ids`, `uid`, `cate_id`, `name`, `desc`, `price`, original_price, `min`, `max`, `add_type`, `type`, `api_service_id` as service, `api_provider_id`, `status`, `changed`, `created`", $this->tb_services, ["api_provider_id" => $api->id, 'status' => 1]);

				if (empty($services) && !$request) {
					ms(array(
						"status"  => "error",
						"message" => lang("service_lists_are_empty_unable_to_sync_services")
					));
				}

				$data_item = (object)array(
					'api' 			             => $api,
					'api_services'               => $api_services,
					'services'                   => $services,
					'price_percentage_increase'  => $price_percentage_increase,
					'request'                    => $request,
					'decimal_places'             => $decimal_places,
					'new_currency_rate'          => $new_currency_rate,
					'is_enable_sync_price'       => $is_enable_sync_price,

				);

				$response = $this->sync_services_by_api($data_item);

				$data = array(
					"api_id"           	=> $api->id,
					"api_name"         	=> $api->name,
					"services_new"     	=> ($request)? $response->new_services : "",
					"services_disabled" => $response->disabled_services,
				);
				$this->load->view("ajax/results_sync", $data);

			}else{
				ms(array(
					"status"  => "error",
					"message" => lang("there_seems_to_be_an_issue_connecting_to_api_provider_please_check_api_key_and_token_again")
				));
			}

		}else{
			ms(array(
				"status"  => "error",
				"message" => lang("api_provider_does_not_exists")
			));
		}
	}


	/**
	 *
	 * Auto sync Service setting
	 *
	 */
	public function auto_sync_services_setting(){
		$data = array(
			"module"       => get_class($this),
		);

		$this->load->view('api/auto_sync_update', $data);
	}

	public function ajax_auto_sync_services_setting(){
		$price_percentage_increase 	= (int)post("price_percentage_increase");
		$sync_request 				= (int)post("request");

		if (post('is_enable_sync_price')) {
			$is_enable_sync_price = 1;
		}else{
			$is_enable_sync_price = 0;
		}

		if (post('is_convert_to_new_currency')) {
			$is_convert_to_new_currency = 1;
			$new_currency_rate = get_option('new_currecry_rate', 1);
		}else{
			$is_convert_to_new_currency = 0;
			$new_currency_rate = 1;
		}

		/*----------  update configure  ----------*/
		$data = array(
			'price_percentage_increase' 	=> $price_percentage_increase,
			'sync_request' 					=> $sync_request,
			'new_currency_rate'          	=> $new_currency_rate,
			'is_enable_sync_price'       	=> $is_enable_sync_price,
			'is_convert_to_new_currency' 	=> $is_convert_to_new_currency,
		);

		update_option('defaut_auto_sync_service_setting', json_encode($data));

		ms(array(
        	"status"  => "success",
        	"message" => lang('Update_successfully')
        ));

	}

	private function sync_services_by_api($data_item){
		
		$api 					   = $data_item->api;
		$api_services 			   = $data_item->api_services;
		$services 				   = $data_item->services;
		$price_percentage_increase = $data_item->price_percentage_increase;
		$request                   = $data_item->request;
		$decimal_places            = $data_item->decimal_places;
		$new_currency_rate         = $data_item->new_currency_rate;
		$is_enable_sync_price      = $data_item->is_enable_sync_price;

		/*----------  Compare All services  ----------*/
		$disabled_services = array_udiff($services, $api_services,
		  	function ($obj_a, $obj_b) {
			    return $obj_a->service - $obj_b->service;
		  	}
		);

		$new_services = array_udiff($api_services, $services,
		  	function ($obj_a, $obj_b) {
			    return $obj_a->service - $obj_b->service;
		  	}
		);

		$exists_services = array_udiff($api_services, $new_services,
		  	function ($obj_a, $obj_b) {
			    return $obj_a->service - $obj_b->service;
		  	}
		);

		/*----------  Update disabled services  ----------*/
		if (!empty($disabled_services)) {
			foreach ($disabled_services as $key => $disabled_service) {
				$this->db->update($this->tb_services, ["status" => 0, "changed" => NOW], ["api_provider_id" => $api->id, "api_service_id" => $disabled_service->service, 'id' => $disabled_service->id]);
			}
		}
		
		/*----------  update exists services  ----------*/
		if (!empty($exists_services) && $is_enable_sync_price) {
			foreach ($exists_services as $key => $exists_service) {
				$service_type = strtolower(str_replace(" ", "_", $exists_service->type));
				$data_service = array(
					"min"             	=> $exists_service->min,
					"max"             	=> $exists_service->max,
					"dripfeed"  	    => $exists_service->dripfeed,
					"original_price"    => $exists_service->rate,
					"type"        	    => $service_type,
					"changed"  	        => NOW,
				);

				/*----------  Calculate new price  ----------*/
				$rate = $exists_service->rate;
				$new_rate = round($rate + (($rate*$price_percentage_increase)/100), $decimal_places);
				if ($new_rate <= 0.004) {
					$new_rate = 0.01;
				}

				$data_service['price'] = $new_rate * $new_currency_rate;
				$this->db->update($this->tb_services, $data_service, ["api_service_id" => $exists_service->service, "api_provider_id" => $api->id]);
			}
		}

		/*----------  add new services  ----------*/
		if (!empty($new_services) && $request) {
			$i = 1;
			foreach ($new_services as $key => $new_service) {
				$category_name = trim($new_service->category);
				$check_category = $this->model->get("ids, id, name", $this->tb_categories, "name = '{$category_name}'");
				$service_type = strtolower(str_replace(" ", "_", $new_service->type));

				/*----------  Auto round up ----------*/
				$rate = $new_service->rate;
				$new_rate = round($rate + (($rate*$price_percentage_increase)/100), $decimal_places);
				if ($new_rate <= 0.004) {
					$new_rate = 0.01;
				}
				$data_service = array(
					"uid"             	=> session('uid'),
					"name"            	=> $new_service->name,
					"min"             	=> $new_service->min,
					"max"             	=> $new_service->max,
					"price"           	=> $new_rate * $new_currency_rate,
					"original_price"    => $rate,
					"add_type"        	=> 'api',
					"type"        	    => $service_type,
					"api_provider_id"  	=> $api->id,
					"api_service_id"  	=> $new_service->service,
					"dripfeed"  	    => $new_service->dripfeed,
					"ids"  				=> ids(),
					"status"  			=> 1,
					"changed"  			=> NOW,
					"created"  			=> NOW,
				);	

				if (!empty($check_category)) {
					$cate_id = $check_category->id;
					$data_service["cate_id"] = $cate_id;
				}else{
					/*----------  insert category  ----------*/
					$data_category = array(
						"ids"  			  => ids(),
						"uid"             => session('uid'),
						"name"            => $category_name,
						"sort"            => $i,
						"changed"         => NOW,
						"created"         => NOW,
					);
					$this->db->insert($this->tb_categories, $data_category);

					if ($this->db->affected_rows() > 0) {
						$cate_id = $this->db->insert_id();
						$data_service["cate_id"] = $cate_id;
					}
				}

				$data_service_batch[] 	= $data_service;
				++$i;
			}

			if (!empty($data_service_batch)) {
				$this->db->insert_batch($this->tb_services, $data_service_batch); 
			}
		}

		/*----------  update time for next update  ----------*/
		$rand_time = get_random_time("api");
		$this->db->update($this->tb_api_providers, ['changed' => date('Y-m-d H:i:s', strtotime(NOW) + $rand_time)], ['id' => $api->id]);

		$result = (object)array(
			'new_services' 		=> $new_services,
			'disabled_services' => $disabled_services,

		);
		return $result;
	}

	public function cron($type = ""){
		switch ($type) {
			case 'order':
				/*----------  Get all order through API  ----------*/
				$orders = $this->model->get_all_orders();
				if (!empty($orders)) {
					foreach ($orders as $key => $row) {
						$api = $this->model->get("url, key", $this->tb_api_providers, ["id" => $row->api_provider_id] );
						if (!empty($api)) {
							$data_post = array(
								'key' 	   => $api->key,
					            'action'   => 'add',
					            'service'  => $row->api_service_id,
							);

							switch ($row->service_type) {
								case 'subscriptions':
									$data_post["username"] = $row->username;
									$data_post["min"]      = $row->sub_min;
									$data_post["max"]      = $row->sub_max;
									$data_post["posts"]    = ($row->sub_posts == -1) ? 0 : $row->sub_posts ;
									$data_post["delay"]    = $row->sub_delay;
									$data_post["expiry"]   = (!empty($row->sub_expiry))? date("d/m/Y",  strtotime($row->sub_expiry)) : "";//change date format dd/mm/YYYY
									break;

								case 'custom_comments':
									$data_post["link"]     = $row->link;
									$data_post["comments"] = json_decode($row->comments);
									break;

								case 'mentions_with_hashtags':
									$data_post["link"]         = $row->link;
									$data_post["quantity"]     = $row->quantity;
									$data_post["usernames"]    = $row->usernames;
									$data_post["hashtags"]     = $row->hashtags;
									break;

								case 'mentions_custom_list':
									$data_post["link"]         = $row->link;
									$data_post["usernames"]    = json_decode($row->usernames);
									break;

								case 'mentions_hashtag':
									$data_post["link"]         = $row->link;
									$data_post["quantity"]     = $row->quantity;
									$data_post["hashtag"]      = $row->hashtag;
									break;
									
								case 'mentions_user_followers':
									$data_post["link"]         = $row->link;
									$data_post["quantity"]     = $row->quantity;
									$data_post["username"]     = $row->username;
									break;

								case 'mentions_media_likers':
									$data_post["link"]         = $row->link;
									$data_post["quantity"]     = $row->quantity;
									$data_post["media"]        = $row->media;
									break;

								case 'package':
									$data_post["link"]         = $row->link;
									break;	

								case 'custom_comments_package':
									$data_post["link"]         = $row->link;
									$data_post["comments"]     = json_decode($row->comments);
									break;

								case 'comment_likes':
									$data_post["link"]         = $row->link;
									$data_post["quantity"]     = $row->quantity;
									$data_post["username"]     = $row->username;
									break;
								
								default:

									$data_post["link"] = $row->link;
									$data_post["quantity"] = $row->quantity;
									if (isset($row->is_drip_feed) && $row->is_drip_feed == 1) {
										$data_post["runs"]     = $row->runs;
										$data_post["interval"] = $row->interval;
										$data_post["quantity"] = $row->dripfeed_quantity;
									}else{
										$data_post["quantity"] = $row->quantity;
									}
									
									break;
							}
							$response = $this->connect_api($api->url, $data_post);
							$response = json_decode($response);

							if (isset($response->error) && $response->error != "") {
								echo $response->error."<br>";
								$data = array(
									"note"        => $response->error,
									"changed"     => NOW,
								);
								$this->db->update($this->tb_orders, $data, ["id" => $row->id]);
							}

							if (!empty($response->order) && $response->order != "") {
								$this->db->update($this->tb_orders, ["api_order_id" => $response->order, "changed" => NOW], ["id" => $row->id]);
							}
						}else{
							echo "API Provider does not exists.<br>";
						}
					}

				}else{
					echo "There is no order at the present.<br>";
				}
				echo "Successfully";
				break;

			case 'status_subscriptions':
				$orders = $this->model->get_all_subscriptions_status();

				// Convert to new currency or not
				$new_currency_rate = get_option('new_currecry_rate', 1);
				if ($new_currency_rate == 0) {
					$new_currency_rate = 1;
				}

				if (!empty($orders)) {
					foreach ($orders as $key => $row) {
						$api = $this->model->get("id, url, key", $this->tb_api_providers, ["id" => $row->api_provider_id] );
						if (!empty($api)) {
							$data_post = array(
								'key' 	   => $api->key,
					            'action'   => 'status',
					            'order'    => $row->api_order_id,
							);
							$response = $this->connect_api($api->url, $data_post);
							$response = json_decode($response);
							if (isset($response->error) && $response->error != "") {
								echo $response->error."<br>";
								$data = array(
									"note"        => $response->error,
									"changed"     => NOW,
								);
								$this->db->update($this->tb_orders, $data, ["id" => $row->id]);
							}
							if (!empty($response->status) && $response->status != "") {
								$rand_time = get_random_time();
								$data = array(
									"sub_status"        		=> $response->status,
								    "sub_response_orders" 	    => json_encode($response->orders),
								    "sub_response_posts" 	    => $response->posts,
								    "note" 	                    => "",
								    "changed"           		=> date('Y-m-d H:i:s', strtotime(NOW) + $rand_time),
								);

								if ($response->status == "Completed" || $response->status == "Canceled") {
									if ($response->status == "Completed") {
										$data["status"] = strtolower($response->status);
									}
									if ($response->status == "Canceled") {
										$data["status"] = 'canceled';
									}
									
								}

								if (!empty($response->orders)) {
									foreach ($response->orders as $key => $order_id) {
										$check_order = $this->model->get("api_order_id", $this->tb_orders, ["api_order_id" => $order_id, "api_provider_id" => $api->id]);

										$data_post_order = array(
											'key' 	   => $api->key,
								            'action'   => 'status',
								            'order'    => $order_id,
										);
										$response_order = $this->connect_api($api->url, $data_post_order);
										$response_order = json_decode($response_order);
										if (isset($response_order->status) && empty($check_order)) {
											$data_order = array(
												"ids" 	        	            => ids(),
												"uid" 	        	            => $row->uid,
												"cate_id" 	    	            => $row->cate_id,
												"service_id" 		            => $row->service_id,
												"service_type" 		            => "default",
												"link" 	        	            => "https://www.instagram.com/".$row->username,
												"quantity" 	    	            => ($response_order->remains > 0) ? $response_order->remains : 0,
												"remains" 	    	            => $response_order->remains,
												"start_counter" 	            => $response_order->start_count,
												"charge" 	    	            => $new_currency_rate * $response_order->charge,
												"api_provider_id"  	            => $row->api_provider_id,
												"api_service_id"  	            => $row->api_service_id,
												"api_order_id"  	            => $order_id,
												"status"			            => ($response_order->status == "In progress")? "inprogress" :  strtolower($response_order->status),
												"sub_response_posts"			=> 1,
												"changed" 	    	            => NOW,
												"created" 	    	            => NOW,
											);
											$this->db->insert($this->tb_orders, $data_order);
										}

									}

								}

								$this->db->update($this->tb_orders, $data, ["id" => $row->id]);
							}

						}else{
							echo "API Provider does not exists.<br>";
						}
					}

				}else{
					echo "There is no order at the present.<br>";
				}
				echo "Successfully";
				break;

			case 'status':
				/*----------  Get all order through API  ----------*/
				$orders = $this->model->get_all_orders_status();
				$default_price_percentage_increase = get_option("default_price_percentage_increase", 30);

				// Convert to new currency or not
				$new_currency_rate = get_option('new_currecry_rate', 1);
				if ($new_currency_rate == 0) {
					$new_currency_rate = 1;
				}
				
				if (!empty($orders)) {
					foreach ($orders as $key => $row) {
						$api = $this->model->get("url, key", $this->tb_api_providers, ["id" => $row->api_provider_id] );
						if (!empty($api)) {
							$data_post = array(
								'key' 	   => $api->key,
					            'action'   => 'status',
					            'order'    => $row->api_order_id,
							);
							$response = $this->connect_api($api->url, $data_post);
							
							$response = json_decode($response);
							if (isset($response->error) && $response->error != "") {
								echo $response->error."<br>";
								$data = array(
									"note"        => $response->error,
									"changed"     => NOW,
								);
								$this->db->update($this->tb_orders, $data, ["id" => $row->id]);
							}

							if (isset($response->status) && $response->status != "") {
								if (!in_array($response->status, array('Completed', 'Processing', 'In progress', 'Partial', 'Canceled', 'Refunded', 'Completed'))) {
									$response->status = 'Pending';
								}
								$data = array();
								$rand_time = get_random_time();
								$remains = $response->remains;
								
								if ($remains < 0) {
									$remains = abs($remains);
									$remains = "+".$remains;
								}

								$data = array(
								    "start_counter" => $response->start_count,
								    "remains"       => $remains,
								    "note" 	        => "",
								    "changed"       => date('Y-m-d H:i:s', strtotime(NOW) + $rand_time),
								    "status"        => ($response->status == "In progress") ? "inprogress" :  strtolower($response->status),
								);

								if (!empty($data)) {
									/*----------  Add fund back when status equal Refunded, Partial  ----------*/
									if ($row->sub_response_posts != 1 && ($response->status == "Refunded" ||$response->status == "Canceled" || $response->status == "Partial" )) {
										$charge = $row->charge;
										if ($response->status == "Partial") {
											$real_charge = $response->charge + (($response->charge*$default_price_percentage_increase)/100);
											$real_charge = $real_charge * $new_currency_rate;
											$charge =  $charge - $real_charge;
											$this->db->update($this->tb_orders, ['charge' => $real_charge], ["id" => $row->id]);
										}
									}
									$this->db->update($this->tb_orders, $data, ["id" => $row->id]);
								}
							}

						}else{
							echo "API Provider does not exists.<br>";
						}
					}

				}else{
					echo "There is no order at the present.<br>";
				}
				echo "Successfully";
				break;
			case 'sync_services':
				ini_set('max_execution_time', 300000);

				/*----------  Get Default Auto sync services setting  ----------*/
				$defaut_auto_sync = get_option("defaut_auto_sync_service_setting", '{"price_percentage_increase":50,"sync_request":0,"new_currency_rate":"1","is_enable_sync_price":0,"is_convert_to_new_currency":0}');
				$defaut_auto_sync = json_decode($defaut_auto_sync);

				$price_percentage_increase = (isset($defaut_auto_sync->price_percentage_increase)) ? $defaut_auto_sync->price_percentage_increase : "";
    			$request = (isset($defaut_auto_sync->sync_request)) ? $defaut_auto_sync->sync_request : 0;
    			$new_currency_rate  = (isset($defaut_auto_sync->is_convert_to_new_currency) && $defaut_auto_sync->is_convert_to_new_currency) ? get_option('new_currecry_rate', 1) : 1;
    			$is_enable_sync_price = (isset($defaut_auto_sync->is_enable_sync_price)) ? $defaut_auto_sync->is_enable_sync_price : 0;
				$decimal_places            = get_option("auto_rounding_x_decimal_places", 2);

				$apis = $this->model->fetch("id, name, ids, url, key", $this->tb_api_providers, "`status` = 1 AND `changed` < '".NOW."' ", "changed", "ASC", 0, 2);
				if (!empty($apis)) {
					foreach ($apis as $key => $api) {
						$data_post = array(
							'key' => $api->key,
				            'action' => 'services',
						);
						$data_services = $this->connect_api($api->url, $data_post);
						$api_services = json_decode($data_services);
						if (empty($api_services) || !is_array($api_services)) {
							echo "<br> Error! There seems to be an issue connecting to SMM provider ".$api->name;
							continue;
						}

						$services = $this->model->fetch("`id`, `ids`, `uid`, `cate_id`, `name`, `desc`, `price`, `min`, `max`, `add_type`, `type`, `api_service_id` as service, `api_provider_id`, `dripfeed`, `status`, `changed`, `created`", $this->tb_services, ["api_provider_id" => $api->id, 'status' => 1]);

						if (empty($services) && !$request) {
							echo "<br> Error! Service lists are empty unable to sync services to".$api->name;
							continue;
						}

						$data_item = (object)array(
							'api' 			             => $api,
							'api_services'               => $api_services,
							'services'                   => $services,
							'price_percentage_increase'  => $price_percentage_increase,
							'request'                    => $request,
							'decimal_places'             => $decimal_places,
							'new_currency_rate'          => $new_currency_rate,
							'is_enable_sync_price'       => $is_enable_sync_price,

						);
						$this->sync_services_by_api($data_item);
						
					}

					echo "Successfully";
				}else{
					echo "There is no API providers at the present";
				}

			break;
		}
	}

	private function connect_api($url, $post = array("")) {
        $_post = Array();

        if (is_array($post)) {
          foreach ($post as $name => $value) {
            $_post[] = $name.'='.urlencode($value);
          }
        }

        if (is_array($post)) {
          $url_complete = join('&', $_post);
        }
        $url = $url."?".$url_complete;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'API (compatible; MSIE 5.01; Windows NT 5.0)');
        $result = curl_exec($ch);
        if (curl_errno($ch) != 0 && empty($result)) {
          $result = false;
        }
        curl_close($ch);
        return $result;
    }

}