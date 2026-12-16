<?php
/**
 * Persoonlijke sleutels voor de Claude-koppeling (0.22.0).
 *
 * Een sleutel hoort bij één teamlid, werkt alleen op de MCP-route en mag alleen lezen. In de database
 * staat alleen een hash; de sleutel zelf zie je één keer bij het aanmaken.
 *
 * Vorm: mrwc_<id 12 hex>_<geheim 40 tekens>.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;

defined( 'ABSPATH' ) || exit;

final class ClaudeSleutels {

	public const OPTIE = 'mrw_claude_sleutels';

	public const MAX_PER_PERSOON = 5;

	/** Hoe vaak "laatst gebruikt" wordt bijgewerkt (niet bij elke aanroep een schrijfactie). */
	private const GEBRUIKT_INTERVAL = 300;

	public static function mag( ?\WP_User $user ): bool {
		return Roles::is_team( $user );
	}

	/** @return array<string, array{user_id:int, naam:string, hash:string, gemaakt:string, gebruikt:?string}> */
	private static function alle(): array {
		$alle = get_option( self::OPTIE, array() );
		return is_array( $alle ) ? $alle : array();
	}

	private static function bewaar( array $alle ): void {
		update_option( self::OPTIE, $alle, false );
	}

	private static function hash( string $geheim ): string {
		return hash_hmac( 'sha256', $geheim, wp_salt( 'auth' ) );
	}

	/** De eigen sleutels, zonder hash. @return array<int, array{id:string, naam:string, gemaakt:string, gebruikt:string}> */
	public static function lijst( \WP_User $user ): array {
		$uit = array();
		foreach ( self::alle() as $id => $s ) {
			if ( (int) $s['user_id'] !== $user->ID ) {
				continue;
			}
			$uit[] = array(
				'id'      => (string) $id,
				'naam'    => (string) $s['naam'],
				'gemaakt' => Tijd::datum( Tijd::lokaal( (string) $s['gemaakt'] ) ),
				'gebruikt' => empty( $s['gebruikt'] ) ? 'nog niet' : Tijd::relatief( (string) $s['gebruikt'] ),
				'schrijven' => ! empty( $s['schrijven'] ),
			);
		}
		return $uit;
	}

	/**
	 * Nieuwe sleutel. Geeft de sleutel één keer terug.
	 *
	 * @param bool $schrijven Ook schrijven: status, notities, tijd en concepten (0.23.0).
	 * @return array{sleutel:string, id:string, naam:string, schrijven:bool}|\WP_Error
	 */
	public static function maak( \WP_User $user, string $naam = '', bool $schrijven = false ) {
		if ( ! self::mag( $user ) ) {
			return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
		}
		$naam = trim( sanitize_text_field( $naam ) );
		$naam = '' === $naam ? 'Claude Code ' . current_time( 'Y-m-d H:i' ) : mb_substr( $naam, 0, 60 );
		if ( count( self::lijst( $user ) ) >= self::MAX_PER_PERSOON ) {
			return new \WP_Error( 'mrw_te_veel_sleutels', 'Je hebt al ' . self::MAX_PER_PERSOON . ' sleutels. Trek eerst een oude in.', array( 'status' => 400 ) );
		}
		$alle = self::alle();
		do {
			$id = bin2hex( random_bytes( 6 ) );
		} while ( isset( $alle[ $id ] ) );
		$geheim      = wp_generate_password( 40, false, false );
		$alle[ $id ] = array(
			'user_id'  => $user->ID,
			'naam'     => $naam,
			'hash'     => self::hash( $geheim ),
			'gemaakt'  => current_time( 'mysql', true ),
			'gebruikt' => null,
			'schrijven' => $schrijven,
		);
		self::bewaar( $alle );
		return array( 'sleutel' => 'mrwc_' . $id . '_' . $geheim, 'id' => $id, 'naam' => $naam, 'schrijven' => $schrijven );
	}

	/** Eigen sleutel intrekken. @return true|\WP_Error */
	public static function trek_in( \WP_User $user, string $id ) {
		$alle = self::alle();
		if ( ! isset( $alle[ $id ] ) || (int) $alle[ $id ]['user_id'] !== $user->ID ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Deze sleutel bestaat niet (meer).', array( 'status' => 404 ) );
		}
		unset( $alle[ $id ] );
		self::bewaar( $alle );
		return true;
	}

	/** Alle sleutels van iemand weg (bij verwijderen of als iemand geen teamlid meer is). */
	public static function trek_alles_in( int $user_id ): void {
		$alle = self::alle();
		$rest = array_filter( $alle, static fn( $s ) => (int) $s['user_id'] !== $user_id );
		if ( count( $rest ) !== count( $alle ) ) {
			self::bewaar( $rest );
		}
	}

	/** De eigenaar van een geldige sleutel, als die nog in het team zit. */
	public static function controleer( string $sleutel ): ?\WP_User {
		$s = self::sleutel( $sleutel );
		return $s ? $s['user'] : null;
	}

	/** @return array{user:\WP_User, schrijven:bool, id:string}|null Eigenaar en rechten van een geldige sleutel. */
	public static function sleutel( string $sleutel ): ?array {
		if ( ! preg_match( '/^mrwc_([a-f0-9]{12})_([A-Za-z0-9]{40})$/', trim( $sleutel ), $m ) ) {
			return null;
		}
		$alle = self::alle();
		$s    = $alle[ $m[1] ] ?? null;
		if ( ! $s || ! hash_equals( (string) $s['hash'], self::hash( $m[2] ) ) ) {
			return null;
		}
		$user = get_userdata( (int) $s['user_id'] );
		if ( ! $user || ! self::mag( $user ) ) {
			return null;
		}
		$nu = current_time( 'mysql', true );
		if ( empty( $s['gebruikt'] ) || strtotime( $nu ) - strtotime( (string) $s['gebruikt'] ) > self::GEBRUIKT_INTERVAL ) {
			$alle[ $m[1] ]['gebruikt'] = $nu;
			self::bewaar( $alle );
		}
		return array( 'user' => $user, 'schrijven' => ! empty( $s['schrijven'] ), 'id' => $m[1] );
	}

	/** Gegevens voor het tabblad in de instellingen. @return array<string,mixed>|null */
	public static function scherm( \WP_User $user ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		return array(
			'sleutels' => self::lijst( $user ),
			'url'      => rest_url( 'mrw/v1/mcp' ),
			'max'      => self::MAX_PER_PERSOON,
		);
	}
}
