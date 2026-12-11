<?php
/**
 * Plugin Name:       Simplified Admin for WooCommerce
 * Plugin URI:        https://mrwebdesign.nl/
 * Description:       A cleaner, simpler WordPress admin for WooCommerce stores: a focused menu, your own branding and an easier variations editor. Keeps WordPress names and data.
 * Version:           0.1.0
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

define( 'SAWC_VERSION', '0.1.0' );
define( 'SAWC_FILE', __FILE__ );
define( 'SAWC_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAWC_URL', plugin_dir_url( __FILE__ ) );

require_once SAWC_DIR . 'includes/autoload.php';

// Declare compatibility with WooCommerce High-Performance Order Storage.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

add_action( 'plugins_loaded', array( \SimplifiedAdmin\Plugin::class, 'boot' ) );
