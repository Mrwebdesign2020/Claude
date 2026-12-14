<?php
/**
 * Privé-opslag voor bijlagen (PLAN.md §15).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

defined( 'ABSPATH' ) || exit;

final class Bestanden {

	/**
	 * Map voor privébestanden. Bij voorkeur buiten de webroot via de constante
	 * MRW_PORTAAL_OPSLAG in wp-config.php; anders uploads/mrw-private met een blokkade.
	 */
	public static function opslag_map(): string {
		if ( defined( 'MRW_PORTAAL_OPSLAG' ) && MRW_PORTAAL_OPSLAG ) {
			return rtrim( (string) MRW_PORTAAL_OPSLAG, '/\\' );
		}
		$uploads = wp_upload_dir( null, false );
		return $uploads['basedir'] . '/mrw-private';
	}

	public static function buiten_webroot(): bool {
		return defined( 'MRW_PORTAAL_OPSLAG' ) && MRW_PORTAAL_OPSLAG
			&& ! str_starts_with( wp_normalize_path( self::opslag_map() ), wp_normalize_path( ABSPATH ) );
	}

	public static function bereid_opslag_voor(): void {
		$map = self::opslag_map();
		if ( ! is_dir( $map ) ) {
			wp_mkdir_p( $map );
		}
		// Ook buiten de webroot schaadt een blokkade niet.
		$htaccess = $map . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			file_put_contents( $htaccess, "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( ! file_exists( $map . '/index.php' ) ) {
			file_put_contents( $map . '/index.php', "<?php\n// Stilte.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
}
