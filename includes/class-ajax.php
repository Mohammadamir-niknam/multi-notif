<?php
class Multi_Notif_Ajax {
    public function __construct() {
        add_action( 'wp_ajax_multi_notif_check_token', [ $this, 'check_token' ] );
        add_action( 'wp_ajax_multi_notif_scan_chat', [ $this, 'scan_chat_id' ] );
        add_action( 'wp_ajax_multi_notif_send_test', [ $this, 'send_test' ] );
        add_action( 'wp_ajax_multi_notif_test_connection', [ $this, 'test_connection' ] );
    }

    private function verify() {
        if ( ! check_ajax_referer( 'multi_notif_common_nonce', '_ajax_nonce', false ) ) {
            wp_send_json_error( 'خطای امنیتی. صفحه را رفرش کنید.' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'دسترسی غیرمجاز.' );
        }
    }

    public function check_token() {
        $this->verify();
        $token = sanitize_text_field( $_POST['token'] ?? '' );
        if ( empty( $token ) ) wp_send_json_error( 'توکن را وارد کنید.' );
        $res = Multi_Notif_Bale_API::get_me( $token );
        if ( is_wp_error( $res ) ) wp_send_json_error( 'ارتباط با بله برقرار نشد.' );
        $body = json_decode( wp_remote_retrieve_body( $res ), true );
        if ( ! empty( $body['ok'] ) && ! empty( $body['result']['username'] ) ) {
            wp_send_json_success( [ 'name' => $body['result']['first_name'] . ' (@' . $body['result']['username'] . ')' ] );
        } else {
            wp_send_json_error( 'توکن معتبر نیست.' );
        }
    }

    public function scan_chat_id() {
        $this->verify();
        $token = sanitize_text_field( $_POST['token'] ?? '' );
        if ( empty( $token ) ) wp_send_json_error( 'توکن نامشخص است.' );
        $res = Multi_Notif_Bale_API::get_updates( $token );
        if ( is_wp_error( $res ) ) wp_send_json_error( 'خطا در دریافت آپدیت‌ها.' );
        $body = json_decode( wp_remote_retrieve_body( $res ), true );
        if ( empty( $body['ok'] ) || empty( $body['result'] ) ) {
            wp_send_json_error( 'مقصدی پیدا نشد. ابتدا ربات را به گروه، کانال یا پیوی اضافه کنید و یک پیام ارسال کنید.' );
        }
        $updates = array_reverse( $body['result'] );
        foreach ( $updates as $update ) {
            if ( ! empty( $update['message']['chat']['type'] ) ) {
                $chat    = $update['message']['chat'];
                $chat_id = $chat['id'];
                $type    = $chat['type'];

                if ( $type === 'private' ) {
                    $title = $chat['first_name'] ?? 'کاربر';
                    if ( ! empty( $chat['username'] ) ) $title .= ' (@' . $chat['username'] . ')';
                } elseif ( $type === 'channel' ) {
                    $title = $chat['title'] ?? 'کانال';
                } else {
                    $title = $chat['title'] ?? 'گروه';
                }

                // ذخیره به‌صورت ساده (بدون رمزنگاری)
                update_option( 'multi_notif_bale_chat_ids', $chat_id );
                update_option( 'multi_notif_bale_token', $token );

                wp_send_json_success( [
                    'id'    => $chat_id,
                    'title' => $title,
                    'type'  => $type,
                ] );
            }
        }
        wp_send_json_error( 'مقصدی یافت نشد.' );
    }

    public function send_test() {
        $this->verify();
        $token   = sanitize_text_field( $_POST['token'] ?? '' );
        $chat_id = sanitize_text_field( $_POST['chat_id'] ?? '' );
        if ( empty( $token ) || empty( $chat_id ) ) wp_send_json_error( 'اطلاعات ناقص است.' );
        $res = Multi_Notif_Bale_API::send_message( $token, $chat_id, "✅ تست اتصال با موفقیت انجام شد." );
        if ( is_wp_error( $res ) ) wp_send_json_error( 'خطا در ارسال.' );
        $body = json_decode( wp_remote_retrieve_body( $res ), true );
        if ( ! empty( $body['ok'] ) ) {
            wp_send_json_success();
        } else {
            wp_send_json_error( $body['description'] ?? 'خطای نامشخص.' );
        }
    }

    public function test_connection() {
        $this->verify();

        $token = get_option( 'multi_notif_bale_token', '' );
        $chat_ids_raw = get_option( 'multi_notif_bale_chat_ids', '' );

        if ( empty( $token ) || empty( $chat_ids_raw ) ) {
            wp_send_json_error( 'ابتدا توکن و مقصد پیام را تنظیم و ذخیره کنید.' );
        }

        $ids = preg_split( '/[\s,]+/', $chat_ids_raw, -1, PREG_SPLIT_NO_EMPTY );
        $first_id = $ids[0] ?? '';

        if ( empty( $first_id ) ) {
            wp_send_json_error( 'مقصد پیام معتبر نیست.' );
        }

        $res = Multi_Notif_Bale_API::send_message(
            $token,
            $first_id,
            "✅ تست اتصال Multi-Notif با موفقیت انجام شد.\nهمه چیز آماده است."
        );

        if ( is_wp_error( $res ) ) {
            wp_send_json_error( 'ارتباط با سرور بله برقرار نشد.' );
        }

        $body = json_decode( wp_remote_retrieve_body( $res ), true );
        if ( ! empty( $body['ok'] ) ) {
            wp_send_json_success( [ 'message' => 'پیام تست با موفقیت به گروه ارسال شد.' ] );
        } else {
            $error = $body['description'] ?? 'خطای نامشخص';
            wp_send_json_error( "خطا از سمت بله: {$error}" );
        }
    }
}