<?php
// FILE: src/Admin/Views/provider-settings.php

if (!defined('ABSPATH')) exit;
?>
<div class="wrap">
    <h1>Provider Settings</h1>

    <form method="post" action="options.php">
        <?php settings_fields('multi_notif_provider_settings'); ?>
        <?php do_settings_sections('multi_notif_provider_settings'); ?>

        <h2>Bale</h2>
        <table class="form-table">
            <tr>
                <th><label for="multi_notif_bale_token">Bale Token</label></th>
                <td><input type="text" id="multi_notif_bale_token" class="regular-text" name="multi_notif_bale_token" value="<?php echo esc_attr(get_option('multi_notif_bale_token', '')); ?>"></td>
            </tr>
            <tr>
                <th><label for="multi_notif_bale_chat_id">Bale Chat ID</label></th>
                <td><input type="text" id="multi_notif_bale_chat_id" class="regular-text" name="multi_notif_bale_chat_id" value="<?php echo esc_attr(get_option('multi_notif_bale_chat_id', '')); ?>"></td>
            </tr>
        </table>

        <h2>Telegram</h2>
        <table class="form-table">
            <tr>
                <th><label for="multi_notif_telegram_token">Telegram Bot Token</label></th>
                <td><input type="text" id="multi_notif_telegram_token" class="regular-text" name="multi_notif_telegram_token" value="<?php echo esc_attr(get_option('multi_notif_telegram_token', '')); ?>"></td>
            </tr>
            <tr>
                <th><label for="multi_notif_telegram_chat_id">Telegram Chat ID</label></th>
                <td><input type="text" id="multi_notif_telegram_chat_id" class="regular-text" name="multi_notif_telegram_chat_id" value="<?php echo esc_attr(get_option('multi_notif_telegram_chat_id', '')); ?>"></td>
            </tr>
        </table>

        <h2>Rubika</h2>
        <table class="form-table">
            <tr>
                <th><label for="multi_notif_rubika_api_key">Rubika API Key</label></th>
                <td><input type="text" id="multi_notif_rubika_api_key" class="regular-text" name="multi_notif_rubika_api_key" value="<?php echo esc_attr(get_option('multi_notif_rubika_api_key', '')); ?>"></td>
            </tr>
            <tr>
                <th><label for="multi_notif_rubika_chat_id">Rubika Chat ID</label></th>
                <td><input type="text" id="multi_notif_rubika_chat_id" class="regular-text" name="multi_notif_rubika_chat_id" value="<?php echo esc_attr(get_option('multi_notif_rubika_chat_id', '')); ?>"></td>
            </tr>
        </table>

        <?php submit_button('Save Provider Settings'); ?>
    </form>
</div>
