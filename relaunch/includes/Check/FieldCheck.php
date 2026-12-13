<?php
namespace Relaunch\Check;

defined( 'ABSPATH' ) || exit;

/**
 * Field-level spot check: for a sample of moved products, customers and orders, every field
 * Relaunch wrote is compared old against new, value by value, after the mapping's transform.
 *
 * The counts and the order totals can all match while data sits in the wrong field: a billing
 * address in the shipping fields, a mapped custom field filled with the wrong source. This is
 * the check that catches that, and the guarantee ("verified, or you don't pay") depends on it.
 *
 * The pure parts (expected values, normalising, comparing) need no WordPress and are unit
 * tested. The parts that read this store are below them.
 */
class FieldCheck {

	/** Default sample per type. `wp relaunch check --sample=all` compares everything. */
	const SAMPLE = 20;
	/** How many differences are kept for the screen, the CLI and the PDF. */
	const KEEP = 100;

	const ADDRESS = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'postcode', 'country', 'state', 'email', 'phone' );

	// ---------- Pure: expected values ----------

	/**
	 * What a moved customer should look like, from the old store's wc/v3/customers record.
	 *
	 * @return array field => [value, kind, label]
	 */
	public static function expected_customer( array $c ) {
		$out = array(
			'email'      => array( $c['email'] ?? '', 'email', 'Account email' ),
			'first_name' => array( $c['first_name'] ?? '', 'text', 'First name' ),
			'last_name'  => array( $c['last_name'] ?? '', 'text', 'Last name' ),
		);
		return $out + self::expected_addresses( $c );
	}

	/**
	 * Billing and shipping fields, for customers and orders alike. Only the fields the old
	 * store sends: an old WooCommerce without a shipping phone has nothing to compare there.
	 */
	public static function expected_addresses( array $record ) {
		$out = array();
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			foreach ( self::ADDRESS as $k ) {
				if ( isset( $record[ $type ] ) && is_array( $record[ $type ] ) && array_key_exists( $k, $record[ $type ] ) ) {
					$out[ "{$type}_{$k}" ] = array( $record[ $type ][ $k ], 'email' === $k ? 'email' : 'text', self::label( "{$type}_{$k}" ) );
				}
			}
		}
		return $out;
	}

	/**
	 * What a moved order should look like. Line products are given as the new ids the ID map
	 * says they should point to (0: the product wasn't moved, so the line is kept as text).
	 *
	 * @param array    $o            Old order from wc/v3/orders.
	 * @param int      $customer_id  New id of its customer, 0 for a guest order.
	 * @param int[]    $line_targets Per line, in order: the new product or variation id.
	 */
	public static function expected_order( array $o, $customer_id, array $line_targets ) {
		$out = array(
			'currency'             => array( $o['currency'] ?? '', 'text', 'Currency' ),
			'customer'             => array( (int) $customer_id, 'number', 'Linked customer' ),
			'payment_method'       => array( $o['payment_method'] ?? '', 'text', 'Payment method' ),
			'payment_method_title' => array( $o['payment_method_title'] ?? '', 'text', 'Payment method name' ),
			'transaction_id'       => array( $o['transaction_id'] ?? '', 'text', 'Transaction ID' ),
			'customer_note'        => array( $o['customer_note'] ?? '', 'text', 'Customer note' ),
			'discount_total'       => array( $o['discount_total'] ?? '0', 'money', 'Discount' ),
			'shipping_total'       => array( $o['shipping_total'] ?? '0', 'money', 'Shipping' ),
			'total_tax'            => array( $o['total_tax'] ?? '0', 'money', 'VAT' ),
			'total'                => array( $o['total'] ?? '0', 'money', 'Total' ),
		);
		$out += self::expected_addresses( $o );
		$out['lines'] = array( count( (array) ( $o['line_items'] ?? array() ) ), 'number', 'Number of lines' );
		foreach ( array_values( (array) ( $o['line_items'] ?? array() ) ) as $i => $li ) {
			$n = $i + 1;
			$out[ "line_{$n}_name" ]    = array( wp_specialchars_decode_safe( $li['name'] ?? '' ), 'text', "Line $n: name" );
			$out[ "line_{$n}_qty" ]     = array( $li['quantity'] ?? 0, 'number', "Line $n: quantity" );
			$out[ "line_{$n}_total" ]   = array( $li['total'] ?? '0', 'money', "Line $n: total" );
			$out[ "line_{$n}_product" ] = array( (int) ( $line_targets[ $i ] ?? 0 ), 'number', "Line $n: product" );
		}
		return $out;
	}

	/**
	 * The product fields Relaunch writes from the old record, before the mapping. Mapped fields
	 * are added by the caller, and a mapped field that targets one of these replaces it.
	 */
	public static function expected_product_core( array $p ) {
		$out = array(
			'name'   => array( wp_specialchars_decode_safe( $p['name'] ?? '' ), 'text', 'Name' ),
			'status' => array( in_array( $p['status'] ?? '', array( 'publish', 'draft', 'pending', 'private' ), true ) ? $p['status'] : 'draft', 'text', 'Status' ),
			'sku'    => array( $p['sku'] ?? '', 'sku', 'SKU' ),
			'short_description' => array( $p['short_description'] ?? '', 'html', 'Short description' ),
			'description'       => array( $p['description'] ?? '', 'html', 'Description' ),
			'weight' => array( $p['weight'] ?? '', 'number', 'Weight' ),
			'length' => array( $p['dimensions']['length'] ?? '', 'number', 'Length' ),
			'width'  => array( $p['dimensions']['width'] ?? '', 'number', 'Width' ),
			'height' => array( $p['dimensions']['height'] ?? '', 'number', 'Height' ),
		);
		$type = $p['type'] ?? 'simple';
		if ( 'variable' !== $type && 'grouped' !== $type ) {
			$out['regular_price'] = array( $p['regular_price'] ?? '', 'money', 'Regular price' );
			$out['sale_price']    = array( $p['sale_price'] ?? '', 'money', 'Sale price' );
		}
		if ( 'external' !== $type && ! empty( $p['manage_stock'] ) && 'parent' !== $p['manage_stock'] ) {
			$out['stock_quantity'] = array( (int) ( $p['stock_quantity'] ?? 0 ), 'number', 'Stock' );
		}
		return $out;
	}

	// ---------- Pure: comparing ----------

	/**
	 * One value in the form both sides are compared in.
	 *
	 * Kinds: text (trimmed, spaces collapsed, entities decoded), email (also lower case), html
	 * (tags stripped first: WordPress may tidy markup on save), number (4.50 = 4.5), money
	 * (two decimals), sku (text, but "ABC-2" also matches "ABC" when the -2 rule renamed a
	 * duplicate), bool, set (a list in any order), list (a list in this order).
	 */
	public static function normalize( $value, $kind = 'text' ) {
		if ( is_array( $value ) ) {
			$items = array_map(
				function ( $v ) {
					return self::normalize( $v, 'text' );
				},
				array_values( $value )
			);
			$items = array_values( array_filter( $items, 'strlen' ) );
			if ( 'set' === $kind ) {
				$items = array_map( 'mb_strtolower', $items );
				sort( $items );
			}
			return implode( ' | ', $items );
		}
		if ( 'bool' === $kind ) {
			return ( ! $value || '0' === $value || 'no' === $value || 'false' === $value ) ? '0' : '1';
		}
		if ( null === $value || false === $value ) {
			return '';
		}
		if ( true === $value ) {
			return '1';
		}
		$s = (string) $value;
		if ( 'html' === $kind ) {
			$s = strip_tags( str_replace( array( '<br>', '<br/>', '<br />', '</p>' ), ' ', $s ) );
		}
		$s = html_entity_decode( $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$s = trim( preg_replace( '/\s+/u', ' ', $s ) );
		if ( ( 'number' === $kind || 'money' === $kind ) && '' !== $s ) {
			$n = str_replace( ',', '.', $s );
			if ( is_numeric( $n ) ) {
				return 'money' === $kind ? number_format( (float) $n, 2, '.', '' ) : rtrim( rtrim( number_format( (float) $n, 6, '.', '' ), '0' ), '.' );
			}
		}
		if ( 'email' === $kind || 'set' === $kind ) {
			$s = mb_strtolower( $s );
		}
		return $s;
	}

	/**
	 * Compares one item. Each difference says where the expected value turned up instead, if
	 * it sits in another field of the same item: "data in the wrong field".
	 *
	 * @param array $expected field => [value, kind, label]
	 * @param array $actual   field => value, read from this store
	 * @return array[] [field, label, old, new, found_in, found_label]
	 */
	public static function diff( array $expected, array $actual ) {
		$norm_actual = array();
		foreach ( $expected as $field => $e ) {
			$norm_actual[ $field ] = self::normalize( $actual[ $field ] ?? null, $e[1] );
		}
		$out = array();
		foreach ( $expected as $field => $e ) {
			$want = self::normalize( $e[0], $e[1] );
			$got  = $norm_actual[ $field ];
			if ( $want === $got || ( 'sku' === $e[1] && '' !== $want && preg_match( '/^' . preg_quote( $want, '/' ) . '-\d+$/', $got ) ) ) {
				continue;
			}
			$found = '';
			if ( '' !== $want && mb_strlen( $want ) > 1 ) {
				foreach ( $norm_actual as $other => $v ) {
					if ( $other !== $field && $v === $want && self::normalize( $expected[ $other ][0], $expected[ $other ][1] ) !== $want ) {
						$found = $other;
						break;
					}
				}
			}
			$out[] = array(
				'field'       => $field,
				'label'       => $e[2] ?? self::label( $field ),
				'old'         => $want,
				'new'         => $got,
				'found_in'    => $found,
				'found_label' => $found ? ( $expected[ $found ][2] ?? self::label( $found ) ) : '',
			);
		}
		return $out;
	}

	/** "billing_address_1" → "Billing address 1". */
	public static function label( $field ) {
		return ucfirst( str_replace( '_', ' ', $field ) );
	}

	/**
	 * Adds one item's result to the running totals in the check's state.
	 *
	 * @param array  $state  The check state (by reference): fields and field_diffs.
	 * @param string $type   product, customer or order.
	 * @param array  $item   [old_id, new_id, ref]
	 */
	public static function tally( array &$state, $type, array $item, array $expected, array $diffs ) {
		$t = $state['fields'][ $type ] ?? array( 'items' => 0, 'fields' => 0, 'ok' => 0, 'items_ok' => 0 );
		$t['items']++;
		$t['fields']   += count( $expected );
		$t['ok']       += count( $expected ) - count( $diffs );
		$t['items_ok'] += $diffs ? 0 : 1;
		$state['fields'][ $type ] = $t;
		foreach ( $diffs as $d ) {
			if ( count( $state['field_diffs'] ) >= self::KEEP ) {
				$state['field_diffs_more'] = ( $state['field_diffs_more'] ?? 0 ) + 1;
				continue;
			}
			$state['field_diffs'][] = array_merge( array( 'type' => $type, 'old_id' => (int) $item[0], 'new_id' => (int) $item[1], 'ref' => (string) $item[2] ), $d );
		}
	}

	/**
	 * The rows the check table shows: one per type, fields compared on the old store's side and
	 * fields that are the same on this one.
	 */
	public static function rows( array $fields ) {
		$names = array(
			'product'  => array( 'Product fields compared (%d products)', 'products' ),
			'customer' => array( 'Customer fields compared (%d customers)', 'customers' ),
			'order'    => array( 'Order fields compared (%d orders)', 'orders' ),
		);
		$rows = array();
		foreach ( $names as $type => $n ) {
			if ( empty( $fields[ $type ]['items'] ) ) {
				continue;
			}
			$t      = $fields[ $type ];
			$rows[] = array(
				'group' => 'fields',
				'label' => sprintf( $n[0], $t['items'] ),
				'old'   => $t['fields'],
				'new'   => $t['ok'],
				'ok'    => $t['fields'] === $t['ok'],
				'money' => false,
			);
		}
		return $rows;
	}

	// ---------- This store ----------

	/**
	 * Which moved items to compare. Customers that already had an account here are left out:
	 * Relaunch never changes those.
	 *
	 * @param int|string $sample A number per type, or 'all'.
	 * @return array type => old ids
	 */
	public static function pick( $sample ) {
		global $wpdb;
		$limit = 'all' === $sample ? '' : $wpdb->prepare( ' ORDER BY RAND() LIMIT %d', max( 1, (int) $sample ) );
		$table = \Relaunch\Migrate\IdMap::table();
		$out   = array();
		foreach ( array( 'product' => '', 'customer' => ' AND created = 1', 'order' => '' ) as $type => $where ) {
			$out[ $type ] = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT old_key FROM $table WHERE type = %s$where", $type ) . $limit ) ); // phpcs:ignore
			sort( $out[ $type ] );
		}
		return $out;
	}

	/** A customer as it is on this store, in the same shape as expected_customer(). */
	public static function actual_customer( $user_id ) {
		$c   = new \WC_Customer( $user_id );
		$out = array(
			'email'      => $c->get_email(),
			'first_name' => $c->get_first_name(),
			'last_name'  => $c->get_last_name(),
		);
		return $out + self::actual_addresses( $c );
	}

	private static function actual_addresses( $object ) {
		$out = array();
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			foreach ( self::ADDRESS as $k ) {
				$getter = "get_{$type}_{$k}";
				if ( is_callable( array( $object, $getter ) ) ) {
					$out[ "{$type}_{$k}" ] = $object->$getter();
				}
			}
		}
		return $out;
	}

	public static function actual_order( \WC_Order $order ) {
		$out = array(
			'currency'             => $order->get_currency(),
			'customer'             => $order->get_customer_id(),
			'payment_method'       => $order->get_payment_method(),
			'payment_method_title' => $order->get_payment_method_title(),
			'transaction_id'       => $order->get_transaction_id(),
			'customer_note'        => $order->get_customer_note(),
			'discount_total'       => $order->get_discount_total(),
			'shipping_total'       => $order->get_shipping_total(),
			'total_tax'            => $order->get_total_tax(),
			'total'                => $order->get_total(),
		);
		$out += self::actual_addresses( $order );
		$items        = array_values( $order->get_items() );
		$out['lines'] = count( $items );
		foreach ( $items as $i => $li ) {
			$n = $i + 1;
			$out[ "line_{$n}_name" ]    = $li->get_name();
			$out[ "line_{$n}_qty" ]     = $li->get_quantity();
			$out[ "line_{$n}_total" ]   = $li->get_total();
			$pid                        = $li->get_variation_id() ? $li->get_variation_id() : $li->get_product_id();
			$out[ "line_{$n}_product" ] = $pid && get_post( $pid ) ? $pid : 0;
		}
		return $out;
	}

	/**
	 * A product's fields as they are here. Mapped fields are read the way Writer::custom_field()
	 * wrote them: ACF through ACF (raw), other custom fields as post meta, taxonomies as names.
	 *
	 * @param array $mapped field => target id, for the fields the mapping wrote.
	 */
	public static function actual_product( \WC_Product $product, array $mapped ) {
		$out = array(
			'name'              => $product->get_name(),
			'status'            => $product->get_status(),
			'sku'               => $product->get_sku(),
			'short_description' => $product->get_short_description(),
			'description'       => $product->get_description(),
			'weight'            => $product->get_weight(),
			'length'            => $product->get_length(),
			'width'             => $product->get_width(),
			'height'            => $product->get_height(),
			'regular_price'     => $product->get_regular_price(),
			'sale_price'        => $product->get_sale_price(),
			'stock_quantity'    => $product->get_stock_quantity(),
		);
		foreach ( $mapped as $field => $target ) {
			$out[ $field ] = self::read_target( $product, $target );
		}
		return $out;
	}

	private static function read_target( \WC_Product $product, $target ) {
		$id = $product->get_id();
		if ( 0 === strpos( $target, 'core:' ) ) {
			$getter = 'get_' . substr( $target, 5 );
			return is_callable( array( $product, $getter ) ) ? $product->$getter() : null;
		}
		if ( 0 === strpos( $target, 'tax:' ) ) {
			$names = wp_get_object_terms( $id, substr( $target, 4 ), array( 'fields' => 'names' ) );
			return is_wp_error( $names ) ? array() : $names;
		}
		if ( 0 === strpos( $target, 'acf:' ) ) {
			if ( function_exists( 'get_field' ) ) {
				return get_field( substr( $target, 4 ), $id, false );
			}
			$t = \Relaunch\Mapping\Targets::get( $target );
			return $t ? get_post_meta( $id, $t['name'], true ) : null;
		}
		if ( 0 === strpos( $target, 'meta:' ) ) {
			return get_post_meta( $id, substr( $target, 5 ), true );
		}
		return null;
	}

	/**
	 * The mapped fields of one old product as Relaunch wrote them: field key => [value, kind,
	 * label] plus field key => target, from the same Mapper the migration used. A mapped field
	 * that targets a WooCommerce property replaces the plain value of that property.
	 *
	 * @return array [expected additions, mapped targets, core keys to drop]
	 */
	public static function expected_mapped( array $plan_fields ) {
		$expected = array();
		$targets  = array();
		$replace  = array();
		foreach ( $plan_fields as $f ) {
			$target = $f['target'];
			$t      = \Relaunch\Mapping\Targets::get( $target );
			$type   = $t['type'] ?? 'text';
			$value  = $f['raw'];
			$kind   = 'text';
			if ( 0 === strpos( $target, 'tax:' ) ) {
				$value = array_filter( array_map( 'trim', explode( ',', is_array( $value ) ? implode( ',', $value ) : (string) $value ) ), 'strlen' );
				$kind  = 'set';
			} elseif ( in_array( $type, array( 'number', 'range' ), true ) ) {
				$kind = 'number';
			} elseif ( 'true_false' === $type ) {
				$kind = 'bool';
			} elseif ( 'date_picker' === $type && is_string( $value ) ) {
				$value = str_replace( '-', '', $value ); // stored as Ymd, as Writer does
			} elseif ( in_array( $type, array( 'checkbox', 'select' ), true ) && is_array( $value ) ) {
				$kind = 'set';
			}
			$key = 0 === strpos( $target, 'core:' ) ? substr( $target, 5 ) : 'mapped:' . $target;
			if ( 0 === strpos( $target, 'core:' ) ) {
				$replace[] = $key;
				$kind      = 'text' === $kind && in_array( $key, array( 'weight', 'length', 'width', 'height', 'menu_order' ), true ) ? 'number' : $kind;
			}
			$targets[ $key ] = $target; // read back the same way it was written
			/* translators: 1: target field, 2: old field */
			$expected[ $key ] = array( $value, $kind, sprintf( '%1$s (from %2$s)', \Relaunch\Mapping\Targets::label( $target ), $f['old'] ) );
		}
		return array( $expected, $targets, $replace );
	}
}

/**
 * wp_specialchars_decode() when WordPress is loaded, a plain decode in the unit tests.
 */
function wp_specialchars_decode_safe( $s ) {
	return function_exists( 'wp_specialchars_decode' ) ? wp_specialchars_decode( (string) $s, ENT_QUOTES ) : htmlspecialchars_decode( (string) $s, ENT_QUOTES );
}
