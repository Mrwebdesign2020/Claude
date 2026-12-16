<?php
namespace Relaunch\Sync;

use Relaunch\Migrate\IdMap;
use Relaunch\Migrate\Migrator;
use Relaunch\Migrate\OrderWriter;
use Relaunch\Plugin;
use Relaunch\Source\SourceException;
use Relaunch\Source\SourceInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the new store up to date until go-live: orders changed on the old store since the last
 * sync (with their notes and refunds), new customers, and stock. Every 15 minutes through WP-Cron
 * or at the click of a button. Everything it writes belongs to the last migration run, so undoing
 * that run takes the synced items with it.
 *
 * Conflict rule: the old store is the live shop, so it wins, except for an order somebody changed
 * on the new store after it was synced. That order is left alone and listed as a conflict.
 */
class Sync {

	const OPTION   = 'relaunch_sync';
	const HOOK     = 'relaunch_sync_tick';
	const PER_PAGE = 20;
	const OVERLAP  = 120; // seconds: covers clock differences between the two servers
	const HISTORY  = 20;
	const LOCK     = 'relaunch_lock_sync'; // the same name the screen's job lock uses

	/** @var SourceInterface|null */
	private $source;

	public function __construct( ?SourceInterface $source = null ) {
		$this->source = $source;
	}

	public static function state() {
		return wp_parse_args(
			(array) get_option( self::OPTION, array() ),
			array(
				'enabled'   => false,
				'status'    => 'idle',
				'since'     => '',
				'last_at'   => 0,
				'history'   => array(),
				'conflicts' => array(),
				'checklist' => array(),
			)
		);
	}

	private static function save( array $s ) {
		update_option( self::OPTION, $s, false );
	}

	/** Emails stay off on the new store while sync is on. */
	public static function is_enabled() {
		return (bool) self::state()['enabled'];
	}

	public static function report() {
		$s = self::state();
		return $s['last_at'] ? $s : null;
	}

	/** Why sync can't be switched on, or ''. */
	public static function blocker() {
		$m = Migrator::state();
		if ( ! $m || 'done' !== $m['status'] ) {
			return __( 'Finish a migration first. Sync keeps that migration up to date.', 'relaunch' );
		}
		if ( \Relaunch\Migrate\Undo::is_active() ) {
			return __( 'An undo is going. Wait for it to finish.', 'relaunch' );
		}
		return '';
	}

