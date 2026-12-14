<?php
/**
 * Eigen inlogroutes, sessieduur en het afschermen van wp-login.php (PLAN.md §8, §15, §16).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Auth;

use MrwPortaal\Install\Roles;
use MrwPortaal\Plugin;

defined( 'ABSPATH' ) || exit;

final class Inloggen {

	public const SESSIE_KLANT = 30 * DAY_IN_SECONDS;
	public const SESSIE_TEAM  = 12 * HOUR_IN_SECONDS;
	public const MAX_WACHTWOORDPOGINGEN = 10; // Per 15 minuten, per IP + e-mailadres.

	public static function registreer(): void {
		add_action( 'template_redirect', array( self::class, 'verwerk_routes' ), 1 );
		add_action( 'login_init', array( self::class, 'scherm_wp_login_af' ), 1 );
		add_filter( 'login_url', array( self::class, 'login_url' ), 10, 2 );
		add_filter( 'logout_url', static fn() => wp_nonce_url( home_url( '/uitloggen' ), 'mrw_uitloggen' ) );
		add_filter( 'auth_cookie_expiration', array( self::class, 'sessieduur' ), 10, 3 );
		add_action( 'mrw_portaal_opruimen', array( MagicLink::class, 'opruimen' ) );
		if ( ! wp_next_scheduled( 'mrw_portaal_opruimen' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'mrw_portaal_opruimen' );
		}
	}

	public static function verwerk_routes(): void {
		$route = Plugin::huidige_route();
		$user  = wp_get_current_user();

		if ( in_array( $route, array( 'inloggen', 'inloggen-verstuurd' ), true ) && $user->exists() ) {
			wp_safe_redirect( self::bestemming( $user ) );
			exit;
		}

		if ( 'inloggen-link' === $route ) {
			$resultaat = MagicLink::verzilver_token( (string) get_query_var( 'mrw_a' ) );
			if ( is_wp_error( $resultaat ) ) {
				wp_safe_redirect( add_query_arg( 'fout', $resultaat->get_error_code(), home_url( '/inloggen' ) ) );
				exit;
			}
			self::log_in( $resultaat );
			wp_safe_redirect( self::bestemming( $resultaat ) );
			exit;
		}

		if ( 'uitloggen' === $route ) {
			$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
			if ( $user->exists() && wp_verify_nonce( $nonce, 'mrw_uitloggen' ) ) {
				wp_logout();
			}
			wp_safe_redirect( add_query_arg( 'uitgelogd', '1', home_url( '/inloggen' ) ) );
			exit;
		}
	}

	public static function log_in( \WP_User $user ): void {
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user ); // Laat beveiligingsplugins de login registreren.
		update_user_meta( $user->ID, 'mrw_laatst_ingelogd', current_time( 'mysql', true ) ); // T9: "laatst ingelogd".
	}

	/** Na inloggen: terug naar de gevraagde pagina als die bij de rol past, anders de startpagina. */
	public static function bestemming( \WP_User $user, ?string $terug = null ): string {
		$start = home_url( Plugin::startpagina( $user ) );
		if ( null === $terug ) {
			$terug = isset( $_GET['terug'] ) ? rawurldecode( sanitize_text_field( wp_unslash( $_GET['terug'] ) ) ) : '';
		}
		if ( ! $terug || ! str_starts_with( $terug, '/' ) || str_starts_with( $terug, '//' ) ) {
			return $start;
		}
		$past = ( Roles::is_klant( $user ) && str_starts_with( $terug, '/portaal' ) )
			|| ( Roles::is_team( $user ) && str_starts_with( $terug, '/team' ) );
		return $past ? home_url( $terug ) : $start;
	}

	/**
	 * wp-login.php bestaat niet voor bezoekers. Noodtoegang: zet in wp-config.php
	 * define( 'MRW_WP_LOGIN_TOEGESTAAN', true ); zolang het eigen inlogscherm niet werkt.
	 */
	public static function scherm_wp_login_af(): void {
		if ( defined( 'MRW_WP_LOGIN_TOEGESTAAN' ) && MRW_WP_LOGIN_TOEGESTAAN ) {
			return;
		}
		$actie = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
		// Wachtwoord herstellen en uitloggen blijven werken tot de eigen routes er zijn (BOUWPLAN.md 1A).
		if ( in_array( $actie, array( 'logout', 'lostpassword', 'retrievepassword', 'rp', 'resetpass', 'postpass' ), true ) ) {
			return;
		}
		wp_safe_redirect( home_url( '/inloggen' ) );
		exit;
	}

	public static function login_url( string $url, string $redirect ): string {
		$doel = home_url( '/inloggen' );
		return $redirect ? add_query_arg( 'terug', rawurlencode( wp_make_link_relative( $redirect ) ), $doel ) : $doel;
	}

	public static function sessieduur( int $duur, int $user_id, bool $onthoud ): int {
		$user = get_user_by( 'id', $user_id );
		if ( Roles::is_klant( $user ) ) {
			return self::SESSIE_KLANT;
		}
		if ( Roles::is_team( $user ) ) {
			return self::SESSIE_TEAM;
		}
		return $duur;
	}

	/**
	 * Inloggen met wachtwoord (team). 2FA via de plugin "Two Factor" zodra die actief is;
	 * met de optie mrw_2fa_verplicht weigert het portaal teamaccounts zonder 2FA.
	 */
	public static function met_wachtwoord( string $email, string $wachtwoord, string $authcode, string $ip ): \WP_User|\WP_Error {
		$sleutel = 'mrw_limiet_ww_' . md5( strtolower( $email ) . '|' . $ip );
		$aantal  = (int) get_transient( $sleutel );
		if ( $aantal >= self::MAX_WACHTWOORDPOGINGEN ) {
			return new \WP_Error( 'mrw_limiet', 'Te veel pogingen. Probeer het over een kwartier opnieuw.', array( 'status' => 429 ) );
		}
		set_transient( $sleutel, $aantal + 1, 15 * MINUTE_IN_SECONDS );

		$user = wp_authenticate( $email, $wachtwoord );
		if ( ! is_wp_error( $user ) && in_array( Roles::BRIEFING, (array) $user->roles, true ) ) {
			$user = new \WP_Error( 'mrw_briefing' ); // Het briefing-account logt alleen in met een applicatiewachtwoord (PLAN.md §4).
		}
		if ( is_wp_error( $user ) ) {
			return new \WP_Error( 'mrw_inloggen_mislukt', 'E-mailadres of wachtwoord klopt niet.', array( 'status' => 401 ) );
		}

		if ( class_exists( '\Two_Factor_Core' ) && \Two_Factor_Core::is_user_using_two_factor( $user->ID ) ) {
			if ( '' === $authcode ) {
				return new \WP_Error( 'mrw_2fa_nodig', 'Vul de code uit je authenticator-app in.', array( 'status' => 401 ) );
			}
			$provider = \Two_Factor_Core::get_primary_provider_for_user( $user->ID );
			$_POST['authcode'] = $authcode; // De provider leest de code uit het formulier.
			if ( ! $provider || true !== $provider->validate_authentication( $user ) ) {
				return new \WP_Error( 'mrw_2fa_onjuist', 'Deze code klopt niet.', array( 'status' => 401 ) );
			}
		} elseif ( Roles::is_team( $user ) && get_option( 'mrw_2fa_verplicht' ) ) {
			return new \WP_Error( 'mrw_2fa_instellen', 'Voor teamaccounts is tweestapsverificatie verplicht. Vraag de beheerder om het in te stellen.', array( 'status' => 403 ) );
		}

		delete_transient( $sleutel );
		self::log_in( $user );
		return $user;
	}
}
