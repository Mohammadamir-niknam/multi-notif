<?php
class Multi_Notif_Settings {
    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_pages' ] );
        add_action( 'admin_init', [ $this, 'register' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
    }

    public function add_pages() {
        add_menu_page(
            'Multi-Notif',
            'Multi-Notif',
            'manage_options',
            'multi-notif',
            [ $this, 'render' ],
            'dashicons-email-alt',
            30
        );
        add_submenu_page( 'multi-notif', 'تنظیمات', 'تنظیمات', 'manage_options', 'multi-notif', [ $this, 'render' ] );
    }

    public function register() {
        register_setting( 'multi_notif_settings_bale', 'multi_notif_bale_token', [ $this, 'sanitize_token' ] );
        register_setting( 'multi_notif_settings_bale', 'multi_notif_bale_chat_ids', [ $this, 'sanitize_chat_ids' ] );

        // تنظیمات فروشگاهی (برای صفحهٔ فروشگاه)
        register_setting( 'multi_notif_settings_shop', 'multi_notif_bale_wc_events', [ $this, 'sanitize_array' ] );
        register_setting( 'multi_notif_settings_shop', 'multi_notif_bale_wc_statuses', [ $this, 'sanitize_array' ] );
        register_setting( 'multi_notif_settings_shop', 'multi_notif_bale_dokan_enabled', 'intval' );
    }

    public function sanitize_token( $input ) {
        // ذخیره به‌صورت متن ساده
        return sanitize_text_field( $input );
    }

    public function sanitize_chat_ids( $input ) {
        return sanitize_textarea_field( $input );
    }

    public function sanitize_array( $input ) {
        if ( ! is_array( $input ) ) return [];
        return array_map( 'sanitize_text_field', $input );
    }

    public function enqueue( $hook ) {
        if ( strpos( $hook, 'multi-notif' ) === false ) return;
        wp_enqueue_script( 'jquery' );
    }

    public function render() {
        $tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'bale';
        ?>
        <div class="wrap">
            <h1>تنظیمات Multi-Notif</h1>
            <nav class="nav-tab-wrapper">
                <a href="?page=multi-notif&tab=bale" class="nav-tab <?php echo $tab === 'bale' ? 'nav-tab-active' : ''; ?>">Bale</a>
                <a href="?page=multi-notif&tab=telegram" class="nav-tab <?php echo $tab === 'telegram' ? 'nav-tab-active' : ''; ?>">Telegram</a>
                <a href="?page=multi-notif&tab=rubika" class="nav-tab <?php echo $tab === 'rubika' ? 'nav-tab-active' : ''; ?>">Rubika</a>
            </nav>

            <div class="tab-content" style="margin-top:20px;">
                <?php if ( $tab === 'bale' ): ?>
                    <h2>تنظیمات اتصال به بله</h2>
                    <form method="post" action="options.php">
                        <?php settings_fields( 'multi_notif_settings_bale' ); ?>
                        <table class="form-table">
                            <tr>
                                <th><label for="bale_token">توکن ربات</label></th>
                                <td>
                                    <input type="text" name="multi_notif_bale_token" id="bale_token" value="<?php echo esc_attr( get_option( 'multi_notif_bale_token', '' ) ); ?>" class="regular-text" />
                                    <br>
                                    <button type="button" id="multi-notif-test-connection" class="button" style="margin-top:5px;">تست اتصال</button>
                                    <span id="multi-notif-test-connection-status" style="vertical-align: middle; margin-right:10px; font-weight:bold;"></span>
                                    <p class="description">توکنی که از BotFather دریافت کرده‌اید.</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="bale_chat_ids">مقصد پیش‌فرض پیام‌ها</label></th>
                                <td>
                                    <textarea name="multi_notif_bale_chat_ids" id="bale_chat_ids" rows="4" class="regular-text" style="direction:ltr;"
                                    ><?php echo esc_textarea( get_option( 'multi_notif_bale_chat_ids', '' ) ); ?></textarea>
                                    <p class="description">این مقصد برای تمام فرم‌ها و رویدادهایی که مقصد اختصاصی ندارند استفاده می‌شود. می‌توانید چند مقصد را با کاما (,) یا خطوط جداگانه وارد کنید.</p>
                                </td>
                            </tr>
                        </table>
                        <?php submit_button(); ?>
                    </form>
                    <p><a href="<?php echo admin_url( 'admin.php?page=multi-notif-wizard' ); ?>" class="button">راهنمای راه‌اندازی سریع</a></p>

                    <script>
                    var multiNotifAjax = multiNotifAjax || {
                        ajax_url: '<?php echo admin_url( 'admin-ajax.php' ); ?>',
                        nonce: '<?php echo wp_create_nonce( 'multi_notif_common_nonce' ); ?>'
                    };
                    jQuery(document).ready(function($) {
                        $('#multi-notif-test-connection').on('click', function(e) {
                            e.preventDefault();
                            var btn = $(this);
                            btn.prop('disabled', true);
                            $('#multi-notif-test-connection-status').html('در حال ارسال پیام تست...');
                            $.ajax({
                                url: multiNotifAjax.ajax_url,
                                type: 'POST',
                                data: { action: 'multi_notif_test_connection', _ajax_nonce: multiNotifAjax.nonce },
                                success: function(res) {
                                    if (res.success) {
                                        $('#multi-notif-test-connection-status').html('✅ ' + res.data.message);
                                    } else {
                                        $('#multi-notif-test-connection-status').html('❌ ' + res.data);
                                    }
                                },
                                error: function() { $('#multi-notif-test-connection-status').html('❌ خطای شبکه.'); },
                                complete: function() { btn.prop('disabled', false); }
                            });
                        });
                    });
                    </script>

                <?php elseif ( $tab === 'telegram' ): ?>
                    <div class="notice notice-info"><p>پشتیبانی از <strong>تلگرام</strong> در نسخه‌های آینده افزوده خواهد شد. 🚀</p></div>
                <?php elseif ( $tab === 'rubika' ): ?>
                    <div class="notice notice-info"><p>پشتیبانی از <strong>روبیکا</strong> در نسخه‌های آینده افزوده خواهد شد. 🚀</p></div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}