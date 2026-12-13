<?php
namespace Relaunch\Scan;

use Relaunch\Source\SourceException;
use Relaunch\Source\SourceInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Scans the old store in small steps, so it works on slow hosting and can be driven
 * from the browser (one step per AJAX call) or from WP-CLI (all steps in a loop).
 *
 * Read-only: only GET requests to the old store.
 */
class Scanner {

	const OPTION    = 'relaunch_scan';
	const PAGE_SIZE = 50;

	/** Plugins whose data version 1 doesn't move. Matched against the plugin name. */
	const UNSUPPORTED = array(
		'subscriptions' => array( '/subscriptions?/i', 'Subscriptions' ),
		'bookings'      => array( '/booking/i', 'Bookings' ),
		'memberships'   => array( '/membership/i', 'Memberships' ),
		'bundles'       => array( '/bundle|composite/i', 'Product bundles or composite products' ),
		'multilingual'  => array( '/wpml|polylang|translatepress|weglot/i', 'Multilingual (WPML, Polylang and similar)' ),
	);

	const CORE_TABLES = array( 'posts', 'postmeta', 'users', 'usermeta', 'options', 'terms', 'term_taxonomy', 'term_relationships', 'termmeta', 'comments', 'commentmeta', 'links' );

	/** @var SourceInterface */
	private $source;

	public function __construct( SourceInterface $source ) {
		$this->source = $source;
	}

	public static function state() {
		$s = get_option( self::OPTION );
		return is_array( $s ) ? $s : null;
	}

	public static function report() {
		$s = self::state();
		return $s && 'done' === $s['status'] ? $s['report'] : null;
	}

	public function start() {
		$state = array(
			'status'     => 'running',
			'started_at' => time(),
			'step'       => 'store',
			'page'       => 1,
			'label'      => __( 'Reading store details', 'relaunch' ),
			'progress'   => 0,
			'acc'        => array(
				'fields'        => array(),
				'product_ids'   => array(),
				'types'         => array(),
				'statuses'      => array(),
				'variations'    => 0,
				'images'        => array(),
				'local_attrs'   => array(),
				'global_usage'  => array(),
				'products_seen' => 0,
			),
			'report'     => array(),
		);
		$this->save( $state );
		return $state;
	}

	/**
	 * Runs one step and returns the new state.
	 */
	public function step() {
		$state = self::state();
		if ( ! $state || 'running' !== $state['status'] ) {
			return $state;
		}
		try {
			$method = 'step_' . $state['step'];
			$state  = $this->$method( $state );
		} catch ( SourceException $e ) {
			$state['status'] = 'error';
			$state['error']  = $e->getMessage();
		}
		$this->save( $state );
		return $state;
	}

	private function save( array $state ) {
		update_option( self::OPTION, $state, false );
	}

	// ---------- Steps ----------

	private function step_store( array $s ) {
		$sys = $this->source->get( 'wc/v3/system_status' )['body'];
		$env = isset( $sys['environment'] ) ? $sys['environment'] : array();

		$plugins = array();
		foreach ( isset( $sys['active_plugins'] ) ? $sys['active_plugins'] : array() as $p ) {
			$plugins[] = array( 'name' => wp_strip_all_tags( $p['name'] ), 'version' => $p['version'], 'plugin' => $p['plugin'] );
		}

		$prefix = isset( $sys['database']['database_prefix'] ) ? $sys['database']['database_prefix'] : 'wp_';
		$tables = array();
		$other  = isset( $sys['database']['database_tables']['other'] ) ? $sys['database']['database_tables']['other'] : array();
		foreach ( $other as $table => $info ) {
			$short = 0 === strpos( $table, $prefix ) ? substr( $table, strlen( $prefix ) ) : $table;
			if ( in_array( $short, self::CORE_TABLES, true ) || preg_match( '/^(actionscheduler_|wc_|woocommerce_)/', $short ) ) {
				continue;
			}
			$tables[] = array( 'name' => $table, 'size_mb' => isset( $info['data'] ) ? (float) $info['data'] + (float) ( $info['index'] ?? 0 ) : null );
		}

		$s['report']['store'] = array(
			'url'           => isset( $env['home_url'] ) ? $env['home_url'] : '',
			'wc_version'    => isset( $env['version'] ) ? $env['version'] : '',
			'wp_version'    => isset( $env['wp_version'] ) ? $env['wp_version'] : '',
			'php_version'   => isset( $env['php_version'] ) ? $env['php_version'] : '',
			'multisite'     => ! empty( $env['wp_multisite'] ),
			'currency'      => isset( $sys['settings']['currency'] ) ? $sys['settings']['currency'] : '',
			'order_storage' => self::order_storage( $sys ),
		);
		$s['report']['plugins'] = $plugins;
		$s['report']['tables']  = $tables;
		return $this->next( $s, 'totals', __( 'Counting', 'relaunch' ), 5 );
	}

