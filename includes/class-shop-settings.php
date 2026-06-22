<?php
class Multi_Notif_Shop_Settings {
    private static $option_key = 'multi_notif_wc_event_destinations';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_page' ] );
        add_action( 'admin_init', [ $this, 'register' ] );
    }

    public function add_page() {
        if ( ! class_exists( 'WooCommerce' ) && ! class_exists( 'WeDevs_Dokan' ) ) return;

        add_submenu_page(
            'multi-notif',
            'فروشگاه',
            'فروشگاه',
            'manage_options',
            'multi-notif-shop',
            [ $this, 'render' ]
        );
    }

    public function register() {
        register_setting( 'multi_notif_settings_shop', 'multi_notif_bale_wc_events', [ $this, 'sanitize_array' ] );
        register_setting( 'multi_notif_settings_shop', 'multi_notif_bale_wc_statuses', [ $this, 'sanitize_array' ] );
        register_setting( 'multi_notif_settings_shop', 'multi_notif_bale_dokan_enabled', 'intval' );
        // تنظیمات مقاصد اختصاصی رویدادها
        register_setting( 'multi_notif_settings_shop', self::$option_key, [ $this, 'sanitize_event_destinations' ] );
    }

    public function sanitize_array( $input ) {
        if ( ! is_array( $input ) ) return [];
        return array_map( 'sanitize_text_field', $input );
    }

    public function sanitize_event_destinations( $input ) {
        if ( ! is_array( $input ) ) return [];
        $clean = [];
        foreach ( $input as $event => $chat_ids ) {
            $clean[ sanitize_text_field( $event ) ] = sanitize_textarea_field( $chat_ids );
        }
        return $clean;
    }

    public function render() {
        $wc_events = get_option( 'multi_notif_bale_wc_events', [] );
        $event_destinations = get_option( self::$option_key, [] );
        ?>
        <div class="wrap">
            <h1>اعلان‌های فروشگاهی</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'multi_notif_settings_shop' ); ?>
                
                <h3>🛒 رویدادهای ووکامرس</h3>
                <p>رویدادهایی که می‌خواهید برای آن‌ها به بله اطلاع‌رسانی شود و مقصد اختصاصی آن‌ها:</p>
                <table class="form-table">
                <?php
                $events_list = [
                    'new_order'         => 'سفارش جدید',
                    'status_change'     => 'تغییر وضعیت سفارش',
                    'low_stock'         => 'موجودی کم',
                    'out_of_stock'      => 'اتمام موجودی',
                    'new_review'        => 'دیدگاه جدید',
                    'review_approved'   => 'تأیید دیدگاه',
                    'new_user'          => 'ثبت‌نام کاربر جدید',
                    'payment_reminder'  => 'یادآوری پرداخت',
                    'abandoned_cart'    => 'سبد خرید رهاشده',
                    'daily_sales_report'=> 'گزارش فروش روزانه',
                ];
                foreach ( $events_list as $key => $label ) {
                    $checked = in_array( $key, $wc_events ) ? 'checked' : '';
                    $chat_ids = $event_destinations[ $key ] ?? '';
                    ?>
                    <tr>
                        <th><?php echo esc_html( $label ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="multi_notif_bale_wc_events[]" value="<?php echo esc_attr( $key ); ?>" <?php echo $checked; ?> />
                                فعال
                            </label>
                        </td>
                        <td>
                            <input type="text" name="<?php echo self::$option_key; ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $chat_ids ); ?>" class="regular-text" placeholder="مقصد اختصاصی (خالی = پیش‌فرض)" style="direction:ltr;" />
                        </td>
                    </tr>
                    <?php
                }
                ?>
                </table>

                <br>
                <p><strong>وضعیت‌های سفارش برای اعلان تغییر وضعیت:</strong></p>
                <?php
                $statuses = wc_get_order_statuses();
                $active_statuses = get_option( 'multi_notif_bale_wc_statuses', [] );
                foreach ( $statuses as $slug => $name ) {
                    $slug = str_replace( 'wc-', '', $slug );
                    $checked = in_array( $slug, $active_statuses ) ? 'checked' : '';
                    echo '<label style="display:block; margin-bottom:4px;">';
                    echo '<input type="checkbox" name="multi_notif_bale_wc_statuses[]" value="' . esc_attr( $slug ) . '" ' . $checked . ' /> ';
                    echo esc_html( $name );
                    echo '</label>';
                }
                ?>

                <?php if ( class_exists( 'WeDevs_Dokan' ) ): ?>
                    <hr>
                    <h3>🏪 دکان (چندفروشندگی)</h3>
                    <?php $dokan_enabled = get_option( 'multi_notif_bale_dokan_enabled', 0 ); ?>
                    <label>
                        <input type="checkbox" name="multi_notif_bale_dokan_enabled" value="1" <?php checked( 1, $dokan_enabled ); ?> />
                        ارسال اعلان به فروشندگان (در صورت داشتن Chat ID)
                    </label>
                <?php endif; ?>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * دریافت مقصد اختصاصی برای یک رویداد خاص
     */
    public static function get_event_destination( $event ) {
        $destinations = get_option( self::$option_key, [] );
        return $destinations[ $event ] ?? '';
    }
}