<?php
// Script TEMPORÁRIO para medir onde vão os ~70s da lista do fornecedor.
// REMOVER após o uso. Protegido por token na URL. Standalone (padrão do
// cron.php/warm_cache.php): não passa pelo MX_Controller (que bloqueia
// requisições sem sessão de admin). Não expõe a key do fornecedor.
require __DIR__ . '/app/config.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';
if ($token !== '2067fa346d383412b256f7ecb2f9ca0e') {
    http_response_code(404);
    exit('NOT_FOUND');
}

$t0 = microtime(true);
function lap($t0, $label, &$out) {
    $out[$label] = round(microtime(true) - $t0, 3);
}
$timings = array();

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
    lap($t0, 'pdo_connect', $timings);

    // 1) Leitura do cache no banco
    $t1 = microtime(true);
    $row = $conn->query("SELECT value FROM general_options WHERE name = 'api_services_cache_3' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    lap($t1, 'cache_select', $timings);
    $raw_len = strlen($row['value']);

    // 2) json_decode do cache
    $t1 = microtime(true);
    $cached = json_decode($row['value']);
    lap($t1, 'json_decode', $timings);
    $services = $cached->services;
    $n = count($services);

    // Modo json: mede o caminho do novo endpoint JSON (compacto, sem HTML)
    if (isset($_GET['mode']) && $_GET['mode'] === 'json') {
        $t1 = microtime(true);
        $out = array();
        foreach ($services as $row) {
            $out[] = array(
                "service"  => isset($row->service) ? (string)$row->service : "",
                "name"     => isset($row->name) ? (string)$row->name : "",
                "category" => isset($row->category) ? (string)$row->category : "",
                "rate"     => isset($row->rate) ? (string)$row->rate : "",
                "min"      => isset($row->min) ? (string)$row->min : "",
                "max"      => isset($row->max) ? (string)$row->max : "",
                "type"     => isset($row->type) ? strtolower((string)$row->type) : "default",
            );
        }
        $json = json_encode(array(
            "status" => "success", "total" => count($out), "api_id" => 3,
            "from_cache" => true, "cache_updated_at" => (int)$cached->updated_at,
            "refresh_result" => "", "services" => $out,
        ));
        lap($t1, 'json_build_encode', $timings);
        lap($t0, 'total_server', $timings);
        header('Content-Type: application/json');
        echo json_encode(array(
            'timings' => $timings, 'services' => $n,
            'json_bytes' => strlen($json), 'json_kb' => round(strlen($json) / 1024, 1),
        ));
        exit;
    }

    // 3) Render da view real (ajax/get_services_list.php) com stubs dos
    // helpers do CI. Mede o custo de renderizar as 2.359 linhas.
    if (!function_exists('lang')) { function lang($k) { return $k; } }
    if (!function_exists('cn')) { function cn($p) { return '/' . $p; } }
    if (!function_exists('get_role')) { function get_role($r) { return true; } }
    if (!function_exists('get_option')) { function get_option($k, $v = "") { return $v; } }
    if (!function_exists('segment')) { function segment($n) { return ''; } }
    if (!function_exists('currency_format')) { function currency_format($v, $d = 2) { return number_format((float)$v, $d, '.', ''); } }
    if (!function_exists('truncate_string')) {
        function truncate_string($string = "", $max_length = 50, $ellipsis = "...", $trim = true) {
            $max_length = (int)$max_length;
            if ($max_length < 1) { $max_length = 50; }
            if (!is_string($string)) { $string = ""; }
            if ($trim) { $string = trim($string); }
            if (!is_string($ellipsis)) { $ellipsis = "..."; }
            $string_length = mb_strlen($string);
            $ellipsis_length = mb_strlen($ellipsis);
            if ($string_length > $max_length) {
                if ($ellipsis_length >= $max_length) {
                    $string = mb_substr($ellipsis, 0, $max_length);
                } else {
                    $string = mb_substr($string, 0, $max_length - $ellipsis_length) . $ellipsis;
                }
            }
            return $string;
        }
    }
    if (!defined('BASE')) define('BASE', 'https://segueinstaa.onrender.com/');

    $api_id = 3;
    $api_ids = '569553ca79b009c857d1a9f062aa1dbc';
    $module = 'provider';
    $columns = array(
        "service_id" => "service_id", "name" => "Name", "category" => "Category",
        "price" => "rate_per_1000", "min_max" => "min__max_order", "type" => "Type",
    );
    $categories_by_social_network = array();
    $bulk_page = true;
    $from_cache = true;
    $cache_updated_at = (int)$cached->updated_at;
    $refresh_result = '';

    $t1 = microtime(true);
    ob_start();
    include __DIR__ . '/app/modules/provider/views/ajax/get_services_list.php';
    $html = ob_get_clean();
    lap($t1, 'view_render', $timings);
    $html_len = strlen($html);
    lap($t0, 'total_server', $timings);

    header('Content-Type: application/json');
    echo json_encode(array(
        'timings' => $timings,
        'services' => $n,
        'cache_raw_bytes' => $raw_len,
        'html_bytes' => $html_len,
        'html_kb' => round($html_len / 1024, 1),
        'php' => PHP_VERSION,
    ));
} catch (Exception $e) {
    http_response_code(500);
    echo 'ERROR ' . $e->getMessage();
}
