<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Notificação do admin no Telegram (Bot API, app grátis).
 *
 * Configuração (general_options, vazias por padrão):
 *   telegram_bot_token — token do bot, criado com o @BotFather
 *   telegram_chat_id   — chat ID do Gean (para onde vão as mensagens)
 *
 * A falha de notificação NUNCA pode quebrar o pedido ou o pagamento:
 * se token/chat_id não estiverem configurados, ou se o envio falhar
 * (Telegram fora, token inválido, timeout), a função só retorna false
 * e registra o erro no log. Sem exceção, sem travar o fluxo.
 */

if (!function_exists('telegram_notify')) {
	function telegram_notify($message){
		if (empty($message)) {
			return false;
		}

		// Supressão em testes: o controlador de teste define
		// $GLOBALS['tg_notify_suppressed'] = true antes de chamar
		// save_order(), para nenhum teste chegar ao Telegram do Gean.
		// Fora de testes essa global nunca existe: envio normal.
		if (!empty($GLOBALS['tg_notify_suppressed'])) {
			return false;
		}

		$token   = trim((string)get_option('telegram_bot_token', ''));
		$chat_id = trim((string)get_option('telegram_chat_id', ''));

		// Sem configuração, não tenta enviar nada.
		if ($token === '' || $chat_id === '') {
			return false;
		}

		$url = 'https://api.telegram.org/bot' . $token . '/sendMessage';

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
			'chat_id' => $chat_id,
			'text'    => $message,
		)));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
		curl_setopt($ch, CURLOPT_TIMEOUT, 5);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
		$result    = curl_exec($ch);
		$http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($result === false || $http_code !== 200) {
			// Nunca registra o token no log.
			log_message('error', 'telegram_notify: falha ao enviar mensagem (HTTP ' . $http_code . ')');
			return false;
		}

		return true;
	}
}
