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
            "id, price, discount, name, quantity, cate_id, min, max",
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
        $amount = service_final_price($item->price, $item->discount);
        // Quantidade personalizada: o total é recalculado no servidor a
        // partir do serviço-base do grupo; o preço do pacote fixo não é
        // usado. Se a quantidade for inválida, nenhum Pix é gerado.
        $custom_quantity = isset($order_details["custom_quantity"]) ? $order_details["custom_quantity"] : null;
        if ($custom_quantity !== null && trim((string)$custom_quantity) !== '') {
            $group_services = $this->model->fetch("id, price, discount, quantity, min, max", $this->tb_services, ['cate_id' => $item->cate_id, 'status' => 1]);
            $base_service = $item;
            if (!empty($group_services)) {
                foreach ($group_services as $svc) {
                    if ((int)$svc->quantity > 0 && (int)$svc->quantity < (int)$base_service->quantity) {
                        $base_service = $svc;
                    }
                }
            }
            $custom_check = validate_custom_quantity($base_service, $group_services, $custom_quantity);
            if (!$custom_check['valid']) {
                return false;
            }
            $custom_quantity = $custom_check['quantity'];
            $amount = $custom_check['total'];
            $description = "Order " . $item->name . " (" . $custom_quantity . ") - ServiceID #" . $item->id . " - " . $email;
        }
        // Cupom de desconto: revalidado no servidor aqui também — o total
        // que veio do navegador nunca é confiado.
        $coupon_code     = isset($order_details["coupon_code"]) ? strtoupper(trim((string)$order_details["coupon_code"])) : "";
        $coupon_discount = 0;
        if ($coupon_code !== "") {
            $coupon_check = validate_coupon($coupon_code, $amount);
            if (!$coupon_check["valid"]) {
                ms([
                    "status"  => "error",
                    "message" => $coupon_check["message"] . " Remova o cupom e tente novamente.",
                ]);
            }
            $coupon_discount = $coupon_check["discount"];
            $amount = $coupon_check["final"];
        }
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

            // Notificação no Telegram: Pix gerado (aguardando pagamento).
            // telegram_notify() retorna false em silêncio sem token/chat ID
            // e nunca quebra o checkout se o Telegram falhar.
            telegram_notify("🧾 Pix gerado — R$ " . number_format((float)$amount, 2, ',', '.') . " — " . $produto . " — cliente " . $email . " (aguardando pagamento)");

            $user = $this->model->get(
                "id, total_orders, total_spent",
                $this->tb_users,
                ["email" => $email]
            );

            if (empty($user)) {
                // general_users.id não tem auto_increment: usar MAX(id)+1
                $max_user_row = $this->db->select("MAX(id) as max_id")->from($this->tb_users)->get()->row();
                $next_user_id = (!empty($max_user_row) && $max_user_row->max_id !== null) ? ((int)$max_user_row->max_id + 1) : 1;
                $data_user = [
                    "id" => $next_user_id,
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
                $user_id = $next_user_id;
            } else {
                $user_id = $user->id;
            }

            // Afiliado desta compra (cookie ?ref=): vai no order_details
            // e a comissão é creditada no save_order, quando o pagamento
            // for aprovado. Self-referral já é bloqueado no helper.
            $affiliate_id = affiliate_resolve_for_buyer($email, $user_id);
            $product_details = ["item_ids" => $item_ids, "link" => $link, "coupon_code" => $coupon_code, "coupon_discount" => $coupon_discount, "custom_quantity" => $custom_quantity, "affiliate_id" => $affiliate_id];
            $json_order_details = json_encode($product_details);

            $idsgenerated = ids();

            // general_transaction_logs.id não tem auto_increment: sem id
            // explícito o insert vira id 0 e o segundo pagamento falha com
            // chave duplicada (o QR aparecia, mas nada era salvo no banco).
            $max_tx_row = $this->db->select("MAX(id) as max_id")->from($this->tb_transaction_logs)->get()->row();
            $next_tx_id = (!empty($max_tx_row) && $max_tx_row->max_id !== null) ? ((int)$max_tx_row->max_id + 1) : 1;
            $data_transaction = [
                "id" => $next_tx_id,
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
        // Log da notificação bruta para depuração (GET + POST + corpo JSON)
        $raw_body = file_get_contents("php://input");
        $conteudo = http_build_query($_POST) . "\n\n" . http_build_query($_GET) . "\n\n" . $raw_body;
        $this->log_pix($conteudo);

        $topic = isset($_GET["topic"]) ? $_GET["topic"] : "";
        $payment_id = isset($_GET["id"]) ? $_GET["id"] : "";

        // Webhooks novos do Mercado Pago chegam como JSON:
        // {"type":"payment","data":{"id":123}}
        if (($topic === "" || $payment_id === "") && $raw_body !== "") {
            $json_body = json_decode($raw_body);
            if (!empty($json_body->type) && !empty($json_body->data->id)) {
                $topic = $json_body->type;
                $payment_id = $json_body->data->id;
            }
        }

        if ($topic === "" || $payment_id === "") {
            echo "Notificação inválida.";
            return;
        }

        if ($topic !== "payment") {
            echo "Tópico ignorado: " . $topic;
            return;
        }

        $payment = $this->fetch_mp_payment($payment_id);
        if (empty($payment) || empty($payment->status)) {
            $this->log_pix("Pagamento não encontrado na API do MP: " . $payment_id);
            echo "Pagamento não encontrado.";
            return;
        }

        if ($payment->status !== "approved") {
            $this->log_pix("Pagamento {$payment_id} com status {$payment->status} — aguardando aprovação.");
            echo "Not paid yet. Do not release your item.";
            return;
        }

        $transaction = $this->model->get("*", $this->tb_transaction_logs, [
            "transaction_id" => $payment->external_reference,
            "status" => 0,
        ]);
        if (empty($transaction)) {
            $this->log_pix("Transação não encontrada ou já processada: " . $payment->external_reference);
            echo "Transação não encontrada ou já processada.";
            return;
        }

        require_once "orders.php";
        $data_order = (object) [
            "transaction_id" => $payment->external_reference,
        ];
        // SMM BOT: a transação carrega a origem no JSON de order_details.
        // O note aparece na lista de pedidos do admin (em vermelho) e
        // identifica o pedido como vindo do Telegram. Pedidos do site não
        // têm a flag — o fluxo deles não muda.
        $bot_details = !empty($transaction->order_details) ? json_decode($transaction->order_details) : null;
        $is_telegram_bot = !empty($bot_details) && isset($bot_details->source) && $bot_details->source === 'telegram_bot';
        if ($is_telegram_bot) {
            $bot_username = isset($bot_details->bot_username) && $bot_details->bot_username !== ''
                ? (string)$bot_details->bot_username
                : (isset($bot_details->bot_slug) ? (string)$bot_details->bot_slug : '');
            $buyer = isset($bot_details->telegram_username) && $bot_details->telegram_username !== ''
                ? '@' . $bot_details->telegram_username
                : 'tg ' . (isset($bot_details->telegram_user_id) ? $bot_details->telegram_user_id : '?');
            $data_order->order_note = '[BOT @' . $bot_username . '] ' . $buyer . ' (tg ' . (isset($bot_details->telegram_user_id) ? $bot_details->telegram_user_id : '?') . ')';
        }
        $order = new orders();
        if ($order->save_order($data_order)) {
            $this->log_pix("Pedido criado para o pagamento {$payment_id} (ref {$payment->external_reference}).");
            // Notificação de pagamento aprovado no Telegram do admin.
            // (O "Novo pedido" já foi enviado dentro de save_order().)
            // A transação agora tem order_id e status 1 — buscar sem o
            // filtro de status 0 usado antes do save_order.
            $transaction_done = $this->model->get("*", $this->tb_transaction_logs, [
                "transaction_id" => $payment->external_reference,
            ]);
            $approved_order_id = !empty($transaction_done->order_id) ? (int)$transaction_done->order_id : 0;
            $approved_amount = !empty($transaction_done->amount) ? $transaction_done->amount : (isset($payment->transaction_amount) ? $payment->transaction_amount : 0);
            telegram_notify("✅ Pagamento aprovado — pedido #" . $approved_order_id . " — R$ " . number_format((float)$approved_amount, 2, ',', '.'));
            // SMM BOT: avisa o comprador no Telegram e atualiza o ledger
            // (best-effort, nunca quebra o fluxo do site).
            if ($is_telegram_bot && $approved_order_id > 0) {
                try {
                    require_once APPPATH . 'modules/smmbot/libraries/Smmbot_flow.php';
                    $smm_flow = new Smmbot_flow();
                    $smm_flow->handle_payment_approved($payment->external_reference, $approved_order_id);
                } catch (Throwable $e) {
                    log_message('error', 'smmbot: falha no gancho de aprovação do cron(): ' . $e->getMessage());
                }
            }
            echo "OK";
        } else {
            $this->log_pix("Falha ao criar o pedido para o pagamento {$payment_id} (ref {$payment->external_reference}).");
            echo "Erro ao criar pedido.";
        }
    }

    /**
     * Reprocessar manualmente um pagamento aprovado (recuperação).
     * Uso, logado como admin: /checkout/mercadopago/reprocess?payment_id=192763622501
     */
    public function reprocess()
    {
        if (!get_role("admin")) {
            echo "Acesso negado.";
            return;
        }

        $payment_id = isset($_GET["payment_id"]) ? trim($_GET["payment_id"]) : "";
        if ($payment_id === "") {
            echo "Informe o payment_id: ?payment_id=...";
            return;
        }

        $payment = $this->fetch_mp_payment($payment_id);
        if (empty($payment) || empty($payment->status)) {
            echo "Pagamento não encontrado na API do Mercado Pago.";
            return;
        }

        if ($payment->status !== "approved") {
            echo "Pagamento com status '" . $payment->status . "' — ainda não aprovado.";
            return;
        }

        $transaction = $this->model->get("*", $this->tb_transaction_logs, [
            "transaction_id" => $payment->external_reference,
        ]);
        if (empty($transaction)) {
            echo "Transação não encontrada no banco para a referência " . $payment->external_reference . ".";
            return;
        }

        if ((int) $transaction->status === 1) {
            echo "Já processado. Pedido #" . $transaction->order_id . ".";
            return;
        }

        require_once "orders.php";
        $order = new orders();
        // SMM BOT: mesmo order_note do cron() (origem no pedido do admin).
        $data_order = (object) ["transaction_id" => $payment->external_reference];
        $bot_details = !empty($transaction->order_details) ? json_decode($transaction->order_details) : null;
        $is_telegram_bot = !empty($bot_details) && isset($bot_details->source) && $bot_details->source === 'telegram_bot';
        if ($is_telegram_bot) {
            $bot_username = isset($bot_details->bot_username) && $bot_details->bot_username !== ''
                ? (string)$bot_details->bot_username
                : (isset($bot_details->bot_slug) ? (string)$bot_details->bot_slug : '');
            $buyer = isset($bot_details->telegram_username) && $bot_details->telegram_username !== ''
                ? '@' . $bot_details->telegram_username
                : 'tg ' . (isset($bot_details->telegram_user_id) ? $bot_details->telegram_user_id : '?');
            $data_order->order_note = '[BOT @' . $bot_username . '] ' . $buyer . ' (tg ' . (isset($bot_details->telegram_user_id) ? $bot_details->telegram_user_id : '?') . ')';
        }
        if ($order->save_order($data_order)) {
            echo "OK — pedido criado para o pagamento " . $payment_id . ".";
            // SMM BOT: atualiza o ledger e avisa o comprador (idempotente).
            if ($is_telegram_bot) {
                try {
                    require_once APPPATH . 'modules/smmbot/libraries/Smmbot_flow.php';
                    $done = $this->model->get("*", $this->tb_transaction_logs, [
                        "transaction_id" => $payment->external_reference,
                    ]);
                    $smm_flow = new Smmbot_flow();
                    $smm_flow->handle_payment_approved($payment->external_reference, !empty($done->order_id) ? (int)$done->order_id : 0);
                } catch (Throwable $e) {
                    log_message('error', 'smmbot: falha no gancho de aprovação do reprocess(): ' . $e->getMessage());
                }
            }
        } else {
            echo "Falha ao criar o pedido (verifique se o serviço ainda existe e está ativo).";
        }
    }

    /**
     * Busca um pagamento na API do Mercado Pago: tenta o SDK e, se falhar,
     * usa cURL direto (mesmo padrão do create_payment).
     */
    private function fetch_mp_payment($payment_id)
    {
        try {
            require_once __DIR__ . "/vendor/autoload.php";
            MercadoPago\SDK::setAccessToken(
                get_option("mercadopago_access_token", "")
            );
            $payment = MercadoPago\Payment::find_by_id($payment_id);
            if (!empty($payment) && !empty($payment->id) && (string) $payment->id === (string) $payment_id && !empty($payment->status)) {
                return $payment;
            }
        } catch (Throwable $e) {
            $this->log_pix("SDK find_by_id falhou para {$payment_id}: " . $e->getMessage());
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://api.mercadopago.com/v1/payments/" . urlencode($payment_id),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . get_option("mercadopago_access_token", ""),
            ],
        ]);
        $response = curl_exec($curl);
        curl_close($curl);
        $payment = json_decode($response);
        // Validar o id: a resposta de erro do MP (404) também traz "status",
        // então só aceitar se for o pagamento pedido, com status de pagamento.
        if (
            !empty($payment) && is_object($payment)
            && isset($payment->id) && (string) $payment->id === (string) $payment_id
            && !empty($payment->status) && is_string($payment->status)
        ) {
            return $payment;
        }
        return null;
    }

    private function log_pix($message)
    {
        $fp = @fopen("log_pix.txt", "a");
        if ($fp) {
            fwrite($fp, date("Y-m-d H:i:s") . " " . $message . "\n");
            fclose($fp);
        }
    }
}