	private function step_totals( array $s ) {
		$t = array();
		foreach ( array( 'products', 'orders', 'customers', 'coupons', 'reviews' ) as $what ) {
			$rows = $this->source->get( "wc/v3/reports/$what/totals" )['body'];
			$t[ $what ] = array();
			foreach ( (array) $rows as $row ) {
				$t[ $what ][ $row['slug'] ] = array( 'name' => $row['name'], 'total' => (int) $row['total'] );
			}
		}
		$s['report']['totals']     = $t;
		$s['report']['categories'] = (int) $this->source->get( 'wc/v3/products/categories', array( 'per_page' => 1 ) )['total'];
		$s['report']['tags']       = (int) $this->source->get( 'wc/v3/products/tags', array( 'per_page' => 1 ) )['total'];
		$guests                    = $this->source->get( 'wc/v3/orders', array( 'customer' => 0, 'per_page' => 1 ) );
		$s['report']['guest_orders'] = (int) $guests['total'];
		return $this->next( $s, 'attributes', __( 'Reading attributes', 'relaunch' ), 10 );
	}

	private function step_attributes( array $s ) {
		$global = array();
		foreach ( (array) $this->source->get( 'wc/v3/products/attributes' )['body'] as $a ) {
			$terms = array();
			$page  = 1;
			do {
				$res = $this->source->get( "wc/v3/products/attributes/{$a['id']}/terms", array( 'per_page' => 100, 'page' => $page, 'hide_empty' => false ) );
				foreach ( (array) $res['body'] as $term ) {
					$terms[] = array( 'name' => $term['name'], 'count' => (int) $term['count'] );
				}
				$page++;
			} while ( $res['total_pages'] && $page <= $res['total_pages'] && $page <= 20 );
			$global[] = array( 'id' => $a['id'], 'name' => $a['name'], 'slug' => $a['slug'], 'terms' => $terms );
		}
		$s['report']['global_attributes'] = $global;

		// Full category list, for the category mapping.
		$cats = array();
		$page = 1;
		do {
			$res = $this->source->get( 'wc/v3/products/categories', array( 'per_page' => 100, 'page' => $page ) );
			foreach ( (array) $res['body'] as $c ) {
				$cats[] = array( 'id' => (int) $c['id'], 'name' => wp_specialchars_decode( $c['name'] ), 'slug' => $c['slug'], 'parent' => (int) $c['parent'], 'count' => (int) $c['count'] );
			}
			$page++;
		} while ( $res['total_pages'] && $page <= $res['total_pages'] && $page <= 50 );
		$s['report']['category_list'] = $cats;

		return $this->next( $s, 'products', __( 'Reading products', 'relaunch' ), 15 );
	}

