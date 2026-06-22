<?php
// FILE: src/Admin/Views/connection-test.php

if (!defined('ABSPATH')) exit;
?>
<div class="wrap">
    <h1>Connection Test Center</h1>
    <p>Check token and send test message for Bale / Telegram / Rubika</p>

    <div class="card" style="padding:16px;max-width: 980px;">
        <table class="form-table">
            <tr>
                <th><label for="mn_provider">Provider</label></th>
                <td>
                    <select id="mn_provider">
                        <option value="bale">Bale</option>
                        <option value="telegram">Telegram</option>
                        <option value="rubika">Rubika</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="mn_chat_id">Chat ID (optional)</label></th>
                <td><input type="text" id="mn_chat_id" class="regular-text" placeholder="If empty, default chat_id from settings is used"></td>
            </tr>
            <tr>
                <th><label for="mn_text">Message</label></th>
                <td><textarea id="mn_text" class="large-text" rows="4">Test from Multi-Notif C.3</textarea></td>
            </tr>
        </table>

        <p>
            <button class="button button-secondary" id="mn_check_token_btn">Check Token</button>
            <button class="button button-primary" id="mn_send_test_btn">Send Test</button>
        </p>

        <h2>Result</h2>
        <pre id="mn_result" style="background:#111;color:#0f0; padding:12px; min-height:180px; white-space:pre-wrap;"></pre>
    </div>
</div>
