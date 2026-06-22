<?php

namespace MultiNotif\Ajax;

use MultiNotif\Messaging\Bale\BaleClient;
use MultiNotif\Domain\Logs\LogRepository;

if (! defined('ABSPATH')) {
	exit;
}

class ScanChatAction
{
	public function register(): void
	{
		add_action('wp_ajax_multi_notif_scan_chat', [$this, 'handle']);
	}

	public function handle(): void
	{
		if (! current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'forbidden'], 403);
		}
		check_ajax_referer('multi_notif_admin_nonce', 'nonce');

		$token = sanitize_text_field((string) ($_POST['token'] ?? ''));
		if ($token === '') {
			wp_send_json_error(['message' => 'token required']);
		}

		$client = new BaleClient();
		$res = $client->request($token, 'getUpdates', []);

		$chat_ids = [];

		if (! empty($res['body']['result']) && is_array($res['body']['result'])) {
			foreach ($res['body']['result'] as $item) {
				$chat_id = $item['message']['chat']['id'] ?? null;
				if ($chat_id !== null) {
					$chat_ids[] = (string) $chat_id;
				}
			}
			$chat_ids = array_values(array_unique($chat_ids));
		}

		$log = new LogRepository();
		$log->add('info', 'ajax_scan_chat', 'Scan chat ids executed', [
			'count' => count($chat_ids),
		]);

		wp_send_json_success([
			'chat_ids' => $chat_ids,
			'response' => $res,
		]);
	}
}
