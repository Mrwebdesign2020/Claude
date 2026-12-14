<?php
/**
 * Bijlagen (metadata; het bestand zelf staat in de privé-opslag).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Repositories;

use MrwPortaal\Install\Schema;
use MrwPortaal\Services\Rechten;

defined( 'ABSPATH' ) || exit;

final class BijlageRepository {

	public static function vind_voor( \WP_User $user, int $id ): ?object {
		global $wpdb;
		$bijlage = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'bijlagen' ) . ' WHERE id = %d', $id ) ) ?: null;
		if ( ! $bijlage ) {
			return null;
		}
		$kaart = $bijlage->kaart_id ? KaartRepository::vind( (int) $bijlage->kaart_id ) : null;
		return Rechten::mag_bijlage_zien( $user, $bijlage, $kaart ) ? $bijlage : null;
	}

	/** @return object[] */
	public static function voor_kaart( \WP_User $user, int $kaart_id ): array {
		if ( ! KaartRepository::vind_voor( $user, $kaart_id ) ) {
			return array();
		}
		global $wpdb;
		$sql = $wpdb->prepare(
			'SELECT b.* FROM ' . Schema::tabel( 'bijlagen' ) . ' b LEFT JOIN ' . Schema::tabel( 'berichten' ) . ' m ON m.id = b.bericht_id
			WHERE b.kaart_id = %d AND ' . Rechten::zichtbaarheid_sql( $user ) . ' AND ' . ( Rechten::is_lezer( $user ) ? '1=1' : "(b.bericht_id IS NULL OR m.zichtbaarheid = 'klant')" ) . ' ORDER BY b.id',
			$kaart_id
		);
		return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/** @param array<string,mixed> $data */
	public static function maak( array $data ): int {
		global $wpdb;
		$wpdb->insert( Schema::tabel( 'bijlagen' ), array_merge( array( 'aangemaakt_op' => current_time( 'mysql', true ) ), $data ) );
		return (int) $wpdb->insert_id;
	}
}
