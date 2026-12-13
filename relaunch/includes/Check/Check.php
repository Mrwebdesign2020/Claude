<?php
namespace Relaunch\Check;

use Relaunch\Migrate\IdMap;
use Relaunch\Source\SourceException;
use Relaunch\Source\SourceInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Screen 7, counts part: reads the old store again and puts its numbers next to what is on the
 * new store. Products, variations, customers, orders per status, and per year the order count,
 * the order total and the refunds. Everything must match to the cent.
 */
class Check {

	const OPTION   = 'relaunch_check';
	const PER_PAGE = 100;
	const NEW_PAGE = 200;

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

	public function start() {
		$state = array(
			'status'     => 'running',
			'started_at' => time(),
			'step'       => 'products',
			'page'       => 1,
			'label'      => __( 'Counting products on the old store', 'relaunch' ),
			'progress'   => 0,
			'old'        => self::blank(),
			'new'        => self::blank(),
		);
		$this->save( $state );
		return $state;
	}

	private static function blank() {
		return array( 'products' => 0, 'variations' => 0, 'customers' => 0, 'orders' => 0, 'status' => array(), 'years' => array() );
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
		$res = $this->source->get( 'wc/v3/products', array( 'per_page' => self::PER_PAGE, 'page' => $s['page'], 'status' => 'any', '_fields' => 'id,variations' ) );
		$s['old']['products'] = (int) $res['total'];
		foreach ( (array) $res['body'] as $p ) {
			$s['old']['variations'] += count( $p['variations'] ?? array() );
		}
		if ( $s['page'] < (int) $res['total_pages'] ) {
			$s['page']++;
			$s['progress'] = min( 20, $s['progress'] + 2 );
			return $s;
		}
		$res = $this->source->get( 'wc/v3/customers', array( 'per_page' => 1, 'role' => 'all' ) );
		$s['old']['customers'] = (int) $res['total'];
		return $this->next( $s, 'orders', __( 'Reading orders on the old store', 'relaunch' ), 20 );
	}

	private function step_orders( array $s ) {
		$res = $this->source->get( 'wc/v3/orders', array( 'per_page' => self::PER_PAGE, 'page' => $s['page'], 'status' => 'any', '_fields' => 'id,status,total,date_created,refunds' ) );
		$total = max( 1, (int) $res['total'] );
		foreach ( (array) $res['body'] as $o ) {
			$refunded = 0.0;
			foreach ( (array) $o['refunds'] as $r ) {
				$refunded += abs( (float) $r['total'] );
			}
			self::add( $s['old'], $o['status'], substr( $o['date_created'], 0, 4 ), (float) $o['total'], $refunded );
		}
		if ( $s['page'] < (int) $res['total_pages'] ) {
			$s['page']++;
			$s['progress'] = 20 + (int) ( 40 * $s['old']['orders'] / $total );
			/* translators: 1: done, 2: total */
			$s['label'] = sprintf( __( 'Reading orders on the old store: %1$d of %2$d', 'relaunch' ), $s['old']['orders'], $total );
			return $s;
		}
		return $this->next( $s, 'new', __( 'Counting on this store', 'relaunch' ), 60 );
	}

	// ---------- New store ----------

	private function step_new( array $s ) {
		if ( 1 === $s['page'] ) {
			$s['new']['products']   = self::mapped_posts( 'product' );
			$s['new']['variations'] = self::mapped_posts( 'variation' );
			$s['new']['customers']  = self::mapped_users();
		}
		$res = wc_get_orders(
			array(
				'type'       => 'shop_order',
				'status'     => array_keys( wc_get_order_statuses() ),
				'meta_query' => array( array( 'key' => '_relaunch_old_id', 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'limit'      => self::NEW_PAGE,
				'page'       => $s['page'],
				'orderby'    => 'ID',
				'order'      => 'ASC',
				'paginate'   => true,
			)
		);
		foreach ( $res->orders as $order ) {
			$created = $order->get_date_created();
			self::add( $s['new'], $order->get_status(), $created ? $created->date( 'Y' ) : '?', (float) $order->get_total(), (float) $order->get_total_refunded() );
		}
		if ( $s['page'] < (int) $res->max_num_pages ) {
			$s['page']++;
			$s['progress'] = 60 + (int) ( 38 * $s['new']['orders'] / max( 1, (int) $res->total ) );
			return $s;
		}
		$s['rows']        = self::compare( $s['old'], $s['new'] );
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

	/** Moved things that still exist here: a mapped product someone deleted since doesn't count. */
	private static function mapped_posts( $type ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . IdMap::table() . " m JOIN {$wpdb->posts} p ON p.ID = m.new_id WHERE m.type = %s", $type ) ); // phpcs:ignore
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
