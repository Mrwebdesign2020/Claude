<?php
/**
 * Removes the plugin's options and user meta when the plugin is deleted.
 * Product data is never touched: the plugin stores none of its own.
 *
 * @package SimplifiedAdmin
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'sawc_branding' );
delete_option( 'sawc_menu' );
delete_metadata( 'user', 0, 'sawc_full_menu', '', true );
