<?php
// FILE: src/Core/Plugin.php (FULL UPDATE)

namespace MultiNotif\Core;

use MultiNotif\Admin\AdminMenu;
use MultiNotif\Ajax\ProviderCheckTokenAction;
use MultiNotif\Ajax\ProviderSendTestAction;

if (!defined('ABSPATH')) exit;

class Plugin
{
    public function boot(): void
    {
        $this->bootAdmin();
        $this->bootAjax();
        $this->bootAssets();
    }

    private function bootAdmin(): void
    {
        if (class_exists(AdminMenu::class)) {
            (new AdminMenu())->register();
        }
    }

    private function bootAjax(): void
    {
        if (class_exists(ProviderCheckTokenAction::class)) {
            (new ProviderCheckTokenAction())->register();
        }

        if (class_exists(ProviderSendTestAction::class)) {
            (new ProviderSendTestAction())->register();
        }
    }

    private function bootAssets(): void
    {
        add_action('admin_enqueue_scripts', function ($hook) {
            if (strpos((string)$hook, 'multi-notif') === false) {
                return;
            }

            wp_enqueue_script(
                'multi-notif-admin-js',
                MULTI_NOTIF_URL . 'assets/js/admin.js',
                ['jquery'],
                MULTI_NOTIF_VERSION,
                true
            );

            wp_localize_script('multi-notif-admin-js', 'MultiNotifAdmin', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('multi_notif_admin_nonce'),
            ]);
        });
    }
}
