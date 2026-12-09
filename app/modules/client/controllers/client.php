<?php
defined('BASEPATH') OR exit('No direct script access allowed');
 
class client extends MX_Controller {
	public $tb_users;
	public $tb_order;
	public $tb_categories;
	public $tb_services;
	public $module_name;
	public $module_icon;

	public function __construct(){
		parent::__construct();
		$this->load->model(get_class($this).'_model', 'model');

		//Config Module
		$this->tb_users               = USERS;
		$this->tb_order               = ORDER;
		$this->tb_categories          = CATEGORIES;
		$this->tb_services            = SERVICES;
		$this->module_name            = 'Order';
		$this->module_icon            = "fa ft-users";
	}


	/**
	 *
	 * Form get client id
	 *
	 */
	public function index(){
		$data = array(
			"module"   => get_class($this),
		);
		$this->template->set_layout('user');
		$this->template->build("index", $data);
	}

	public function ajax_get_client_orders(){
		$email = post('email');

		if ($email == "") {
			ms(array(
				'status'  => 'error',
				'message' => lang('please_enter_a_valid_email_address'),
			));
		}

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			ms(array(
				'status'   => 'error',
				'message'  => lang('please_enter_a_valid_email_address'),
			));
	    }

	    $data = array(
	    	'module'  => get_class($this),
	    	'orders'  => $this->model->get_client_orders_by($email),
	    );

