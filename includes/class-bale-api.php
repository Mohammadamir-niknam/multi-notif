<?php
class Multi_Notif_Bale_API {

    /**
     * تبدیل رشتهٔ مقصدها (با کاما یا خط جدید) به آرایه
     */
    private static function parse_chat_ids( $chat_ids ) {
        if ( is_array( $chat_ids ) ) {
            return $chat_ids;
        }
        // جدا کردن با کاما، خط جدید یا فاصله‌های خالی
        $ids = preg_split( '/[\s,]+/', (string) $chat_ids, -1, PREG_SPLIT_NO_EMPTY );
        return array_map( 'trim', $ids );
    }

    /**
     * ارسال یک پیام به یک مقصد
     */
    public static function send_message( $token, $chat_id, $text ) {
        return wp_remote_post( "https://tapi.bale.ai/bot{$token}/sendMessage", [
            'body'    => json_encode( [
                'chat_id' => $chat_id,
                'text'    => $text,
            ] ),
            'headers' => [ 'Content-Type' => 'application/json' ],
            'timeout' => 15,
        ] );
    }

    /**
     * ارسال یک پیام به چند مقصد
     */
    public static function send_to_multiple( $token, $chat_ids, $text ) {
        $ids = self::parse_chat_ids( $chat_ids );
        $results = [];
        foreach ( $ids as $id ) {
            if ( empty( $id ) ) continue;
            $results[ $id ] = self::send_message( $token, $id, $text );
        }
        return $results;
    }

    /**
     * دریافت اطلاعات ربات (برای بررسی توکن)
     */
    public static function get_me( $token ) {
        return wp_remote_get( "https://tapi.bale.ai/bot{$token}/getMe", [ 'timeout' => 10 ] );
    }

    /**
     * دریافت آخرین آپدیت‌ها (برای اسکن مقصد)
     */
    public static function get_updates( $token, $limit = 10, $timeout = 5 ) {
        return wp_remote_get(
            "https://tapi.bale.ai/bot{$token}/getUpdates?limit={$limit}&timeout={$timeout}",
            [ 'timeout' => 10 ]
        );
    }
}