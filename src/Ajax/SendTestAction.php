<?php

namespace MultiNotif\Ajax;

use MultiNotif\Messaging\Bale\BaleMessenger;
use MultiNotif\Domain\Logs\LogRepository;

if (! defined('ABSPATH')) {
	exit;
}

class SendTestAction
{
	public function register(): void
	{
		add_action('wp_ajax_multi_notif_send_test', [$this, 'handle']);
	}

	public function handle(): void
	{
		if (! current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'forbidden'], 403);
		}
		check_ajax_referer('multi_notif_admin_nonce', 'nonce');

		$token = sanitize_text_field((string) ($_POST['token'] ?? ''));
		$chat_id = sanitize_text_field((string) ($_POST['chat_id'] ?? ''));
		$text = sanitize_textarea_field((string) ($_POST['text'] ?? '✅ تست از Multi-Notif'));

		if ($token === '' || $chat_id === '') {
			wp_send_json_error(['message' => 'token/chat_id required']);
		}

		$messenger = new BaleMessenger();
		$res = $messenger->sendMessage($token, $chat_id, $text);

		$log = new LogRepository();
		$log->add(! empty($res['ok']) ? 'info' : 'error', 'ajax_send_test', 'Test message attempted', [
			'chat_id' => $chat_id,
			'response' => $res,
		]);

		if (! empty($res['ok'])) {
			wp_send_json_success(['message' => 'sent', 'response' => $res]);
		}

		wp_send_json_error(['message' => 'failed', 'response' => $res]);
	}
}
