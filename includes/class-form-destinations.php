<?php
class Multi_Notif_Form_Destinations {
    private static $option_key = 'multi_notif_form_destinations';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_page' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_styles' ] );
    }

    public function add_page() {
        add_submenu_page(
            'multi-notif',
            'فرم‌ها و مقاصد',
            'فرم‌ها و مقاصد',
            'manage_options',
            'multi-notif-form-destinations',
            [ $this, 'render' ]
        );
    }

    public function register_settings() {
        register_setting( 'multi_notif_form_destinations_group', self::$option_key, [ $this, 'sanitize' ] );
    }

    public function sanitize( $input ) {
        if ( ! is_array( $input ) ) return [];
        $clean = [];
        $messengers = [ 'bale', 'telegram', 'rubika' ];
        foreach ( $input as $form_id => $data ) {
            $form_id = sanitize_text_field( $form_id );
            $clean[ $form_id ] = [
                'enabled'    => ! empty( $data['enabled'] ) ? 1 : 0,
                'messengers' => [],
            ];
            foreach ( $messengers as $msngr ) {
                $clean[ $form_id ]['messengers'][ $msngr ] = [
                    'enabled'   => ! empty( $data['messengers'][ $msngr ]['enabled'] ) ? 1 : 0,
                    'chat_ids'  => sanitize_textarea_field( $data['messengers'][ $msngr ]['chat_ids'] ?? '' ),
                ];
            }
        }
        return $clean;
    }

    public function enqueue_styles( $hook ) {
        if ( strpos( $hook, 'multi-notif-form-destinations' ) === false ) return;
        echo '<style>
            .mn-destinations-table td { vertical-align: middle; }
            .mn-messenger-row { display: flex; align-items: center; gap: 5px; margin-bottom: 5px; }
            .mn-messenger-row label { min-width: 50px; font-weight: bold; }
            .mn-messenger-row input[type="text"] { flex: 1; direction: ltr; }
        </style>';
    }

    public function render() {
        $forms = Multi_Notif_Form_Scanner::get_all_forms();
        $destinations = get_option( self::$option_key, [] );
        $messengers = [
            'bale'     => 'بله',
            'telegram' => 'تلگرام',
            'rubika'   => 'روبیکا',
        ];
        ?>
        <div class="wrap">
            <h1>مدیریت فرم‌ها و مقاصد ارسال</h1>
            <?php settings_errors(); ?>
            <p>برای هر فرم می‌توانید تعیین کنید که به کدام پیام‌رسان‌ها ارسال شود و مقصد اختصاصی هر پیام‌رسان را وارد کنید. اگر مقصد اختصاصی وارد نشود، از <strong>مقصد پیش‌فرض</strong> تنظیمات اصلی استفاده خواهد شد.</p>
            <form method="post" action="options.php">
                <?php settings_fields( 'multi_notif_form_destinations_group' ); ?>
                <table class="wp-list-table widefat fixed striped mn-destinations-table">
                    <thead>
                        <tr>
                            <th style="width:20%;">فرم</th>
                            <th style="width:10%;">نوع</th>
                            <th style="width:8%;">فعال</th>
                            <th>مقاصد</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ( empty( $forms ) ): ?>
                        <tr><td colspan="4">هیچ فرمی یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ( $forms as $form ):
                            $id = $form['id'];
                            $data = $destinations[ $id ] ?? null;
                            $form_enabled = $data['enabled'] ?? 0;
                            $form_messengers = $data['messengers'] ?? [];
                        ?>
                        <tr>
                            <td><?php echo esc_html( $form['name'] ); ?></td>
                            <td><?php echo esc_html( $form['type'] ); ?></td>
                            <td>
                                <input type="checkbox" name="<?php echo self::$option_key; ?>[<?php echo esc_attr( $id ); ?>][enabled]" value="1" <?php checked( 1, $form_enabled ); ?> />
                            </td>
                            <td>
                                <div class="mn-messenger-list">
                                    <?php foreach ( $messengers as $key => $label ):
                                        $m_data = $form_messengers[ $key ] ?? [ 'enabled' => 0, 'chat_ids' => '' ];
                                        $disabled_attr = ( $key !== 'bale' ) ? 'disabled' : '';
                                        $coming_soon = ( $key !== 'bale' ) ? ' (به‌زودی)' : '';
                                    ?>
                                    <div class="mn-messenger-row">
                                        <label>
                                            <input type="checkbox" name="<?php echo self::$option_key; ?>[<?php echo esc_attr( $id ); ?>][messengers][<?php echo $key; ?>][enabled]" value="1" <?php checked( 1, $m_data['enabled'] ); ?> <?php echo $disabled_attr; ?> />
                                            <?php echo esc_html( $label . $coming_soon ); ?>
                                        </label>
                                        <input type="text" name="<?php echo self::$option_key; ?>[<?php echo esc_attr( $id ); ?>][messengers][<?php echo $key; ?>][chat_ids]" value="<?php echo esc_attr( $m_data['chat_ids'] ); ?>" class="regular-text" placeholder="شناسه یا @username" <?php echo $disabled_attr; ?> />
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
                <p class="description">* تلگرام و روبیکا در نسخه‌های آینده فعال خواهند شد. می‌توانید از هم‌اکنون مقصد آن‌ها را وارد کنید.</p>
                <?php submit_button( 'ذخیرهٔ همه تغییرات' ); ?>
            </form>
        </div>
        <?php
    }

    /**
     * دریافت لیست پیام‌رسان‌های فعال و مقاصد برای یک فرم خاص.
     * اگر فرم فعال باشد اما هیچ پیام‌رسانی انتخاب نشده باشد، آرایهٔ خالی برمی‌گرداند
     * تا کلاس‌های ارسال‌کننده از مقصد پیش‌فرض استفاده کنند.
     */
    public static function get_active_messengers_for_form( $form_id ) {
        $destinations = get_option( self::$option_key, [] );
        // اگر فرم اصلاً در لیست نباشد یا enabled آن ۰ باشد → برگشت آرایهٔ خالی
        if ( empty( $destinations[ $form_id ]['enabled'] ) ) {
            return [];
        }

        $messengers = $destinations[ $form_id ]['messengers'] ?? [];
        $active = [];
        foreach ( $messengers as $key => $data ) {
            if ( ! empty( $data['enabled'] ) && ! empty( $data['chat_ids'] ) ) {
                $active[] = [
                    'messenger' => $key,
                    'chat_ids'  => $data['chat_ids'],
                ];
            }
        }

        // اگر هیچ پیام‌رسانی انتخاب نشده بود، آرایهٔ خالی برگردان
        return $active;
    }
}