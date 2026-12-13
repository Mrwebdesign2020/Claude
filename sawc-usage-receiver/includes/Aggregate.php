<?php
/**
 * Turns stored reports into the figures on the reports page.
 * Pure PHP, no WordPress calls, so it can be unit tested.
 *
 * @package SawcUsageReceiver
 */

namespace SawcUsageReceiver;

/**
 * Report figures.
 */
final class Aggregate {

	/**
	 * How many installs have each value of an env field, most common first.
	 *
	 * @param array<int, array<string, mixed>> $reports Latest report per install.
	 * @param string                           $path    Dotted path in env, for example "wc" or "settings.branding".
	 * @return array<string, int>
	 */
	public static function distribution( array $reports, string $path ): array {
		$counts = array();
		foreach ( $reports as $report ) {
			$value = $report['env'] ?? array();
			foreach ( explode( '.', $path ) as $part ) {
				$value = is_array( $value ) ? ( $value[ $part ] ?? null ) : null;
			}
			if ( is_bool( $value ) ) {
				$value = $value ? 'yes' : 'no';
			}
			$value            = null === $value || '' === $value ? 'unknown' : (string) $value;
			$counts[ $value ] = ( $counts[ $value ] ?? 0 ) + 1;
		}
		self::sort( $counts );
		return $counts;
	}

	/**
	 * Totals of a usage group over reports, largest first.
	 *
	 * @param array<int, array<string, mixed>> $reports Reports in the period.
	 * @param string                           $group   screens, switches or errors.
	 * @return array<string, int>
	 */
	public static function sums( array $reports, string $group ): array {
		$sums = array();
		foreach ( $reports as $report ) {
			foreach ( (array) ( $report['usage'][ $group ] ?? array() ) as $key => $count ) {
				$sums[ $key ] = ( $sums[ $key ] ?? 0 ) + (int) $count;
			}
		}
		self::sort( $sums );
		return $sums;
	}

	/**
	 * How many installs used each item of a usage group at least once.
	 *
	 * @param array<int, array<string, mixed>> $reports Reports in the period.
	 * @param string                           $group   screens, switches or errors.
	 * @return array<string, int>
	 */
	public static function reach( array $reports, string $group ): array {
		$seen = array();
		foreach ( $reports as $report ) {
			$id = (string) ( $report['install_id'] ?? '' );
			foreach ( (array) ( $report['usage'][ $group ] ?? array() ) as $key => $count ) {
				if ( (int) $count > 0 ) {
					$seen[ $key ][ $id ] = true;
				}
			}
		}
		$reach = array_map( 'count', $seen );
		self::sort( $reach );
		return $reach;
	}

	/**
	 * Installs per active plugin, most common first.
	 *
	 * @param array<int, array<string, mixed>> $reports Latest report per install.
	 * @param int                              $top     How many to return.
	 * @return array<string, int>
	 */
	public static function plugins( array $reports, int $top = 30 ): array {
		$counts = array();
		foreach ( $reports as $report ) {
			foreach ( (array) ( $report['plugins'] ?? array() ) as $slug ) {
				$counts[ $slug ] = ( $counts[ $slug ] ?? 0 ) + 1;
			}
		}
		self::sort( $counts );
		return array_slice( $counts, 0, $top, true );
	}

	/**
	 * Installs and users on a classic screen or the full menu now.
	 *
	 * @param array<int, array<string, mixed>> $reports Latest report per install.
	 * @return array<string, array{installs: int, users: int}>
	 */
	public static function classic( array $reports ): array {
		$out = array();
		foreach ( array( 'full_menu', 'product', 'variations', 'orders' ) as $key ) {
			$out[ $key ] = array(
				'installs' => 0,
				'users'    => 0,
			);
			foreach ( $reports as $report ) {
				$users = (int) ( $report['env']['classic'][ $key ] ?? 0 );
				if ( $users > 0 ) {
					++$out[ $key ]['installs'];
					$out[ $key ]['users'] += $users;
				}
			}
		}
		return $out;
	}

	/**
	 * Variable products timed, and the median minutes, weighting each report's
	 * median by the number of products behind it.
	 *
	 * @param array<int, array<string, mixed>> $reports Reports in the period.
	 * @return array{count: int, median: int|null}
	 */
	public static function setup( array $reports ): array {
		$weighted = array();
		$total    = 0;
		foreach ( $reports as $report ) {
			$count  = (int) ( $report['usage']['setup']['count'] ?? 0 );
			$median = $report['usage']['setup']['median_minutes'] ?? null;
			if ( $count > 0 && is_int( $median ) ) {
				$weighted[] = array( $median, $count );
				$total     += $count;
			}
		}
		if ( ! $weighted ) {
			return array(
				'count'  => 0,
				'median' => null,
			);
		}
		usort( $weighted, static fn( $a, $b ) => $a[0] <=> $b[0] );
		$half = $total / 2;
		$run  = 0;
		foreach ( $weighted as list( $minutes, $count ) ) {
			$run += $count;
			if ( $run >= $half ) {
				return array(
					'count'  => $total,
					'median' => $minutes,
				);
			}
		}
		return array(
			'count'  => $total,
			'median' => $weighted[ count( $weighted ) - 1 ][0],
		);
	}

	/**
	 * Sorts counts largest first, then by name.
	 *
	 * @param array<string, int> $counts Counts, sorted in place.
	 */
	private static function sort( array &$counts ): void {
		uksort(
			$counts,
			static function ( $a, $b ) use ( $counts ) {
				$diff = $counts[ $b ] <=> $counts[ $a ];
				return 0 !== $diff ? $diff : strnatcmp( (string) $a, (string) $b );
			}
		);
	}
}
