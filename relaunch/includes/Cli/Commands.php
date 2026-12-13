<?php
namespace Relaunch\Cli;

use Relaunch\Connection;
use Relaunch\Plugin;
use Relaunch\Mapping\Mapping;
use Relaunch\Scan\Scanner;
use Relaunch\Trial\TrialRun;
use Relaunch\Source\RestSource;
use Relaunch\Source\SourceException;
use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Relaunch from the terminal: connect, scan and read the report.
 */
class Commands {

	/**
	 * Connects to the old store with read-only WooCommerce REST API keys.
	 *
	 * ## OPTIONS
	 *
	 * --store=<url>
	 * : Old store address (HTTPS; plain HTTP only for localhost and *.test).
	 *
	 * --key=<consumer_key>
	 * : Consumer key (ck_…).
	 *
	 * --secret=<consumer_secret>
	 * : Consumer secret (cs_…).
	 *
	 * ## EXAMPLES
	 *
	 *     wp relaunch connect --store=https://oldstore.nl --key=ck_... --secret=cs_...
	 */
	public function connect( $args, $assoc ) {
		try {
			RestSource::check_url( $assoc['store'] );
			$source = new RestSource( $assoc['store'], $assoc['key'], $assoc['secret'] );
			$style  = $source->detect_rest_style();
			$index  = $source->index();
			$sys    = $source->get( 'wc/v3/system_status' )['body'];
			$ro     = $source->is_read_only();
		} catch ( SourceException $e ) {
			WP_CLI::error( $e->getMessage() );
		}
		if ( false === $ro ) {
			WP_CLI::error( 'These keys can write to the old store. Make a key with Permissions: Read.' );
		}
		Connection::save(
			array(
				'url'          => untrailingslashit( $assoc['store'] ),
				'key'          => $assoc['key'],
				'secret'       => $assoc['secret'],
				'method'       => 'rest',
				'rest_style'   => $style,
				'read_only'    => $ro,
				'connected_at' => time(),
				'info'         => array(
					'name'        => $index['name'] ?? '',
					'wc_version'  => $sys['environment']['version'] ?? '',
					'wp_version'  => $sys['environment']['wp_version'] ?? '',
					'php_version' => $sys['environment']['php_version'] ?? '',
					'storage'     => array( 'hpos' => 'HPOS (order tables)', 'posts' => 'Posts table (legacy)', 'unknown' => 'Unknown' )[ Scanner::order_storage( $sys ) ],
				),
			)
		);
		WP_CLI::success( sprintf( 'Connected to %s (WooCommerce %s). Key is %s.', $index['name'] ?? $assoc['store'], $sys['environment']['version'] ?? '?', true === $ro ? 'read-only' : 'of unknown permissions' ) );
	}

	/**
	 * Scans the old store (read-only) and prints a short summary.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : summary (default) or json for the full report.
	 * ---
	 * default: summary
	 * ---
	 */
	public function scan( $args, $assoc ) {
		$source = Plugin::source();
		if ( ! $source ) {
			WP_CLI::error( 'Not connected. Run: wp relaunch connect --store=... --key=... --secret=...' );
		}
		$scanner = new Scanner( $source );
		$state   = $scanner->start();
		$label   = '';
		while ( 'running' === $state['status'] ) {
			$state = $scanner->step();
			if ( $state['label'] !== $label ) {
				$label = $state['label'];
				WP_CLI::log( sprintf( '[%3d%%] %s', $state['progress'], $label ) );
			}
		}
		if ( 'error' === $state['status'] ) {
			WP_CLI::error( $state['error'] );
		}
		$this->report( array(), $assoc );
	}

