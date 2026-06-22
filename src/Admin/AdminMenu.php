<?php
// FILE: src/Admin/AdminMenu.php (FULL UPDATE)

namespace MultiNotif\Admin;

if (!defined('ABSPATH')) exit;

class AdminMenu
{
    public function register(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'registerSettings']);
    }

    public function menu(): void
    {
        add_menu_page(
            'Multi-Notif',
            'Multi-Notif',
            'manage_options',
            'multi-notif',
            [$this, 'renderDashboard'],
            'dashicons-megaphone',
            56
        );

        add_submenu_page(
            'multi-notif',
            'Provider Settings',
            'Provider Settings',
            'manage_options',
            'multi-notif-provider-settings',
            [$this, 'renderProviderSettings']
        );

        add_submenu_page(
            'multi-notif',
            'Connection Test',
            'Connection Test',
            'manage_options',
            'multi-notif-connection-test',
            [$this, 'renderConnectionTest']
        );
    }

    public function registerSettings(): void
    {
        register_setting('multi_notif_provider_settings', 'multi_notif_bale_token', ['sanitize_callback' => 'sanitize_text_field']);
        register_setting('multi_notif_provider_settings', 'multi_notif_bale_chat_id', ['sanitize_callback' => 'sanitize_text_field']);

        register_setting('multi_notif_provider_settings', 'multi_notif_telegram_token', ['sanitize_callback' => 'sanitize_text_field']);
        register_setting('multi_notif_provider_settings', 'multi_notif_telegram_chat_id', ['sanitize_callback' => 'sanitize_text_field']);

        register_setting('multi_notif_provider_settings', 'multi_notif_rubika_api_key', ['sanitize_callback' => 'sanitize_text_field']);
        register_setting('multi_notif_provider_settings', 'multi_notif_rubika_chat_id', ['sanitize_callback' => 'sanitize_text_field']);
    }

    public function renderDashboard(): void
    {
        echo '<div class="wrap"><h1>Multi-Notif</h1><p>Dashboard</p></div>';
    }

    public function renderProviderSettings(): void
    {
        $view = MULTI_NOTIF_DIR . 'src/Admin/Views/provider-settings.php';
        if (file_exists($view)) {
            include $view;
            return;
        }

        echo '<div class="wrap"><h1>Provider Settings</h1><p>View not found.</p></div>';
    }

    public function renderConnectionTest(): void
    {
        (new ConnectionTestPage())->render();
    }
}
