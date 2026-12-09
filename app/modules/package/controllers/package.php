<?php
defined('BASEPATH') OR exit('No direct script access allowed');
 
class package extends MX_Controller {
	public $tb_users;
	public $tb_categories;
	public $tb_services;
	public $tb_api_providers;
	public $tb_social_network;
	public $columns;
	public $module_name;
	public $module_icon;
	public $tb_faqs;

	public function __construct(){
		parent::__construct();
		$this->load->model(get_class($this).'_model', 'model');
		//Config Module
		$this->tb_categories      = CATEGORIES;
		$this->tb_services        = SERVICES;
		$this->tb_api_providers   = API_PROVIDERS;
		$this->tb_social_network  = SOCIAL_NETWORK_CATEGORIES;
		$this->tb_faqs            = FAQS;
	}

public function index($cate_url_slug = ""){
    $cate_url_slug = addslashes(trim($cate_url_slug));
    // Link de afiliado (?ref=<id>): registra o clique e o cookie.
    affiliate_capture_ref();
    if (get_role('admin')) {
        $exists_cate = $this->model->get('id, ids, name, url_slug, page_title, meta_keywords, meta_description, image, desc', $this->tb_social_network, ['url_slug' => $cate_url_slug]);
    } else {
        $exists_cate = $this->model->get('id, ids, name, url_slug, page_title, meta_keywords, meta_description, image, desc', $this->tb_social_network, ['url_slug' => $cate_url_slug, 'status' => 1]);
    }
    
     $urls_slug = $this->model->fetch('id, name, url_slug, image', $this->tb_social_network, ['status' => 1], 'sort', 'ASC');
     
    $faqs = $this->model->fetch('sort, answer, question', $this->tb_faqs, ['status' => 1]);


    if (empty($exists_cate)) {
        redirect(cn());
    }

    // Buscar todas as categorias que tenham o sncate_id igual ao id do social network
    $categories = $this->model->fetch('id, sncate_id, name, sort, desc, status', $this->tb_categories, ['sncate_id' => $exists_cate->id]);

    // Inicializar array para armazenar os serviços por categoria
    $services_by_category = [];

    // Buscar todos os serviços para cada categoria encontrada
    if (!empty($categories)) {
        foreach ($categories as $category) {
            $services = $this->model->fetch('*', $this->tb_services, ['cate_id' => $category->id], 'price', 'ASC');
            if (!empty($services)) {
                $services_by_category[$category->id] = $services;
            }
        }
    }

    $data = array(
        "module"                => get_class($this),
        "category"              => $exists_cate,
        "categories"            => $categories, // Passar as categorias para a view
        "urls_slug"             => $urls_slug,
        "services_by_category"  => $services_by_category,
        "page_title"            => $exists_cate->page_title,
        "page_meta_keywords"    => $exists_cate->meta_keywords,
        "page_meta_description" => $exists_cate->meta_description,
        "faqs"                  => $faqs,
    );
    $this->load->view("index", $data);
}


	public function footer(){
		$data = array();
		$this->load->view('footer', $data);
	}	
	
		public function header(){
		$data = array();
		$this->load->view('header', $data);
	}	
}