<?php
class Multi_Notif_Template {
    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_page' ] );
        add_action( 'admin_init', [ $this, 'register' ] );
    }

    public function add_page() {
        add_submenu_page(
            'multi-notif',
            'قالب پیام',
            'قالب پیام',
            'manage_options',
            'multi-notif-template',
            [ $this, 'render' ]
        );
    }

    public function register() {
        register_setting( 'multi_notif_template', 'multi_notif_bale_template', 'wp_kses_post' );
    }

    public function render() {
        ?>
        <div class="wrap">
            <h1>✏️ قالب پیام بله</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'multi_notif_template' ); ?>
                <p>می‌توانید قالب پیام را با شورت‌کدهای زیر شخصی‌سازی کنید:</p>
                <ul style="list-style:disc; padding-right:20px;">
                    <li><code>{form_name}</code> – نام فرم</li>
                    <li><code>{نام فیلد}</code> – مقدار هر فیلد (مثلاً <code>{نام و نام خانوادگی}</code>)</li>
                </ul>
                <?php
                $template = get_option( 'multi_notif_bale_template', "🔔 *فرم جدید* – {form_name}\n\n{all_fields}" );
                ?>
                <textarea name="multi_notif_bale_template" rows="8" style="width:100%; max-width:700px; direction:ltr;"
                ><?php echo esc_textarea( $template ); ?></textarea>
                <p class="description">اگر از <code>{all_fields}</code> استفاده کنید، تمام فیلدها به‌صورت خودکار با قالب «نام: مقدار» جایگزین می‌شوند.</p>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}