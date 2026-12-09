<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controlador TEMPORÁRIO de teste do ajuste manual de saldo.
 * NÃO commitar no estado final: remover antes do commit de entrega.
 * Protegido por token; só executa adjust_balance do model.
 */
class adjust_test extends MX_Controller {
	public function run(){
		$token = '25b6a5e6d443b6356fb28180a1430790';
		$given = post('test_token');
		if (empty($given)) $given = $this->input->get('test_token');
		if ($given !== $token) {
			show_404();
		}
		$this->load->model('affiliates_model', 'model');
		$result = $this->model->adjust_balance((int)post('uid'), post('action'), post('amount'), post('reason'));
		ms($result);
	}
}
