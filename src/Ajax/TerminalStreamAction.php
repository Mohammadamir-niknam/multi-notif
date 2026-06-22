<?php

namespace MultiNotif\Ajax;

use MultiNotif\Domain\Logs\DeliveryLogRepository;

if (! defined('ABSPATH')) {
	exit;
}

class TerminalStreamAction
{
	public function register(): void
	{
		add_action('wp_ajax_multi_notif_terminal_stream', [$this, 'handle']);
	}

	public function handle(): void
	{
		if (! current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'Forbidden'], 403);
		}

		check_ajax_referer('multi_notif_admin_nonce', 'nonce');

		$status = isset($_POST['status']) ? sanitize_text_field((string) $_POST['status']) : '';
		$limit  = isset($_POST['limit']) ? (int) $_POST['limit'] : 50;
		$limit  = max(1, min(300, $limit));

		$repo = new DeliveryLogRepository();
		$rows = $repo->tail($limit, $status);

		// normalize payload for terminal view
		$out = array_map(static function (array $r): array {
			return [
				'id'           => (int) ($r['id'] ?? 0),
				'context'      => (string) ($r['context'] ?? ''),
				'reference_id' => (string) ($r['reference_id'] ?? ''),
				'destination'  => (string) ($r['destination'] ?? ''),
				'provider'     => (string) ($r['provider'] ?? ''),
				'status'       => (string) ($r['status'] ?? ''),
				'retry_count'  => (int) ($r['retry_count'] ?? 0),
				'error_message'=> (string) ($r['error_message'] ?? ''),
				'created_at'   => (string) ($r['created_at'] ?? ''),
				'updated_at'   => (string) ($r['updated_at'] ?? ''),
			];
		}, $rows);

		wp_send_json_success([
			'rows'  => $out,
			'total' => count($out),
		]);
	}
}
    