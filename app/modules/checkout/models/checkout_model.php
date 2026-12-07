<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class checkout_model extends MY_Model {
	public $tb_users;
	public $tb_categories;
	public $tb_services;
	public $tb_api_providers;
	public $tb_order;
	public $tb_social_network;

	public function __construct(){
		$this->tb_categories     = CATEGORIES;
		$this->tb_services       = SERVICES;
		$this->tb_api_providers  = API_PROVIDERS;
		$this->tb_order          = ORDER;
		$this->tb_social_network = SOCIAL_NETWORK_CATEGORIES;
		parent::__construct();
	}

	function get_order_by_id($id){
		$this->db->select("o.id, o.quantity, o.link, s.name as service_name");
		$this->db->from($this->tb_order." o");
		$this->db->join($this->tb_services." s", "o.service_id = s.id", 'left');
		$this->db->where('o.id', $id);
		$query  = $this->db->get();
		$result = $query->row();
		return $result;
	}
	


public function get_orders_with_service_name_by_uid($uid) {
    // Seleciona os campos necessários das tabelas 'orders' e 'services'
    $this->db->select("o.id, o.quantity, o.link, o.service_id, s.name as service_name, o.status, o.charge, o.changed, o.start_counter, o.remains");
    $this->db->from($this->tb_order." o");
    // Faz um JOIN com a tabela de serviços
    $this->db->join($this->tb_services." s", "o.service_id = s.id", 'left');
    $this->db->where('o.uid', $uid);
    // Ordena os pedidos pela data de alteração (ou criação), do mais recente para o mais antigo
    $this->db->order_by('o.changed', 'DESC');
    
    $query = $this->db->get();
    return $query->result(); // Retorna uma lista de pedidos com o nome do serviço
}





	function get_service_detail_by($id){
		$this->db->select('s.*, cate.required_field');
		$this->db->from($this->tb_services." s");
		$this->db->join($this->tb_categories." cate", "s.cate_id = cate.id", 'left');
		$this->db->where("s.id", $id);
		$this->db->where("s.status", 1);
		$query = $this->db->get();
		$result = $query->row();
		return $result;
	}
	
function get_services_by_category($id) {
    $this->db->select('s.cate_id');
    $this->db->from($this->tb_services . " s");
    $this->db->where("s.id", $id);
    $this->db->where("s.status", 1);
    $query = $this->db->get();
    if ($query->num_rows() > 0) {
        $cate_id = $query->row()->cate_id;
        $this->db->select('s.*');
        $this->db->from($this->tb_services . " s");
        $this->db->where("s.cate_id", $cate_id);
        $this->db->where("s.status", 1);
        $result_query = $this->db->get();
        return $result_query->result();
    } else {
        return [];
    }
}

	
}
