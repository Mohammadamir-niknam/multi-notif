<?php
class Multi_Notif_Queue {
    private static $table = 'multi_notif_queue';
    private static $cron_hook = 'multi_notif_process_queue';

    public static function install() {
        global $wpdb;
        $table = $wpdb->prefix . self::$table;
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            token TEXT NOT NULL,
            chat_ids TEXT NOT NULL,
            message TEXT NOT NULL,
            attempts INT DEFAULT 0,
            max_attempts INT DEFAULT 3,
            status VARCHAR(20) DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            last_attempt DATETIME NULL
        ) $charset;";
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );

        if ( ! wp_next_scheduled( self::$cron_hook ) ) {
            wp_schedule_event( time(), 'five_minutes', self::$cron_hook );
        }
    }

    public static function add( $token, $chat_ids, $message ) {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . self::$table,
            [
                'token'    => $token,
                'chat_ids' => is_array( $chat_ids ) ? implode( ',', $chat_ids ) : $chat_ids,
                'message'  => $message,
            ]
        );
    }

    public static function process() {
        global $wpdb;
        $table = $wpdb->prefix . self::$table;
        $items = $wpdb->get_results( "SELECT * FROM $table WHERE status = 'pending' AND attempts < max_attempts ORDER BY created_at ASC LIMIT 10" );
        foreach ( $items as $item ) {
            $token    = Multi_Notif_Crypto::decrypt( $item->token );
            $chat_ids = explode( ',', $item->chat_ids );
            $sent = 0;
            foreach ( $chat_ids as $cid ) {
                $res = Multi_Notif_Bale_API::send_message( $token, trim( $cid ), $item->message );
                if ( ! is_wp_error( $res ) && json_decode( wp_remote_retrieve_body( $res ), true )['ok'] ) {
                    $sent++;
                }
            }
            if ( $sent === count( $chat_ids ) ) {
                $wpdb->update( $table, [ 'status' => 'sent' ], [ 'id' => $item->id ] );
                Multi_Notif_Logger::log( 'queue', 'ارسال از صف', $item->message, 'success' );
            } else {
                $wpdb->update( $table, [ 'attempts' => $item->attempts + 1, 'last_attempt' => current_time( 'mysql' ) ], [ 'id' => $item->id ] );
                if ( ( $item->attempts + 1 ) >= $item->max_attempts ) {
                    $wpdb->update( $table, [ 'status' => 'failed' ], [ 'id' => $item->id ] );
                    Multi_Notif_Logger::log( 'queue', 'ارسال از صف (شکست)', $item->message, 'failed' );
                }
            }
        }
    }

    public static function deactivate() {
        wp_clear_scheduled_hook( self::$cron_hook );
    }

    public static function schedule_cron() {
        if ( ! wp_next_scheduled( self::$cron_hook ) ) {
            wp_schedule_event( time(), 'five_minutes', self::$cron_hook );
        }
    }
}

// افزودن بازهٔ ۵ دقیقه‌ای به cron
add_filter( 'cron_schedules', function( $schedules ) {
    $schedules['five_minutes'] = [
        'interval' => 300,
        'display'  => 'هر ۵ دقیقه'
    ];
    return $schedules;
});

// اتصال به cron
add_action( 'multi_notif_process_queue', [ 'Multi_Notif_Queue', 'process' ] );