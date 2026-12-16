<?php
/**
 * Bijlagen: uploaden als concept (vóór het indienen), weghalen en veilig ophalen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\BijlageRepository;
use MrwPortaal\Services\Bestanden;

defined( 'ABSPATH' ) || exit;

final class BijlageController extends Controller {

	public const MAX_PER_UUR = 60;

	public function routes(): void {
		$this->route( '/bijlagen', 'POST', array( $this, 'upload' ), $this->cap( 'mrw_reageren' ) );
		$this->route( '/bijlagen/(?P<id>\d+)', 'DELETE', array( $this, 'verwijder' ), array( $this, 'ingelogd' ) );
		$this->route( '/bijlagen/(?P<id>\d+)', 'GET', array( $this, 'lever' ), array( $this, 'ingelogd' ) );
	}

	/** Concept-bijlage: nog zonder kaart, alleen zichtbaar voor wie hem uploadde. */
	public function upload( \WP_REST_Request $request ) {
		$user    = wp_get_current_user();
		$sleutel = 'mrw_limiet_upload_' . $user->ID;
		$teller  = (int) get_transient( $sleutel );
		if ( $teller >= self::MAX_PER_UUR ) {
			return new \WP_Error( 'mrw_te_vaak', 'Je hebt het afgelopen uur veel bestanden geüpload. Probeer het later opnieuw.', array( 'status' => 429 ) );
		}

		$bestand = $request->get_file_params()['bestand'] ?? null;
		if ( ! is_array( $bestand ) || ! empty( $bestand['error'] ) || empty( $bestand['tmp_name'] ) ) {
			$te_groot = is_array( $bestand ) && in_array( (int) ( $bestand['error'] ?? 0 ), array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true );
			return new \WP_Error(
				'mrw_bestand_geweigerd',
				$te_groot ? 'Dit bestand is groter dan 25 MB. Maak het kleiner of stuur een link.' : 'Het bestand kwam niet goed binnen. Probeer het opnieuw.',
				array( 'status' => 400 )
			);
		}

		$is_upload = is_uploaded_file( $bestand['tmp_name'] );
		if ( ! $is_upload && ! ( defined( 'MRW_PORTAAL_TESTS' ) && MRW_PORTAAL_TESTS ) ) {
			return new \WP_Error( 'mrw_bestand_geweigerd', 'Het bestand kwam niet goed binnen. Probeer het opnieuw.', array( 'status' => 400 ) );
		}

		$opgeslagen = Bestanden::sla_op( (string) $bestand['tmp_name'], (string) ( $bestand['name'] ?? 'bestand' ), $is_upload );
		if ( is_wp_error( $opgeslagen ) ) {
			return $opgeslagen;
		}
		set_transient( $sleutel, $teller + 1, HOUR_IN_SECONDS );

		$id = BijlageRepository::maak(
			array_merge(
				$opgeslagen,
				array( 'kaart_id' => null, 'geupload_door' => $user->ID, 'zichtbaarheid' => 'klant' )
			)
		);
		return new \WP_REST_Response( $this->weergave( BijlageRepository::vind_voor( $user, $id ) ), 201 );
	}

	/** Alleen een eigen concept mag weg; een bijlage aan een ingediend ticket blijft. */
	public function verwijder( \WP_REST_Request $request ) {
		$bijlage = BijlageRepository::vind_voor( wp_get_current_user(), (int) $request['id'] );
		if ( ! $bijlage ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Niet gevonden.', array( 'status' => 404 ) );
		}
		if ( $bijlage->kaart_id || (int) $bijlage->geupload_door !== get_current_user_id() ) {
			return $this->verboden();
		}
		global $wpdb;
		Bestanden::verwijder( $bijlage );
		$wpdb->delete( Schema::tabel( 'bijlagen' ), array( 'id' => (int) $bijlage->id ) );
		return new \WP_REST_Response( null, 204 );
	}

	/** Levert het bestand na een rechtencheck. Afbeeldingen, pdf en video inline; de rest als download. */
	public function lever( \WP_REST_Request $request ) {
		$bijlage = BijlageRepository::vind_voor( wp_get_current_user(), (int) $request['id'] );
		$pad     = $bijlage ? Bestanden::volledig_pad( $bijlage ) : '';
		if ( ! $bijlage || ! $pad || ! is_readable( $pad ) ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Niet gevonden.', array( 'status' => 404 ) );
		}
		return self::stuur( $bijlage, $pad );
	}

	/**
	 * Levert een bijlage uit de privé-opslag. Afbeeldingen, PDF en video inline, de rest als download.
	 *
	 * @return \WP_REST_Response|never
	 */
	public static function stuur( object $bijlage, string $pad, bool $download = false ) {
		$inline = ! $download && (bool) preg_match( '#^(image/(png|jpeg|webp|gif)|application/pdf|video/(mp4|webm))$#', (string) $bijlage->mime );
		$naam   = str_replace( array( '"', "\r", "\n" ), '', (string) $bijlage->bestandsnaam_origineel );

		if ( defined( 'MRW_PORTAAL_TESTS' ) && MRW_PORTAAL_TESTS ) {
			return new \WP_REST_Response( array( 'pad' => $pad, 'mime' => $bijlage->mime, 'inline' => $inline ), 200 );
		}
		nocache_headers();
		header( 'Content-Type: ' . $bijlage->mime );
		header( 'Content-Length: ' . filesize( $pad ) );
		header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . $naam . '"; filename*=UTF-8\'\'' . rawurlencode( $naam ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox" );
		header( 'Cache-Control: private, max-age=0, no-store' );
		readfile( $pad ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/** @return array<string,mixed> */
	private function weergave( ?object $b ): array {
		if ( ! $b ) {
			return array();
		}
		return array(
			'id'    => (int) $b->id,
			'naam'  => $b->bestandsnaam_origineel,
			'mime'  => $b->mime,
			'bytes' => (int) $b->bytes,
			'url'   => add_query_arg( '_wpnonce', wp_create_nonce( 'wp_rest' ), rest_url( Router::NS . '/bijlagen/' . (int) $b->id ) ),
		);
	}

	/** Concepten die na een dag nog niet aan een ticket hangen, gaan weg (cron). */
	public static function ruim_concepten_op(): void {
		global $wpdb;
		$oud = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'bijlagen' ) . ' WHERE kaart_id IS NULL AND bericht_id IS NULL AND aangemaakt_op < %s LIMIT 200', gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) )
		);
		foreach ( $oud as $bijlage ) {
			Bestanden::verwijder( $bijlage );
			$wpdb->delete( Schema::tabel( 'bijlagen' ), array( 'id' => (int) $bijlage->id ) );
		}
	}
}
