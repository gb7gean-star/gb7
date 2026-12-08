<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
|  Cupons de desconto (SEGUE INSTAA)
| -------------------------------------------------------------------
|  Validação centralizada do cupom — usada pelo checkout (AJAX e
|  process()), pelo Mercado Pago (create_payment) e pelo save_order().
|  O total que vem do navegador NUNCA é confiado: o desconto é sempre
|  recalculado no servidor a partir do preço do serviço no banco.
*/

if (!function_exists('get_coupon_by_code')) {
	function get_coupon_by_code($code){
		$code = strtoupper(trim((string)$code));
		if ($code === '') return false;
		$CI = &get_instance();
		$coupon = $CI->db->select('*')->from('coupons')->where('code', $code)->get()->row();
		return !empty($coupon) ? $coupon : false;
	}
}

if (!function_exists('coupon_discount_amount')) {
	// Valor do desconto em R$ para um preço base (0 se inválido).
	function coupon_discount_amount($coupon, $base_price){
		$base_price = (float)$base_price;
		if (empty($coupon) || $base_price <= 0) return 0.0;
		if (isset($coupon->type) && $coupon->type === 'fixed') {
			$discount = (float)$coupon->value;
		} else {
			$discount = round($base_price * ((float)$coupon->value / 100), 2);
		}
		// Nunca zerar o pedido: sobra ao menos R$ 0,01 para o Pix.
		if ($discount >= $base_price) $discount = $base_price - 0.01;
		return ($discount > 0) ? round($discount, 2) : 0.0;
	}
}

if (!function_exists('validate_coupon')) {
	// Valida o cupom e retorna:
	// ['valid'=>bool, 'message'=>..., 'coupon'=>obj|null, 'discount'=>float, 'final'=>float]
	function validate_coupon($code, $base_price){
		$base_price = (float)$base_price;
		$code = strtoupper(trim((string)$code));
		if ($code === '') {
			return array('valid' => false, 'message' => 'Digite o código do cupom.');
		}
		$coupon = get_coupon_by_code($code);
		if (empty($coupon)) {
			return array('valid' => false, 'message' => 'Cupom não encontrado. Confira o código e tente de novo.');
		}
		if ((int)$coupon->status !== 1) {
			return array('valid' => false, 'message' => 'Este cupom está desativado.');
		}
		if (!empty($coupon->expires_at) && strtotime($coupon->expires_at) < time()) {
			return array('valid' => false, 'message' => 'Este cupom já venceu.');
		}
		if ($coupon->max_uses !== null && (int)$coupon->used >= (int)$coupon->max_uses) {
			return array('valid' => false, 'message' => 'Este cupom já atingiu o limite de usos.');
		}
		$discount = coupon_discount_amount($coupon, $base_price);
		if ($discount <= 0) {
			return array('valid' => false, 'message' => 'Este cupom não dá desconto neste pedido.');
		}
		return array(
			'valid'    => true,
			'message'  => 'Cupom aplicado!',
			'coupon'   => $coupon,
			'discount' => $discount,
			'final'    => round($base_price - $discount, 2),
		);
	}
}

if (!function_exists('increment_coupon_uses')) {
	// Incrementa os usos do cupom (chamado 1x quando o pedido é criado).
	function increment_coupon_uses($code){
		$code = strtoupper(trim((string)$code));
		if ($code === '') return false;
		$CI = &get_instance();
		$CI->db->set('used', 'used+1', FALSE);
		$CI->db->where('code', $code);
		$CI->db->update('coupons');
		return $CI->db->affected_rows() > 0;
	}
}
