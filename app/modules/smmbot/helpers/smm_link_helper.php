<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SMM BOT — Validação de link por rede.
 *
 * smm_validate_link($network_id, $link) retorna:
 *   array('status' => 'valid'|'invalid'|'unknown'|'private',
 *         'message' => '...', 'link' => '<link normalizado>')
 *
 * - Instagram (rede 1): reutiliza a verificação live extraída de
 *   checkout.php::verify_instagram_link() — mesma lógica, mesmas
 *   mensagens. 'unknown' NUNCA bloqueia (Instagram bloqueia IP de
 *   datacenter); 'private' bloqueia (perfil privado não recebe).
 * - Demais redes: validação de formato/host + aviso de perfil público.
 *   O site também não verifica essas redes — limitação documentada.
 *
 * O checkout do site delega verify_instagram_link() para
 * smm_verify_instagram_link() — sem mudança de comportamento.
 */

if (!function_exists('smm_link_hosts')) {
    function smm_link_hosts()
    {
        return array(
            1 => array('instagram.com', 'www.instagram.com'),
            2 => array('tiktok.com', 'www.tiktok.com', 'vm.tiktok.com'),
            3 => array('twitch.tv', 'www.twitch.tv'),
            4 => array('youtube.com', 'www.youtube.com', 'youtu.be'),
            5 => array('kwai.com', 'www.kwai.com', 'kwai.video'),
            6 => array('facebook.com', 'www.facebook.com', 'fb.watch', 'fb.com'),
        );
    }
}

if (!function_exists('smm_network_names')) {
    function smm_network_names()
    {
        return array(
            1 => 'Instagram',
            2 => 'TikTok',
            3 => 'Twitch',
            4 => 'YouTube',
            5 => 'Kwai',
            6 => 'Facebook',
        );
    }
}

if (!function_exists('smm_normalize_link')) {
    function smm_normalize_link($link)
    {
        $link = trim((string)$link);
        if ($link !== '' && !preg_match('#^https?://#i', $link)) {
            $link = 'https://' . $link;
        }
        return $link;
    }
}

