<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Afiliados — Painel administrativo.
 *
 * Rotas: /affiliates (lista), /affiliates/view/<id> (detalhe),
 * /affiliates/settings (configurações: comissão %, dias do cookie,
 * ativar/desativar o programa).
 *
 * Só admin/suporte, como os outros módulos do admin.
 */
class affiliates extends MX_Controller {
	public $module = 'affiliates';

	public function __construct(){
		parent::__construct();
		$this->load->model('affiliates_model', 'model');

		if (!get_role('admin') && !get_role('supporter')) {
			$this->session->set_flashdata('admin_notice', 'Acesso restrito: esta área é só para administradores.');
			redirect(cn('statistics'));
		}
	}

	public function index(){
		$data = array(
			'module'     => $this->module,
			'affiliates' => $this->model->get_affiliates(),
			'stats'      => $this->model->get_stats(),
		);
		$this->template->build('index', $data);
	}

	public function view($id = ''){
		$affiliate = $this->model->get_affiliate((int)$id);
		if (empty($affiliate)) {
			redirect(cn('affiliates'));
		}
		$data = array(
			'module'    => $this->module,
			'affiliate' => $affiliate,
			'referrals' => $this->model->get_referrals((int)$id),
			'ledger'    => $this->model->get_ledger((int)$id),
		);
		$this->template->build('view', $data);
	}

	public function settings(){
		$data = array(
			'module' => $this->module,
		);
		$this->template->build('settings', $data);
	}

	public function ajax_settings(){
		$enabled = (int)post('affiliate_enabled') === 1 ? 1 : 0;
		$percent = (float)str_replace(',', '.', trim((string)post('affiliate_commission_percent')));
		$days    = (int)post('affiliate_cookie_days');

		if ($percent < 0 || $percent > 100) {
			ms(array(
				'status'  => 'error',
				'message' => 'A comissão precisa estar entre 0 e 100%.',
			));
		}
		if ($days < 1 || $days > 365) {
			ms(array(
				'status'  => 'error',
				'message' => 'O prazo do cookie precisa estar entre 1 e 365 dias.',
			));
		}
		update_option('affiliate_enabled', $enabled);
		update_option('affiliate_commission_percent', $percent);
		update_option('affiliate_cookie_days', $days);

		ms(array(
			'status'  => 'success',
			'message' => lang('Update_successfully'),
		));
	}

	public function ajax_toggle($id = ''){
		$aff = $this->model->get('id, is_affiliate', USERS, ['id' => (int)$id]);
		if (empty($aff)) {
			ms(array(
				'status'  => 'error',
				'message' => lang('There_was_an_error_processing_your_request_Please_try_again_later'),
			));
		}
		$new = ((int)$aff->is_affiliate === 1) ? 0 : 1;
		$update = array('is_affiliate' => $new, 'changed' => NOW);
		if ($new === 1) {
			// (Re)ativação: registra quando virou afiliado.
			$update['affiliate_since'] = NOW;
		}
		$this->db->update(USERS, $update, array('id' => (int)$id));
		ms(array(
			'status'  => 'success',
			'message' => $new === 1 ? 'Afiliado ativado.' : 'Afiliado desativado.',
		));
	}

	public function ajax_adjust_balance($id = ''){
		// Só admin/suporte chegam aqui (o construtor bloqueia o resto).
		$result = $this->model->adjust_balance((int)$id, post('balance_action'), post('balance_amount'), post('balance_reason'));
		ms(array(
			'status'  => $result['status'],
			'message' => $result['message'],
		));
	}
}