		$this->load->view("ajax_get_client_orders", $data);
	}

	public function terms(){
		$data = array();
		$this->template->set_layout('user');
		$this->template->build("terms/index", $data);
	}

	/**
	 * Painel de afiliados (público): quem não está logado vê o acesso
	 * e o cadastro; quem está logado vê o painel (ou o botão para
	 * ativar o afiliado). URL: /client/afiliados
	 */
	public function afiliados(){
		$uid = (int)session('uid');
		$data = array(
			"module"    => get_class($this),
			"uid"       => $uid,
			"dashboard" => null,
		);
		if ($uid > 0) {
			$data["dashboard"] = $this->model->get_affiliate_dashboard($uid);
		}
		$this->template->set_layout('user');
		$this->template->build("affiliates/index", $data);
	}

	/**
	 * Login do afiliado (e-mail + senha). Se a conta existe mas nunca
	 * teve senha (criada pelo checkout), a senha informada vira a senha
	 * da conta e o login acontece — é assim que o cliente do checkout
	 * entra no painel pela primeira vez.
	 */
	public function ajax_affiliate_login(){
		$email    = trim((string)post('email'));
		$password = (string)post('password');

		if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			ms(array('status' => 'error', 'message' => 'Informe um e-mail válido.'));
		}
		if ($password === '') {
			ms(array('status' => 'error', 'message' => 'Informe a senha.'));
		}
		$user = $this->model->get('id, status, email, password, role, first_name, last_name, timezone', $this->tb_users, ['email' => $email]);
		if (empty($user)) {
			ms(array('status' => 'error', 'message' => 'Conta não encontrada. Crie sua conta de afiliado abaixo.'));
		}
		if ((int)$user->status !== 1) {
			ms(array('status' => 'error', 'message' => 'Sua conta não está ativa. Fale com o suporte.'));
		}
		if (empty($user->password)) {
			if (strlen($password) < 6) {
				ms(array('status' => 'error', 'message' => 'A senha precisa ter pelo menos 6 caracteres.'));
			}
			$this->db->update($this->tb_users, array('password' => $this->model->app_password_hash($password), 'changed' => NOW), array('id' => $user->id));
		} else {
			$ok = ($user->password === md5($password)) || $this->model->app_password_verify($password, $user->password);
			if (!$ok) {
				ms(array('status' => 'error', 'message' => 'E-mail ou senha incorretos.'));
			}
			if ($user->password === md5($password)) {
				$this->db->update($this->tb_users, array('password' => $this->model->app_password_hash($password), 'changed' => NOW), array('id' => $user->id));
			}
		}
		$this->_affiliate_start_session($user);
		ms(array('status' => 'success', 'message' => 'Login feito com sucesso!'));
	}

	/**
	 * Criar conta de afiliado (nome + e-mail + senha). Já ativa o
	 * afiliado e entra no painel.
	 */
	public function ajax_affiliate_signup(){
		$first_name = trim((string)post('first_name'));
		$email      = trim((string)post('email'));
		$password   = (string)post('password');

		if ($first_name === '' || $email === '' || $password === '') {
			ms(array('status' => 'error', 'message' => 'Preencha nome, e-mail e senha.'));
		}
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			ms(array('status' => 'error', 'message' => 'Informe um e-mail válido.'));
		}
		if (strlen($password) < 6) {
			ms(array('status' => 'error', 'message' => 'A senha precisa ter pelo menos 6 caracteres.'));
		}
		$existing = $this->model->get('id, email', $this->tb_users, ['email' => $email]);
		if (!empty($existing)) {
			ms(array('status' => 'error', 'message' => 'Já existe uma conta com esse e-mail. Faça login acima.'));
		}
		$max_row = $this->db->select('MAX(id) as max_id')->from($this->tb_users)->get()->row();
		$next_id = (!empty($max_row) && $max_row->max_id !== null) ? ((int)$max_row->max_id + 1) : 1;
		$this->db->insert($this->tb_users, array(
			'id'           => $next_id,
			'ids'          => ids(),
			'role'         => 'user',
			'first_name'   => $first_name,
			'email'        => $email,
			'password'     => $this->model->app_password_hash($password),
			'total_orders' => 0,
			'total_spent'  => 0,
			'is_affiliate' => 1,
			'affiliate_since' => NOW,
			'balance'      => 0,
			'status'       => 1,
			'history_ip'   => get_client_ip(),
			'changed'      => NOW,
			'created'      => NOW,
		));
		$user = $this->model->get('id, status, email, password, role, first_name, last_name, timezone', $this->tb_users, ['id' => $next_id]);
		$this->_affiliate_start_session($user);
		// Aviso de sucesso que sobrevive ao redirecionamento: o toast
		// do actionForm some quando a página recarrega, então o banner
		// verde é mostrado no painel após o cadastro.
		$this->session->set_flashdata('affiliate_welcome', 'Conta criada com sucesso! Bem-vindo ao programa de afiliados');
		ms(array('status' => 'success', 'message' => 'Conta criada com sucesso! Bem-vindo ao programa de afiliados'));
	}

	/**
	 * Ativar o afiliado para o usuário logado.
	 */
	public function ajax_affiliate_activate(){
		$uid = (int)session('uid');
		if ($uid <= 0) {
			ms(array('status' => 'error', 'message' => 'Faça login para ativar o afiliado.'));
		}
		if (!affiliate_enabled()) {
			ms(array('status' => 'error', 'message' => 'O programa de afiliados está desativado.'));
		}
		$this->db->update($this->tb_users, array('is_affiliate' => 1, 'affiliate_since' => NOW, 'changed' => NOW), array('id' => $uid));
		$this->session->set_flashdata('affiliate_welcome', 'Você agora é afiliado! Copie seu link abaixo e comece a divulgar.');
		ms(array('status' => 'success', 'message' => 'Você agora é afiliado! Divulgue seu link.'));
	}

	private function _affiliate_start_session($user){
		set_session('uid', $user->id);
		set_session('user_current_info', array(
			'role'       => $user->role,
			'email'      => $user->email,
			'first_name' => $user->first_name,
			'last_name'  => $user->last_name,
			'timezone'   => $user->timezone,
		));
		$this->model->history_ip($user->id);
	}

	public function faq(){
		$this->load->model('faqs/faqs_model', 'faqs_model');
		$faqs = $this->faqs_model->get_faqs();
		$data = array(
			"module"     => get_class($this),
			"faqs"       => $faqs,
		);
		$this->template->set_layout('user');
		$this->template->build("faq/index", $data);
	}
	
}