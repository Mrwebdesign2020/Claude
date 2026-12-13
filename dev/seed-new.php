<?php
/**
 * Gives the NEW test store the structure of the redesign: renamed attributes and categories.
 * Run inside the new store: wp eval-file dev/seed-new.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
update_option( 'woocommerce_currency', 'EUR' );
update_option( 'timezone_string', 'Europe/Amsterdam' );
// The agency set up VAT on the new store already: same 9% rate, the 21% class not yet.
update_option( 'woocommerce_calc_taxes', 'yes' );
update_option( 'woocommerce_prices_include_tax', 'yes' );
update_option( 'woocommerce_default_country', 'NL' );
if ( ! WC_Tax::find_rates( array( 'country' => 'NL', 'tax_class' => '' ) ) ) {
	WC_Tax::_insert_tax_rate( array( 'tax_rate_country' => 'NL', 'tax_rate' => '9.0000', 'tax_rate_name' => 'BTW 9%', 'tax_rate_priority' => 1, 'tax_rate_shipping' => 1, 'tax_rate_class' => '' ) );
}

foreach ( array( 'Color' => array( 'color', array( 'Red', 'Green', 'White', 'Brown' ) ), 'Weight' => array( 'weight', array( '400 g', '800 g', '1 kg' ) ) ) as $name => list( $slug, $terms ) ) {
	if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
		wc_create_attribute( array( 'name' => $name, 'slug' => $slug, 'type' => 'select' ) );
	}
	$tax = wc_attribute_taxonomy_name( $slug );
	register_taxonomy( $tax, 'product' );
	foreach ( $terms as $t ) {
		if ( ! term_exists( $t, $tax ) ) {
			wp_insert_term( $t, $tax );
		}
	}
}
$tree = array(
	'Brood'           => array( 'Zuurdesem', 'Volkoren', 'Witbrood' ),
	'Taarten & gebak' => array( 'Taarten', 'Koekjes' ),
	'Feestdagen'      => array( 'Kerst', 'Pasen' ),
);
foreach ( $tree as $parent => $children ) {
	$p = term_exists( $parent, 'product_cat' );
	$p = $p ? $p : wp_insert_term( $parent, 'product_cat' );
	foreach ( $children as $c ) {
		if ( ! term_exists( $c, 'product_cat', (int) $p['term_id'] ) ) {
			wp_insert_term( $c, 'product_cat', array( 'parent' => (int) $p['term_id'] ) );
		}
	}
}
// Two test orders the agency placed while building the new store (a hard case: they must stay
// out of the check's counts, keep their own numbers and survive an undo).
if ( ! wc_get_orders( array( 'limit' => 1, 'meta_key' => '_dev_test_order', 'return' => 'ids' ) ) ) { // phpcs:ignore
	foreach ( array( 'completed', 'pending' ) as $st ) {
		$o = wc_create_order();
		$o->set_billing_email( 'test@mrwebdesign.example' );
		$o->set_billing_first_name( 'Test' );
		$fee = new WC_Order_Item_Fee();
		$fee->set_name( 'Testbestelling' );
		$fee->set_total( '1.00' );
		$o->add_item( $fee );
		$o->calculate_totals( false );
		$o->update_meta_data( '_dev_test_order', 1 );
		$o->set_status( $st );
		$o->save();
	}
}
WP_CLI::success( 'New store structure ready.' );
