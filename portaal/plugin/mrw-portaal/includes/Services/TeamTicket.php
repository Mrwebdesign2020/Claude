<?php
/**
 * T11 — het team maakt zelf een ticket aan: namens een klant (bijv. na een telefoontje) of intern.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;

defined( 'ABSPATH' ) || exit;

final class TeamTicket {

	/**
	 * Klanten met hun websites, voor de keuzelijst in het formulier.
	 *
	 * @return array<int, array{id:int, naam:string, websites:array}>
	 */
	public static function klanten(): array {
		global $wpdb;
		$klanten  = $wpdb->get_results( 'SELECT id, naam FROM ' . Schema::tabel( 'klanten' ) . " WHERE status = 'actief' ORDER BY naam" ); // phpcs:ignore WordPress.DB.PreparedSQL -- vaste query.
		$websites = $wpdb->get_results( 'SELECT id, klant_id, domein FROM ' . Schema::tabel( 'websites' ) . " WHERE omgeving = 'productie' ORDER BY domein" ); // phpcs:ignore WordPress.DB.PreparedSQL -- vaste query.
		$per      = array();
		foreach ( $websites as $w ) {
			$per[ (int) $w->klant_id ][] = array( 'id' => (int) $w->id, 'domein' => $w->domein );
		}
		return array_map( static fn( $k ) => array( 'id' => (int) $k->id, 'naam' => $k->naam, 'websites' => $per[ (int) $k->id ] ?? array() ), $klanten );
	}

	/**
	 * @param array<string,mixed> $d klant_id, website_id, titel, omschrijving, prioriteit, deadline, kolom, aan_mij
	 * @return array{nummer:string, url:string}|\WP_Error
	 */
	public static function maak( \WP_User $user, array $d ) {
		if ( ! Roles::is_team( $user ) || ! $user->has_cap( 'mrw_bord_bewerken' ) ) {
			return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
		}
		global $wpdb;
		$fouten   = array();
		$klant_id = (int) ( $d['klant_id'] ?? 0 );
		if ( $klant_id && ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'klanten' ) . " WHERE id = %d AND status = 'actief'", $klant_id ) ) ) {
			$fouten['klant_id'] = 'Kies een klant uit de lijst.';
		}
		$website_id = (int) ( $d['website_id'] ?? 0 );
		if ( $website_id && ( ! $klant_id || ! in_array( $website_id, array_map( static fn( $w ) => (int) $w->id, Tickets::websites( $klant_id ) ), true ) ) ) {
			$fouten['website_id'] = 'Deze website hoort niet bij de klant.';
		}
		$titel = trim( sanitize_text_field( (string) ( $d['titel'] ?? '' ) ) );
		if ( '' === $titel ) {
			$fouten['titel'] = 'Geef het ticket een titel.';
		} elseif ( mb_strlen( $titel ) > 120 ) {
			$fouten['titel'] = 'Houd de titel korter dan 120 tekens.';
		}
		$omschrijving = trim( sanitize_textarea_field( (string) ( $d['omschrijving'] ?? '' ) ) );
		if ( mb_strlen( $omschrijving ) > 5000 ) {
			$fouten['omschrijving'] = 'Dit is te lang.';
		}
		$prio = (string) ( $d['prioriteit'] ?? '' );
		if ( '' !== $prio && ! isset( Bord::PRIO[ $prio ] ) ) {
			$fouten['prioriteit'] = 'Kies een prioriteit.';
		}
		$deadline = (string) ( $d['deadline'] ?? '' );
		if ( '' !== $deadline && ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) || ! checkdate( (int) substr( $deadline, 5, 2 ), (int) substr( $deadline, 8, 2 ), (int) substr( $deadline, 0, 4 ) ) ) ) {
			$fouten['deadline'] = 'Kies een geldige datum.';
		}
		$kolom = sanitize_key( (string) ( $d['kolom'] ?? 'nieuw' ) ) ?: 'nieuw';
		$plek  = $wpdb->get_row( $wpdb->prepare( 'SELECT c.id, c.bord_id FROM ' . Schema::tabel( 'kolommen' ) . ' c JOIN ' . Schema::tabel( 'borden' ) . " b ON b.id = c.bord_id WHERE b.sleutel = 'support' AND c.sleutel = %s AND c.is_eindstatus = 0", $kolom ) );
		if ( ! $plek ) {
			$fouten['kolom'] = 'Kies een kolom.';
		}
		if ( $fouten ) {
			return new \WP_Error( 'mrw_ongeldig', 'Controleer de gemarkeerde velden.', array( 'status' => 400, 'velden' => $fouten ) );
		}

		$kaart_id = KaartRepository::maak(
			array(
				'type'            => 'ticket',
				'bord_id'         => (int) $plek->bord_id,
				'kolom_id'        => (int) $plek->id,
				'klant_id'        => $klant_id ?: null,
				'website_id'      => $website_id ?: null,
				'titel'           => $titel,
				'omschrijving'    => '' === $omschrijving ? '' : wpautop( esc_html( $omschrijving ) ),
				'velden'          => array( 'bron' => 'team' ),
				'prioriteit'      => '' === $prio ? null : $prio,
				'deadline'        => '' === $deadline ? null : $deadline,
				'aangemaakt_door' => $user->ID,
			)
		);
		if ( ! $kaart_id ) {
			return new \WP_Error( 'mrw_opslaan_mislukt', 'Het ticket kon niet worden opgeslagen. Probeer het opnieuw.', array( 'status' => 500 ) );
		}
		if ( ! empty( $d['aan_mij'] ) ) {
			$wpdb->insert( Schema::tabel( 'kaart_toewijzingen' ), array( 'kaart_id' => $kaart_id, 'user_id' => $user->ID ) );
		}
		Tickets::log( $kaart_id, $user->ID, 'aangemaakt', array( 'door' => 'team', 'namens_klant' => (bool) $klant_id ) );

		$nummer = (string) KaartRepository::vind( $kaart_id )->nummer;
		return array( 'nummer' => $nummer, 'url' => home_url( '/team/support/' . $nummer ) );
	}
}
