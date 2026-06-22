<?php
class Multi_Notif_CF7 {
    public function __construct() {
        add_action( 'wpcf7_mail_sent', [ $this, 'handle' ] );
    }

    public function handle( $contact_form ) {
        $submission = WPCF7_Submission::get_instance();
        if ( ! $submission ) return;

        $token    = get_option( 'multi_notif_bale_token', '' );
        $chat_ids = get_option( 'multi_notif_bale_chat_ids', '' );
        if ( empty( $token ) || empty( $chat_ids ) ) return;

        $data = $submission->get_posted_data();
        $fields = [];
        foreach ( $data as $key => $value ) {
            if ( is_array( $value ) ) $value = implode( ', ', $value );
            $fields[] = [ 'title' => $key, 'value' => $value ];
        }

        $template = get_option( 'multi_notif_bale_template', "🔔 *فرم جدید* – {form_name}\n\n{all_fields}" );
        $form_name = $contact_form->title();
        $message = $this->parse_template( $template, $form_name, $fields );

        $result = Multi_Notif_Bale_API::send_to_multiple( $token, $chat_ids, $message );

        $success = true;
        foreach ( $result as $r ) {
            if ( is_wp_error( $r ) || empty( json_decode( wp_remote_retrieve_body( $r ), true )['ok'] ) ) {
                $success = false;
                break;
            }
        }
        Multi_Notif_Logger::log( 'cf7', $form_name, $message, $success ? 'success' : 'failed', json_encode( $result ) );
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