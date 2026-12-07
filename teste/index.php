<?php

$url = 'https://gate.whapi.cloud/messages/text';
$token = 'mk7nVZmGhspLQ8vhc5Y4crJss9LPKnzK';
$data = [
    'typing_time' => 0,
    'to' => '559892191501',
    'body' => 'oi teste'
];

$headers = [
    'Accept: application/json',
    'Authorization: Bearer ' . $token,
    'Content-Type: application/json'
];

// Inicializa o cURL
$ch = curl_init($url);

// Configura as opções do cURL
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

// Executa a requisição
$response = curl_exec($ch);

// Checa por erros
if (curl_errno($ch)) {
    echo 'Erro:' . curl_error($ch);
} else {
    echo 'Resposta: ' . $response;
}

// Fecha o cURL
curl_close($ch);
