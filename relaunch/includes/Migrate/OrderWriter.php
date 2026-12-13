<?php
namespace Relaunch\Migrate;

defined( 'ABSPATH' ) || exit;

/**
 * Writes customers and orders. Orders keep their historical totals exactly: nothing is
 * recalculated, no stock moves, no coupon usage changes, no emails, no payment calls.
 */
class OrderWriter {

	/** @var string */
	private $run_id;
	/** @var array old tax rate id => new rate id (or the old id when the new store has no match) */
	private $tax_rates;
	public $log    = array();
	public $counts = array();

	public function __construct( $run_id, array &$tax_rates ) {
		$this->run_id    = $run_id;
		$this->tax_rates = &$tax_rates;
	}

	private function count( $type, $what ) {
		$this->counts[ $type ][ $what ] = ( $this->counts[ $type ][ $what ] ?? 0 ) + 1;
	}

	private function log( $type, $msg ) {
		$this->log[] = array( $type, $msg );
	}

	// ---------- Customers ----------

	/**
	 * Creates the customer account, or links to an account with the same email. An existing
	 * account on the new store is never changed.
	 *
	 * @param array $c Old customer from wc/v3/customers.
	 * @return int new user id, 0 when it failed.
	 */
	public function customer( array $c ) {
		$known = IdMap::get( 'customer', $c['id'] );
		if ( $known && get_userdata( $known ) ) {
			$this->update_customer( $known, $c );
			$this->count( 'customer', 'updated' );
			return $known;
		}
		$email = sanitize_email( $c['email'] );
		if ( ! is_email( $email ) ) {
			$this->log( 'customer_failed', sprintf( '#%d: no valid email', $c['id'] ) );
			return 0;
		}
		$existing = email_exists( $email );
		if ( $existing ) {
			IdMap::set( $this->run_id, 'customer', $c['id'], (int) $existing, false );
			$this->count( 'customer', 'matched' );
			return (int) $existing;
		}
		$login = sanitize_user( $c['username'] ?: strstr( $email, '@', true ), true );
		if ( '' === $login || username_exists( $login ) ) {
			$login = $this->free_login( $login ?: 'klant' );
		}
		// Passwords come with the source agent in 1.0. Until then: a random one, and the
		// customer uses "lost password" on the new store.
		$role = in_array( $c['role'], array( 'customer', 'subscriber' ), true ) ? $c['role'] : 'customer';
		if ( $role !== $c['role'] ) {
			$this->log( 'role_changed', sprintf( '%s was "%s" on the old store, became customer', $email, $c['role'] ) );
		}
		$id = wp_insert_user(
			array(
				'user_login'      => $login,
				'user_email'      => $email,
				'user_pass'       => wp_generate_password( 24 ),
				'first_name'      => $c['first_name'],
				'last_name'       => $c['last_name'],
				'display_name'    => trim( $c['first_name'] . ' ' . $c['last_name'] ) ?: $login,
				'role'            => $role,
				'user_registered' => ! empty( $c['date_created_gmt'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $c['date_created_gmt'] . ' UTC' ) ) : current_time( 'mysql', true ),
			)
		);
		if ( is_wp_error( $id ) ) {
			$this->log( 'customer_failed', sprintf( '%s: %s', $email, $id->get_error_message() ) );
			return 0;
		}
		IdMap::set( $this->run_id, 'customer', $c['id'], $id, true );
		update_user_meta( $id, '_relaunch_run', $this->run_id );
		update_user_meta( $id, '_relaunch_old_id', (int) $c['id'] );
		$this->update_customer( $id, $c );
		$this->count( 'customer', 'created' );
		return $id;
	}

