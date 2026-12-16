<?php
namespace Relaunch\Check;

use Relaunch\Migrate\IdMap;
use Relaunch\Source\SourceException;
use Relaunch\Source\SourceInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Screen 7: reads the old store again and puts its numbers next to what is on the new store.
 * Products, variations, customers, orders per status, and per year the order count, the order
 * total and the refunds, to the cent. Then the links (order → customer, line → product or
 * text, variation → parent), a 10-order spot check, the field-level check (FieldCheck: a
 * sample of products, customers and orders compared field by field), and the old URLs for the
 * redirects.
 */
class Check {

	const OPTION   = 'relaunch_check';
	const PER_PAGE = 100;
	const NEW_PAGE = 200;
	const SPOT     = 10;
	const FIELD_BATCH = 50;

	/** @var SourceInterface|null */
	private $source;

	public function __construct( ?SourceInterface $source = null ) {
		$this->source = $source;
	}

	public static function state() {
		return get_option( self::OPTION, null );
	}

	public static function report() {
		$s = self::state();
		return $s && 'done' === $s['status'] ? $s : null;
	}

	/**
	 * @param int|string $sample Items per type for the field-level check, or 'all'.
	 */
	public function start( $sample = FieldCheck::SAMPLE ) {
		$queue = array();
		foreach ( FieldCheck::pick( $sample ) as $type => $ids ) {
			foreach ( array_chunk( $ids, self::FIELD_BATCH ) as $chunk ) {
				$queue[] = array( $type, $chunk );
			}
		}
		$state = array(
			'sample'       => $sample,
			'fields_queue' => $queue,
			'fields_total' => count( $queue ),
			'fields'       => array(),
			'field_diffs'  => array(),
			'status'     => 'running',
			'started_at' => time(),
			'step'       => 'products',
			'page'       => 1,
			'label'      => __( 'Counting products on the old store', 'relaunch' ),
			'progress'   => 0,
			'old'        => self::blank(),
			'new'        => self::blank(),
			'spot_ids'   => self::pick_spot(),
			'urls'       => array( 'product' => array(), 'cat' => array() ),
		);
		$this->save( $state );
		return $state;
	}

	private static function blank() {
		return array( 'products' => 0, 'variations' => 0, 'customers' => 0, 'orders' => 0, 'coupons' => 0, 'coupon_uses' => 0, 'reviews' => 0, 'status' => array(), 'years' => array(), 'links' => array( 'customer' => 0, 'lines' => 0, 'lines_product' => 0, 'lines_text' => 0, 'parents' => 0 ) );
	}

	/** Ten random moved orders (old ids) for the side-by-side spot check. */
	private static function pick_spot() {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT old_key FROM ' . IdMap::table() . " WHERE type = 'order' ORDER BY RAND() LIMIT %d", self::SPOT ) ) ); // phpcs:ignore
	}

	public function step() {
		$s = self::state();
		if ( ! $s || 'running' !== $s['status'] ) {
			return $s;
		}
		try {
			$method = 'step_' . $s['step'];
			$s      = $this->$method( $s );
		} catch ( SourceException $e ) {
			$s['status'] = 'error';
			$s['error']  = $e->getMessage();
		}
		$this->save( $s );
		return $s;
	}

	private function save( array $s ) {
		update_option( self::OPTION, $s, false );
	}

	// ---------- Old store ----------