	private function step_products( array $s ) {
		$res = $this->source->get(
			'wc/v3/products',
			array( 'per_page' => self::PAGE_SIZE, 'page' => $s['page'], 'status' => 'any', 'orderby' => 'id', 'order' => 'asc' )
		);
		$acc      = &$s['acc'];
		$analyzer = FieldAnalyzer::from_state( $acc['fields'] );
		foreach ( (array) $res['body'] as $p ) {
			$acc['product_ids'][]                         = (int) $p['id'];
			$acc['types'][ $p['type'] ]                   = ( $acc['types'][ $p['type'] ] ?? 0 ) + 1;
			$acc['statuses'][ $p['status'] ]              = ( $acc['statuses'][ $p['status'] ] ?? 0 ) + 1;
			$acc['variations']                           += count( isset( $p['variations'] ) ? $p['variations'] : array() );
			foreach ( isset( $p['images'] ) ? $p['images'] : array() as $img ) {
				$acc['images'][ (int) $img['id'] ] = 1;
			}
			foreach ( isset( $p['attributes'] ) ? $p['attributes'] : array() as $attr ) {
				foreach ( $attr['options'] as $opt ) {
					if ( empty( $attr['id'] ) ) { // id 0 = per-product ("local") attribute
						$acc['local_attrs'][ $attr['name'] ][ $opt ] = ( $acc['local_attrs'][ $attr['name'] ][ $opt ] ?? 0 ) + 1;
					} else {
						$acc['global_usage'][ $attr['id'] ][ $opt ] = ( $acc['global_usage'][ $attr['id'] ][ $opt ] ?? 0 ) + 1;
					}
				}
			}
			$analyzer->add_product( isset( $p['meta_data'] ) ? $p['meta_data'] : array() );
			$acc['products_seen']++;
		}
		$acc['fields'] = $analyzer->state();

		$pages = max( 1, (int) $res['total_pages'] );
		if ( $s['page'] < $pages ) {
			$s['page']++;
			/* translators: 1: products read so far, 2: total products */
			$s['label']    = sprintf( __( 'Reading products: %1$d of %2$d', 'relaunch' ), $acc['products_seen'], (int) $res['total'] );
			$s['progress'] = 15 + (int) ( 70 * $s['page'] / $pages );
			return $s;
		}
		return $this->next( $s, 'orders', __( 'Counting orders per year', 'relaunch' ), 88 );
	}

	private function step_orders( array $s ) {
		$first = $this->source->get( 'wc/v3/orders', array( 'per_page' => 1, 'orderby' => 'date', 'order' => 'asc' ) );
		$last  = $this->source->get( 'wc/v3/orders', array( 'per_page' => 1, 'orderby' => 'date', 'order' => 'desc' ) );
		$years = array();
		if ( ! empty( $first['body'][0] ) ) {
			$from = (int) substr( $first['body'][0]['date_created'], 0, 4 );
			$to   = (int) substr( $last['body'][0]['date_created'], 0, 4 );
			for ( $y = $from; $y <= $to && $y - $from < 30; $y++ ) {
				$res         = $this->source->get( 'wc/v3/orders', array( 'per_page' => 1, 'after' => "$y-01-01T00:00:00", 'before' => ( $y + 1 ) . '-01-01T00:00:00' ) );
				$years[ $y ] = (int) $res['total'];
			}
			$s['report']['orders_first'] = $first['body'][0]['date_created'];
			$s['report']['orders_last']  = $last['body'][0]['date_created'];
		}
		$s['report']['orders_per_year'] = $years;
		return $this->next( $s, 'finish', __( 'Putting the report together', 'relaunch' ), 96 );
	}

