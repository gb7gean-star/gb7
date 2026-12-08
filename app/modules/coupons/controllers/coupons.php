<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class coupons extends MX_Controller {
	public $tb_coupons;
	public $columns;

	public function __construct(){
		parent::__construct();
		$this->load->model(get_class($this).'_model', 'model');
		$this->tb_coupons = COUPONS;
		$this->columns = array(
			"code"       => 'Código',
			"type"       => 'Tipo',
			"value"      => 'Valor',
			"max_uses"   => 'Limite de usos',
			"used"       => 'Usos',
			"expires_at" => 'Validade',
			"status"     => 'Status',
		);
	}

	public function index(){
		$coupons = $this->model->get_coupons();
		$data = array(
			"module"  => get_class($this),
			"coupons" => $coupons,
			"columns" => $this->columns,
		);
		$this->template->build("index", $data);
	}

	public function update($ids = ""){
		$coupon = $this->model->get_coupon_by_ids($ids);
		$data = array(
			"module" => get_class($this),
			"coupon" => $coupon,
		);
		$this->template->build('update', $data);
	}

	public function ajax_update($ids = ""){
		$code       = strtoupper(trim(post("code")));
		$type       = post("type") === "fixed" ? "fixed" : "percent";
		$value_raw  = str_replace(',', '.', trim((string)post("value")));
		$value      = (float)$value_raw;
		$max_uses   = trim((string)post("max_uses")) === "" ? null : max(0, (int)post("max_uses"));
		$expires_at = trim((string)post("expires_at"));
		$status     = (int)post("status");

		if($code == ""){
			ms(array(
				"status"  => "error",
				"message" => "O código do cupom é obrigatório"
			));
		}

		if(!preg_match('/^[A-Z0-9_\-]+$/', $code)){
			ms(array(
				"status"  => "error",
				"message" => "O código só pode ter letras, números, traço e underline"
			));
		}

		if($value <= 0){
			ms(array(
				"status"  => "error",
				"message" => "O valor do desconto precisa ser maior que zero"
			));
		}

		if($type === "percent" && $value > 100){
			ms(array(
				"status"  => "error",
				"message" => "O desconto em % não pode passar de 100"
			));
		}

		if($expires_at !== ""){
			$expires_at = str_replace('T', ' ', $expires_at);
			if (strlen($expires_at) === 16) $expires_at .= ':00';
			if (strtotime($expires_at) === false) {
				ms(array(
					"status"  => "error",
					"message" => "Data de validade inválida"
				));
			}
		} else {
			$expires_at = null;
		}

		$data = array(
			"uid"        => session('uid'),
			"code"       => $code,
			"type"       => $type,
			"value"      => $value,
			"max_uses"   => $max_uses,
			"status"     => $status,
			"expires_at" => $expires_at,
		);

		$ids_safe  = $this->db->escape_str($ids);
		$code_safe = $this->db->escape_str($code);
		$check_item = $this->model->get("ids", $this->tb_coupons, "ids = '{$ids_safe}'");

		if(empty($check_item)){
			$dup = $this->model->get("ids", $this->tb_coupons, "code = '{$code_safe}'");
			if(!empty($dup)){
				ms(array(
					"status"  => "error",
					"message" => "Já existe um cupom com esse código"
				));
			}
			// coupons.id não tem auto_increment: usar MAX(id)+1
			$max_row = $this->db->select("MAX(id) as max_id")->from($this->tb_coupons)->get()->row();
			$data["id"]      = (!empty($max_row) && $max_row->max_id !== null) ? ((int)$max_row->max_id + 1) : 1;
			$data["ids"]     = ids();
			$data["used"]    = 0;
			$data["changed"] = NOW;
			$data["created"] = NOW;
			$this->db->insert($this->tb_coupons, $data);
		}else{
			$dup = $this->model->get("ids", $this->tb_coupons, "code = '{$code_safe}' AND ids != '{$ids_safe}'");
			if(!empty($dup)){
				ms(array(
					"status"  => "error",
					"message" => "Já existe um cupom com esse código"
				));
			}
			$data["changed"] = NOW;
			$this->db->update($this->tb_coupons, $data, array("ids" => $check_item->ids));
		}

		if ($this->db->affected_rows() > 0) {
			ms(array(
				"status"  => "success",
				"message" => lang("Update_successfully")
			));
		}else{
			ms(array(
				"status"  => "error",
				"message" => lang("There_was_an_error_processing_your_request_Please_try_again_later")
			));
		}

	}

	public function ajax_delete_item($ids = ""){
		$this->model->delete($this->tb_coupons, $ids, false);
	}
}
