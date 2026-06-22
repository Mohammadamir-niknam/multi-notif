<?php
class Multi_Notif_WooCommerce {
    private static $option_events = 'multi_notif_bale_wc_events';
    private static $option_statuses = 'multi_notif_bale_wc_statuses';

    public function __construct() {
        add_action( 'woocommerce_thankyou', [ $this, 'new_order' ], 10, 1 );
        add_action( 'woocommerce_order_status_changed', [ $this, 'status_changed' ], 10, 3 );
        add_action( 'woocommerce_low_stock', [ $this, 'low_stock' ] );
        add_action( 'woocommerce_no_stock', [ $this, 'out_of_stock' ] );
        add_action( 'comment_post', [ $this, 'new_review' ], 10, 3 );
        add_action( 'wp_set_comment_status', [ $this, 'review_approved' ], 10, 2 );
        add_action( 'user_register', [ $this, 'new_user' ] );
        add_action( 'multi_notif_daily_reminder', [ $this, 'payment_reminder' ] );
        add_action( 'multi_notif_daily_abandoned_cart', [ $this, 'abandoned_cart' ] );
        add_action( 'multi_notif_daily_sales_report', [ $this, 'daily_sales_report' ] );

        if ( ! wp_next_scheduled( 'multi_notif_daily_reminder' ) ) {
            wp_schedule_event( strtotime( '09:00:00' ), 'daily', 'multi_notif_daily_reminder' );
        }
        if ( ! wp_next_scheduled( 'multi_notif_daily_abandoned_cart' ) ) {
            wp_schedule_event( strtotime( '10:00:00' ), 'daily', 'multi_notif_daily_abandoned_cart' );
        }
        if ( ! wp_next_scheduled( 'multi_notif_daily_sales_report' ) ) {
            wp_schedule_event( strtotime( '23:59:00' ), 'daily', 'multi_notif_daily_sales_report' );
        }
    }

    private function should_send( $event ) {
        $events = get_option( self::$option_events, [] );
        return in_array( $event, $events );
    }

    private function get_final_chat_ids( $event ) {
        $custom = Multi_Notif_Shop_Settings::get_event_destination( $event );
        return ! empty( $custom ) ? $custom : get_option( 'multi_notif_bale_chat_ids', '' );
    }

    private function get_token() {
        return Multi_Notif_Crypto::decrypt( get_option( 'multi_notif_bale_token', '' ) );
    }

    private function send( $event, $message ) {
        $token = $this->get_token();
        $chat_ids = $this->get_final_chat_ids( $event );
        if ( empty( $token ) || empty( $chat_ids ) ) return;

        $result = Multi_Notif_Bale_API::send_to_multiple( $token, $chat_ids, $message );
        $success = true;
        foreach ( $result as $r ) {
            if ( is_wp_error( $r ) || empty( json_decode( wp_remote_retrieve_body( $r ), true )['ok'] ) ) {
                $success = false;
                break;
            }
        }
        if ( ! $success ) {
            Multi_Notif_Queue::add( $token, $chat_ids, $message );
        }
        Multi_Notif_Logger::log( 'woocommerce', "اعلان {$event}", $message, $success ? 'success' : 'failed' );
    }

    // رویدادها
    public function new_order( $order_id ) {
        if ( ! $this->should_send( 'new_order' ) ) return;
        $order = wc_get_order( $order_id );
        $items = [];
        foreach ( $order->get_items() as $item ) {
            $items[] = $item->get_name() . ' × ' . $item->get_quantity();
        }
        $message = "🛒 *سفارش جدید*\n";
        $message .= "شماره سفارش: #{$order_id}\n";
        $message .= "مبلغ: " . $order->get_total() . " " . get_woocommerce_currency() . "\n";
        $message .= "محصولات: " . implode( ', ', $items ) . "\n";
        $message .= "نام: " . $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() . "\n";
        $message .= "تلفن: " . $order->get_billing_phone() . "\n";
        $this->send( 'new_order', $message );
    }

    public function status_changed( $order_id, $old_status, $new_status ) {
        if ( ! $this->should_send( 'status_change' ) ) return;
        $allowed = get_option( self::$option_statuses, [] );
        if ( ! in_array( $new_status, $allowed ) ) return;
        $order = wc_get_order( $order_id );
        $message = "📦 *تغییر وضعیت سفارش*\n";
        $message .= "سفارش #{$order_id} از {$old_status} به {$new_status} تغییر کرد.\n";
        $message .= "مبلغ: " . $order->get_total() . " " . get_woocommerce_currency() . "\n";
        $message .= "نام: " . $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() . "\n";
        $this->send( 'status_change', $message );
    }

