<?php
defined('BASEPATH') OR exit('No direct script access allowed');
 
class pergo extends MX_Controller {
    public $tb_social_network;
    public $tb_faqs;
	public function __construct(){
		parent::__construct();
		$this->load->model(get_class($this).'_model', 'model');
		$this->template->set_layout('blank_page');
		$this->tb_social_network  = SOCIAL_NETWORK_CATEGORIES;
		$this->tb_faqs            = FAQS;
	}

	 public function index(){
        // Obtendo a lista de redes sociais com suas categorias
        $categories = $this->model->get_category_lists(true);
        if (!empty($categories)) {
            $first_category_url = $categories[0]->url_slug; // Acessando diretamente o url_slug da primeira rede social
        }

        // Redirecionando para a primeira categoria se a homepage estiver desativada
        if (get_option("enable_disable_homepage", 0) && isset($first_category_url)) {
            redirect(cn($first_category_url));
        }
        
        $urls_slug = $this->model->fetch('id, name, url_slug, image', $this->tb_social_network, ['status' => 1], 'sort', 'ASC');
        $faqs = $this->model->fetch('sort, answer, question', $this->tb_faqs, ['status' => 1]);
        



        $data = array();
        if (isset($first_category_url)) {
            $data['first_category_url'] = $first_category_url;
             $data['urls_slug'] = $urls_slug;
              $data['faqs'] = $faqs;
        }
        $this->template->build('index', $data);
    }

	public function header($display_html = true){
		$data = array(
			'display_html' => $display_html,
		);

		if ($display_html) {
			$categories = $this->model->get_category_lists(true);
			$data['all_items'] = $categories;
		}
		
		$this->load->view('blocks/header', $data);
	}

	public function footer($display_html = true){
		$data = array(
			'display_html' => $display_html,
			'lang_current' => get_lang_code_defaut(),
			'languages'    => $this->model->fetch("*", LANGUAGE_LIST, "status = 1")
		);
		$this->load->view('blocks/footer', $data);
	}

}