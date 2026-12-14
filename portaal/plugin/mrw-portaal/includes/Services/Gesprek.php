<?php
/**
 * K5 — de klant reageert op een ticket of sluit het (PLAN.md §6, §8).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Mail\Mailer;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class Gesprek {

	public const MAX_PER_UUR = 30;
	public const MAX_TEKENS  = 10000;

	/**
	 * Reactie van de klant. Wachtte het ticket op de klant, of was het opgelost, dan gaat het terug naar
	 * "Ingepland" en hoort het team het (PLAN.md §6).
	 *
	 * @param mixed[] $bijlagen Id's van eigen concept-bijlagen.
	 * @return array{id:int}|\WP_Error
	 */
	public static function reageer( \WP_User $user, object $kaart, string $tekst, array $bijlagen = array() ) {
		if ( ! Rechten::mag_reageren( $user, $kaart ) || ! Rechten::klant_id_van( $user ) ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Niet gevonden.', array( 'status' => 404 ) );
		}
		$sleutel = 'mrw_limiet_reactie_' . $user->ID;
		$teller  = (int) get_transient( $sleutel );
		if ( $teller >= self::MAX_PER_UUR ) {
			return new \WP_Error( 'mrw_te_vaak', 'Je hebt het afgelopen uur veel reacties gestuurd. Bel ons als het dringend is.', array( 'status' => 429 ) );
		}

		$tekst    = trim( sanitize_textarea_field( $tekst ) );
		$bijlagen = array_slice( array_unique( array_filter( array_map( 'intval', $bijlagen ) ) ), 0, 20 );
		if ( '' === $tekst && ! $bijlagen ) {
			return new \WP_Error( 'mrw_ongeldig', 'Schrijf een reactie of voeg een bestand toe.', array( 'status' => 400, 'velden' => array( 'tekst' => 'Schrijf een reactie of voeg een bestand toe.' ) ) );
		}
		if ( mb_strlen( $tekst ) > self::MAX_TEKENS ) {
			return new \WP_Error( 'mrw_ongeldig', 'Je reactie is te lang. Zet de rest in een bijlage.', array( 'status' => 400, 'velden' => array( 'tekst' => 'Je reactie is te lang.' ) ) );
		}

		$bericht_id = BerichtRepository::maak( (int) $kaart->id, $user->ID, self::naar_html( $tekst ), 'klant' );
		$gekoppeld  = self::koppel_bijlagen( $user, (int) $kaart->id, $bericht_id, $bijlagen );
		set_transient( $sleutel, $teller + 1, HOUR_IN_SECONDS );

		$status = self::kolom_sleutel( $kaart );
		if ( in_array( $status, array( 'wacht_op_klant', 'opgelost' ), true ) ) {
			self::verplaats( $kaart, 'ingepland', $user->ID, 'opgelost' === $status ? 'heropend' : 'klant_reageerde' );
		} else {
			self::raak_aan( (int) $kaart->id );
		}
		Tickets::log( (int) $kaart->id, $user->ID, 'bericht_klant', array( 'bericht_id' => $bericht_id, 'bijlagen' => $gekoppeld ) );

		$kaart = KaartRepository::vind( (int) $kaart->id );
		self::mail_team(
			$kaart,
			"Reactie op {$kaart->nummer} – " . self::klantnaam( $kaart ),
			array( 'wie' => $user->display_name, 'tekst' => $tekst, 'bijlagen' => $gekoppeld, 'heropend' => 'opgelost' === $status, 'was_wachten' => 'wacht_op_klant' === $status )
		);
		return array( 'id' => $bericht_id );
	}

	/** De klant zet een open ticket zelf op "Opgelost". @return true|\WP_Error */
	public static function sluit( \WP_User $user, object $kaart ) {
		if ( ! Rechten::mag_reageren( $user, $kaart ) || ! Rechten::klant_id_van( $user ) ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Niet gevonden.', array( 'status' => 404 ) );
		}
		if ( $kaart->gesloten_op || 'opgelost' === self::kolom_sleutel( $kaart ) ) {
			return new \WP_Error( 'mrw_al_gesloten', 'Dit ticket is al gesloten.', array( 'status' => 409 ) );
		}
		self::verplaats( $kaart, 'opgelost', $user->ID, 'klant_sloot' );
		$kaart = KaartRepository::vind( (int) $kaart->id );
		self::mail_team( $kaart, "{$kaart->nummer} gesloten door de klant – " . self::klantnaam( $kaart ), array( 'wie' => $user->display_name, 'gesloten' => true ) );
		return true;
	}

	/**
	 * Zet een ticket in een kolom van het supportbord en houdt gesloten_op en wacht_op_klant_sinds bij.
	 * Ook bedoeld voor het teambord (T2).
	 */
	/**
	 * Bericht van het team. Standaard intern; "klant" is een bewuste keuze en mailt de contactpersonen (E2).
	 *
	 * @param mixed[] $bijlagen Id's van eigen concept-bijlagen.
	 * @return array{id:int}|\WP_Error
	 */
	public static function team_bericht( \WP_User $user, object $kaart, string $tekst, string $zichtbaarheid = 'intern', array $bijlagen = array() ) {
		if ( ! Roles::is_team( $user ) || ! Rechten::mag_kaart_bewerken( $user, $kaart ) ) {
			return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
		}
		$zichtbaarheid = 'klant' === $zichtbaarheid ? 'klant' : 'intern';
		if ( 'klant' === $zichtbaarheid && ! $kaart->klant_id ) {
			return new \WP_Error( 'mrw_ongeldig', 'Deze kaart hoort niet bij een klant.', array( 'status' => 400 ) );
		}
		$tekst    = trim( sanitize_textarea_field( $tekst ) );
		$bijlagen = array_slice( array_unique( array_filter( array_map( 'intval', $bijlagen ) ) ), 0, 20 );
		if ( '' === $tekst && ! $bijlagen ) {
			return new \WP_Error( 'mrw_ongeldig', 'Schrijf een bericht of voeg een bestand toe.', array( 'status' => 400, 'velden' => array( 'tekst' => 'Schrijf een bericht of voeg een bestand toe.' ) ) );
		}
		if ( mb_strlen( $tekst ) > self::MAX_TEKENS ) {
			return new \WP_Error( 'mrw_ongeldig', 'Het bericht is te lang.', array( 'status' => 400, 'velden' => array( 'tekst' => 'Het bericht is te lang.' ) ) );
		}

		$bericht_id = BerichtRepository::maak( (int) $kaart->id, $user->ID, self::naar_html( $tekst ), $zichtbaarheid );
		$gekoppeld  = self::koppel_bijlagen( $user, (int) $kaart->id, $bericht_id, $bijlagen );
		if ( $gekoppeld ) {
			global $wpdb;
			$wpdb->update( Schema::tabel( 'bijlagen' ), array( 'zichtbaarheid' => $zichtbaarheid ), array( 'bericht_id' => $bericht_id ) );
		}
		self::raak_aan( (int) $kaart->id );
		Tickets::log( (int) $kaart->id, $user->ID, 'klant' === $zichtbaarheid ? 'bericht_naar_klant' : 'notitie_intern', array( 'bericht_id' => $bericht_id, 'bijlagen' => $gekoppeld ) );

		if ( 'klant' === $zichtbaarheid ) {
			KlantMail::reactie( KaartRepository::vind( (int) $kaart->id ), $user, $tekst, $bericht_id );
		}
		return array( 'id' => $bericht_id );
	}

	/** Platte tekst → veilige HTML met klikbare links. */
	public static function naar_html( string $tekst ): string {
		if ( '' === $tekst ) {
			return '';
		}
		$html = wpautop( make_clickable( esc_html( $tekst ) ) );
		return str_replace( '<a href=', '<a rel="nofollow noopener" target="_blank" href=', $html );
	}

	public static function verplaats( object $kaart, string $kolom, ?int $user_id, string $reden = '', ?float $volgorde = null ): void {
		global $wpdb;
		$doel = $wpdb->get_row(
			$wpdb->prepare( 'SELECT id, is_eindstatus FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE bord_id = %d AND sleutel = %s', $kaart->bord_id, $kolom )
		);
		if ( ! $doel ) {
			return;
		}
		$van = self::kolom_sleutel( $kaart );
		$nu  = current_time( 'mysql', true );
		if ( null === $volgorde ) {
			$max      = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(volgorde) FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE kolom_id = %d', $doel->id ) );
			$volgorde = null === $max ? 1024.0 : (float) $max + 1024.0;
		}
		if ( $van === $kolom ) {
			// Alleen een andere plek in dezelfde kolom: geen statuswissel, geen logregel.
			$wpdb->update( Schema::tabel( 'kaarten' ), array( 'volgorde' => $volgorde ), array( 'id' => (int) $kaart->id ) );
			return;
		}
		$wpdb->update(
			Schema::tabel( 'kaarten' ),
			array(
				'kolom_id'             => (int) $doel->id,
				'volgorde'             => $volgorde,
				'gesloten_op'          => (int) $doel->is_eindstatus ? $nu : null,
				'wacht_op_klant_sinds' => 'wacht_op_klant' === $kolom ? $nu : null,
				'gewijzigd_op'         => $nu,
			),
			array( 'id' => (int) $kaart->id )
		);
		Tickets::log( (int) $kaart->id, $user_id, 'status_gewijzigd', array( 'van' => $van, 'naar' => $kolom, 'reden' => $reden ) );
	}

	public static function kolom_sleutel( object $kaart ): string {
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT sleutel FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE id = %d', $kaart->kolom_id ) );
	}

	private static function raak_aan( int $kaart_id ): void {
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => $kaart_id ) );
	}

	/** @param int[] $ids */
	private static function koppel_bijlagen( \WP_User $user, int $kaart_id, int $bericht_id, array $ids ): int {
		if ( ! $ids ) {
			return 0;
		}
		global $wpdb;
		$plek = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		return (int) $wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . Schema::tabel( 'bijlagen' ) . " SET kaart_id = %d, bericht_id = %d WHERE kaart_id IS NULL AND geupload_door = %d AND id IN ($plek)", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders
				array_merge( array( $kaart_id, $bericht_id, $user->ID ), $ids )
			)
		);
	}

	private static function klantnaam( object $kaart ): string {
		$klant = KlantRepository::vind( (int) $kaart->klant_id );
		return $klant ? $klant->naam : '';
	}

	/** Naar wie aan het ticket werkt; staat er niemand op, dan naar het hele team. @param array<string,mixed> $data */
	private static function mail_team( object $kaart, string $onderwerp, array $data ): void {
		global $wpdb;
		$adressen = $wpdb->get_col(
			$wpdb->prepare( "SELECT u.user_email FROM {$wpdb->users} u JOIN " . Schema::tabel( 'kaart_toewijzingen' ) . ' t ON t.user_id = u.ID WHERE t.kaart_id = %d', $kaart->id )
		);
		$adressen = $adressen ?: Tickets::team_adressen();
		$data     = array_merge( $data, array( 'kaart' => $kaart, 'link' => home_url( '/team/support/' . $kaart->nummer ) ) );
		foreach ( array_unique( $adressen ) as $adres ) {
			Mailer::stuur( $adres, $onderwerp, 'team-reactie', $data );
		}
	}
}
