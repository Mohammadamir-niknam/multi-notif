<?php

namespace MultiNotif\Admin;

if (! defined('ABSPATH')) exit;

class DebugTerminalPage
{
    public function render(): void
    {
        if (! current_user_can('manage_options')) return;
        ?>
        <div class="wrap">
            <h1>Live Debug Terminal</h1>
            <p>نمایش زنده لاگ‌ها + وضعیت ارسال</p>

            <div class="mn-terminal-toolbar">
                <label>Filter:
                    <select id="mn-term-status">
                        <option value="">All</option>
                        <option value="sent">Sent</option>
                        <option value="failed">Failed</option>
                        <option value="pending">Pending</option>
                    </select>
                </label>
                <button class="button" id="mn-term-refresh">Refresh</button>
                <button class="button button-secondary" id="mn-retry-all-failed">Retry All Failed</button>
            </div>

            <pre id="mn-live-terminal" style="background:#0b1020;color:#d7e1ff;padding:12px;max-height:500px;overflow:auto;border-radius:8px;"></pre>
        </div>
        <?php
    }
}
