<?php

namespace MultiNotif\Ajax;

use MultiNotif\Domain\Logs\DeliveryLogRepository;
use MultiNotif\Messaging\Bale\BaleMessengerAdapter;

if (! defined('ABSPATH')) {
	exit;
}

class RetryFailedAction
{
	public function register(): void
	{
		add_action('wp_ajax_multi_notif_retry_failed', [$this, 'retryOne']);
		add_action('wp_ajax_multi_notif_retry_failed_bulk', [$this, 'retryBulk']);
	}

	public function retryOne(): void
	{
		if (! current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'Forbidden'], 403);
		}
		check_ajax_referer('multi_notif_admin_nonce', 'nonce');

		$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
		if ($id <= 0) {
			wp_send_json_error(['message' => 'Invalid ID'], 400);
		}

		$repo = new DeliveryLogRepository();
		$row  = $repo->find($id);

		if (! $row) {
			wp_send_json_error(['message' => 'Log not found'], 404);
		}

		$res = $this->retryRow($row, $repo);

		if ($res['ok']) {
			wp_send_json_success([
				'id'      => $id,
				'status'  => 'sent',
				'message' => 'Retried successfully',
			]);
		}

		wp_send_json_error([
			'id'      => $id,
			'status'  => 'failed',
			'message' => $res['message'] ?: 'Retry failed',
		], 500);
	}

	public function retryBulk(): void
	{
		if (! current_user_can('manage_options')) {
			wp_send_json_error(['message' => 'Forbidden'], 403);
		}
		check_ajax_referer('multi_notif_admin_nonce', 'nonce');

		$limit = isset($_POST['limit']) ? (int) $_POST['limit'] : 50;
		$limit = max(1, min(200, $limit));

		$repo   = new DeliveryLogRepository();
		$failed = $repo->getFailed($limit);

		$ok = 0;
		$ko = 0;
		$items = [];

		foreach ($failed as $row) {
			$res = $this->retryRow($row, $repo);

			if ($res['ok']) {
				$ok++;
			} else {
				$ko++;
			}

			$items[] = [
				'id'      => (int) ($row['id'] ?? 0),
				'ok'      => (bool) $res['ok'],
				'message' => (string) ($res['message'] ?? ''),
			];
		}

		wp_send_json_success([
			'retried_ok'     => $ok,
			'retried_failed' => $ko,
			'total'          => count($failed),
			'items'          => $items,
		]);
	}

	/**
	 * @return array{ok:bool,message:string}
	 */
	private function retryRow(array $row, DeliveryLogRepository $repo): array
	{
		$id          = (int) ($row['id'] ?? 0);
		$destination = (string) ($row['destination'] ?? '');

		if ($id <= 0 || $destination === '') {
			return ['ok' => false, 'message' => 'Invalid row data'];
		}

		$payload = [];
		if (! empty($row['payload'])) {
			$decoded = json_decode((string) $row['payload'], true);
			if (is_array($decoded)) {
				$payload = $decoded;
			}
		}

		$text = isset($payload['text']) ? (string) $payload['text'] : '';
		if ($text === '') {
			$ctx  = (string) ($row['context'] ?? 'generic');
			$ref  = (string) ($row['reference_id'] ?? '');
			$text = sprintf('🔁 Retry ارسال ناموفق | context: %s | ref: %s', $ctx, $ref);
		}

		$repo->incrementRetry($id);

		$adapter = new BaleMessengerAdapter();
		$send    = $adapter->sendText($destination, $text);

		if ($send['ok']) {
			$repo->updateStatus($id, 'sent', $send['response'], '', '');
			return ['ok' => true, 'message' => 'sent'];
		}

		$msg = (string) ($send['error'] ?? 'Unknown retry error');
		$repo->updateStatus($id, 'failed', $send['response'] ?? [], 'provider_error', $msg);

		return ['ok' => false, 'message' => $msg];
	}
}
