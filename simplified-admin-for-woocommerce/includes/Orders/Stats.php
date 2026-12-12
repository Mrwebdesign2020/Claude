<?php
/**
 * Sales figures for the Orders summary and the dashboard.
 *
 * Read from WooCommerce Analytics' own tables (wc_order_stats and
 * wc_order_product_lookup), which WooCommerce keeps up to date for HPOS and
 * classic order storage alike and which stay fast on large stores. Without
 * them (Analytics switched off) the figures are left out.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Orders;

defined( 'ABSPATH' ) || exit;

/**
 * Queries on the analytics tables.
 */
final class Stats {

	/**
	 * Whether the analytics tables can be used.
	 */
	public static function available(): bool {
		static $available = null;
		if ( null === $available ) {
			global $wpdb;
			$table     = $wpdb->prefix . 'wc_order_stats';
			$available = 'no' !== get_option( 'woocommerce_analytics_enabled', 'yes' )
				&& $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		return $available;
	}

	/**
	 * Statuses that Analytics leaves out, with the wc- prefix the table uses.
	 *
	 * @return string[]
	 */
	private static function excluded(): array {
		$statuses = (array) get_option( 'woocommerce_excluded_report_order_statuses', array( 'pending', 'failed', 'cancelled' ) );
		return array_map( static fn( $s ) => 'wc-' . preg_replace( '/^wc-/', '', (string) $s ), $statuses );
	}

	/**
	 * The excluded statuses as one comma-separated value, for
	 * "FIND_IN_SET( status, %s ) = 0". Never empty, so the query stays valid.
	 */
	private static function excluded_list(): string {
		$excluded = self::excluded();
		return $excluded ? implode( ',', $excluded ) : '-';
	}

	/**
	 * Orders, sales and items sold between two local date-times.
	 *
	 * @param string $from Local "Y-m-d H:i:s".
	 * @param string $to   Local "Y-m-d H:i:s".
	 * @return array{orders: int, sales: float, items: int}
	 */
	public static function totals( string $from, string $to ): array {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT SUM( CASE WHEN parent_id = 0 THEN 1 ELSE 0 END ) AS orders,
					COALESCE( SUM( total_sales ), 0 ) AS sales,
					COALESCE( SUM( CASE WHEN parent_id = 0 THEN num_items_sold ELSE 0 END ), 0 ) AS items
				FROM {$wpdb->prefix}wc_order_stats
				WHERE date_created BETWEEN %s AND %s AND FIND_IN_SET( status, %s ) = 0",
				$from,
				$to,
				self::excluded_list()
			),
			ARRAY_A
		);
		// phpcs:enable
		return array(
			'orders' => (int) ( $row['orders'] ?? 0 ),
			'sales'  => (float) ( $row['sales'] ?? 0 ),
			'items'  => (int) ( $row['items'] ?? 0 ),
		);
	}

	/**
	 * Orders and sales per local day.
	 *
	 * @param string $from Local "Y-m-d H:i:s".
	 * @param string $to   Local "Y-m-d H:i:s".
	 * @return array{orders: array<string, float>, sales: array<string, float>, items: array<string, float>}
	 */
	public static function by_day( string $from, string $to ): array {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE( date_created ) AS day,
					SUM( CASE WHEN parent_id = 0 THEN 1 ELSE 0 END ) AS orders,
					SUM( total_sales ) AS sales,
					SUM( CASE WHEN parent_id = 0 THEN num_items_sold ELSE 0 END ) AS items
				FROM {$wpdb->prefix}wc_order_stats
				WHERE date_created BETWEEN %s AND %s AND FIND_IN_SET( status, %s ) = 0
				GROUP BY DATE( date_created )",
				$from,
				$to,
				self::excluded_list()
			),
			ARRAY_A
		);
		// phpcs:enable
		$out = array(
			'orders' => array(),
			'sales'  => array(),
			'items'  => array(),
		);
		foreach ( (array) $rows as $row ) {
			foreach ( array( 'orders', 'sales', 'items' ) as $key ) {
				$out[ $key ][ $row['day'] ] = (float) $row[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Best-selling products by sales between two local date-times.
	 *
	 * @param string $from  Local "Y-m-d H:i:s".
	 * @param string $to    Local "Y-m-d H:i:s".
	 * @param int    $limit Number of products.
	 * @return array<int, array{product_id: int, sold: int, sales: float}>
	 */
	public static function top_products( string $from, string $to, int $limit = 4 ): array {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.product_id, SUM( l.product_qty ) AS sold, SUM( l.product_gross_revenue ) AS sales
				FROM {$wpdb->prefix}wc_order_product_lookup l
				INNER JOIN {$wpdb->prefix}wc_order_stats s ON s.order_id = l.order_id
				WHERE l.date_created BETWEEN %s AND %s AND FIND_IN_SET( s.status, %s ) = 0
				GROUP BY l.product_id
				ORDER BY sales DESC
				LIMIT %d",
				$from,
				$to,
				self::excluded_list(),
				$limit
			),
			ARRAY_A
		);
		// phpcs:enable
		return array_map(
			static fn( $r ) => array(
				'product_id' => (int) $r['product_id'],
				'sold'       => (int) $r['sold'],
				'sales'      => (float) $r['sales'],
			),
			(array) $rows
		);
	}

	/**
	 * Orders of a period by WooCommerce order attribution: source type and
	 * UTM source of each order, counted. Orders without attribution are left out.
	 *
	 * @param string $from From (local Y-m-d H:i:s).
	 * @param string $to   To (local Y-m-d H:i:s).
	 * @return array<int, array{type: string, source: string, orders: int}>
	 */
	public static function origins( string $from, string $to ): array {
		global $wpdb;
		$hpos   = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$meta   = $hpos ? $wpdb->prefix . 'wc_orders_meta' : $wpdb->postmeta;
		$column = $hpos ? 'order_id' : 'post_id';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT type, source, COUNT(*) AS orders FROM (
					SELECT m.%i AS id,
						MAX( CASE WHEN m.meta_key = '_wc_order_attribution_source_type' THEN m.meta_value END ) AS type,
						MAX( CASE WHEN m.meta_key = '_wc_order_attribution_utm_source' THEN m.meta_value END ) AS source
					FROM %i m
					INNER JOIN {$wpdb->prefix}wc_order_stats s ON s.order_id = m.%i
					WHERE s.parent_id = 0 AND s.date_created BETWEEN %s AND %s AND FIND_IN_SET( s.status, %s ) = 0
						AND m.meta_key IN ( '_wc_order_attribution_source_type', '_wc_order_attribution_utm_source' )
					GROUP BY m.%i
				) AS attributed
				WHERE type IS NOT NULL
				GROUP BY type, source",
				$column,
				$meta,
				$column,
				$from,
				$to,
				self::excluded_list(),
				$column
			),
			ARRAY_A
		);
		// phpcs:enable
		return array_map(
			static fn( $r ) => array(
				'type'   => (string) $r['type'],
				'source' => (string) $r['source'],
				'orders' => (int) $r['orders'],
			),
			(array) $rows
		);
	}
}