	public static function enable() {
		$why = self::blocker();
		if ( $why ) {
			throw new \RuntimeException( $why );
		}
		$s = self::state();
		if ( ! $s['since'] ) {
			// From the start of the migration run: whatever changed while it ran comes across.
			$s['since'] = gmdate( 'Y-m-d\TH:i:s', Migrator::state()['started_at'] - self::OVERLAP );
		}
		$s['enabled']     = true;
		$s['disabled_at'] = 0;
		self::save( $s );
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + 60, 'relaunch_15min', self::HOOK );
		}
	}

	public static function disable() {
		$s            = self::state();
		$s['enabled']     = false;
		$s['disabled_at'] = time();
		if ( 'running' === $s['status'] ) {
			$s['status'] = 'idle';
		}
		self::save( $s );
		wp_clear_scheduled_hook( self::HOOK );
	}

	public static function set_check( $item, $done ) {
		$s                       = self::state();
		$s['checklist'][ $item ] = $done ? time() : 0;
		self::save( $s );
	}

	/**
	 * WP-Cron: one sync, as many batches as fit in about 20 seconds. If there is more, the
	 * run stays "running" and the next tick or a click on the screen carries on.
	 */
	public static function tick() {
		if ( ! self::is_enabled() ) {
			return;
		}
		$source = Plugin::source();
		if ( ! $source ) {
			return;
		}
		// The same lock as a click on the screen, so the two never write the same order at once.
		if ( get_transient( self::LOCK ) ) {
			return;
		}
		set_transient( self::LOCK, 1, 120 );
		$sync  = new self( $source );
		$s     = self::state();
		$s     = 'running' === $s['status'] ? $s : $sync->start();
		$until = time() + 20;
		while ( 'running' === $s['status'] && time() < $until ) {
			$s = $sync->step();
		}
		delete_transient( self::LOCK );
	}

	/**
	 * The go-live checklist from the spec. Two items are ticked by hand (only the person
	 * can do them); the other three tick themselves from what Relaunch can see.
	 *
	 * @return array key => [label, help, done (timestamp or 0), manual]
	 */
	public static function checklist() {
		$s      = self::state();
		$frozen = (int) ( $s['checklist']['maintenance'] ?? 0 );
		$check  = \Relaunch\Check\Check::report();
		$domain = (int) ( $s['checklist']['domain'] ?? 0 );
		return array(
			'maintenance' => array( __( 'Close the old store', 'relaunch' ), __( 'So no new orders come in while you switch. Use the freeze snippet from the runbook, not WordPress\'s own maintenance mode: that also blocks the API the final sync reads. Tick this when it is done.', 'relaunch' ), $frozen, true ),
			'final_sync'  => array( __( 'Final sync', 'relaunch' ), __( 'Ticks itself after a sync that ran after the old store stopped taking orders.', 'relaunch' ), $frozen && $s['last_at'] >= $frozen ? $s['last_at'] : 0, false ),
			'check'       => array( __( 'Check report: everything matches', 'relaunch' ), __( 'Ticks itself after a check with no differences, run after the final sync: counts, totals, links and the field-level check.', 'relaunch' ), $frozen && $check && ! $check['mismatches'] && $check['finished_at'] > $s['last_at'] && $s['last_at'] >= $frozen ? $check['finished_at'] : 0, false ),
			'redirects'   => array( __( 'Put the redirects live', 'relaunch' ), __( 'Download them from the check screen and install them on the new store (Redirection, Rank Math, .htaccess or nginx). Tick this when it is done.', 'relaunch' ), (int) ( $s['checklist']['redirects'] ?? 0 ), true ),
			'domain'      => array( __( 'Switch the domain to the new store', 'relaunch' ), __( 'At your host or DNS provider. Tick this when it is done.', 'relaunch' ), $domain, true ),
			'sync_off'    => array( __( 'Switch off sync', 'relaunch' ), __( 'Emails come back on: the new store is the live shop now.', 'relaunch' ), ! $s['enabled'] && $s['last_at'] ? (int) ( $s['disabled_at'] ?? $s['last_at'] ) : 0, false ),
			'indexing'    => array( __( 'Let search engines in', 'relaunch' ), __( 'Settings → Reading: untick "Discourage search engines". Ticks itself once that is done after the domain switch.', 'relaunch' ), $domain && get_option( 'blog_public' ) ? $domain : 0, false ),
			'test_order'  => array( __( 'Place a real test order', 'relaunch' ), __( 'On the live new store, with a real payment: checks payments, emails and stock. Refund it afterwards. Tick this when it is done.', 'relaunch' ), (int) ( $s['checklist']['test_order'] ?? 0 ), true ),
		);
	}

	/** After an undo or a new migration run: sync starts over from that run. */
	public static function reset() {
		wp_clear_scheduled_hook( self::HOOK );
		delete_option( self::OPTION );
	}

	// ---------- Job (start / step), shared by the button, WP-CLI and cron ----------

	public function start() {
		$s = self::state();
		if ( ! $s['enabled'] ) {
			throw new \RuntimeException( __( 'Switch sync on first.', 'relaunch' ) );
		}
		$why = self::blocker();
		if ( $why ) {
			throw new \RuntimeException( $why );
		}
		$s['status']  = 'running';
		$s['run']     = array(
			'started_at' => time(),
			'until'      => gmdate( 'Y-m-d\TH:i:s' ),
			'step'       => 'customers',
			'page'       => 1,
			'counts'     => array(),
			'log'        => array(),
			'stock'      => array(), // old product or variation ids to refresh: id => parent id
			'tax_rates'  => array(),
		);
		$s['label']    = __( 'Looking for new customers', 'relaunch' );
		$s['progress'] = 5;
		$s['error']    = '';
		self::save( $s );
		return $s;
	}

	public function step() {
		$s = self::state();
		if ( 'running' !== $s['status'] ) {
			return $s;
		}
		wp_raise_memory_limit( 'admin' );
		try {
			$method = 'step_' . $s['run']['step'];
			$s      = $this->$method( $s );
		} catch ( SourceException $e ) {
			$s['status'] = 'error';
			$s['error']  = $e->getMessage();
			$s['label']  = __( 'Sync failed', 'relaunch' );
		}
		self::save( $s );
		return $s;
	}

	private function run_id() {
		return Migrator::state()['run_id'];
	}

	private function merge( array &$s, $writer ) {
		foreach ( $writer->counts as $type => $c ) {
			foreach ( $c as $what => $n ) {
				$s['run']['counts'][ $type ][ $what ] = ( $s['run']['counts'][ $type ][ $what ] ?? 0 ) + $n;
			}
		}
		foreach ( $writer->log as $l ) {
			if ( count( $s['run']['log'] ) < 50 ) {
				$s['run']['log'][] = $l;
			}
		}
	}

	/** Customers newer than the newest one already moved. */
	private function step_customers( array $s ) {
		global $wpdb;
		$newest = (int) $wpdb->get_var( 'SELECT MAX( CAST( old_key AS UNSIGNED ) ) FROM ' . IdMap::table() . " WHERE type = 'customer'" ); // phpcs:ignore
		$res    = $this->source->get( 'wc/v3/customers', array( 'per_page' => self::PER_PAGE, 'page' => $s['run']['page'], 'role' => 'all', 'orderby' => 'id', 'order' => 'desc' ) );
		$w      = new OrderWriter( $this->run_id(), $s['run']['tax_rates'] );
		$older  = false;
		foreach ( (array) $res['body'] as $c ) {
			if ( (int) $c['id'] <= $newest ) {
				$older = true;
				break;
			}
			$w->customer( $c );
		}
		$this->merge( $s, $w );
		if ( ! $older && $s['run']['page'] < (int) $res['total_pages'] ) {
			$s['run']['page']++;
			return $s;
		}
		return $this->next( $s, 'orders', __( 'Orders changed on the old store', 'relaunch' ), 15 );
	}

	private function step_orders( array $s ) {
		$res = $this->source->get(
			'wc/v3/orders',
			array(
				'per_page'       => self::PER_PAGE,
				'page'           => $s['run']['page'],
				'status'         => 'any',
				'modified_after' => $s['since'],
				'dates_are_gmt'  => 'true',
				'orderby'        => 'id',
				'order'          => 'asc',
				'dp'             => Migrator::DP,
			)
		);
		$w = new OrderWriter( $this->run_id(), $s['run']['tax_rates'] );
		$extras = Migrator::order_extras( $this->source, (array) $res['body'] );
		foreach ( (array) $res['body'] as $o ) {
			$this->copy_order( $s, $w, $o, false, $extras[ $o['id'] ] );
		}
		$this->merge( $s, $w );
		$total = (int) $res['total'];
		if ( $s['run']['page'] < (int) $res['total_pages'] ) {
			$s['run']['page']++;
			$s['progress'] = 15 + (int) ( 55 * ( $s['run']['page'] - 1 ) * self::PER_PAGE / max( 1, $total ) );
			/* translators: 1: done, 2: total */
			$s['label'] = sprintf( __( 'Orders: %1$d of %2$d', 'relaunch' ), ( $s['run']['page'] - 1 ) * self::PER_PAGE, $total );
			return $s;
		}
		return $this->next( $s, 'products', __( 'Stock', 'relaunch' ), 70 );
	}

	/**
	 * Settles a conflict in favour of the old store: copies its version of the order over the
	 * one here, now.
	 */
	public function take_old( $old_id ) {
		$s = self::state();
		if ( ! isset( $s['conflicts'][ $old_id ] ) ) {
			return;
		}
		$o = $this->source->get( "wc/v3/orders/$old_id", array( 'dp' => Migrator::DP ) )['body'];
		$s['run'] = $s['run'] ?? array( 'stock' => array(), 'counts' => array(), 'log' => array() );
		$rates    = array();
		$w        = new OrderWriter( $this->run_id(), $rates );
		$this->copy_order( $s, $w, $o, true, Migrator::order_extras( $this->source, array( $o ) )[ $o['id'] ] );
		\Relaunch\Migrate\Analytics::import( $s['run']['analytics'] ?? array() );
		if ( 'running' !== $s['status'] ) {
			unset( $s['run'] );
		}
		self::save( $s );
	}

	/** One order from the old store: conflict check, missing customer, notes, refunds, write. */
	private function copy_order( array &$s, OrderWriter $w, array $o, $force, array $extras ) {
		$known = IdMap::get( 'order', $o['id'] );
		if ( ! $force && $known && $this->changed_here( $known ) ) {
			$s['conflicts'][ $o['id'] ] = array( 'number' => $o['number'], 'new_id' => $known, 'at' => time() );
			$w->log[]                  = array( 'conflict', sprintf( 'Order %s was changed on the new store; the old store\'s changes were not copied', $o['number'] ) );
			return;
		}
		// A customer who signed up at checkout after the customers step ran.
		if ( $o['customer_id'] && ! IdMap::get( 'customer', $o['customer_id'] ) ) {
			$c = $this->source->get( "wc/v3/customers/{$o['customer_id']}", array() )['body'];
			if ( ! empty( $c['id'] ) ) {
				$w->customer( $c );
			}
		}
		$id = $w->order( $o, $extras['notes'], $extras['refunds'] );
		if ( $id ) {
			unset( $s['conflicts'][ $o['id'] ] );
			$s['run']['analytics'][] = (int) $id;
		}
		// What sold changes stock: refresh those products below.
		foreach ( $o['line_items'] as $li ) {
			if ( $li['variation_id'] ) {
				$s['run']['stock'][ 'v' . $li['variation_id'] ] = (int) $li['product_id'];
			} elseif ( $li['product_id'] ) {
				$s['run']['stock'][ 'p' . $li['product_id'] ] = 0;
			}
		}
	}

	/**
	 * True when someone edited the order on the new store after Relaunch last wrote it.
	 */
	private function changed_here( $new_id ) {
		$order = wc_get_order( $new_id );
		if ( ! $order ) {
			return false; // deleted here: it comes back, like a rerun does
		}
		$written  = (int) $order->get_meta( '_relaunch_written_at' ); // set by every migration or sync write
		$modified = $order->get_date_modified();
		return $written && $modified && $modified->getTimestamp() > $written + 5;
	}

	/** Products edited on the old store since the last sync: their stock too. */
	private function step_products( array $s ) {
		$res = $this->source->get( 'wc/v3/products', array( 'per_page' => 100, 'page' => $s['run']['page'], 'status' => 'any', 'modified_after' => $s['since'], 'dates_are_gmt' => 'true', '_fields' => 'id,type,manage_stock,stock_quantity,stock_status' ) );
		foreach ( (array) $res['body'] as $p ) {
			$this->stock( $s, 'product', $p );
			unset( $s['run']['stock'][ 'p' . $p['id'] ] );
		}
		if ( $s['run']['page'] < (int) $res['total_pages'] ) {
			$s['run']['page']++;
			return $s;
		}
		return $this->next( $s, 'stock', __( 'Stock of what sold', 'relaunch' ), 80 );
	}

	private function step_stock( array $s ) {
		$batch = array_slice( $s['run']['stock'], 0, 25, true );
		foreach ( $batch as $key => $parent ) {
			$id   = (int) substr( $key, 1 );
			$path = 'v' === $key[0] ? "wc/v3/products/$parent/variations/$id" : "wc/v3/products/$id";
			try {
				$p = $this->source->get( $path, array( '_fields' => 'id,manage_stock,stock_quantity,stock_status' ) )['body'];
				$this->stock( $s, 'v' === $key[0] ? 'variation' : 'product', $p );
			} catch ( SourceException $e ) {
				// Deleted on the old store since: nothing to refresh.
			}
			unset( $s['run']['stock'][ $key ] );
		}
		if ( $s['run']['stock'] ) {
			return $s;
		}
		return $this->finish( $s );
	}

	/** Stock comes from the old store: it is the shop that sells until go-live. */
	private function stock( array &$s, $type, array $p ) {
		$new_id  = IdMap::get( $type, $p['id'] );
		$product = $new_id ? wc_get_product( $new_id ) : null;
		if ( ! $product || empty( $p['id'] ) ) {
			return;
		}
		$changed = false;
		if ( $product->get_manage_stock() !== (bool) $p['manage_stock'] && 'parent' !== $p['manage_stock'] ) {
			$product->set_manage_stock( (bool) $p['manage_stock'] );
			$changed = true;
		}
		if ( $p['manage_stock'] && null !== $p['stock_quantity'] && (int) $product->get_stock_quantity() !== (int) $p['stock_quantity'] ) {
			$product->set_stock_quantity( (int) $p['stock_quantity'] );
			$changed = true;
		}
		if ( ! $p['manage_stock'] && $product->get_stock_status() !== $p['stock_status'] ) {
			$product->set_stock_status( $p['stock_status'] );
			$changed = true;
		}
		if ( $changed ) {
			$product->save();
			$s['run']['counts']['stock']['updated'] = ( $s['run']['counts']['stock']['updated'] ?? 0 ) + 1;
		}
	}

	private function finish( array $s ) {
		\Relaunch\Migrate\Analytics::import( array_unique( $s['run']['analytics'] ?? array() ) );
		$run           = $s['run'];
		$s['since']    = gmdate( 'Y-m-d\TH:i:s', strtotime( $run['until'] . ' UTC' ) - self::OVERLAP );
		$s['last_at']  = time();
		$s['status']   = 'done';
		$s['label']    = __( 'Synced', 'relaunch' );
		$s['progress'] = 100;
		array_unshift(
			$s['history'],
			array(
				'at'       => time(),
				'seconds'  => time() - $run['started_at'],
				'counts'   => $run['counts'],
				'log'      => $run['log'],
			)
		);
		$s['history'] = array_slice( $s['history'], 0, self::HISTORY );
		unset( $s['run'] );
		// Keep the migration's run record in step: it owns what sync wrote.
		$m = Migrator::state();
		Migrator::update_run( $m['run_id'], array( 'synced_at' => time() ) );
		return $s;
	}

	private function next( array $s, $step, $label, $progress ) {
		$s['run']['step'] = $step;
		$s['run']['page'] = 1;
		$s['label']       = $label;
		$s['progress']    = $progress;
		return $s;
	}
}