	private function step_products( array $s ) {
		$res = $this->source->get( 'wc/v3/products', array( 'per_page' => self::PER_PAGE, 'page' => $s['page'], 'status' => 'any', '_fields' => 'id,variations,permalink,status' ) );
		$s['old']['products'] = (int) $res['total'];
		foreach ( (array) $res['body'] as $p ) {
			$s['old']['variations'] += count( $p['variations'] ?? array() );
			if ( ! empty( $p['permalink'] ) && 'publish' === ( $p['status'] ?? 'publish' ) ) {
				$s['urls']['product'][ $p['id'] ] = $p['permalink']; // only published products have a public URL to redirect
			}
		}
		if ( $s['page'] < (int) $res['total_pages'] ) {
			$s['page']++;
			$s['progress'] = min( 20, $s['progress'] + 2 );
			return $s;
		}
		$res = $this->source->get( 'wc/v3/customers', array( 'per_page' => 1, 'role' => 'all' ) );
		$s['old']['customers'] = (int) $res['total'];
		$page = 1;
		do {
			$res = $this->source->get( 'wc/v3/coupons', array( 'per_page' => 100, 'page' => $page++, '_fields' => 'id,usage_count' ) );
			$s['old']['coupons'] = (int) $res['total'];
			foreach ( (array) $res['body'] as $c ) {
				$s['old']['coupon_uses'] += (int) $c['usage_count'];
			}
		} while ( $page <= (int) $res['total_pages'] );
		$res = $this->source->get( 'wc/v3/products/reviews', array( 'per_page' => 1, 'status' => 'all', '_fields' => 'id' ) );
		$s['old']['reviews'] = (int) $res['total'];
		$s['urls']['cat']    = $this->category_urls();
		return $this->next( $s, 'orders', __( 'Reading orders on the old store', 'relaunch' ), 20 );
	}

	/**
	 * Old category URLs. WooCommerce's own API has no link for a category, WordPress's does
	 * (public, read-only). If that is switched off, the URL is built from WooCommerce's default
	 * base and the slugs, and marked as a guess.
	 *
	 * @return array old id => [url, guessed]
	 */
	private function category_urls() {
		$out  = array();
		$page = 1;
		try {
			do {
				$res = $this->source->get( 'wp/v2/product_cat', array( 'per_page' => 100, 'page' => $page++, '_fields' => 'id,link' ) );
				foreach ( (array) $res['body'] as $c ) {
					if ( ! empty( $c['link'] ) ) {
						$out[ $c['id'] ] = array( $c['link'], false );
					}
				}
			} while ( $page <= (int) $res['total_pages'] );
			return $out;
		} catch ( SourceException $e ) {
			$cats = array();
			$page = 1;
			do {
				$res = $this->source->get( 'wc/v3/products/categories', array( 'per_page' => 100, 'page' => $page++, '_fields' => 'id,slug,parent' ) );
				foreach ( (array) $res['body'] as $c ) {
					$cats[ $c['id'] ] = $c;
				}
			} while ( $page <= (int) $res['total_pages'] );
			$home = untrailingslashit( \Relaunch\Connection::get()['url'] ?? '' );
			foreach ( $cats as $id => $c ) {
				$path = array( $c['slug'] );
				for ( $p = $c['parent'], $i = 0; $p && isset( $cats[ $p ] ) && $i < 10; $p = $cats[ $p ]['parent'], $i++ ) {
					array_unshift( $path, $cats[ $p ]['slug'] );
				}
				$out[ $id ] = array( $home . '/product-category/' . implode( '/', $path ) . '/', true );
			}
			return $out;
		}
	}

	private function step_orders( array $s ) {
		$res = $this->source->get( 'wc/v3/orders', array( 'per_page' => self::PER_PAGE, 'page' => $s['page'], 'status' => 'any', '_fields' => 'id,number,status,total,date_created_gmt,refunds,customer_id,line_items' ) );
		$total = max( 1, (int) $res['total'] );
		$this->old_links( $s, (array) $res['body'] );
		foreach ( (array) $res['body'] as $o ) {
			$refunded = 0.0;
			foreach ( (array) $o['refunds'] as $r ) {
				$refunded += abs( (float) $r['total'] );
			}
			// Years in this store's time zone for both sides, from the UTC date: a store still on
			// WordPress's default UTC must not move a New Year's Eve order into the other year.
			$year = ( new \DateTime( $o['date_created_gmt'] . ' UTC' ) )->setTimezone( wp_timezone() )->format( 'Y' );
			self::add( $s['old'], $o['status'], $year, (float) $o['total'], $refunded );
		}
		if ( $s['page'] < (int) $res['total_pages'] ) {
			$s['page']++;
			$s['progress'] = 20 + (int) ( 40 * $s['old']['orders'] / $total );
			/* translators: 1: done, 2: total */
			$s['label'] = sprintf( __( 'Reading orders on the old store: %1$d of %2$d', 'relaunch' ), $s['old']['orders'], $total );
			return $s;
		}
		return $this->next( $s, 'spot', __( 'Spot check: 10 orders side by side', 'relaunch' ), 58 );
	}

