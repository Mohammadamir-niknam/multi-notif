<?php
class Multi_Notif_Form_Scanner {

    /**
     * دریافت همهٔ فرم‌های شناسایی‌شده در سایت
     *
     * @return array هر آیتم شامل: id, type, name
     */
    public static function get_all_forms() {
        $forms = [];

        // ۱. Elementor Pro (همهٔ فرم‌ها، حتی آنهایی که در صفحه هستند)
        if ( did_action( 'elementor_pro/init' ) ) {
            $forms = array_merge( $forms, self::get_elementor_forms_all() );
        }

        // ۲. Contact Form 7
        if ( defined( 'WPCF7_VERSION' ) ) {
            $forms = array_merge( $forms, self::get_cf7_forms() );
        }

        // ۳. WPForms
        if ( function_exists( 'wpforms' ) ) {
            $forms = array_merge( $forms, self::get_wpforms_forms() );
        }

        // ۴. Gravity Forms
        if ( class_exists( 'GFAPI' ) ) {
            $forms = array_merge( $forms, self::get_gravity_forms() );
        }

        // ۵. JetEngine
        if ( function_exists( 'jet_engine' ) ) {
            $forms = array_merge( $forms, self::get_jetengine_forms() );
        }

        return $forms;
    }

    // ==================== Elementor Pro (همهٔ فرم‌ها) ====================
    private static function get_elementor_forms_all() {
        $forms = [];
        // فرم‌های قالب مجزا (مثل قبل)
        $posts = get_posts( [
            'post_type'   => 'elementor_library',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query'  => [ [ 'key' => '_elementor_template_type', 'value' => 'form' ] ],
        ] );
        foreach ( $posts as $post ) {
            $forms[] = [
                'id'   => 'elementor_' . $post->ID,
                'type' => 'elementor',
                'name' => $post->post_title,
            ];
        }

        // فرم‌های داخل صفحات (ویجت Form)
        $pages = get_posts( [
            'post_type'   => [ 'page', 'post', 'product' ],
            'post_status' => 'publish',
            'numberposts' => -1,
        ] );
        foreach ( $pages as $page ) {
            $elementor_data = get_post_meta( $page->ID, '_elementor_data', true );
            if ( empty( $elementor_data ) || ! is_string( $elementor_data ) ) continue;
            $elements = json_decode( $elementor_data, true );
            if ( ! is_array( $elements ) ) continue;
            $page_forms = self::extract_forms_from_elements( $elements );
            foreach ( $page_forms as $form ) {
                $forms[] = [
                    'id'   => 'elementor_page_' . $page->ID . '_' . $form['id'],
                    'type' => 'elementor',
                    'name' => 'فرم ' . $form['id'] . ' در ' . $page->post_title,
                ];
            }
        }

        return $forms;
    }

    private static function extract_forms_from_elements( $elements ) {
        $forms = [];
        foreach ( $elements as $element ) {
            if ( isset( $element['widgetType'] ) && $element['widgetType'] === 'form' ) {
                $forms[] = $element;
            }
            if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
                $forms = array_merge( $forms, self::extract_forms_from_elements( $element['elements'] ) );
            }
        }
        return $forms;
    }

    // ==================== Contact Form 7 ====================
    private static function get_cf7_forms() {
        $forms = [];
        $cf7_forms = WPCF7_ContactForm::find();
        foreach ( $cf7_forms as $form ) {
            $forms[] = [
                'id'   => 'cf7_' . $form->id(),
                'type' => 'cf7',
                'name' => $form->title(),
            ];
        }
        return $forms;
    }

    // ==================== WPForms ====================
    private static function get_wpforms_forms() {
        $forms = [];
        if ( function_exists( 'wpforms' ) ) {
            $wpforms = wpforms()->form->get();
            foreach ( $wpforms as $form ) {
                $forms[] = [
                    'id'   => 'wpforms_' . $form->ID,
                    'type' => 'wpforms',
                    'name' => $form->post_title,
                ];
            }
        }
        return $forms;
    }

    // ==================== Gravity Forms ====================
    private static function get_gravity_forms() {
        $forms = [];
        $gravity_forms = GFAPI::get_forms();
        foreach ( $gravity_forms as $form ) {
            $forms[] = [
                'id'   => 'gravity_' . $form['id'],
                'type' => 'gravity',
                'name' => $form['title'],
            ];
        }
        return $forms;
    }

    // ==================== JetEngine ====================
    private static function get_jetengine_forms() {
        // در JetEngine معمولاً فرم‌ها به‌عنوان پست تایپ jet-engine-forms ذخیره می‌شوند (بستگی به نسخه دارد)
        $forms = [];
        $posts = get_posts( [
            'post_type'   => 'jet-engine-forms',
            'post_status' => 'publish',
            'numberposts' => -1,
        ] );
        foreach ( $posts as $post ) {
            $forms[] = [
                'id'   => 'jetengine_' . $post->ID,
                'type' => 'jetengine',
                'name' => $post->post_title,
            ];
        }
        return $forms;
    }
}