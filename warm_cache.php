<?php
// Script TEMPORÁRIO (one-time) para aquecer o cache da lista do fornecedor
// no servidor (a VM não alcança a API do fornecedor). REMOVER após o uso.
// Protegido por token na URL. Standalone (mesmo padrão do cron.php): não
// passa pelo MX_Controller, que redireciona requisições sem sessão de
// admin para a home. Não expõe a key do fornecedor (lida do banco).

require __DIR__ . '/app/config.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';
if ($token !== '866b9ad04966d91fff6fa4eeb3566470') {
    http_response_code(404);
    exit('NOT_FOUND');
}

try {
    $conn = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/certs/ca-certificates.crt',
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
        ]
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $conn->prepare("SELECT id, url, `key` FROM api_providers WHERE id = 3 AND status = 1 LIMIT 1");
    $stmt->execute();
    $api = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$api) {
        exit('NO_PROVIDER');
    }

    $post = 'key=' . urlencode($api['key']) . '&action=services';
    $ch = curl_init($api['url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/4.0 (compatible; MSIE 5.01; Windows NT 5.0)');
    curl_setopt($ch, CURLOPT_TIMEOUT, 180);
    $result = curl_exec($ch);
    if (curl_errno($ch) != 0 && empty($result)) {
        exit('API_FAIL curl: ' . curl_error($ch));
    }
    curl_close($ch);

    $services = json_decode($result);
    if (empty($services) || !is_array($services)) {
        exit('API_FAIL bad json');
    }

    $cache = json_encode(array(
        'updated_at' => time(),
        'services'   => $services,
    ));
    $name = 'api_services_cache_3';

    // general_options.id é PK sem auto_increment: id explícito = MAX(id)+1
    $row = $conn->query("SELECT id FROM general_options WHERE name = '" . $name . "' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $stmt = $conn->prepare("UPDATE general_options SET value = :v WHERE id = :id");
        $stmt->execute([':v' => $cache, ':id' => $row['id']]);
    } else {
        $next = (int)$conn->query("SELECT COALESCE(MAX(id),0)+1 FROM general_options")->fetchColumn();
        $stmt = $conn->prepare("INSERT INTO general_options (id, name, value) VALUES (:id, :name, :value)");
        $stmt->execute([':id' => $next, ':name' => $name, ':value' => $cache]);
    }
    echo 'OK ' . count($services) . ' services cached';
} catch (Exception $e) {
    http_response_code(500);
    echo 'ERROR ' . $e->getMessage();
}
