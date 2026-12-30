<?php
/**
 * The order screen (Figma screen 13).
 *
 * WooCommerce's own order form stays on the page and does all saving; the
 * script shows a summary of the order on top of it (items, payment, notes,
 * customer, addresses, status and attribution). Status and date are bound to
 * the form's own fields. Refunds, item editing and address editing open
 * WooCommerce's own boxes, so money, tax and stock logic stay WooCommerce's.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Orders;

use SimplifiedAdmin\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks for the order screen.
 */
final class OrderEditor {

	private const ACTION = 'sawc_toggle_order_screen';

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'toggle' ) );
		if ( ! Plugin::woocommerce_active() ) {
			return;
		}
		add_action( 'current_screen', array( $this, 'load' ) );
	}

	/**
	 * Whether this is the screen of an existing order, in either storage.
	 *
	 * @param \WP_Screen $screen Current screen.
	 */
	private static function is_order_screen( $screen ): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads which screen is open.
		if ( 'woocommerce_page_wc-orders' === $screen->id ) {
			return 'edit' === sanitize_key( wp_unslash( $_GET['action'] ?? '' ) ) && absint( $_GET['id'] ?? 0 ) > 0;
		}
		if ( 'shop_order' === $screen->id && 'post' === $screen->base ) {
			return absint( $_GET['post'] ?? 0 ) > 0;
		}
		// phpcs:enable
		return false;
	}

	/**
	 * The order on this screen.
	 *
	 * @return \WC_Order|null
	 */
	private static function order() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which order is open.
		$id    = absint( $_GET['id'] ?? ( $_GET['post'] ?? 0 ) );
		$order = $id ? wc_get_order( $id ) : null;
		return $order instanceof \WC_Order && ! $order instanceof \WC_Order_Refund ? $order : null;
	}

	/**
	 * Adds the hooks when an order screen opens.
	 *
	 * @param \WP_Screen $screen Current screen.
	 */
	public function load( $screen ): void {
		if ( ! $screen instanceof \WP_Screen || ! self::is_order_screen( $screen ) || ! self::order() ) {
			return;
		}
		if ( ! OrderList::wanted() ) {
			add_action( 'all_admin_notices', array( $this, 'print_switch_back' ) );
			return;
		}
		add_filter( 'admin_body_class', static fn( $classes ) => $classes . ' sawc-order-editor' );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * On WooCommerce's own order screen: the way back to the simplified one.
	 */
	public function print_switch_back(): void {
		// Only when the person chose WooCommerce's screens, not when a filter turned them off.
		if ( '1' !== get_user_meta( get_current_user_id(), OrderList::USER_META, true ) ) {
			return;
		}
		printf(
			'<p class="sawc-switch-editor"><a href="%s">%s</a></p>',
			esc_url( self::toggle_url() ),
			esc_html__( 'Use the simplified order screens', 'simplified-admin-for-woocommerce' )
		);
	}

	/**
	 * Switches the current user between the simplified and WooCommerce's order screens.
	 */
	public function toggle(): void {
		check_admin_referer( self::ACTION );
		$user_id = get_current_user_id();
		if ( '1' === get_user_meta( $user_id, OrderList::USER_META, true ) ) {
			delete_user_meta( $user_id, OrderList::USER_META );
		} else {
			update_user_meta( $user_id, OrderList::USER_META, '1' );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=wc-orders' ) );
		exit;
	}

	/**
	 * URL of the switch between the order screens.
	 */
	private static function toggle_url(): string {
		return add_query_arg(
			array(
				'action'   => self::ACTION,
				'_wpnonce' => wp_create_nonce( self::ACTION ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Loads the order screen.
	 */
	public function enqueue(): void {
		$order = self::order();
		if ( ! $order ) {
			return;
		}
		$asset = Plugin::asset( 'order' );
		wp_enqueue_style( 'sawc-order', SAWC_URL . 'build/order.css', array(), $asset['version'] );
		wp_style_add_data( 'sawc-order', 'rtl', 'replace' );
		wp_add_inline_style( 'sawc-order', self::print_menu_css() );
		wp_enqueue_script( 'sawc-order', SAWC_URL . 'build/order.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'sawc-order', 'simplified-admin-for-woocommerce' );
		wp_add_inline_script( 'sawc-order', 'window.sawcOrder = ' . wp_json_encode( $this->boot( $order ) ) . ';', 'before' );
		wp_add_inline_style( 'sawc-order', self::plugin_boxes_css() );
		wp_add_inline_script( 'sawc-order', self::plugin_boxes_script(), 'after' );
	}

	/**
	 * Boxes of WooCommerce and WordPress on the order screen. The summary shows
	 * what they hold, so they stay hidden with the rest of WooCommerce's form.
	 *
	 * @return string[]
	 */
	private static function own_boxes(): array {
		$boxes = array(
			'woocommerce-order-data',
			'woocommerce-order-items',
			'woocommerce-order-actions',
			'woocommerce-order-notes',
			'woocommerce-order-downloads',
			'woocommerce-order-source-data',
			'woocommerce-customer-history',
			'postcustom',
			'order_custom',
			'submitdiv',
			'slugdiv',
			'authordiv',
			'commentsdiv',
			'commentstatusdiv',
		);

		/**
		 * Filters the boxes on the order screen that stay hidden.
		 *
		 * Boxes from other plugins show under the summary, for example
		 * MyParcel's. Add a box ID here to keep it hidden.
		 *
		 * @param string[] $boxes Box IDs.
		 */
		return array_values( array_map( 'strval', (array) apply_filters( 'sawc_order_hidden_boxes', $boxes ) ) );
	}

	/**
	 * Shows the boxes other plugins add to the order screen (such as MyParcel's
	 * shipment box) under the summary.
	 *
	 * WooCommerce's form stays hidden, so its boxes are moved into a section
	 * after the form. Their fields get the form's ID in their form attribute,
	 * so they are still saved with the order.
	 */
	private static function plugin_boxes_script(): string {
		$data = array(
			'hidden' => self::own_boxes(),
			'title'  => __( 'From other plugins', 'simplified-admin-for-woocommerce' ),
		);
		return '(function(d){var c=' . wp_json_encode( $data ) . ';'
			. 'var stuff=d.getElementById("poststuff"),form=stuff&&stuff.closest("form");if(!form){return;}'
			. 'var boxes=[].filter.call(stuff.querySelectorAll(".postbox"),function(b){'
			. 'return b.id&&c.hidden.indexOf(b.id)<0&&!b.classList.contains("hide-if-js")&&!b.classList.contains("hidden")&&b.style.display!=="none";});'
			. 'if(!boxes.length){return;}'
			. 'if(!form.id){form.id="sawc-order-form";}'
			. 'var section=d.createElement("section"),title=d.createElement("h2"),grid=d.createElement("div");'
			. 'section.className="sawc-plugin-boxes";section.setAttribute("aria-labelledby","sawc-plugin-boxes-title");'
			. 'title.id="sawc-plugin-boxes-title";title.className="sawc-plugin-boxes__title";title.textContent=c.title;grid.className="sawc-plugin-boxes__grid";'
			. 'boxes.forEach(function(b){b.querySelectorAll("input,select,textarea,button").forEach(function(f){if(!f.hasAttribute("form")){f.setAttribute("form",form.id);}});'
			. 'b.classList.remove("closed");b.classList.add("sawc-plugin-box");grid.appendChild(b);});'
			. 'section.appendChild(title);section.appendChild(grid);form.after(section);d.body.classList.add("sawc-has-plugin-boxes");'
			. '})(document);';
	}

	/**
	 * Styles for the boxes of other plugins: cards like the summary's.
	 */
	private static function plugin_boxes_css(): string {
		$box = '.sawc-order-editor .sawc-plugin-box';
		return '.sawc-plugin-boxes{margin:0 0 24px}'
			. '.sawc-plugin-boxes__title{color:var(--sawc-text-secondary);font-size:13px;font-weight:600;margin:0 0 12px;padding:0}'
			. '.sawc-plugin-boxes__grid{display:grid;gap:20px;grid-template-columns:repeat(auto-fill,minmax(320px,1fr))}'
			. $box . '{background:var(--sawc-surface-card,#fff);border:1px solid var(--sawc-border,#dcdcde);border-radius:var(--sawc-radius-lg,12px);box-shadow:none;margin:0;min-width:0;overflow:hidden}'
			. $box . ' .postbox-header{border-bottom:1px solid var(--sawc-border,#dcdcde)}'
			. $box . ' .postbox-header .hndle{cursor:default;font-size:15px;font-weight:600;padding:14px 20px}'
			. $box . ' .handle-actions{display:none}'
			. $box . ' .inside{margin:0;padding:16px 20px}';
	}

	/**
	 * Styles for the Print menu: its items are links, the Order actions menu has buttons.
	 */
	private static function print_menu_css(): string {
		return '.sawc-omenu--print .sawc-omenu__list{min-width:180px}'
			. '.sawc-omenu__list a{border-radius:var(--sawc-radius-sm,4px);color:var(--sawc-text-primary);display:block;padding:8px 10px;text-align:start;text-decoration:none}'
			. '.sawc-order .sawc-omenu__list a{color:var(--sawc-text-primary)}'
			. '.sawc-omenu__list a:focus-visible,.sawc-omenu__list a:hover{background:var(--sawc-surface-subtle);outline:none}'
			. '.sawc-omenu__caret{border-left:4px solid transparent;border-right:4px solid transparent;border-top:5px solid currentcolor;display:inline-block;height:0;margin-inline-start:6px;width:0}';
	}

	/**
	 * Everything the summary shows.
	 *
	 * @param \WC_Order $order Order.
	 */
	private function boot( \WC_Order $order ): array {
		$created = $order->get_date_created();
		$status  = $order->get_status();
		$method  = $order->get_shipping_method();

		$statuses = array();
		foreach ( wc_get_order_statuses() as $key => $label ) {
			$statuses[] = array(
				'value' => $key,
				'label' => $label,
			);
		}

		return array(
			'id'          => $order->get_id(),
			'number'      => $order->get_order_number(),
			'status'      => 'wc-' . $status,
			'statusLabel' => wc_get_order_status_name( $status ),
			'statusTone'  => OrderFormat::tone( $status ),
			'statuses'    => $statuses,
			'payment'     => self::payment_state( $order ),
			'subtitle'    => self::subtitle( $order ),
			'created'     => $created ? array(
				'date' => $created->date_i18n( 'Y-m-d' ),
				'time' => $created->date_i18n( 'H:i' ),
			) : null,
			'shipping'    => array(
				'method' => $method,
				'toShip' => 'processing' === $status && $order->needs_shipping_address(),
			),
			'editable'    => $order->is_editable(),
			'items'       => self::items( $order ),
			'totals'      => self::totals( $order ),
			'paidBy'      => self::paid_by( $order ),
			'transaction' => $order->get_transaction_id(),
			'customer'    => self::customer( $order ),
			'addresses'   => self::addresses( $order ),
			'note'        => $order->get_customer_note(),
			'notes'       => self::notes( $order ),
			'attribution' => self::attribution( $order ),
			'printLinks'  => self::print_links( $order ),
			'listUrl'     => self::list_url(),
			'classicUrl'  => self::toggle_url(),
			'canRefund'   => ( $order->is_paid() || $order->get_date_paid() ) && $order->get_remaining_refund_amount() > 0 && current_user_can( 'edit_shop_orders' ),
			'noteNonce'   => wp_create_nonce( 'add-order-note' ),
			'now'         => self::short_date( time() ),
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
		);
	}

	/**
	 * Paid, Unpaid, Refunded or Partially refunded, with a tone.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function payment_state( \WC_Order $order ): array {
		if ( $order->has_status( 'refunded' ) ) {
			return array(
				'label' => __( 'Refunded', 'simplified-admin-for-woocommerce' ),
				'tone'  => 'neutral',
			);
		}
		if ( (float) $order->get_total_refunded() > 0 ) {
			return array(
				'label' => __( 'Partially refunded', 'simplified-admin-for-woocommerce' ),
				'tone'  => 'neutral',
			);
		}
		if ( $order->is_paid() || $order->get_date_paid() ) {
			return array(
				'label' => __( 'Paid', 'simplified-admin-for-woocommerce' ),
				'tone'  => 'neutral',
			);
		}
		return array(
			'label' => __( 'Unpaid', 'simplified-admin-for-woocommerce' ),
			'tone'  => 'warning',
		);
	}

	/**
	 * "11 Dec 2026 at 14:32 · from Instagram · paid via iDEAL".
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function subtitle( \WC_Order $order ): string {
		$parts   = array();
		$created = $order->get_date_created();
		if ( $created ) {
			/* translators: 1: date, 2: time. */
			$parts[] = sprintf( __( '%1$s at %2$s', 'simplified-admin-for-woocommerce' ), $created->date_i18n( 'j M Y' ), $created->date_i18n( get_option( 'time_format' ) ) );
		}
		if ( '' !== (string) $order->get_meta( '_wc_order_attribution_source_type' ) ) {
			/* translators: %s: where the order came from, for example Instagram. */
			$parts[] = sprintf( __( 'from %s', 'simplified-admin-for-woocommerce' ), OrderList::origin( $order ) );
		}
		$title = $order->get_payment_method_title();
		if ( '' !== $title && ( $order->is_paid() || $order->get_date_paid() ) ) {
			/* translators: %s: payment method, for example iDEAL. */
			$parts[] = sprintf( __( 'paid via %s', 'simplified-admin-for-woocommerce' ), $title );
		}
		return implode( ' · ', $parts );
	}

	/**
	 * The line items: photo, name, variation details, SKU, price and quantity.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function items( \WC_Order $order ): array {
		$inc_tax = 'incl' === get_option( 'woocommerce_tax_display_cart' );
		$args    = array( 'currency' => $order->get_currency() );
		$items   = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}
			$product = $item->get_product();
			$details = array();
			foreach ( $item->get_all_formatted_meta_data() as $meta ) {
				$details[] = wp_strip_all_tags( $meta->display_key ) . ': ' . trim( wp_strip_all_tags( $meta->display_value ) );
			}
			$image    = $product ? (int) $product->get_image_id() : 0;
			$parent   = $product ? ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) : 0;
			$refunded = (int) $order->get_qty_refunded_for_item( $item_id );
			$items[]  = array(
				'id'       => $item_id,
				'name'     => $item->get_name(),
				'url'      => $parent && current_user_can( 'edit_post', $parent ) ? get_edit_post_link( $parent, 'raw' ) : '',
				'image'    => $image ? (string) wp_get_attachment_image_url( $image, 'thumbnail' ) : '',
				'details'  => implode( ' · ', $details ),
				'sku'      => $product ? $product->get_sku() : '',
				'price'    => wc_price( $order->get_item_subtotal( $item, $inc_tax ), $args ),
				'qty'      => $item->get_quantity(),
				'refunded' => abs( $refunded ),
				'total'    => wc_price( $order->get_line_subtotal( $item, $inc_tax ), $args ),
			);
		}
		return $items;
	}

	/**
	 * Subtotal, discount, shipping, fees, tax, total and refunds, as
	 * WooCommerce formats them for the customer.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function totals( \WC_Order $order ): array {
		$rows = array();
		foreach ( $order->get_order_item_totals( get_option( 'woocommerce_tax_display_cart' ) ) as $key => $row ) {
			if ( 'payment_method' === $key ) {
				continue;
			}
			$rows[] = array(
				'key'   => (string) $key,
				'label' => rtrim( trim( wp_strip_all_tags( $row['label'] ) ), ':' ),
				'value' => wp_kses_post( $row['value'] ),
			);
		}
		$count = $order->get_item_count();
		foreach ( $rows as &$row ) {
			if ( 'cart_subtotal' === $row['key'] ) {
				/* translators: 1: "Subtotal", 2: number of items. */
				$row['label'] = sprintf( _n( '%1$s · %2$d item', '%1$s · %2$d items', $count, 'simplified-admin-for-woocommerce' ), $row['label'], $count );
			}
		}
		unset( $row );
		return $rows;
	}

	/**
	 * "Paid by customer · iDEAL" with the amount, or null before payment.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function paid_by( \WC_Order $order ): ?array {
		if ( ! $order->is_paid() && ! $order->get_date_paid() ) {
			return null;
		}
		return array(
			'method' => $order->get_payment_method_title(),
			'amount' => wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ),
		);
	}

	/**
	 * Name, link, number of orders, customer since, email and phone.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function customer( \WC_Order $order ): array {
		$user_id = $order->get_customer_id();
		$user    = $user_id ? get_userdata( $user_id ) : false;
		$meta    = '';
		if ( $user ) {
			$count = (int) wc_get_customer_order_count( $user_id );
			$meta  = sprintf(
				/* translators: 1: number of orders, 2: year. */
				_n( '%1$d order · customer since %2$s', '%1$d orders · customer since %2$s', $count, 'simplified-admin-for-woocommerce' ),
				$count,
				wp_date( 'Y', strtotime( $user->user_registered ) )
			);
		} else {
			$meta = __( 'Guest', 'simplified-admin-for-woocommerce' );
		}
		return array(
			'name'  => OrderList::customer_name( $order ),
			'url'   => $user && current_user_can( 'edit_user', $user_id ) ? get_edit_user_link( $user_id ) : '',
			'meta'  => $meta,
			'email' => $order->get_billing_email(),
			'phone' => $order->get_billing_phone(),
		);
	}

	/**
	 * Shipping and billing address as lines, and whether they are the same.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function addresses( \WC_Order $order ): array {
		$lines    = static fn( string $html ) => array_values( array_filter( array_map( 'trim', explode( "\n", wp_strip_all_tags( str_ireplace( array( '<br/>', '<br />', '<br>' ), "\n", $html ) ) ) ) ) );
		$shipping = $order->has_shipping_address() ? $lines( $order->get_formatted_shipping_address() ) : array();
		$billing  = $lines( $order->get_formatted_billing_address() );
		return array(
			'shipping' => $shipping,
			'billing'  => $billing,
			'same'     => array() !== $shipping && $shipping === $billing,
		);
	}

	/**
	 * The order notes, newest first.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function notes( \WC_Order $order ): array {
		$notes = array();
		foreach ( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) as $note ) {
			$notes[] = self::note( $note );
		}
		return $notes;
	}

	/**
	 * One note for the timeline.
	 *
	 * @param \stdClass $note Note from wc_get_order_notes().
	 */
	private static function note( $note ): array {
		if ( $note->customer_note ) {
			$type  = 'customer';
			$label = __( 'Note to customer', 'simplified-admin-for-woocommerce' );
		} elseif ( 'system' === $note->added_by ) {
			$type  = 'system';
			$label = __( 'System', 'simplified-admin-for-woocommerce' );
		} else {
			$type  = 'private';
			$label = __( 'Private note', 'simplified-admin-for-woocommerce' );
		}
		if ( 'system' !== $note->added_by ) {
			/* translators: %s: name of the person who added the note. */
			$label .= ' · ' . sprintf( __( 'by %s', 'simplified-admin-for-woocommerce' ), $note->added_by );
		}
		return array(
			'id'      => (int) $note->id,
			'type'    => $type,
			'content' => wp_kses_post( wpautop( make_clickable( wc_wptexturize_order_note( $note->content ) ) ) ),
			'date'    => $note->date_created ? self::short_date( $note->date_created->getTimestamp() ) : '',
			'meta'    => $label,
		);
	}

	/**
	 * "11 Dec, 14:32" in the site's time format.
	 *
	 * @param int $timestamp Moment.
	 */
	private static function short_date( int $timestamp ): string {
		return wp_date( 'j M', $timestamp ) . ', ' . wp_date( get_option( 'time_format' ), $timestamp );
	}

	/**
	 * Origin, source type, device type and session page views.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function attribution( \WC_Order $order ): array {
		$type = (string) $order->get_meta( '_wc_order_attribution_source_type' );
		if ( '' === $type ) {
			return array();
		}
		$types  = array(
			'utm'        => __( 'UTM', 'simplified-admin-for-woocommerce' ),
			'organic'    => __( 'Organic', 'simplified-admin-for-woocommerce' ),
			'referral'   => __( 'Referral', 'simplified-admin-for-woocommerce' ),
			'typein'     => __( 'Direct', 'simplified-admin-for-woocommerce' ),
			'admin'      => __( 'Web admin', 'simplified-admin-for-woocommerce' ),
			'mobile_app' => __( 'Mobile app', 'simplified-admin-for-woocommerce' ),
			'pos'        => __( 'Point of Sale', 'simplified-admin-for-woocommerce' ),
		);
		$rows   = array(
			array(
				'label' => __( 'Origin', 'simplified-admin-for-woocommerce' ),
				'value' => OrderList::origin( $order ),
			),
			array(
				'label' => __( 'Source type', 'simplified-admin-for-woocommerce' ),
				'value' => $types[ $type ] ?? ucfirst( $type ),
			),
		);
		$device = (string) $order->get_meta( '_wc_order_attribution_device_type' );
		if ( '' !== $device ) {
			$rows[] = array(
				'label' => __( 'Device type', 'simplified-admin-for-woocommerce' ),
				'value' => ucfirst( $device ),
			);
		}
		$pages = (string) $order->get_meta( '_wc_order_attribution_session_pages' );
		if ( '' !== $pages ) {
			$rows[] = array(
				'label' => __( 'Session page views', 'simplified-admin-for-woocommerce' ),
				'value' => $pages,
			);
		}
		return $rows;
	}

	/**
	 * The documents the Print menu offers: the invoice and the packing slip,
	 * from a PDF plugin. One document shows as a single button, none hides it.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<int, array{type: string, label: string, url: string}>
	 */
	private static function print_links( \WC_Order $order ): array {
		$labels = array(
			'invoice'      => __( 'Invoice', 'simplified-admin-for-woocommerce' ),
			'packing-slip' => __( 'Packing slip', 'simplified-admin-for-woocommerce' ),
		);
		$urls   = array();

		// PDF Invoices & Packing Slips for WooCommerce.
		if ( function_exists( 'WPO_WCPDF' ) ) {
			$wcpdf = WPO_WCPDF();
			if ( isset( $wcpdf->endpoint ) && is_object( $wcpdf->endpoint ) && method_exists( $wcpdf->endpoint, 'get_document_link' ) ) {
				foreach ( array_keys( $labels ) as $type ) {
					if ( ! self::wcpdf_document_enabled( $type, $order ) ) {
						continue;
					}
					// The link comes escaped for HTML.
					$urls[ $type ] = html_entity_decode( (string) $wcpdf->endpoint->get_document_link( $order, $type ), ENT_QUOTES );
				}
			}
		}

		/**
		 * Filters the packing slip link of the Print menu. Empty removes it.
		 *
		 * Kept from the single Print button, which printed the packing slip.
		 *
		 * @param string    $url   URL of a printable document.
		 * @param \WC_Order $order Order.
		 */
		$urls['packing-slip'] = (string) apply_filters( 'sawc_order_print_url', $urls['packing-slip'] ?? '', $order );

		$links = array();
		foreach ( $labels as $type => $label ) {
			if ( ! empty( $urls[ $type ] ) ) {
				$links[] = array(
					'type'  => $type,
					'label' => $label,
					'url'   => $urls[ $type ],
				);
			}
		}

		/**
		 * Filters the documents of the Print menu on the order screen.
		 *
		 * @param array     $links Documents, each with a type, a label and a url.
		 * @param \WC_Order $order Order.
		 */
		$links = apply_filters( 'sawc_order_print_links', $links, $order );

		$out = array();
		foreach ( (array) $links as $link ) {
			if ( is_array( $link ) && ! empty( $link['url'] ) && ! empty( $link['label'] ) ) {
				$out[] = array(
					'type'  => (string) ( $link['type'] ?? sanitize_title( (string) $link['label'] ) ),
					'label' => (string) $link['label'],
					'url'   => esc_url_raw( (string) $link['url'] ),
				);
			}
		}
		return $out;
	}

	/**
	 * Whether PDF Invoices & Packing Slips has a document type turned on.
	 *
	 * @param string    $type  Document type, "invoice" or "packing-slip".
	 * @param \WC_Order $order Order.
	 */
	private static function wcpdf_document_enabled( string $type, \WC_Order $order ): bool {
		if ( ! function_exists( 'wcpdf_get_document' ) ) {
			return true;
		}
		$document = wcpdf_get_document( $type, $order );
		if ( ! $document ) {
			return false;
		}
		return ! method_exists( $document, 'is_enabled' ) || $document->is_enabled();
	}

	/**
	 * The Orders list, in the storage in use.
	 */
	private static function list_url(): string {
		return function_exists( 'wc_get_container' ) && class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
			? admin_url( 'admin.php?page=wc-orders' )
			: admin_url( 'edit.php?post_type=shop_order' );
	}
}
