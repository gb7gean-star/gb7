<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class coupons_model extends MY_Model {
	public $tb_coupons;

	public function __construct(){
		parent::__construct();
		$this->tb_coupons = COUPONS;
	}

	function get_coupons(){
		$this->db->select('*');
		$this->db->from($this->tb_coupons);
		$this->db->order_by('created', 'DESC');
		$query = $this->db->get();

		if($query->result()){
			return $data = $query->result();
		}else{
			false;
		}
	}

	function get_coupon_by_ids($ids = ""){
		$this->db->select('*');
		$this->db->from($this->tb_coupons);
		$this->db->where("ids", $ids);
		$query = $this->db->get();
		$result = $query->row();
		if (!empty($result)) {
			return $result;
		}
		return false;
	}

}
