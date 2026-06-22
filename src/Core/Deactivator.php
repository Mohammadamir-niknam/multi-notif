<?php

namespace MultiNotif\Core;

if (! defined('ABSPATH')) {
	exit;
}

class Deactivator
{
	public static function deactivate(): void
	{
		$timestamp = wp_next_scheduled('multi_notif_queue_process');
		if ($timestamp) {
			wp_unschedule_event($timestamp, 'multi_notif_queue_process');
		}
	}
}
