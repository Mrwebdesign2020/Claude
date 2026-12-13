<?php
/**
 * Tests for report validation and the figures.
 *
 * @package SawcUsageReceiver
 */

use PHPUnit\Framework\TestCase;
use SawcUsageReceiver\Aggregate;
use SawcUsageReceiver\Clean;

/**
 * Receiver tests.
 */
final class ReceiverTest extends TestCase {

	/**
	 * A report as the plugin sends it.
	 *
	 * @param array<string, mixed> $patch Changes.
	 * @return array<string, mixed>
	 */
	private static function report( array $patch = array() ): array {
		return array_replace_recursive(
			array(
				'schema'     => 1,
				'install_id' => '0b0c4f9e-1111-4222-8333-444455556666',
				'env'        => array(
					'plugin'      => '0.11.0',
					'wp'          => '7.2',
					'wc'          => '11.3',
					'php'         => '8.2',
					'locale'      => 'nl_NL',
					'multisite'   => false,
					'hpos'        => true,
					'block_theme' => false,
					'products'    => '51-200',
					'variable'    => '11-50',
					'orders_30d'  => '201-1000',
					'settings'    => array(
						'menu'           => true,
						'menu_roles'     => 2,
						'branding'       => true,
						'swatches'       => true,
						'other_swatches' => false,
					),
					'classic'     => array(
						'full_menu'  => 1,
						'product'    => 0,
						'variations' => 0,
						'orders'     => 2,
					),
				),
				'usage'      => array(
					'days'     => 7,
					'screens'  => array(
						'orders' => 12,
						'home'   => 3,
					),
					'switches' => array( 'to_classic.orders' => 1 ),
					'errors'   => array(),
					'setup'    => array(
						'count'          => 2,
						'median_minutes' => 9,
					),
				),
				'plugins'    => array( 'woocommerce', 'wordpress-seo' ),
			),
			$patch
		);
	}

	/**
	 * A valid report comes through unchanged.
	 */
	public function test_valid_report(): void {
		$clean = Clean::report( self::report() );
		$this->assertNotNull( $clean );
		$this->assertSame( '0.11.0', $clean['env']['plugin'] );
		$this->assertSame(
			array(
				'home'   => 3,
				'orders' => 12,
			),
			$clean['usage']['screens']
		);
		$this->assertSame( 2, $clean['env']['classic']['orders'] );
		$this->assertSame( 9, $clean['usage']['setup']['median_minutes'] );
	}

	/**
	 * Wrong schema, IDs and versions are refused.
	 */
	public function test_invalid_reports(): void {
		$this->assertNull( Clean::report( 'nope' ) );
		$this->assertNull( Clean::report( self::report( array( 'schema' => 2 ) ) ) );
		$this->assertNull( Clean::report( self::report( array( 'install_id' => 'https://example.com' ) ) ) );
		$this->assertNull( Clean::report( self::report( array( 'env' => array( 'plugin' => 'x' ) ) ) ) );
	}

	/**
	 * Free text never gets through.
	 */
	public function test_free_text_is_dropped(): void {
		$clean = Clean::report(
			self::report(
				array(
					'site_url' => 'https://shop.example',
					'env'      => array(
						'locale'   => '<script>',
						'products' => 'lots',
						'email'    => 'a@b.c',
					),
					'usage'    => array(
						'screens' => array(
							'https://x' => 5,
							'orders'    => 'many',
						),
					),
					'plugins'  => array( 'woocommerce', 'My Plugin <b>' ),
				)
			)
		);
		$this->assertArrayNotHasKey( 'site_url', $clean );
		$this->assertArrayNotHasKey( 'email', $clean['env'] );
		$this->assertSame( '', $clean['env']['locale'] );
		$this->assertSame( '', $clean['env']['products'] );
		$this->assertSame( array( 'home' => 3 ), $clean['usage']['screens'] );
		// The bad slug replaced "wordpress-seo" in the test report and is dropped.
		$this->assertSame( array( 'woocommerce' ), $clean['plugins'] );
	}

	/**
	 * The figures on the reports page.
	 */
	public function test_aggregate(): void {
		$a = Clean::report( self::report() );
		$b = Clean::report(
			self::report(
				array(
					'install_id' => '1b0c4f9e-1111-4222-8333-444455556666',
					'env'        => array(
						'hpos'    => false,
						'classic' => array( 'orders' => 0 ),
					),
					'usage'      => array(
						'screens' => array( 'orders' => 1 ),
						'setup'   => array(
							'count'          => 6,
							'median_minutes' => 20,
						),
					),
				)
			)
		);
		$b['plugins'] = array( 'woocommerce' );

		$this->assertSame(
			array(
				'no'  => 1,
				'yes' => 1,
			),
			Aggregate::distribution( array( $a, $b ), 'hpos' )
		);
		$this->assertSame( array( '7.2' => 2 ), Aggregate::distribution( array( $a, $b ), 'wp' ) );
		$this->assertSame( array( 'yes' => 2 ), Aggregate::distribution( array( $a, $b ), 'settings.branding' ) );
		$this->assertSame(
			array(
				'orders' => 13,
				'home'   => 6,
			),
			Aggregate::sums( array( $a, $b ), 'screens' )
		);
		$this->assertSame(
			array(
				'home'   => 2,
				'orders' => 2,
			),
			Aggregate::reach( array( $a, $b ), 'screens' )
		);
		$this->assertSame(
			array(
				'woocommerce'   => 2,
				'wordpress-seo' => 1,
			),
			Aggregate::plugins( array( $a, $b ) )
		);
		$this->assertSame(
			array(
				'installs' => 1,
				'users'    => 2,
			),
			Aggregate::classic( array( $a, $b ) )['orders']
		);
		// 2 products at 9 minutes and 6 at 20: the weighted median is 20.
		$this->assertSame(
			array(
				'count'  => 8,
				'median' => 20,
			),
			Aggregate::setup( array( $a, $b ) )
		);
		$this->assertSame(
			array(
				'count'  => 0,
				'median' => null,
			),
			Aggregate::setup( array() )
		);
	}
}
