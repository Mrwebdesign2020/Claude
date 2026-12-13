<?php
/**
 * Plugin Name:       Simplified Admin for WooCommerce
 * Plugin URI:        https://mrwebdesign.nl/
 * Description:       A cleaner, simpler WordPress admin for WooCommerce stores: a focused menu, your own branding and an easier variations editor. Keeps WordPress names and data.
 * Version:           0.11.2
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            mrwebdesign
 * Author URI:        https://mrwebdesign.nl/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simplified-admin-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 9.0
 * WC tested up to:   11.3
 *
 * @package SimplifiedAdmin
 */

defined( 'ABSPATH' ) || exit;

define( 'SAWC_VERSION', '0.11.2' );
define( 'SAWC_FILE', __FILE__ );
define( 'SAWC_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAWC_URL', plugin_dir_url( __FILE__ ) );

// Where anonymous usage reports go, only after an administrator opts in.
// A define in wp-config.php wins; empty turns usage data off.
defined( 'SAWC_USAGE_ENDPOINT' ) || define( 'SAWC_USAGE_ENDPOINT', 'https://simplified-admin.com/wp-json/sawc-usage/v1/report' );

// Booking page for the feedback call offered at the end of setup. Empty hides the offer.
defined( 'SAWC_FEEDBACK_CALL_URL' ) || define( 'SAWC_FEEDBACK_CALL_URL', 'https://tidycal.com/mrwebdesign/simplified-admin-feedback' );

require_once SAWC_DIR . 'includes/autoload.php';

// A new site opens the setup screen once after activation.
register_activation_hook( __FILE__, array( \SimplifiedAdmin\Setup\Setup::class, 'activate' ) );

// Tell WooCommerce which of its features this plugin works with.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			// Orders are only ever read through WooCommerce's own classes.
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			// Cart and checkout are left alone.
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
			// The product editor builds on the classic product screen, not on WooCommerce's block-based one.
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'product_block_editor', __FILE__, false );
		}
	}
);

// Stop the weekly usage report while the plugin is off; it is scheduled again on the next admin visit.
register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'sawc_usage_send' );
	}
);

add_action( 'plugins_loaded', array( \SimplifiedAdmin\Plugin::class, 'boot' ) );
