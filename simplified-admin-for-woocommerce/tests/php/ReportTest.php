<?php
/**
 * Tests for the usage report.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Usage\Report;

/**
 * Report tests.
 */
final class ReportTest extends TestCase {

	/**
	 * Store sizes become ranges.
	 */
	public function test_bucket(): void {
		$this->assertSame( '0', Report::bucket( 0 ) );
		$this->assertSame( '0', Report::bucket( -3 ) );
		$this->assertSame( '1-10', Report::bucket( 1 ) );
		$this->assertSame( '1-10', Report::bucket( 10 ) );
		$this->assertSame( '11-50', Report::bucket( 11 ) );
		$this->assertSame( '201-1000', Report::bucket( 999 ) );
		$this->assertSame( '5001-20000', Report::bucket( 20000 ) );
		$this->assertSame( '20001+', Report::bucket( 20001 ) );
	}

	/**
	 * Versions lose their patch number.
	 */
	public function test_minor(): void {
		$this->assertSame( '8.2', Report::minor( '8.2.12' ) );
		$this->assertSame( '7.2', Report::minor( '7.2-beta1' ) );
		$this->assertSame( '11.3', Report::minor( '11.3' ) );
		$this->assertSame( '', Report::minor( 'trunk' ) );
	}

	/**
	 * Counters: only well-formed names, a cap on new names.
	 */
	public function test_add(): void {
		$counts = Report::add( array(), 'screen.orders' );
		$counts = Report::add( $counts, 'screen.orders', 2 );
		$this->assertSame( array( 'screen.orders' => 3 ), $counts );

		$this->assertSame( $counts, Report::add( $counts, 'Screen.Orders' ) );
		$this->assertSame( $counts, Report::add( $counts, 'orders' ) );
		$this->assertSame( $counts, Report::add( $counts, 'screen.orders/../x' ) );
		$this->assertSame( $counts, Report::add( $counts, 'screen.orders', 0 ) );
		$this->assertSame( 1, Report::add( $counts, 'switch.to_classic.orders' )['switch.to_classic.orders'] );

		$full = array();
		for ( $i = 0; $i < Report::MAX_KEYS; $i++ ) {
			$full[ 'error.k' . $i ] = 1;
		}
		$this->assertCount( Report::MAX_KEYS, Report::add( $full, 'error.new' ) );
		$this->assertSame( 2, Report::add( $full, 'error.k5' )['error.k5'] );
	}

	/**
	 * Setup times and their median.
	 */
	public function test_times_and_median(): void {
		$this->assertNull( Report::median( array() ) );
		$this->assertSame( 5, Report::median( array( 9, 1, 5 ) ) );
		$this->assertSame( 4, Report::median( array( 1, 3, 5, 9 ) ) );

		$times = array();
		for ( $i = 0; $i < Report::MAX_TIMES + 5; $i++ ) {
			$times = Report::add_time( $times, $i );
		}
		$this->assertCount( Report::MAX_TIMES, $times );
		$this->assertSame( 5, $times[0] );
		$this->assertSame( array( 0 ), Report::add_time( array(), -4 ) );
	}

	/**
	 * Plugin files become slugs, without this plugin.
	 */
	public function test_plugin_slugs(): void {
		$this->assertSame(
			array( 'hello', 'woocommerce', 'wordpress-seo' ),
			Report::plugin_slugs(
				array(
					'wordpress-seo/wp-seo.php',
					'woocommerce/woocommerce.php',
					'hello.php',
					'simplified-admin-for-woocommerce/simplified-admin-for-woocommerce.php',
					'woocommerce/other.php',
					'Bad Slug!/x.php',
				),
				'simplified-admin-for-woocommerce'
			)
		);
	}

	/**
	 * A report is due a week after the last one, with an hour of slack for cron.
	 */
	public function test_due(): void {
		$now = 1800000000;
		$this->assertTrue( Report::due( 0, $now ) );
		$this->assertFalse( Report::due( $now - 3 * 86400, $now ) );
		$this->assertTrue( Report::due( $now - 7 * 86400 + 1800, $now ) );
	}

	/**
	 * The payload groups the counters and summarises the setup times.
	 */
	public function test_payload(): void {
		$payload = Report::payload(
			'0b0c4f9e-1111-4222-8333-444455556666',
			array( 'wp' => '7.2' ),
			array(
				'screen.orders'             => 4,
				'screen.home'               => 2,
				'switch.to_classic.product' => 1,
				'error.variants.500'        => 1,
			),
			array( 12, 20, 3 ),
			7,
			array( 'woocommerce' )
		);

		$this->assertSame( Report::SCHEMA, $payload['schema'] );
		$this->assertSame(
			array(
				'home'   => 2,
				'orders' => 4,
			),
			$payload['usage']['screens']
		);
		$this->assertSame( array( 'to_classic.product' => 1 ), $payload['usage']['switches'] );
		$this->assertSame( array( 'variants.500' => 1 ), $payload['usage']['errors'] );
		$this->assertSame(
			array(
				'count'          => 3,
				'median_minutes' => 12,
			),
			$payload['usage']['setup']
		);
		$this->assertSame( array( 'woocommerce' ), $payload['plugins'] );

		// Empty groups stay objects in JSON.
		$empty = Report::payload( 'x', array(), array(), array(), 0, array() );
		$this->assertSame( '{}', json_encode( $empty['usage']['screens'] ) );
	}
}
