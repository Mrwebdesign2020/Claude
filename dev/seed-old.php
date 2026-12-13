<?php
/**
 * Seeds the OLD test store with the messy data from the Figma design (Bakkerij van Dam).
 * Run inside the old store: wp eval-file dev/seed-old.php
 *
 * What it creates on purpose:
 * - categories with hierarchy, tags, 2 global attributes (Gewicht, Formaat)
 * - a per-product ("local") attribute "Kleur" with messy values: Rood / "rood " / ROOD / Red, and Zwart (no match on the new store)
 * - allergen "lupine" on Paasbrood (no choice for it in the new store's field)
 * - custom fields with different fill rates and types: number with unit, text list, ACF pair,
 *   Yoast SEO, serialized Product Feed data, URL, yes/no, date, HTML, ID pointing to a product
 * - simple, variable (with variations), grouped and external products
 * - a duplicate SKU, an image whose file is missing
 * - hard cases: CDN images (no extension, WebP, AVIF), a JSON field, a deleted product in old orders,
 *   an order at 00:30 on New Year's Day
 * - customers, guest and account orders over 2022–2026 in all statuses, refunds, coupons, reviews
 * - a custom table (wp_bvd_bezorgslots) and a stub "WooCommerce Subscriptions" plugin, for the warnings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

mt_srand( 42 );
wp_set_current_user( 1 );
update_option( 'woocommerce_currency', 'EUR' );
update_option( 'woocommerce_default_country', 'NL' );
update_option( 'woocommerce_calc_taxes', 'yes' );
update_option( 'woocommerce_prices_include_tax', 'yes' );
update_option( 'timezone_string', 'Europe/Amsterdam' );
// Dutch VAT: 9% on food (the standard class here), 21% in its own class for fees and non-food.
WC_Tax::_insert_tax_rate( array( 'tax_rate_country' => 'NL', 'tax_rate' => '9.0000', 'tax_rate_name' => 'BTW 9%', 'tax_rate_priority' => 1, 'tax_rate_shipping' => 1, 'tax_rate_class' => '' ) );
WC_Tax::create_tax_class( 'BTW hoog' );
WC_Tax::_insert_tax_rate( array( 'tax_rate_country' => 'NL', 'tax_rate' => '21.0000', 'tax_rate_name' => 'BTW 21%', 'tax_rate_priority' => 1, 'tax_rate_shipping' => 0, 'tax_rate_class' => 'btw-hoog' ) );

// Never send mail while seeding.
add_filter( 'pre_wp_mail', '__return_false' );
add_filter( 'woocommerce_email_enabled_new_order', '__return_false' );

function seed_pick( array $a ) {
	return $a[ mt_rand( 0, count( $a ) - 1 ) ];
}

function seed_chance( $pct ) {
	return mt_rand( 1, 100 ) <= $pct;
}

// ---------- Images (tiny generated JPEGs) ----------
$upload = wp_upload_dir();
$colors = array( array( 214, 170, 110 ), array( 160, 110, 60 ), array( 240, 220, 180 ), array( 120, 70, 40 ), array( 230, 120, 120 ), array( 200, 190, 160 ) );
$image_ids = array();
require_once ABSPATH . 'wp-admin/includes/image.php';
foreach ( range( 1, 18 ) as $i ) {
	$im = imagecreatetruecolor( 400, 400 );
	$c  = $colors[ $i % count( $colors ) ];
	imagefill( $im, 0, 0, imagecolorallocate( $im, $c[0], $c[1], $c[2] ) );
	$file = $upload['path'] . "/bakkerij-$i.jpg";
	imagejpeg( $im, $file, 70 );
	imagedestroy( $im );
	$id = wp_insert_attachment(
		array(
			'post_title'     => "Bakkerij foto $i",
			'post_mime_type' => 'image/jpeg',
			'post_status'    => 'inherit',
		),
		$file
	);
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	update_post_meta( $id, '_wp_attachment_image_alt', "Product foto $i" );
	$image_ids[] = $id;
}
// One image whose file has gone missing (404 on the old store).
$missing_image = $image_ids[17];
@unlink( get_attached_file( $missing_image ) );

// ---------- Categories, tags ----------
$cat_tree = array(
	'Brood'     => array( 'Zuurdesem', 'Volkoren', 'Wit brood' ),
	'Gebak'     => array( 'Taarten', 'Koekjes' ),
	'Feestdagen' => array( 'Kerst', 'Pasen' ),
	'Sale 2023' => array(),
);
$cats = array();
foreach ( $cat_tree as $parent => $children ) {
	$p              = wp_insert_term( $parent, 'product_cat' );
	$cats[ $parent ] = $p['term_id'];
	foreach ( $children as $child ) {
		$c             = wp_insert_term( $child, 'product_cat', array( 'parent' => $p['term_id'] ) );
		$cats[ $child ] = $c['term_id'];
	}
}
$leaf_cats = array( 'Zuurdesem', 'Volkoren', 'Wit brood', 'Taarten', 'Koekjes', 'Kerst', 'Pasen' );
$tags      = array( 'biologisch', 'vegan', 'glutenvrij', 'nieuw', 'populair', 'ambachtelijk' );

// ---------- Global attributes ----------
function seed_global_attribute( $name, $slug, array $terms ) {
	$id = wc_create_attribute( array( 'name' => $name, 'slug' => $slug, 'type' => 'select' ) );
	$tax = wc_attribute_taxonomy_name( $slug );
	register_taxonomy( $tax, 'product' );
	foreach ( $terms as $t ) {
		wp_insert_term( $t, $tax );
	}
	return array( $id, $tax );
}
list( $gew_id, $gew_tax ) = seed_global_attribute( 'Gewicht', 'gewicht', array( '400 g', '600 g', '800 g', '1 kg' ) );
list( $for_id, $for_tax ) = seed_global_attribute( 'Formaat', 'formaat', array( 'Klein', 'Middel', 'Groot', 'XL-bak' ) );

// ---------- Products ----------
$names = array(
	'Zuurdesem brood', 'Volkoren bol', 'Desem spelt', 'Krentenbol', 'Krentenbol 6 st.', 'Roggebrood', 'Waldkorn', 'Maisbrood',
	'Witte puntjes', 'Stokbrood', 'Ciabatta', 'Focaccia rozemarijn', 'Appeltaart', 'Kwarktaart', 'Aardbeientaart', 'Chocoladetaart',
	'Slagroomtaart', 'Boterkoek', 'Speculaas', 'Kokosmakronen', 'Stroopwafels', 'Amandelkoekjes', 'Kerststol', 'Paasbrood',
	'Tompouce', 'Moorkop', 'Bossche bol', 'Croissant', 'Pain au chocolat', 'Saucijzenbroodje', 'Kaasbroodje', 'Gevulde koek',
	'Appelflap', 'Oliebollen', 'Banketstaaf', 'Duivekater', 'Muffin bosbes', 'Brownie', 'Cheesecake', 'Citroentaart',
	'Notenbrood', 'Vijgenbrood', 'Olijvenbrood', 'Pompoenpitbrood', 'Haverbrood', 'Zonnebloembrood', 'Bruine bol', 'Sesambol',
	'Meergranen', 'Tarwe heel', 'Spelt half', 'Fries suikerbrood', 'Ontbijtkoek', 'Kruidcake', 'Marmercake', 'Bananenbrood',
	'Wortelcake', 'Rabarbertaart', 'Kersenvlaai', 'Abrikozenvlaai',
);
$kleur_values  = array( 'Rood', 'rood ', 'ROOD', 'Red', 'Groen', 'Wit', 'Bruin' );
$product_ids   = array();
$created_names = array();

$seed_meta = function ( $id, $name, $i ) use ( &$product_ids, $image_ids ) {
	// Number with unit, 92% filled.
	if ( seed_chance( 92 ) ) {
		update_post_meta( $id, '_old_dimensions', seed_pick( array( '30x40 cm', '25x25 cm', '20x30 cm', '12 cm', '18x8 cm' ) ) );
	}
	// ACF field pair (value + field reference), 78% filled.
	if ( seed_chance( 78 ) ) {
		update_post_meta( $id, 'allergenen', seed_pick( array( 'gluten, ei, melk', 'gluten', 'gluten, noten', 'ei, melk', 'gluten, sesam' ) ) );
		update_post_meta( $id, '_allergenen', 'field_5f2a9c1e7b3d1' );
	}
	// Number with unit as text, 55%.
	if ( seed_chance( 55 ) ) {
		update_post_meta( $id, '_houdbaarheid', seed_pick( array( '3 dagen', '5 dagen', '2 dagen', '7 dagen' ) ) );
	}
	// Yoast SEO, 64%.
	if ( seed_chance( 64 ) ) {
		update_post_meta( $id, '_yoast_wpseo_title', "$name | Bakkerij van Dam" );
		update_post_meta( $id, '_yoast_wpseo_metadesc', "Vers gebakken $name, elke dag uit onze eigen oven." );
	}
	// Serialized data from an old feed plugin, 41%.
	if ( seed_chance( 41 ) ) {
		update_post_meta( $id, '_wc_gpf_data', array( 'brand' => 'Van Dam', 'google_product_category' => '1876', 'condition' => 'new' ) );
	}
	// Short text list, 12%.
	if ( seed_chance( 12 ) ) {
		update_post_meta( $id, '_bezorgdag', seed_pick( array( 'za, zo', 'za', 'vr, za' ) ) );
	}
	// URL, 15%.
	if ( seed_chance( 15 ) ) {
		update_post_meta( $id, 'product_video_url', 'https://www.youtube.com/watch?v=' . substr( md5( $name ), 0, 11 ) );
	}
	// Yes/no, 70%.
	if ( seed_chance( 70 ) ) {
		update_post_meta( $id, 'seizoensproduct', seed_pick( array( 'ja', 'nee', 'nee' ) ) );
	}
	// Date, 30%.
	if ( seed_chance( 30 ) ) {
		update_post_meta( $id, 'verkrijgbaar_vanaf', seed_pick( array( '2023-11-15', '2024-03-01', '2025-12-01' ) ) );
	}
	// HTML, 25%.
	if ( seed_chance( 25 ) ) {
		update_post_meta( $id, 'extra_info', '<p><strong>Tip:</strong> lekker met roomboter.</p>' );
	}
	// EAN, 50%.
	if ( seed_chance( 50 ) ) {
		update_post_meta( $id, '_ean', '87123450' . str_pad( (string) ( 1000 + $i ), 5, '0', STR_PAD_LEFT ) );
	}
	// ID pointing to another product, 20%.
	if ( $product_ids && seed_chance( 20 ) ) {
		update_post_meta( $id, 'combineer_met', (string) seed_pick( $product_ids ) );
	}
};

foreach ( $names as $i => $name ) {
	$variable = in_array( $i % 6, array( 0 ), true ) && $i < 48; // about 8 variable products
	$product  = $variable ? new WC_Product_Variable() : new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_status( seed_chance( 94 ) ? 'publish' : seed_pick( array( 'draft', 'private' ) ) );
	$product->set_description( "<p>Onze $name wordt elke ochtend vers gebakken met ambachtelijke ingrediënten.</p>" );
	$product->set_short_description( "Vers gebakken $name." );
	$product->set_sku( 'BVD-' . ( 1000 + $i ) );
	$product->set_category_ids( array( $cats[ $leaf_cats[ $i % count( $leaf_cats ) ] ] ) + ( 'Sale 2023' && seed_chance( 10 ) ? array( 1 => $cats['Sale 2023'] ) : array() ) );
	$product->set_tag_ids( array() );
	$product->set_weight( (string) ( mt_rand( 3, 12 ) / 10 ) );
	$product->set_image_id( $image_ids[ $i % 17 ] );
	if ( seed_chance( 30 ) ) {
		$product->set_gallery_image_ids( array( $image_ids[ ( $i + 3 ) % 17 ], $image_ids[ ( $i + 5 ) % 17 ] ) );
	}
	if ( 'Kerststol' === $name ) {
		$product->set_image_id( $missing_image );
	}

	$attributes = array();
	if ( $variable ) {
		$a = new WC_Product_Attribute();
		$a->set_id( $gew_id );
		$a->set_name( $gew_tax );
		$a->set_options( array_map( function ( $t ) use ( $gew_tax ) {
			return get_term_by( 'name', $t, $gew_tax )->term_id;
		}, array( '400 g', '800 g' ) ) );
		$a->set_visible( true );
		$a->set_variation( true );
		$attributes[] = $a;
	} else {
		$product->set_regular_price( (string) ( mt_rand( 195, 2495 ) / 100 ) );
		if ( seed_chance( 15 ) ) {
			$product->set_sale_price( (string) round( (float) $product->get_regular_price() * 0.8, 2 ) );
		}
		$product->set_manage_stock( seed_chance( 60 ) );
		if ( $product->get_manage_stock() ) {
			$product->set_stock_quantity( mt_rand( 0, 40 ) );
		}
	}
	if ( seed_chance( 50 ) ) {
		$a = new WC_Product_Attribute();
		$a->set_id( $for_id );
		$a->set_name( $for_tax );
		$a->set_options( array( get_term_by( 'name', seed_pick( array( 'Klein', 'Middel', 'Groot', 'XL-bak' ) ), $for_tax )->term_id ) );
		$a->set_visible( true );
		$attributes[] = $a;
	}
	if ( seed_chance( 70 ) ) { // local attribute with messy values
		$a = new WC_Product_Attribute();
		$a->set_id( 0 );
		$a->set_name( 'Kleur' );
		$kleur = seed_pick( $kleur_values );
		$a->set_options( array( 'Olijvenbrood' === $name ? 'Zwart' : $kleur ) ); // a colour the new store has no term for
		$a->set_visible( true );
		$attributes[] = $a;
	}
	$product->set_attributes( $attributes );
	$id = $product->save();

	wp_set_object_terms( $id, array( seed_pick( $tags ), seed_pick( $tags ) ), 'product_tag' );
	if ( $variable ) {
		foreach ( array( '400 g' => 3.95, '800 g' => 6.45 ) as $term => $price ) {
			$v = new WC_Product_Variation();
			$v->set_parent_id( $id );
			$v->set_attributes( array( $gew_tax => get_term_by( 'name', $term, $gew_tax )->slug ) );
			$v->set_regular_price( (string) $price );
			$v->set_sku( 'BVD-' . ( 1000 + $i ) . '-' . intval( $term ) );
			$v->save();
		}
		WC_Product_Variable::sync( $id );
	}
	$seed_meta( $id, $name, $i );
	if ( 'Paasbrood' === $name ) { // an allergen the new store's field has no choice for
		update_post_meta( $id, 'allergenen', 'gluten, ei, lupine' );
		update_post_meta( $id, '_allergenen', 'field_5f2a9c1e7b3d1' );
	}
	$product_ids[]   = $id;
	$created_names[] = $name;
}

// Duplicate SKU (WooCommerce blocks this through its own API, old plugins didn't).
update_post_meta( $product_ids[4], '_sku', get_post_meta( $product_ids[3], '_sku', true ) );

// Grouped and external products.
$g = new WC_Product_Grouped();
$g->set_name( 'Ontbijtpakket' );
$g->set_status( 'publish' );
$g->set_children( array_slice( $product_ids, 26, 3 ) );
$g->set_sku( 'BVD-PAKKET' );
$product_ids[] = $g->save();
$e = new WC_Product_External();
$e->set_name( 'Bakcursus (via partner)' );
$e->set_status( 'publish' );
$e->set_product_url( 'https://example.com/bakcursus' );
$e->set_regular_price( '59.00' );
$product_ids[] = $e->save();

// ---------- Customers ----------
$first = array( 'Jan', 'Sanne', 'Pieter', 'Lotte', 'Mohammed', 'Eva', 'Daan', 'Fatima', 'Bram', 'Noor', 'Thomas', 'Iris', 'Yusuf', 'Emma', 'Lucas' );
$last  = array( 'de Vries', 'Jansen', 'Bakker', 'Visser', 'Smit', 'Meijer', 'de Boer', 'Mulder', 'El Amrani', 'Bos', 'Vos', 'Peters' );
$towns = array( 'Utrecht', 'Amersfoort', 'Zeist', 'Houten', 'Nieuwegein', 'Bunnik' );
$customer_ids = array();
foreach ( range( 1, 120 ) as $n ) {
	$f  = seed_pick( $first );
	$l  = seed_pick( $last );
	$em = strtolower( str_replace( ' ', '.', "$f.$l" ) ) . ".$n@example.test";
	$c  = new WC_Customer();
	$c->set_email( $em );
	$c->set_username( 'klant' . $n );
	$c->set_password( 'wachtwoord' . $n );
	$c->set_first_name( $f );
	$c->set_last_name( $l );
	$c->set_billing_first_name( $f );
	$c->set_billing_last_name( $l );
	$c->set_billing_email( $em );
	$c->set_billing_address_1( 'Dorpsstraat ' . mt_rand( 1, 200 ) );
	$c->set_billing_city( seed_pick( $towns ) );
	$c->set_billing_postcode( mt_rand( 3400, 3999 ) . ' ' . chr( mt_rand( 65, 90 ) ) . chr( mt_rand( 65, 90 ) ) );
	$c->set_billing_country( 'NL' );
	$c->set_billing_phone( '06' . mt_rand( 10000000, 99999999 ) );
	$cid            = $c->save();
	$customer_ids[] = $cid;
	$y              = mt_rand( 2022, 2026 );
	wp_update_user( array( 'ID' => $cid, 'user_registered' => sprintf( '%d-%02d-%02d 10:00:00', $y, mt_rand( 1, 12 ), mt_rand( 1, 28 ) ) ) );
}

// ---------- Coupons ----------
foreach ( array( 'WELKOM10' => 10, 'KERST2024' => 15, 'PASEN5' => 5, 'GRATISBEZORGING' => 0, 'VASTEKLANT' => 7.5 ) as $code => $amount ) {
	$cp = new WC_Coupon();
	$cp->set_code( $code );
	$cp->set_discount_type( $amount ? 'percent' : 'fixed_cart' );
	$cp->set_amount( $amount );
	$cp->set_free_shipping( 0 === $amount );
	$cp->save();
}

// ---------- Orders ----------
$sellable = array_values( array_filter( $product_ids, function ( $id ) {
	$p = wc_get_product( $id );
	return $p && in_array( $p->get_type(), array( 'simple', 'variable' ), true );
} ) );
$statuses = array( 'completed' => 70, 'processing' => 8, 'on-hold' => 3, 'cancelled' => 7, 'refunded' => 5, 'failed' => 4, 'pending' => 3 );
$weighted = array();
foreach ( $statuses as $s => $w ) {
	$weighted = array_merge( $weighted, array_fill( 0, $w, $s ) );
}
foreach ( range( 1, 360 ) as $n ) {
	$guest  = seed_chance( 35 );
	$order  = wc_create_order( array( 'customer_id' => $guest ? 0 : seed_pick( $customer_ids ) ) );
	$lines  = mt_rand( 1, 4 );
	for ( $l = 0; $l < $lines; $l++ ) {
		$p = wc_get_product( seed_pick( $sellable ) );
		if ( $p->is_type( 'variable' ) ) {
			$p = wc_get_product( seed_pick( $p->get_children() ) );
		}
		$order->add_product( $p, mt_rand( 1, 3 ) );
	}
	if ( $guest ) {
		$f = seed_pick( $first );
		$order->set_billing_first_name( $f );
		$order->set_billing_last_name( seed_pick( $last ) );
		$order->set_billing_email( strtolower( $f ) . ".gast$n@example.test" );
	} else {
		$cu = new WC_Customer( $order->get_customer_id() );
		$order->set_billing_first_name( $cu->get_billing_first_name() );
		$order->set_billing_last_name( $cu->get_billing_last_name() );
		$order->set_billing_email( $cu->get_billing_email() );
		$order->set_billing_city( $cu->get_billing_city() );
	}
	$order->set_billing_country( 'NL' );
	$order->set_payment_method( seed_pick( array( 'ideal', 'bacs', 'cod' ) ) );
	$order->set_payment_method_title( seed_pick( array( 'iDEAL', 'Bankoverschrijving' ) ) );
	$ship = new WC_Order_Item_Shipping();
	$ship->set_method_title( 'Bezorgen' );
	$ship->set_total( '4.95' );
	$order->add_item( $ship );
	if ( seed_chance( 10 ) ) { // a fee line, taxed at 21%
		$fee = new WC_Order_Item_Fee();
		$fee->set_name( 'Toeslag zondagbezorging' );
		$fee->set_tax_class( 'btw-hoog' );
		$fee->set_tax_status( 'taxable' );
		$fee->set_amount( '2.50' );
		$fee->set_total( '2.50' );
		$order->add_item( $fee );
	}
	if ( seed_chance( 12 ) ) {
		$order->apply_coupon( seed_pick( array( 'WELKOM10', 'VASTEKLANT' ) ) );
	}
	$order->calculate_totals();
	$y = 2022 + intdiv( $n - 1, 72 ); // 72 orders per year, 2022–2026
	$order->set_date_created( sprintf( '%d-%02d-%02dT%02d:%02d:00+01:00', $y, mt_rand( 1, 12 ), mt_rand( 1, 28 ), mt_rand( 7, 21 ), mt_rand( 0, 59 ) ) );
	$status = seed_pick( $weighted );
	$order->set_status( $status );
	$order->save();
	if ( seed_chance( 15 ) ) {
		$order->add_order_note( 'Klant belde: graag na 10:00 bezorgen.' );
	}
	if ( 'refunded' === $status ) {
		wc_create_refund( array( 'order_id' => $order->get_id(), 'amount' => $order->get_total(), 'reason' => 'Niet geleverd' ) );
	} elseif ( 'completed' === $status && seed_chance( 4 ) ) {
		wc_create_refund( array( 'order_id' => $order->get_id(), 'amount' => '2.50', 'reason' => 'Gedeeltelijk terugbetaald' ) );
	}
}

// ---------- Hard cases (0.95) ----------
// 1. Images on a CDN (dev/cdn-router.php on :8083): no extension in the URL, WebP and AVIF.
$cdn = array( 'http://127.0.0.1:8083/img/stokbrood?w=800' => 'image/jpeg', 'http://127.0.0.1:8083/img/croissant' => 'image/webp', 'http://127.0.0.1:8083/appeltaart.avif' => 'image/avif' );
$k   = 0;
foreach ( $cdn as $url => $mime ) {
	$aid = wp_insert_attachment( array( 'post_title' => 'CDN foto ' . ( ++$k ), 'post_mime_type' => $mime, 'post_status' => 'inherit', 'guid' => $url ) );
	update_post_meta( $aid, '_dev_cdn_url', $url );
	// Offload plugins keep the metadata; without it WordPress (and so the REST API) hides the image.
	$file = 'cdn/' . basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	update_post_meta( $aid, '_wp_attached_file', $file );
	wp_update_attachment_metadata( $aid, array( 'width' => 480, 'height' => 480, 'file' => $file, 'sizes' => array() ) );
	update_post_meta( $aid, '_wp_attachment_image_alt', "CDN foto $k" );
	$p = wc_get_product( $sellable[ $k ] );
	$p->set_gallery_image_ids( array_merge( $p->get_gallery_image_ids(), array( $aid ) ) );
	$p->save();
}
// 2. A JSON custom field from an old plugin (the serialized one is _wc_gpf_data, above).
foreach ( array_slice( $sellable, 0, 20 ) as $k => $pid ) {
	update_post_meta( $pid, '_bvd_specs', wp_json_encode( array( 'oven' => $k % 2 ? 'steenoven' : 'heteluchtoven', 'origin' => 'Nederland', 'bake_minutes' => 20 + $k ) ) );
}
// 3. A product that was sold and later deleted: three orders keep a line for it.
$gone = new WC_Product_Simple();
$gone->set_name( 'Speculaasbrok (uit assortiment)' );
$gone->set_regular_price( '4.25' );
$gone->set_sku( 'BVD-OUD-1' );
$gone_id = $gone->save();
$touched = wc_get_orders( array( 'limit' => 3, 'status' => 'completed', 'orderby' => 'ID', 'order' => 'ASC' ) );
foreach ( $touched as $o ) {
	$o->add_product( wc_get_product( $gone_id ), 2 );
	$o->calculate_totals();
	$o->save();
}
wp_delete_post( $gone_id, true );
// 4. An order just after midnight on New Year's Day (still 31 December in UTC), so the check's
// orders per year must not depend on the stores' time zones.
$ny = wc_get_orders( array( 'limit' => 1, 'status' => 'completed', 'date_created' => '2025-01-01...2025-12-31', 'orderby' => 'ID', 'order' => 'ASC' ) );
if ( $ny ) {
	$ny[0]->set_date_created( '2025-01-01T00:30:00+01:00' );
	$ny[0]->save();
}

// ---------- Reviews ----------
foreach ( range( 1, 40 ) as $n ) {
	$pid = seed_pick( $sellable );
	$cid = wp_insert_comment(
		array(
			'comment_post_ID'  => $pid,
			'comment_author'   => seed_pick( $first ),
			'comment_author_email' => "review$n@example.test",
			'comment_content'  => seed_pick( array( 'Heerlijk!', 'Vers en lekker.', 'Iets te droog.', 'Altijd goed.' ) ),
			'comment_type'     => 'review',
			'comment_approved' => 1,
		)
	);
	update_comment_meta( $cid, 'rating', mt_rand( 3, 5 ) );
}

// Two reviews waiting for approval, and a coupon limited to some products and a category.
foreach ( get_comments( array( 'type' => 'review', 'number' => 2, 'orderby' => 'comment_ID', 'order' => 'ASC' ) ) as $c ) {
	wp_set_comment_status( $c->comment_ID, 'hold' );
}
$kerst = new WC_Coupon( 'KERST2024' );
$kerst->set_product_ids( array_slice( $sellable, 0, 3 ) );
$kerst->set_product_categories( array( $cats['Sale 2023'] ) );
$kerst->set_date_expires( '2024-12-31' );
$kerst->set_usage_limit( 100 );
$kerst->save();

// ---------- Things version 1 doesn't move (for the warnings) ----------
global $wpdb;
$wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}bvd_bezorgslots ( id BIGINT AUTO_INCREMENT PRIMARY KEY, order_id BIGINT, slot VARCHAR(40) )" );
foreach ( range( 1, 50 ) as $n ) {
	$wpdb->insert( "{$wpdb->prefix}bvd_bezorgslots", array( 'order_id' => $n, 'slot' => 'za 08:00-10:00' ) );
}
$stub_dir = WP_PLUGIN_DIR . '/woocommerce-subscriptions';
wp_mkdir_p( $stub_dir );
file_put_contents( "$stub_dir/woocommerce-subscriptions.php", "<?php\n/**\n * Plugin Name: WooCommerce Subscriptions\n * Description: Test stub so the scan has something to warn about. Does nothing.\n * Version: 5.6.0\n */\n" );
activate_plugin( 'woocommerce-subscriptions/woocommerce-subscriptions.php' );

// ---------- A read-only REST key, so the new store can connect ----------
$key    = 'ck_' . wc_rand_hash();
$secret = 'cs_' . wc_rand_hash();
$wpdb->insert(
	$wpdb->prefix . 'woocommerce_api_keys',
	array(
		'user_id'         => 1,
		'description'     => 'Relaunch (test)',
		'permissions'     => 'read',
		'consumer_key'    => wc_api_hash( $key ),
		'consumer_secret' => $secret,
		'truncated_key'   => substr( $key, -7 ),
	)
);
file_put_contents( dirname( ABSPATH ) . '/old-store-keys.txt', "consumer_key=$key\nconsumer_secret=$secret\n" );

WP_CLI::success( sprintf( 'Seeded %d products, %d customers, 360 orders. Keys written to dev/sites/old-store-keys.txt', count( $product_ids ), count( $customer_ids ) ) );
