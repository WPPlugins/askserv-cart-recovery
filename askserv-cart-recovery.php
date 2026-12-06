<?php
/**
 * Plugin Name:       ASKSERV Cart Recovery
 * Description:       Recovers abandoned WooCommerce carts with reminder emails, a personal coupon, WhatsApp and SMS, and a clear report of the money that came back.
 * Version:           1.0.5
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            ASKSERV
 * Author URI:        https://ask-serv.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       askserv-cart-recovery
 * Domain Path:       /languages
 * WC requires at least: 8.5
 *
 * @package ASKSERV\CartRecovery
 */

defined( 'ABSPATH' ) || exit;

define( 'ASKSERV_CR_VERSION', '1.0.5' );
define( 'ASKSERV_CR_FILE', __FILE__ );
define( 'ASKSERV_CR_DIR', plugin_dir_path( __FILE__ ) );
define( 'ASKSERV_CR_URL', plugin_dir_url( __FILE__ ) );

// Shared ASKSERV admin design. The newest copy among active ASKSERV plugins is the one that loads.
require_once ASKSERV_CR_DIR . 'lib/askserv-ui/askserv-ui.php';

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'ASKSERV\\CartRecovery\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$name = strtolower( str_replace( array( $prefix, '_', '\\' ), array( '', '-', '/' ), $class_name ) );
		$file = ASKSERV_CR_DIR . 'includes/class-' . $name . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'ASKSERV\\CartRecovery\\Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ASKSERV\\CartRecovery\\Install', 'deactivate' ) );

// Declare compatibility with WooCommerce order storage and the checkout block.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		ASKSERV\CartRecovery\Plugin::instance();
	},
	20
);
