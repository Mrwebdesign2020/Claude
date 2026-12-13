<?php
/**
 * Test helper, run on the OLD store: places an order for a new customer, the way a shopper
 * would (stock goes down, a note is added). Prints "order_id customer_id product_id stock".
 *
 *   wp --path=dev/sites/old eval-file dev/test-old-order.php
 */
$p = null;
foreach ( wc_get_products( array( 'limit' => -1, 'type' => 'simple', 'status' => 'publish', 'orderby' => 'ID', 'order' => 'ASC' ) ) as $x ) {
	if ( $x->get_manage_stock() && $x->get_stock_quantity() > 5 ) {
		$p = $x;
		break;
	}
}
if ( ! $p ) {
	WP_CLI::error( 'No product with stock to sell.' );
}
$email = 'e2e.' . wp_generate_password( 8, false ) . '@example.test';
$uid   = wc_create_new_customer( $email, '', wp_generate_password(), array( 'first_name' => 'Test', 'last_name' => 'Sync' ) );
$o     = wc_create_order( array( 'customer_id' => $uid ) );
$o->add_product( $p, 2 );
$o->set_address( array( 'first_name' => 'Test', 'last_name' => 'Sync', 'email' => $email, 'city' => 'Utrecht', 'country' => 'NL' ), 'billing' );
$o->set_payment_method( 'bacs' );
$o->calculate_totals();
$o->set_status( 'processing' );
$o->save();
wc_reduce_stock_levels( $o->get_id() );
$o->add_order_note( 'Placed by the e2e test' );
echo $o->get_id() . ' ' . $uid . ' ' . $p->get_id() . ' ' . wc_get_product( $p->get_id() )->get_stock_quantity() . "\n";
