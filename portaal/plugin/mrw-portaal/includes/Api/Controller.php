<?php
/**
 * Basis voor alle REST-controllers: rechten en nonces op één plek.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Install\Roles;

defined( 'ABSPATH' ) || exit;

abstract class Controller {

	abstract public function routes(): void;

	protected function route( string $pad, string $methode, callable $callback, callable $toegang, array $args = array() ): void {
		register_rest_route(
			Router::NS,
			$pad,
			array(
				'methods'             => $methode,
				'callback'            => $callback,
				'permission_callback' => $toegang,
				'args'                => $args,
			)
		);
	}

	/** Publiek, maar met nonce tegen CSRF (formulieren op de inlogpagina). */
	public function publiek_met_nonce( \WP_REST_Request $request ): bool|\WP_Error {
		$nonce = (string) $request->get_header( 'x_wp_nonce' );
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new \WP_Error( 'mrw_sessie_verlopen', 'Deze pagina is verlopen. Herlaad de pagina en probeer het opnieuw.', array( 'status' => 403 ) );
		}
		return true;
	}

	public function ingelogd(): bool|\WP_Error {
		return is_user_logged_in() ? true : $this->niet_ingelogd();
	}

	public function klant(): bool|\WP_Error {
		if ( ! is_user_logged_in() ) {
			return $this->niet_ingelogd();
		}
		return Roles::is_klant( wp_get_current_user() ) ? true : $this->verboden();
	}

	public function team(): bool|\WP_Error {
		if ( ! is_user_logged_in() ) {
			return $this->niet_ingelogd();
		}
		return Roles::is_team( wp_get_current_user() ) ? true : $this->verboden();
	}

	public function cap( string $cap ): callable {
		return function () use ( $cap ) {
			if ( ! is_user_logged_in() ) {
				return $this->niet_ingelogd();
			}
			return current_user_can( $cap ) ? true : $this->verboden();
		};
	}

	protected function niet_ingelogd(): \WP_Error {
		return new \WP_Error( 'mrw_niet_ingelogd', 'Je bent niet (meer) ingelogd.', array( 'status' => 401 ) );
	}

	protected function verboden(): \WP_Error {
		return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
	}

	protected function ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}
}
