<?php
/**
 * Seeds the wp-env site with a small clothing store, like the one in the Figma designs.
 * Run with: npx wp-env run cli wp eval-file wp-content/plugins/simplified-admin-for-woocommerce/bin/seed.php
 *
 * @package SimplifiedAdmin
 */

if ( ! defined( 'WP_CLI' ) || ! class_exists( 'WooCommerce' ) ) {
	return;
}

update_option( 'blogname', 'Studio Basics' );
update_option( 'woocommerce_currency', 'EUR' );
update_option( 'woocommerce_default_country', 'NL' );
update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
update_option( 'woocommerce_task_list_hidden', 'yes' );
update_option( 'woocommerce_show_marketplace_suggestions', 'no' );

if ( ! get_user_by( 'login', 'shopmanager' ) ) {
	wp_insert_user(
		array(
			'user_login' => 'shopmanager',
			'user_pass'  => 'password',
			'user_email' => 'shopmanager@example.test',
			'role'       => 'shop_manager',
		)
	);
}

/**
 * Demo settings that show off the plugin. Also runs on a store that was seeded
 * before, so pulling a new version and running the seed again is enough.
 */
$demo = static function (): void {
	// New WooCommerce stores start in "coming soon" mode, which hides the shop from visitors.
	update_option( 'woocommerce_coming_soon', 'no' );
	update_option( 'woocommerce_store_pages_only', 'no' );

	// Swatch colours and the order the values show in.
	$values = array(
		'pa_color' => array( 'black' => '#1D2327', 'white' => '#FFFFFF', 'sand' => '#D6C4A8' ),
		'pa_size'  => array( 's' => '', 'm' => '', 'l' => '', 'xl' => '' ),
	);
	foreach ( $values as $taxonomy => $terms ) {
		$order = 0;
		foreach ( $terms as $slug => $hex ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( ! $term ) {
				continue;
			}
			update_term_meta( $term->term_id, 'order', $order++ );
			if ( $hex && ! get_term_meta( $term->term_id, 'sawc_swatch_color', true ) ) {
				update_term_meta( $term->term_id, 'sawc_swatch_color', $hex );
			}
		}
	}

	// Colour dots and size buttons on the product pages, unless chosen already.
	foreach ( wc_get_products( array( 'type' => 'variable', 'limit' => -1 ) ) as $product ) {
		if ( ! $product->get_meta( '_sawc_attribute_display' ) ) {
			$product->update_meta_data( '_sawc_attribute_display', array( 'pa_color' => 'color', 'pa_size' => 'buttons' ) );
			$product->save();
		}
	}
};

if ( get_page_by_path( 'essential-organic-t-shirt', OBJECT, 'product' ) ) {
	$demo();
	WP_CLI::success( 'Store already seeded; demo settings updated.' );
	return;
}

/**
 * Creates a global attribute with terms and returns its taxonomy name.
 */
$attribute = static function ( string $name, array $terms ): string {
	$slug = sanitize_title( $name );
	if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
		wc_create_attribute( array( 'name' => $name, 'slug' => $slug ) );
	}
	$taxonomy = wc_attribute_taxonomy_name( $slug );
	register_taxonomy( $taxonomy, 'product' );
	foreach ( $terms as $term ) {
		if ( ! term_exists( $term, $taxonomy ) ) {
			wp_insert_term( $term, $taxonomy );
		}
	}
	return $taxonomy;
};

$color = $attribute( 'Color', array( 'Black', 'White', 'Sand' ) );
$size  = $attribute( 'Size', array( 'S', 'M', 'L', 'XL' ) );

$category = wp_insert_term( 'Clothing', 'product_cat' );
$cat_id   = is_wp_error( $category ) ? (int) get_term_by( 'name', 'Clothing', 'product_cat' )->term_id : (int) $category['term_id'];

$variable = static function ( string $title, float $price, array $colors, array $sizes ) use ( $color, $size, $cat_id ): void {
	$product = new WC_Product_Variable();
	$product->set_name( $title );
	$product->set_status( 'publish' );
	$product->set_category_ids( array( $cat_id ) );

	$attributes = array();
	foreach ( array( $color => $colors, $size => $sizes ) as $taxonomy => $values ) {
		$attr = new WC_Product_Attribute();
		$attr->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
		$attr->set_name( $taxonomy );
		$attr->set_options( array_map( static fn( $v ) => get_term_by( 'name', $v, $taxonomy )->term_id, $values ) );
		$attr->set_visible( true );
		$attr->set_variation( true );
		$attributes[] = $attr;
	}
	$product->set_attributes( $attributes );
	$product_id = $product->save();

	$i = 0;
	foreach ( $colors as $c ) {
		foreach ( $sizes as $s ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $product_id );
			$variation->set_attributes(
				array(
					$color => get_term_by( 'name', $c, $color )->slug,
					$size  => get_term_by( 'name', $s, $size )->slug,
				)
			);
			$variation->set_regular_price( (string) $price );
			$variation->set_sku( strtoupper( substr( sanitize_title( $title ), 0, 6 ) ) . '-' . strtoupper( $c[0] ) . '-' . $s );
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( ( $i * 7 ) % 23 );
			$variation->save();
			++$i;
		}
	}
	WC_Product_Variable::sync( $product_id );
};

$variable( 'Essential Organic T-Shirt', 29.95, array( 'Black', 'White', 'Sand' ), array( 'S', 'M', 'L', 'XL' ) );
$variable( 'Heavyweight Hoodie', 79.00, array( 'Black', 'Sand' ), array( 'S', 'M', 'L', 'XL' ) );
$variable( 'Relaxed Chino Shorts', 49.95, array( 'Sand', 'Black' ), array( 'M', 'L' ) );

foreach ( array( 'Canvas Tote Bag' => 19.95, 'Organic Crew Socks · 3-pack' => 14.95, 'Gift Card' => 25.00 ) as $title => $price ) {
	$simple = new WC_Product_Simple();
	$simple->set_name( $title );
	$simple->set_status( 'publish' );
	$simple->set_regular_price( (string) $price );
	$simple->set_category_ids( array( $cat_id ) );
	$simple->save();
}

// A few orders so Orders has something to show.
$products = wc_get_products( array( 'type' => 'simple', 'limit' => 3 ) );
foreach ( array( 'processing', 'processing', 'on-hold', 'completed' ) as $n => $status ) {
	$order = wc_create_order();
	$order->add_product( $products[ $n % count( $products ) ], 1 + $n % 2 );
	$order->set_billing_first_name( array( 'Sanne', 'Daan', 'Emma', 'Lucas' )[ $n ] );
	$order->set_billing_last_name( array( 'de Vries', 'Jansen', 'Bakker', 'Visser' )[ $n ] );
	$order->set_billing_email( 'customer' . $n . '@example.test' );
	$order->calculate_totals();
	$order->set_status( $status );
	$order->save();
}

$coupon = new WC_Coupon();
$coupon->set_code( 'WELCOME10' );
$coupon->set_discount_type( 'percent' );
$coupon->set_amount( 10 );
$coupon->save();

$demo();

WP_CLI::success( 'Seeded Studio Basics with products, variations, orders and a coupon.' );
