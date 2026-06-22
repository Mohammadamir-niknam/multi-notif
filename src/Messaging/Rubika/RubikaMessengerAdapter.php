<?php
// FILE: src/Messaging/Rubika/RubikaMessengerAdapter.php

namespace MultiNotif\Messaging\Rubika;

use MultiNotif\Messaging\Contracts\ProviderInterface;

if (!defined('ABSPATH')) exit;

class RubikaMessengerAdapter implements ProviderInterface
{
    private string $apiKey;
    private string $baseUrl = 'https://messengerg2c.rubika.ir/';

    public function __construct(string $apiKey)
    {
        $this->apiKey = trim($apiKey);
    }

    public function checkToken(): array
    {
        return $this->request('v3/getInfo', []);
    }

    public function sendMessage(string $chatId, string $text): array
    {
        return $this->request('v3/sendMessage', [
            'object_guid' => $chatId,
            'text'        => $text,
            'rnd'         => wp_rand(100000, 999999),
        ]);
    }

    private function request(string $method, array $payload): array
    {
        if ($this->apiKey === '') {
            return ['ok' => false, 'error' => 'token_empty', 'message' => 'Rubika API key is empty.', 'response' => []];
        }

        $url = $this->baseUrl . ltrim($method, '/');
        $payload['api_key'] = $this->apiKey;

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

        $okByStatus = $status >= 200 && $status < 300;
        $okByBody   = is_array($json) ? (!isset($json['status']) || strtoupper((string)$json['status']) === 'OK') : false;
        $ok = $okByStatus && $okByBody;

        if ($ok) {
            return ['ok' => true, 'error' => '', 'message' => 'ok', 'response' => $json ?: $body];
        }

        return [
            'ok'       => false,
            'error'    => 'api_error',
            'message'  => is_array($json) && isset($json['status_det']) ? (string)$json['status_det'] : 'Rubika API error',
            'response' => $json ?: $body,
        ];
    }
}