<?php
/**
 * Tiny test runner for the pure parts (no WordPress needed): php tests/run.php
 */
define( 'ABSPATH', __DIR__ );
require __DIR__ . '/../includes/Scan/FieldAnalyzer.php';
require __DIR__ . '/../includes/Mapping/Transforms.php';
require __DIR__ . '/../includes/Mapping/Rules.php';
require __DIR__ . '/../includes/Check/Check.php';
require __DIR__ . '/../includes/Check/FieldCheck.php';
require __DIR__ . '/../includes/Redirects/Redirects.php';
function wp_parse_url( $u, $c = -1 ) {
	return parse_url( $u, $c );
}
function trailingslashit( $s ) {
	return rtrim( $s, '/\\' ) . '/';
}
function wc_get_order_status_name( $s ) {
	return ucfirst( $s );
}

use Relaunch\Scan\FieldAnalyzer as FA;
use Relaunch\Mapping\Transforms as T;
use Relaunch\Mapping\Rules;

$fails = 0;
function check( $label, $expected, $actual ) {
	global $fails;
	if ( $expected === $actual ) {
		echo "  ok    $label\n";
		return;
	}
	$fails++;
	echo "  FAIL  $label: expected " . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n";
}

echo "detect_type\n";
$cases = array(
	'30x40 cm'          => 'unit',
	'12 cm'             => 'unit',
	'3 dagen'           => 'unit',
	'1,5 kg'            => 'unit',
	'42'                => 'number',
	'4,95'              => 'number',
	'gluten, ei, melk'  => 'list',
	'ja'                => 'yesno',
	'no'                => 'yesno',
	'2024-03-01'        => 'date',
	'01-03-2024'        => 'date',
	'https://x.nl/a?b'  => 'url',
	'<p>Tip</p>'        => 'html',
	'a:1:{s:1:"a";i:1;}' => 'serialized',
	'{"a":1}'           => 'json',
	'Zuurdesem brood | Bakkerij' => 'text',
	'Dit is een zin, met een komma erin die lang genoeg is om tekst te zijn.' => 'text',
);
foreach ( $cases as $in => $want ) {
	check( $in, $want, FA::detect_type( $in ) );
}
check( 'array value', 'serialized', FA::detect_type( array( 'brand' => 'x' ) ) );

echo "sources\n";
check( 'yoast', 'Yoast SEO', FA::source_for( '_yoast_wpseo_title' ) );
check( 'rank math', 'Rank Math', FA::source_for( 'rank_math_title' ) );
check( 'unknown', '', FA::source_for( '_old_dimensions' ) );

echo "report\n";
$a = new FA();
$a->add_product( array( array( 'key' => 'allergenen', 'value' => 'gluten, ei' ), array( 'key' => '_allergenen', 'value' => 'field_abc' ), array( 'key' => 'combi', 'value' => '7' ), array( 'key' => 'dag', 'value' => 'za, zo' ) ) );
$a->add_product( array( array( 'key' => 'allergenen', 'value' => 'gluten' ), array( 'key' => '_allergenen', 'value' => 'field_abc' ), array( 'key' => 'combi', 'value' => '8' ), array( 'key' => 'dag', 'value' => 'za' ) ) );
$a->add_product( array( array( 'key' => 'leeg', 'value' => '' ) ) );
$a->add_product( array( array( 'key' => 'dag', 'value' => 'vr' ) ) );
$r = array_column( $a->report( array( 7, 8 ) ), null, 'key' );
check( 'ACF reference key hidden', false, isset( $r['_allergenen'] ) );
check( 'ACF source', 'ACF', $r['allergenen']['source'] );
check( 'fill rate 2 of 4', 50, $r['allergenen']['fill_rate'] );
check( 'ID to product', 'id', $r['combi']['type'] );
check( 'empty field left out', false, isset( $r['leeg'] ) );
check( 'list with single items stays list', 'list', $r['dag']['type'] );


