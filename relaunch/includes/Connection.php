<?php
namespace Relaunch;

defined( 'ABSPATH' ) || exit;

/**
 * Stores the connection to the old store. The consumer secret is encrypted at rest.
 */
class Connection {

	const OPTION = 'relaunch_connection';

	/**
	 * @return array|null url, key, secret (decrypted), rest_style, info, read_only, connected_at
	 */
	public static function get() {
		$c = get_option( self::OPTION );
		if ( ! is_array( $c ) || empty( $c['url'] ) ) {
			return null;
		}
		$c['secret'] = self::decrypt( $c['secret'] );
		return $c;
	}

	public static function save( array $c ) {
		$c['secret'] = self::encrypt( $c['secret'] );
		update_option( self::OPTION, $c, false );
	}

	public static function forget() {
		delete_option( self::OPTION );
	}

	private static function cipher_key() {
		return hash( 'sha256', wp_salt( 'auth' ) . 'relaunch', true );
	}

	private static function encrypt( $plain ) {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'plain:' . base64_encode( $plain );
		}
		$iv = random_bytes( 16 );
		return 'v1:' . base64_encode( $iv . openssl_encrypt( $plain, 'aes-256-cbc', self::cipher_key(), OPENSSL_RAW_DATA, $iv ) );
	}

	private static function decrypt( $stored ) {
		if ( 0 === strpos( (string) $stored, 'plain:' ) ) {
			return base64_decode( substr( $stored, 6 ) );
		}
		if ( 0 !== strpos( (string) $stored, 'v1:' ) ) {
			return '';
		}
		$raw = base64_decode( substr( $stored, 3 ) );
		return (string) openssl_decrypt( substr( $raw, 16 ), 'aes-256-cbc', self::cipher_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 16 ) );
	}
}
