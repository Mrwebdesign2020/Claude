<?php
/**
 * Integratietests tegen een echte WordPress-installatie (lokaal: WordPress + SQLite).
 * WP_PATH wijst naar de WordPress-map; de plugin moet daar actief zijn.
 */
$wp = getenv( 'WP_PATH' );
if ( ! $wp || ! is_file( $wp . '/wp-load.php' ) ) {
	fwrite( STDERR, "Zet WP_PATH naar een WordPress-installatie met mrw-portaal actief.\n" );
	exit( 1 );
}
$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = '/';
define( 'WP_USE_THEMES', false );
define( 'MRW_PORTAAL_TESTS', true );
require $wp . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require __DIR__ . '/TestCase.php';
