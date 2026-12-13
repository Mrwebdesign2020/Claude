<?php
/**
 * Removes the plugin's settings and per-user choices when the plugin is deleted.
 *
 * Product data is never touched. The swatch colours, photos and "Show as"
 * choices made in the variations editor stay with the products, so they are
 * still there if the plugin is installed again.
 *
 * @package SimplifiedAdmin
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the settings of the current site.
 */
function sawc_uninstall_site(): void {
	foreach ( array( 'sawc_branding', 'sawc_menu', 'sawc_menu_catalog', 'sawc_setup', 'sawc_swatches', 'sawc_usage', 'sawc_usage_id', 'sawc_usage_data' ) as $option ) {
		delete_option( $option );
	}
	wp_clear_scheduled_hook( 'sawc_usage_send' );
	// Usage data: when a new product was started, and that its setup time was counted.
	delete_post_meta_by_key( '_sawc_usage_start' );
	delete_post_meta_by_key( '_sawc_usage_timed' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $sawc_site_id ) {
		switch_to_blog( (int) $sawc_site_id );
		sawc_uninstall_site();
		restore_current_blog();
	}
} else {
	sawc_uninstall_site();
}

// User meta is shared by all sites of a network.
foreach ( array( 'sawc_full_menu', 'sawc_classic_variations', 'sawc_classic_product_editor', 'sawc_product_views', 'sawc_classic_orders', 'sawc_setup_notice_dismissed', 'sawc_feedback_dismissed', 'sawc_preview_role', 'sawc_previewed' ) as $sawc_meta_key ) {
	delete_metadata( 'user', 0, $sawc_meta_key, '', true );
}
