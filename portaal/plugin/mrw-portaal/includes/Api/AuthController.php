<?php
/**
 * Inloggen via de API (K1, K2).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Auth\Inloggen;
use MrwPortaal\Auth\MagicLink;

defined( 'ABSPATH' ) || exit;

final class AuthController extends Controller {

	public function routes(): void {
		$email = array( 'type' => 'string', 'required' => true, 'format' => 'email' );

		$this->route( '/auth/link', 'POST', array( $this, 'link' ), array( $this, 'publiek_met_nonce' ), array( 'email' => $email ) );
		$this->route(
			'/auth/code',
			'POST',
			array( $this, 'code' ),
			array( $this, 'publiek_met_nonce' ),
			array(
				'email' => $email,
				'code'  => array( 'type' => 'string', 'required' => true, 'pattern' => '^\s*\d{3}\s?\d{3}\s*$' ),
				'terug' => array( 'type' => 'string', 'default' => '' ),
			)
		);
		$this->route(
			'/auth/wachtwoord',
			'POST',
			array( $this, 'wachtwoord' ),
			array( $this, 'publiek_met_nonce' ),
			array(
				'email'      => $email,
				'wachtwoord' => array( 'type' => 'string', 'required' => true, 'minLength' => 1 ),
				'authcode'   => array( 'type' => 'string', 'default' => '' ),
				'terug'      => array( 'type' => 'string', 'default' => '' ),
			)
		);
	}

	/** Altijd hetzelfde antwoord, ook bij een onbekend adres of de limiet. */
	public function link( \WP_REST_Request $request ): \WP_REST_Response {
		MagicLink::vraag_aan( (string) $request['email'], $this->ip() );
		return new \WP_REST_Response(
			array(
				'bericht'    => 'Als dit adres bij ons bekend is, staat er een inloglink in je mail.',
				'doorsturen' => add_query_arg( 'email', rawurlencode( (string) $request['email'] ), home_url( '/inloggen/verstuurd' ) ),
			)
		);
	}

	public function code( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$user = MagicLink::verzilver_code( (string) $request['email'], (string) $request['code'] );
		if ( is_wp_error( $user ) ) {
			$user->add_data( array( 'status' => 401 ) );
			return $user;
		}
		Inloggen::log_in( $user );
		return new \WP_REST_Response( array( 'doorsturen' => Inloggen::bestemming( $user, rawurldecode( (string) $request['terug'] ) ) ) );
	}

	public function wachtwoord( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$user = Inloggen::met_wachtwoord( (string) $request['email'], (string) $request['wachtwoord'], (string) $request['authcode'], $this->ip() );
		if ( is_wp_error( $user ) ) {
			return $user;
		}
		return new \WP_REST_Response( array( 'doorsturen' => Inloggen::bestemming( $user, rawurldecode( (string) $request['terug'] ) ) ) );
	}
}