	private function step_finish( array $s ) {
		$acc = $s['acc'];
		$r   = &$s['report'];

		$r['products_scanned']  = $acc['products_seen'];
		$r['product_types']     = $acc['types'];
		$r['product_statuses']  = $acc['statuses'];
		$r['variations']        = $acc['variations'];
		$r['images']            = count( $acc['images'] );
		$r['fields']            = FieldAnalyzer::from_state( $acc['fields'] )->report( $acc['product_ids'] );
		$r['local_attributes']  = self::local_attribute_report( $acc['local_attrs'] );
		foreach ( $r['global_attributes'] as &$ga ) {
			$ga['usage'] = isset( $acc['global_usage'][ $ga['id'] ] ) ? $acc['global_usage'][ $ga['id'] ] : array();
		}
		unset( $ga );
		$r['warnings']          = $this->warnings( $r );
		$r['finished_at']       = time();

		$s['acc']      = array(); // keep the stored option small
		$s['status']   = 'done';
		$s['progress'] = 100;
		$s['label']    = __( 'Done', 'relaunch' );
		return $s;
	}

	private function next( array $s, $step, $label, $progress ) {
		$s['step']     = $step;
		$s['page']     = 1;
		$s['label']    = $label;
		$s['progress'] = $progress;
		return $s;
	}

	// ---------- Helpers ----------

	/**
	 * Groups values that only differ in case or spaces ("Rood", "rood ", "ROOD").
	 */
	public static function local_attribute_report( array $local ) {
		$out = array();
		foreach ( $local as $name => $values ) {
			arsort( $values );
			$groups = array();
			foreach ( $values as $value => $count ) {
				$groups[ mb_strtolower( trim( $value ) ) ][] = $value;
			}
			$near = array_values( array_filter( $groups, function ( $g ) {
				return count( $g ) > 1;
			} ) );
			$out[] = array(
				'name'            => $name,
				'products'        => array_sum( $values ),
				'values'          => $values,
				'near_duplicates' => $near,
			);
		}
		return $out;
	}

	public static function order_storage( array $sys ) {
		// WooCommerce 8.x reports it under settings; older versions only had the posts table.
		foreach ( array( 'HPOS_enabled', 'hpos_enabled' ) as $k ) {
			if ( isset( $sys['settings'][ $k ] ) ) {
				return $sys['settings'][ $k ] ? 'hpos' : 'posts';
			}
		}
		if ( isset( $sys['settings']['order_datastore'] ) ) {
			return false !== stripos( $sys['settings']['order_datastore'], 'CustomOrders' ) ? 'hpos' : 'posts';
		}
		$version = isset( $sys['environment']['version'] ) ? $sys['environment']['version'] : '';
		return $version && version_compare( $version, '7.1', '<' ) ? 'posts' : 'unknown';
	}

	private function warnings( array $r ) {
		$w = array();
		foreach ( self::UNSUPPORTED as $key => list( $pattern, $label ) ) {
			$found = array_values( array_filter( $r['plugins'], function ( $p ) use ( $pattern ) {
				return preg_match( $pattern, $p['name'] );
			} ) );
			$w[] = array(
				'key'    => $key,
				'label'  => $label,
				'found'  => (bool) $found,
				'detail' => $found ? implode( ', ', wp_list_pluck( $found, 'name' ) ) : '',
			);
		}
		foreach ( $r['tables'] as $t ) {
			$w[] = array(
				'key'    => 'table',
				'label'  => sprintf( /* translators: %s: table name */ __( 'Custom table %s', 'relaunch' ), $t['name'] ),
				'found'  => true,
				'detail' => null !== $t['size_mb'] ? sprintf( '%s MB', number_format_i18n( $t['size_mb'], 2 ) ) : '',
			);
		}
		$w[] = array(
			'key'    => 'payment_tokens',
			'label'  => __( 'Saved payment cards', 'relaunch' ),
			'found'  => null,
			'detail' => __( 'Can\'t be checked with API keys. Never moved: customers re-enter cards once.', 'relaunch' ),
		);
		if ( ! empty( $r['store']['multisite'] ) ) {
			$w[] = array( 'key' => 'multisite', 'label' => __( 'Multisite', 'relaunch' ), 'found' => true, 'detail' => '' );
		}
		return $w;
	}
}