echo "Transforms\n";
$v = T::apply( 'split', array(), '30x40 cm' )['values'];
check( 'split 30x40 cm', array( 30.0, 40.0, 'cm' ), array( (float) $v['n1'], (float) $v['n2'], $v['unit'] ) );
check( 'split 18 × 8,5cm', 8.5, (float) T::apply( 'split', array(), '18 × 8,5cm' )['values']['n2'] );
check( 'extract number', '3', (string) T::apply( 'extract_number', array(), '3 dagen' )['values']['main'] );
check( 'extract number fails on text', true, null !== T::apply( 'extract_number', array(), 'vers' )['problem'] );
check( 'strip html', 'Tip: lekker', T::apply( 'strip_html', array(), '<p><strong>Tip:</strong> lekker</p>' )['values']['main'] );
check( 'yesno ja', '1', (string) T::apply( 'yesno', array(), 'ja' )['values']['main'] );
check( 'yesno nee', '0', (string) T::apply( 'yesno', array(), 'nee' )['values']['main'] );
check( 'date d-m-Y', '2025-12-01', T::apply( 'date', array(), '01-12-2025' )['values']['main'] );
check( 'date Ymd', '2025-12-01', T::apply( 'date', array(), '20251201' )['values']['main'] );
$vt = T::apply( 'value_table', array( 'separator' => ',', 'values' => array( 'gluten' => 'gluten', 'ei' => 'egg', 'noten' => '__skip' ) ), 'gluten, EI , noten, lupine' );
check( 'value table maps, ignores case and spaces', array( 'gluten', 'egg' ), $vt['values']['main'] );
check( 'value table reports missing', array( 'lupine' ), $vt['missing'] );
check( 'value table single', 'red', T::apply( 'value_table', array( 'values' => array( 'Rood' => 'red' ) ), 'rood ' )['values']['main'] );
check( 'seo vars', '%title% %sep% %sitename%', T::apply( 'seo_vars', array(), '%%title%% %%sep%% %%sitename%%' )['values']['main'] );
check( 'replace', 'Bakkerij Jansen', T::apply( 'replace', array( 'find' => 'van Dam', 'replace' => 'Jansen' ), 'Bakkerij van Dam' )['values']['main'] );
check( 'fixed', 'x', T::apply( 'fixed', array( 'value' => 'x' ), 'anything' )['values']['main'] );

echo "Rules\n";
$choices = array( 'gluten' => 'Gluten', 'egg' => 'Egg', 'milk' => 'Milk', 'nuts' => 'Nuts', 'sesame' => 'Sesame' );
check( 'match Dutch values', array( 'ei' => 'egg', 'melk' => 'milk', 'noten' => 'nuts', 'lupine' => '' ), Rules::match_values( array( 'ei', 'melk', 'noten', 'lupine' ), $choices ) );
check( 'match by label', 'egg', Rules::match_one( 'Egg', $choices ) );
$targets = array(
	'acf:w'  => array( 'id' => 'acf:w', 'label' => 'Width (cm)', 'group' => 'ACF', 'type' => 'number', 'name' => 'width_cm' ),
	'acf:h'  => array( 'id' => 'acf:h', 'label' => 'Height (cm)', 'group' => 'ACF', 'type' => 'number', 'name' => 'height_cm' ),
	'acf:a'  => array( 'id' => 'acf:a', 'label' => 'Allergens', 'group' => 'ACF', 'type' => 'checkbox', 'name' => 'allergens', 'choices' => $choices ),
	'acf:s'  => array( 'id' => 'acf:s', 'label' => 'Seasonal product', 'group' => 'ACF', 'type' => 'true_false', 'name' => 'seasonal' ),
	'meta:rank_math_title' => array( 'id' => 'meta:rank_math_title', 'label' => 'SEO title', 'group' => 'Rank Math', 'type' => 'text', 'name' => 'rank_math_title' ),
);
$f = function ( $key, $type, $samples, $source = '' ) {
	return array( 'key' => $key, 'type' => $type, 'samples' => $samples, 'source' => $source, 'fill_rate' => 80 );
};
$r = Rules::suggest_field( $f( '_old_dimensions', 'unit', array( '30x40 cm', '25x25 cm' ) ), $targets );
check( 'dimensions split into width and height', array( 'split', 'acf:w', 'acf:h' ), array( $r['transform'], $r['params']['parts']['n1'], $r['params']['parts']['n2'] ) );
$r = Rules::suggest_field( $f( 'allergenen', 'list', array( 'gluten, ei', 'melk' ), 'ACF' ), $targets );
check( 'allergenen → allergens value table', array( 'acf:a', 'value_table', 'egg' ), array( $r['target'], $r['transform'], $r['params']['values']['ei'] ) );
$r = Rules::suggest_field( $f( 'seizoensproduct', 'yesno', array( 'ja', 'nee' ) ), $targets );
check( 'seizoensproduct → seasonal yes/no', array( 'acf:s', 'yesno' ), array( $r['target'], $r['transform'] ) );
$r = Rules::suggest_field( $f( '_yoast_wpseo_title', 'text', array( '%%title%% %%sep%%' ), 'Yoast SEO' ), $targets );
check( 'Yoast title → Rank Math', array( 'meta:rank_math_title', 'seo_vars', 'high' ), array( $r['target'], $r['transform'], $r['confidence'] ) );
$r = Rules::suggest_field( $f( 'zzz_unknown', 'text', array( 'abc' ) ), $targets );
check( 'unknown field asks you', array( '', 'choose' ), array( $r['target'], $r['confidence'] ) );

