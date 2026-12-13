<?php
/**
 * Tiny test runner for the pure parts (no WordPress needed): php tests/run.php
 */
define( 'ABSPATH', __DIR__ );
require __DIR__ . '/../includes/Scan/FieldAnalyzer.php';

use Relaunch\Scan\FieldAnalyzer as FA;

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

echo $fails ? "\n$fails failed\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
