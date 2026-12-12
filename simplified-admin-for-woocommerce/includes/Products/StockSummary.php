<?php
/**
 * Works out the Stock column of the Products list. Pure PHP, no WordPress calls.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Products;

/**
 * Turns stock data into a short status with an optional second line.
 *
 * Input:
 *     type:       "simple" or "variable"
 *     manage:     whether the product tracks stock (simple products)
 *     stock:      quantity, or null when not tracked
 *     status:     "instock", "outofstock" or "onbackorder"
 *     low:        low stock threshold: this many or fewer is low
 *     variations: [ { manage, stock, status } ] for variable products, only the ones for sale
 *
 * Output:
 *     tone:  "success", "warning", "error" or "muted"
 *     label: [ code, number ]  codes: in_stock (n), low_stock, out_of_stock, on_backorder, not_tracked
 *     note:  null or [ code, number, tone ]  codes: left (n), variations_out (n), variations_low (n)
 */
final class StockSummary {

	/**
	 * Summarises a product's stock.
	 *
	 * @param array $product See the class comment.
	 */
	public static function summarize( array $product ): array {
		$low = max( 0, (int) ( $product['low'] ?? 2 ) );

		if ( 'variable' === ( $product['type'] ?? '' ) ) {
			return self::variable( (array) ( $product['variations'] ?? array() ), $low );
		}

		$status = (string) ( $product['status'] ?? 'instock' );
		$stock  = isset( $product['stock'] ) ? (int) $product['stock'] : null;

		if ( 'outofstock' === $status ) {
			return self::result( 'error', 'out_of_stock' );
		}
		if ( 'onbackorder' === $status ) {
			return self::result( 'warning', 'on_backorder' );
		}
		if ( empty( $product['manage'] ) || null === $stock ) {
			return self::result( 'muted', 'not_tracked' );
		}
		if ( $stock <= $low ) {
			return self::result( 'warning', 'low_stock', 0, array( 'left', $stock, 'muted' ) );
		}
		return self::result( 'success', 'in_stock', $stock );
	}

	/**
	 * Variable products: the total of the tracked variations, plus what needs attention.
	 *
	 * @param array $variations Variations for sale.
	 * @param int   $low        Low stock threshold.
	 */
	private static function variable( array $variations, int $low ): array {
		if ( ! $variations ) {
			return self::result( 'muted', 'not_tracked' );
		}

		$total     = 0;
		$tracked   = 0;
		$out       = 0;
		$low_count = 0;
		$backorder = 0;
		foreach ( $variations as $variation ) {
			$status = (string) ( $variation['status'] ?? 'instock' );
			if ( 'outofstock' === $status ) {
				++$out;
				continue;
			}
			if ( 'onbackorder' === $status ) {
				++$backorder;
			}
			if ( ! empty( $variation['manage'] ) && isset( $variation['stock'] ) ) {
				$stock  = max( 0, (int) $variation['stock'] );
				$total += $stock;
				++$tracked;
				if ( $stock <= $low ) {
					++$low_count;
				}
			}
		}

		$count = count( $variations );
		if ( $out === $count ) {
			return self::result( 'error', 'out_of_stock' );
		}
		if ( $backorder === $count - $out && 0 === $tracked ) {
			return self::result( 'warning', 'on_backorder', 0, $out ? array( 'variations_out', $out, 'error' ) : null );
		}

		$label = $tracked ? array( 'in_stock', $total ) : array( 'not_tracked', 0 );
		if ( $out ) {
			return self::result( $tracked ? 'success' : 'muted', $label[0], $label[1], array( 'variations_out', $out, 'error' ) );
		}
		if ( $low_count ) {
			return self::result( 'warning', 'low_stock', 0, array( 'variations_low', $low_count, 'muted' ) );
		}
		return self::result( $tracked ? 'success' : 'muted', $label[0], $label[1] );
	}

	/**
	 * Builds the result array.
	 *
	 * @param string     $tone   Tone of the label.
	 * @param string     $code   Label code.
	 * @param int        $number Number in the label.
	 * @param array|null $note   Second line.
	 */
	private static function result( string $tone, string $code, int $number = 0, ?array $note = null ): array {
		return array(
			'tone'  => $tone,
			'label' => array( $code, $number ),
			'note'  => $note,
		);
	}
}
