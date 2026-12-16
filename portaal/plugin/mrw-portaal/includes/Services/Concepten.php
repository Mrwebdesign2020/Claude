<?php
/**
 * Concepten voor de klant (0.23.0): een reactie en/of een statuswissel die de klant zou bereiken,
 * klaargezet via Claude Code. Pas als een teamlid in het portaal op Versturen klikt, krijgt de klant iets.
 *
 * Eén open concept per kaart per persoon: een nieuw concept vervangt het vorige.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;

defined( 'ABSPATH' ) || exit;

final class Concepten {

	private static function fout( string $code, string $bericht, int $status = 400, array $velden = array() ): \WP_Error {
		return new \WP_Error( $code, $bericht, array( 'status' => $status, 'velden' => $velden ) );
	}

	/** Krijgt de klant mail als een ticket naar deze kolom gaat? */
	public static function mailt_klant( object $kaart, string $kolom ): bool {
		if ( 'ticket' !== $kaart->type || ! $kaart->klant_id ) {
			return false;
		}
		global $wpdb;
		return (bool) (int) $wpdb->get_var( $wpdb->prepare( 'SELECT mail_klant FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE bord_id = %d AND sleutel = %s', $kaart->bord_id, $kolom ) );
	}

	/** @return object|null De kolom (sleutel, naam, mail_klant) op het bord van deze kaart. */
	private static function kolom( object $kaart, string $sleutel ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT sleutel, naam, mail_klant FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE bord_id = %d AND sleutel = %s', $kaart->bord_id, $sleutel ) ) ?: null;
	}

	/**
	 * Concept maken of het eigen open concept op deze kaart bijwerken. Null betekent: laat wat er al staat.
	 *
	 * @return array{id:int, vervangen:bool}|\WP_Error
	 */
	public static function bewaar( \WP_User $user, object $kaart, ?string $tekst, ?string $kolom = null ) {
		if ( ! Roles::is_team( $user ) || ! Rechten::mag_kaart_bewerken( $user, $kaart ) ) {
			return self::fout( 'mrw_verboden', 'Dit mag je niet doen.', 403 );
		}
		if ( ! $kaart->klant_id ) {
			return self::fout( 'mrw_ongeldig', 'Deze kaart hoort niet bij een klant: schrijf een interne notitie.' );
		}
		global $wpdb;
		$t     = Schema::tabel( 'concepten' );
		$eigen = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE kaart_id = %d AND user_id = %d", $kaart->id, $user->ID ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$tekst = null === $tekst ? (string) ( $eigen->tekst ?? '' ) : trim( sanitize_textarea_field( $tekst ) );
		$kolom = null === $kolom ? (string) ( $eigen->kolom ?? '' ) : sanitize_key( $kolom );
		if ( '' === $tekst && '' === $kolom ) {
			return self::fout( 'mrw_ongeldig', 'Een concept heeft een tekst of een status nodig.', 400, array( 'tekst' => 'Schrijf een reactie.' ) );
		}
		if ( mb_strlen( $tekst ) > Gesprek::MAX_TEKENS ) {
			return self::fout( 'mrw_ongeldig', 'De reactie is te lang.', 400, array( 'tekst' => 'De reactie is te lang.' ) );
		}
		if ( '' !== $kolom && ! self::kolom( $kaart, $kolom ) ) {
			return self::fout( 'mrw_ongeldig', 'Die status bestaat niet op dit bord.', 400, array( 'kolom' => 'Kies een bestaande status.' ) );
		}
		$nu  = current_time( 'mysql', true );
		$rij = array( 'tekst' => '' === $tekst ? null : $tekst, 'kolom' => '' === $kolom ? null : $kolom, 'gewijzigd_op' => $nu );
		if ( $eigen ) {
			$wpdb->update( $t, $rij, array( 'id' => (int) $eigen->id ) );
			$id = (int) $eigen->id;
		} else {
			$wpdb->insert( $t, $rij + array( 'kaart_id' => (int) $kaart->id, 'user_id' => $user->ID, 'bron' => 'claude', 'aangemaakt_op' => $nu ) );
			$id = (int) $wpdb->insert_id;
		}
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'gewijzigd_op' => $nu ), array( 'id' => (int) $kaart->id ) );
		Tickets::log( (int) $kaart->id, $user->ID, 'concept_gemaakt', array( 'concept_id' => $id ) );
		return array( 'id' => $id, 'vervangen' => (bool) $eigen );
	}

	/** @return array<int, array<string,mixed>> Open concepten op een kaart. */
	public static function voor_kaart( object $kaart ): array {
		global $wpdb;
		$rijen = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'concepten' ) . ' WHERE kaart_id = %d ORDER BY id', $kaart->id ) );
		return array_map(
			static function ( $r ) use ( $kaart ) {
				$u     = get_userdata( (int) $r->user_id );
				$kolom = $r->kolom ? self::kolom( $kaart, (string) $r->kolom ) : null;
				return array(
					'id'      => (int) $r->id,
					'tekst'   => (string) $r->tekst,
					'kolom'   => $kolom ? array( 'sleutel' => $kolom->sleutel, 'naam' => $kolom->naam, 'mail' => self::mailt_klant( $kaart, $kolom->sleutel ) ) : null,
					'wie'     => $u ? $u->display_name : 'Onbekend',
					'wanneer' => Tijd::relatief( (string) $r->gewijzigd_op ),
					'bron'    => 'claude' === $r->bron ? 'Claude Code' : (string) $r->bron,
				);
			},
			$rijen
		);
	}

	/** @param int[] $ids @return array<int,bool> Kaarten met een open concept. */
	public static function kaarten_met( array $ids ): array {
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( ! $ids ) {
			return array();
		}
		global $wpdb;
		$uit = array();
		foreach ( $wpdb->get_col( 'SELECT DISTINCT kaart_id FROM ' . Schema::tabel( 'concepten' ) . ' WHERE kaart_id IN (' . implode( ',', $ids ) . ')' ) as $id ) { // phpcs:ignore WordPress.DB.PreparedSQL -- alleen integers.
			$uit[ (int) $id ] = true;
		}
		return $uit;
	}

	private static function vind( object $kaart, int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'concepten' ) . ' WHERE id = %d AND kaart_id = %d', $id, $kaart->id ) ) ?: null;
	}

	/**
	 * Versturen door een teamlid, eventueel met aangepaste tekst of status. Eerst de reactie, dan de status.
	 *
	 * @param array{tekst?:string|null, kolom?:string|null} $aanpassing
	 * @return true|\WP_Error
	 */
	public static function verstuur( \WP_User $user, object $kaart, int $id, array $aanpassing = array() ) {
		if ( ! Roles::is_team( $user ) || ! Rechten::mag_kaart_bewerken( $user, $kaart ) ) {
			return self::fout( 'mrw_verboden', 'Dit mag je niet doen.', 403 );
		}
		$c = self::vind( $kaart, $id );
		if ( ! $c ) {
			return self::fout( 'mrw_niet_gevonden', 'Dit concept bestaat niet (meer). Misschien heeft een collega het al verstuurd.', 404 );
		}
		$tekst = array_key_exists( 'tekst', $aanpassing ) && null !== $aanpassing['tekst'] ? (string) $aanpassing['tekst'] : (string) $c->tekst;
		$kolom = array_key_exists( 'kolom', $aanpassing ) && null !== $aanpassing['kolom'] ? sanitize_key( (string) $aanpassing['kolom'] ) : (string) $c->kolom;
		if ( '' === trim( $tekst ) && '' === $kolom ) {
			return self::fout( 'mrw_ongeldig', 'Er is niets om te versturen.', 400, array( 'tekst' => 'Schrijf een reactie.' ) );
		}
		if ( '' !== $kolom && ! self::kolom( $kaart, $kolom ) ) {
			return self::fout( 'mrw_ongeldig', 'Die status bestaat niet op dit bord.', 400, array( 'kolom' => 'Kies een bestaande status.' ) );
		}
		global $wpdb;
		// Eerst weghalen: zo verstuurt niemand hetzelfde concept twee keer.
		if ( ! $wpdb->delete( Schema::tabel( 'concepten' ), array( 'id' => (int) $c->id ) ) ) {
			return self::fout( 'mrw_niet_gevonden', 'Dit concept is al verstuurd.', 404 );
		}
		if ( '' !== trim( $tekst ) ) {
			$res = Gesprek::team_bericht( $user, $kaart, $tekst, 'klant' );
			if ( is_wp_error( $res ) ) {
				$wpdb->insert( Schema::tabel( 'concepten' ), (array) $c );
				return $res;
			}
		}
		if ( '' !== $kolom ) {
			$verse = KaartRepository::vind( (int) $kaart->id );
			$res   = Bord::verplaats( $user, $verse, $kolom );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}
		Tickets::log( (int) $kaart->id, $user->ID, 'concept_verstuurd', array( 'concept_id' => (int) $c->id, 'aangepast' => trim( $tekst ) !== trim( (string) $c->tekst ) ) );
		return true;
	}

	/** @return true|\WP_Error */
	public static function gooi_weg( \WP_User $user, object $kaart, int $id ) {
		if ( ! Roles::is_team( $user ) || ! Rechten::mag_kaart_bewerken( $user, $kaart ) ) {
			return self::fout( 'mrw_verboden', 'Dit mag je niet doen.', 403 );
		}
		global $wpdb;
		if ( ! $wpdb->delete( Schema::tabel( 'concepten' ), array( 'id' => $id, 'kaart_id' => (int) $kaart->id ) ) ) {
			return self::fout( 'mrw_niet_gevonden', 'Dit concept bestaat niet (meer).', 404 );
		}
		Tickets::log( (int) $kaart->id, $user->ID, 'concept_weggegooid', array( 'concept_id' => $id ) );
		return true;
	}
}
