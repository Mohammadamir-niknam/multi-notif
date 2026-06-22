<?php
class Multi_Notif_Reports {
    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_page' ] );
    }

    public function add_page() {
        add_submenu_page(
            'multi-notif',
            'گزارش‌ها',
            'گزارش‌ها',
            'manage_options',
            'multi-notif-logs',
            [ $this, 'render' ]
        );
    }

    public function render() {
        ?>
        <div class="wrap">
            <h1>گزارش‌های ارسال</h1>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr><th>نوع</th><th>عنوان</th><th>وضعیت</th><th>تاریخ</th></tr>
                </thead>
                <tbody>
                <?php
                $logs = Multi_Notif_Logger::get_logs( 50 );
                if ( empty( $logs ) ) {
                    echo '<tr><td colspan="4">هیچ گزارشی ثبت نشده است.</td></tr>';
                } else {
                    foreach ( $logs as $log ) {
                        $status_icon = ( $log->status === 'success' ) ? '✅' : '❌';
                        echo '<tr>';
                        echo '<td>' . esc_html( $log->type ) . '</td>';
                        echo '<td>' . esc_html( $log->title ) . '</td>';
                        echo '<td>' . $status_icon . ' ' . esc_html( $log->status ) . '</td>';
                        echo '<td>' . esc_html( $log->created_at ) . '</td>';
                        echo '</tr>';
                    }
                }
                ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}