echo "pick (serialized / JSON)\n";
$gpf = array( 'brand' => 'Van Dam', 'dims' => array( 'w' => 30 ), 'tags' => array( 'a', 'b' ), 'ok' => true );
check( 'array from REST', 'Van Dam', T::apply( 'pick', array( 'key' => 'brand' ), $gpf )['values']['main'] );
check( 'dot path', 30, T::apply( 'pick', array( 'key' => 'dims.w' ), $gpf )['values']['main'] );
check( 'list of values joins', 'a, b', T::apply( 'pick', array( 'key' => 'tags' ), $gpf )['values']['main'] );
check( 'true becomes 1', 1, T::apply( 'pick', array( 'key' => 'ok' ), $gpf )['values']['main'] );
check( 'serialized string', 'Van Dam', T::apply( 'pick', array( 'key' => 'brand' ), serialize( $gpf ) )['values']['main'] );
check( 'JSON string', 'red', T::apply( 'pick', array( 'key' => '0.color' ), '[{"color":"red"}]' )['values']['main'] );
check( 'missing key is a problem', true, null !== T::apply( 'pick', array( 'key' => 'nope' ), $gpf )['problem'] );
check( 'plain text is a problem', true, null !== T::apply( 'pick', array( 'key' => 'a' ), 'hello' )['problem'] );
check( 'serialized objects never come alive', true, null !== T::apply( 'pick', array( 'key' => 'x' ), 'O:8:"stdClass":1:{s:1:"x";i:1;}' )['problem'] );
check( 'keys from shortened samples', array( 'brand', 'google_product_category', 'condition' ), Rules::sample_keys( array( '{"brand":"Van Dam","google_product_category":"1876","condition":"n…' ) ) );
$r = Rules::suggest_field( array( 'key' => '_wc_gpf_data', 'type' => 'serialized', 'samples' => array( '{"brand":"Van Dam","condition":"new"}' ), 'source' => 'Google Product Feed', 'fill_rate' => 90 ), array( 'acf:brand' => array( 'id' => 'acf:brand', 'label' => 'Brand', 'group' => 'ACF', 'type' => 'text', 'name' => 'brand' ) ) );
check( 'feed data with a brand key → pick brand', array( 'acf:brand', 'pick', 'brand' ), array( $r['target'], $r['transform'], $r['params']['key'] ?? '' ) );

echo "check compare\n";
$side = function ( $orders, $total_cents, $refunded_cents, $status = array( 'completed' => 2 ) ) {
	return array( 'products' => 3, 'variations' => 1, 'customers' => 2, 'orders' => $orders, 'status' => $status, 'years' => array( '2024' => array( 'orders' => $orders, 'total' => $total_cents, 'refunded' => $refunded_cents, 'refunds' => $refunded_cents ? 1 : 0 ) ) );
};
$rows = Relaunch\Check\Check::compare( $side( 2, 1050, 0 ), $side( 2, 1050, 0 ) );
check( 'identical stores: every row ok', 0, count( array_filter( $rows, function ( $r ) { return ! $r['ok']; } ) ) );
check( 'rows: 4 totals + 1 status + 4 per year', 9, count( $rows ) );
$rows = Relaunch\Check\Check::compare( $side( 2, 1050, 250 ), $side( 2, 1049, 250 ) );
$bad  = array_values( array_filter( $rows, function ( $r ) { return ! $r['ok']; } ) );
check( 'one cent off is caught, as money', array( '2024 order total', true ), array( $bad[0]['label'] ?? '', $bad[0]['money'] ?? false ) );
$rows = Relaunch\Check\Check::compare( $side( 2, 1050, 0, array( 'completed' => 2 ) ), $side( 2, 1050, 0, array( 'completed' => 1, 'on-hold' => 1 ) ) );
$bad  = array_column( array_filter( $rows, function ( $r ) { return ! $r['ok']; } ), 'label' );
check( 'a status only one side has shows up', array( 'Completed', 'On-hold' ), array_values( $bad ) );