	/**
	 * What the links on this store should be: an order whose customer was moved points at that
	 * customer; a line whose product (or variation) was moved points at it; any other line is
	 * kept as text.
	 */
	private function old_links( array &$s, array $orders ) {
		$customers = array();
		$products  = array();
		foreach ( $orders as $o ) {
			if ( $o['customer_id'] ) {
				$customers[] = (string) $o['customer_id'];
			}
			foreach ( (array) ( $o['line_items'] ?? array() ) as $li ) {
				if ( $li['product_id'] ) {
					$products[] = (string) $li['product_id'];
				}
			}
		}
		$moved_c = IdMap::get_many( 'customer', array_unique( $customers ) );
		$moved_p = IdMap::get_many( 'product', array_unique( $products ) );
		$l       = &$s['old']['links'];
		foreach ( $orders as $o ) {
			if ( $o['customer_id'] && isset( $moved_c[ (string) $o['customer_id'] ] ) ) {
				$l['customer']++;
			}
			foreach ( (array) ( $o['line_items'] ?? array() ) as $li ) {
				$l['lines']++;
				if ( $li['product_id'] && isset( $moved_p[ (string) $li['product_id'] ] ) ) {
					$l['lines_product']++;
				} else {
					$l['lines_text']++;
				}
			}
		}
	}

	/** Ten moved orders, old and new side by side, field by field. */
	private function step_spot( array $s ) {
		$s['spot'] = array();
		if ( $s['spot_ids'] ) {
			$old = (array) $this->source->get( 'wc/v3/orders', array( 'include' => implode( ',', $s['spot_ids'] ), 'per_page' => self::SPOT, 'status' => 'any', 'dp' => 6 ) )['body'];
			foreach ( $old as $o ) {
				$new_id = IdMap::get( 'order', $o['id'] );
				$order  = $new_id ? wc_get_order( $new_id ) : null;
				$a      = self::snapshot_old( $o );
				$b      = $order ? self::snapshot_new( $order ) : array();
				$diff   = array();
				foreach ( $a as $k => $v ) {
					if ( ( $b[ $k ] ?? null ) !== $v ) {
						$diff[] = $k;
					}
				}
				$s['spot'][] = array( 'old_id' => (int) $o['id'], 'new_id' => (int) $new_id, 'old' => $a, 'new' => $b, 'diff' => $diff );
			}
		}
		return $this->next( $s, 'fields', __( 'Field-level check: comparing values one by one', 'relaunch' ), 59 );
	}

