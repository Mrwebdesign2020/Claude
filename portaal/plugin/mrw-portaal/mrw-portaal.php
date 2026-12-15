<?php
/**
 * Plugin Name: Mr. Webdesign Portaal
 * Description: Klantportaal, supporttickets, borden en tijdregistratie voor Mr. Webdesign.
 * Version:     0.19.0
 * Requires PHP: 8.2
 * Requires at least: 6.7
 * Author:      Mr. Webdesign
 * Text Domain: mrw-portaal
 */

defined( 'ABSPATH' ) || exit;

define( 'MRW_PORTAAL_VERSIE', '0.19.0' );
define( 'MRW_PORTAAL_DB_VERSIE', 3 );
define( 'MRW_PORTAAL_PAD', __DIR__ );
define( 'MRW_PORTAAL_BESTAND', __FILE__ );

spl_autoload_register(
	static function ( string $klasse ): void {
		$prefix = 'MrwPortaal\\';
		if ( ! str_starts_with( $klasse, $prefix ) ) {
			return;
		}
		$pad = MRW_PORTAAL_PAD . '/includes/' . str_replace( '\\', '/', substr( $klasse, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $pad ) ) {
			require $pad;
		}
	}
);

register_activation_hook( __FILE__, array( \MrwPortaal\Install\Activator::class, 'activeer' ) );
register_deactivation_hook( __FILE__, array( \MrwPortaal\Install\Activator::class, 'deactiveer' ) );

add_action( 'plugins_loaded', array( \MrwPortaal\Plugin::class, 'start' ) );
