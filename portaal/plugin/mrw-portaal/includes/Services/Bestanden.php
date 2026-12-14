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

	public const MAX_BYTES = 25 * 1024 * 1024;

	/** Toegestane soorten (PLAN.md §15): extensie => MIME-typen die de inhoud mag hebben. */
	public const TOEGESTAAN = array(
		'png'  => array( 'image/png' ),
		'jpg'  => array( 'image/jpeg' ),
		'jpeg' => array( 'image/jpeg' ),
		'webp' => array( 'image/webp' ),
		'gif'  => array( 'image/gif' ),
		'pdf'  => array( 'application/pdf' ),
		'docx' => array( 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream' ),
		'xlsx' => array( 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream' ),
		'txt'  => array( 'text/plain' ),
		'mp4'  => array( 'video/mp4' ),
		'webm' => array( 'video/webm', 'audio/webm' ),
		'mov'  => array( 'video/quicktime' ),
	);

	/** Netjes MIME-type voor opslag en levering, ongeacht wat finfo zei bij docx/xlsx. */
	private const LEVER_MIME = array(
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'mov'  => 'video/quicktime',
	);

	/**
	 * Controleert en bewaart een geüpload bestand in de privé-opslag. Het bestand krijgt een
	 * willekeurige naam; de originele naam staat alleen in de database.
	 *
	 * @return array{opslag_pad:string, mime:string, bytes:int, sha256:string, bestandsnaam_origineel:string}|\WP_Error
	 */
	public static function sla_op( string $tijdelijk, string $naam, bool $is_upload = true ) {
		if ( ! is_file( $tijdelijk ) ) {
			return self::fout( 'Het bestand kwam niet goed binnen. Probeer het opnieuw.' );
		}
		$bytes = (int) filesize( $tijdelijk );
		if ( $bytes <= 0 ) {
			return self::fout( 'Dit bestand is leeg.' );
		}
		if ( $bytes > self::MAX_BYTES ) {
			return self::fout( 'Dit bestand is groter dan 25 MB. Maak het kleiner of stuur een link.' );
		}

		$naam = sanitize_file_name( wp_basename( $naam ) );
		$ext  = strtolower( (string) pathinfo( $naam, PATHINFO_EXTENSION ) );
		if ( ! isset( self::TOEGESTAAN[ $ext ] ) ) {
			return self::fout( 'Dit soort bestand kunnen we niet aannemen. Gebruik png, jpg, pdf, docx, xlsx, txt of een video (mp4, webm).' );
		}

		$mime = self::mime_van_inhoud( $tijdelijk );
		if ( ! in_array( $mime, self::TOEGESTAAN[ $ext ], true ) ) {
			return self::fout( 'De inhoud van dit bestand past niet bij de extensie .' . $ext . '. Sla het opnieuw op en probeer het nog eens.' );
		}
		// Office-bestanden zijn zip-archieven: alleen accepteren als er echt een Office-document in zit.
		if ( in_array( $ext, array( 'docx', 'xlsx' ), true ) && ! self::is_office( $tijdelijk, $ext ) ) {
			return self::fout( 'Dit lijkt geen geldig ' . $ext . '-bestand.' );
		}

		self::bereid_opslag_voor();
		$submap = gmdate( 'Y/m' );
		$doel   = self::opslag_map() . '/' . $submap;
		if ( ! is_dir( $doel ) && ! wp_mkdir_p( $doel ) ) {
			return self::fout( 'Opslaan lukte niet. Probeer het later opnieuw.', 500 );
		}
		$schijfnaam = bin2hex( random_bytes( 16 ) ) . '.' . $ext;
		$gelukt     = $is_upload ? move_uploaded_file( $tijdelijk, "$doel/$schijfnaam" ) : copy( $tijdelijk, "$doel/$schijfnaam" );
		if ( ! $gelukt ) {
			return self::fout( 'Opslaan lukte niet. Probeer het later opnieuw.', 500 );
		}
		@chmod( "$doel/$schijfnaam", 0640 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors

		return array(
			'opslag_pad'             => "$submap/$schijfnaam",
			'mime'                   => self::LEVER_MIME[ $ext ] ?? $mime,
			'bytes'                  => $bytes,
			'sha256'                 => (string) hash_file( 'sha256', "$doel/$schijfnaam" ),
			'bestandsnaam_origineel' => $naam,
		);
	}

	public static function mime_van_inhoud( string $pad ): string {
		if ( class_exists( 'finfo' ) ) {
			$finfo = new \finfo( FILEINFO_MIME_TYPE );
			return (string) $finfo->file( $pad );
		}
		return function_exists( 'mime_content_type' ) ? (string) mime_content_type( $pad ) : 'application/octet-stream';
	}

	private static function is_office( string $pad, string $ext ): bool {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return true; // Geen manier om te kijken; de extensie- en MIME-check hebben al gedraaid.
		}
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $pad ) ) {
			return false;
		}
		$verwacht = 'docx' === $ext ? 'word/document.xml' : 'xl/workbook.xml';
		$ok       = false !== $zip->locateName( '[Content_Types].xml' ) && false !== $zip->locateName( $verwacht );
		$zip->close();
		return $ok;
	}

	public static function volledig_pad( object $bijlage ): string {
		$pad = self::opslag_map() . '/' . ltrim( (string) $bijlage->opslag_pad, '/' );
		// Nooit buiten de opslagmap.
		return str_contains( (string) $bijlage->opslag_pad, '..' ) ? '' : $pad;
	}

	public static function verwijder( object $bijlage ): void {
		$pad = self::volledig_pad( $bijlage );
		if ( $pad && is_file( $pad ) ) {
			wp_delete_file( $pad );
		}
	}

	private static function fout( string $bericht, int $status = 400 ): \WP_Error {
		return new \WP_Error( 'mrw_bestand_geweigerd', $bericht, array( 'status' => $status ) );
	}
}
