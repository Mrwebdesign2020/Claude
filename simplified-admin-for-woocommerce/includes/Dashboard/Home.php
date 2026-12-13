<?php
/**
 * The Home dashboard (Figma screen 14).
 *
 * On wp-admin's Dashboard, for people who can see the store's reports, the
 * script adds a store overview above WordPress's own widgets: what needs
 * doing, sales figures with the previous period, orders by origin, recent
 * orders, top products and stock alerts. WordPress's and plugins' widgets
 * stay below it and keep working.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Dashboard;

use SimplifiedAdmin\Orders\OrderFormat;
use SimplifiedAdmin\Orders\OrderList;
use SimplifiedAdmin\Orders\Stats;
use SimplifiedAdmin\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks for the Home dashboard.
 */
final class Home {

	/** Periods of the period select, in days. */
	public const PERIODS = array( '7', '30', '90' );

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		if ( ! Plugin::woocommerce_active() ) {
			return;
		}
		add_action( 'load-index.php', array( $this, 'load' ) );
	}

	/**
	 * Whether the current user gets the store overview.
	 */
	public static function wanted(): bool {
		$preview = \SimplifiedAdmin\Menu\Preview::role();
		if ( null !== $preview ) {
			// While previewing a role, show the overview only if that role gets it.
			$role   = get_role( $preview );
			$wanted = null !== $role && $role->has_cap( 'view_woocommerce_reports' );
		} else {
			$wanted = current_user_can( 'view_woocommerce_reports' );
		}

		/**
		 * Filters whether the Dashboard shows the store overview above the widgets.
		 *
		 * @param bool $wanted Whether it is on for the current user.
		 */
		return (bool) apply_filters( 'sawc_home_active', $wanted );
	}

	/**
	 * Adds the hooks when the Dashboard opens.
	 */
	public function load(): void {
		if ( ! self::wanted() ) {
			return;
		}
		add_filter( 'admin_body_class', static fn( $classes ) => $classes . ' sawc-home' );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Loads the overview.
	 */
	public function enqueue(): void {
		$asset = Plugin::asset( 'home' );
		wp_enqueue_style( 'sawc-home', SAWC_URL . 'build/home.css', array(), $asset['version'] );
		wp_style_add_data( 'sawc-home', 'rtl', 'replace' );
		wp_enqueue_script( 'sawc-home', SAWC_URL . 'build/home.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'sawc-home', 'simplified-admin-for-woocommerce' );
		wp_add_inline_script( 'sawc-home', 'window.sawcHome = ' . wp_json_encode( $this->boot() ) . ';', 'before' );
	}

	/**
	 * The period from the URL: 7, 30 or 90 days.
	 */
	private static function period(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which period to show.
		$period = sanitize_key( wp_unslash( $_GET['sawc_period'] ?? '30' ) );
		return in_array( $period, self::PERIODS, true ) ? $period : '30';
	}

	/**
	 * Everything the overview shows.
	 */
	private function boot(): array {
		$period    = self::period();
		$available = Stats::available();
		$boot      = array(
			'greeting'  => self::greeting(),
			'store'     => get_bloginfo( 'name' ),
			'storeUrl'  => home_url( '/' ),
			'period'    => $period,
			'todo'      => self::todo(),
			'available' => $available,
			'recent'    => self::recent_orders(),
			'stock'     => self::stock_alerts(),
			'ordersUrl' => self::orders_url(),
			'stockUrl'  => admin_url( 'edit.php?post_type=product&stock_status=outofstock' ),
			'currency'  => array(
				'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES ),
				'position' => (string) get_option( 'woocommerce_currency_pos', 'left' ),
				'decimal'  => wc_get_price_decimal_separator(),
				'thousand' => wc_get_price_thousand_separator(),
				'decimals' => wc_get_price_decimals(),
			),
		);
		if ( $available ) {
			$boot += self::sales( $period );
		}
		return $boot;
	}

	/**
	 * "Good morning", "Good afternoon" or "Good evening".
	 */
	private static function greeting(): string {
		$hour = (int) wp_date( 'G' );
		if ( $hour < 12 ) {
			return __( 'Good morning', 'simplified-admin-for-woocommerce' );
		}
		if ( $hour < 18 ) {
			return __( 'Good afternoon', 'simplified-admin-for-woocommerce' );
		}
		return __( 'Good evening', 'simplified-admin-for-woocommerce' );
	}

	/**
	 * The Orders list, in the storage in use, with an optional status.
	 *
	 * @param string $status Status with the wc- prefix, or empty.
	 */
	private static function orders_url( string $status = '' ): string {
		$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$url  = $hpos ? admin_url( 'admin.php?page=wc-orders' ) : admin_url( 'edit.php?post_type=shop_order' );
		if ( '' !== $status ) {
			$url = add_query_arg( $hpos ? 'status' : 'post_status', $status, $url );
		}
		return $url;
	}

	/**
	 * What needs doing: orders to ship, orders on hold, products out of
	 * stock and plugin updates. Only the ones with something in them.
	 */
	private static function todo(): array {
		$cards = array();

		$to_ship = (int) wc_orders_count( 'processing' );
		if ( $to_ship > 0 ) {
			$oldest  = wc_get_orders(
				array(
					'status'  => 'processing',
					'limit'   => 1,
					'orderby' => 'date',
					'order'   => 'ASC',
					'type'    => 'shop_order',
				)
			);
			$created = $oldest && $oldest[0]->get_date_created() ? $oldest[0]->get_date_created()->getTimestamp() : 0;
			$cards[] = array(
				'key'   => 'ship',
				/* translators: %d: number of orders. */
				'title' => sprintf( _n( '%d order to ship', '%d orders to ship', $to_ship, 'simplified-admin-for-woocommerce' ), $to_ship ),
				/* translators: %s: when the oldest order came in, for example "Today, 09:41". */
				'text'  => $created ? sprintf( __( 'Oldest: %s', 'simplified-admin-for-woocommerce' ), OrderList::when( $created ) ) : '',
				'url'   => self::orders_url( 'wc-processing' ),
				'tone'  => 'warning',
			);
		}

		$on_hold = (int) wc_orders_count( 'on-hold' );
		if ( $on_hold > 0 ) {
			$cards[] = array(
				'key'   => 'hold',
				/* translators: %d: number of orders. */
				'title' => sprintf( _n( '%d order on hold', '%d orders on hold', $on_hold, 'simplified-admin-for-woocommerce' ), $on_hold ),
				'text'  => __( 'Waiting for payment', 'simplified-admin-for-woocommerce' ),
				'url'   => self::orders_url( 'wc-on-hold' ),
				'tone'  => 'warning',
			);
		}

		$out = self::out_of_stock();
		if ( $out['count'] > 0 ) {
			$cards[] = array(
				'key'   => 'stock',
				/* translators: %d: number of products. */
				'title' => sprintf( _n( '%d product out of stock', '%d products out of stock', $out['count'], 'simplified-admin-for-woocommerce' ), $out['count'] ),
				'text'  => implode( ', ', $out['names'] ),
				'url'   => admin_url( 'edit.php?post_type=product&stock_status=outofstock' ),
				'tone'  => 'error',
			);
		}

		if ( current_user_can( 'update_plugins' ) ) {
			$updates = get_site_transient( 'update_plugins' );
			$files   = is_object( $updates ) && ! empty( $updates->response ) ? array_keys( (array) $updates->response ) : array();
			if ( $files ) {
				if ( ! function_exists( 'get_plugins' ) ) {
					require_once ABSPATH . 'wp-admin/includes/plugin.php';
				}
				$plugins = get_plugins();
				$names   = array();
				foreach ( $files as $file ) {
					if ( isset( $plugins[ $file ]['Name'] ) ) {
						$names[] = $plugins[ $file ]['Name'];
					}
				}
				$count   = count( $files );
				$cards[] = array(
					'key'   => 'updates',
					/* translators: %d: number of plugin updates. */
					'title' => sprintf( _n( '%d plugin update', '%d plugin updates', $count, 'simplified-admin-for-woocommerce' ), $count ),
					'text'  => implode( ', ', array_slice( $names, 0, 3 ) ),
					'url'   => admin_url( 'plugins.php?plugin_status=upgrade' ),
					'tone'  => 'info',
				);
			}
		}
		return $cards;
	}

	/**
	 * Number of products out of stock (a variable product counts once) and
	 * the first names.
	 */
	private static function out_of_stock(): array {
		$groups = array_filter( self::stock_rows(), static fn( $g ) => $g['out'] > 0 );
		return array(
			'count' => count( $groups ),
			'names' => array_slice( array_column( $groups, 'name' ), 0, 2 ),
		);
	}

	/**
	 * Products and variations out of stock, low on stock or on backorder,
	 * grouped by product.
	 */
	private static function stock_rows(): array {
		static $groups = null;
		if ( null !== $groups ) {
			return $groups;
		}
		global $wpdb;
		$low = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.product_id, l.stock_status, l.stock_quantity, p.post_parent, p.post_type
				FROM {$wpdb->prefix}wc_product_meta_lookup l
				INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id
				WHERE p.post_status IN ( 'publish', 'private' )
					AND ( l.stock_status IN ( 'outofstock', 'onbackorder' )
						OR ( l.stock_quantity IS NOT NULL AND l.stock_quantity <= %d ) )
				LIMIT 500",
				$low
			),
			ARRAY_A
		);
		// phpcs:enable
		$groups = array();
		foreach ( (array) $rows as $row ) {
			$is_variation = 'product_variation' === $row['post_type'];
			$parent       = $is_variation ? (int) $row['post_parent'] : (int) $row['product_id'];
			if ( ! isset( $groups[ $parent ] ) ) {
				$groups[ $parent ] = array(
					'id'        => $parent,
					'variable'  => false,
					'out'       => 0,
					'low'       => 0,
					'backorder' => 0,
					'qty'       => null,
					'self'      => false,
				);
			}
			$group = &$groups[ $parent ];
			if ( $is_variation ) {
				$group['variable'] = true;
			} else {
				$group['self'] = true;
			}
			// A variable product's own status only sums up its variations.
			if ( ! $is_variation && 'variable' === \WC_Product_Factory::get_product_type( $parent ) ) {
				$group['variable'] = true;
				unset( $group );
				continue;
			}
			if ( 'outofstock' === $row['stock_status'] ) {
				++$group['out'];
			} elseif ( 'onbackorder' === $row['stock_status'] ) {
				++$group['backorder'];
			} else {
				++$group['low'];
				$group['qty'] = (int) $row['stock_quantity'];
			}
			unset( $group );
		}
		foreach ( $groups as $id => &$group ) {
			if ( 0 === $group['out'] + $group['low'] + $group['backorder'] ) {
				unset( $groups[ $id ] );
				continue;
			}
			$group['name'] = get_the_title( $id );
		}
		unset( $group );
		// Out of stock first, then low stock, then backorders.
		uasort(
			$groups,
			static fn( $a, $b ) => array( $b['out'], $b['low'] ) <=> array( $a['out'], $a['low'] )
		);
		return $groups;
	}

	/**
	 * Up to five stock alerts with a line of what is wrong and a link to restock.
	 */
	private static function stock_alerts(): array {
		$alerts = array();
		foreach ( array_slice( self::stock_rows(), 0, 5, true ) as $id => $group ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			if ( $group['out'] > 0 ) {
				$tone = 'error';
				$text = $group['variable']
					/* translators: %d: number of variations. */
					? sprintf( _n( '%d variation out of stock', '%d variations out of stock', $group['out'], 'simplified-admin-for-woocommerce' ), $group['out'] )
					: __( 'Out of stock', 'simplified-admin-for-woocommerce' );
			} elseif ( $group['low'] > 0 ) {
				$tone = 'warning';
				$text = $group['variable']
					/* translators: %d: number of variations. */
					? sprintf( _n( '%d variation low on stock', '%d variations low on stock', $group['low'], 'simplified-admin-for-woocommerce' ), $group['low'] )
					/* translators: %d: number in stock. */
					: sprintf( __( 'Low stock: %d left', 'simplified-admin-for-woocommerce' ), (int) $group['qty'] );
			} else {
				$tone = 'warning';
				$text = $group['variable']
					/* translators: %d: number of variations. */
					? sprintf( _n( '%d variation on backorder', '%d variations on backorder', $group['backorder'], 'simplified-admin-for-woocommerce' ), $group['backorder'] )
					: __( 'On backorder', 'simplified-admin-for-woocommerce' );
			}
			$image    = (int) $product->get_image_id();
			$alerts[] = array(
				'id'    => $id,
				'name'  => $product->get_name(),
				'image' => $image ? (string) wp_get_attachment_image_url( $image, 'thumbnail' ) : '',
				'text'  => $text,
				'tone'  => $tone,
				'url'   => current_user_can( 'edit_post', $id ) ? (string) get_edit_post_link( $id, 'raw' ) : '',
			);
		}
		return $alerts;
	}

	/**
	 * The five newest orders.
	 */
	private static function recent_orders(): array {
		$statuses = array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft' ) );
		$orders   = wc_get_orders(
			array(
				'limit'   => 5,
				'orderby' => 'date',
				'order'   => 'DESC',
				'type'    => 'shop_order',
				'status'  => $statuses,
			)
		);
		$out      = array();
		foreach ( $orders as $order ) {
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}
			$created = $order->get_date_created();
			$status  = $order->get_status();
			$out[]   = array(
				'id'       => $order->get_id(),
				'number'   => $order->get_order_number(),
				'customer' => OrderList::customer_name( $order ),
				'when'     => $created ? self::short_when( $created->getTimestamp() ) : '',
				'status'   => wc_get_order_status_name( $status ),
				'tone'     => OrderFormat::tone( $status ),
				'total'    => wp_kses_post( wc_price( (float) $order->get_total(), array( 'currency' => $order->get_currency() ) ) ),
				'muted'    => in_array( $status, array( 'refunded', 'cancelled', 'failed' ), true ),
				'url'      => $order->get_edit_order_url(),
			);
		}
		return $out;
	}

	/**
	 * "14:32" today, "Yesterday", or "9 Dec".
	 *
	 * @param int $timestamp Moment.
	 */
	private static function short_when( int $timestamp ): string {
		$day = OrderFormat::day( $timestamp, time(), wp_timezone() );
		if ( 'today' === $day ) {
			return (string) wp_date( get_option( 'time_format' ), $timestamp );
		}
		if ( 'yesterday' === $day ) {
			return __( 'Yesterday', 'simplified-admin-for-woocommerce' );
		}
		return (string) wp_date( 'j M', $timestamp );
	}

	/**
	 * Sales figures of the period and the one before: totals, daily series,
	 * orders by origin and top products. Needs WooCommerce Analytics.
	 *
	 * @param string $period Number of days.
	 */
	private static function sales( string $period ): array {
		$zone  = wp_timezone();
		$range = OrderFormat::range( $period, time(), $zone );
		$days  = $range['days'];
		$now   = Stats::totals( $range['from'], $range['to'] );
		$was   = Stats::totals( $range['prev_from'], $range['prev_to'] );
		$daily = Stats::by_day( $range['from'], $range['to'] );
		$prev  = Stats::by_day( $range['prev_from'], $range['prev_to'] );

		$series      = static function ( array $rows, string $from ) use ( $days ) {
			$orders = OrderFormat::daily( $rows['orders'], $from, $days );
			$sales  = OrderFormat::daily( $rows['sales'], $from, $days );
			$items  = OrderFormat::daily( $rows['items'], $from, $days );
			$aov    = array();
			foreach ( $sales as $i => $amount ) {
				$aov[] = $orders[ $i ] > 0 ? round( $amount / $orders[ $i ], 2 ) : 0.0;
			}
			return compact( 'orders', 'sales', 'items', 'aov' );
		};
		$this_series = $series( $daily, $range['from'] );
		$prev_series = $series( $prev, $range['prev_from'] );

		$aov_now = $now['orders'] > 0 ? $now['sales'] / $now['orders'] : 0.0;
		$aov_was = $was['orders'] > 0 ? $was['sales'] / $was['orders'] : 0.0;

		$dates = array();
		$day   = new \DateTimeImmutable( substr( $range['from'], 0, 10 ), $zone );
		$pday  = new \DateTimeImmutable( substr( $range['prev_from'], 0, 10 ), $zone );
		for ( $i = 0; $i < $days; $i++ ) {
			$dates[] = array(
				'short' => wp_date( 'j M', $day->getTimestamp() ),
				'long'  => wp_date( 'D j M', $day->getTimestamp() ),
				'prev'  => wp_date( 'D j M', $pday->getTimestamp() ),
			);
			$day     = $day->modify( '+1 day' );
			$pday    = $pday->modify( '+1 day' );
		}

		return array(
			'kpis'      => array(
				array(
					'key'    => 'sales',
					'label'  => __( 'Total sales', 'simplified-admin-for-woocommerce' ),
					'value'  => $now['sales'],
					'money'  => true,
					'change' => OrderFormat::change( $now['sales'], $was['sales'] ),
					'series' => $this_series['sales'],
				),
				array(
					'key'    => 'orders',
					'label'  => __( 'Orders', 'simplified-admin-for-woocommerce' ),
					'value'  => $now['orders'],
					'money'  => false,
					'change' => OrderFormat::change( $now['orders'], $was['orders'] ),
					'series' => $this_series['orders'],
				),
				array(
					'key'    => 'aov',
					'label'  => __( 'Average order value', 'simplified-admin-for-woocommerce' ),
					'value'  => round( $aov_now, 2 ),
					'money'  => true,
					'change' => OrderFormat::change( $aov_now, $aov_was ),
					'series' => $this_series['aov'],
				),
				array(
					'key'    => 'items',
					'label'  => __( 'Items sold', 'simplified-admin-for-woocommerce' ),
					'value'  => $now['items'],
					'money'  => false,
					'change' => OrderFormat::change( $now['items'], $was['items'] ),
					'series' => $this_series['items'],
				),
			),
			'chart'     => array(
				'dates'     => $dates,
				'sales'     => $this_series['sales'],
				'previous'  => $prev_series['sales'],
				'total'     => $now['sales'],
				'prevTotal' => $was['sales'],
			),
			'origins'   => self::origins( $range['from'], $range['to'], $now['orders'] ),
			'top'       => self::top_products( $range['from'], $range['to'] ),
			'reportUrl' => admin_url( 'admin.php?page=wc-admin&path=%2Fanalytics%2Frevenue' ),
		);
	}

	/**
	 * Orders by origin: the five biggest and the rest as "Other".
	 *
	 * @param string $from   From.
	 * @param string $to     To.
	 * @param int    $orders Orders in the period.
	 */
	private static function origins( string $from, string $to, int $orders ): array {
		$counts = array();
		foreach ( Stats::origins( $from, $to ) as $row ) {
			[ $code, $value ] = OrderFormat::origin( $row['type'], $row['source'] );
			$label            = OrderList::origin_label( $code, $value );
			$counts[ $label ] = ( $counts[ $label ] ?? 0 ) + $row['orders'];
		}
		arsort( $counts );
		$attributed = array_sum( $counts );
		$rows       = array();
		$rest       = 0;
		$i          = 0;
		foreach ( $counts as $label => $count ) {
			if ( $i++ < 5 ) {
				$rows[] = array(
					'label'  => (string) $label,
					'orders' => $count,
				);
			} else {
				$rest += $count;
			}
		}
		if ( $rest > 0 ) {
			$rows[] = array(
				'label'  => __( 'Other', 'simplified-admin-for-woocommerce' ),
				'orders' => $rest,
			);
		}
		return array(
			'rows'       => $rows,
			'attributed' => $attributed,
			'orders'     => $orders,
		);
	}

	/**
	 * Best-selling products of the period by revenue.
	 *
	 * @param string $from From.
	 * @param string $to   To.
	 */
	private static function top_products( string $from, string $to ): array {
		$out = array();
		foreach ( Stats::top_products( $from, $to, 5 ) as $row ) {
			$product = wc_get_product( $row['product_id'] );
			if ( ! $product ) {
				continue;
			}
			$image = (int) $product->get_image_id();
			$out[] = array(
				'id'    => $row['product_id'],
				'name'  => $product->get_name(),
				'image' => $image ? (string) wp_get_attachment_image_url( $image, 'thumbnail' ) : '',
				'sold'  => $row['sold'],
				'sales' => $row['sales'],
				'url'   => current_user_can( 'edit_post', $row['product_id'] ) ? (string) get_edit_post_link( $row['product_id'], 'raw' ) : '',
			);
		}
		return $out;
	}
}
