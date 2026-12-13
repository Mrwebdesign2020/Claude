<?php
namespace Relaunch\Migrate;

defined( 'ABSPATH' ) || exit;

/**
 * Puts moved orders in WooCommerce Analytics. WooCommerce only imports orders by their modified
 * date on a schedule, so years of history would show up late or not at all. This runs
 * WooCommerce's own import for each order: revenue, products, coupons, taxes, customers, refunds.
 */
class Analytics {

	const BATCH = 50;

	public static function available() {
		return class_exists( '\Automattic\WooCommerce\Internal\Admin\Schedulers\OrdersScheduler' )
			&& method_exists( '\Automattic\WooCommerce\Internal\Admin\Schedulers\OrdersScheduler', 'import' );
	}

	/**
	 * @param int[] $ids new order ids
	 * @return int how many were imported
	 */
	public static function import( array $ids ) {
		if ( ! self::available() ) {
			return 0;
		}
		$n = 0;
		foreach ( $ids as $id ) {
			try {
				\Automattic\WooCommerce\Internal\Admin\Schedulers\OrdersScheduler::import( (int) $id );
				$n++;
			} catch ( \Throwable $e ) {
				// One order Analytics can't read must not stop the rest; it shows up in the counts.
				continue;
			}
		}
		return $n;
	}

	/**
	 * One batch of a run's moved orders, from the ID map.
	 *
	 * @return int[] new order ids
	 */
	public static function batch( $run_id, $page ) {
		global $wpdb;
		return array_map(
			'intval',
			$wpdb->get_col( $wpdb->prepare( 'SELECT new_id FROM ' . IdMap::table() . " WHERE run_id = %s AND type = 'order' ORDER BY id LIMIT %d OFFSET %d", $run_id, self::BATCH, ( $page - 1 ) * self::BATCH ) ) // phpcs:ignore
		);
	}
}
