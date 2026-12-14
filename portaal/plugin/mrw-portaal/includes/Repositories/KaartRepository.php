<?php
/**
 * Kaarten: lead, project en ticket.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Repositories;

use MrwPortaal\Install\Schema;
use MrwPortaal\Services\Rechten;

defined( 'ABSPATH' ) || exit;

final class KaartRepository {

	public const PREFIX = array( 'ticket' => 'T', 'project' => 'P', 'lead' => 'L' );

	/** Zonder rechtencheck: alleen voor interne logica. Gebruik vind_voor() voor alles wat naar een gebruiker gaat. */
	public static function vind( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE id = %d', $id ) ) ?: null;
	}

	public static function vind_voor( \WP_User $user, int $id ): ?object {
		$kaart = self::vind( $id );
		return Rechten::mag_kaart_zien( $user, $kaart ) ? $kaart : null;
	}

	public static function vind_nummer_voor( \WP_User $user, string $nummer ): ?object {
		global $wpdb;
		$kaart = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE nummer = %s', $nummer ) ) ?: null;
		return Rechten::mag_kaart_zien( $user, $kaart ) ? $kaart : null;
	}

	/**
	 * @param array{type?:string, bord_id?:int, klant_id?:int, open?:bool} $filters
	 * @return object[]
	 */
	public static function lijst_voor( \WP_User $user, array $filters = array() ): array {
		global $wpdb;
		$waar = array( Rechten::kaart_filter_sql( $user ) );
		if ( ! empty( $filters['type'] ) ) {
			$waar[] = $wpdb->prepare( 'k.type = %s', $filters['type'] );
		}
		if ( ! empty( $filters['bord_id'] ) ) {
			$waar[] = $wpdb->prepare( 'k.bord_id = %d', $filters['bord_id'] );
		}
		if ( ! empty( $filters['klant_id'] ) ) {
			$waar[] = $wpdb->prepare( 'k.klant_id = %d', $filters['klant_id'] );
		}
		if ( ! empty( $filters['open'] ) ) {
			$waar[] = 'k.gesloten_op IS NULL';
		}
		$sql = 'SELECT k.* FROM ' . Schema::tabel( 'kaarten' ) . ' k WHERE ' . implode( ' AND ', $waar ) . ' ORDER BY k.kolom_id, k.volgorde';
		return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL -- delen zijn hierboven voorbereid.
	}

	/** @param array<string,mixed> $data Moet type, bord_id, kolom_id en titel bevatten. */
	public static function maak( array $data ): int {
		global $wpdb;
		$tabel = Schema::tabel( 'kaarten' );
		$nu    = current_time( 'mysql', true );
		if ( isset( $data['velden'] ) && is_array( $data['velden'] ) ) {
			$data['velden'] = wp_json_encode( $data['velden'] );
		}
		if ( ! isset( $data['volgorde'] ) ) {
			$max              = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(volgorde) FROM $tabel WHERE kolom_id = %d", $data['kolom_id'] ) );
			$data['volgorde'] = null === $max ? 1024.0 : (float) $max + 1024.0;
		}
		$data = array_merge(
			array(
				'nummer'          => self::volgend_nummer( (string) $data['type'] ),
				'aangemaakt_door' => get_current_user_id(),
				'aangemaakt_op'   => $nu,
				'gewijzigd_op'    => $nu,
			),
			$data
		);
		$wpdb->insert( $tabel, $data );
		return (int) $wpdb->insert_id;
	}

	/** Volgend leesbaar nummer per type: T-1053, P-0088, L-0312. */
	public static function volgend_nummer( string $type ): string {
		global $wpdb;
		$prefix = self::PREFIX[ $type ] ?? 'K';
		$hoogste = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT MAX(CAST(SUBSTR(nummer, 3) AS UNSIGNED)) FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE type = %s',
				$type
			)
		);
		$start = 'ticket' === $type ? 1000 : 0;
		return sprintf( '%s-%04d', $prefix, max( (int) $hoogste, $start ) + 1 );
	}
}