	/**
	 * One batch of the field-level check: up to 50 moved items of one type, read again from the
	 * old store and compared field by field with what is on this store.
	 */
	private function step_fields( array $s ) {
		if ( ! $s['fields_queue'] ) {
			return $this->next( $s, 'new', __( 'Counting on this store', 'relaunch' ), 60 );
		}
		list( $type, $ids ) = array_shift( $s['fields_queue'] );
		$include = implode( ',', $ids );
		if ( 'product' === $type ) {
			$mapping = \Relaunch\Mapping\Mapping::get();
			$report  = \Relaunch\Scan\Scanner::report();
			$mapper  = $mapping ? new \Relaunch\Mapping\Mapper( $mapping, \Relaunch\Mapping\Targets::attributes(), \Relaunch\Mapping\Targets::categories(), $report['category_list'] ?? array() ) : null;
			$old     = (array) $this->source->get( 'wc/v3/products', array( 'include' => $include, 'per_page' => count( $ids ), 'status' => 'any' ) )['body'];
			foreach ( $old as $p ) {
				$new_id  = IdMap::get( 'product', $p['id'] );
				$product = $new_id ? wc_get_product( $new_id ) : null;
				if ( ! $product ) {
					continue; // gone since: the counts already show it
				}
				$expected = FieldCheck::expected_product_core( $p );
				$targets  = array();
				if ( $mapper ) {
					list( $add, $targets, $replace ) = FieldCheck::expected_mapped( $mapper->product( $p )['fields'] );
					$expected = array_merge( array_diff_key( $expected, array_flip( $replace ) ), $add );
				}
				$diffs = FieldCheck::diff( $expected, FieldCheck::actual_product( $product, $targets ) );
				FieldCheck::tally( $s, 'product', array( $p['id'], $new_id, wp_specialchars_decode( $p['name'] ) ), $expected, $diffs );
			}
		} elseif ( 'customer' === $type ) {
			$old = (array) $this->source->get( 'wc/v3/customers', array( 'include' => $include, 'per_page' => count( $ids ), 'role' => 'all' ) )['body'];
			foreach ( $old as $c ) {
				$new_id = IdMap::get( 'customer', $c['id'] );
				if ( ! $new_id || ! get_userdata( $new_id ) ) {
					continue;
				}
				$expected = FieldCheck::expected_customer( $c );
				$diffs    = FieldCheck::diff( $expected, FieldCheck::actual_customer( $new_id ) );
				// The old store's id, not the name or email: the PDF for the client lists this.
				FieldCheck::tally( $s, 'customer', array( $c['id'], $new_id, '#' . $c['id'] ), $expected, $diffs );
			}
		} else {
			$old       = (array) $this->source->get( 'wc/v3/orders', array( 'include' => $include, 'per_page' => count( $ids ), 'status' => 'any' ) )['body'];
			$customers = IdMap::get_many( 'customer', array_values( array_filter( array_map( 'strval', array_column( $old, 'customer_id' ) ) ) ) );
			foreach ( $old as $o ) {
				$new_id = IdMap::get( 'order', $o['id'] );
				$order  = $new_id ? wc_get_order( $new_id ) : null;
				if ( ! $order ) {
					continue;
				}
				$lines = array();
				foreach ( (array) $o['line_items'] as $li ) {
					$lines[] = ! empty( $li['variation_id'] ) ? IdMap::get( 'variation', $li['variation_id'] ) : ( ! empty( $li['product_id'] ) ? IdMap::get( 'product', $li['product_id'] ) : 0 );
				}
				$expected = FieldCheck::expected_order( $o, $o['customer_id'] ? ( $customers[ (string) $o['customer_id'] ] ?? 0 ) : 0, $lines );
				$diffs    = FieldCheck::diff( $expected, FieldCheck::actual_order( $order ) );
				FieldCheck::tally( $s, 'order', array( $o['id'], $new_id, '#' . $o['number'] ), $expected, $diffs );
			}
		}
		$done          = $s['fields_total'] - count( $s['fields_queue'] );
		$s['progress'] = 59 + (int) ( $done / max( 1, $s['fields_total'] ) );
		/* translators: 1: batches done, 2: batches in all */
		$s['label']    = sprintf( __( 'Field-level check: batch %1$d of %2$d', 'relaunch' ), $done, $s['fields_total'] );
		return $s;
	}

	private static function money( $v ) {
		return number_format( (float) $v, 2, '.', '' );
	}

