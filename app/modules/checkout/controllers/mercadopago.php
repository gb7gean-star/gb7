<?php
defined("BASEPATH") or exit("No direct script access allowed");

class mercadopago extends MX_Controller
{
    public $tb_users;
    public $tb_transaction_logs;
    public $mercadopago;
    public $payment_type;
    public $currency_code;
    public $tb_services;
    public $tb_order;
    public $mode;

    public function __construct()
    {
        parent::__construct();
        $this->tb_users = USERS;
        $this->tb_transaction_logs = TRANSACTION_LOGS;
        $this->tb_services = SERVICES;
        $this->tb_services = SERVICES;
        $this->tb_order = ORDER;
        $this->payment_type = "mercadopago";
        $this->mode = get_option("payment_environment", "");
        #$this->currency_code = (get_option("currency_code", "USD") == "")? 'USD' : get_option("currency_code", "USD");
        #$this->load->library("mercadopagoapi");

        #$this->mercadopago = new mercadopagoapi(get_option('mercadopago_access_token',""));

        $CI = &get_instance();
        if (empty($CI->model)) {
            $CI->load->model("model", "model");
        }
    }

    public function index()
    {
        redirect(cn("checkout"));
    }

    /**
     *
     * Create payment
     *
     */

    public function create_payment($order_details = "")
    {
        unset_session("order_details");

        $item_ids = $order_details["item_ids"];
        $email = $order_details["email"];
        $whatsapp = $order_details["whatsapp"];
        $link = $order_details["link"];
        $item = $this->model->get(
            "id, price, name, quantity",
            $this->tb_services,
            ["ids" => $item_ids, "status" => 1]
        );
        if (empty($item)) {
            redirect(cn("checkout"));
        }

        $description =
            "Order " .
            $item->name .
            " (" .
            $item->quantity .
            ") - ServiceID #" .
            $item->id .
            " - " .
            $email;
        $amount = $item->price;
        $produto = $item->name;
        if (!empty($amount) && $amount > 0) {
            // $data = (object) [
            //     "amount" => $amount,
            //      //"currency"     => $this->currency_code,
            //      "description" => $description,
            //      "redirectUrls" => cn("checkout/mercadopago/complete"),
            //       "cancelUrl" => cn("checkout/unsuccess"),
            //  ];

            set_session("order_details", $order_details);

            $accesstoken = get_option("mercadopago_access_token", "");
            $quantity = 1;
            $external_reference = sha1(
                time() . "|" . $produto . "|" . $quantity . "|" . $amount
            );

            $amount = (float) $amount;

            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_URL => "https://api.mercadopago.com/v1/payments",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_POSTFIELDS => json_encode([
                    "transaction_amount" => $amount,
                    "payment_method_id" => "pix",
                    "external_reference" => $external_reference,
                    "notification_url" => cn("checkout/mercadopago/cron"),
                    "description" => $produto,
                    "payer" => [
                        "email" => $email,
                    ],
                ]),
                CURLOPT_HTTPHEADER => [
                    "Content-Type: application/json",
                    "Authorization: Bearer " . $accesstoken,
                    "X-Idempotency-Key: " . uniqid(),
                ],
            ]);

            $response = curl_exec($curl);
            $curl_error = curl_error($curl);
            curl_close($curl);

            if ($response === false || $curl_error !== "") {
                ms([
                    "status" => "error",
                    "message" => "Erro ao conectar com o Mercado Pago. Tente novamente.",
                ]);
            }

            // Decodifica a resposta JSON para um objeto PHP
            $payment = json_decode($response);
            if (empty($payment) || !is_object($payment)) {
                ms([
                    "status" => "error",
                    "message" => "Erro ao criar pagamento: resposta inválida do Mercado Pago.",
                ]);
            }

            //echo '<pre>';
            //print_r($payment);
            //echo json_encode($payment, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            //echo '</pre>';

            // O pagamento Pix do Mercado Pago devolve o QR code em
            // point_of_interaction->transaction_data (qr_code e qr_code_base64).
            $transaction_data = isset($payment->point_of_interaction->transaction_data)
                ? $payment->point_of_interaction->transaction_data
                : null;

