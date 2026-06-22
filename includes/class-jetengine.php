<?php
class Multi_Notif_JetEngine {
    public function __construct() {
        add_action( 'jet-engine/forms/handler/after-send', [ $this, 'handle' ], 10, 2 );
    }

    public function handle( $form_handler, $is_success ) {
        if ( ! $is_success ) return;

        $token    = get_option( 'multi_notif_bale_token', '' );
        $chat_ids = get_option( 'multi_notif_bale_chat_ids', '' );
        if ( empty( $token ) || empty( $chat_ids ) ) return;

        $form_name = $form_handler->get_form_settings( 'form_name' ) ?: 'فرم JetEngine';
        $raw_fields = $form_handler->get_field_values();
        $fields = [];
        foreach ( $raw_fields as $key => $value ) {
            if ( is_array( $value ) ) $value = implode( ', ', $value );
            $fields[] = [ 'title' => $key, 'value' => $value ];
        }

        $template = get_option( 'multi_notif_bale_template', "🔔 *فرم جدید* – {form_name}\n\n{all_fields}" );
        $message = $this->parse_template( $template, $form_name, $fields );

        $result = Multi_Notif_Bale_API::send_to_multiple( $token, $chat_ids, $message );

        $success = true;
        foreach ( $result as $r ) {
            if ( is_wp_error( $r ) || empty( json_decode( wp_remote_retrieve_body( $r ), true )['ok'] ) ) {
                $success = false;
                break;
            }
        }
        Multi_Notif_Logger::log( 'jetengine', $form_name, $message, $success ? 'success' : 'failed', json_encode( $result ) );
    }

    private function parse_template( $template, $form_name, $fields ) {
        $text = str_replace( '{form_name}', $form_name, $template );
        if ( strpos( $text, '{all_fields}' ) !== false ) {
            $all = '';
            foreach ( $fields as $field ) {
                $label = $field['title'] ?? 'بدون عنوان';
                $value = $field['value'] ?? '';
                $all .= "{$label}: {$value}\n";
            }
            $text = str_replace( '{all_fields}', $all, $text );
        }
        foreach ( $fields as $field ) {
            $label = $field['title'] ?? '';
            $value = $field['value'] ?? '';
            if ( ! empty( $label ) ) {
                $text = str_replace( '{' . $label . '}', $value, $text );
            }
        }
        return $text;
    }
}