	/** The fields a person compares, the same shape on both sides. */
	public static function snapshot_old( array $o ) {
		$items = array();
		foreach ( (array) $o['line_items'] as $li ) {
			$items[] = sprintf( '%s × %s = %s', (float) $li['quantity'], wp_specialchars_decode( $li['name'] ), self::money( $li['total'] ) );
		}
		$refunded = 0.0;
		foreach ( (array) $o['refunds'] as $r ) {
			$refunded += abs( (float) $r['total'] );
		}
		return array(
			'number'   => (string) $o['number'],
			'date'     => ( new \DateTime( $o['date_created_gmt'] . ' UTC' ) )->setTimezone( wp_timezone() )->format( 'Y-m-d H:i' ),
			'status'   => (string) $o['status'],
			'customer' => trim( $o['billing']['first_name'] . ' ' . $o['billing']['last_name'] ),
			'email'    => (string) $o['billing']['email'],
			'items'    => implode( "\n", $items ),
			'shipping' => self::money( $o['shipping_total'] ),
			'tax'      => self::money( $o['total_tax'] ),
			'total'    => self::money( $o['total'] ),
			'refunded' => self::money( $refunded ),
		);
	}

	public static function snapshot_new( \WC_Order $order ) {
		$items = array();
		foreach ( $order->get_items() as $li ) {
			$items[] = sprintf( '%s × %s = %s', (float) $li->get_quantity(), $li->get_name(), self::money( $li->get_total() ) );
		}
		$created = $order->get_date_created();
		return array(
			'number'   => (string) $order->get_order_number(),
			'date'     => $created ? $created->date( 'Y-m-d H:i' ) : '',
			'status'   => (string) $order->get_status(),
			'customer' => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			'email'    => (string) $order->get_billing_email(),
			'items'    => implode( "\n", $items ),
			'shipping' => self::money( $order->get_shipping_total() ),
			'tax'      => self::money( $order->get_total_tax() ),
			'total'    => self::money( $order->get_total() ),
			'refunded' => self::money( $order->get_total_refunded() ),
		);
	}

	// ---------- New store ----------

