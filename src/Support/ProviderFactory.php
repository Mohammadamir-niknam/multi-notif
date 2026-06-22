<?php
// FILE: src/Support/ProviderFactory.php

namespace MultiNotif\Support;

use MultiNotif\Messaging\Contracts\ProviderInterface;
use MultiNotif\Messaging\Bale\BaleMessengerAdapter;
use MultiNotif\Messaging\Telegram\TelegramMessengerAdapter;
use MultiNotif\Messaging\Rubika\RubikaMessengerAdapter;

if (!defined('ABSPATH')) exit;

class ProviderFactory
{
    public static function make(string $provider): ?ProviderInterface
    {
        $provider = strtolower(trim($provider));

        if ($provider === 'bale') {
            $token = (string) get_option('multi_notif_bale_token', '');
            return new BaleMessengerAdapter($token);
        }

        if ($provider === 'telegram') {
            $token = (string) get_option('multi_notif_telegram_token', '');
            return new TelegramMessengerAdapter($token);
        }

        if ($provider === 'rubika') {
            $apiKey = (string) get_option('multi_notif_rubika_api_key', '');
            return new RubikaMessengerAdapter($apiKey);
        }

        return null;
    }

    public static function defaultChatId(string $provider): string
    {
        $provider = strtolower(trim($provider));

        if ($provider === 'bale') {
            return (string) get_option('multi_notif_bale_chat_id', '');
        }

        if ($provider === 'telegram') {
            return (string) get_option('multi_notif_telegram_chat_id', '');
        }

        if ($provider === 'rubika') {
            return (string) get_option('multi_notif_rubika_chat_id', '');
        }

        return '';
    }
}