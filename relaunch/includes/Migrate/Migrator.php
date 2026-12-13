<?php
namespace Relaunch\Migrate;

use Relaunch\Connection;
use Relaunch\Mapping\Mapper;
use Relaunch\Mapping\Mapping;
use Relaunch\Mapping\Targets;
use Relaunch\Scan\Scanner;
use Relaunch\Source\SourceException;
use Relaunch\Source\SourceInterface;
use Relaunch\Trial\TrialRun;

defined( 'ABSPATH' ) || exit;

/**
 * Moves the store: categories → global attributes → products → variations → images → links →
 * customers → orders (with their refunds and notes) → coupons → reviews.
 * One batch per step() call, driven by the browser (AJAX) or WP-CLI, like the scan and the trial.
 * Every new thing goes into the ID map with the run's id, so it can be undone.
 */
class Migrator {

	const OPTION   = 'relaunch_migrate';
	const RUNS     = 'relaunch_runs';
	const PER_PAGE = 25;
	const VAR_BATCH = 5;
	const IMG_BATCH = 8;
	const ORDER_BATCH = 20;
	/** The API rounds line amounts to the shop's 2 decimals unless asked; stored values have up to 6. */
	const DP = 6;
	const MAX_LOG  = 50; // examples kept per type; the count is always complete

	/** @var SourceInterface */
	private $source;
	private $order_counts = array();
	private $order_log    = array();

	public function __construct( SourceInterface $source ) {
		$this->source = $source;
	}

	public static function state() {
		return get_option( self::OPTION, null );
	}

	public static function report() {
		$s = self::state();
		return $s && 'done' === $s['status'] ? $s : null;
	}

	public static function is_active() {
		$s = self::state();
		return $s && in_array( $s['status'], array( 'running', 'paused' ), true );
	}

	/** Runs, newest first. */
	public static function runs() {
		return (array) get_option( self::RUNS, array() );
	}

	private static function save_run( array $run ) {
		$runs                 = self::runs();
		$runs[ $run['id'] ]   = $run;
		uasort( $runs, function ( $a, $b ) {
			return $b['started_at'] - $a['started_at'];
		} );
		update_option( self::RUNS, $runs, false );
	}

	public static function update_run( $id, array $changes ) {
		$runs = self::runs();
		if ( isset( $runs[ $id ] ) ) {
			$runs[ $id ] = array_merge( $runs[ $id ], $changes );
			update_option( self::RUNS, $runs, false );
		}
	}

	/**
	 * Why a run can't start yet, or '' when it can.
	 */
	public static function blocker() {
		if ( ! Scanner::report() ) {
			return __( 'Scan the old store first.', 'relaunch' );
		}
		if ( ! is_array( get_option( Mapping::OPTION ) ) ) {
			return __( 'Save the mapping first.', 'relaunch' );
		}
		$trial = TrialRun::report();
		if ( ! $trial ) {
			return __( 'Run the trial first.', 'relaunch' );
		}
		if ( $trial['mapping_hash'] !== Mapping::hash( Mapping::get() ) ) {
			return __( 'The mapping changed after the last trial. Run the trial again.', 'relaunch' );
		}
		if ( $trial['errors'] ) {
			return __( 'The last trial found blocking problems. Fix them and run the trial again.', 'relaunch' );
		}
		if ( self::is_active() ) {
			return __( 'A run is already going.', 'relaunch' );
		}
		if ( Undo::is_active() ) {
			return __( 'An undo is still going.', 'relaunch' );
		}
		return '';
	}

	public function start() {
		$why = self::blocker();
		if ( $why ) {
			throw new \RuntimeException( $why );
		}
		IdMap::install();
		\Relaunch\Sync\Sync::reset(); // sync follows the newest run
		$id    = 'r' . gmdate( 'ymd-His' );
		$state = array(
			'status'       => 'running',
			'run_id'       => $id,
			'started_at'   => time(),
			'step'         => 'categories',
			'page'         => 1,
			'label'        => __( 'Categories', 'relaunch' ),
			'progress'     => 0,
			'totals'       => array( 'products' => 0, 'variable' => 0, 'customers' => 0, 'orders' => 0 ),
			'done'         => array( 'products' => 0, 'variations' => 0, 'images' => 0, 'customers' => 0, 'orders' => 0 ),
			'tax_rates'    => array(), // old tax rate id => new tax rate id
			'cat_ids'      => array(),
			'taxonomies'   => array(),
			'variable'     => array(), // old product id => [new id, lookup]
			'images'       => array(), // queue of [new post id, is variation, images[], label]
			'images_total' => 0,
			'links'        => array(), // new id => [upsell old ids, cross-sell old ids, grouped old ids]
			'skus'         => array(),
			'counts'       => array(),
			'log'          => array(),
			'log_counts'   => array(),
		);
		self::save_run(
			array(
				'id'         => $id,
				'started_at' => time(),
				'status'     => 'running',
				'counts'     => array(),
				'by'         => get_current_user_id(),
			)
		);
		$this->save( $state );
		return $state;
	}

