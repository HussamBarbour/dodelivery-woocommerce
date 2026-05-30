<?php
/**
 * Plugin Name: DoDelivery WooCommerce Integration
 * Plugin URI: https://github.com/HussamBarbour/dodelivery-woocommerce
 * Description: Integrates WooCommerce with the DoDelivery.me shipping service.
 * Version: 1.0.0
 * Author: Hussam Barbour
 * Text Domain: dodelivery-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define plugin constants
define( 'DODELIVERY_PLUGIN_FILE', __FILE__ );
define( 'DODELIVERY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DODELIVERY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'DODELIVERY_VERSION', '1.0.0' );

/**
 * Main wrapper class
 */
class DoDelivery_WooCommerce {

	/**
	 * Instance of this class.
	 */
	protected static $instance = null;

	/**
	 * Return an instance of this class.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Include required core files used in admin and on the frontend.
	 */
	private function includes() {
		require_once DODELIVERY_PLUGIN_DIR . 'includes/class-dodelivery-api.php';
		require_once DODELIVERY_PLUGIN_DIR . 'includes/class-dodelivery-settings.php';
		require_once DODELIVERY_PLUGIN_DIR . 'includes/class-dodelivery-order-integration.php';
		require_once DODELIVERY_PLUGIN_DIR . 'includes/class-dodelivery-webhook.php';
	}

	/**
	 * Hooking initializations.
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'init_plugin' ) );
	}

	/**
	 * Init plugin when plugins are loaded
	 */
	public function init_plugin() {
		// Check if WooCommerce is active
		if ( class_exists( 'WooCommerce' ) ) {
			DoDelivery_Settings::get_instance();
			DoDelivery_Order_Integration::get_instance();
			DoDelivery_Webhook::get_instance();
		} else {
            add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
        }
	}

    /**
     * Admin notice if WooCommerce is missing
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="error">
            <p><?php _e( 'DoDelivery WooCommerce Integration requires WooCommerce to be installed and active.', 'dodelivery-woocommerce' ); ?></p>
        </div>
        <?php
    }
}

/**
 * Initialize the plugin.
 */
function dodelivery_woocommerce_init() {
	DoDelivery_WooCommerce::get_instance();
}
add_action( 'plugins_loaded', 'dodelivery_woocommerce_init' );

// Load plugin text domain
add_action( 'init', 'dodelivery_load_textdomain' );
function dodelivery_load_textdomain() {
	load_plugin_textdomain( 'dodelivery-woocommerce', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

// Activation hook
register_activation_hook( __FILE__, 'dodelivery_activate_plugin' );
function dodelivery_activate_plugin() {
    // We can register the webhook endpoint with DoDelivery here if we have credentials, 
    // but typically user needs to insert credentials first.
}
