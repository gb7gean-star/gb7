<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class client_model extends MY_Model {
	public $tb_users;
	public $tb_order;
	public $tb_categories;
	public $tb_services;
	public $tb_api_providers;

	public function __construct(){
		$this->tb_categories        = CATEGORIES;
		$this->tb_order             = ORDER;
		$this->tb_users             = USERS;
		$this->tb_services          = SERVICES;
		$this->tb_api_providers   	= API_PROVIDERS;
		parent::__construct();
	}


	function get_order_logs_list($total_rows = false, $status = "", $limit = "", $start = ""){
		$data  = array();
		if (get_role("user")) {
			$this->db->where("o.uid", session("uid"));
		}
		if ($limit != "" && $start >= 0) {
			$this->db->limit($limit, $start);
		}
		$this->db->select('o.*, u.email as user_email, s.name as service_name, api.name as api_name');
		$this->db->from($this->tb_order." o");
		$this->db->join($this->tb_users." u", "u.id = o.uid", 'left');
		$this->db->join($this->tb_services." s", "s.id = o.service_id", 'left');
		$this->db->join($this->tb_api_providers." api", "api.id = o.api_provider_id", 'left');
		if($status != "all" && !empty($status)){
			$this->db->where("o.status", $status);
		}
		$this->db->order_by("o.id", 'DESC');

		$query = $this->db->get();
		if ($total_rows) {
			$result = $query->num_rows();
			return $result;
		}else{
			$result = $query->result();
			return $result;
		}
		return false;
	}

	function get_client_orders_by($email){
		if ($email) {
			$this->db->select('u.email, o.quantity, o.created, o.status, s.name as service_name, s.price');
			$this->db->from($this->tb_order." o");
			$this->db->join($this->tb_users." u", "u.id = o.uid", 'left');
			$this->db->join($this->tb_services." s", "s.id = o.service_id", 'left');
			$this->db->where('u.email', $email);
			$this->db->order_by("o.id", 'DESC');
			$query = $this->db->get();
			$result = $query->result();
			if($result){
				return $result;
			} else {
				return false;
			}

		}else{
			return false;
		}
	}


	/**
	 * Painel do afiliado: usuario, cliques, indicacoes (com pedido e
	 * servico), totais ganhos/estornados e extrato do saldo.
	 */
	function get_affiliate_dashboard($uid){
		$uid = (int)$uid;
		$user = $this->db->select('id, email, first_name, last_name, is_affiliate, balance')
			->from($this->tb_users)->where('id', $uid)->get()->row();
		if (empty($user)) return false;

		$clicks = (int)$this->db->where('affiliate_id', $uid)->count_all_results(AFFILIATE_CLICKS);

		$this->db->select('r.*, o.status as order_status, o.quantity, o.charge, o.created as order_created, s.name as service_name, u.email as buyer_email');
		$this->db->from(AFFILIATE_REFERRALS.' r');
		$this->db->join(ORDER.' o', 'o.id = r.order_id', 'left');
		$this->db->join(SERVICES.' s', 's.id = o.service_id', 'left');
		$this->db->join($this->tb_users.' u', 'u.id = r.buyer_uid', 'left');
		$this->db->where('r.affiliate_id', $uid);
		$this->db->order_by('r.id', 'DESC');
		$referrals = $this->db->get()->result();

		$tot = $this->db->select("COALESCE(SUM(CASE WHEN status='approved' THEN commission ELSE 0 END),0) as earned, COALESCE(SUM(CASE WHEN status='reversed' THEN commission ELSE 0 END),0) as reversed, COUNT(*) as total")
			->from(AFFILIATE_REFERRALS)->where('affiliate_id', $uid)->get()->row();

		$this->db->select('*')->from(AFFILIATE_LEDGER)->where('uid', $uid)->order_by('id', 'DESC')->limit(50);
		$ledger = $this->db->get()->result();

		return array(
			'user'      => $user,
			'clicks'    => $clicks,
			'referrals' => $referrals,
			'earned'    => !empty($tot) ? (float)$tot->earned : 0,
			'reversed'  => !empty($tot) ? (float)$tot->reversed : 0,
			'ledger'    => $ledger,
		);
	}

}

