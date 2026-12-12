<?php
/**
 * Small pieces of order display logic. Pure PHP, no WordPress calls, so they
 * can be unit tested; the callers translate the codes they return.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Orders;

/**
 * Order origin, relative days, period ranges and percentage changes.
 */
final class OrderFormat {

	/**
	 * Where an order came from, from WooCommerce's order attribution.
	 *
	 * Returns [ code, value ]. Codes: organic (value: search engine), source
	 * (value: site or campaign source), direct, mobile_app, web_admin, pos, unknown.
	 *
	 * @param string $type   Source type: utm, organic, referral, typein, mobile_app, admin, pos.
	 * @param string $source Source, for example "google" or "instagram".
	 * @return array{0: string, 1: string}
	 */
	public static function origin( string $type, string $source ): array {
		$source = trim( $source, '() ' );
		// WooCommerce stores "(none)" when there is no source.
		$source = 'none' === strtolower( $source ) ? '' : ucfirst( $source );
		switch ( $type ) {
			case 'organic':
				return array( 'organic', $source );
			case 'utm':
			case 'referral':
				return '' === $source ? array( 'unknown', '' ) : array( 'source', $source );
			case 'typein':
				return array( 'direct', '' );
			case 'mobile_app':
				return array( 'mobile_app', '' );
			case 'admin':
				return array( 'web_admin', '' );
			case 'pos':
				return array( 'pos', '' );
			default:
				return array( 'unknown', '' );
		}
	}

	/**
	 * Pill tone for an order status: processing is the work to do, completed is done.
	 *
	 * @param string $status Status without the wc- prefix.
	 * @return string success, info, warning, error or neutral.
	 */
	public static function tone( string $status ): string {
		$tones = array(
			'processing' => 'success',
			'completed'  => 'info',
			'on-hold'    => 'warning',
			'failed'     => 'error',
		);
		return $tones[ $status ] ?? 'neutral';
	}

	/**
	 * Whether a moment was today, yesterday or earlier, in the site's time zone.
	 *
	 * @param int           $timestamp Moment.
	 * @param int           $now       Now.
	 * @param \DateTimeZone $zone      Site time zone.
	 * @return string "today", "yesterday" or "earlier".
	 */
	public static function day( int $timestamp, int $now, \DateTimeZone $zone ): string {
		$day   = ( new \DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $zone )->format( 'Y-m-d' );
		$today = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( $zone );
		if ( $day === $today->format( 'Y-m-d' ) ) {
			return 'today';
		}
		if ( $day === $today->modify( '-1 day' )->format( 'Y-m-d' ) ) {
			return 'yesterday';
		}
		return 'earlier';
	}

	/**
	 * A period and the one before it, as local date-times for SQL.
	 *
	 * "today" compares with yesterday up to the same time; "7" and "30" are
	 * the last 7 or 30 days including today, compared with the days before.
	 *
	 * @param string        $period "today", "7" or "30".
	 * @param int           $now    Now.
	 * @param \DateTimeZone $zone   Site time zone.
	 * @return array{from: string, to: string, prev_from: string, prev_to: string, days: int}
	 */
	public static function range( string $period, int $now, \DateTimeZone $zone ): array {
		$moment = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( $zone );
		$start  = $moment->setTime( 0, 0, 0 );
		$format = 'Y-m-d H:i:s';
		if ( 'today' === $period ) {
			return array(
				'from'      => $start->format( $format ),
				'to'        => $moment->format( $format ),
				'prev_from' => $start->modify( '-1 day' )->format( $format ),
				'prev_to'   => $moment->modify( '-1 day' )->format( $format ),
				'days'      => 1,
			);
		}
		$days = max( 1, (int) $period );
		$from = $start->modify( '-' . ( $days - 1 ) . ' days' );
		return array(
			'from'      => $from->format( $format ),
			'to'        => $moment->format( $format ),
			'prev_from' => $from->modify( "-{$days} days" )->format( $format ),
			'prev_to'   => $from->modify( '-1 second' )->format( $format ),
			'days'      => $days,
		);
	}

	/**
	 * Change from the previous period in whole percent, or null when there is nothing to compare with.
	 *
	 * @param float $now      This period.
	 * @param float $previous Previous period.
	 */
	public static function change( float $now, float $previous ): ?int {
		if ( $previous <= 0 ) {
			return null;
		}
		return (int) round( ( $now - $previous ) / $previous * 100 );
	}

	/**
	 * One value per day from "Y-m-d" => value rows, with 0 for days without any.
	 *
	 * @param array<string, float> $rows  Values by local date.
	 * @param string               $from  First day, "Y-m-d" (a time part is ignored).
	 * @param int                  $days  Number of days.
	 * @return float[]
	 */
	public static function daily( array $rows, string $from, int $days ): array {
		$day = new \DateTimeImmutable( substr( $from, 0, 10 ) );
		$out = array();
		for ( $i = 0; $i < $days; $i++ ) {
			$out[] = (float) ( $rows[ $day->format( 'Y-m-d' ) ] ?? 0 );
			$day   = $day->modify( '+1 day' );
		}
		return $out;
	}
}
