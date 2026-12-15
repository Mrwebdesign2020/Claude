<?php
/**
 * Labels op kaarten (T2/T3/T15): per bord een eigen set, alleen voor het team. De klant ziet ze nooit.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Schema;

defined( 'ABSPATH' ) || exit;

final class Labels {

	public const KLEUREN = array(
		'neutraal' => 'Grijs',
		'teal'     => 'Petrol',
		'succes'   => 'Groen',
		'amber'    => 'Oker',
		'roest'    => 'Roest',
		'lime'     => 'Lime',
	);

	public const MAX = 20; // per bord

	private static function fout( string $bericht, array $velden = array(), int $status = 400 ): \WP_Error {
		return new \WP_Error( 400 === $status ? 'mrw_ongeldig' : 'mrw_verboden', $bericht, array( 'status' => $status, 'velden' => $velden ) );
	}

	private static function bord_id( string $bord ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'borden' ) . ' WHERE sleutel = %s', $bord ) );
	}

	/** Labels van een bord met het aantal open en dichte kaarten waarop ze staan. @return array<int, array{id:int, naam:string, kleur:string, aantal:int}> */
	public static function voor_bord( string $bord ): array {
		global $wpdb;
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT l.id, l.naam, l.kleur, (SELECT COUNT(*) FROM ' . Schema::tabel( 'kaart_labels' ) . ' kl WHERE kl.label_id = l.id) AS aantal FROM ' . Schema::tabel( 'labels' ) . ' l WHERE l.bord_id = %d ORDER BY l.naam', // phpcs:ignore WordPress.DB.PreparedSQL -- vaste tabellen.
				self::bord_id( $bord )
			)
		);
		return array_map( static fn( $r ) => array( 'id' => (int) $r->id, 'naam' => $r->naam, 'kleur' => $r->kleur, 'aantal' => (int) $r->aantal ), $rijen );
	}

	/** @param int[] $ids @return array<int, array<int, array{id:int, naam:string, kleur:string}>> kaart_id => labels */
	public static function van_kaarten( array $ids ): array {
		$ids = array_filter( array_map( 'intval', $ids ) );
		if ( ! $ids ) {
			return array();
		}
		global $wpdb;
		$rijen = $wpdb->get_results( 'SELECT kl.kaart_id, l.id, l.naam, l.kleur FROM ' . Schema::tabel( 'kaart_labels' ) . ' kl JOIN ' . Schema::tabel( 'labels' ) . ' l ON l.id = kl.label_id WHERE kl.kaart_id IN (' . implode( ',', $ids ) . ') ORDER BY l.naam' ); // phpcs:ignore WordPress.DB.PreparedSQL -- alleen integers.
		$uit   = array();
		foreach ( $rijen as $r ) {
			$uit[ (int) $r->kaart_id ][] = array( 'id' => (int) $r->id, 'naam' => $r->naam, 'kleur' => $r->kleur );
		}
		return $uit;
	}

	/** @return array{naam:string, kleur:string}|\WP_Error */
	private static function lees( array $d, int $bord_id, int $behalve = 0 ) {
		$naam  = trim( sanitize_text_field( (string) ( $d['naam'] ?? '' ) ) );
		$kleur = sanitize_key( (string) ( $d['kleur'] ?? 'neutraal' ) );
		$fout  = array();
		if ( '' === $naam || mb_strlen( $naam ) > 30 ) {
			$fout['naam'] = 'Geef het label een naam van maximaal 30 tekens.';
		} else {
			global $wpdb;
			$dubbel = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'labels' ) . ' WHERE bord_id = %d AND LOWER(naam) = %s AND id <> %d', $bord_id, mb_strtolower( $naam ), $behalve ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			if ( $dubbel ) {
				$fout['naam'] = 'Dit bord heeft al een label met deze naam.';
			}
		}
		if ( ! isset( self::KLEUREN[ $kleur ] ) ) {
			$fout['kleur'] = 'Kies een van de kleuren.';
		}
		return $fout ? self::fout( 'Controleer de gemarkeerde velden.', $fout ) : array( 'naam' => $naam, 'kleur' => $kleur );
	}

	/** @return array<string,mixed>|\WP_Error */
	public static function maak( \WP_User $user, string $bord, array $d ) {
		if ( ! Instellingen::mag( $user ) ) {
			return self::fout( 'Alleen beheer kan labels beheren.', array(), 403 );
		}
		$bord_id = self::bord_id( $bord );
		if ( ! $bord_id ) {
			return self::fout( 'Onbekend bord.' );
		}
		if ( count( self::voor_bord( $bord ) ) >= self::MAX ) {
			return self::fout( 'Een bord kan maximaal ' . self::MAX . ' labels hebben.', array( 'naam' => 'Een bord kan maximaal ' . self::MAX . ' labels hebben.' ) );
		}
		$w = self::lees( $d, $bord_id );
		if ( is_wp_error( $w ) ) {
			return $w;
		}
		global $wpdb;
		$wpdb->insert( Schema::tabel( 'labels' ), array( 'bord_id' => $bord_id, 'naam' => $w['naam'], 'kleur' => $w['kleur'] ) );
		return array( 'id' => (int) $wpdb->insert_id, 'naam' => $w['naam'], 'kleur' => $w['kleur'], 'aantal' => 0 );
	}

	private static function vind( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'labels' ) . ' WHERE id = %d', $id ) ) ?: null;
	}

	/** @return array<string,mixed>|\WP_Error */
	public static function wijzig( \WP_User $user, int $id, array $d ) {
		if ( ! Instellingen::mag( $user ) ) {
			return self::fout( 'Alleen beheer kan labels beheren.', array(), 403 );
		}
		$l = self::vind( $id );
		if ( ! $l ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Dit label bestaat niet.', array( 'status' => 404 ) );
		}
		$w = self::lees( array( 'naam' => $d['naam'] ?? $l->naam, 'kleur' => $d['kleur'] ?? $l->kleur ), (int) $l->bord_id, $id );
		if ( is_wp_error( $w ) ) {
			return $w;
		}
		global $wpdb;
		$wpdb->update( Schema::tabel( 'labels' ), $w, array( 'id' => $id ) );
		return array( 'id' => $id ) + $w;
	}

	/** Label weg, ook van alle kaarten. @return true|\WP_Error */
	public static function verwijder( \WP_User $user, int $id ) {
		if ( ! Instellingen::mag( $user ) ) {
			return self::fout( 'Alleen beheer kan labels beheren.', array(), 403 );
		}
		if ( ! self::vind( $id ) ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Dit label bestaat niet.', array( 'status' => 404 ) );
		}
		global $wpdb;
		$wpdb->delete( Schema::tabel( 'kaart_labels' ), array( 'label_id' => $id ) );
		$wpdb->delete( Schema::tabel( 'labels' ), array( 'id' => $id ) );
		return true;
	}

	/**
	 * De labels van een kaart vervangen door deze set (alleen labels van het bord van de kaart).
	 *
	 * @param int[] $ids
	 * @return array<int, array{id:int, naam:string, kleur:string}>|\WP_Error
	 */
	public static function zet( \WP_User $user, object $kaart, array $ids ) {
		if ( ! Rechten::mag_kaart_bewerken( $user, $kaart ) ) {
			return self::fout( 'Dit mag je niet doen.', array(), 403 );
		}
		global $wpdb;
		$ids     = array_values( array_unique( array_map( 'intval', $ids ) ) );
		$geldig  = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'labels' ) . ' WHERE bord_id = %d', $kaart->bord_id ) ) );
		if ( array_diff( $ids, $geldig ) ) {
			return self::fout( 'Dit label hoort niet bij dit bord.', array( 'labels' => 'Dit label hoort niet bij dit bord.' ) );
		}
		$oud = array_column( self::van_kaarten( array( (int) $kaart->id ) )[ (int) $kaart->id ] ?? array(), 'id' );
		sort( $oud );
		$nieuw = $ids;
		sort( $nieuw );
		if ( $oud !== $nieuw ) {
			$wpdb->delete( Schema::tabel( 'kaart_labels' ), array( 'kaart_id' => (int) $kaart->id ) );
			foreach ( $ids as $id ) {
				$wpdb->insert( Schema::tabel( 'kaart_labels' ), array( 'kaart_id' => (int) $kaart->id, 'label_id' => $id ) );
			}
			$namen = array_column( self::van_kaarten( array( (int) $kaart->id ) )[ (int) $kaart->id ] ?? array(), 'naam' );
			Tickets::log( (int) $kaart->id, $user->ID, 'labels_gewijzigd', array( 'labels' => $namen ) );
			$wpdb->update( Schema::tabel( 'kaarten' ), array( 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => (int) $kaart->id ) );
		}
		return self::van_kaarten( array( (int) $kaart->id ) )[ (int) $kaart->id ] ?? array();
	}
}
