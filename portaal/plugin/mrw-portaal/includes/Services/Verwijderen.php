<?php
/**
 * Een kaart (ticket, project of lead) definitief verwijderen. Alleen voor beheer.
 *
 * Alles wat bij de kaart hoort gaat mee: berichten, bijlagen (ook de bestanden), tijd, logboek,
 * toewijzingen, labels en checklist. Kaarten die ernaar verwijzen blijven bestaan:
 * - tickets van een project worden losse tickets;
 * - een project dat uit een lead kwam verliest alleen die verwijzing;
 * - een lead waarvan het project weg is, kan opnieuw worden omgezet.
 * Gefactureerde uren gaan nooit weg: dan weigert het verwijderen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Schema;

defined( 'ABSPATH' ) || exit;

final class Verwijderen {

	/** Zoveel verwijderde kaarten onthouden we (wie, wat, wanneer). */
	public const LOG_MAX = 100;
	public const LOG_OPTIE = 'mrw_verwijderde_kaarten';

	public static function mag( \WP_User $user ): bool {
		return Instellingen::mag( $user );
	}

	/**
	 * Wat er meegaat, voor de bevestigingsvraag.
	 *
	 * @return array{berichten:int, bijlagen:int, minuten:int, tickets:int, gefactureerd:bool, gefactureerd_minuten:int}
	 */
	public static function gevolgen( object $kaart ): array {
		global $wpdb;
		$id = (int) $kaart->id;
		$t  = Schema::tabel( 'tijdregels' );
		return array(
			'berichten'    => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'berichten' ) . ' WHERE kaart_id = %d', $id ) ),
			'bijlagen'     => count( self::bijlagen( $id ) ),
			'minuten'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(minuten), 0) FROM $t WHERE kaart_id = %d", $id ) ), // phpcs:ignore WordPress.DB.PreparedSQL
			'tickets'      => 'project' === $kaart->type ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'kaarten' ) . " WHERE parent_id = %d AND type = 'ticket'", $id ) ) : 0,
			'gefactureerd' => (bool) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE kaart_id = %d AND gefactureerd_op IS NOT NULL", $id ) ), // phpcs:ignore WordPress.DB.PreparedSQL
			'gefactureerd_minuten' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(minuten), 0) FROM $t WHERE kaart_id = %d AND gefactureerd_op IS NOT NULL", $id ) ), // phpcs:ignore WordPress.DB.PreparedSQL
		);
	}

	/**
	 * Gefactureerde uren blijven standaard bewaard. Alleen als de beheerder dat bewust aanvinkt
	 * ($ook_gefactureerd) gaan ze mee; de log onthoudt dan hoeveel minuten dat waren.
	 *
	 * @return true|\WP_Error
	 */
	public static function kaart( \WP_User $user, object $kaart, bool $ook_gefactureerd = false ) {
		if ( ! self::mag( $user ) ) {
			return new \WP_Error( 'mrw_verboden', 'Alleen een beheerder kan kaarten verwijderen.', array( 'status' => 403 ) );
		}
		$gevolgen = self::gevolgen( $kaart );
		if ( $gevolgen['gefactureerd'] && ! $ook_gefactureerd ) {
			return new \WP_Error(
				'mrw_gefactureerd',
				'Op deze kaart staan uren die al gefactureerd zijn. Vink aan dat die uren ook weg mogen, of zet de kaart op een afgeronde status.',
				array( 'status' => 409 )
			);
		}

		global $wpdb;
		$id       = (int) $kaart->id;
		$bijlagen = self::bijlagen( $id );

		$wpdb->query( defined( 'MRW_PORTAAL_TESTS' ) ? 'SAVEPOINT mrw_verwijderen' : 'START TRANSACTION' );
		try {
			foreach ( $bijlagen as $b ) {
				self::of_fout( $wpdb->delete( Schema::tabel( 'bijlagen' ), array( 'id' => (int) $b->id ) ) );
			}
			foreach ( array( 'berichten', 'activiteit', 'kaart_toewijzingen', 'kaart_labels', 'checklist_items', 'tijdregels' ) as $tabel ) {
				self::of_fout( $wpdb->delete( Schema::tabel( $tabel ), array( 'kaart_id' => $id ) ) );
			}
			self::of_fout( $wpdb->update( Schema::tabel( 'lead_inzendingen' ), array( 'kaart_id' => null ), array( 'kaart_id' => $id ) ) );

			// Kaarten die naar deze kaart verwijzen blijven bestaan.
			self::of_fout( $wpdb->update( Schema::tabel( 'kaarten' ), array( 'parent_id' => null ), array( 'parent_id' => $id ) ) );
			if ( 'project' === $kaart->type && $kaart->parent_id ) {
				self::vergeet_project( (int) $kaart->parent_id, (string) $kaart->nummer );
			}

			self::of_fout( $wpdb->delete( Schema::tabel( 'kaarten' ), array( 'id' => $id ) ) );
			$wpdb->query( defined( 'MRW_PORTAAL_TESTS' ) ? 'RELEASE SAVEPOINT mrw_verwijderen' : 'COMMIT' );
		} catch ( \RuntimeException $e ) {
			$wpdb->query( defined( 'MRW_PORTAAL_TESTS' ) ? 'ROLLBACK TO SAVEPOINT mrw_verwijderen' : 'ROLLBACK' );
			wp_cache_flush();
			return new \WP_Error( 'mrw_niet_verwijderd', 'De kaart kon niet worden verwijderd. Er is niets veranderd.', array( 'status' => 500 ) );
		}

		// Pas na het vastleggen de bestanden weg: mislukt de database, dan blijven ze staan.
		foreach ( $bijlagen as $b ) {
			Bestanden::verwijder( $b );
		}
		self::onthoud( $user, $kaart, $gevolgen['gefactureerd_minuten'] );
		return true;
	}

	/** @return array<int, array{nummer:string, titel:string, wie:string, op:string}> */
	public static function log(): array {
		return array_values( (array) get_option( self::LOG_OPTIE, array() ) );
	}

	/** @return object[] Bijlagen van de kaart zelf en van haar berichten. */
	private static function bijlagen( int $kaart_id ): array {
		global $wpdb;
		$b = Schema::tabel( 'bijlagen' );
		$m = Schema::tabel( 'berichten' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $b WHERE kaart_id = %d OR bericht_id IN (SELECT id FROM $m WHERE kaart_id = %d)", $kaart_id, $kaart_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/** De lead weet niet meer van het verwijderde project, zodat hij opnieuw kan worden omgezet. */
	private static function vergeet_project( int $lead_id, string $project_nummer ): void {
		global $wpdb;
		$lead = $wpdb->get_row( $wpdb->prepare( 'SELECT id, type, velden FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE id = %d', $lead_id ) );
		if ( ! $lead || 'lead' !== $lead->type ) {
			return;
		}
		$v = json_decode( (string) $lead->velden, true );
		if ( is_array( $v ) && ( $v['project'] ?? '' ) === $project_nummer ) {
			unset( $v['project'] );
			self::of_fout( $wpdb->update( Schema::tabel( 'kaarten' ), array( 'velden' => wp_json_encode( $v ), 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => $lead_id ) ) );
		}
	}

	private static function onthoud( \WP_User $user, object $kaart, int $gefactureerd = 0 ): void {
		$log = self::log();
		array_unshift(
			$log,
			array(
				'nummer' => (string) $kaart->nummer,
				'titel'  => (string) $kaart->titel,
				'wie'    => $user->display_name,
				'op'     => current_time( 'mysql', true ),
				'gefactureerde_minuten' => $gefactureerd,
			)
		);
		update_option( self::LOG_OPTIE, array_slice( $log, 0, self::LOG_MAX ), false );
	}

	/** @param int|false $res */
	private static function of_fout( $res ): void {
		if ( false === $res ) {
			throw new \RuntimeException( 'Databasefout' );
		}
	}
}