if (!function_exists('smm_verify_instagram_link')) {
    /**
     * Verificação live do Instagram — extraída de
     * checkout.php::verify_instagram_link(), sem alteração de lógica.
     * Retorna array('status' => 'valid'|'invalid'|'unknown'|'private',
     * 'message' => '...').
     */
    function smm_verify_instagram_link($link)
    {
        $link = smm_normalize_link($link);
        $host = strtolower((string)parse_url($link, PHP_URL_HOST));
        if (!in_array($host, array('instagram.com', 'www.instagram.com'))) {
            return array(
                "status"  => "invalid",
                "message" => "O link precisa ser do Instagram (instagram.com)."
            );
        }
        $path  = trim((string)parse_url($link, PHP_URL_PATH), '/');
        $parts = array_values(array_filter(explode('/', $path)));
        if (empty($parts)) {
            return array(
                "status"  => "invalid",
                "message" => "Cole o link do perfil ou da postagem."
            );
        }
        $post_kinds = array('p', 'reel', 'reels', 'tv');
        $is_post = in_array(strtolower($parts[0]), $post_kinds);
        if ($is_post) {
            if (empty($parts[1])) {
                return array(
                    "status"  => "invalid",
                    "message" => "O link da postagem está incompleto. Confira o link."
                );
            }
            $check_url = 'https://www.instagram.com/p/' . $parts[1] . '/';
        } else {
            $username = $parts[0];
            if (!preg_match('/^[A-Za-z0-9._]{1,30}$/', $username)
                || in_array(strtolower($username), array('explore','accounts','reels','stories','direct','p','tv','about','legal','developer','settings'))) {
                return array(
                    "status"  => "invalid",
                    "message" => "Não consegui identificar o perfil nesse link. Confira o @ ou o link."
                );
            }
            $check_url = 'https://www.instagram.com/' . $username . '/';
        }

        // Consulta o Instagram (curta). O Instagram bloqueia consultas de
        // servidor (IP de datacenter) e devolve uma página de erro genérica
        // sem os dados do perfil — por isso só afirmamos que existe quando
        // há evidência positiva no corpo da página. Sem ela, a resposta é
        // "unknown" (não foi possível verificar), nunca "invalid" sem certeza.
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL            => $check_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36',
            CURLOPT_HTTPHEADER     => array('Accept-Language: pt-BR,pt;q=0.9,en;q=0.8', 'Accept: text/html'),
        ));
        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false || $err !== '' || $http === 0) {
            return array(
                "status"  => "unknown",
                "message" => "Não foi possível verificar agora. Confira o link e tente de novo."
            );
        }
        // Página de "não disponível" explícita: não existe.
        if ($http === 404
            || stripos($body, "Sorry, this page isn't available") !== false
            || stripos($body, "Esta página não está disponível") !== false
            || stripos($body, "page isn't available") !== false) {
            return array(
                "status"  => "invalid",
                "message" => "Não encontrei esse perfil/postagem no Instagram. Confira o link."
            );
        }
        // Página de erro genérica do Instagram (bloqueio de servidor):
        // não dá para saber se existe ou não.
        if (stripos($body, 'httpErrorPage') !== false
            || stripos($body, 'PolarisErrorRoot') !== false
            || stripos($body, 'Log in to Instagram') !== false) {
            return array(
                "status"  => "unknown",
                "message" => "Não foi possível verificar agora. Confira o link e tente de novo."
            );
        }
        // Evidência positiva de existência (dados do perfil/post na página).
        if ($is_post) {
            $found = stripos($body, '"shortcode":"' . $parts[1] . '"') !== false
                || stripos($body, 'instagram.com/p/' . $parts[1] . '/') !== false
                || stripos($body, 'instagram.com/reel/' . $parts[1] . '/') !== false;
        } else {
            $found = stripos($body, '"username":"' . $username . '"') !== false
                || stripos($body, '(@' . $username . ')') !== false;
        }
        if (!$found) {
            return array(
                "status"  => "unknown",
                "message" => "Não foi possível verificar agora. Confira o link e tente de novo."
            );
        }
        // Perfil existe mas é privado: o pedido não seria entregue.
        if (stripos($body, 'This Account is Private') !== false
            || stripos($body, 'Esta conta é privada') !== false
            || stripos($body, 'is_private":true') !== false) {
            return array(
                "status"  => "private",
                "message" => "Perfil encontrado, mas está PRIVADO. Deixe o perfil público para receber o pedido."
            );
        }
        if ($is_post) {
            return array(
                "status"  => "valid",
                "message" => "Postagem encontrada! Confira se o perfil está público."
            );
        }
        return array(
            "status"  => "valid",
            "message" => "Perfil encontrado e público! Pode continuar."
        );
    }
}

if (!function_exists('smm_validate_link')) {
    /**
     * Valida o link do comprador para a rede escolhida.
     * Retorna array('status', 'message', 'link' normalizado).
     * 'unknown' (só no Instagram) NÃO bloqueia — o fluxo continua com aviso.
     */
    function smm_validate_link($network_id, $link)
    {
        $network_id = (int)$network_id;
        $link = smm_normalize_link($link);
        $hosts = smm_link_hosts();
        $names = smm_network_names();
        $network_name = isset($names[$network_id]) ? $names[$network_id] : 'a rede escolhida';

        if ($link === '') {
            return array('status' => 'invalid', 'message' => 'Cole o link do perfil ou da postagem.', 'link' => $link);
        }
        if (!isset($hosts[$network_id])) {
            return array('status' => 'invalid', 'message' => 'Rede inválida. Volte ao menu e comece novamente.', 'link' => $link);
        }

        $host = strtolower((string)parse_url($link, PHP_URL_HOST));
        if ($host === '' || !in_array($host, $hosts[$network_id])) {
            return array(
                'status'  => 'invalid',
                'message' => 'Esse link não parece ser do ' . $network_name . '. Confira o link.',
                'link'    => $link,
            );
        }
        $path = trim((string)parse_url($link, PHP_URL_PATH), '/');
        if ($path === '') {
            return array(
                'status'  => 'invalid',
                'message' => 'Cole o link do perfil ou da postagem.',
                'link'    => $link,
            );
        }

        // Instagram: verificação live (valid/invalid/unknown/private).
        if ($network_id === 1) {
            $check = smm_verify_instagram_link($link);
            $check['link'] = $link;
            return $check;
        }

        return array(
            'status'  => 'valid',
            'message' => 'Link OK! Confira se o perfil/vídeo está público.',
            'link'    => $link,
        );
    }
}
