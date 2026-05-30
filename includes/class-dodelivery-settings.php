<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DoDelivery_Settings {

	protected static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_settings_page' ) );
        add_action( 'wp_ajax_dodelivery_test_connection', array( $this, 'test_connection_ajax' ) );
	}

	public function add_settings_page( $settings ) {
		$settings[] = include DODELIVERY_PLUGIN_DIR . 'includes/class-dodelivery-wc-settings.php';
		return $settings;
	}

    public function test_connection_ajax() {
        check_ajax_referer( 'dodelivery_test_connection', 'security' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied' ) );
        }

        $base_url = sanitize_text_field( $_POST['base_url'] );
        $username = sanitize_text_field( $_POST['username'] );
        $password = sanitize_text_field( $_POST['password'] );
        $code     = sanitize_text_field( $_POST['code'] );

        // Try to login
        $result = DoDelivery_API::login( $base_url, $username, $password, $code );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        // Register webhook automatically after successful login
        $webhook_url = get_rest_url( null, 'dodelivery/v1/webhook' );
        DoDelivery_API::register_webhook( $webhook_url );

        wp_send_json_success( array( 'message' => 'Connection successful! Token saved and Webhook registered.' ) );
    }

}
