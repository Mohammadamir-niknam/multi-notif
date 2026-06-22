<?php

namespace MultiNotif\Domain\Logs;

if (! defined('ABSPATH')) {
	exit;
}

class LogRepository
{
	private string $table;

	public function __construct()
	{
		global $wpdb;
		$this->table = $wpdb->prefix . 'multi_notif_logs';
	}

	public static function createTable(): void
	{
		global $wpdb;
		$table = $wpdb->prefix . 'multi_notif_logs';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			channel VARCHAR(20) NOT NULL DEFAULT 'bale',
			level VARCHAR(20) NOT NULL DEFAULT 'info',
			context VARCHAR(100) NOT NULL DEFAULT '',
			message TEXT NULL,
			meta LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY channel (channel),
			KEY level (level),
			KEY context (context),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}

	public function add(string $level, string $context, string $message, array $meta = [], string $channel = 'bale'): int
	{
		global $wpdb;

		$wpdb->insert(
			$this->table,
			[
				'channel'    => sanitize_text_field($channel),
				'level'      => sanitize_text_field($level),
				'context'    => sanitize_text_field($context),
				'message'    => wp_kses_post($message),
				'meta'       => wp_json_encode($meta, JSON_UNESCAPED_UNICODE),
				'created_at' => current_time('mysql'),
			],
			['%s', '%s', '%s', '%s', '%s', '%s']
		);

		return (int) $wpdb->insert_id;
	}

	public function latest(int $limit = 100): array
	{
		global $wpdb;
		$limit = max(1, min(500, $limit));

		$sql = $wpdb->prepare("SELECT * FROM {$this->table} ORDER BY id DESC LIMIT %d", $limit);
		$rows = $wpdb->get_results($sql, ARRAY_A);

		return is_array($rows) ? $rows : [];
	}

	public function clear(): void
	{
		global $wpdb;
		$wpdb->query("TRUNCATE TABLE {$this->table}");
	}
}
