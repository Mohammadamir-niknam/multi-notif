<?php

namespace MultiNotif\Domain\Logs;

if (! defined('ABSPATH')) {
	exit;
}

class DeliveryLogRepository
{
	private string $table;

	public function __construct()
	{
		global $wpdb;
		$this->table = $wpdb->prefix . 'multi_notif_delivery_logs';
	}

	public static function createTable(): void
	{
		global $wpdb;

		$table = $wpdb->prefix . 'multi_notif_delivery_logs';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			context VARCHAR(80) NOT NULL DEFAULT 'generic',
			reference_id BIGINT UNSIGNED NULL,
			destination VARCHAR(191) NOT NULL,
			provider VARCHAR(40) NOT NULL DEFAULT 'bale',
			payload LONGTEXT NULL,
			response LONGTEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			error_code VARCHAR(80) NULL,
			error_message TEXT NULL,
			retry_count INT UNSIGNED NOT NULL DEFAULT 0,
			last_retry_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY idx_status (status),
			KEY idx_context_ref (context, reference_id),
			KEY idx_created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}

	public function add(array $data): int
	{
		global $wpdb;

		$now = current_time('mysql');

		$inserted = $wpdb->insert(
			$this->table,
			[
				'context'       => sanitize_text_field((string) ($data['context'] ?? 'generic')),
				'reference_id'  => isset($data['reference_id']) ? (int) $data['reference_id'] : null,
				'destination'   => sanitize_text_field((string) ($data['destination'] ?? '')),
				'provider'      => sanitize_text_field((string) ($data['provider'] ?? 'bale')),
				'payload'       => wp_json_encode($data['payload'] ?? [], JSON_UNESCAPED_UNICODE),
				'response'      => wp_json_encode($data['response'] ?? [], JSON_UNESCAPED_UNICODE),
				'status'        => sanitize_text_field((string) ($data['status'] ?? 'pending')),
				'error_code'    => sanitize_text_field((string) ($data['error_code'] ?? '')),
				'error_message' => isset($data['error_message']) ? wp_kses_post((string) $data['error_message']) : '',
				'retry_count'   => isset($data['retry_count']) ? (int) $data['retry_count'] : 0,
				'last_retry_at' => ! empty($data['last_retry_at']) ? sanitize_text_field((string) $data['last_retry_at']) : null,
				'created_at'    => $now,
				'updated_at'    => $now,
			],
			[
				'%s', // context
				'%d', // reference_id
				'%s', // destination
				'%s', // provider
				'%s', // payload
				'%s', // response
				'%s', // status
				'%s', // error_code
				'%s', // error_message
				'%d', // retry_count
				'%s', // last_retry_at
				'%s', // created_at
				'%s', // updated_at
			]
		);

		if (! $inserted) {
			return 0;
		}

		return (int) $wpdb->insert_id;
	}

	public function updateStatus(
		int $id,
		string $status,
		array $response = [],
		string $errorCode = '',
		string $errorMessage = ''
	): bool {
		global $wpdb;

		$updated = $wpdb->update(
			$this->table,
			[
				'status'        => sanitize_text_field($status),
				'response'      => wp_json_encode($response, JSON_UNESCAPED_UNICODE),
				'error_code'    => sanitize_text_field($errorCode),
				'error_message' => wp_kses_post($errorMessage),
				'updated_at'    => current_time('mysql'),
			],
			['id' => $id],
			['%s', '%s', '%s', '%s', '%s'],
			['%d']
		);

		return ($updated !== false);
	}

	public function incrementRetry(int $id): bool
	{
		global $wpdb;

		$row = $this->find($id);
		if (! $row) {
			return false;
		}

		$retry = ((int) $row['retry_count']) + 1;

		$updated = $wpdb->update(
			$this->table,
			[
				'retry_count'   => $retry,
				'last_retry_at' => current_time('mysql'),
				'updated_at'    => current_time('mysql'),
			],
			['id' => $id],
			['%d', '%s', '%s'],
			['%d']
		);

		return ($updated !== false);
	}

	public function find(int $id): ?array
	{
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$this->table} WHERE id = %d LIMIT 1", $id),
			ARRAY_A
		);

		return $row ?: null;
	}

	public function getFailed(int $limit = 100): array
	{
		global $wpdb;

		$limit = max(1, min(500, $limit));

		$rows = $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$this->table} WHERE status = %s ORDER BY id DESC LIMIT %d", 'failed', $limit),
			ARRAY_A
		);

		return is_array($rows) ? $rows : [];
	}

	public function list(array $args = []): array
	{
		global $wpdb;

		$status = isset($args['status']) ? sanitize_text_field((string) $args['status']) : '';
		$limit  = isset($args['limit']) ? (int) $args['limit'] : 100;
		$limit  = max(1, min(500, $limit));

		$where = '1=1';
		$params = [];

		if ($status !== '') {
			$where .= ' AND status = %s';
			$params[] = $status;
		}

		$sql = "SELECT * FROM {$this->table} WHERE {$where} ORDER BY id DESC LIMIT %d";
		$params[] = $limit;

		$prepared = $wpdb->prepare($sql, $params);
		$rows = $wpdb->get_results($prepared, ARRAY_A);

		return is_array($rows) ? $rows : [];
	}

	public function tail(int $limit = 50, string $status = ''): array
	{
		global $wpdb;

		$limit = max(1, min(300, $limit));
		$status = sanitize_text_field($status);

		if ($status === '') {
			$sql = $wpdb->prepare(
				"SELECT * FROM {$this->table} ORDER BY id DESC LIMIT %d",
				$limit
			);
		} else {
			$sql = $wpdb->prepare(
				"SELECT * FROM {$this->table} WHERE status = %s ORDER BY id DESC LIMIT %d",
				$status,
				$limit
			);
		}

		$rows = $wpdb->get_results($sql, ARRAY_A);

		return is_array($rows) ? $rows : [];
	}
}
