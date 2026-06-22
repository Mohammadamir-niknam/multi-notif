<?php
class Multi_Notif_Dokan {
    public function __construct() {
        // اگر دکان فعال نیست، کاری نکن
        if ( ! class_exists( 'WeDevs_Dokan' ) ) return;

        // سفارش جدید برای فروشنده
        add_action( 'woocommerce_thankyou', [ $this, 'vendor_new_order' ], 20 );
        // تغییر وضعیت سفارش فروشنده
        add_action( 'woocommerce_order_status_changed', [ $this, 'vendor_status_changed' ], 20, 3 );
    }

    private function get_vendor_chat_id( $vendor_id ) {
        // فرض می‌کنیم chat_id فروشنده در user meta به اسم `multi_notif_bale_chat_id` ذخیره شده
        return get_user_meta( $vendor_id, 'multi_notif_bale_chat_id', true );
    }

    private function send_to_vendor( $vendor_id, $message ) {
        $chat_id = $this->get_vendor_chat_id( $vendor_id );
        if ( empty( $chat_id ) ) return;

        $token = Multi_Notif_Crypto::decrypt( get_option( 'multi_notif_bale_token', '' ) );
        if ( empty( $token ) ) return;

        Multi_Notif_Bale_API::send_message( $token, $chat_id, $message );
    }

    public function vendor_new_order( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        // دریافت فروشندگان این سفارش
        $vendor_ids = [];
        foreach ( $order->get_items() as $item ) {
            $product_id = $item->get_product_id();
            $vendor_id = get_post_field( 'post_author', $product_id );
            if ( ! empty( $vendor_id ) && dokan_is_user_seller( $vendor_id ) ) {
                $vendor_ids[ $vendor_id ] = true;
            }
        }
        foreach ( array_keys( $vendor_ids ) as $vid ) {
            $message = "🛒 *سفارش جدید در فروشگاه شما*\n";
            $message .= "شماره سفارش: #{$order_id}\n";
            $message .= "مبلغ: " . $order->get_total() . " " . get_woocommerce_currency() . "\n";
            $this->send_to_vendor( $vid, $message );
        }
    }

    public function vendor_status_changed( $order_id, $old_status, $new_status ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;
        $vendor_ids = [];
        foreach ( $order->get_items() as $item ) {
            $product_id = $item->get_product_id();
            $vendor_id = get_post_field( 'post_author', $product_id );
            if ( ! empty( $vendor_id ) && dokan_is_user_seller( $vendor_id ) ) {
                $vendor_ids[ $vendor_id ] = true;
            }
        }
        foreach ( array_keys( $vendor_ids ) as $vid ) {
            $message = "📦 *تغییر وضعیت سفارش شما*\n";
            $message .= "سفارش #{$order_id} به وضعیت {$new_status} تغییر کرد.\n";
            $this->send_to_vendor( $vid, $message );
        }
    }
}