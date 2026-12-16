<?php
/**
 * Berichten aan de klant en interne notities.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Repositories;

use MrwPortaal\Install\Schema;
use MrwPortaal\Services\Rechten;

defined( 'ABSPATH' ) || exit;

final class BerichtRepository {

	/** @return object[] Alleen berichten die deze gebruiker mag zien; een klant krijgt nooit interne. */
	public static function voor_kaart( \WP_User $user, int $kaart_id ): array {
		$kaart = KaartRepository::vind_voor( $user, $kaart_id );
		if ( ! $kaart ) {
			return array();
		}
		global $wpdb;
		$sql = $wpdb->prepare(
			'SELECT b.* FROM ' . Schema::tabel( 'berichten' ) . ' b WHERE b.kaart_id = %d AND ' . Rechten::zichtbaarheid_sql( $user ) . ' ORDER BY b.aangemaakt_op, b.id',
			$kaart_id
		);
		return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	public static function vind_voor( \WP_User $user, int $id ): ?object {
		global $wpdb;
		$bericht = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'berichten' ) . ' WHERE id = %d', $id ) ) ?: null;
		if ( ! $bericht ) {
			return null;
		}
		$kaart = KaartRepository::vind( (int) $bericht->kaart_id );
		return Rechten::mag_bericht_zien( $user, $bericht, $kaart ) ? $bericht : null;
	}

	public static function maak( int $kaart_id, int $user_id, string $inhoud, string $zichtbaarheid = 'intern' ): int {
		global $wpdb;
		$wpdb->insert(
			Schema::tabel( 'berichten' ),
			array(
				'kaart_id'      => $kaart_id,
				'user_id'       => $user_id,
				'zichtbaarheid' => 'klant' === $zichtbaarheid ? 'klant' : 'intern',
				'inhoud'        => wp_kses( $inhoud, self::toegestane_html() ),
				'aangemaakt_op' => current_time( 'mysql', true ),
				'bron'          => \MrwPortaal\Services\Tickets::$via,
			)
		);
		return (int) $wpdb->insert_id;
	}

	/** @return array<string, array<string, bool>> Beperkte HTML voor berichten (PLAN.md §15). */
	public static function toegestane_html(): array {
		return array(
			'p' => array(), 'br' => array(), 'strong' => array(), 'em' => array(), 'ul' => array(), 'ol' => array(),
			'li' => array(), 'code' => array(), 'pre' => array(), 'blockquote' => array(),
			'a' => array( 'href' => true, 'rel' => true, 'target' => true ),
		);
	}
}
