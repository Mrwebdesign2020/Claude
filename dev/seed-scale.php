<?php
/**
 * Optional: grows the OLD test store to about 1,284 products, for timing the migration.
 * Run after setup.sh: wp --path=dev/sites/old eval-file dev/seed-scale.php [count]
 * Copies the seeded products with new names and SKUs, same meta, images and categories.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$target = isset( $args[0] ) ? (int) $args[0] : 1284;
$base   = wc_get_products( array( 'limit' => -1, 'type' => array( 'simple' ), 'status' => 'publish', 'orderby' => 'ID', 'order' => 'ASC' ) );
$have   = count( wc_get_products( array( 'limit' => -1, 'return' => 'ids', 'status' => 'any', 'type' => array( 'simple', 'variable', 'grouped', 'external' ) ) ) );
$skip   = array( '_sku', '_relaunch_old_id', '_edit_lock', '_edit_last' );
wp_defer_term_counting( true );
$i = 0;
while ( $have < $target ) {
	$src  = $base[ $i % count( $base ) ];
	$copy = new WC_Product_Simple();
	$copy->set_props(
		array(
			'name'              => $src->get_name() . ' ' . ( 2 + intdiv( $i, count( $base ) ) ),
			'status'            => 'publish',
			'regular_price'     => $src->get_regular_price(),
			'sale_price'        => $src->get_sale_price(),
			'description'       => $src->get_description(),
			'short_description' => $src->get_short_description(),
			'sku'               => sprintf( 'BVD-S%05d', $i ),
			'manage_stock'      => $src->get_manage_stock(),
			'stock_quantity'    => $src->get_stock_quantity(),
			'weight'            => $src->get_weight(),
			'category_ids'      => $src->get_category_ids(),
			'tag_ids'           => $src->get_tag_ids(),
			'image_id'          => $src->get_image_id(),
			'gallery_image_ids' => $src->get_gallery_image_ids(),
			'attributes'        => $src->get_attributes(),
		)
	);
	foreach ( $src->get_meta_data() as $m ) {
		if ( ! in_array( $m->key, $skip, true ) ) {
			$copy->update_meta_data( $m->key, $m->value );
		}
	}
	$copy->save();
	$have++;
	$i++;
}
wp_defer_term_counting( false );
WP_CLI::success( "Old store now has $have products." );
