<?php
/**
 * Plugin Name:       Relaunch – store migration for redesigns
 * Description:       Moves products, customers and orders from an old WooCommerce store into a newly built one, even when the data structure changed.
 * Version:           0.95.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            mrwebdesign
 * Text Domain:       relaunch
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * License:           GPL-2.0-or-later
 *
 * @package Relaunch
 */

defined( 'ABSPATH' ) || exit;

define( 'RELAUNCH_VERSION', '0.95.0' );
define( 'RELAUNCH_FILE', __FILE__ );
define( 'RELAUNCH_DIR', plugin_dir_path( __FILE__ ) );
define( 'RELAUNCH_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	function ( $class ) {
		if ( 0 !== strpos( $class, 'Relaunch\\' ) ) {
			return;
		}
		$path = RELAUNCH_DIR . 'includes/' . str_replace( '\\', '/', substr( $class, 9 ) ) . '.php';
		if ( is_readable( $path ) ) {
			require $path;
		}
	}
);

// Declare HPOS compatibility: Relaunch writes orders only through WooCommerce's own order classes.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

add_action( 'plugins_loaded', array( \Relaunch\Plugin::class, 'boot' ) );

// Switched off: no sync runs in the background any more. Turning the plugin back on doesn't
// restart it either; that is a button on the sync screen.
register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'relaunch_sync_tick' );
		$sync = get_option( 'relaunch_sync' );
		if ( is_array( $sync ) && ! empty( $sync['enabled'] ) ) {
			$sync['enabled']     = false;
			$sync['disabled_at'] = time();
			update_option( 'relaunch_sync', $sync, false );
		}
	}
);
