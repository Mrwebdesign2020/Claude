<?php
/**
 * Tests for the Stock column of the Products list.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Products\StockSummary;

/**
 * StockSummary turns stock data into a status and a second line.
 */
final class StockSummaryTest extends TestCase {

	/**
	 * A simple product.
	 *
	 * @param array $data Overrides.
	 */
	private static function simple( array $data = array() ): array {
		return array_merge(
			array(
				'type'   => 'simple',
				'manage' => true,
				'stock'  => 64,
				'status' => 'instock',
				'low'    => 2,
			),
			$data
		);
	}

	/**
	 * A variable product with these variations.
	 *
	 * @param array $variations Variations.
	 */
	private static function variable( array $variations ): array {
		return array(
			'type'       => 'variable',
			'low'        => 4,
			'variations' => $variations,
		);
	}

	public function test_simple_products(): void {
		$this->assertSame(
			array(
				'tone'  => 'success',
				'label' => array( 'in_stock', 64 ),
				'note'  => null,
			),
			StockSummary::summarize( self::simple() )
		);
		$this->assertSame( 'out_of_stock', StockSummary::summarize( self::simple( array( 'status' => 'outofstock', 'stock' => 0 ) ) )['label'][0] );
		$this->assertSame( 'on_backorder', StockSummary::summarize( self::simple( array( 'status' => 'onbackorder' ) ) )['label'][0] );

		$untracked = StockSummary::summarize( self::simple( array( 'manage' => false, 'stock' => null ) ) );
		$this->assertSame( array( 'muted', 'not_tracked' ), array( $untracked['tone'], $untracked['label'][0] ) );

		$low = StockSummary::summarize( self::simple( array( 'stock' => 2 ) ) );
		$this->assertSame( 'warning', $low['tone'] );
		$this->assertSame( array( 'left', 2, 'muted' ), $low['note'] );
	}

	public function test_variable_product_totals_tracked_variations(): void {
		$summary = StockSummary::summarize(
			self::variable(
				array(
					array( 'manage' => true, 'stock' => 86, 'status' => 'instock' ),
					array( 'manage' => true, 'stock' => 61, 'status' => 'instock' ),
					array( 'manage' => true, 'stock' => 0, 'status' => 'outofstock' ),
					array( 'manage' => true, 'stock' => 0, 'status' => 'outofstock' ),
				)
			)
		);
		$this->assertSame( 'success', $summary['tone'] );
		$this->assertSame( array( 'in_stock', 147 ), $summary['label'] );
		$this->assertSame( array( 'variations_out', 2, 'error' ), $summary['note'] );
	}

	public function test_variable_product_low_stock(): void {
		$summary = StockSummary::summarize(
			self::variable(
				array(
					array( 'manage' => true, 'stock' => 3, 'status' => 'instock' ),
					array( 'manage' => true, 'stock' => 4, 'status' => 'instock' ),
					array( 'manage' => true, 'stock' => 40, 'status' => 'instock' ),
				)
			)
		);
		$this->assertSame( 'warning', $summary['tone'] );
		$this->assertSame( 'low_stock', $summary['label'][0] );
		$this->assertSame( array( 'variations_low', 2, 'muted' ), $summary['note'] );
	}

	public function test_variable_product_edge_cases(): void {
		$all_out = self::variable( array( array( 'manage' => true, 'stock' => 0, 'status' => 'outofstock' ) ) );
		$this->assertSame( 'out_of_stock', StockSummary::summarize( $all_out )['label'][0] );

		$untracked = self::variable( array( array( 'manage' => false, 'stock' => null, 'status' => 'instock' ) ) );
		$this->assertSame( 'not_tracked', StockSummary::summarize( $untracked )['label'][0] );

		$backorder = self::variable( array( array( 'manage' => false, 'stock' => null, 'status' => 'onbackorder' ) ) );
		$this->assertSame( 'on_backorder', StockSummary::summarize( $backorder )['label'][0] );

		$this->assertSame( 'not_tracked', StockSummary::summarize( self::variable( array() ) )['label'][0] );
	}
}
