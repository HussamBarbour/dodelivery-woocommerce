<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DoDelivery_Webhook {

	protected static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes() {
		register_rest_route( 'dodelivery/v1', '/webhook', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'handle_webhook' ),
			'permission_callback' => '__return_true', // DoDelivery might hit this without WP auth
		) );
	}

	public function handle_webhook( WP_REST_Request $request ) {
		$params = $request->get_json_params();

        // Check if an order number is provided in webhook payload
		if ( isset( $params['order_number'] ) || isset( $params['order_id'] ) ) {

            // The webhook structure might differ based on API, assuming it sends order_number
            $dodelivery_order_id = isset( $params['order_id'] ) ? sanitize_text_field( $params['order_id'] ) : '';
            $order_number = isset( $params['order_number'] ) ? sanitize_text_field( $params['order_number'] ) : '';
            $status = isset( $params['status'] ) ? sanitize_text_field( $params['status'] ) : '';

            // Find WC Order by _dodelivery_order_id if possible, or by our order_number
            $wc_order = null;

            if ( $order_number ) {
                $order_id_int = wc_seq_order_number_pro()->find_order_by_order_number( $order_number );
                if ( ! $order_id_int ) {
                    // Fallback to straight ID if plugin not used
                    $order_id_int = $order_number;
                }
                $wc_order = wc_get_order( $order_id_int );
            }

            if ( $wc_order && $status ) {
                $wc_order->add_order_note( sprintf( __( 'DoDelivery webhook update received. New status: %s', 'dodelivery-woocommerce' ), $status ) );
                
                // Example status mapping (adjust according to accurate dodelivery statuses)
                /*
                if ( $status === 'delivered' ) {
                    $wc_order->update_status( 'completed', __( 'Order delivered via DoDelivery.', 'dodelivery-woocommerce' ) );
                }
                */
            }

            return new WP_REST_Response( array( 'success' => true ), 200 );
		}

		return new WP_REST_Response( array( 'success' => false, 'message' => 'Invalid data.' ), 400 );
	}
}