            if (!empty($transaction_data->qr_code)) {
                $copia_cola = $transaction_data->qr_code;
                $img_qrcode = isset($transaction_data->qr_code_base64)
                    ? $transaction_data->qr_code_base64
                    : "";
                $link_externo = isset($transaction_data->ticket_url)
                    ? $transaction_data->ticket_url
                    : "";
            } else {
                $mp_message = "Erro ao criar pagamento";
                if (!empty($payment->message)) {
                    $mp_message .= ": " . $payment->message;
                }
                ms([
                    "status" => "error",
                    "message" => $mp_message,
                ]);
            }

            $user = $this->model->get(
                "id, total_orders, total_spent",
                $this->tb_users,
                ["email" => $email]
            );

            if (empty($user)) {
                $data_user = [
                    "ids" => ids(),
                    "whatsapp" => $whatsapp,
                    "email" => $email,
                    "total_orders" => 0,
                    "total_spent" => 0,
                    "history_ip" => get_client_ip(),
                    "changed" => NOW,
                    "created" => NOW,
                ];
                $this->db->insert($this->tb_users, $data_user);
                $user_id = $this->db->insert_id();
            } else {
                $user_id = $user->id;
            }

            $product_details = ["item_ids" => $item_ids, "link" => $link];
            $json_order_details = json_encode($product_details);

            $idsgenerated = ids();

            $data_transaction = [
                "ids" => $idsgenerated,
                "uid" => $user_id,
                "order_id" => null,
                "type" => "mercadopagopix",
                "transaction_id" => $external_reference,
                "transaction_fee" => null,
                "order_details" => $json_order_details,
                "amount" => $amount,
                "status" => 0,
                "created" => NOW,
            ];
            $this->db->insert($this->tb_transaction_logs, $data_transaction);

            echo " <script>
                                    $('.btn-submit').click(function() {
               let id = setInterval(function() {
                    var elemd = document.querySelector('#pixPaymentCopy');
                    if (!elemd.getAttribute('data-event-added')) {
                        elemd.addEventListener('click', function() {
                            pixPaymentCopy();
                        });
                        elemd.setAttribute('data-event-added', true);
                        clearInterval(id);
                    }
                }, 500);

                function pixPaymentCopy() {
                    navigator.clipboard.writeText(document.querySelector('#pixPaymentCode').value);
                    $('.text-success').removeClass('d-none');
                   alertMessage.show('Copiado com sucesso!','success');
                }
            });
            
            $(document).ready(function() {
                var orderId = '{$idsgenerated}';
                function checkTransactionStatus() {
                    $.ajax({
                        url: '/checkout/mercadopago/status/' + orderId,
                        method: 'GET',
                        dataType: 'json',
                        success: function(response) {
                            console.log('Resposta da API:', response);
                            if (response.status === '1') {
                    console.log('Status é 1. Redirecionando...'); 
                    window.location.href = '/checkout/success/' + orderId;
                }
                        },
                        error: function(xhr, status, error) {
                            console.error('Erro ao verificar o status da transação:', error);
                        }
                    });
                }
                setInterval(checkTransactionStatus, 1000);
            });
            </script>";

