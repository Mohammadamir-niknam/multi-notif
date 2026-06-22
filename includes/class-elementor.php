<?php
class Multi_Notif_Elementor {
    public function __construct() {
        add_action( 'elementor_pro/forms/new_record', [ $this, 'handle' ], 10, 2 );
    }

    public function handle( $record, $handler ) {
        $token    = get_option( 'multi_notif_bale_token', '' );
        $chat_ids = get_option( 'multi_notif_bale_chat_ids', '' );

        if ( empty( $token ) || empty( $chat_ids ) ) return;

        $template = get_option( 'multi_notif_bale_template', "🔔 *فرم جدید* – {form_name}\n\n{all_fields}" );
        $message  = $this->parse_template( $template, $record );

        $result = Multi_Notif_Bale_API::send_to_multiple( $token, $chat_ids, $message );

        // ثبت لاگ
        $form_name = $record->get_form_settings( 'form_name' );
        $success = true;
        foreach ( $result as $r ) {
            if ( is_wp_error( $r ) || empty( json_decode( wp_remote_retrieve_body( $r ), true )['ok'] ) ) {
                $success = false;
                break;
            }
        }
        Multi_Notif_Logger::log( 'elementor', $form_name, $message, $success ? 'success' : 'failed', json_encode( $result ) );
    }

    private function parse_template( $template, $record ) {
        $form_name = $record->get_form_settings( 'form_name' );
        $fields    = $record->get( 'fields' );
        $text = str_replace( '{form_name}', $form_name, $template );
        if ( strpos( $text, '{all_fields}' ) !== false ) {
            $all = '';
            foreach ( $fields as $field ) {
                $label = $field['title'] ?? $field['label'] ?? 'بدون عنوان';
                $value = $field['value'] ?? '';
                if ( is_array( $value ) ) $value = implode( ', ', $value );
                $all .= "{$label}: {$value}\n";
            }
            $text = str_replace( '{all_fields}', $all, $text );
        }
        foreach ( $fields as $field ) {
            $label = $field['title'] ?? $field['label'] ?? '';
            $value = $field['value'] ?? '';
            if ( is_array( $value ) ) $value = implode( ', ', $value );
            if ( ! empty( $label ) ) {
                $text = str_replace( '{' . $label . '}', $value, $text );
            }
        }
        return $text;
    }
}