    public function low_stock( $product_id ) {
        if ( ! $this->should_send( 'low_stock' ) ) return;
        $product = wc_get_product( $product_id );
        $message = "⚠️ *هشدار موجودی کم*\n";
        $message .= "محصول: " . $product->get_name() . "\n";
        $message .= "موجودی: " . $product->get_stock_quantity() . "\n";
        $this->send( 'low_stock', $message );
    }

    public function out_of_stock( $product_id ) {
        if ( ! $this->should_send( 'out_of_stock' ) ) return;
        $product = wc_get_product( $product_id );
        $message = "❌ *اتمام موجودی*\n";
        $message .= "محصول: " . $product->get_name() . "\n";
        $this->send( 'out_of_stock', $message );
    }

    public function new_review( $comment_id, $approved, $commentdata ) {
        if ( ! $this->should_send( 'new_review' ) ) return;
        if ( 'product' !== get_post_type( $commentdata['comment_post_ID'] ) ) return;
        $message = "💬 *دیدگاه جدید*\n";
        $message .= "محصول: " . get_the_title( $commentdata['comment_post_ID'] ) . "\n";
        $message .= "نویسنده: {$commentdata['comment_author']}\n";
        $message .= "متن: " . mb_substr( $commentdata['comment_content'], 0, 200 ) . "\n";
        $this->send( 'new_review', $message );
    }

    public function review_approved( $comment_id, $status ) {
        if ( ! $this->should_send( 'review_approved' ) ) return;
        if ( $status !== 'approve' ) return;
        $comment = get_comment( $comment_id );
        if ( 'product' !== get_post_type( $comment->comment_post_ID ) ) return;
        $message = "✅ *دیدگاه تأیید شد*\n";
        $message .= "محصول: " . get_the_title( $comment->comment_post_ID ) . "\n";
        $this->send( 'review_approved', $message );
    }

    public function new_user( $user_id ) {
        if ( ! $this->should_send( 'new_user' ) ) return;
        $user = get_userdata( $user_id );
        $message = "👤 *ثبت‌نام جدید*\n";
        $message .= "نام: " . $user->display_name . "\n";
        $message .= "ایمیل: " . $user->user_email . "\n";
        $this->send( 'new_user', $message );
    }

    public function payment_reminder() {
        if ( ! $this->should_send( 'payment_reminder' ) ) return;
        $orders = wc_get_orders( [ 'status' => 'pending', 'limit' => 50 ] );
        foreach ( $orders as $order ) {
            $message = "💳 *یادآوری پرداخت*\n";
            $message .= "سفارش #{$order->get_id()} هنوز پرداخت نشده است.\n";
            $message .= "مبلغ: " . $order->get_total() . " " . get_woocommerce_currency() . "\n";
            $this->send( 'payment_reminder', $message );
        }
    }

    public function abandoned_cart() {
        if ( ! $this->should_send( 'abandoned_cart' ) ) return;
        global $wpdb;
        $session_table = $wpdb->prefix . 'woocommerce_sessions';
        $timeout = time() - 3600;
        $results = $wpdb->get_results( "SELECT session_key, session_value FROM $session_table WHERE session_expiry < $timeout" );
        $count = 0;
        foreach ( $results as $row ) {
            $session = maybe_unserialize( $row->session_value );
            if ( ! empty( $session['cart'] ) ) $count++;
        }
        if ( $count > 0 ) {
            $message = "🛒 *سبد خرید رهاشده*\n";
            $message .= "تعداد سبدهای رها‌شده: {$count}\n";
            $this->send( 'abandoned_cart', $message );
        }
    }

    public function daily_sales_report() {
        if ( ! $this->should_send( 'daily_sales_report' ) ) return;
        $today = date( 'Y-m-d' );
        $orders = wc_get_orders( [ 'date_created' => $today, 'limit' => -1 ] );
        $total = 0;
        $count = count( $orders );
        foreach ( $orders as $o ) $total += $o->get_total();
        $message = "📊 *گزارش فروش روزانه*\n";
        $message .= "تاریخ: {$today}\n";
        $message .= "تعداد سفارش: {$count}\n";
        $message .= "جمع فروش: " . number_format( $total ) . " " . get_woocommerce_currency() . "\n";
        $this->send( 'daily_sales_report', $message );
    }
}