	private function update_customer( $id, array $c ) {
		if ( ! get_user_meta( $id, '_relaunch_run', true ) ) {
			return; // not ours: leave it alone
		}
		$customer = new \WC_Customer( $id );
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			foreach ( (array) ( $c[ $type ] ?? array() ) as $k => $v ) {
				$setter = "set_{$type}_{$k}";
				if ( is_callable( array( $customer, $setter ) ) ) {
					$customer->$setter( $v );
				}
			}
		}
		$customer->set_is_paying_customer( ! empty( $c['is_paying_customer'] ) );
		$customer->save();
	}

	private function free_login( $base ) {
		$base = sanitize_user( $base, true ) ?: 'klant';
		$n    = 2;
		while ( username_exists( "$base$n" ) ) {
			$n++;
		}
		return "$base$n";
	}

	// ---------- Orders ----------

	/**
	 * @param array $o       Old order from wc/v3/orders.
	 * @param array $notes   Its notes (wc/v3/orders/{id}/notes).
	 * @param array $refunds Its refunds in full (wc/v3/orders/{id}/refunds).
	 * @return int new order id, 0 when it failed.
	 */
	public function order( array $o, array $notes, array $refunds ) {
		$new_id  = IdMap::get( 'order', $o['id'] );
		$order   = $new_id ? wc_get_order( $new_id ) : null;
		$created = ! $order;
		if ( $created ) {
			$order = new \WC_Order();
		} else {
			$order->remove_order_items(); // a rerun rebuilds the lines from the old store
		}

		$customer_id = $o['customer_id'] ? IdMap::get( 'customer', $o['customer_id'] ) : 0;
		if ( $o['customer_id'] && ! $customer_id ) {
			$this->log( 'customer_missing', sprintf( 'Order %s: customer #%d not moved, order kept as a guest order', $o['number'], $o['customer_id'] ) );
		}
		$status = 'wc-' . $o['status'];
		if ( ! array_key_exists( $status, wc_get_order_statuses() ) ) {
			$this->log( 'status_unknown', sprintf( 'Order %s: status "%s" does not exist here, set to on hold', $o['number'], $o['status'] ) );
			$status = 'wc-on-hold';
		}

		$props = array(
			'currency'             => $o['currency'],
			'prices_include_tax'   => ! empty( $o['prices_include_tax'] ),
			'customer_id'          => $customer_id,
			'payment_method'       => $o['payment_method'],
			'payment_method_title' => $o['payment_method_title'],
			'transaction_id'       => $o['transaction_id'],
			'customer_ip_address'  => $o['customer_ip_address'],
			'customer_user_agent'  => $o['customer_user_agent'],
			'created_via'          => $o['created_via'] ?: 'relaunch',
			'customer_note'        => $o['customer_note'],
			'discount_total'       => $o['discount_total'],
			'discount_tax'         => $o['discount_tax'],
			'shipping_total'       => $o['shipping_total'],
			'shipping_tax'         => $o['shipping_tax'],
			'cart_tax'             => $o['cart_tax'],
			'total'                => $o['total'],
		);
		foreach ( array( 'date_created', 'date_paid', 'date_completed' ) as $d ) {
			$props[ $d ] = ! empty( $o[ $d . '_gmt' ] ) ? strtotime( $o[ $d . '_gmt' ] . ' UTC' ) : null;
		}
		// The status goes in without a status change being recorded, so WooCommerce runs none
		// of its status hooks: no emails, no stock reduction, no coupon or sales counts. It goes
		// first, so the historical paid and completed dates set below are the ones that stay.
		$order->set_status( $status );
		\Closure::bind(
			function () {
				$this->status_transition = false;
			},
			$order,
			\WC_Order::class
		)();
		$order->set_props( $props );
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			$order->set_address( (array) $o[ $type ], $type );
		}

		$this->add_items( $order, $o );

		foreach ( $o['meta_data'] as $m ) {
			if ( '_' !== substr( $m['key'], 0, 1 ) ) {
				$order->update_meta_data( $m['key'], $m['value'] );
			}
		}
		$order->update_meta_data( '_relaunch_old_id', (int) $o['id'] );
		$order->update_meta_data( '_relaunch_order_number', (string) $o['number'] );
		$order->update_meta_data( '_relaunch_written_at', time() ); // sync compares this with later edits here
		if ( $created ) {
			$order->update_meta_data( '_relaunch_run', $this->run_id );
		}
		try {
			$id = $order->save();
		} catch ( \Exception $e ) {
			$this->log( 'order_failed', sprintf( 'Order %s: %s', $o['number'], $e->getMessage() ) );
			return 0;
		}
		// Stock and coupon usage were counted on the old store; a later status change here must
		// not count them again.
		$store = $order->get_data_store();
		$store->set_stock_reduced( $id, true );
		$store->set_recorded_coupon_usage_counts( $order, true );
		if ( $created ) {
			IdMap::set( $this->run_id, 'order', $o['id'], $id, true );
		}
		$this->count( 'order', $created ? 'created' : 'updated' );

		foreach ( $refunds as $r ) {
			$this->refund( $order, $r );
		}
		foreach ( $notes as $n ) {
			$this->note( $id, $n );
		}
		return $id;
	}

	private function add_items( \WC_Order $order, array $o ) {
		foreach ( $o['line_items'] as $li ) {
			$item = new \WC_Order_Item_Product();
			$pid  = $li['product_id'] ? IdMap::get( 'product', $li['product_id'] ) : 0;
			$vid  = $li['variation_id'] ? IdMap::get( 'variation', $li['variation_id'] ) : 0;
			if ( ! $pid ) {
				$why = $li['product_id'] ? __( 'product not on the new store', 'relaunch' ) : __( 'product deleted on the old store', 'relaunch' );
				$this->log( 'deleted_product', sprintf( 'Order %s: "%s" kept as a text line (%s)', $o['number'], $li['name'], $why ) );
			}
			$item->set_props(
				array(
					'name'         => $li['name'],
					'product_id'   => $pid,
					'variation_id' => $vid,
					'quantity'     => $li['quantity'],
					'tax_class'    => $li['tax_class'],
					'subtotal'     => $this->m( $li['subtotal'] ),
					'subtotal_tax' => $this->m( $li['subtotal_tax'] ),
					'total'        => $this->m( $li['total'] ),
					'total_tax'    => $this->m( $li['total_tax'] ),
					'taxes'        => $this->taxes( $li['taxes'], true ),
				)
			);
			$this->copy_item_meta( $item, $li['meta_data'] );
			$order->add_item( $item );
		}
		foreach ( $o['shipping_lines'] as $sl ) {
			$item = new \WC_Order_Item_Shipping();
			$item->set_props(
				array(
					'method_title' => $sl['method_title'],
					'method_id'    => $sl['method_id'],
					'instance_id'  => $sl['instance_id'],
					'total'        => $this->m( $sl['total'] ),
					'taxes'        => $this->taxes( $sl['taxes'], false ), // total_tax is their sum
				)
			);
			$this->copy_item_meta( $item, $sl['meta_data'] );
			$order->add_item( $item );
		}
		foreach ( $o['fee_lines'] as $fl ) {
			$item = new \WC_Order_Item_Fee();
			$item->set_props(
				array(
					'name'       => $fl['name'],
					'tax_class'  => $fl['tax_class'],
					'tax_status' => $fl['tax_status'],
					'amount'     => $this->m( $fl['total'] ),
					'total'      => $this->m( $fl['total'] ),
					'taxes'      => $this->taxes( $fl['taxes'], false ),
				)
			);
			$order->add_item( $item );
		}
		foreach ( $o['coupon_lines'] as $cl ) {
			$item = new \WC_Order_Item_Coupon();
			$item->set_props(
				array(
					'code'         => $cl['code'],
					'discount'     => $this->m( $cl['discount'] ),
					'discount_tax' => $this->m( $cl['discount_tax'] ),
				)
			);
			$order->add_item( $item );
		}
		foreach ( $o['tax_lines'] as $tl ) {
			$item = new \WC_Order_Item_Tax();
			$item->set_props(
				array(
					'rate_id'            => $this->tax_rate( $tl ),
					'label'              => $tl['label'],
					'compound'           => ! empty( $tl['compound'] ),
					'tax_total'          => $this->m( $tl['tax_total'] ),
					'shipping_tax_total' => $this->m( $tl['shipping_tax_total'] ),
					'rate_percent'       => $tl['rate_percent'] ?? null,
				)
			);
			$item->set_rate_code( $tl['rate_code'] );
			$order->add_item( $item );
		}
	}

	/**
	 * Old [{id, total, subtotal}] → WooCommerce's ['total' => [rate id => amount], 'subtotal' => …].
	 */
	private function taxes( array $old, $with_subtotal ) {
		$out = array( 'total' => array() );
		if ( $with_subtotal ) {
			$out['subtotal'] = array();
		}
		foreach ( $old as $t ) {
			$rate                  = $this->tax_rates[ $t['id'] ] ?? $t['id'];
			$out['total'][ $rate ] = $this->m( $t['total'] );
			if ( $with_subtotal ) {
				$out['subtotal'][ $rate ] = $this->m( $t['subtotal'] ?? $t['total'] );
			}
		}
		return $out;
	}

	/**
	 * The new store's rate with the same code (country, name, priority), so tax reports line up.
	 * Without a match the order keeps the old rate id; its label and percentage stay on the order.
	 */
	private function tax_rate( array $tl ) {
		$old = (int) $tl['rate_id'];
		if ( isset( $this->tax_rates[ $old ] ) ) {
			return $this->tax_rates[ $old ];
		}
		global $wpdb;
		$new = 0;
		$rows = $wpdb->get_results( "SELECT tax_rate_id FROM {$wpdb->prefix}woocommerce_tax_rates", ARRAY_A ); // phpcs:ignore
		foreach ( $rows as $r ) {
			if ( \WC_Tax::get_rate_code( (int) $r['tax_rate_id'] ) === $tl['rate_code'] ) {
				$new = (int) $r['tax_rate_id'];
				break;
			}
		}
		if ( ! $new ) {
			$this->log( 'tax_rate_missing', sprintf( '%s (%s%%) is not set up on the new store; orders keep its label and amounts', $tl['label'], $tl['rate_percent'] ?? '?' ) );
		}
		$this->tax_rates[ $old ] = $new ?: $old;
		return $this->tax_rates[ $old ];
	}

	/** An amount as the old store stored it: full precision, no trailing zeros ("4.950000" → "4.95"). */
	private function m( $v ) {
		return '' === $v || null === $v ? $v : wc_format_decimal( $v, false, true );
	}

	private function copy_item_meta( \WC_Order_Item $item, array $meta ) {
		foreach ( $meta as $m ) {
			if ( '_' !== substr( $m['key'], 0, 1 ) && is_scalar( $m['value'] ) ) {
				$item->add_meta_data( $m['key'], $m['value'] );
			}
		}
	}

	/**
	 * A refund as a record, never through a payment gateway and without restocking.
	 */
	private function refund( \WC_Order $order, array $r ) {
		$known = IdMap::get( 'refund', $r['id'] );
		if ( $known && wc_get_order( $known ) ) {
			return;
		}
		$refund = new \WC_Order_Refund();
		$refund->set_props(
			array(
				'parent_id'        => $order->get_id(),
				'amount'           => $r['amount'],
				'reason'           => $r['reason'],
				'refunded_by'      => 0,
				'refunded_payment' => false,
				'currency'         => $order->get_currency(),
				'prices_include_tax' => $order->get_prices_include_tax(),
				'date_created'     => ! empty( $r['date_created_gmt'] ) ? strtotime( $r['date_created_gmt'] . ' UTC' ) : time(),
				'total'            => -1 * (float) $r['amount'],
			)
		);
		foreach ( $r['line_items'] as $li ) {
			$item = new \WC_Order_Item_Product();
			$item->set_props(
				array(
					'name'         => $li['name'],
					'product_id'   => $li['product_id'] ? IdMap::get( 'product', $li['product_id'] ) : 0,
					'variation_id' => $li['variation_id'] ? IdMap::get( 'variation', $li['variation_id'] ) : 0,
					'quantity'     => $li['quantity'],
					'subtotal'     => $this->m( $li['subtotal'] ),
					'subtotal_tax' => $this->m( $li['subtotal_tax'] ),
					'total'        => $this->m( $li['total'] ),
					'total_tax'    => $this->m( $li['total_tax'] ),
					'taxes'        => $this->taxes( $li['taxes'], true ),
				)
			);
			$refund->add_item( $item );
		}
		$refund->update_meta_data( '_relaunch_run', $this->run_id );
		$id = $refund->save();
		IdMap::set( $this->run_id, 'refund', $r['id'], $id, true );
		$this->count( 'refund', 'created' );
	}

	/**
	 * Notes go in directly: WooCommerce's own add_order_note() emails the customer for customer notes.
	 */
	private function note( $order_id, array $n ) {
		if ( IdMap::get( 'note', $n['id'] ) ) {
			return;
		}
		$id = wp_insert_comment(
			array(
				'comment_post_ID'      => $order_id,
				'comment_author'       => $n['author'] ?: 'WooCommerce',
				'comment_author_email' => '',
				'comment_content'      => $n['note'],
				'comment_agent'        => 'WooCommerce',
				'comment_type'         => 'order_note',
				'comment_approved'     => 1,
				'comment_date'         => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', strtotime( $n['date_created_gmt'] . ' UTC' ) ) ),
				'comment_date_gmt'     => gmdate( 'Y-m-d H:i:s', strtotime( $n['date_created_gmt'] . ' UTC' ) ),
			)
		);
		if ( $id ) {
			if ( ! empty( $n['customer_note'] ) ) {
				add_comment_meta( $id, 'is_customer_note', 1 );
			}
			IdMap::set( $this->run_id, 'note', $n['id'], $id, true );
			$this->count( 'note', 'created' );
		}
	}
}