            echo '<div class="checkout-left-content form-content ">';
            echo '<fieldset class="form-fieldset">';
            echo '<div id="alert-message"></div>';
            echo '<div class="flex" style="display: flex; margin: auto; gap: 20px; align-items: center; padding: 15px;">';
            echo '<img src="https://upload.wikimedia.org/wikipedia/commons/d/de/Logo_-_pix_powered_by_Banco_Central_%28Brazil%2C_2020%29.png" style="width: 115px; height: max-content;">';
            echo '<h1 style="margin: 0; font-size: 30px;">R$ ' .
                number_format($amount, 2, ",", ".") .
                "</h1></div>";
            if (!empty($img_qrcode)) {
                echo "<img style='display: flex;justify-content: center;margin: auto;width: 200px;border-radius: 5px;'  src='data:image/png;base64," .
                    $img_qrcode .
                    "'/>";
            }
            echo '<textarea id="pixPaymentCode" class="text-pix" readonly>' .
                $copia_cola .
                "</textarea>";
            echo "<center>";
            echo '<p class=""><small>Após a confirmação do pagamento, a página será atualizada automaticamente.</small></p>';
            echo "</center>";
            echo "</fieldset>";
            echo '<div class="card-footer text-left">';
            echo '<div class="form-actions text-center" style="display: flex; justify-content: center; align-content: center; flex-wrap: nowrap;">';
            echo '<button type="button" class="btn  btn-submit" id="pixPaymentCopy"><i class="fa-solid fa-copy"></i>  &nbsp; Copiar pix</button>';
            echo "</div>";
            echo "</div>";
            echo "</div>";

            //exit;
        } else {
            ms([
                "status" => "error",
                "message" => lang(
                    "this_payment_is_not_active_please_choose_another_payment_or_contact_us_for_more_detail"
                ),
            ]);
        }
    }

    /**
     *
     * Call status payment
     *
     */

    public function status($ids)
    {
        $transaction = $this->model->get("*", $this->tb_transaction_logs, [
            "ids" => $ids,
        ]);
        if ($transaction) {
            ms([
                "status" => $transaction->status,
            ]);
        } else {
            ms([
                "status" => -1,
            ]);
        }
    }

    /**
     *
     * Call payment notification webhook
     *
     */

    public function cron()
    {
        require_once __DIR__ . "/vendor/autoload.php";
        MercadoPago\SDK::setAccessToken(
            get_option("mercadopago_access_token", "")
        );

        $conteudo = http_build_query($_POST) . "\n\n" . http_build_query($_GET);
        $log_message = date("Y-m-d H:i:s") . " " . $conteudo; // add current date to log message
        $fp = @fopen("log_pix.txt", "a");
        if ($fp) {
            fwrite($fp, $log_message . "\n");
            fclose($fp);
        }

        if (empty($_GET["topic"]) || empty($_GET["id"])) {
            echo "Notificação inválida.";
            return;
        }

        $merchant_order = null;
        $payment = null;
        switch ($_GET["topic"]) {
            case "payment":
                $payment = MercadoPago\Payment::find_by_id($_GET["id"]);
                break;
            case "merchant_order":
                $merchant_order = MercadoPago\MerchantOrder::find_by_id(
                    $_GET["id"]
                );
                break;
        }

        // If the payment's transaction amount is equal (or bigger) than the merchant_order's amount you can release your items
        if (!empty($payment) && $payment->status == "approved") {
            $transaction = $this->model->get("*", $this->tb_transaction_logs, [
                "transaction_id" => $payment->external_reference,
                "status" => 0,
            ]);
            if (empty($transaction)) {
                echo "Transação não encontrada ou já processada.";
                return;
            }
            $user = $this->model->get("email,", $this->tb_users, [
                "id" => $transaction->uid,
            ]);
            $order_details = json_decode($transaction->order_details);

            require_once "orders.php";
            $data_order = (object) [
                //   'payment_type'          => $transaction->type,
                //  'amount'                => $transaction->amount,
                "transaction_id" => $payment->external_reference,
                //    'email'                 => $user->email,
                //   'link'                  => $order_details->link,
                //   'item_ids'              => $order_details->item_ids,
                //    'transaction_fee'       => 0,
                //    'order_details'         => $order_details,  // Certifique-se de que este campo está correto
                // 'order_info'            => $order_info,  // Pode estar faltando um valor adequado aqui
            ];
            //	unset_session('order_details');
            //	unset_session('mercadopago_external_reference');
            //	unset_session('mercadopago_preference_id');
            $order = new orders();
            $order->save_order($data_order);

            ///$this->db->update($this->tb_transaction_logs, $data_transaction,  ['transaction_id' => $payment->external_reference]);
        } else {
            $return = "Not paid yet. Do not release your item.";
        }
    }
}
