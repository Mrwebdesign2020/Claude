<?php
/**
 * POST /wp-json/sawc-usage/v1/report: where stores send their weekly report.
 *
 * Open to anyone, like any analytics endpoint, so it only accepts a small,
 * well-formed report, at most one per install every few hours, and throttles
 * floods. It does not store the sender's IP address.
 *
 * @package SawcUsageReceiver
 */

namespace SawcUsageReceiver;

defined( 'ABSPATH' ) || exit;

/**
 * The report endpoint.
 */
final class Endpoint {

	public const NAMESPACE = 'sawc-usage/v1';

	/** Hours before the same install may report again. */
	private const MIN_HOURS = 6;

	/** Most reports accepted per minute, from all installs together. */
	private const PER_MINUTE = 300;

	/**
	 * Registers the route.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/report',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'receive' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * URL to put in the plugin's SAWC_USAGE_ENDPOINT.
	 */
	public static function url(): string {
		return rest_url( self::NAMESPACE . '/report' );
	}

	/**
	 * Stores one report.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function receive( \WP_REST_Request $request ) {
		if ( strlen( $request->get_body() ) > Clean::MAX_BYTES ) {
			return new \WP_Error( 'sawc_ur_too_large', 'Report too large.', array( 'status' => 413 ) );
		}

		$minute = 'sawc_ur_rate_' . gmdate( 'YmdHi' );
		$seen   = (int) get_transient( $minute );
		if ( $seen >= self::PER_MINUTE ) {
			return new \WP_Error( 'sawc_ur_busy', 'Too many reports, try later.', array( 'status' => 503 ) );
		}
		set_transient( $minute, $seen + 1, 2 * MINUTE_IN_SECONDS );

		$report = Clean::report( json_decode( $request->get_body(), true ) );
		if ( null === $report ) {
			return new \WP_Error( 'sawc_ur_invalid', 'Not a valid report.', array( 'status' => 400 ) );
		}
		if ( Store::recent( $report['install_id'], self::MIN_HOURS ) ) {
			return new \WP_Error( 'sawc_ur_too_soon', 'Already reported recently.', array( 'status' => 429 ) );
		}
		if ( ! Store::insert( $report ) ) {
			return new \WP_Error( 'sawc_ur_failed', 'Could not store the report.', array( 'status' => 500 ) );
		}
		return new \WP_REST_Response( array( 'ok' => true ), 202 );
	}
}
