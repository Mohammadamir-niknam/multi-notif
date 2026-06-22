<?php
/**
 * Plugin Name: Multi-Notif
 * Plugin URI:  https://example.com
 * Description: Multi destination notification plugin (Bale-first) for WordPress.
 * Version:     1.0.0
 * Author:      Your Team
 * Text Domain: multi-notif
 * Domain Path: /languages
 */

if (! defined('ABSPATH')) {
	exit;
}

/**
 * Prevent duplicate loading (e.g. duplicate plugin folders).
 */
if (defined('MULTI_NOTIF_FILE')) {
	// Already loaded from another location.
	return;
}

define('MULTI_NOTIF_VERSION', '1.0.0');
define('MULTI_NOTIF_FILE', __FILE__);
define('MULTI_NOTIF_BASENAME', plugin_basename(__FILE__));
define('MULTI_NOTIF_PATH', plugin_dir_path(__FILE__));
define('MULTI_NOTIF_URL', plugin_dir_url(__FILE__));

/**
 * Simple PSR-4 autoloader for MultiNotif\*
 * Fallback-safe when Composer is absent.
 */
spl_autoload_register(static function ($class) {
	$prefix = 'MultiNotif\\';
	$baseDir = MULTI_NOTIF_PATH . 'src/';

	$len = strlen($prefix);
	if (strncmp($prefix, $class, $len) !== 0) {
		return;
	}

	$relative = substr($class, $len); // e.g. Core\Plugin
	$file = $baseDir . str_replace('\\', '/', $relative) . '.php';

	if (is_readable($file)) {
		require_once $file;
	}
});

/**
 * Optional legacy includes (only if files exist).
 * Keep minimal to avoid double-loading classes.
 */
$legacyFiles = [
	// Example legacy bridge files if you still use old includes:
	// MULTI_NOTIF_PATH . 'includes/class-bale-api.php',
];

foreach ($legacyFiles as $legacyFile) {
	if (is_readable($legacyFile)) {
		require_once $legacyFile;
	}
}

/**
 * Load textdomain.
 */
function multi_notif_load_textdomain(): void
{
	load_plugin_textdomain(
		'multi-notif',
		false,
		dirname(MULTI_NOTIF_BASENAME) . '/languages'
	);
}
add_action('plugins_loaded', 'multi_notif_load_textdomain');

/**
 * Register activation/deactivation hooks safely.
 */
register_activation_hook(__FILE__, static function () {
	if (class_exists(\MultiNotif\Core\Activator::class) && method_exists(\MultiNotif\Core\Activator::class, 'activate')) {
		\MultiNotif\Core\Activator::activate();
	}
});

register_deactivation_hook(__FILE__, static function () {
	if (class_exists(\MultiNotif\Core\Activator::class) && method_exists(\MultiNotif\Core\Activator::class, 'deactivate')) {
		\MultiNotif\Core\Activator::deactivate();
	}
});

/**
 * Boot plugin.
 */
add_action('plugins_loaded', static function () {
	try {
		if (! class_exists(\MultiNotif\Core\Plugin::class)) {
			error_log('[Multi-Notif] Core Plugin class not found.');
			return;
		}

		$plugin = new \MultiNotif\Core\Plugin();

		if (method_exists($plugin, 'boot')) {
			$plugin->boot();
		}
	} catch (\Throwable $e) {
		error_log('[Multi-Notif] Boot failure: ' . $e->getMessage());
	}
}, 20);
