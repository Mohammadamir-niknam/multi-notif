<?php
class Multi_Notif_Logger {
    private static $table = 'multi_notif_logs';

    public static function install() {
        global $wpdb;
        $table = $wpdb->prefix . self::$table;
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(50) NOT NULL,
            title VARCHAR(255) DEFAULT '',
            message TEXT,
            status VARCHAR(20) NOT NULL DEFAULT 'success',
            response TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) $charset;";
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }

    public static function log( $type, $title, $message, $status = 'success', $response = '' ) {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . self::$table,
            [
                'type'    => sanitize_text_field( $type ),
                'title'   => sanitize_text_field( $title ),
                'message' => sanitize_textarea_field( $message ),
                'status'  => sanitize_text_field( $status ),
                'response'=> sanitize_textarea_field( $response ),
            ]
        );
    }

    public static function get_logs( $limit = 50 ) {
        global $wpdb;
        $table = $wpdb->prefix . self::$table;
        return $wpdb->get_results( "SELECT * FROM $table ORDER BY created_at DESC LIMIT " . intval( $limit ) );
    }
}