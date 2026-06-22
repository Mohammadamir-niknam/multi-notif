<?php
// FILE: src/Ajax/ProviderSendTestAction.php

namespace MultiNotif\Ajax;

use MultiNotif\Support\ProviderFactory;

if (!defined('ABSPATH')) exit;

class ProviderSendTestAction
{
    public function register(): void
    {
        add_action('wp_ajax_multi_notif_provider_send_test', [$this, 'handle']);
    }

    public function handle(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        check_ajax_referer('multi_notif_admin_nonce', 'nonce');

        $provider = sanitize_text_field($_POST['provider'] ?? '');
        $chatId   = sanitize_text_field($_POST['chat_id'] ?? '');
        $text     = sanitize_textarea_field($_POST['text'] ?? '');

        if ($text === '') {
            $text = 'Test from Multi-Notif';
        }

        if ($chatId === '') {
            $chatId = ProviderFactory::defaultChatId($provider);
        }

        if ($chatId === '') {
            wp_send_json_error(['message' => 'Chat ID is required.'], 400);
        }

        $api = ProviderFactory::make($provider);
        if (!$api) {
            wp_send_json_error(['message' => 'Invalid provider'], 400);
        }

        $res = $api->sendMessage($chatId, $text);

        if (!empty($res['ok'])) {
            wp_send_json_success([
                'provider' => $provider,
                'chat_id'  => $chatId,
                'ok'       => true,
                'message'  => $res['message'] ?? 'Sent successfully',
                'response' => $res['response'] ?? [],
            ]);
        }

        wp_send_json_error([
            'provider' => $provider,
            'chat_id'  => $chatId,
            'ok'       => false,
            'error'    => $res['error'] ?? 'unknown_error',
            'message'  => $res['message'] ?? 'Send failed',
            'response' => $res['response'] ?? [],
        ], 200);
    }
}
