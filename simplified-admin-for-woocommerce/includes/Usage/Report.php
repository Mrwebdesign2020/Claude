<?php
/**
 * The anonymous usage report: counting, rounding and the payload shape.
 * Pure PHP, no WordPress calls, so it can be unit tested.
 *
 * Nothing in the payload identifies a store or a person: no URLs, names,
 * e-mail addresses, order data or IP addresses. Store sizes are sent as
 * ranges, versions without the patch number.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Usage;

/**
 * Builds and checks the usage report.
 */
final class Report {

	/** Version of the payload format; the receiver checks it. */
	public const SCHEMA = 1;

	/** Most counters kept between two reports. */
	public const MAX_KEYS = 200;

	/** Most setup times kept between two reports. */
	public const MAX_TIMES = 100;

	/**
	 * A store size as a range, so the exact number is never sent.
	 *
	 * @param int $n Number of products, orders, ...
	 */
	public static function bucket( int $n ): string {
		$ranges = array( 0, 10, 50, 200, 1000, 5000, 20000 );
		if ( $n <= 0 ) {
			return '0';
		}
		$from = 1;
		foreach ( array_slice( $ranges, 1 ) as $to ) {
			if ( $n <= $to ) {
				return $from . '-' . $to;
			}
			$from = $to + 1;
		}
		return $from . '+';
	}

	/**
	 * Major.minor of a version: "8.2.12" becomes "8.2".
	 *
	 * @param string $version Version string.
	 */
	public static function minor( string $version ): string {
		return preg_match( '/^(\d+)\.(\d+)/', $version, $m ) ? $m[1] . '.' . $m[2] : '';
	}

	/**
	 * Whether a counter name is allowed: lowercase letters, digits, dots and underscores.
	 *
	 * @param string $key Counter name, for example "screen.orders".
	 */
	public static function valid_key( string $key ): bool {
		return 1 === preg_match( '/^[a-z0-9_]+(\.[a-z0-9_]+){1,2}$/', $key ) && strlen( $key ) <= 60;
	}

	/**
	 * Adds to a counter. Unknown-shaped names are ignored, and no new names
	 * are added once MAX_KEYS is reached.
	 *
	 * @param array<string, int> $counts Counters.
	 * @param string             $key    Counter name.
	 * @param int                $by     Amount.
	 * @return array<string, int>
	 */
	public static function add( array $counts, string $key, int $by = 1 ): array {
		if ( ! self::valid_key( $key ) || $by < 1 ) {
			return $counts;
		}
		if ( ! isset( $counts[ $key ] ) && count( $counts ) >= self::MAX_KEYS ) {
			return $counts;
		}
		$counts[ $key ] = (int) ( $counts[ $key ] ?? 0 ) + $by;
		return $counts;
	}

	/**
	 * Adds a setup time, keeping the last MAX_TIMES.
	 *
	 * @param int[] $times   Minutes.
	 * @param int   $minutes New time in minutes.
	 * @return int[]
	 */
	public static function add_time( array $times, int $minutes ): array {
		$times[] = max( 0, $minutes );
		return array_slice( array_map( 'intval', $times ), -self::MAX_TIMES );
	}

	/**
	 * Median of a list of numbers, or null for an empty list.
	 *
	 * @param int[] $values Numbers.
	 */
	public static function median( array $values ): ?int {
		if ( ! $values ) {
			return null;
		}
		$values = array_map( 'intval', $values );
		sort( $values );
		$n   = count( $values );
		$mid = intdiv( $n, 2 );
		return $n % 2 ? $values[ $mid ] : (int) round( ( $values[ $mid - 1 ] + $values[ $mid ] ) / 2 );
	}

	/**
	 * Plugin slugs from the active_plugins option: "woocommerce/woocommerce.php"
	 * becomes "woocommerce", a single-file plugin "hello.php" becomes "hello".
	 *
	 * @param string[] $files Plugin files.
	 * @param string   $exclude This plugin's slug, left out.
	 * @return string[]
	 */
	public static function plugin_slugs( array $files, string $exclude = '' ): array {
		$slugs = array();
		foreach ( $files as $file ) {
			$file = str_replace( '\\', '/', (string) $file );
			$slug = str_contains( $file, '/' ) ? strstr( $file, '/', true ) : preg_replace( '/\.php$/', '', $file );
			$slug = strtolower( (string) $slug );
			if ( '' !== $slug && $slug !== $exclude && preg_match( '/^[a-z0-9._-]{1,80}$/', $slug ) ) {
				$slugs[ $slug ] = true;
			}
		}
		$slugs = array_keys( $slugs );
		sort( $slugs );
		return array_slice( $slugs, 0, 150 );
	}

	/**
	 * Splits counters into their groups: "screen.orders" goes to screens["orders"].
	 *
	 * @param array<string, int> $counts Counters.
	 * @return array<string, array<string, int>>
	 */
	public static function group( array $counts ): array {
		$groups = array();
		foreach ( $counts as $key => $value ) {
			if ( ! self::valid_key( (string) $key ) ) {
				continue;
			}
			list( $group, $name )      = explode( '.', (string) $key, 2 );
			$groups[ $group ][ $name ] = (int) $value;
		}
		foreach ( $groups as &$items ) {
			ksort( $items );
		}
		ksort( $groups );
		return $groups;
	}

	/**
	 * Whether a report is due: a week after the last one.
	 *
	 * @param int $last Time of the last report, 0 for never.
	 * @param int $now  Current time.
	 */
	public static function due( int $last, int $now ): bool {
		return $now - $last >= 7 * 86400 - 3600;
	}

	/**
	 * The payload.
	 *
	 * @param string               $install_id Random ID made at opt-in, not derived from the site.
	 * @param array<string, mixed> $env        Versions and store facts, already rounded.
	 * @param array<string, int>   $counts     Counters since the last report.
	 * @param int[]                $times      Setup times in minutes since the last report.
	 * @param int                  $days       Days the counters cover.
	 * @param string[]             $plugins    Active plugin slugs.
	 * @return array<string, mixed>
	 */
	public static function payload( string $install_id, array $env, array $counts, array $times, int $days, array $plugins ): array {
		$groups = self::group( $counts );
		return array(
			'schema'     => self::SCHEMA,
			'install_id' => $install_id,
			'env'        => $env,
			'usage'      => array(
				'days'     => max( 0, $days ),
				'screens'  => $groups['screen'] ?? (object) array(),
				'switches' => $groups['switch'] ?? (object) array(),
				'errors'   => $groups['error'] ?? (object) array(),
				'setup'    => array(
					'count'          => count( $times ),
					'median_minutes' => self::median( $times ),
				),
			),
			'plugins'    => array_values( $plugins ),
		);
	}
}
