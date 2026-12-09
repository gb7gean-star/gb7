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
        // Link de afiliado (?ref=<id>): registra o clique e o cookie.
        affiliate_capture_ref();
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

        // Catálogo da home (estilo TurboGram): todas as redes, categorias e
        // serviços (9 mais baratos por categoria, igual à vitrine atual).
        $catalog_categories = $this->model->fetch('id, sncate_id, name, sort, desc, status', CATEGORIES, ['status' => 1], 'sncate_id', 'ASC');
        if (!empty($catalog_categories)) {
            usort($catalog_categories, function($a, $b) {
                if ($a->sncate_id == $b->sncate_id) return $a->sort - $b->sort;
                return $a->sncate_id - $b->sncate_id;
            });
        }
        $catalog_services = array();
        if (!empty($catalog_categories)) {
            foreach ($catalog_categories as $catalog_category) {
                $services = $this->model->fetch('*', SERVICES, ['cate_id' => $catalog_category->id], 'price', 'ASC');
                if (!empty($services)) {
                    $catalog_services[$catalog_category->id] = array_slice($services, 0, 9);
                }
            }
        }
        



        // Estatísticas reais do painel (números da loja, em tempo real).
        $sg_stats = array(
            'orders'    => (int)$this->db->count_all(ORDER),
            'completed' => 0,
            'users'     => 0,
            'services'  => 0,
        );
        $this->db->where('status', 'completed');
        $sg_stats['completed'] = (int)$this->db->count_all_results(ORDER);
        $this->db->where('role', 'user')->where('status', 1);
        $sg_stats['users'] = (int)$this->db->count_all_results(USERS);
        $this->db->where('status', 1);
        $sg_stats['services'] = (int)$this->db->count_all_results(SERVICES);

        $data = array();
        if (isset($first_category_url)) {
            $data['first_category_url'] = $first_category_url;
             $data['urls_slug'] = $urls_slug;
              $data['faqs'] = $faqs;
        }
        $data['catalog_categories'] = isset($catalog_categories) ? $catalog_categories : array();
        $data['catalog_services'] = isset($catalog_services) ? $catalog_services : array();
        $data['sg_stats'] = $sg_stats;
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