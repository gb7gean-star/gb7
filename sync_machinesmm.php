<?php
/**
 * Sincronizacao unica dos servicos do Machine SMM (api_providers id 3).
 *
 * USO UNICO: GET /sync_machinesmm.php?token=... (token abaixo).
 * Busca a lista de servicos na API do fornecedor (o servidor da Render
 * alcanca a API; a VM nao consegue), apaga TODOS os servicos atuais e
 * reinsere os de Instagram e TikTok, cada um na categoria certa, com
 * preco = 2x a rate do fornecedor (lucro de 100%).
 *
 * APAGAR ESTE ARQUIVO (e o token) logo apos o uso. Nao commitar a key:
 * ela e lida do banco, nunca impressa.
 */
set_time_limit(600);
ignore_user_abort(true);
header('Content-Type: application/json; charset=utf-8');

define('SYNC_TOKEN', '5326ffce057e1a4c3ae28fb9e530ff6b');

if (!isset($_GET['token']) || !hash_equals(SYNC_TOKEN, (string)$_GET['token'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'token invalido']);
    exit;
}

require __DIR__ . '/app/config.php';

function out($arr) { echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; }

try {
    $conn = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/certs/ca-certificates.crt',
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
        ]
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fornecedor Machine smm (id 3). A key fica so em memoria.
    $stmt = $conn->prepare("SELECT url, `key` FROM api_providers WHERE id = 3 AND status = 1");
    $stmt->execute();
    $provider = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$provider || empty($provider['url']) || empty($provider['key'])) {
        out(['status' => 'error', 'message' => 'fornecedor 3 nao encontrado ou sem key/url']);
    }

    // Busca a lista de servicos na API do fornecedor.
    $ch = curl_init($provider['url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['key' => $provider['key'], 'action' => 'services']));
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_TIMEOUT, 300);
    curl_setopt($ch, CURLOPT_USERAGENT, 'LucasShop-sync/1.0');
    $raw = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false || $raw === '' || $httpCode !== 200) {
        out(['status' => 'error', 'message' => 'falha ao buscar lista no fornecedor', 'http' => $httpCode, 'curl_error' => $curlErr]);
    }
    $list = json_decode($raw, true);
    if (!is_array($list)) {
        out(['status' => 'error', 'message' => 'resposta da API nao e uma lista de servicos']);
    }

    // Categorias existentes do site (id => [sncate_id, name]).
    $cats = [];
    foreach ($conn->query("SELECT id, sncate_id, name FROM categories")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $cats[(int)$c['id']] = $c;
    }

    // Mapeamento por palavras-chave (rede + tipo -> categoria do site).
    // Instagram (sncate_id 1): 13 seguidores, 14 curtidas, 16 reels, 23 comentarios, 24 story.
    // TikTok  (sncate_id 2): 25 visualizacoes, 26 seguidores, 27 curtidas.
    $map = [
        ['net' => 1, 'need' => ['seguidor', 'follower'], 'cate' => 13],
        ['net' => 1, 'need' => ['curtida', 'like'],      'cate' => 14],
        ['net' => 1, 'need' => ['reel'],                 'cate' => 16],
        ['net' => 1, 'need' => ['coment', 'comment'],    'cate' => 23],
        ['net' => 1, 'need' => ['story', 'stories'],     'cate' => 24],
        ['net' => 2, 'need' => ['visual', 'view'],       'cate' => 25],
        ['net' => 2, 'need' => ['seguidor', 'follower'], 'cate' => 26],
        ['net' => 2, 'need' => ['curtida', 'like'],      'cate' => 27],
    ];

    $createdCats = []; // chave "rede|categoria_fornecedor" => id da categoria criada

    $classify = function ($svc) use ($conn, &$cats, &$createdCats, $map) {
        $text = mb_strtolower(($svc['category'] ?? '') . ' ' . ($svc['name'] ?? ''), 'UTF-8');
        $isIg = (strpos($text, 'instagram') !== false);
        $isTt = (strpos($text, 'tiktok') !== false) || (strpos($text, 'tik tok') !== false);
        if ($isIg && !$isTt) $net = 1;
        elseif ($isTt && !$isIg) $net = 2;
        else return null; // outra rede ou ambigua: fora do escopo

        foreach ($map as $m) {
            if ($m['net'] !== $net) continue;
            foreach ($m['need'] as $kw) {
                if (strpos($text, $kw) !== false) return $m['cate'];
            }
        }
        // Tipo sem categoria no site: cria uma categoria nova na rede certa.
        $provCat = trim((string)($svc['category'] ?? 'Outros'));
        $key = $net . '|' . $provCat;
        if (isset($createdCats[$key])) return $createdCats[$key];
        $netName = ($net === 1) ? 'Instagram' : 'TikTok';
        $name = $netName . ' - ' . $provCat;
        if (mb_strlen($name, 'UTF-8') > 190) $name = mb_substr($name, 0, 190, 'UTF-8');
        $isFollower = (strpos($text, 'seguidor') !== false) || (strpos($text, 'follower') !== false);
        $reqField = $isFollower ? 'Link ou @ do Perfil ' : 'Link da Publicação';
        $maxId = (int)$conn->query("SELECT COALESCE(MAX(id), 0) FROM categories")->fetchColumn();
        $maxSort = (int)$conn->query("SELECT COALESCE(MAX(sort), 0) FROM categories WHERE sncate_id = $net")->fetchColumn();
        $now = date('Y-m-d H:i:s');
        $ins = $conn->prepare("INSERT INTO categories (id, ids, sncate_id, uid, name, `desc`, required_field, video_tutorial, sort, status, created, changed) VALUES (:id, :ids, :sn, 78, :name, '', :req, '', :sort, 1, :now, :now)");
        $ins->execute([':id' => $maxId + 1, ':ids' => md5(uniqid(mt_rand(), true)), ':sn' => $net, ':name' => $name, ':req' => $reqField, ':sort' => $maxSort + 1, ':now' => $now]);
        $cats[$maxId + 1] = ['sncate_id' => $net, 'name' => $name];
        $createdCats[$key] = $maxId + 1;
        return $maxId + 1;
    };

    // Classifica tudo ANTES de apagar qualquer coisa.
    $toInsert = [];
    $skipped = ['outra_rede' => 0, 'sem_rate' => 0];
    foreach ($list as $svc) {
        $rate = isset($svc['rate']) ? (float)$svc['rate'] : 0.0;
        if ($rate <= 0) { $skipped['sem_rate']++; continue; }
        $cateId = $classify($svc);
        if ($cateId === null) { $skipped['outra_rede']++; continue; }
        $toInsert[] = ['svc' => $svc, 'cate' => $cateId, 'rate' => $rate];
    }
    if (empty($toInsert)) {
        out(['status' => 'error', 'message' => 'nenhum servico de Instagram/TikTok com rate valida na lista', 'total_lista' => count($list), 'skipped' => $skipped]);
    }

    // Apaga todos os servicos atuais e reinsere (transacao).
    $conn->beginTransaction();
    $deleted = (int)$conn->query("SELECT COUNT(*) FROM services")->fetchColumn();
    $conn->exec("DELETE FROM services");

    $byNet = [1 => 0, 2 => 0];
    $byCate = [];
    $examples = [];
    $insSvc = $conn->prepare("INSERT INTO services (id, ids, uid, cate_id, name, quantity, `desc`, price, original_price, discount, min, max, add_type, type, api_service_id, api_provider_id, status, changed, created) VALUES (:id, :ids, 78, :cate, :name, :qty, '', :price, :oprice, 0, :min, :max, 'api', :type, :asid, 3, 1, :now, :now)");
    foreach ($toInsert as $row) {
        $svc = $row['svc'];
        $rate = $row['rate'];
        $min = isset($svc['min']) ? (int)$svc['min'] : 1;
        $max = isset($svc['max']) ? (int)$svc['max'] : 1000000;
        if ($min < 1) $min = 1;
        if ($max < $min) $max = $min;
        $qty = 100;
        if ($qty < $min) $qty = $min;
        if ($qty > $max) $qty = $max;
        $price = round($rate * 2, 2);
        $type = strtolower(str_replace(' ', '_', (string)($svc['type'] ?? 'default')));
        if ($type === '') $type = 'default';
        $nextId = (int)$conn->query("SELECT COALESCE(MAX(id), 0) FROM services")->fetchColumn() + 1;
        $now = date('Y-m-d H:i:s');
        $insSvc->execute([
            ':id' => $nextId,
            ':ids' => md5(uniqid(mt_rand(), true)),
            ':cate' => $row['cate'],
            ':name' => (string)($svc['name'] ?? ('Servico ' . $svc['service'])),
            ':qty' => (string)$qty,
            ':price' => $price,
            ':oprice' => $rate,
            ':min' => $min,
            ':max' => $max,
            ':type' => $type,
            ':asid' => (string)$svc['service'],
            ':now' => $now,
        ]);
        $net = (int)$cats[$row['cate']]['sncate_id'];
        $byNet[$net]++;
        $byCate[$row['cate']] = ($byCate[$row['cate']] ?? 0) + 1;
        if (count($examples) < 3) {
            $examples[] = ['name' => (string)$svc['name'], 'cate_id' => $row['cate'], 'rate' => $rate, 'price' => $price, 'api_service_id' => (string)$svc['service']];
        }
    }
    $conn->commit();

    $createdList = [];
    foreach ($createdCats as $k => $id) {
        [$net, $provCat] = explode('|', $k, 2);
        $createdList[] = ['id' => $id, 'rede' => ($net == 1 ? 'Instagram' : 'TikTok'), 'nome' => $cats[$id]['name'], 'categoria_fornecedor' => $provCat];
    }
    $byCateNamed = [];
    foreach ($byCate as $cid => $n) {
        $byCateNamed[] = ['cate_id' => $cid, 'nome' => $cats[$cid]['name'], 'rede' => ($cats[$cid]['sncate_id'] == 1 ? 'Instagram' : 'TikTok'), 'qtd' => $n];
    }

    out([
        'status' => 'ok',
        'total_lista_fornecedor' => count($list),
        'apagados' => $deleted,
        'inseridos' => count($toInsert),
        'por_rede' => ['instagram' => $byNet[1], 'tiktok' => $byNet[2]],
        'por_categoria' => $byCateNamed,
        'categorias_criadas' => $createdList,
        'ignorados' => $skipped,
        'exemplos' => $examples,
    ]);
} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) { $conn->rollBack(); }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'excecao: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