	public function pause() {
		$s = self::state();
		if ( $s && 'running' === $s['status'] ) {
			$s['status'] = 'paused';
			$s['label']  = __( 'Paused', 'relaunch' );
			$this->save( $s );
			self::update_run( $s['run_id'], array( 'status' => 'paused' ) );
		}
		return $s;
	}

	public function resume() {
		$s = self::state();
		if ( $s && 'paused' === $s['status'] ) {
			$s['status'] = 'running';
			$this->save( $s );
			self::update_run( $s['run_id'], array( 'status' => 'running' ) );
		}
		return $s;
	}

	public function step() {
		$s = self::state();
		if ( ! $s || 'running' !== $s['status'] ) {
			return $s;
		}
		wp_raise_memory_limit( 'admin' );
		$this->order_counts = array();
		$this->order_log    = array();
		$mapping = Mapping::get();
		$report  = Scanner::report();
		$mapper  = new Mapper( $mapping, Targets::attributes(), Targets::categories(), $report['category_list'] ?? array() );
		$conn    = Connection::get();
		$writer  = new Writer( $s['run_id'], $mapping, $mapper, $conn['url'] );
		wp_defer_term_counting( true );
		try {
			$method = 'step_' . $s['step'];
			$s      = $this->$method( $s, $writer, $mapping, $report );
		} catch ( SourceException $e ) {
			$s['status'] = 'error';
			$s['error']  = $e->getMessage();
		}
		wp_defer_term_counting( false );
		// Merge what the writers did into the run.
		foreach ( array_merge( array( $writer->counts ), $this->order_counts ) as $counts ) {
			foreach ( $counts as $type => $c ) {
				foreach ( $c as $what => $n ) {
					$s['counts'][ $type ][ $what ] = ( $s['counts'][ $type ][ $what ] ?? 0 ) + $n;
				}
			}
		}
		foreach ( array_merge( $writer->log, $this->order_log ) as $l ) {
			$s['log_counts'][ $l[0] ] = ( $s['log_counts'][ $l[0] ] ?? 0 ) + 1;
			if ( $s['log_counts'][ $l[0] ] <= self::MAX_LOG ) {
				$s['log'][] = $l;
			}
		}
		// A pause clicked while this batch was working must win over the "running" we loaded.
		if ( 'running' === $s['status'] && 'paused' === self::fresh_status() ) {
			$s['status'] = 'paused';
			$s['label']  = __( 'Paused', 'relaunch' );
		}
		$this->save( $s );
		self::update_run( $s['run_id'], array( 'status' => $s['status'], 'counts' => $s['counts'], 'log_counts' => $s['log_counts'] ?? array() ) + ( 'done' === $s['status'] ? array( 'finished_at' => time() ) : array() ) );
		return $s;
	}

