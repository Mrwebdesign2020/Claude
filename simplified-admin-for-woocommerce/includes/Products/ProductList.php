<?php
/**
 * The Products list (Figma screen 11).
 *
 * It stays the standard WordPress list table with Quick Edit and bulk actions.
 * The plugin changes the columns, adds stock views and saved views, and the
 * stylesheet and script restyle it and add editing a price or stock in place.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Products;

use SimplifiedAdmin\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks for edit.php?post_type=product.
 */
final class ProductList {

	/** User meta with the views a user saved: [ { name, query } ]. */
	public const VIEWS_META = 'sawc_product_views';

	private const SAVE_VIEW   = 'sawc_save_product_view';
	private const DELETE_VIEW = 'sawc_delete_product_view';
	private const PER_PAGE    = 'sawc_product_per_page';

	/** Query arguments a saved view keeps. */
	private const VIEW_ARGS = array( 'post_status', 'product_cat', 'product_type', 'stock_status', 'sawc_stock', 's', 'orderby', 'order', 'featured' );

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::SAVE_VIEW, array( $this, 'save_view' ) );
		add_action( 'admin_post_' . self::DELETE_VIEW, array( $this, 'delete_view' ) );
		add_action( 'admin_post_' . self::PER_PAGE, array( $this, 'set_per_page' ) );

		if ( ! Plugin::woocommerce_active() ) {
			return;
		}
		add_action( 'load-edit.php', array( $this, 'load' ) );
	}

	/**
	 * Whether the current user gets the simplified list (the same switch as the product editor).
	 */
	public static function wanted(): bool {
		$wanted = '1' !== get_user_meta( get_current_user_id(), ProductEditor::USER_META, true );

		/**
		 * Filters whether the Products list is restyled.
		 *
		 * @param bool $wanted Whether the simplified list is on for the current user.
		 */
		return (bool) apply_filters( 'sawc_product_list_active', $wanted );
	}

	/**
	 * Runs when edit.php loads; only acts on the Products list.
	 */
	public function load(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-product' !== $screen->id || ! self::wanted() ) {
			return;
		}
		add_filter( 'admin_body_class', static fn( $classes ) => $classes . ' sawc-product-list' );
		add_filter( 'manage_product_posts_columns', array( $this, 'columns' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_column' ), 20, 2 );
		add_filter( 'views_edit-product', array( $this, 'views' ), 20 );
		add_filter( 'request', array( $this, 'request' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		// The Status column already says Published or Draft; the date only needs the day.
		add_filter( 'post_date_column_status', array( $this, 'date_status' ), 20, 2 );
		add_filter( 'post_date_column_time', array( $this, 'date_time' ), 20, 2 );
	}

	/**
	 * Drops "Published" from the date column, except "Last Modified" for drafts.
	 *
	 * @param string   $status Status text WordPress shows above the date.
	 * @param \WP_Post $post   The product.
	 * @return string
	 */
	public function date_status( $status, $post ): string {
		return 'publish' === $post->post_status || 'future' === $post->post_status ? '' : (string) $status;
	}

	/**
	 * Shows the date as "12 Nov 2026", without the time.
	 *
	 * @param string   $time Date WordPress shows.
	 * @param \WP_Post $post The product.
	 * @return string
	 */
	public function date_time( $time, $post ): string {
		$date = 'publish' === $post->post_status || 'future' === $post->post_status
			? get_post_datetime( $post )
			: get_post_datetime( $post, 'modified' );
		return $date ? wp_date( 'j M Y', $date->getTimestamp() ) : (string) $time;
	}

	/**
	 * Name (with photo), Status, Stock, Price, Categories, Date. Columns from other plugins stay.
	 *
	 * @param array $columns Columns from WooCommerce.
	 */
	public function columns( $columns ) {
		$ours  = array(
			'cb'          => $columns['cb'] ?? '<input type="checkbox" />',
			'thumb'       => '<span class="screen-reader-text">' . esc_html__( 'Image', 'simplified-admin-for-woocommerce' ) . '</span>',
			'name'        => __( 'Name', 'simplified-admin-for-woocommerce' ),
			'sawc_status' => __( 'Status', 'simplified-admin-for-woocommerce' ),
			'sawc_stock'  => __( 'Stock', 'simplified-admin-for-woocommerce' ),
			'price'       => __( 'Price', 'simplified-admin-for-woocommerce' ),
			'product_cat' => __( 'Categories', 'simplified-admin-for-woocommerce' ),
		);
		$known = array( 'cb', 'thumb', 'name', 'sku', 'global_unique_id', 'is_in_stock', 'price', 'product_cat', 'product_tag', 'featured', 'date', 'cogs_value' );
		foreach ( $columns as $key => $label ) {
			if ( ! in_array( $key, $known, true ) ) {
				$ours[ $key ] = $label;
			}
		}
		if ( isset( $columns['cogs_value'] ) ) {
			$ours['cogs_value'] = $columns['cogs_value'];
		}
		$ours['date'] = __( 'Date', 'simplified-admin-for-woocommerce' );
		return $ours;
	}

	/**
	 * Prints our columns, and the type line under the product name.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product ID.
	 */
	public function render_column( $column, $post_id ): void {
		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		switch ( $column ) {
			case 'name':
				$this->render_type_line( $product );
				break;
			case 'sawc_status':
				echo self::status_badge( get_post_status( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built.
				break;
			case 'sawc_stock':
				echo '<div class="sawc-stock-cell">' . self::stock_markup( $product ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built.
				break;
		}
	}

	/**
	 * "Variable product · 12 variations", "Simple product · SOCK-3PK" or "Simple product · Virtual",
	 * plus the values the inline editor needs.
	 *
	 * @param \WC_Product $product Product.
	 */
	private function render_type_line( \WC_Product $product ): void {
		$parts = array();
		if ( $product->is_type( 'variable' ) ) {
			$parts[] = __( 'Variable product', 'simplified-admin-for-woocommerce' );
			$count   = count( $product->get_children() );
			/* translators: %d: number of variations. */
			$parts[] = sprintf( _n( '%d variation', '%d variations', $count, 'simplified-admin-for-woocommerce' ), $count );
		} else {
			$types   = wc_get_product_types();
			$parts[] = $types[ $product->get_type() ] ?? ucfirst( $product->get_type() );
			if ( $product->get_sku() ) {
				$parts[] = $product->get_sku();
			} elseif ( $product->is_virtual() ) {
				$parts[] = __( 'Virtual', 'simplified-admin-for-woocommerce' );
			}
		}

		printf(
			'<div class="sawc-type-line">%1$s</div><span class="sawc-row-data" hidden data-type="%2$s" data-price="%3$s" data-stock="%4$s" data-featured="%5$s"></span>',
			esc_html( implode( ' · ', $parts ) ),
			esc_attr( $product->get_type() ),
			esc_attr( $product->is_type( 'simple' ) ? (string) $product->get_regular_price( 'edit' ) : '' ),
			esc_attr( $product->is_type( 'simple' ) && $product->get_manage_stock() ? (string) $product->get_stock_quantity() : '' ),
			$product->get_featured() ? '1' : ''
		);
	}

	/**
	 * A coloured status badge.
	 *
	 * @param string|false $status Post status.
	 */
	public static function status_badge( $status ): string {
		$map  = array(
			'publish' => array( __( 'Published', 'simplified-admin-for-woocommerce' ), 'success' ),
			'future'  => array( __( 'Scheduled', 'simplified-admin-for-woocommerce' ), 'brand' ),
			'draft'   => array( __( 'Draft', 'simplified-admin-for-woocommerce' ), 'neutral' ),
			'pending' => array( __( 'Pending review', 'simplified-admin-for-woocommerce' ), 'warning' ),
			'private' => array( __( 'Private', 'simplified-admin-for-woocommerce' ), 'neutral' ),
			'trash'   => array( __( 'In the trash', 'simplified-admin-for-woocommerce' ), 'neutral' ),
		);
		$item = $map[ (string) $status ] ?? array( (string) $status, 'neutral' );
		return sprintf( '<span class="sawc-status sawc-status--%1$s">%2$s</span>', esc_attr( $item[1] ), esc_html( $item[0] ) );
	}

	/**
	 * The stock column: a coloured status and, when something needs attention, a second line.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function stock_markup( \WC_Product $product ): string {
		$summary = StockSummary::summarize( self::stock_data( $product ) );

		$label = array(
			'in_stock'     => static fn( $n ) => sprintf(
				/* translators: %s: stock quantity. */
				__( '%s in stock', 'simplified-admin-for-woocommerce' ),
				number_format_i18n( $n )
			),
			'low_stock'    => static fn() => __( 'Low stock', 'simplified-admin-for-woocommerce' ),
			'out_of_stock' => static fn() => __( 'Out of stock', 'simplified-admin-for-woocommerce' ),
			'on_backorder' => static fn() => __( 'On backorder', 'simplified-admin-for-woocommerce' ),
			'not_tracked'  => static fn() => __( 'Not tracked', 'simplified-admin-for-woocommerce' ),
		);
		$low   = wc_get_low_stock_amount( $product );
		$note  = array(
			/* translators: %s: stock quantity. */
			'left'           => static fn( $n ) => sprintf( _n( '%s left', '%s left', $n, 'simplified-admin-for-woocommerce' ), number_format_i18n( $n ) ),
			/* translators: %s: number of variations. */
			'variations_out' => static fn( $n ) => sprintf( _n( '%s variation out of stock', '%s variations out of stock', $n, 'simplified-admin-for-woocommerce' ), number_format_i18n( $n ) ),
			'variations_low' => static fn( $n ) => sprintf(
				/* translators: 1: number of variations, 2: stock quantity. */
				_n( '%1$s variation below %2$s', '%1$s variations below %2$s', $n, 'simplified-admin-for-woocommerce' ),
				number_format_i18n( $n ),
				number_format_i18n( $low + 1 )
			),
		);

		[ $code, $number ] = $summary['label'];
		$html              = sprintf(
			'<span class="sawc-stock sawc-stock--%1$s">%2$s</span>',
			esc_attr( $summary['tone'] ),
			esc_html( isset( $label[ $code ] ) ? $label[ $code ]( $number ) : $code )
		);
		if ( $summary['note'] && isset( $note[ $summary['note'][0] ] ) ) {
			$html .= sprintf(
				'<span class="sawc-stock-note sawc-stock-note--%1$s">%2$s</span>',
				esc_attr( $summary['note'][2] ),
				esc_html( $note[ $summary['note'][0] ]( $summary['note'][1] ) )
			);
		}
		return $html;
	}

	/**
	 * Stock data in the shape StockSummary expects.
	 *
	 * @param \WC_Product $product Product.
	 */
	private static function stock_data( \WC_Product $product ): array {
		$data = array(
			'type'   => $product->is_type( 'variable' ) ? 'variable' : 'simple',
			'manage' => $product->get_manage_stock(),
			'stock'  => $product->get_manage_stock() ? $product->get_stock_quantity() : null,
			'status' => $product->get_stock_status(),
			'low'    => wc_get_low_stock_amount( $product ),
		);
		if ( $product->is_type( 'variable' ) ) {
			$data['variations'] = array();
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( ! $variation || 'publish' !== $variation->get_status() ) {
					continue;
				}
				$manage               = true === $variation->get_manage_stock( 'edit' );
				$data['variations'][] = array(
					'manage' => $manage || 'parent' === $variation->get_manage_stock(),
					'stock'  => $variation->get_stock_quantity(),
					'status' => $variation->get_stock_status(),
				);
			}
		}
		return $data;
	}

	/**
	 * Adds Low stock, Out of stock and the user's saved views to All, Published, Drafts and Trash.
	 *
	 * @param array $views View links.
	 */
	public function views( $views ) {
		$base    = admin_url( 'edit.php?post_type=product' );
		$current = $this->current_view_key();

		$extra = array(
			'sawc_low' => array( __( 'Low stock', 'simplified-admin-for-woocommerce' ), add_query_arg( 'sawc_stock', 'low', $base ), count( self::low_stock_ids() ) ),
			'sawc_out' => array( __( 'Out of stock', 'simplified-admin-for-woocommerce' ), add_query_arg( 'stock_status', 'outofstock', $base ), self::out_of_stock_count() ),
		);
		foreach ( $extra as $key => [ $label, $url, $count ] ) {
			$views[ $key ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( $url ),
				$current === $key ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $count ) )
			);
		}

		foreach ( self::saved_views() as $index => $view ) {
			$url           = add_query_arg( array_merge( $view['query'], array( 'sawc_view' => $index ) ), $base );
			$delete        = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::DELETE_VIEW . '&view=' . $index ), self::DELETE_VIEW );
			$key           = 'sawc_saved_' . $index;
			$views[ $key ] = sprintf(
				'<a href="%1$s"%2$s>%3$s</a><a class="sawc-view-delete" href="%4$s" aria-label="%5$s">×</a>',
				esc_url( $url ),
				$current === $key ? ' class="current" aria-current="page"' : '',
				esc_html( $view['name'] ),
				esc_url( $delete ),
				/* translators: %s: view name. */
				esc_attr( sprintf( __( 'Delete the view “%s”', 'simplified-admin-for-woocommerce' ), $view['name'] ) )
			);
		}

		// WooCommerce's "Sorting" link opens drag-and-drop ordering; keep it last.
		if ( isset( $views['byorder'] ) ) {
			$sorting = $views['byorder'];
			unset( $views['byorder'] );
			$views['byorder'] = $sorting;
		}

		// When one of our views is open, it is the highlighted one, not "All" or "Published".
		if ( '' !== $current ) {
			foreach ( $views as $key => $link ) {
				if ( $key !== $current ) {
					$views[ $key ] = str_replace( array( ' class="current" aria-current="page"', 'class="current"' ), '', $link );
				}
			}
		}
		return $views;
	}

	/**
	 * Which of our views is open.
	 */
	private function current_view_key(): string {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reading list filters.
		if ( isset( $_GET['sawc_view'] ) ) {
			return 'sawc_saved_' . absint( $_GET['sawc_view'] );
		}
		if ( isset( $_GET['sawc_stock'] ) && 'low' === $_GET['sawc_stock'] ) {
			return 'sawc_low';
		}
		if ( isset( $_GET['stock_status'] ) && 'outofstock' === $_GET['stock_status'] && empty( $_GET['product_cat'] ) && empty( $_GET['product_type'] ) ) {
			return 'sawc_out';
		}
		// phpcs:enable
		return '';
	}

	/**
	 * Applies the Low stock view.
	 *
	 * @param array $query_vars Main query vars.
	 */
	public function request( $query_vars ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading list filters.
		if ( isset( $_GET['sawc_stock'] ) && 'low' === $_GET['sawc_stock'] ) {
			$ids                    = self::low_stock_ids();
			$query_vars['post__in'] = $ids ? $ids : array( 0 );
		}
		return $query_vars;
	}

	/**
	 * Products (or their parents) with tracked stock at or below their low stock threshold, but not out of stock.
	 *
	 * @return int[]
	 */
	public static function low_stock_ids(): array {
		static $ids = null;
		if ( null !== $ids ) {
			return $ids;
		}
		global $wpdb;
		$default = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WooCommerce's lookup table has no API for this; counted once per page.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_parent, l.stock_quantity, COALESCE( NULLIF( own.meta_value, '' ), NULLIF( parent_low.meta_value, '' ), %d ) AS low
				FROM {$wpdb->wc_product_meta_lookup} l
				INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id
				LEFT JOIN {$wpdb->postmeta} own ON own.post_id = p.ID AND own.meta_key = '_low_stock_amount'
				LEFT JOIN {$wpdb->postmeta} parent_low ON parent_low.post_id = p.post_parent AND parent_low.meta_key = '_low_stock_amount'
				WHERE l.stock_quantity IS NOT NULL AND l.stock_status = 'instock'
				AND p.post_type IN ( 'product', 'product_variation' ) AND p.post_status IN ( 'publish', 'private', 'draft', 'future', 'pending' )",
				$default
			)
		);
		$ids  = array();
		foreach ( (array) $rows as $row ) {
			if ( (float) $row->stock_quantity <= (float) $row->low ) {
				$ids[] = (int) ( $row->post_parent ? $row->post_parent : $row->ID );
			}
		}
		$ids = array_values( array_unique( $ids ) );
		return $ids;
	}

	/**
	 * Number of products that are out of stock.
	 */
	private static function out_of_stock_count(): int {
		return count(
			wc_get_products(
				array(
					'status'       => array( 'publish', 'private', 'draft', 'future', 'pending' ),
					'stock_status' => 'outofstock',
					'limit'        => -1,
					'return'       => 'ids',
				)
			)
		);
	}

	/**
	 * The current user's saved views.
	 *
	 * @return array<int, array{name: string, query: array}>
	 */
	public static function saved_views(): array {
		$views = get_user_meta( get_current_user_id(), self::VIEWS_META, true );
		$clean = array();
		foreach ( is_array( $views ) ? $views : array() as $view ) {
			if ( is_array( $view ) && ! empty( $view['name'] ) && isset( $view['query'] ) && is_array( $view['query'] ) ) {
				$clean[] = array(
					'name'  => (string) $view['name'],
					'query' => $view['query'],
				);
			}
		}
		return $clean;
	}

	/**
	 * Saves the current filters as a named view.
	 */
	public function save_view(): void {
		check_admin_referer( self::SAVE_VIEW );
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$query = array();
		if ( isset( $_POST['query'] ) ) {
			wp_parse_str( (string) wp_unslash( $_POST['query'] ), $parsed ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each kept value is sanitized below.
			foreach ( self::VIEW_ARGS as $arg ) {
				if ( isset( $parsed[ $arg ] ) && is_string( $parsed[ $arg ] ) && '' !== $parsed[ $arg ] ) {
					$query[ $arg ] = sanitize_text_field( $parsed[ $arg ] );
				}
			}
		}
		$views = self::saved_views();
		if ( '' !== $name && current_user_can( 'edit_products' ) ) {
			$views[] = array(
				'name'  => mb_substr( $name, 0, 40 ),
				'query' => $query,
			);
			update_user_meta( get_current_user_id(), self::VIEWS_META, array_slice( $views, -10 ) );
			$index = count( array_slice( $views, -10 ) ) - 1;
			wp_safe_redirect( add_query_arg( array_merge( $query, array( 'sawc_view' => $index ) ), admin_url( 'edit.php?post_type=product' ) ) );
			exit;
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=product' ) );
		exit;
	}

	/**
	 * Deletes a saved view.
	 */
	public function delete_view(): void {
		check_admin_referer( self::DELETE_VIEW );
		$index = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : -1;
		$views = self::saved_views();
		if ( isset( $views[ $index ] ) ) {
			array_splice( $views, $index, 1 );
			update_user_meta( get_current_user_id(), self::VIEWS_META, $views );
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=product' ) );
		exit;
	}

	/**
	 * Saves "Rows per page" (the same user option as Screen Options).
	 */
	public function set_per_page(): void {
		check_admin_referer( self::PER_PAGE );
		$per_page = isset( $_GET['per_page'] ) ? absint( $_GET['per_page'] ) : 20;
		if ( in_array( $per_page, array( 10, 20, 50, 100 ), true ) ) {
			update_user_option( get_current_user_id(), 'edit_product_per_page', $per_page );
		}
		$back = wp_get_referer() ? remove_query_arg( 'paged', wp_get_referer() ) : admin_url( 'edit.php?post_type=product' );
		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * Loads the list stylesheet and script.
	 */
	public function enqueue(): void {
		global $wp_query;
		$asset = Plugin::asset( 'product-list' );
		wp_enqueue_style( 'sawc-product-list', SAWC_URL . 'build/product-list.css', array(), $asset['version'] );
		wp_style_add_data( 'sawc-product-list', 'rtl', 'replace' );
		wp_enqueue_script( 'sawc-product-list', SAWC_URL . 'build/product-list.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'sawc-product-list', 'simplified-admin-for-woocommerce' );

		$per_page = (int) get_user_option( 'edit_product_per_page' );
		$found    = $wp_query instanceof \WP_Query ? (int) $wp_query->found_posts : 0;
		$shown    = $wp_query instanceof \WP_Query ? count( $wp_query->posts ) : 0;
		$paged    = $wp_query instanceof \WP_Query ? max( 1, (int) $wp_query->get( 'paged' ) ) : 1;
		$data     = array(
			'perPage'        => $per_page > 0 ? $per_page : 20,
			'total'          => $found,
			'shown'          => $shown,
			'page'           => $paged,
			'perPageUrl'     => add_query_arg(
				array(
					'action'   => self::PER_PAGE,
					'_wpnonce' => wp_create_nonce( self::PER_PAGE ),
				),
				admin_url( 'admin-post.php' )
			),
			'saveViewUrl'    => admin_url( 'admin-post.php' ),
			'saveViewNonce'  => wp_create_nonce( self::SAVE_VIEW ),
			'saveViewAction' => self::SAVE_VIEW,
			'currency'       => array(
				'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES ),
				'decimal'  => wc_get_price_decimal_separator(),
				'thousand' => wc_get_price_thousand_separator(),
				'decimals' => wc_get_price_decimals(),
				'position' => (string) get_option( 'woocommerce_currency_pos', 'left' ),
			),
		);
		wp_add_inline_script( 'sawc-product-list', 'window.sawcProductList = ' . wp_json_encode( $data ) . ';', 'before' );
	}
}
