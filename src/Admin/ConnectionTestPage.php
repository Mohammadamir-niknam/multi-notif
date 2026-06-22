<?php
// FILE: src/Admin/ConnectionTestPage.php

namespace MultiNotif\Admin;

if (!defined('ABSPATH')) exit;

class ConnectionTestPage
{
    public function render(): void
    {
        $view = MULTI_NOTIF_DIR . 'src/Admin/Views/connection-test.php';
        if (file_exists($view)) {
            include $view;
            return;
        }

        echo '<div class="wrap"><h1>Connection Test Center</h1><p>View file not found: src/Admin/Views/connection-test.php</p></div>';
    }
}
