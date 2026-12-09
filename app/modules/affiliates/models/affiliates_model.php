<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class affiliates_model extends MY_Model {

	public function __construct(){
		parent::__construct();
	}

	function get_stats(){
		$row = $this->db->query("
			SELECT
				(SELECT COUNT(*) FROM " . USERS . " WHERE is_affiliate = 1) AS affiliates,
				(SELECT COUNT(*) FROM " . AFFILIATE_CLICKS . ") AS clicks,
				(SELECT COUNT(*) FROM " . AFFILIATE_REFERRALS . " WHERE status = 'approved') AS orders_count,
				(SELECT COALESCE(SUM(commission), 0) FROM " . AFFILIATE_REFERRALS . " WHERE status = 'approved') AS earned
		")->row();
		return $row;
	}

	function get_affiliates(){
		$this->db->select('u.id, u.email, u.first_name, u.last_name, u.balance, u.is_affiliate, u.created,
			(SELECT COUNT(*) FROM ' . AFFILIATE_CLICKS . ' c WHERE c.affiliate_id = u.id) AS clicks,
			(SELECT COUNT(*) FROM ' . AFFILIATE_REFERRALS . ' r WHERE r.affiliate_id = u.id AND r.status = \'approved\') AS orders_count,
			(SELECT COALESCE(SUM(r2.commission), 0) FROM ' . AFFILIATE_REFERRALS . ' r2 WHERE r2.affiliate_id = u.id AND r2.status = \'approved\') AS earned');
		$this->db->from(USERS . ' u');
		$this->db->where('u.is_affiliate', 1);
		$this->db->order_by('earned', 'DESC');
		return $this->db->get()->result();
	}

	function get_affiliate($id){
		$id = (int)$id;
		$user = $this->db->select('u.*,
			(SELECT COUNT(*) FROM ' . AFFILIATE_REFERRALS . ' r WHERE r.affiliate_id = u.id AND r.status = \'approved\') AS orders_count,
			(SELECT COALESCE(SUM(r2.commission), 0) FROM ' . AFFILIATE_REFERRALS . ' r2 WHERE r2.affiliate_id = u.id AND r2.status = \'approved\') AS earned')
			->from(USERS . ' u')->where('u.id', $id)->get()->row();
		if (!empty($user)) {
			// Mesma fonte do painel do cliente (affiliate_click_count).
			$user->clicks = affiliate_click_count($id);
		}
		return $user;
	}

	function get_referrals($uid){
		$this->db->select('r.*, o.status as order_status, o.quantity, o.charge, o.created as order_created, s.name as service_name, u.email as buyer_email');
		$this->db->from(AFFILIATE_REFERRALS . ' r');
		$this->db->join(ORDER . ' o', 'o.id = r.order_id', 'left');
		$this->db->join(SERVICES . ' s', 's.id = o.service_id', 'left');
		$this->db->join(USERS . ' u', 'u.id = r.buyer_uid', 'left');
		$this->db->where('r.affiliate_id', (int)$uid);
		$this->db->order_by('r.id', 'DESC');
		return $this->db->get()->result();
	}

	function get_ledger($uid){
		$this->db->select('*')->from(AFFILIATE_LEDGER)->where('uid', (int)$uid)->order_by('id', 'DESC')->limit(100);
		return $this->db->get()->result();
	}
}
