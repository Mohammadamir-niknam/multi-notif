<?php

namespace MultiNotif\Ajax;

use MultiNotif\Messaging\Bale\BaleClient;
use MultiNotif\Domain\Logs\LogRepository;

if (! defined('ABSPATH')) {
	exit;
}

class CheckTokenAction
{
	public function register(): void
	{
		add_action('wp_ajax_multi_notif_check_token', [$this, 'handle']);
	}

	public function handle(): void
	{
		if (! current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'forbidden'], 403);
		}
		check_ajax_referer('multi_notif_admin_nonce', 'nonce');

		$token = sanitize_text_field((string) ($_POST['token'] ?? ''));
		if ($token === '') {
			wp_send_json_error(['message' => 'Token is required']);
		}

		$client = new BaleClient();
		$res = $client->request($token, 'getMe', []);

		$log = new LogRepository();
		$log->add($res['ok'] ? 'info' : 'error', 'ajax_check_token', 'Token check executed', ['response' => $res]);

		if (! empty($res['ok'])) {
			wp_send_json_success(['message' => 'Connection OK', 'response' => $res]);
		}

		wp_send_json_error(['message' => 'Connection failed', 'response' => $res]);
	}
}
