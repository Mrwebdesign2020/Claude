<?php
/**
 * Checks an incoming report and keeps only the fields that are expected, in
 * the expected shape. Pure PHP, no WordPress calls, so it can be unit tested.
 *
 * Anything else is dropped, so a report can never carry a URL, a name or any
 * other free text into the database.
 *
 * @package SawcUsageReceiver
 */

namespace SawcUsageReceiver;

/**
 * Report validation.
 */
final class Clean {

	/** Payload format this receiver understands. */
	public const SCHEMA = 1;

	/** Largest accepted body, in bytes. */
	public const MAX_BYTES = 65536;

	/**
	 * The cleaned report, or null when it is not a valid report.
	 *
	 * @param mixed $raw Decoded JSON body.
	 * @return array<string, mixed>|null
	 */
	public static function report( $raw ): ?array {
		if ( ! is_array( $raw ) || self::SCHEMA !== ( $raw['schema'] ?? null ) ) {
			return null;
		}
		$id = $raw['install_id'] ?? '';
		if ( ! is_string( $id ) || ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id ) ) {
			return null;
		}
		$env   = is_array( $raw['env'] ?? null ) ? $raw['env'] : array();
		$usage = is_array( $raw['usage'] ?? null ) ? $raw['usage'] : array();
		if ( '' === self::version( $env['plugin'] ?? '' ) ) {
			return null;
		}

		$settings = is_array( $env['settings'] ?? null ) ? $env['settings'] : array();
		$classic  = is_array( $env['classic'] ?? null ) ? $env['classic'] : array();
		$setup    = is_array( $usage['setup'] ?? null ) ? $usage['setup'] : array();
		$median   = $setup['median_minutes'] ?? null;

		return array(
			'schema'     => self::SCHEMA,
			'install_id' => $id,
			'env'        => array(
				'plugin'      => self::version( $env['plugin'] ?? '' ),
				'wp'          => self::version( $env['wp'] ?? '' ),
				'wc'          => self::version( $env['wc'] ?? '' ),
				'php'         => self::version( $env['php'] ?? '' ),
				'locale'      => self::locale( $env['locale'] ?? '' ),
				'multisite'   => true === ( $env['multisite'] ?? false ),
				'hpos'        => true === ( $env['hpos'] ?? false ),
				'block_theme' => true === ( $env['block_theme'] ?? false ),
				'products'    => self::bucket( $env['products'] ?? '' ),
				'variable'    => self::bucket( $env['variable'] ?? '' ),
				'orders_30d'  => self::bucket( $env['orders_30d'] ?? '' ),
				'settings'    => array(
					'menu'           => true === ( $settings['menu'] ?? false ),
					'menu_roles'     => self::int( $settings['menu_roles'] ?? 0, 100 ),
					'branding'       => true === ( $settings['branding'] ?? false ),
					'swatches'       => true === ( $settings['swatches'] ?? false ),
					'other_swatches' => true === ( $settings['other_swatches'] ?? false ),
				),
				'classic'     => array(
					'full_menu'  => self::int( $classic['full_menu'] ?? 0, 100000 ),
					'product'    => self::int( $classic['product'] ?? 0, 100000 ),
					'variations' => self::int( $classic['variations'] ?? 0, 100000 ),
					'orders'     => self::int( $classic['orders'] ?? 0, 100000 ),
				),
			),
			'usage'      => array(
				'days'     => self::int( $usage['days'] ?? 0, 400 ),
				'screens'  => self::counts( $usage['screens'] ?? array() ),
				'switches' => self::counts( $usage['switches'] ?? array() ),
				'errors'   => self::counts( $usage['errors'] ?? array() ),
				'setup'    => array(
					'count'          => self::int( $setup['count'] ?? 0, 1000 ),
					'median_minutes' => is_int( $median ) ? self::int( $median, 1440 ) : null,
				),
			),
			'plugins'    => self::slugs( $raw['plugins'] ?? array() ),
		);
	}

	/**
	 * A version such as "8.2" or "0.10.0", or ''.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function version( $value ): string {
		return is_string( $value ) && preg_match( '/^\d{1,3}\.\d{1,3}(\.\d{1,3})?$/', $value ) ? $value : '';
	}

	/**
	 * A locale such as "nl_NL", or ''.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function locale( $value ): string {
		return is_string( $value ) && preg_match( '/^[a-z]{2,3}(_[A-Za-z0-9]{2,8}){0,2}$/', $value ) ? $value : '';
	}

	/**
	 * A size range such as "51-200" or "20001+", or ''.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function bucket( $value ): string {
		return is_string( $value ) && preg_match( '/^(0|\d{1,6}-\d{1,6}|\d{1,6}\+)$/', $value ) ? $value : '';
	}

	/**
	 * A whole number between 0 and $max.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Largest value.
	 */
	public static function int( $value, int $max ): int {
		return is_int( $value ) ? max( 0, min( $max, $value ) ) : 0;
	}

	/**
	 * Counters: names like "orders" or "to_classic.product", at most 100.
	 *
	 * @param mixed $value Raw value.
	 * @return array<string, int>
	 */
	public static function counts( $value ): array {
		$counts = array();
		if ( ! is_array( $value ) ) {
			return $counts;
		}
		foreach ( $value as $key => $count ) {
			if ( count( $counts ) >= 100 ) {
				break;
			}
			if ( is_string( $key ) && preg_match( '/^[a-z0-9_]{1,30}(\.[a-z0-9_]{1,30})?$/', $key ) && is_int( $count ) && $count > 0 ) {
				$counts[ $key ] = min( 1000000, $count );
			}
		}
		ksort( $counts );
		return $counts;
	}

	/**
	 * Plugin folder names, at most 150.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function slugs( $value ): array {
		$slugs = array();
		if ( ! is_array( $value ) ) {
			return $slugs;
		}
		foreach ( $value as $slug ) {
			if ( is_string( $slug ) && preg_match( '/^[a-z0-9._-]{1,80}$/', $slug ) ) {
				$slugs[ $slug ] = true;
			}
		}
		$slugs = array_keys( $slugs );
		sort( $slugs );
		return array_slice( $slugs, 0, 150 );
	}
}
