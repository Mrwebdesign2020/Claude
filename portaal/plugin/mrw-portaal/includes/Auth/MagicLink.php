<?php
/**
 * Inloggen zonder wachtwoord: link + 6-cijferige code (PLAN.md §15, BOUWPLAN.md 1A).
 *
 * Alleen hashes worden opgeslagen. Een link is 15 minuten geldig en één keer bruikbaar.
 * Na 5 foute codes vervalt de aanvraag.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Auth;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;

defined( 'ABSPATH' ) || exit;

final class MagicLink {

	public const GELDIG_MINUTEN   = 15;
	public const MAX_CODEPOGINGEN = 5;
	public const MAX_AANVRAGEN    = 5; // Per uur, per e-mailadres én per IP.

	/**
	 * Vraagt een inloglink aan. Geeft altijd hetzelfde terug (geen informatie over welke adressen bestaan).
	 * Alleen klanten krijgen een link; het team logt in met wachtwoord + 2FA.
	 *
	 * @return array{verstuurd:bool, reden?:string, token?:string, code?:string} Token en code alleen voor tests.
	 */
	public static function vraag_aan( string $email, string $ip ): array {
		$email = strtolower( trim( $email ) );

		if ( ! self::binnen_limiet( 'mail_' . md5( $email ) ) || ! self::binnen_limiet( 'ip_' . md5( $ip ) ) ) {
			return array( 'verstuurd' => false, 'reden' => 'limiet' );
		}
		$user = is_email( $email ) ? get_user_by( 'email', $email ) : false;
		if ( ! $user || ! Roles::is_klant( $user ) ) {
			return array( 'verstuurd' => false, 'reden' => 'onbekend' );
		}

		global $wpdb;
		$tabel = Schema::tabel( 'inlogtokens' );
		// Oudere, ongebruikte aanvragen van deze gebruiker vervallen: alleen de nieuwste mail werkt.
		$wpdb->query( $wpdb->prepare( "DELETE FROM $tabel WHERE user_id = %d AND gebruikt_op IS NULL", $user->ID ) );

		$token = self::base64url( random_bytes( 32 ) );
		$code  = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		$nu    = time();
		$wpdb->insert(
			$tabel,
			array(
				'user_id'       => $user->ID,
				'token_hash'    => self::hash( $token ),
				'code_hash'     => self::hash( $user->ID . '|' . $code ),
				'verloopt_op'   => gmdate( 'Y-m-d H:i:s', $nu + self::GELDIG_MINUTEN * MINUTE_IN_SECONDS ),
				'ip'            => substr( $ip, 0, 45 ),
				'aangemaakt_op' => gmdate( 'Y-m-d H:i:s', $nu ),
			)
		);

		\MrwPortaal\Mail\Mailer::stuur(
			$user->user_email,
			'Je inloglink voor het Mr. Webdesign Portaal',
			'inloglink',
			array(
				'naam'    => $user->first_name ? $user->first_name : $user->display_name,
				'link'    => home_url( '/inloggen/link/' . $token ),
				'code'    => $code,
				'minuten' => self::GELDIG_MINUTEN,
			)
		);

		return array( 'verstuurd' => true, 'token' => $token, 'code' => $code );
	}

	/** Controleert een link-token. Geeft de gebruiker terug of een WP_Error met een begrijpelijke reden. */
	public static function verzilver_token( string $token ): \WP_User|\WP_Error {
		global $wpdb;
		$tabel = Schema::tabel( 'inlogtokens' );
		$rij   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tabel WHERE token_hash = %s", self::hash( $token ) ) );
		return self::verzilver( $rij );
	}

	/** Controleert e-mail + code (voor wie de mail op een ander apparaat leest). */
	public static function verzilver_code( string $email, string $code ): \WP_User|\WP_Error {
		$user = get_user_by( 'email', strtolower( trim( $email ) ) );
		if ( ! $user ) {
			return new \WP_Error( 'mrw_code_onjuist', 'Deze code klopt niet. Controleer de mail of vraag een nieuwe link aan.' );
		}
		global $wpdb;
		$tabel = Schema::tabel( 'inlogtokens' );
		$rij   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM $tabel WHERE user_id = %d AND gebruikt_op IS NULL ORDER BY id DESC LIMIT 1", $user->ID )
		);
		if ( ! $rij ) {
			return new \WP_Error( 'mrw_code_onjuist', 'Deze code klopt niet. Controleer de mail of vraag een nieuwe link aan.' );
		}
		$code = preg_replace( '/\D/', '', $code );
		if ( ! hash_equals( $rij->code_hash, self::hash( $user->ID . '|' . $code ) ) ) {
			$pogingen = (int) $rij->pogingen + 1;
			if ( $pogingen >= self::MAX_CODEPOGINGEN ) {
				$wpdb->delete( $tabel, array( 'id' => $rij->id ) );
				return new \WP_Error( 'mrw_code_verlopen', 'Te vaak een verkeerde code. Vraag een nieuwe inloglink aan.' );
			}
			$wpdb->update( $tabel, array( 'pogingen' => $pogingen ), array( 'id' => $rij->id ) );
			return new \WP_Error( 'mrw_code_onjuist', 'Deze code klopt niet. Controleer de mail of vraag een nieuwe link aan.' );
		}
		return self::verzilver( $rij );
	}

	private static function verzilver( ?object $rij ): \WP_User|\WP_Error {
		if ( ! $rij ) {
			return new \WP_Error( 'mrw_link_onbekend', 'Deze link werkt niet (meer). Vraag een nieuwe aan.' );
		}
		if ( null !== $rij->gebruikt_op ) {
			return new \WP_Error( 'mrw_link_gebruikt', 'Deze link is al gebruikt. Vraag een nieuwe aan.' );
		}
		if ( strtotime( $rij->verloopt_op . ' UTC' ) < time() ) {
			return new \WP_Error( 'mrw_link_verlopen', 'Deze link is verlopen. Vraag een nieuwe aan.' );
		}
		global $wpdb;
		// Atomair markeren: bij twee gelijktijdige klikken wint er maar één.
		$geraakt = $wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . Schema::tabel( 'inlogtokens' ) . ' SET gebruikt_op = %s WHERE id = %d AND gebruikt_op IS NULL',
				gmdate( 'Y-m-d H:i:s' ),
				$rij->id
			)
		);
		if ( 1 !== (int) $geraakt ) {
			return new \WP_Error( 'mrw_link_gebruikt', 'Deze link is al gebruikt. Vraag een nieuwe aan.' );
		}
		$user = get_user_by( 'id', (int) $rij->user_id );
		if ( ! $user || ! Roles::is_klant( $user ) ) {
			return new \WP_Error( 'mrw_link_onbekend', 'Deze link werkt niet (meer). Vraag een nieuwe aan.' );
		}
		return $user;
	}

	/** Ruimt verlopen en gebruikte aanvragen op (cron). */
	public static function opruimen(): int {
		global $wpdb;
		$grens = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
		return (int) $wpdb->query(
			$wpdb->prepare( 'DELETE FROM ' . Schema::tabel( 'inlogtokens' ) . ' WHERE verloopt_op < %s', $grens )
		);
	}

	private static function binnen_limiet( string $sleutel ): bool {
		$sleutel = 'mrw_limiet_' . $sleutel;
		$aantal  = (int) get_transient( $sleutel );
		if ( $aantal >= self::MAX_AANVRAGEN ) {
			return false;
		}
		set_transient( $sleutel, $aantal + 1, HOUR_IN_SECONDS );
		return true;
	}

	private static function hash( string $waarde ): string {
		return hash_hmac( 'sha256', $waarde, wp_salt( 'auth' ) );
	}

	private static function base64url( string $bytes ): string {
		return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' );
	}
}
