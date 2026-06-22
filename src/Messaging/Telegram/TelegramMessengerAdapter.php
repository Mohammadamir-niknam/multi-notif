<?php
// FILE: src/Messaging/Telegram/TelegramMessengerAdapter.php

namespace MultiNotif\Messaging\Telegram;

use MultiNotif\Messaging\Contracts\ProviderInterface;

if (!defined('ABSPATH')) exit;

class TelegramMessengerAdapter implements ProviderInterface
{
    private string $token;
    private string $baseUrl = 'https://api.telegram.org/bot';

    public function __construct(string $token)
    {
        $this->token = trim($token);
    }

    public function checkToken(): array
    {
        return $this->request('getMe', []);
    }

    public function sendMessage(string $chatId, string $text): array
    {
        return $this->request('sendMessage', [
            'chat_id' => $chatId,
            'text'    => $text,
        ]);
    }

    private function request(string $method, array $payload): array
    {
        if ($this->token === '') {
            return ['ok' => false, 'error' => 'token_empty', 'message' => 'Telegram token is empty.', 'response' => []];
        }

        $url = $this->baseUrl . $this->token . '/' . ltrim($method, '/');
        $res = wp_remote_post($url, [
            'timeout' => 20,
            'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
            'body'    => wp_json_encode($payload),
        ]);

        if (is_wp_error($res)) {
            return ['ok' => false, 'error' => 'http_error', 'message' => $res->get_error_message(), 'response' => []];
        }

        $status = (int) wp_remote_retrieve_response_code($res);
        $body   = (string) wp_remote_retrieve_body($res);
        $json   = json_decode($body, true);

        $ok = $status >= 200 && $status < 300 && is_array($json) && !empty($json['ok']);

        if ($ok) {
            return ['ok' => true, 'error' => '', 'message' => 'ok', 'response' => $json];
        }

        return [
            'ok'       => false,
            'error'    => 'api_error',
            'message'  => is_array($json) && isset($json['description']) ? (string)$json['description'] : 'Telegram API error',
            'response' => $json ?: $body,
        ];
    }
}