	/**
	 * The status as stored right now, past any cache, since another request may have changed it.
	 */
	private static function fresh_status() {
		global $wpdb;
		wp_cache_delete( self::OPTION, 'options' );
		$raw = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION ) ); // phpcs:ignore
		$s   = maybe_unserialize( $raw );
		return is_array( $s ) ? $s['status'] : '';
	}

	private function save( array $s ) {
		update_option( self::OPTION, $s, false );
	}

	// ---------- Steps ----------

	private function step_categories( array $s, Writer $w, array $mapping, array $report ) {
		$by_id = array_column( $report['category_list'] ?? array(), null, 'id' );
		foreach ( $by_id as $id => $c ) {
			$s['cat_ids'][ $id ] = $w->category( $c, $by_id );
		}
		return $this->next( $s, 'attributes', __( 'Attributes', 'relaunch' ), 2 );
	}

	private function step_attributes( array $s, Writer $w, array $mapping ) {
		foreach ( $mapping['attributes'] as $key => $rule ) {
			if ( 'skip' === $rule['target'] || 'local' === $rule['target'] ) {
				continue;
			}
			$s['taxonomies'][ $key ] = $w->global_attribute( $key, $rule );
		}
		return $this->next( $s, 'products', __( 'Products', 'relaunch' ), 3 );
	}

	private function step_products( array $s, Writer $w ) {
		$this->register_attribute_taxonomies( $s );
		$res = $this->source->get( 'wc/v3/products', array( 'per_page' => self::PER_PAGE, 'page' => $s['page'], 'status' => 'any', 'orderby' => 'id', 'order' => 'asc' ) );
		$s['totals']['products'] = (int) $res['total'];
		foreach ( (array) $res['body'] as $p ) {
			$r = $w->product( $p, $s['cat_ids'], $s['taxonomies'], $s['skus'] );
			$s['done']['products']++;
			if ( ! $r ) {
				continue;
			}
			list( $new_id, $lookup ) = $r;
			$label                   = sprintf( '#%d %s', $p['id'], wp_specialchars_decode( $p['name'] ) );
			if ( 'variable' === $p['type'] ) {
				$s['variable'][ $p['id'] ] = array( $new_id, $lookup, $label );
			}
			if ( ! empty( $p['images'] ) ) {
				$s['images'][] = array( $new_id, false, $p['images'], $label );
				$s['images_total'] += count( $p['images'] );
			}
			$links = array( $p['upsell_ids'] ?? array(), $p['cross_sell_ids'] ?? array(), 'grouped' === $p['type'] ? ( $p['grouped_products'] ?? array() ) : array() );
			if ( array_filter( $links ) ) {
				$s['links'][ $new_id ] = $links;
			}
		}
		$total = max( 1, $s['totals']['products'] );
		if ( $s['page'] < (int) $res['total_pages'] ) {
			$s['page']++;
			/* translators: 1: done, 2: total */
			$s['label']    = sprintf( __( 'Products: %1$d of %2$d', 'relaunch' ), $s['done']['products'], $total );
			$s['progress'] = 3 + (int) ( 27 * $s['done']['products'] / $total );
			return $s;
		}
		$s['totals']['variable'] = count( $s['variable'] );
		return $this->next( $s, 'variations', __( 'Variations', 'relaunch' ), 30 );
	}

	private function step_variations( array $s, Writer $w ) {
		$this->register_attribute_taxonomies( $s );
		$batch = array_slice( $s['variable'], 0, self::VAR_BATCH, true );
		foreach ( $batch as $old_id => list( $new_id, $lookup, $label ) ) {
			$page = 1;
			$kept = array();
			do {
				$res = $this->source->get( "wc/v3/products/$old_id/variations", array( 'per_page' => 100, 'page' => $page ) );
				foreach ( (array) $res['body'] as $v ) {
					$vid = $w->variation( $v, $new_id, $lookup, $s['skus'] );
					$s['done']['variations']++;
					if ( $vid ) {
						$kept[] = $vid;
						if ( ! empty( $v['image']['src'] ) ) {
							$s['images'][] = array( $vid, true, array( $v['image'] ), $label . ' (variation)' );
							$s['images_total']++;
						}
					}
				}
				$page++;
			} while ( $page <= (int) $res['total_pages'] );
			\WC_Product_Variable::sync( $new_id );
			wc_delete_product_transients( $new_id );
			unset( $s['variable'][ $old_id ] );
		}
		$left = count( $s['variable'] );
		if ( $left ) {
			$done = $s['totals']['variable'] - $left;
			/* translators: 1: done, 2: total */
			$s['label']    = sprintf( __( 'Variations: %1$d of %2$d products', 'relaunch' ), $done, $s['totals']['variable'] );
			$s['progress'] = 30 + (int) ( 8 * $done / max( 1, $s['totals']['variable'] ) );
			return $s;
		}
		return $this->next( $s, 'images', __( 'Images', 'relaunch' ), 38 );
	}

	private function step_images( array $s, Writer $w ) {
		$n = 0;
		while ( $s['images'] && $n < self::IMG_BATCH ) {
			list( $post_id, $is_var, $images, $label ) = array_shift( $s['images'] );
			$ids = array();
			foreach ( $images as $img ) {
				$ids[] = $w->image( $img, $post_id, $label );
				$s['done']['images']++;
				$n++;
			}
			$product = wc_get_product( $post_id );
			if ( $product ) {
				$product->set_image_id( $ids[0] ?? 0 );
				if ( ! $is_var ) {
					$product->set_gallery_image_ids( array_values( array_filter( array_slice( $ids, 1 ) ) ) );
				}
				$product->save();
			}
		}
		if ( $s['images'] ) {
			/* translators: 1: done, 2: total */
			$s['label']    = sprintf( __( 'Images: %1$d of %2$d', 'relaunch' ), $s['done']['images'], $s['images_total'] );
			$s['progress'] = 38 + (int) ( 10 * $s['done']['images'] / max( 1, $s['images_total'] ) );
			return $s;
		}
		return $this->next( $s, 'links', __( 'Upsells, cross-sells and grouped products', 'relaunch' ), 48 );
	}

	private function step_links( array $s ) {
		foreach ( $s['links'] as $new_id => list( $up, $cross, $grouped ) ) {
			$product = wc_get_product( $new_id );
			if ( ! $product ) {
				continue;
			}
			$product->set_upsell_ids( array_values( IdMap::get_many( 'product', $up ) ) );
			$product->set_cross_sell_ids( array_values( IdMap::get_many( 'product', $cross ) ) );
			if ( $product->is_type( 'grouped' ) ) {
				$product->set_children( array_values( IdMap::get_many( 'product', $grouped ) ) );
			}
			$product->save();
		}
		$s['links'] = array();
		wp_defer_term_counting( false );
		wc_recount_all_terms();
		delete_transient( 'wc_term_counts' );
		return $this->next( $s, 'customers', __( 'Customers', 'relaunch' ), 48 );
	}

	private function step_customers( array $s ) {
		// role=all: the old store's own staff can have orders too; they come over as customers.
		$res = $this->source->get( 'wc/v3/customers', array( 'per_page' => self::PER_PAGE, 'page' => $s['page'], 'role' => 'all', 'orderby' => 'id', 'order' => 'asc' ) );
		$s['totals']['customers'] = (int) $res['total'];
		$w = new OrderWriter( $s['run_id'], $s['tax_rates'] );
		foreach ( (array) $res['body'] as $c ) {
			$w->customer( $c );
			$s['done']['customers']++;
		}
		$this->collect( $w );
		if ( $s['page'] < (int) $res['total_pages'] ) {
			$s['page']++;
			/* translators: 1: done, 2: total */
			$s['label']    = sprintf( __( 'Customers: %1$d of %2$d', 'relaunch' ), $s['done']['customers'], $s['totals']['customers'] );
			$s['progress'] = 48 + (int) ( 10 * $s['done']['customers'] / max( 1, $s['totals']['customers'] ) );
			return $s;
		}
		return $this->next( $s, 'orders', __( 'Orders', 'relaunch' ), 58 );
	}

	private function step_orders( array $s ) {
		$res = $this->source->get( 'wc/v3/orders', array( 'per_page' => self::ORDER_BATCH, 'page' => $s['page'], 'status' => 'any', 'orderby' => 'id', 'order' => 'asc', 'dp' => self::DP ) );
		$s['totals']['orders'] = (int) $res['total'];
		$w      = new OrderWriter( $s['run_id'], $s['tax_rates'] );
		$extras = self::order_extras( $this->source, (array) $res['body'] );
		foreach ( (array) $res['body'] as $o ) {
			$w->order( $o, $extras[ $o['id'] ]['notes'], $extras[ $o['id'] ]['refunds'] );
			$s['done']['orders']++;
		}
		$this->collect( $w );
		if ( $s['page'] < (int) $res['total_pages'] ) {
			$s['page']++;
			/* translators: 1: done, 2: total */
			$s['label']    = sprintf( __( 'Orders: %1$d of %2$d', 'relaunch' ), $s['done']['orders'], $s['totals']['orders'] );
			$s['progress'] = 58 + (int) ( 36 * $s['done']['orders'] / max( 1, $s['totals']['orders'] ) );
			return $s;
		}
		return $this->next( $s, 'coupons', __( 'Coupons', 'relaunch' ), 94 );
	}

	/**
	 * The notes and refunds of a page of orders, fetched side by side instead of one order
	 * after the other: a page of 20 orders went from 20–40 requests in a row to a few rounds.
	 *
	 * @return array old order id => [notes (oldest first), refunds]
	 * @throws SourceException When one of them fails: the step is retried as a whole.
	 */
	public static function order_extras( SourceInterface $source, array $orders ) {
		$requests = array();
		foreach ( $orders as $o ) {
			$requests[ 'n' . $o['id'] ] = array( "wc/v3/orders/{$o['id']}/notes", array( 'type' => 'any' ) );
			if ( ! empty( $o['refunds'] ) ) {
				$requests[ 'r' . $o['id'] ] = array( "wc/v3/orders/{$o['id']}/refunds", array( 'per_page' => 100, 'dp' => self::DP ) );
			}
		}
		$got = $source->get_many( $requests );
		$out = array();
		foreach ( $orders as $o ) {
			foreach ( array( 'n', 'r' ) as $t ) {
				if ( ( $got[ $t . $o['id'] ] ?? null ) instanceof SourceException ) {
					throw $got[ $t . $o['id'] ];
				}
			}
			$notes = (array) ( $got[ 'n' . $o['id'] ]['body'] ?? array() );
			// Oldest note first, so the new store's note list reads the same.
			usort( $notes, function ( $a, $b ) {
				return $a['id'] - $b['id'];
			} );
			$out[ $o['id'] ] = array( 'notes' => $notes, 'refunds' => (array) ( $got[ 'r' . $o['id'] ]['body'] ?? array() ) );
		}
		return $out;
	}

	private function step_coupons( array $s ) {
		$res = $this->source->get( 'wc/v3/coupons', array( 'per_page' => self::PER_PAGE, 'page' => $s['page'], 'orderby' => 'id', 'order' => 'asc' ) );
		$w   = new ExtrasWriter( $s['run_id'] );
		foreach ( (array) $res['body'] as $c ) {
			$w->coupon( $c );
			$s['done']['coupons'] = ( $s['done']['coupons'] ?? 0 ) + 1;
		}
		$this->collect( $w );
		$s['totals']['coupons'] = (int) $res['total'];
		if ( $s['page'] < (int) $res['total_pages'] ) {
			$s['page']++;
			return $s;
		}
		return $this->next( $s, 'reviews', __( 'Reviews', 'relaunch' ), 96 );
	}

	private function step_reviews( array $s ) {
		$res = $this->source->get( 'wc/v3/products/reviews', array( 'per_page' => self::PER_PAGE, 'page' => $s['page'], 'status' => 'all', 'orderby' => 'id', 'order' => 'asc', '_fields' => ExtrasWriter::REVIEW_FIELDS ) );
		$w   = new ExtrasWriter( $s['run_id'] );
		$recount = array();
		foreach ( (array) $res['body'] as $r ) {
			$pid = $w->review( $r );
			if ( $pid ) {
				$recount[ $pid ] = true;
			}
			$s['done']['reviews'] = ( $s['done']['reviews'] ?? 0 ) + 1;
		}
		// Average rating and review count on each product, the way WooCommerce keeps them.
		foreach ( array_keys( $recount ) as $pid ) {
			$product = wc_get_product( $pid );
			if ( $product ) {
				$product->set_rating_counts( \WC_Comments::get_rating_counts_for_product( $product ) );
				$product->set_average_rating( \WC_Comments::get_average_rating_for_product( $product ) );
				$product->set_review_count( \WC_Comments::get_review_count_for_product( $product ) );
				$product->save();
			}
		}
		$this->collect( $w );
		$s['totals']['reviews'] = (int) $res['total'];
		if ( $s['page'] < (int) $res['total_pages'] ) {
			$s['page']++;
			$s['progress'] = 96 + (int) ( 3 * $s['done']['reviews'] / max( 1, $s['totals']['reviews'] ) );
			return $s;
		}
		return $this->next( $s, 'analytics', __( 'Order history in Analytics', 'relaunch' ), 99 );
	}

	private function step_analytics( array $s ) {
		$ids = Analytics::available() ? Analytics::batch( $s['run_id'], $s['page'] ) : array();
		$n   = Analytics::import( $ids );
		$s['counts']['analytics']['imported'] = ( $s['counts']['analytics']['imported'] ?? 0 ) + $n;
		if ( count( $ids ) === Analytics::BATCH ) {
			$s['page']++;
			return $s;
		}
		return $this->step_finish( $s );
	}

	/** @param OrderWriter|ExtrasWriter $w */
	private function collect( $w ) {
		$this->order_counts[] = $w->counts;
		$this->order_log      = array_merge( $this->order_log, $w->log );
	}

	private function step_finish( array $s ) {
		$s['status']      = 'done';
		$s['step']        = 'done';
		$s['progress']    = 100;
		$s['label']       = __( 'Done', 'relaunch' );
		$s['finished_at'] = time();
		$s['skus']        = array();
		return $s;
	}

	private function next( array $s, $step, $label, $progress ) {
		$s['step']     = $step;
		$s['page']     = 1;
		$s['label']    = $label;
		$s['progress'] = $progress;
		return $s;
	}

	/**
	 * Attributes made earlier in this run don't exist as taxonomies until WooCommerce's next load.
	 */
	private function register_attribute_taxonomies( array $s ) {
		foreach ( array_filter( $s['taxonomies'] ) as $tax ) {
			if ( ! taxonomy_exists( $tax ) ) {
				register_taxonomy( $tax, array( 'product', 'product_variation' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
			}
		}
	}
}
