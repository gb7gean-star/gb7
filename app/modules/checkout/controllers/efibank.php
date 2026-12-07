<?php
defined("BASEPATH") or exit("No direct script access allowed");

class efibank extends MX_Controller
{
    public $tb_users;
    public $tb_transaction_logs;
    public $efibank;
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
        $this->payment_type = "efibank";
        $this->mode = get_option("payment_environment", "");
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
     * Get token API
     *
     */

    public function get_pix_token($config)
    {
        $autorizacao = base64_encode(
            $config["client_id"] . ":" . $config["client_secret"]
        );

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://pix.api.efipay.com.br/oauth/token", // Rota base, homologação ou produção
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => '{"grant_type": "client_credentials"}',
            CURLOPT_SSLCERT => $config["certificado"], // Caminho do certificado
            CURLOPT_SSLCERTPASSWD => "",
            CURLOPT_HTTPHEADER => ["Authorization: Basic $autorizacao","Content-Type: application/json", ],
        ]);

        $response = curl_exec($curl);
        curl_close($curl);
    	return json_decode($response, true);
    }

    /**
     *
     * Create PIX
     *
     */

    public function create_pix_charge($access_token, $token_type, $pix_data, $txid, $config)
    {
        // Crie o array com os dados, corrigindo o valor de "expiracao"
        $postData = [
            "calendario" => [
                "expiracao" => (int) $pix_data["expiracao"], // Certifique-se de que é um inteiro
            ],
            "valor" => [
                "original" => number_format($pix_data["valor"], 2, ".", ""),
            ],
            "chave" => $config["chave_pix"],
            "solicitacaoPagador" =>
                "Informe o número ou identificador do pedido.",
        ];

        // Converta o array para JSON
        $jsonData = json_encode($postData);

        // Inicializa o cURL
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://pix.api.efipay.com.br/v2/cob/" . $txid,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "PUT",
            CURLOPT_POSTFIELDS => $jsonData, // Passando o JSON gerado
            CURLOPT_SSLCERT => $config["certificado"], // Caminho do certificado
            CURLOPT_SSLCERTPASSWD => "",
            CURLOPT_HTTPHEADER => ["Authorization:  $token_type " . $access_token, "Content-Type: application/json",],
        ]);

        // Executa a requisição e fecha a conexão
        $response = curl_exec($curl);
        curl_close($curl);

        return $response;
    }

    /**
     *
     * Create PAYMENT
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
            "id, price, discount, name, quantity",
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
        $produto = $item->name;

        if (!empty($amount) && $amount > 0) {
            set_session("order_details", $order_details);

            // Configurações do PIX
            $config = [
                "certificado"   =>  "./certificado_efibank.pem",
                "client_id"     =>  get_option("efibank_id_token", ""),
                "client_secret" =>  get_option("efibank_secret_token", ""),
                "chave_pix"     =>  get_option("efibank_pix_key", ""),
            ];

            // Obtendo o token de autorização
            $DataToken = $this->get_pix_token($config);
            $access_token      = $DataToken['access_token'];
            $token_type        = $DataToken['token_type'];

            if ($access_token) {
                // Gerando um TXID único para a transação (26 a 35 caracteres)
                $txid = substr(bin2hex(random_bytes(16)), 0, 26);

                $pix_data = [
                    "expiracao" => 3600,
                    "valor" => $amount,
                    "txtid" => $txid,
                ];

                // Criando a cobrança PIX
                $pix_response = $this->create_pix_charge($access_token, $token_type, $pix_data, $txid, $config);
                $pix_response_data = json_decode($pix_response, true);

                $webhook_response = $this->register_pix_webhook($access_token, $token_type, $config);
                // echo "Resposta WEBHOOK: " . json_encode($webhook_response);

                // Validação da resposta
                if (isset($pix_response_data["status"]) &&$pix_response_data["status"] === "ATIVA"
                ) {
                    if (isset($pix_response_data["pixCopiaECola"])) {
                        
                $user = $this->model->get("id, total_orders, total_spent", $this->tb_users,["email" => $email]);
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
                    "type" => sejaefi,
                    "transaction_id" => $txid,
                    "transaction_fee" => null,
                    "order_details" => $json_order_details,
                    "amount" => $amount,
                    "status" => 0,
                    "created" => NOW,
                ];

                $this->db->insert(  $this->tb_transaction_logs, $data_transaction);
                        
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
                        url: '/checkout/efibank/status/' + orderId,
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
                        echo "<img style='display: flex;justify-content: center;margin: auto;width: 200px;border-radius: 5px;'  src='https://quickchart.io/qr?text=" .
                            $pix_response_data["pixCopiaECola"] .
                            "'/>";
                        echo '<textarea id="pixPaymentCode" class="text-pix" readonly>' .
                            $pix_response_data["pixCopiaECola"] .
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
                    } else {
                        ms([
                            "status" => "error",
                            "message" =>
                                "Erro ao gerar o código PIX. Tente novamente.",
                        ]);
                        return;
                    }
                } else {
                    ms([
                        "status" => "error",
                        "message" =>
                            "Erro ao criar cobrança PIX. Verifique os detalhes.",
                    ]);
                    return;
                }
            } else {
                ms([
                    "status" => "error",
                    "message" =>
                        "Erro ao obter o token de autorização. Por favor, tente novamente mais tarde.",
                ]);
            }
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
     * Log Status PAYMENT
     *
     */

    public function status($ids)
    {
        $transaction = $this->model->get("*", $this->tb_transaction_logs, ["ids" => $ids,]);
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
    * Registre webhook API PIX
    *
    */
   
   public function register_pix_webhook($access_token,  $token_type, $config)
   {
    // Inicializa o cURL
    $curl = curl_init();

    // Configurações do cURL
    $webhook_url = cn("checkout/efibank/webhook");
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://pix.api.efipay.com.br/v2/webhook/' . $config["chave_pix"],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_SSLCERT => $config["certificado"],
        CURLOPT_POSTFIELDS =>'{"webhookUrl": "' . $webhook_url . '"}',
        CURLOPT_HTTPHEADER => ["Authorization: $token_type " . $access_token, 'x-skip-mtls-checking: true', "Content-Type: application/json",],
    ));

    // Executa a requisição e obtém a resposta
    $response = curl_exec($curl);

    // Fecha a conexão cURL
    curl_close($curl);

    // Retorna a resposta decodificada em um array associativo
    return json_decode($response, true);
}

    
     /**
     *
     * notify WEBHOOK
     *
     */
     
    function webhook()
    {
    $content = file_get_contents("php://input");
    $webhook_data = json_decode($content, true);

    //Payment approved
    if ($webhook_data && isset($webhook_data['pix'])) {
        foreach ($webhook_data['pix'] as $pix) {
         file_put_contents('pix_log.txt', $endToEndId, FILE_APPEND);
        $txid = $pix['txid'];
          //  $valor = $pix['valor'];
          //  $endToEndId = $pix['endToEndId'] ?? null;
          //  $horario = $pix['horario'] ?? null;
        $transaction = $this->model->get("*", $this->tb_transaction_logs, ["transaction_id" => $txid, "status" => 0,]);
         $user = $this->model->get("email,", $this->tb_users, ["id" => $transaction->uid,]);
        $order_details = json_decode($transaction->order_details);

        require_once "orders.php";
        $data_order = (object) ["transaction_id" => $txid,];
        $order = new orders();
        $order->save_order($data_order);
            
           
        }
    } else {
        http_response_code(400);
        echo "Nenhuma transação Pix encontrada na requisição.";
    }

    http_response_code(200);
}



    
}