echo "field-level check\n";
use Relaunch\Check\FieldCheck as FC;
check( 'number: 4.50 is 4.5', FC::normalize( '4.5', 'number' ), FC::normalize( '4.50', 'number' ) );
check( 'number: comma decimal', '1.5', FC::normalize( '1,5', 'number' ) );
check( 'money: two decimals', '12.00', FC::normalize( 12, 'money' ) );
check( 'text: spaces and entities', 'Brood & banket', FC::normalize( "  Brood &amp;\n banket ", 'text' ) );
check( 'html: tags tidied away', FC::normalize( 'Vers gebakken. Elke dag.', 'html' ), FC::normalize( '<p>Vers <strong>gebakken</strong>.</p><p>Elke dag.</p>', 'html' ) );
check( 'email: case', 'jan@example.nl', FC::normalize( 'Jan@Example.NL', 'email' ) );
check( 'bool: 1, "1", true agree', array( '1', '1', '1' ), array( FC::normalize( 1, 'bool' ), FC::normalize( '1', 'bool' ), FC::normalize( true, 'bool' ) ) );
check( 'bool: 0, "", false agree', array( '0', '0', '0' ), array( FC::normalize( 0, 'bool' ), FC::normalize( '', 'bool' ), FC::normalize( false, 'bool' ) ) );
check( 'set: order and case ignored', FC::normalize( array( 'Egg', 'gluten' ), 'set' ), FC::normalize( array( 'gluten', 'egg' ), 'set' ) );
check( 'null and empty agree', '', FC::normalize( null ) );
$old_c = array(
	'email'      => 'an@example.nl',
	'first_name' => 'An',
	'last_name'  => 'de Vries',
	'billing'    => array( 'first_name' => 'An', 'last_name' => 'de Vries', 'address_1' => 'Hoofdstraat 1', 'city' => 'Utrecht', 'postcode' => '3511 AA', 'country' => 'NL', 'email' => 'an@example.nl', 'phone' => '0612345678' ),
	'shipping'   => array( 'first_name' => 'An', 'last_name' => 'de Vries', 'address_1' => '', 'city' => '', 'postcode' => '', 'country' => '' ),
);
$exp = FC::expected_customer( $old_c );
check( 'customer: only the fields the old store sends', false, isset( $exp['shipping_phone'] ) );
$same = array( 'email' => 'AN@example.nl', 'first_name' => 'An', 'last_name' => 'de Vries' );
foreach ( $old_c['billing'] as $k => $v ) {
	$same[ "billing_$k" ] = $v;
}
foreach ( $old_c['shipping'] as $k => $v ) {
	$same[ "shipping_$k" ] = $v;
}
check( 'customer moved correctly: no differences', array(), FC::diff( $exp, $same ) );
// The failure the counts can't see: billing data written into the shipping fields.
$swapped = $same;
foreach ( array( 'address_1', 'city', 'postcode', 'country' ) as $k ) {
	$swapped[ "shipping_$k" ] = $same[ "billing_$k" ];
	$swapped[ "billing_$k" ]  = '';
}
$d = array_column( FC::diff( $exp, $swapped ), null, 'field' );
check( 'billing in shipping: 8 differences', 8, count( $d ) );
check( 'billing city is found in shipping city', 'shipping_city', $d['billing_city']['found_in'] );
check( 'with a readable label', 'Shipping city', $d['billing_city']['found_label'] );
check( 'shipping city that should be empty has no "found in"', '', $d['shipping_city']['found_in'] );
check( 'one-letter values are never "found" elsewhere', '', FC::diff( array( 'a' => array( 'x', 'text', 'A' ), 'b' => array( 'y', 'text', 'B' ) ), array( 'a' => 'y', 'b' => 'x' ) )[0]['found_in'] );
check( 'sku renamed by the -2 rule still matches', array(), FC::diff( array( 'sku' => array( 'BVD-1003', 'sku', 'SKU' ) ), array( 'sku' => 'BVD-1003-2' ) ) );
check( 'other sku changes do not', 1, count( FC::diff( array( 'sku' => array( 'BVD-1003', 'sku', 'SKU' ) ), array( 'sku' => 'BVD-1004' ) ) ) );
$old_o = array( 'currency' => 'EUR', 'payment_method' => 'ideal', 'payment_method_title' => 'iDEAL', 'transaction_id' => 'tr_1', 'customer_note' => '', 'discount_total' => '0.00', 'shipping_total' => '4.95', 'total_tax' => '2.10', 'total' => '27.45', 'billing' => array( 'city' => 'Utrecht' ), 'shipping' => array( 'city' => 'Utrecht' ), 'line_items' => array( array( 'name' => 'Desem &amp; spelt', 'quantity' => 2, 'total' => '20.40' ), array( 'name' => 'Oud product', 'quantity' => 1, 'total' => '0.00' ) ) );
$exp = FC::expected_order( $old_o, 77, array( 501, 0 ) );
check( 'order: lines counted', 2, $exp['lines'][0] );
check( 'order: line name decoded', 'Desem & spelt', $exp['line_1_name'][0] );
$new_o = array( 'currency' => 'EUR', 'customer' => 77, 'payment_method' => 'ideal', 'payment_method_title' => 'iDEAL', 'transaction_id' => 'tr_1', 'customer_note' => '', 'discount_total' => '0', 'shipping_total' => '4.95', 'total_tax' => '2.1', 'total' => '27.45', 'billing_city' => 'Utrecht', 'shipping_city' => 'Utrecht', 'lines' => 2, 'line_1_name' => 'Desem & spelt', 'line_1_qty' => 2, 'line_1_total' => '20.4', 'line_1_product' => 501, 'line_2_name' => 'Oud product', 'line_2_qty' => 1, 'line_2_total' => '0', 'line_2_product' => 0 );
check( 'order moved correctly: no differences', array(), FC::diff( $exp, $new_o ) );
$new_o['line_1_product'] = 502;
check( 'a line linked to the wrong product is caught', array( 'line_1_product' ), array_column( FC::diff( $exp, $new_o ), 'field' ) );
$state = array( 'fields' => array(), 'field_diffs' => array() );
FC::tally( $state, 'order', array( 5, 9, '#1001' ), $exp, FC::diff( $exp, $new_o ) );
FC::tally( $state, 'order', array( 6, 10, '#1002' ), $exp, array() );
check( 'tally: items, fields, ok', array( 2, 2 * count( $exp ), 2 * count( $exp ) - 1, 1 ), array( $state['fields']['order']['items'], $state['fields']['order']['fields'], $state['fields']['order']['ok'], $state['fields']['order']['items_ok'] ) );
$rows = FC::rows( $state['fields'] );
check( 'rows: one per type with items, not ok', array( 1, false, 'Order fields compared (2 orders)' ), array( count( $rows ), $rows[0]['ok'], $rows[0]['label'] ) );

