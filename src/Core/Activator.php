<?php
// FILE: src/Core/Activator.php (FULL UPDATE - optional but complete)

namespace MultiNotif\Core;

if (!defined('ABSPATH')) exit;

class Activator
{
    public static function activate(): void
    {
        self::seedDefaultOptions();
        flush_rewrite_rules(false);
    }

    private static function seedDefaultOptions(): void
    {
        $defaults = [
            'multi_notif_bale_token'        => '',
            'multi_notif_bale_chat_id'      => '',
            'multi_notif_telegram_token'    => '',
            'multi_notif_telegram_chat_id'  => '',
            'multi_notif_rubika_api_key'    => '',
            'multi_notif_rubika_chat_id'    => '',
        ];

        foreach ($defaults as $key => $value) {
            if (get_option($key, null) === null) {
                add_option($key, $value);
            }
        }
    }
}
