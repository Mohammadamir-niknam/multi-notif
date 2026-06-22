<?php
// FILE: src/Ajax/ProviderCheckTokenAction.php

namespace MultiNotif\Ajax;

use MultiNotif\Support\ProviderFactory;

if (!defined('ABSPATH')) exit;

class ProviderCheckTokenAction
{
    public function register(): void
    {
        add_action('wp_ajax_multi_notif_provider_check_token', [$this, 'handle']);
    }

    public function handle(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        check_ajax_referer('multi_notif_admin_nonce', 'nonce');

        $provider = sanitize_text_field($_POST['provider'] ?? '');
        $api = ProviderFactory::make($provider);

        if (!$api) {
            wp_send_json_error(['message' => 'Invalid provider'], 400);
        }

        $res = $api->checkToken();

        if (!empty($res['ok'])) {
            wp_send_json_success([
                'provider' => $provider,
                'ok'       => true,
                'message'  => $res['message'] ?? 'Token is valid',
                'response' => $res['response'] ?? [],
            ]);
        }

        wp_send_json_error([
            'provider'   => $provider,
            'ok'         => false,
            'error'      => $res['error'] ?? 'unknown_error',
            'message'    => $res['message'] ?? 'Token check failed',
            'response'   => $res['response'] ?? [],
        ], 200);
    }
}
