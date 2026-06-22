<?php
class Multi_Notif_Wizard {
    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_page' ] );
    }

    public function add_page() {
        add_submenu_page(
            'multi-notif',
            'راهنمای راه‌اندازی',
            'راهنمای راه‌اندازی',
            'manage_options',
            'multi-notif-wizard',
            [ $this, 'render' ]
        );
    }

    public function render() {
        ?>
        <div class="wrap">
            <h1>🚀 راهنمای راه‌اندازی سریع Multi-Notif</h1>
            <p style="font-size:16px;max-width:650px;">با سه گام ساده، اتصال سایت خود به پیام‌رسان بله را کامل کنید.</p>

            <div id="multi-notif-wizard">
                <!-- گام ۱ -->
                <div class="wizard-step" data-step="1" style="display:block; background:#fff; border:1px solid #ccd0d4; padding:20px; margin-top:20px;">
                    <h2>۱. دریافت توکن ربات</h2>
                    <p>در اولین مرحله ساخت بازو باید با بازوی پدر به نشانی <a href="https://ble.ir/botfather" target="_blank">BotFather@</a> در بله گفتگو کنید و بازوی خودتان را بسازید. هنگام ساخت بازو، توکن احراز هویت منحصر به فردی به آن تعلق می‌گیرد که شما بایستی آن را در کادر پایین وارد کنید.</p>
                    <input type="text" id="multi-notif-token-input" placeholder="مثال: 123456789:abc..." class="regular-text" style="direction:ltr;" />
                    <button id="multi-notif-check-token" class="button button-primary">بررسی توکن</button>
                    <span id="multi-notif-token-status" style="vertical-align: middle; margin-right:10px;"></span>
                    <br><br>
                    <button id="multi-notif-goto-step2" class="button" disabled>گام بعد</button>
                </div>

                <!-- گام ۲ -->
                <div class="wizard-step" data-step="2" style="display:none; background:#fff; border:1px solid #ccd0d4; padding:20px; margin-top:20px;">
                    <h2>۲. انتخاب مقصد (گروه، کانال یا پیوی)</h2>
                    <p>ربات را به <strong>گروه، کانال</strong> یا <strong>چت خصوصی</strong> مورد نظر اضافه کنید و سپس <strong>یک پیام کوتاه (مثلاً "سلام")</strong> در همان‌جا ارسال کنید.</p>
                    <p>پس از ارسال پیام، دکمهٔ زیر را بزنید تا مقصد به‌طور خودکار پیدا شود.</p>
                    <button id="multi-notif-scan-chat" class="button button-primary">پیدا کردن خودکار مقصد</button>
                    <span id="multi-notif-scan-status" style="vertical-align: middle; margin-right:10px;"></span>
                    <div id="multi-notif-found-chat" style="display:none; margin-top:10px;">
                        <strong>مقصد پیدا شد:</strong> 
                        <span id="multi-notif-chat-type"></span>: 
                        <span id="multi-notif-chat-title"></span> 
                        (شناسه: <code id="multi-notif-chat-id"></code>)
                    </div>
                    <p style="margin-top:20px;">اگر مقصد شما عمومی است می‌توانید نام کاربری آن را مستقیماً در تنظیمات وارد کنید (مثلاً <code>@MyChannel</code>).</p>
                    <button id="multi-notif-goto-step3" class="button" disabled>تأیید و گام آخر</button>
                </div>

                <!-- گام ۳ -->
                <div class="wizard-step" data-step="3" style="display:none; background:#fff; border:1px solid #ccd0d4; padding:20px; margin-top:20px;">
                    <h2>۳. تست نهایی</h2>
                    <p>اکنون همه چیز آماده است. با کلیک روی دکمهٔ زیر یک پیام آزمایشی به مقصد ارسال کنید.</p>
                    <button id="multi-notif-send-test" class="button button-primary">ارسال پیام تست</button>
                    <span id="multi-notif-test-status" style="vertical-align: middle; margin-right:10px;"></span>
                    <br><br>
                    <a href="<?php echo admin_url( 'admin.php?page=multi-notif' ); ?>" class="button">مشاهده تنظیمات</a>
                </div>
            </div>
        </div>
        <style>
            #multi-notif-wizard { max-width:650px; }
            #multi-notif-token-status, #multi-notif-scan-status, #multi-notif-test-status { font-weight:bold; }
        </style>
        <?php
        $ajax_nonce = wp_create_nonce( 'multi_notif_common_nonce' );
        echo '<script>var multiNotifAjax = multiNotifAjax || { ajax_url: "' . admin_url( 'admin-ajax.php' ) . '", nonce: "' . $ajax_nonce . '" };</script>';
        ?>
        <script>
        jQuery(document).ready(function($) {
            var step2Btn = $('#multi-notif-goto-step2');
            var step3Btn = $('#multi-notif-goto-step3');

            // بررسی توکن
            $('#multi-notif-check-token').on('click', function(e){
                e.preventDefault();
                var token = $('#multi-notif-token-input').val().trim();
                if(!token) { alert('لطفاً توکن را وارد کنید.'); return; }
                $('#multi-notif-token-status').html('در حال بررسی...');
                $.ajax({
                    url: multiNotifAjax.ajax_url,
                    type: 'POST',
                    data: { action: 'multi_notif_check_token', token: token, _ajax_nonce: multiNotifAjax.nonce },
                    success: function(res) {
                        if(res.success) {
                            $('#multi-notif-token-status').html('✅ '+res.data.name);
                            step2Btn.prop('disabled', false);
                        } else {
                            $('#multi-notif-token-status').html('❌ '+res.data);
                            step2Btn.prop('disabled', true);
                        }
                    },
                    error: function() { $('#multi-notif-token-status').html('❌ خطای شبکه.'); }
                });
            });

            step2Btn.on('click', function(){ $('.wizard-step[data-step="1"]').hide(); $('.wizard-step[data-step="2"]').show(); });

            // اسکن مقصد (گروه/کانال/پیوی)
            $('#multi-notif-scan-chat').on('click', function(e){
                e.preventDefault();
                $('#multi-notif-scan-status').html('در حال جستجوی مقصد...');
                $.ajax({
                    url: multiNotifAjax.ajax_url,
                    type: 'POST',
                    data: { action: 'multi_notif_scan_chat', token: $('#multi-notif-token-input').val(), _ajax_nonce: multiNotifAjax.nonce },
                    success: function(res) {
                        if(res.success) {
                            $('#multi-notif-scan-status').html('✅ مقصد پیدا شد');
                            var typeLabel = '';
                            switch(res.data.type) {
                                case 'private': typeLabel = 'چت خصوصی'; break;
                                case 'channel': typeLabel = 'کانال'; break;
                                case 'group': typeLabel = 'گروه'; break;
                                default: typeLabel = res.data.type;
                            }
                            $('#multi-notif-chat-type').text(typeLabel);
                            $('#multi-notif-chat-title').text(res.data.title);
                            $('#multi-notif-chat-id').text(res.data.id);
                            $('#multi-notif-found-chat').show();
                            step3Btn.prop('disabled', false);
                        } else {
                            $('#multi-notif-scan-status').html('❌ '+res.data);
                            step3Btn.prop('disabled', true);
                        }
                    },
                    error: function() { $('#multi-notif-scan-status').html('❌ خطا در ارتباط.'); }
                });
            });

            step3Btn.on('click', function(){ $('.wizard-step[data-step="2"]').hide(); $('.wizard-step[data-step="3"]').show(); });

            // تست نهایی
            $('#multi-notif-send-test').on('click', function(e){
                e.preventDefault();
                $('#multi-notif-test-status').html('در حال ارسال...');
                $.ajax({
                    url: multiNotifAjax.ajax_url,
                    type: 'POST',
                    data: { action: 'multi_notif_send_test', token: $('#multi-notif-token-input').val(), chat_id: $('#multi-notif-chat-id').text(), _ajax_nonce: multiNotifAjax.nonce },
                    success: function(res) {
                        if(res.success) {
                            $('#multi-notif-test-status').html('✅ پیام با موفقیت ارسال شد و تنظیمات ذخیره گردید.');
                        } else {
                            $('#multi-notif-test-status').html('❌ '+res.data);
                        }
                    },
                    error: function() { $('#multi-notif-test-status').html('❌ خطا در ارسال.'); }
                });
            });
        });
        </script>
        <?php
    }
}