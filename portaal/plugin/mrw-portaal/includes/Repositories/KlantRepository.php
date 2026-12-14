<?php
/**
 * Klanten en contactpersonen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Repositories;

use MrwPortaal\Install\Schema;

defined( 'ABSPATH' ) || exit;

final class KlantRepository {

	public static function vind( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'klanten' ) . ' WHERE id = %d', $id ) ) ?: null;
	}

	public static function voor_gebruiker( int $user_id ): ?object {
		global $wpdb;
		$k = Schema::tabel( 'klanten' );
		$c = Schema::tabel( 'klant_contacten' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT k.* FROM $k k INNER JOIN $c c ON c.klant_id = k.id WHERE c.user_id = %d", $user_id )
		) ?: null;
	}

	/** @param array<string,mixed> $data */
	public static function maak( array $data ): int {
		global $wpdb;
		$nu = current_time( 'mysql', true );
		$wpdb->insert(
			Schema::tabel( 'klanten' ),
			array_merge( array( 'status' => 'actief', 'aangemaakt_op' => $nu, 'gewijzigd_op' => $nu ), $data )
		);
		return (int) $wpdb->insert_id;
	}

	/** Koppelt een gebruiker aan precies één klant (PLAN.md §4). */
	public static function koppel_contact( int $klant_id, int $user_id, string $rol = 'contact' ): void {
		global $wpdb;
		$wpdb->replace(
			Schema::tabel( 'klant_contacten' ),
			array( 'user_id' => $user_id, 'klant_id' => $klant_id, 'rol' => $rol, 'ontvangt_mail' => 1 )
		);
	}
}