	/**
	 * Prints the last scan report.
	 *
	 * [--format=<format>]
	 * : summary (default) or json.
	 * ---
	 * default: summary
	 * ---
	 *
	 * @subcommand scan-report
	 */
	public function report( $args, $assoc ) {
		$r = Scanner::report();
		if ( ! $r ) {
			WP_CLI::error( 'No finished scan yet. Run: wp relaunch scan' );
		}
		if ( 'json' === ( $assoc['format'] ?? 'summary' ) ) {
			WP_CLI::line( wp_json_encode( $r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
			return;
		}
		$sum = function ( $rows ) {
			return array_sum( wp_list_pluck( $rows, 'total' ) );
		};
		WP_CLI::log( sprintf( 'Store: %s · WooCommerce %s · WordPress %s · PHP %s · orders in %s', $r['store']['url'], $r['store']['wc_version'], $r['store']['wp_version'], $r['store']['php_version'], $r['store']['order_storage'] ) );
		WP_CLI::log( sprintf( 'Products %d (%s) · variations %d · images %d', $r['products_scanned'], http_build_query( $r['product_types'], '', ', ' ), $r['variations'], $r['images'] ) );
		WP_CLI::log( sprintf( 'Customers %d · orders %d (guest %d) · coupons %d · reviews %d · categories %d · tags %d', $sum( $r['totals']['customers'] ), $sum( $r['totals']['orders'] ), $r['guest_orders'], $sum( $r['totals']['coupons'] ), $sum( $r['totals']['reviews'] ), $r['categories'], $r['tags'] ) );
		WP_CLI::log( 'Orders per year: ' . http_build_query( $r['orders_per_year'], '', ', ' ) );
		$rows = array_map( function ( $f ) {
			return array(
				'field'   => $f['key'],
				'filled'  => $f['fill_rate'] . '%',
				'type'    => $f['type_label'],
				'source'  => $f['source'] ?: 'Unknown',
				'samples' => mb_strimwidth( implode( ' | ', $f['samples'] ), 0, 60, '…' ),
			);
		}, $r['fields'] );
		WP_CLI\Utils\format_items( 'table', $rows, array( 'field', 'filled', 'type', 'source', 'samples' ) );
		foreach ( $r['local_attributes'] as $a ) {
			foreach ( $a['near_duplicates'] as $g ) {
				WP_CLI::warning( sprintf( 'Attribute "%s": %d spellings of one value: "%s"', $a['name'], count( $g ), implode( '", "', $g ) ) );
			}
		}
		foreach ( $r['warnings'] as $w ) {
			if ( true === $w['found'] ) {
				WP_CLI::warning( 'Not moved in version 1: ' . $w['label'] . ( $w['detail'] ? " ({$w['detail']})" : '' ) );
			}
		}
	}

	/**
	 * Shows the current mapping: suggestions plus anything you changed.
	 *
	 * [--format=<format>]
	 * : table (default) or json.
	 * ---
	 * default: table
	 * ---
	 */
	public function mapping( $args, $assoc ) {
		if ( ! Scanner::report() ) {
			WP_CLI::error( 'No scan yet. Run: wp relaunch scan' );
		}
		$m = Mapping::get();
		if ( 'json' === $assoc['format'] ) {
			WP_CLI::line( wp_json_encode( $m, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
			return;
		}
		$rows = array();
		foreach ( $m['fields'] as $key => $f ) {
			$params = $f['params'];
			if ( isset( $params['values'] ) ) {
				$params = array_map( function ( $o, $n ) {
					return "$o→" . ( '' === $n ? '?' : $n );
				}, array_keys( $params['values'] ), $params['values'] );
			} elseif ( isset( $params['parts'] ) ) {
				$params = array_filter( $params['parts'] );
			}
			$rows[] = array(
				'field'      => $key,
				'target'     => $f['target'] ?: '(choose)',
				'transform'  => $f['transform'],
				'confidence' => $f['confidence'],
				'params'     => mb_strimwidth( is_array( $params ) ? implode( ', ', $params ) : '', 0, 70, '…' ),
			);
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'field', 'target', 'transform', 'confidence', 'params' ) );
		$rows = array();
		foreach ( $m['attributes'] as $id => $a ) {
			$rows[] = array(
				'attribute' => $id,
				'target'    => $a['target'],
				'values'    => mb_strimwidth( implode( ', ', array_map( function ( $o, $n ) {
					return "$o→" . ( '' === $n ? '?' : $n );
				}, array_keys( $a['values'] ), $a['values'] ) ), 0, 90, '…' ),
			);
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'attribute', 'target', 'values' ) );
		$cats = array_count_values( array_map( function ( $t ) {
			return ctype_digit( (string) $t ) ? 'matched' : $t;
		}, $m['categories'] ) );
		WP_CLI::log( 'Categories: ' . implode( ', ', array_map( function ( $k, $v ) {
			return "$v $k";
		}, array_keys( $cats ), $cats ) ) );
	}

	/**
	 * Runs the trial: every product, customer and order through the mapping. Writes nothing.
	 *
	 * [--format=<format>]
	 * : table (default) or json.
	 * ---
	 * default: table
	 * ---
	 */
	public function trial( $args, $assoc ) {
		$source = Plugin::source();
		if ( ! $source || ! Scanner::report() ) {
			WP_CLI::error( 'Connect and scan first.' );
		}
		$trial = new TrialRun( $source );
		$state = $trial->start();
		$label = '';
		while ( 'running' === $state['status'] ) {
			$state = $trial->step();
			if ( $state['label'] !== $label ) {
				$label = $state['label'];
				WP_CLI::log( sprintf( '[%3d%%] %s', $state['progress'], $label ) );
			}
		}
		if ( 'error' === $state['status'] ) {
			WP_CLI::error( $state['error'] );
		}
		$r = TrialRun::report();
		if ( 'json' === $assoc['format'] ) {
			WP_CLI::line( wp_json_encode( $r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
			return;
		}
		WP_CLI::log( sprintf( '%d products, %d variations, %d customers, %d orders, %d images. %ds.', $r['products'], $r['variations'], $r['customers'], $r['orders'], $r['images'], $r['seconds'] ) );
		$types = TrialRun::problem_types( $r['settings'] );
		$rows  = array();
		foreach ( $r['problems'] as $type => $p ) {
			$rows[] = array(
				'severity' => $types[ $type ][0],
				'problem'  => $types[ $type ][1],
				'count'    => $p['count'],
				'examples' => mb_strimwidth( implode( ' | ', $p['examples'] ), 0, 90, '…' ),
			);
		}
		usort( $rows, function ( $a, $b ) {
			$o = array( 'error' => 0, 'warn' => 1, 'info' => 2 );
			return $o[ $a['severity'] ] - $o[ $b['severity'] ];
		} );
		WP_CLI\Utils\format_items( 'table', $rows, array( 'severity', 'problem', 'count', 'examples' ) );
		if ( $r['errors'] ) {
			WP_CLI::warning( sprintf( '%d blocking problems.', $r['errors'] ) );
		} else {
			WP_CLI::success( 'No blocking problems.' );
		}
	}
}