	private function step_new( array $s ) {
		if ( 1 === $s['page'] ) {
			$s['new']['products']   = self::mapped_posts( 'product' );
			$s['new']['variations'] = self::mapped_posts( 'variation' );
			$s['new']['customers']  = self::mapped_users();
			$s['new']['coupons']    = self::mapped_posts( 'coupon' );
			$s['new']['coupon_uses'] = self::mapped_coupon_uses();
			$s['new']['reviews']    = self::mapped_comments( 'review' );
			$s['new']['links']['parents'] = self::variations_with_parent();
			$s['old']['links']['parents'] = $s['old']['variations'];
		}
		// Moved orders are the ones in the ID map (wc_get_orders ignores meta_query, and the map
		// works the same for both order storage types).
		global $wpdb;
		$total = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . IdMap::table() . " WHERE type = 'order'" ); // phpcs:ignore
		$ids   = $wpdb->get_col( $wpdb->prepare( 'SELECT new_id FROM ' . IdMap::table() . " WHERE type = 'order' ORDER BY id LIMIT %d OFFSET %d", self::NEW_PAGE, ( $s['page'] - 1 ) * self::NEW_PAGE ) ); // phpcs:ignore
		foreach ( $ids as $id ) {
			$order = wc_get_order( (int) $id );
			if ( ! $order || 'shop_order' !== $order->get_type() || ! array_key_exists( 'wc-' . $order->get_status(), wc_get_order_statuses() ) ) {
				continue; // deleted or trashed since
			}
			$created        = $order->get_date_created();
			$s['numbers'][] = $order->get_order_number();
			$s['moved'][]   = (int) $id;
			self::add( $s['new'], $order->get_status(), $created ? $created->date( 'Y' ) : '?', (float) $order->get_total(), (float) $order->get_total_refunded() );
			self::new_links( $s['new']['links'], $order );
		}
		if ( $s['page'] * self::NEW_PAGE < $total ) {
			$s['page']++;
			$s['progress'] = 60 + (int) ( 38 * $s['page'] * self::NEW_PAGE / max( 1, $total ) );
			return $s;
		}
		$s['rows']        = self::compare( $s['old'], $s['new'] );
		$s['rows'][]      = self::duplicate_numbers( $s['numbers'] ?? array(), $s['moved'] ?? array() );
		$s['rows']        = array_merge( $s['rows'], FieldCheck::rows( $s['fields'] ?? array() ) );
		unset( $s['fields_queue'] );
		$s['rows'][]      = array( 'group' => 'spot', 'label' => 'Spot check: orders that look the same on both stores', 'old' => count( $s['spot'] ), 'new' => count( array_filter( $s['spot'], function ( $x ) {
			return ! $x['diff'];
		} ) ), 'money' => false );
		$s['rows'][ count( $s['rows'] ) - 1 ]['ok'] = $s['rows'][ count( $s['rows'] ) - 1 ]['old'] === $s['rows'][ count( $s['rows'] ) - 1 ]['new'];
		\Relaunch\Redirects\Redirects::build( $s['urls'] );
		unset( $s['urls'] );
		unset( $s['numbers'], $s['moved'] );
		$s['mismatches']  = count( array_filter( $s['rows'], function ( $r ) {
			return ! $r['ok'];
		} ) );
		$s['mail_blocked'] = (int) get_option( 'relaunch_mail_blocked', 0 );
		$s['status']      = 'done';
		$s['progress']    = 100;
		$s['label']       = __( 'Done', 'relaunch' );
		$s['finished_at'] = time();
		return $s;
	}

	private static function add( array &$side, $status, $year, $total, $refunded ) {
		$side['orders']++;
		$side['status'][ $status ] = ( $side['status'][ $status ] ?? 0 ) + 1;
		$y                         = $side['years'][ $year ] ?? array( 'orders' => 0, 'total' => 0, 'refunded' => 0, 'refunds' => 0 );
		$y['orders']++;
		// Cents as integers, so a thousand additions can't drift.
		$y['total']    += (int) round( $total * 100 );
		$y['refunded'] += (int) round( $refunded * 100 );
		$y['refunds']  += $refunded > 0 ? 1 : 0;
		$side['years'][ $year ] = $y;
	}

	/**
	 * Orders that were already on this store (test orders) keep their own numbers. When one of
	 * them has the same visible number as a moved order, people will mix them up.
	 */
	private static function duplicate_numbers( array $moved, array $moved_ids ) {
		$all = wc_get_orders(
			array(
				'type'   => 'shop_order',
				'status' => array_keys( wc_get_order_statuses() ),
				'limit'  => -1,
				'return' => 'ids',
			)
		);
		$own = array_filter( array_map( 'wc_get_order', array_diff( $all, $moved_ids ) ) );
		$own_numbers = array();
		foreach ( $own as $o ) {
			$own_numbers[] = (string) $o->get_order_number();
		}
		$dupes = array_intersect( array_map( 'strval', $moved ), $own_numbers );
		return array( 'group' => 'links', 'label' => 'Order numbers used twice (moved order and an order made on this store)', 'old' => 0, 'new' => count( $dupes ), 'ok' => ! $dupes, 'money' => false, 'examples' => array_slice( array_values( $dupes ), 0, 5 ), 'own_orders' => count( $own ) );
	}

	private static function new_links( array &$l, \WC_Order $order ) {
		$cid = $order->get_customer_id();
		if ( $cid && get_userdata( $cid ) ) {
			$l['customer']++;
		}
		foreach ( $order->get_items() as $li ) {
			$l['lines']++;
			$pid = $li->get_variation_id() ? $li->get_variation_id() : $li->get_product_id();
			if ( $pid && get_post( $pid ) ) {
				$l['lines_product']++;
			} elseif ( '' !== trim( $li->get_name() ) ) {
				$l['lines_text']++;
			}
		}
	}

	/** Moved variations whose parent is a product that is still here. */
	private static function variations_with_parent() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . IdMap::table() . " m JOIN {$wpdb->posts} v ON v.ID = m.new_id AND v.post_type = 'product_variation' JOIN {$wpdb->posts} p ON p.ID = v.post_parent AND p.post_type = 'product' WHERE m.type = 'variation'" ); // phpcs:ignore
	}

	/** Moved things that still exist here: a mapped product someone deleted since doesn't count. */
	private static function mapped_posts( $type ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . IdMap::table() . " m JOIN {$wpdb->posts} p ON p.ID = m.new_id WHERE m.type = %s", $type ) ); // phpcs:ignore
	}

	private static function mapped_comments( $type ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . IdMap::table() . " m JOIN {$wpdb->comments} c ON c.comment_ID = m.new_id WHERE m.type = %s", $type ) ); // phpcs:ignore
	}

	private static function mapped_coupon_uses() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COALESCE( SUM( pm.meta_value ), 0 ) FROM ' . IdMap::table() . " m JOIN {$wpdb->postmeta} pm ON pm.post_id = m.new_id AND pm.meta_key = 'usage_count' WHERE m.type = 'coupon'" ); // phpcs:ignore
	}

	private static function mapped_users() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . IdMap::table() . " m JOIN {$wpdb->users} u ON u.ID = m.new_id WHERE m.type = 'customer'" ); // phpcs:ignore
	}

	/**
	 * @return array[] rows of [group, label, old, new, ok, money]
	 */
	public static function compare( array $old, array $new ) {
		$rows = array();
		$row  = function ( $group, $label, $o, $n, $money = false ) use ( &$rows ) {
			$rows[] = array( 'group' => $group, 'label' => $label, 'old' => $o, 'new' => $n, 'ok' => $o === $n, 'money' => $money );
		};
		$row( 'totals', 'Products', $old['products'], $new['products'] );
		$row( 'totals', 'Variations', $old['variations'], $new['variations'] );
		$row( 'totals', 'Customers', $old['customers'], $new['customers'] );
		$row( 'totals', 'Orders', $old['orders'], $new['orders'] );
		if ( isset( $old['coupons'] ) ) {
			$row( 'totals', 'Coupons', $old['coupons'], $new['coupons'] );
			$row( 'totals', 'Times coupons were used', $old['coupon_uses'], $new['coupon_uses'] );
			$row( 'totals', 'Reviews', $old['reviews'], $new['reviews'] );
		}
		if ( isset( $old['links'], $new['links'] ) ) {
			$row( 'links', 'Orders linked to their customer', $old['links']['customer'], $new['links']['customer'] );
			$row( 'links', 'Order lines', $old['links']['lines'], $new['links']['lines'] );
			$row( 'links', 'Order lines linked to a product', $old['links']['lines_product'], $new['links']['lines_product'] );
			$row( 'links', 'Order lines kept as text (product gone)', $old['links']['lines_text'], $new['links']['lines_text'] );
			$row( 'links', 'Variations linked to their parent product', $old['links']['parents'], $new['links']['parents'] );
		}
		$statuses = array_unique( array_merge( array_keys( $old['status'] ), array_keys( $new['status'] ) ) );
		sort( $statuses );
		foreach ( $statuses as $st ) {
			$row( 'status', wc_get_order_status_name( $st ), $old['status'][ $st ] ?? 0, $new['status'][ $st ] ?? 0 );
		}
		$years = array_unique( array_merge( array_keys( $old['years'] ), array_keys( $new['years'] ) ) );
		sort( $years );
		$zero = array( 'orders' => 0, 'total' => 0, 'refunded' => 0, 'refunds' => 0 );
		foreach ( $years as $y ) {
			$o = $old['years'][ $y ] ?? $zero;
			$n = $new['years'][ $y ] ?? $zero;
			$row( 'year', "$y orders", $o['orders'], $n['orders'] );
			$row( 'year', "$y order total", $o['total'], $n['total'], true );
			$row( 'year', "$y refunds", $o['refunds'], $n['refunds'] );
			$row( 'year', "$y refunded", $o['refunded'], $n['refunded'], true );
		}
		return $rows;
	}

	private function next( array $s, $step, $label, $progress ) {
		$s['step']     = $step;
		$s['page']     = 1;
		$s['label']    = $label;
		$s['progress'] = $progress;
		return $s;
	}
}
