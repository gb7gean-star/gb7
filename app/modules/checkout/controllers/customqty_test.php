<?php
defined("BASEPATH") or exit("No direct script access allowed");

/* Controlador TEMPORÁRIO de teste (remover após o teste):
   simula a aprovação de um Pix de quantidade personalizada e chama
   save_order() exatamente como o webhook do Mercado Pago faz, para
   provar que o pedido nasce com quantity=250 e charge=7.35.
   O pedido é cancelado e apagado na MESMA requisição (junto com a
   transação e o usuário de teste), então o cron.php nunca o envia
   ao fornecedor. Acesso só com o token abaixo. */
class customqty_test extends MX_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->tb_users = USERS;
        $this->tb_transaction_logs = TRANSACTION_LOGS;
        $this->tb_services = SERVICES;
        $this->tb_order = ORDER;
    }

    public function run()
    {
        if ($this->input->get('token') !== 'TESTE-CUSTOMQTY-2026') {
            show_404();
        }
        $email = 'teste-saveorder-250@exemplo.com';

        // Usuário de teste (MAX(id)+1, como o resto do painel).
        $max = $this->db->select("MAX(id) as max_id")->from($this->tb_users)->get()->row();
        $uid = (!empty($max) && $max->max_id !== null) ? ((int)$max->max_id + 1) : 1;
        $this->db->insert($this->tb_users, array(
            "id" => $uid, "ids" => ids(), "whatsapp" => "(11) 90000-0000",
            "email" => $email, "total_orders" => 0, "total_spent" => 0,
            "history_ip" => "127.0.0.1", "changed" => NOW, "created" => NOW,
        ));

        // Transação de teste: Pix de R$ 7,35, quantidade personalizada 250.
        $ext = sha1('customqty-test-' . time());
        $max_tx = $this->db->select("MAX(id) as max_id")->from($this->tb_transaction_logs)->get()->row();
        $tx_id = (!empty($max_tx) && $max_tx->max_id !== null) ? ((int)$max_tx->max_id + 1) : 1;
        $order_details = json_encode(array(
            "item_ids" => "271accc803653596a33075b476ee8ad1",
            "link" => "https://www.instagram.com/teste-custom-qty-inexistente/",
            "coupon_code" => "", "coupon_discount" => 0, "custom_quantity" => 250,
        ));
        $this->db->insert($this->tb_transaction_logs, array(
            "id" => $tx_id, "ids" => ids(), "uid" => $uid, "order_id" => null,
            "type" => "mercadopagopix", "transaction_id" => $ext,
            "transaction_fee" => null, "order_details" => $order_details,
            "amount" => 7.35, "status" => 0, "created" => NOW,
        ));

        // save_order() como o webhook do MP faria — com o envio ao
        // Telegram SUPRIMIDO (nunca mandar notificação de teste ao
        // Telegram real do Gean; ver telegram_helper.php).
        $GLOBALS['tg_notify_suppressed'] = true;
        require_once "orders.php";
        $order = new orders();
        $ok = $order->save_order((object)array("transaction_id" => $ext));

        // Lê o pedido criado (via order_id gravado na transação).
        $tx = $this->db->select("order_id, status")->from($this->tb_transaction_logs)->where("transaction_id", $ext)->get()->row();
        $created = null;
        if (!empty($tx) && !empty($tx->order_id)) {
            $created = $this->db->select("id, service_id, quantity, charge, coupon_code, coupon_discount, api_provider_id, api_service_id, status, pedidos, link")
                ->from($this->tb_order)->where("id", $tx->order_id)->get()->row();
        }

        // Cancela e apaga TUDO na mesma requisição (o cron nunca vê o pedido).
        if (!empty($created)) {
            $this->db->update($this->tb_order, array("status" => "canceled"), array("id" => $created->id));
            $this->db->delete($this->tb_order, array("id" => $created->id));
        }
        $this->db->delete($this->tb_transaction_logs, array("transaction_id" => $ext));
        $this->db->delete($this->tb_users, array("id" => $uid));

        ms(array(
            "status" => $ok ? "success" : "error",
            "save_order_return" => $ok,
            "telegram_suppressed" => !empty($GLOBALS['tg_notify_suppressed']),
            "transaction_status_after" => !empty($tx) ? (int)$tx->status : null,
            "order" => $created,
        ));
    }
}
