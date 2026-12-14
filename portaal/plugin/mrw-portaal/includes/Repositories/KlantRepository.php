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

	/**
	 * Klant + website + (optioneel) contract + contactpersoon in één keer. Bestaat het e-mailadres al
	 * als klantgebruiker, dan wordt die gekoppeld; een teamaccount wordt nooit klant.
	 *
	 * @param array{naam:string, domein?:string, contract?:string, email:string, voornaam?:string, achternaam?:string} $d
	 * @return array{klant_id:int, user_id:int}|\WP_Error
	 */
	public static function maak_compleet( array $d ) {
		$email = sanitize_email( $d['email'] ?? '' );
		if ( ! is_email( $email ) || empty( $d['naam'] ) ) {
			return new \WP_Error( 'mrw_ongeldig', 'Naam en een geldig e-mailadres zijn verplicht.' );
		}
		$user = get_user_by( 'email', $email );
		if ( $user && ! \MrwPortaal\Install\Roles::is_klant( $user ) ) {
			return new \WP_Error( 'mrw_ongeldig', 'Dit e-mailadres hoort bij een teamaccount.' );
		}
		global $wpdb;
		$klant_id = self::maak( array( 'naam' => sanitize_text_field( $d['naam'] ) ) );
		if ( ! empty( $d['domein'] ) ) {
			$wpdb->insert( Schema::tabel( 'websites' ), array( 'klant_id' => $klant_id, 'domein' => sanitize_text_field( $d['domein'] ), 'omgeving' => 'productie' ) );
		}
		if ( ! empty( $d['contract'] ) ) {
			$wpdb->insert( Schema::tabel( 'contracten' ), array( 'klant_id' => $klant_id, 'naam' => sanitize_text_field( $d['contract'] ), 'start_op' => current_time( 'Y-m-d' ) ) );
		}
		if ( ! $user ) {
			$voornaam = sanitize_text_field( $d['voornaam'] ?? '' );
			$achternaam = sanitize_text_field( $d['achternaam'] ?? '' );
			$id = wp_insert_user(
				array(
					'user_login'   => sanitize_user( strstr( $email, '@', true ) . '-' . wp_generate_password( 4, false ), true ),
					'user_email'   => $email,
					'user_pass'    => wp_generate_password( 32 ),
					'first_name'   => $voornaam,
					'last_name'    => $achternaam,
					'display_name' => trim( "$voornaam $achternaam" ) ?: $email,
					'role'         => \MrwPortaal\Install\Roles::KLANT,
				)
			);
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$user = get_user_by( 'id', $id );
		}
		self::koppel_contact( $klant_id, $user->ID, 'hoofdcontact' );
		return array( 'klant_id' => $klant_id, 'user_id' => $user->ID );
	}
}
