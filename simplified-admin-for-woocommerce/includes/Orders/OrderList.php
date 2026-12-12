<?php
/**
 * The Orders list (Figma screen 12).
 *
 * It stays WooCommerce's own list table, with its views, filters, bulk
 * actions, preview and search, for HPOS (admin.php?page=wc-orders) and for
 * orders stored as posts (edit.php?post_type=shop_order). The plugin changes
 * the columns and the order of the views; the script adds the summary strip,
 * the selection bar and the footer, and the stylesheet restyles the table.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Orders;

use SimplifiedAdmin\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks for the Orders list.
 */
final class OrderList {

	/** User meta: "1" when the user went back to WooCommerce's order screens. */
	public const USER_META = 'sawc_classic_orders';

	private const PER_PAGE = 'sawc_order_per_page';

	/** Periods of the summary strip. */
	public const PERIODS = array( 'today', '7', '30' );

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::PER_PAGE, array( $this, 'set_per_page' ) );
		if ( ! Plugin::woocommerce_active() ) {
			return;
		}
		add_action( 'current_screen', array( $this, 'load' ) );
	}

	/**
	 * Whether the current user gets the simplified order screens.
	 */
	public static function wanted(): bool {
		$wanted = '1' !== get_user_meta( get_current_user_id(), self::USER_META, true );

		/**
		 * Filters whether the Orders list and the order screen are simplified.
		 *
		 * @param bool $wanted Whether they are on for the current user.
		 */
		return (bool) apply_filters( 'sawc_orders_active', $wanted );
	}

	/**
	 * Whether this is the Orders list, in either storage.
	 *
	 * @param \WP_Screen $screen Current screen.
	 */
	private static function is_list( $screen ): bool {
		if ( 'edit-shop_order' === $screen->id ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which view is open.
		$action = sanitize_key( wp_unslash( $_GET['action'] ?? '' ) );
		return 'woocommerce_page_wc-orders' === $screen->id && ! in_array( $action, array( 'edit', 'new' ), true );
	}

	/**
	 * Adds the hooks when the Orders list opens.
	 *
	 * @param \WP_Screen $screen Current screen.
	 */
	public function load( $screen ): void {
		if ( ! $screen instanceof \WP_Screen || ! self::is_list( $screen ) ) {
			return;
		}
		if ( ! self::wanted() ) {
			add_action( 'all_admin_notices', array( new OrderEditor(), 'print_switch_back' ) );
			return;
		}
		add_filter( 'admin_body_class', static fn( $classes ) => $classes . ' sawc-order-list' );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );

		// HPOS.
		add_filter( 'woocommerce_shop_order_list_table_columns', array( $this, 'columns' ), 20 );
		add_filter( 'woocommerce_shop_order_list_table_sortable_columns', array( $this, 'sortable' ), 20 );
		add_action( 'woocommerce_shop_order_list_table_custom_column', array( $this, 'render_hpos' ), 20, 2 );
		add_filter( 'views_woocommerce_page_wc-orders', array( $this, 'views' ), 20 );

		// Orders stored as posts.
		add_filter( 'manage_shop_order_posts_columns', array( $this, 'columns' ), 20 );
		add_filter( 'manage_edit-shop_order_sortable_columns', array( $this, 'sortable' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_post' ), 20, 2 );
		add_filter( 'views_edit-shop_order', array( $this, 'views' ), 20 );

		// WooCommerce adds its own Origin column through the screen filter.
		add_filter(
			"manage_{$screen->id}_columns",
			static function ( $columns ) {
				unset( $columns['origin'] );
				return $columns;
			},
			100
		);
	}

	/**
	 * Order, Date, Status, Items, Ship to, Origin, Total and the row buttons.
	 * Columns from other plugins stay, before Total.
	 *
	 * @param array $columns Columns from WooCommerce.
	 * @return array
	 */
	public function columns( $columns ): array {
		$ours  = array(
			'cb'           => $columns['cb'] ?? '<input type="checkbox" />',
			'sawc_order'   => __( 'Order', 'simplified-admin-for-woocommerce' ),
			'sawc_date'    => __( 'Date', 'simplified-admin-for-woocommerce' ),
			'sawc_status'  => __( 'Status', 'simplified-admin-for-woocommerce' ),
			'sawc_items'   => __( 'Items', 'simplified-admin-for-woocommerce' ),
			'sawc_ship_to' => __( 'Ship to', 'simplified-admin-for-woocommerce' ),
			'sawc_origin'  => __( 'Origin', 'simplified-admin-for-woocommerce' ),
		);
		$known = array( 'cb', 'order_number', 'order_date', 'order_status', 'billing_address', 'shipping_address', 'order_total', 'wc_actions', 'origin' );
		foreach ( (array) $columns as $key => $label ) {
			if ( ! in_array( $key, $known, true ) ) {
				$ours[ $key ] = $label;
			}
		}
		$ours['sawc_total']   = __( 'Total', 'simplified-admin-for-woocommerce' );
		$ours['sawc_actions'] = '<span class="screen-reader-text">' . esc_html__( 'Actions', 'simplified-admin-for-woocommerce' ) . '</span>';
		return $ours;
	}

	/**
	 * Keeps sorting by order number, date and total on our columns.
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function sortable( $columns ): array {
		$columns               = (array) $columns;
		$columns['sawc_order'] = 'ID';
		$columns['sawc_date']  = 'date';
		$columns['sawc_total'] = 'order_total';
		return $columns;
	}

	/**
	 * Puts the work first: All, Processing, On hold, Pending payment, then the rest.
	 *
	 * @param array $views View links by key.
	 * @return array
	 */
	public function views( $views ): array {
		$views = (array) $views;
		$first = array( 'all', 'wc-processing', 'wc-on-hold', 'wc-pending', 'wc-completed', 'wc-cancelled', 'wc-refunded', 'wc-failed' );
		$out   = array();
		foreach ( $first as $key ) {
			if ( isset( $views[ $key ] ) ) {
				$out[ $key ] = $views[ $key ];
			}
		}
		return $out + $views;
	}

	/**
	 * Column output on the HPOS list.
	 *
	 * @param string    $column Column key.
	 * @param \WC_Order $order  Order.
	 */
	public function render_hpos( $column, $order ): void {
		if ( $order instanceof \WC_Order ) {
			echo self::cell( (string) $column, $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cell().
		}
	}

	/**
	 * Column output on the posts list.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Order ID.
	 */
	public function render_post( $column, $post_id ): void {
		$order = wc_get_order( $post_id );
		if ( $order instanceof \WC_Order ) {
			echo self::cell( (string) $column, $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cell().
		}
	}

	/**
	 * HTML for one of our cells.
	 *
	 * @param string    $column Column key.
	 * @param \WC_Order $order  Order.
	 */
	public static function cell( string $column, \WC_Order $order ): string {
		switch ( $column ) {
			case 'sawc_order':
				return sprintf(
					'<a class="sawc-order-link" href="%1$s">#%2$s</a><span class="sawc-order-customer">%3$s</span>',
					esc_url( $order->get_edit_order_url() ),
					esc_html( $order->get_order_number() ),
					esc_html( self::customer_name( $order ) )
				);

			case 'sawc_date':
				$date = $order->get_date_created();
				if ( ! $date ) {
					return '–';
				}
				return sprintf(
					'<time datetime="%1$s" title="%2$s">%3$s</time>',
					esc_attr( $date->date( 'c' ) ),
					esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $date->getTimestamp() ) ),
					esc_html( self::when( $date->getTimestamp() ) )
				);

			case 'sawc_status':
				return self::status_pill( $order->get_status() );

			case 'sawc_items':
				$count = $order->get_item_count();
				/* translators: %d: number of items in an order. */
				return esc_html( sprintf( _n( '%d item', '%d items', $count, 'simplified-admin-for-woocommerce' ), $count ) );

			case 'sawc_ship_to':
				$city    = $order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city();
				$country = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();
				$place   = implode( ', ', array_filter( array( $city, $country ) ) );
				return '' === $place ? '<span class="sawc-muted">–</span>' : esc_html( $place );

			case 'sawc_origin':
				return esc_html( self::origin( $order ) );

			case 'sawc_total':
				$muted = in_array( $order->get_status(), array( 'refunded', 'cancelled', 'failed' ), true );
				return sprintf(
					'<span class="sawc-order-total%1$s">%2$s</span>',
					$muted ? ' is-muted' : '',
					wp_kses_post( wc_price( (float) $order->get_total(), array( 'currency' => $order->get_currency() ) ) )
				);

			case 'sawc_actions':
				$html = sprintf(
					'<a href="#" class="order-preview sawc-icon-button" data-order-id="%1$d" title="%2$s"><span class="screen-reader-text">%3$s</span></a>',
					$order->get_id(),
					esc_attr__( 'Preview', 'simplified-admin-for-woocommerce' ),
					/* translators: %s: order number. */
					esc_html( sprintf( __( 'Preview order #%s', 'simplified-admin-for-woocommerce' ), $order->get_order_number() ) )
				);
				if ( $order->has_status( 'processing' ) && current_user_can( 'edit_shop_orders' ) ) {
					$url   = wp_nonce_url( admin_url( 'admin-ajax.php?action=woocommerce_mark_order_status&status=completed&order_id=' . $order->get_id() ), 'woocommerce-mark-order-status' );
					$html .= sprintf(
						'<a class="sawc-complete" href="%1$s"><span aria-hidden="true">✓</span> %2$s<span class="screen-reader-text"> %3$s</span></a>',
						esc_url( $url ),
						esc_html__( 'Complete', 'simplified-admin-for-woocommerce' ),
						/* translators: %s: order number. */
						esc_html( sprintf( __( 'order #%s', 'simplified-admin-for-woocommerce' ), $order->get_order_number() ) )
					);
				}
				return '<div class="sawc-row-buttons">' . $html . '</div>';
		}
		return '';
	}

	/**
	 * Status pill.
	 *
	 * @param string $status Status without the wc- prefix.
	 */
	public static function status_pill( string $status ): string {
		return sprintf(
			'<span class="sawc-status sawc-status--%1$s">%2$s</span>',
			esc_attr( OrderFormat::tone( $status ) ),
			esc_html( wc_get_order_status_name( $status ) )
		);
	}

	/**
	 * The billing name, company or email; "Guest" when there is none.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function customer_name( \WC_Order $order ): string {
		$name = trim( $order->get_formatted_billing_full_name() );
		if ( '' === $name ) {
			$name = $order->get_billing_company() ? $order->get_billing_company() : $order->get_billing_email();
		}
		return '' === $name ? __( 'Guest', 'simplified-admin-for-woocommerce' ) : $name;
	}

	/**
	 * "Today, 14:32", "Yesterday, 21:17" or "9 Dec 2026".
	 *
	 * @param int $timestamp Moment.
	 */
	public static function when( int $timestamp ): string {
		$day  = OrderFormat::day( $timestamp, time(), wp_timezone() );
		$time = wp_date( get_option( 'time_format' ), $timestamp );
		if ( 'today' === $day ) {
			/* translators: %s: time of day. */
			return sprintf( __( 'Today, %s', 'simplified-admin-for-woocommerce' ), $time );
		}
		if ( 'yesterday' === $day ) {
			/* translators: %s: time of day. */
			return sprintf( __( 'Yesterday, %s', 'simplified-admin-for-woocommerce' ), $time );
		}
		return (string) wp_date( 'j M Y', $timestamp );
	}

	/**
	 * Origin label from WooCommerce's order attribution: "Organic: Google", "Instagram", "Direct".
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function origin( \WC_Order $order ): string {
		[ $code, $value ] = OrderFormat::origin(
			(string) $order->get_meta( '_wc_order_attribution_source_type' ),
			(string) $order->get_meta( '_wc_order_attribution_utm_source' )
		);
		return self::origin_label( $code, $value );
	}

	/**
	 * Label for an origin code from OrderFormat::origin().
	 *
	 * @param string $code  Code.
	 * @param string $value Source.
	 */
	public static function origin_label( string $code, string $value ): string {
		switch ( $code ) {
			case 'organic':
				/* translators: %s: search engine, for example Google. */
				return sprintf( __( 'Organic: %s', 'simplified-admin-for-woocommerce' ), $value );
			case 'source':
				return $value;
			case 'direct':
				return __( 'Direct', 'simplified-admin-for-woocommerce' );
			case 'mobile_app':
				return __( 'Mobile app', 'simplified-admin-for-woocommerce' );
			case 'web_admin':
				return __( 'Added in the admin', 'simplified-admin-for-woocommerce' );
			case 'pos':
				return __( 'Point of Sale', 'simplified-admin-for-woocommerce' );
		}
		return __( 'Unknown', 'simplified-admin-for-woocommerce' );
	}

	/**
	 * Stores the rows per page of the Orders list.
	 */
	public function set_per_page(): void {
		check_admin_referer( self::PER_PAGE );
		$per_page = absint( $_GET['per_page'] ?? 20 );
		if ( in_array( $per_page, array( 10, 20, 50, 100 ), true ) ) {
			update_user_option( get_current_user_id(), 'edit_shop_order_per_page', $per_page );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=wc-orders' ) );
		exit;
	}

	/**
	 * The summary strip: orders and sales for the period, orders to ship and on hold.
	 */
	private function summary(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which period to show.
		$period = sanitize_key( wp_unslash( $_GET['sawc_period'] ?? 'today' ) );
		$period = in_array( $period, self::PERIODS, true ) ? $period : 'today';
		$out    = array(
			'period'    => $period,
			'toShip'    => (int) wc_orders_count( 'processing' ),
			'onHold'    => (int) wc_orders_count( 'on-hold' ),
			'sales'     => null,
			'orders'    => null,
			'salesWas'  => null,
			'ordersWas' => null,
		);
		if ( Stats::available() ) {
			$range            = OrderFormat::range( $period, time(), wp_timezone() );
			$now              = Stats::totals( $range['from'], $range['to'] );
			$was              = Stats::totals( $range['prev_from'], $range['prev_to'] );
			$out['sales']     = wc_price( $now['sales'], array( 'decimals' => $now['sales'] >= 10000 ? 0 : wc_get_price_decimals() ) );
			$out['orders']    = $now['orders'];
			$out['salesWas']  = OrderFormat::change( $now['sales'], $was['sales'] );
			$out['ordersWas'] = OrderFormat::change( $now['orders'], $was['orders'] );
		}
		return $out;
	}

	/**
	 * Script and stylesheet.
	 */
	public function enqueue(): void {
		$asset = Plugin::asset( 'order-list' );
		wp_enqueue_style( 'sawc-order-list', SAWC_URL . 'build/order-list.css', array(), $asset['version'] );
		wp_style_add_data( 'sawc-order-list', 'rtl', 'replace' );
		wp_enqueue_script( 'sawc-order-list', SAWC_URL . 'build/order-list.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'sawc-order-list', 'simplified-admin-for-woocommerce' );

		$per_page = (int) get_user_option( 'edit_shop_order_per_page' );
		$data     = array(
			'perPage'    => $per_page > 0 ? $per_page : 20,
			'perPageUrl' => add_query_arg(
				array(
					'action'   => self::PER_PAGE,
					'_wpnonce' => wp_create_nonce( self::PER_PAGE ),
				),
				admin_url( 'admin-post.php' )
			),
			'summary'    => $this->summary(),
		);
		wp_add_inline_script( 'sawc-order-list', 'window.sawcOrderList = ' . wp_json_encode( $data ) . ';', 'before' );
	}
}
