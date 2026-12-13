<?php
/**
 * Deleting the plugin removes Relaunch's own settings, its stored API keys and the ID map.
 * What was migrated stays: products, customers, orders, images, coupons and reviews are the
 * new store's data now.
 *
 * @package Relaunch
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

wp_clear_scheduled_hook( 'relaunch_sync_tick' );

// Options and transients: relaunch_connection (the keys), _scan, _mapping, _trial, _migrate,
// _runs, _check, _redirects, _sync and the small ones.
$relaunch_names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'relaunch\\_%' OR option_name LIKE '\\_transient\\_relaunch\\_%' OR option_name LIKE '\\_transient\\_timeout\\_relaunch\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
foreach ( $relaunch_names as $relaunch_name ) {
	if ( 0 === strpos( $relaunch_name, '_transient_timeout_' ) ) {
		continue;
	}
	if ( 0 === strpos( $relaunch_name, '_transient_' ) ) {
		delete_transient( substr( $relaunch_name, strlen( '_transient_' ) ) );
	} else {
		delete_option( $relaunch_name );
	}
}

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}relaunch_map" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange
