<?php
/**
 * Demo store for the Simplified Admin sandbox (WordPress Playground).
 *
 * Based on the plugin's own bin/seed.php, with the main product changed to the
 * "Linen shirt" from the website's pictures: 6 colours x 5 sizes = 30 variations.
 * Run by the blueprint: wp eval-file wp-content/plugins/sa-demo/seed.php
 *
 * @package SimplifiedAdminDemo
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
		'pa_color' => array( 'sand' => '#E8DFCB', 'ink' => '#1D2027', 'teal' => '#0E5F5C', 'mist' => '#C5D0D6', 'berry' => '#A3123F', 'white' => '#FFFFFF' ),
		'pa_size'  => array( 's' => '', 'm' => '', 'l' => '', 'xl' => '', 'xxl' => '' ),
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


// Orders over the last 60 days, so Orders, the order screen and the dashboard have something to show.
$orders = function () {
	if ( count( wc_get_orders( array( 'limit' => 25, 'return' => 'ids' ) ) ) >= 20 ) {
		return;
	}
	mt_srand( 7 );
	$people = array(
		array( 'Emma', 'de Vries', 'Keizersgracht 123', '1015 CJ', 'Amsterdam', 'NL', '+31 6 12 34 56 78' ),
		array( 'Lars', 'Jansen', 'Oudegracht 45', '3511 AB', 'Utrecht', 'NL', '+31 6 23 45 67 89' ),
		array( 'Sophie', 'Bakker', 'Meir 12', '2000', 'Antwerpen', 'BE', '+32 470 12 34 56' ),
		array( 'Noah', 'Visser', 'Witte de Withstraat 8', '3012 BP', 'Rotterdam', 'NL', '+31 6 34 56 78 90' ),
		array( 'Julia', 'Smit', 'Lange Voorhout 3', '2514 EA', 'Den Haag', 'NL', '+31 6 45 67 89 01' ),
		array( 'Daan', 'Mulder', 'Grote Markt 20', '2011 RD', 'Haarlem', 'NL', '+31 6 56 78 90 12' ),
		array( 'Mila', 'de Boer', 'Vismarkt 5', '9712 CA', 'Groningen', 'NL', '+31 6 67 89 01 23' ),
		array( 'Sem', 'Meijer', 'Stratumseind 30', '5611 ET', 'Eindhoven', 'NL', '+31 6 78 90 12 34' ),
		array( 'Tess', 'de Graaf', 'Breestraat 70', '2311 CS', 'Leiden', 'NL', '+31 6 89 01 23 45' ),
		array( 'Finn', 'Bos', 'Veldstraat 15', '9000', 'Gent', 'BE', '+32 471 23 45 67' ),
	);
	// Three of them have an account.
	$accounts = array();
	foreach ( array( 0, 2, 5 ) as $i ) {
		$p     = $people[ $i ];
		$email = strtolower( $p[0] ) . '.' . sanitize_title( $p[1] ) . '@example.com';
		$id    = email_exists( $email ) ?: wc_create_new_customer( $email, '', wp_generate_password(), array( 'first_name' => $p[0], 'last_name' => $p[1] ) );
		if ( ! is_wp_error( $id ) ) {
			wp_update_user( array( 'ID' => $id, 'user_registered' => gmdate( 'Y-m-d H:i:s', strtotime( '-14 months' ) ) ) );
			$accounts[ $i ] = $id;
		}
	}
	$sellable = array();
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish' ) ) as $product ) {
		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child ) {
				$sellable[] = wc_get_product( $child );
			}
		} elseif ( 'Gift Card' !== $product->get_name() ) {
			$sellable[] = $product;
		}
	}
	$sellable = array_values( array_filter( $sellable, fn( $p ) => $p && $p->get_price() !== '' ) );
	$origins  = array(
		array( 'organic', 'google' ),
		array( 'organic', 'google' ),
		array( 'utm', 'instagram' ),
		array( 'utm', 'instagram' ),
		array( 'typein', '(direct)' ),
		array( 'typein', '(direct)' ),
		array( 'utm', 'email' ),
		array( 'referral', 'facebook' ),
	);
	$notes    = array( 'Could you leave it with the neighbours at no. 125 if I\'m not home?', 'It is a present, please leave out the receipt.', '' );
	$total    = 45;
	for ( $n = 0; $n < $total; $n++ ) {
		// Newest first: the first three are today and still to ship.
		$days    = $n < 3 ? 0 : ( $n < 6 ? 1 : (int) floor( ( $n - 4 ) * 1.4 ) );
		$created = strtotime( "-{$days} days" ) - ( $n < 3 ? 3600 * ( 1 + 2 * $n ) : mt_rand( 0, 36000 ) );
		if ( $n < 3 ) {
			$status = 'processing';
		} elseif ( 3 === $n ) {
			$status = 'on-hold';
		} elseif ( in_array( $n, array( 4, 17 ), true ) ) {
			$status = 'pending';
		} elseif ( in_array( $n, array( 9, 26 ), true ) ) {
			$status = 'refunded';
		} elseif ( in_array( $n, array( 12, 33 ), true ) ) {
			$status = 'cancelled';
		} elseif ( 21 === $n ) {
			$status = 'failed';
		} else {
			$status = 'completed';
		}
		$who    = $n % count( $people );
		$p      = $people[ $who ];
		$order  = wc_create_order( array( 'customer_id' => $accounts[ $who ] ?? 0 ) );
		$lines  = 1 + ( $n % 3 === 0 ? 1 : 0 ) + ( $n % 7 === 0 ? 1 : 0 );
		for ( $l = 0; $l < $lines; $l++ ) {
			$order->add_product( $sellable[ ( $n * 3 + $l * 5 ) % count( $sellable ) ], 1 + ( ( $n + $l ) % 4 === 0 ? 1 : 0 ) );
		}
		$address = array(
			'first_name' => $p[0],
			'last_name'  => $p[1],
			'address_1'  => $p[2],
			'postcode'   => $p[3],
			'city'       => $p[4],
			'country'    => $p[5],
		);
		$order->set_address( $address + array( 'email' => strtolower( $p[0] ) . '.' . sanitize_title( $p[1] ) . '@example.com', 'phone' => $p[6] ), 'billing' );
		$order->set_address( $address, 'shipping' );
		$shipping = new WC_Order_Item_Shipping();
		$shipping->set_method_title( 'BE' === $p[5] ? 'PostNL Belgium' : 'PostNL Standard' );
		$shipping->set_method_id( 'flat_rate' );
		$shipping->set_total( 'BE' === $p[5] ? '6.95' : '4.95' );
		$order->add_item( $shipping );
		if ( 'on-hold' === $status ) {
			$order->set_payment_method( 'bacs' );
			$order->set_payment_method_title( 'Direct bank transfer' );
		} else {
			$order->set_payment_method( 'mollie_wc_gateway_ideal' );
			$order->set_payment_method_title( 'iDEAL' );
		}
		$order->set_customer_note( 0 === $n ? $notes[0] : ( 11 === $n ? $notes[1] : '' ) );
		$order->set_created_via( 'checkout' );
		[ $type, $source ] = $origins[ $n % count( $origins ) ];
		$order->update_meta_data( '_wc_order_attribution_source_type', $type );
		$order->update_meta_data( '_wc_order_attribution_utm_source', $source );
		$order->update_meta_data( '_wc_order_attribution_device_type', $n % 3 ? 'Mobile' : 'Desktop' );
		$order->update_meta_data( '_wc_order_attribution_session_pages', (string) ( 2 + $n % 6 ) );
		$order->calculate_totals();
		$order->set_date_created( $created );
		if ( in_array( $status, array( 'processing', 'completed', 'refunded' ), true ) ) {
			$order->set_date_paid( $created + 120 );
			$order->set_transaction_id( 'tr_' . substr( md5( (string) $n ), 0, 10 ) );
		}
		if ( 'completed' === $status ) {
			$order->set_date_completed( $created + 86400 );
		}
		$order->set_status( $status );
		$order->save();
		if ( 0 === $n ) {
			$order->add_order_note( 'Customer asked to leave the parcel with the neighbours at no. 125 — added to the shipping label.' );
		}
		if ( 'refunded' === $status ) {
			wc_create_refund( array( 'order_id' => $order->get_id(), 'amount' => $order->get_total(), 'reason' => 'Returned within 14 days' ) );
		}
		if ( class_exists( '\Automattic\WooCommerce\Internal\Admin\Schedulers\OrdersScheduler' ) ) {
			\Automattic\WooCommerce\Internal\Admin\Schedulers\OrdersScheduler::import( $order->get_id() );
		}
	}
};

if ( get_page_by_path( 'linen-shirt', OBJECT, 'product' ) ) {
	$demo();
	$orders();
	WP_CLI::success( 'Store already seeded; demo settings and orders updated.' );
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

$color = $attribute( 'Color', array( 'Sand', 'Ink', 'Teal', 'Mist', 'Berry', 'White' ) );
$size  = $attribute( 'Size', array( 'S', 'M', 'L', 'XL', 'XXL' ) );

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

/**
 * A flat colour product photo, like the colour tiles in the website's pictures.
 * Returns an attachment ID, or 0 when the GD extension is missing.
 */
$photo = static function ( string $name, string $hex ): int {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return 0;
	}
	$img = imagecreatetruecolor( 800, 800 );
	[ $r, $g, $b ] = sscanf( $hex, '#%02x%02x%02x' );
	imagefill( $img, 0, 0, imagecolorallocate( $img, $r, $g, $b ) );
	$upload = wp_upload_dir();
	$file   = trailingslashit( $upload['path'] ) . sanitize_title( $name ) . '.png';
	imagepng( $img, $file );
	imagedestroy( $img );
	$id = wp_insert_attachment(
		array( 'post_title' => $name, 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ),
		$file
	);
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return (int) $id;
};

// The Linen shirt from the website: 6 colours x 5 sizes, EUR 49, SKUs like LS-SAND-M.
$shirts = wp_insert_term( 'Shirts', 'product_cat' );
$shirts = is_wp_error( $shirts ) ? (int) get_term_by( 'name', 'Shirts', 'product_cat' )->term_id : (int) $shirts['term_id'];
$colors = array( 'Sand' => '#E8DFCB', 'Ink' => '#1D2027', 'Teal' => '#0E5F5C', 'Mist' => '#C5D0D6', 'Berry' => '#A3123F', 'White' => '#F4F2EE' );
$sizes  = array( 'S', 'M', 'L', 'XL', 'XXL' );
$photos = array();
foreach ( $colors as $c => $hex ) {
	$photos[ $c ] = $photo( 'Linen shirt ' . $c, $hex );
}
$shirt = new WC_Product_Variable();
$shirt->set_name( 'Linen shirt' );
$shirt->set_slug( 'linen-shirt' );
$shirt->set_status( 'publish' );
$shirt->set_sku( 'LS-001' );
$shirt->set_short_description( 'Relaxed linen shirt, garment-dyed.' );
$shirt->set_description( 'A relaxed shirt in washed linen. Garment-dyed, so every colour is soft from the first wear.' );
$shirt->set_category_ids( array( $shirts ) );
$shirt->set_image_id( $photos['Sand'] );
$shirt->set_gallery_image_ids( array_filter( array( $photos['Ink'], $photos['Teal'], $photos['Mist'] ) ) );
$attributes = array();
foreach ( array( $color => array_keys( $colors ), $size => $sizes ) as $taxonomy => $values ) {
	$attr = new WC_Product_Attribute();
	$attr->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
	$attr->set_name( $taxonomy );
	$attr->set_options( array_map( static fn( $v ) => get_term_by( 'name', $v, $taxonomy )->term_id, $values ) );
	$attr->set_visible( true );
	$attr->set_variation( true );
	$attributes[] = $attr;
}
$shirt->set_attributes( $attributes );
$shirt_id = $shirt->save();
// Stock per variation: mostly healthy, a few low (Ink / L) and one sold out.
$stock = array( 'Sand-M' => 24, 'Ink-L' => 2, 'Teal-S' => 5, 'Berry-XL' => 1, 'Mist-XXL' => 0 );
$i       = 0;
$planned = array();
foreach ( $colors as $c => $hex ) {
	foreach ( $sizes as $s ) {
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $shirt_id );
		$variation->set_attributes(
			array(
				$color => get_term_by( 'name', $c, $color )->slug,
				$size  => get_term_by( 'name', $s, $size )->slug,
			)
		);
		$variation->set_regular_price( '49' );
		$variation->set_sku( 'LS-' . strtoupper( $c ) . '-' . $s );
		$variation->set_manage_stock( true );
		$qty = $stock[ $c . '-' . $s ] ?? 6 + ( $i * 5 ) % 13;
		$variation->set_stock_quantity( $qty );
		if ( $photos[ $c ] ) {
			$variation->set_image_id( $photos[ $c ] );
		}
		$planned[ $variation->save() ] = $qty;
		++$i;
	}
}
WC_Product_Variable::sync( $shirt_id );
update_option( 'sa_demo_shirt', $shirt_id, false );

$variable( 'Heavyweight Hoodie', 79.00, array( 'Ink', 'Sand' ), array( 'S', 'M', 'L', 'XL' ) );
$variable( 'Relaxed Chino Shorts', 49.95, array( 'Sand', 'Ink' ), array( 'M', 'L' ) );

foreach ( array( 'Canvas Tote Bag' => 19.95, 'Organic Crew Socks · 3-pack' => 14.95, 'Gift Card' => 25.00 ) as $title => $price ) {
	$simple = new WC_Product_Simple();
	$simple->set_name( $title );
	$simple->set_status( 'publish' );
	$simple->set_regular_price( (string) $price );
	$simple->set_category_ids( array( $cat_id ) );
	$simple->save();
}

$coupon = new WC_Coupon();
$coupon->set_code( 'WELCOME10' );
$coupon->set_discount_type( 'percent' );
$coupon->set_amount( 10 );
$coupon->save();

$demo();
$orders();

// The past orders took stock; put the shirt back to the levels the pictures show,
// and never leave anything below zero.
foreach ( $planned as $vid => $qty ) {
	wc_update_product_stock( $vid, $qty, 'set' );
}
foreach ( wc_get_products( array( 'limit' => -1, 'type' => array( 'simple', 'variation' ), 'return' => 'ids' ) ) as $pid ) {
	$item = wc_get_product( $pid );
	if ( $item && $item->managing_stock() && $item->get_stock_quantity() < 0 ) {
		wc_update_product_stock( $item, 0, 'set' );
	}
}
WC_Product_Variable::sync( $shirt_id );

// The demo checklist compares stock against these values.
$start = array();
foreach ( wc_get_product( $shirt_id )->get_children() as $vid ) {
	$start[ $vid ] = (int) wc_get_product( $vid )->get_stock_quantity();
}
update_option( 'sa_demo_start_stock', $start, false );

// The newest order still to ship: checklist step 3 asks to complete it.
$newest = wc_get_orders( array( 'status' => 'processing', 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'return' => 'ids' ) );
update_option( 'sa_demo_order', $newest ? (int) $newest[0] : 0, false );

// The demo skips the setup wizard: no redirect, setup notice or checklist card.
update_option( 'sawc_setup', array( 'state' => 'done', 'audience' => 'own', 'completed_at' => time() ), false );
delete_transient( 'sawc_setup_redirect' );

// Sample help card on the Shop manager's Dashboard. The agency is made up.
update_option(
	'sawc_dashboard',
	array(
		'widgets' => array(),
		'help'    => array(
			'enabled'    => true,
			'name'       => 'Northwind Studio',
			'message'    => 'This is a sample help card. In your clients\' admin it shows your own agency\'s contact details.',
			'email'      => 'help@example.com',
			'phone'      => '',
			'link_label' => 'Open a support ticket',
			'link_url'   => 'https://example.com/support',
			'logo'       => false,
		),
	)
);

// The standard view: the admin user sees WordPress and WooCommerce's own screens.
$admin = get_user_by( 'login', 'admin' );
if ( $admin ) {
	foreach ( array( 'sawc_full_menu', 'sawc_classic_product_editor', 'sawc_classic_variations', 'sawc_classic_orders' ) as $key ) {
		update_user_meta( $admin->ID, $key, '1' );
	}
	update_user_meta( $admin->ID, 'first_name', 'Store' );
	update_user_meta( $admin->ID, 'last_name', 'Owner' );
}

WP_CLI::success( 'Seeded the Simplified Admin demo store.' );
