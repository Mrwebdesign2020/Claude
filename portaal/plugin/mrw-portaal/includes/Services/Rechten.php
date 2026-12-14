<?php
/**
 * Eén plek die beslist wie wat mag zien en wijzigen (PLAN.md §4, §15).
 *
 * Elke repository-methode die data voor een gebruiker ophaalt, gaat hierlangs.
 * Een klant ziet alleen kaarten van de eigen klant (tickets, en projecten die zichtbaar
 * zijn gezet), nooit interne berichten of bijlagen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class Rechten {

	/** @var array<int, int|null> */
	private static array $klant_cache = array();

	public static function klant_id_van( \WP_User $user ): ?int {
		if ( ! Roles::is_klant( $user ) ) {
			return null;
		}
		if ( ! array_key_exists( $user->ID, self::$klant_cache ) ) {
			$klant                            = KlantRepository::voor_gebruiker( $user->ID );
			self::$klant_cache[ $user->ID ] = $klant ? (int) $klant->id : null;
		}
		return self::$klant_cache[ $user->ID ];
	}

	public static function leeg_cache(): void {
		self::$klant_cache = array();
	}

	/** Leest het team mee? Briefing-gebruiker telt als lezer. */
	public static function is_lezer( \WP_User $user ): bool {
		return $user->exists() && $user->has_cap( 'mrw_team_lezen' );
	}

	public static function mag_kaart_zien( \WP_User $user, ?object $kaart ): bool {
		if ( ! $kaart ) {
			return false;
		}
		if ( self::is_lezer( $user ) ) {
			return true;
		}
		$klant_id = self::klant_id_van( $user );
		if ( ! $klant_id || (int) $kaart->klant_id !== $klant_id ) {
			return false;
		}
		return 'ticket' === $kaart->type || ( 'project' === $kaart->type && (int) $kaart->zichtbaar_voor_klant );
	}

	public static function mag_kaart_bewerken( \WP_User $user, ?object $kaart ): bool {
		return $kaart && $user->has_cap( 'mrw_bord_bewerken' );
	}

	/** Een klant mag alleen reageren op eigen tickets, het team op alles. */
	public static function mag_reageren( \WP_User $user, ?object $kaart ): bool {
		if ( ! $kaart || ! $user->has_cap( 'mrw_reageren' ) ) {
			return false;
		}
		if ( Roles::is_team( $user ) ) {
			return true;
		}
		return 'ticket' === $kaart->type && self::mag_kaart_zien( $user, $kaart );
	}

	public static function mag_bericht_zien( \WP_User $user, ?object $bericht, ?object $kaart ): bool {
		if ( ! $bericht || ! $kaart || (int) $bericht->kaart_id !== (int) $kaart->id ) {
			return false;
		}
		if ( ! self::mag_kaart_zien( $user, $kaart ) ) {
			return false;
		}
		return self::is_lezer( $user ) || 'klant' === $bericht->zichtbaarheid;
	}

	/** Bijlage zonder kaart (nog niet ingediend ticket): alleen voor wie hem uploadde. */
	public static function mag_bijlage_zien( \WP_User $user, ?object $bijlage, ?object $kaart ): bool {
		if ( ! $bijlage ) {
			return false;
		}
		if ( ! $bijlage->kaart_id ) {
			return (int) $bijlage->geupload_door === $user->ID;
		}
		if ( ! $kaart || (int) $kaart->id !== (int) $bijlage->kaart_id || ! self::mag_kaart_zien( $user, $kaart ) ) {
			return false;
		}
		if ( self::is_lezer( $user ) ) {
			return true;
		}
		if ( 'klant' !== $bijlage->zichtbaarheid ) {
			return false;
		}
		// Hangt de bijlage aan een bericht, dan moet ook dat bericht voor de klant zijn.
		if ( ! empty( $bijlage->bericht_id ) ) {
			global $wpdb;
			$zicht = $wpdb->get_var( $wpdb->prepare( 'SELECT zichtbaarheid FROM ' . \MrwPortaal\Install\Schema::tabel( 'berichten' ) . ' WHERE id = %d AND kaart_id = %d', $bijlage->bericht_id, $kaart->id ) );
			return 'klant' === $zicht;
		}
		return true;
	}

	/**
	 * WHERE-fragment voor kaartlijsten (alias k). Altijd via $wpdb->prepare opgebouwd.
	 */
	public static function kaart_filter_sql( \WP_User $user ): string {
		global $wpdb;
		if ( self::is_lezer( $user ) ) {
			return '1=1';
		}
		$klant_id = self::klant_id_van( $user );
		if ( ! $klant_id ) {
			return '1=0';
		}
		return $wpdb->prepare(
			"(k.klant_id = %d AND (k.type = 'ticket' OR (k.type = 'project' AND k.zichtbaar_voor_klant = 1)))",
			$klant_id
		);
	}

	/** WHERE-fragment voor berichten en bijlagen (alias b). */
	public static function zichtbaarheid_sql( \WP_User $user ): string {
		return self::is_lezer( $user ) ? '1=1' : "b.zichtbaarheid = 'klant'";
	}
}
