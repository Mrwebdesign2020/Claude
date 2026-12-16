<?php
/**
 * Plugin Name: Relaunch freeze (old store)
 * Description: Closes the OLD store for the go-live switch: visitors get a short "back soon" page, nobody can order, and the REST API stays open so Relaunch can still read the old store for the final sync. Remove it to open the store again (the roll-back).
 *
 * Put this file in wp-content/mu-plugins/ on the OLD store at the start of the go-live window.
 * See docs/go-live-runbook.md.
 *
 * Why not WordPress's own maintenance mode (wp maintenance-mode activate, or a .maintenance
 * file): that answers every request with a 503, the REST API included, so the final sync can't
 * read the orders placed just before the freeze.
 */

defined( 'ABSPATH' ) || exit;

// 1. Visitors: a "back soon" page. Logged-in administrators still see the site.
add_action(
	'template_redirect',
	function () {
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}
		status_header( 503 );
		header( 'Retry-After: 3600' );
		nocache_headers();
		$title = get_bloginfo( 'name' );
		echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( $title ) . '</title>'
			. '<div style="font:18px/1.5 system-ui,sans-serif;max-width:32em;margin:15vh auto;padding:0 1em">'
			. '<h1 style="font-size:1.6em">' . esc_html( $title ) . '</h1>'
			. '<p>We are moving to our new shop. We will be back within the hour.</p>'
			. '<p>We verhuizen naar onze nieuwe webshop. Binnen een uur zijn we terug.</p></div>';
		exit;
	},
	0
);

// 2. Nobody can order: not through the classic checkout, not through the block checkout
//    (WooCommerce's Store API), not by adding to the cart.
add_filter( 'woocommerce_is_purchasable', '__return_false' );
add_filter(
	'rest_pre_dispatch',
	function ( $result, $server, $request ) {
		if ( 0 === strpos( $request->get_route(), '/wc/store' ) ) {
			return new WP_Error( 'relaunch_frozen', 'The store is closed while it moves.', array( 'status' => 503 ) );
		}
		return $result; // everything else, including Relaunch's reads (wc/v3), carries on
	},
	10,
	3
);

// 3. No scheduled emails or follow-ups from the old store while it is closed.
add_filter( 'pre_wp_mail', '__return_false' );
