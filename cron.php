<?php

// Inclui o arquivo de configuração
require __DIR__ . '/app/config.php';

class api
{
    public $api_url;
    public $api_key;

    public function api($api1, $api2)
    {
        $this->api_url = $api1;
        $this->api_key = $api2;
    }

    /** Add order */
    public function order($data)
    {
        $post = array_merge(['key' => $this->api_key, 'action' => 'add'], $data);
        return json_decode($this->connect($post));
    }

    /** Get order status  */
    public function status($order_id)
    {
        return json_decode(
            $this->connect([
                'key' => $this->api_key,
                'action' => 'status',
                'order' => $order_id
            ])
        );
    }

    private function connect($post)
    {
        $_post = [];
        if (is_array($post)) {
            foreach ($post as $name => $value) {
                $_post[] = $name . '=' . urlencode($value);
            }
        }

        $ch = curl_init($this->api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        if (is_array($post)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, join('&', $_post));
        }
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/4.0 (compatible; MSIE 5.01; Windows NT 5.0)');
        $result = curl_exec($ch);
        if (curl_errno($ch) != 0 && empty($result)) {
            $result = false;
        }
        curl_close($ch);
        return $result;
    }
}


try {
    // Criar conexão PDO usando as constantes definidas no config.php
    $conn = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/certs/ca-certificates.crt',
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
        ]
    );

    // Configurar PDO para exibir erros como exceções
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $conn->prepare("
    SELECT o.api_provider_id, o.api_service_id, o.link, o.quantity, o.id
    FROM orders o
    INNER JOIN general_transaction_logs gtl ON o.id = gtl.order_id
    WHERE o.pedidos = 0 AND gtl.status = 1
");

    $stmt->execute();
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    var_dump($pedidos);

    foreach ($pedidos as $pedido) {
        $fornecedore_id = $pedido['api_provider_id'];
        $smm_id = $pedido['api_service_id'];
        $link = $pedido['link'];
        $quantidade = $pedido['quantity'];
        $id = $pedido['id'];

        // Preparar e executar a consulta para buscar pedidos
        $stmt = $conn->prepare("SELECT * FROM api_providers");
        $stmt->execute();
        $fornecedore = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($fornecedore as $lista) {
            $api1 = $lista['url'];
            $api2 = $lista['key'];

            // Configura a API
            $apiInstance = new Api($api1, $api2);

            // Prepara os dados do pedido para enviar à API
            $orderData = [
                'service' => $smm_id,
                'link' => $link,
                'quantity' => $quantidade,
            ];

            // Envia o pedido para o fornecedor via API
            try {
                $resultAddOrder = $apiInstance->order($orderData);

                // Verifica se a resposta contém a propriedade 'order'
                if (isset($resultAddOrder->order)) {
                    $order = $resultAddOrder->order;


                    $stmt = $conn->prepare("UPDATE orders SET pedidos = :pedidos,order_smm = :order_smm WHERE id = :id");

                    $pedidos = 1;
                    $stmt->bindParam(':pedidos', $pedidos, PDO::PARAM_INT);
                    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                    $stmt->bindParam(':order_smm', $order, PDO::PARAM_INT);

                    $stmt->execute();
                } else {
                    // Log de erro para facilitar o debug
                    error_log("Erro ao processar pedido (ID: $id). Resposta da API não contém 'order'.");
                    continue;
                }
            } catch (Exception $e) {
                // Log de exceção para rastreamento de erro
                error_log("Erro na API para pedido ID: $id. Erro: " . $e->getMessage());
                continue;
            }
        }
    }


    // Configurar PDO para exibir erros como exceções
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Preparar e executar a consulta para buscar pedidos
    $stmt = $conn->prepare("SELECT api_provider_id, order_smm,id FROM orders WHERE status NOT IN ('completed', 'canceled')");
    $stmt->execute();
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Itera sobre os pedidos
    foreach ($pedidos as $pedido) {
        $fornecedor_id = $pedido['api_provider_id'];
        $order = $pedido['order_smm'];
        $id = $pedido['id'];

        // Recupera as informações do fornecedor
        $stmt = $conn->prepare("SELECT * FROM api_providers WHERE id = :id");
        $stmt->bindParam(':id', $fornecedor_id, PDO::PARAM_INT);
        $stmt->execute();
        $fornecedor = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fornecedor) {
            // Criando a instância da classe Api
            $api = new Api($fornecedor['url'], $fornecedor['key']);

            // Recuperando o status do pedido
            $status = $api->status($order);

            // Exibindo o status
            if ($status && isset($status->status)) {
                if (is_object($status) && isset($status->status)) {
                    $stmt = $conn->prepare("UPDATE orders SET status = :status WHERE order_smm = :order_smm AND id = :id");
                    $stmt->bindParam(':status', $status->status);
                    $stmt->bindParam(':order_smm', $order);
                    $stmt->bindParam(':id', $id);
                    $stmt->execute();
                }
            } else {
                //echo "Status não encontrado para o pedido {$order}.\n";
            }
        } else {
            //echo "Fornecedor não encontrado para o pedido {$order}.\n";
        }
    }
} catch (PDOException $e) {
    //echo "Erro de conexão: " . $e->getMessage();
}

// VIP BOT: aproveita este cron de 1 minuto (cron-job.org) para a
// fila automática postar no horário e os vencidos serem removidos,
// mesmo sem ninguém falando com os bots. A chamada é só um gatilho:
// quem decide postar é o /cron/vipbot (intervalo + reserva de
// horário evitam postagem duplicada). Falha aqui nunca quebra o
// cron de pedidos acima.
try {
    $vip_ch = curl_init('https://segueinstaa.onrender.com/cron/vipbot');
    curl_setopt($vip_ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($vip_ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($vip_ch, CURLOPT_TIMEOUT, 20);
    curl_exec($vip_ch);
    curl_close($vip_ch);
} catch (Throwable $vip_e) {
    error_log('VIPBOT cron trigger: ' . $vip_e->getMessage());
}