echo "\nredirects\n";
use Relaunch\Redirects\Redirects as R;
check( 'path: host dropped, one slash form', '/product/brood/', R::path( 'https://old.nl/product/brood' ) );
check( 'path: query kept', '/?p=12', R::path( 'https://old.nl/?p=12' ) );
check( 'path: home', '/', R::path( 'https://old.nl' ) );
$rows = array(
	array( 'type' => 'product', 'name' => 'Crème brûlée', 'from' => '/product/cr%C3%A8me-br%C3%BBl%C3%A9e/', 'to' => '/winkel/creme-brulee/', 'guessed' => false ),
	array( 'type' => 'cat', 'name' => '=Sale', 'from' => '/?product_cat=sale', 'to' => '/shop/', 'guessed' => false ),
);
$csv = explode( "\n", R::export( 'csv', $rows ) );
check( 'csv: header after BOM', "\xEF\xBB\xBFold_path,new_path,code,type,name", $csv[0] );
check( 'csv: no formula from a name', "/?product_cat=sale,/shop/,301,category,'=Sale", $csv[2] );
check( 'redirection: source,target,regex,code', '/winkel/creme-brulee/', str_getcsv( explode( "\n", R::export( 'redirection', $rows ) )[0], ',', '"', '' )[1] );
check( 'rankmath: source without leading slash', array( 'product/cr%C3%A8me-br%C3%BBl%C3%A9e/', 'exact', '/winkel/creme-brulee/', '301', 'active' ), str_getcsv( explode( "\n", R::export( 'rankmath', $rows ) )[1], ',', '"', '' ) );
$ht = R::export( 'htaccess', $rows );
check( 'htaccess: decoded path, optional slash', true, false !== strpos( $ht, 'RedirectMatch 301 "^/product/crème\-brûlée/?$" "/winkel/creme-brulee/"' ) );
check( 'htaccess: query-string source left out', false, strpos( $ht, 'product_cat' ) );
check( 'nginx: rewrite permanent', true, false !== strpos( R::export( 'nginx', $rows ), 'rewrite "^/product/crème\-brûlée/?$" "/winkel/creme-brulee/" permanent;' ) );

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
