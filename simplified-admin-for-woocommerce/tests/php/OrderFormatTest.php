<?php
/**
 * Tests for the order formatting helpers.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Orders\OrderFormat;

/**
 * OrderFormat tests.
 */
final class OrderFormatTest extends TestCase {

	/**
	 * Origins from WooCommerce order attribution.
	 */
	public function test_origin(): void {
		$this->assertSame( array( 'organic', 'Google' ), OrderFormat::origin( 'organic', 'google' ) );
		$this->assertSame( array( 'source', 'Instagram' ), OrderFormat::origin( 'utm', 'instagram' ) );
		$this->assertSame( array( 'source', 'Example.com' ), OrderFormat::origin( 'referral', 'example.com' ) );
		$this->assertSame( array( 'unknown', '' ), OrderFormat::origin( 'utm', '(none)' ) );
		$this->assertSame( array( 'direct', '' ), OrderFormat::origin( 'typein', '(direct)' ) );
		$this->assertSame( array( 'web_admin', '' ), OrderFormat::origin( 'admin', '' ) );
		$this->assertSame( array( 'unknown', '' ), OrderFormat::origin( '', '' ) );
	}

	/**
	 * Status colours.
	 */
	public function test_tone(): void {
		$this->assertSame( 'success', OrderFormat::tone( 'processing' ) );
		$this->assertSame( 'info', OrderFormat::tone( 'completed' ) );
		$this->assertSame( 'warning', OrderFormat::tone( 'on-hold' ) );
		$this->assertSame( 'error', OrderFormat::tone( 'failed' ) );
		$this->assertSame( 'neutral', OrderFormat::tone( 'refunded' ) );
		$this->assertSame( 'neutral', OrderFormat::tone( 'some-plugin-status' ) );
	}

	/**
	 * Today and yesterday follow the site's time zone, not UTC.
	 */
	public function test_day_uses_the_site_time_zone(): void {
		$zone = new DateTimeZone( 'Europe/Amsterdam' );
		$now  = ( new DateTimeImmutable( '2026-12-12 00:30', $zone ) )->getTimestamp();
		// 23:50 local yesterday is 22:50 UTC.
		$late = ( new DateTimeImmutable( '2026-12-11 23:50', $zone ) )->getTimestamp();
		$this->assertSame( 'today', OrderFormat::day( $now - 60, $now, $zone ) );
		$this->assertSame( 'yesterday', OrderFormat::day( $late, $now, $zone ) );
		$this->assertSame( 'earlier', OrderFormat::day( $late - 2 * 86400, $now, $zone ) );
	}

	/**
	 * Periods and the period before.
	 */
	public function test_range(): void {
		$zone  = new DateTimeZone( 'Europe/Amsterdam' );
		$now   = ( new DateTimeImmutable( '2026-12-12 14:00:00', $zone ) )->getTimestamp();
		$today = OrderFormat::range( 'today', $now, $zone );
		$this->assertSame( '2026-12-12 00:00:00', $today['from'] );
		$this->assertSame( '2026-12-12 14:00:00', $today['to'] );
		$this->assertSame( '2026-12-11 00:00:00', $today['prev_from'] );
		$this->assertSame( '2026-12-11 14:00:00', $today['prev_to'] );

		$week = OrderFormat::range( '7', $now, $zone );
		$this->assertSame( '2026-12-06 00:00:00', $week['from'] );
		$this->assertSame( '2026-11-29 00:00:00', $week['prev_from'] );
		$this->assertSame( '2026-12-05 23:59:59', $week['prev_to'] );
		$this->assertSame( 7, $week['days'] );
	}

	/**
	 * Change in percent; none without a previous figure.
	 */
	public function test_change(): void {
		$this->assertSame( 50, OrderFormat::change( 3, 2 ) );
		$this->assertSame( -16, OrderFormat::change( 154.95, 184.5 ) );
		$this->assertNull( OrderFormat::change( 5, 0 ) );
	}

	/**
	 * Daily series fill days without orders with 0.
	 */
	public function test_daily(): void {
		$rows = array(
			'2026-12-10' => 12.5,
			'2026-12-12' => 3,
		);
		$this->assertSame( array( 12.5, 0.0, 3.0 ), OrderFormat::daily( $rows, '2026-12-10 00:00:00', 3 ) );
	}
}
