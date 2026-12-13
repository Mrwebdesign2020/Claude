<?php
namespace Relaunch\Cli;

use Relaunch\Connection;
use Relaunch\Plugin;
use Relaunch\Mapping\Mapping;
use Relaunch\Migrate\IdMap;
use Relaunch\Migrate\Migrator;
use Relaunch\Migrate\Undo;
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
	 *
	 * [--set=<setting>]
	 * : Change a setting and save the mapping, e.g. --set=duplicate_sku=suffix or --set=existing=update.
	 */
	public function mapping( $args, $assoc ) {
		if ( ! Scanner::report() ) {
			WP_CLI::error( 'No scan yet. Run: wp relaunch scan' );
		}
		$m = Mapping::get();
		if ( ! empty( $assoc['set'] ) ) {
			list( $k, $v ) = array_pad( explode( '=', $assoc['set'], 2 ), 2, '' );
			$in             = $m;
			$in['settings'][ $k ] = $v;
			$clean = Mapping::sanitize( $in, $m );
			if ( ! isset( $m['settings'][ $k ] ) || $clean['settings'][ $k ] !== $v ) {
				WP_CLI::error( "Unknown setting or value: {$assoc['set']}" );
			}
			Mapping::save( $clean );
			WP_CLI::success( "Saved: $k = $v. Run the trial again before you migrate." );
			return;
		}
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

	/**
	 * Migrates products, customers and orders (with refunds and notes) to this store.
	 * Needs a clean trial on the current mapping. Safe to run again: it updates what it moved before.
	 */
	public function migrate( $args, $assoc ) {
		$source = Plugin::source();
		if ( ! $source ) {
			WP_CLI::error( 'Not connected.' );
		}
		$m = new Migrator( $source );
		$s = Migrator::state();
		if ( $s && 'paused' === $s['status'] ) {
			WP_CLI::log( "Resuming paused run {$s['run_id']}." );
			$s = $m->resume();
		} elseif ( $s && 'running' === $s['status'] ) {
			// A run whose last request died (closed terminal, PHP fatal): pick it up where it stopped.
			WP_CLI::log( "Continuing run {$s['run_id']}." );
		} else {
			try {
				$s = $m->start();
			} catch ( \RuntimeException $e ) {
				WP_CLI::error( $e->getMessage() );
			}
		}
		$label = '';
		while ( 'running' === $s['status'] ) {
			$s = $m->step();
			if ( $s['label'] !== $label ) {
				$label = $s['label'];
				WP_CLI::log( sprintf( '[%3d%%] %s', $s['progress'], $label ) );
			}
		}
		if ( 'error' === $s['status'] ) {
			WP_CLI::error( $s['error'] );
		}
		$this->print_run( $s );
		WP_CLI::success( sprintf( 'Run %s done in %ds. Undo with: wp relaunch undo %s', $s['run_id'], $s['finished_at'] - $s['started_at'], $s['run_id'] ) );
	}

	/**
	 * Deletes everything one run created on this store, and nothing else.
	 *
	 * <run>
	 * : Run id, from `wp relaunch runs`. Use "last" for the newest run that isn't undone yet.
	 *
	 * [--yes]
	 * : Don't ask.
	 */
	public function undo( $args, $assoc ) {
		$run = $args[0];
		if ( 'last' === $run ) {
			$run = '';
			foreach ( Migrator::runs() as $id => $r ) {
				if ( 'undone' !== $r['status'] ) {
					$run = (string) $id;
					break;
				}
			}
			if ( '' === $run ) {
				WP_CLI::error( 'No run left to undo.' );
			}
		}
		WP_CLI::confirm( "Delete everything run $run created on this store?", $assoc );
		$u = new Undo();
		try {
			$s = $u->start( $run );
		} catch ( \RuntimeException $e ) {
			WP_CLI::error( $e->getMessage() );
		}
		while ( 'running' === $s['status'] ) {
			$s = $u->step();
		}
		$parts = array();
		foreach ( $s['deleted'] as $type => $n ) {
			$parts[] = "$n $type";
		}
		WP_CLI::success( "Run $run undone. Deleted: " . ( $parts ? implode( ', ', $parts ) : 'nothing' ) . '.' );
	}

	/**
	 * Compares the old store with this one: counts per type and order status, and per year the
	 * orders, order total and refunds; the links; a 10-order spot check; and the field-level
	 * check, which compares a sample of products, customers and orders value by value. Exits
	 * with an error when anything differs.
	 *
	 * [--sample=<sample>]
	 * : Items per type for the field-level check, or "all".
	 * ---
	 * default: 20
	 * ---
	 *
	 * [--format=<format>]
	 * : table or json.
	 * ---
	 * default: table
	 * ---
	 */
	public function check( $args, $assoc ) {
		$source = Plugin::source();
		if ( ! $source ) {
			WP_CLI::error( 'Not connected.' );
		}
		$sample = 'all' === $assoc['sample'] ? 'all' : max( 1, (int) $assoc['sample'] );
		$c      = new \Relaunch\Check\Check( $source );
		$s      = $c->start( $sample );
		while ( 'running' === $s['status'] ) {
			$s = $c->step();
		}
		if ( 'error' === $s['status'] ) {
			WP_CLI::error( $s['error'] );
		}
		if ( 'json' === $assoc['format'] ) {
			WP_CLI::line( wp_json_encode( $s['rows'] ) );
		} else {
			$rows = array_map( function ( $r ) {
				$f = function ( $v ) use ( $r ) {
					return $r['money'] ? number_format( $v / 100, 2, '.', '' ) : $v;
				};
				return array( 'what' => $r['label'], 'old' => $f( $r['old'] ), 'new' => $f( $r['new'] ), 'ok' => $r['ok'] ? 'yes' : 'NO' );
			}, $s['rows'] );
			WP_CLI\Utils\format_items( 'table', $rows, array( 'what', 'old', 'new', 'ok' ) );
		}
		if ( ! empty( $s['field_diffs'] ) && 'json' !== $assoc['format'] ) {
			WP_CLI::log( 'Field-level differences:' );
			$diffs = array_map( function ( $d ) {
				return array(
					'item'      => $d['type'] . ' ' . $d['ref'],
					'field'     => $d['label'],
					'old store' => mb_strimwidth( $d['old'], 0, 40, '…' ),
					'this store' => mb_strimwidth( $d['new'], 0, 40, '…' ),
					'found in'  => $d['found_label'],
				);
			}, $s['field_diffs'] );
			WP_CLI\Utils\format_items( 'table', $diffs, array( 'item', 'field', 'old store', 'this store', 'found in' ) );
			if ( ! empty( $s['field_diffs_more'] ) ) {
				WP_CLI::log( sprintf( 'And %d more.', $s['field_diffs_more'] ) );
			}
		}
		WP_CLI::log( sprintf( 'Emails held back during runs: %d', $s['mail_blocked'] ) );
		if ( $s['mismatches'] ) {
			WP_CLI::error( sprintf( '%d numbers differ.', $s['mismatches'] ) );
		}
		WP_CLI::success( 'Everything matches.' );
	}

	/**
	 * Sync until go-live: copies orders, customers and stock that are new or changed on the old
	 * store since the last sync. Without options it runs one sync now (sync must be on).
	 *
	 * [--enable]
	 * : Switch sync on (every 15 minutes through WP-Cron) and run the first sync.
	 *
	 * [--disable]
	 * : Switch sync off. Emails come back on.
	 *
	 * [--status]
	 * : Show where sync stands and the go-live checklist.
	 *
	 * [--done=<item>]
	 * : Tick a go-live step you did by hand: maintenance, redirects, domain or test_order.
	 *
	 * [--not-done=<item>]
	 * : Untick one of those steps.
	 */
	public function sync( $args, $assoc ) {
		$sync = \Relaunch\Sync\Sync::class;
		foreach ( array( 'done' => true, 'not-done' => false ) as $flag => $done ) {
			if ( isset( $assoc[ $flag ] ) ) {
				$item = sanitize_key( $assoc[ $flag ] );
				$list = $sync::checklist();
				if ( ! isset( $list[ $item ] ) || ! $list[ $item ][3] ) {
					WP_CLI::error( sprintf( 'Not a step you tick by hand. Those are: %s.', implode( ', ', array_keys( array_filter( $list, function ( $i ) {
						return $i[3];
					} ) ) ) ) );
				}
				$sync::set_check( $item, $done );
				WP_CLI::success( sprintf( '%s: %s.', $list[ $item ][0], $done ? 'done' : 'not done' ) );
				return;
			}
		}
		if ( ! empty( $assoc['disable'] ) ) {
			$sync::disable();
			WP_CLI::success( 'Sync is off. Emails are back on.' );
			return;
		}
		if ( ! empty( $assoc['status'] ) ) {
			$s = $sync::state();
			WP_CLI::log( sprintf( 'Sync: %s. Last synced: %s. Since: %s UTC. Conflicts: %d.', $s['enabled'] ? 'on' : 'off', $s['last_at'] ? wp_date( 'Y-m-d H:i', $s['last_at'] ) : 'never', $s['since'] ?: '-', count( $s['conflicts'] ) ) );
			$rows = array();
			foreach ( $sync::checklist() as $key => $item ) {
				$rows[] = array( 'key' => $key, 'step' => $item[0], 'done' => $item[2] ? wp_date( 'Y-m-d H:i', $item[2] ) : '', 'how' => $item[3] ? 'by hand' : 'ticks itself' );
			}
			WP_CLI\Utils\format_items( 'table', $rows, array( 'key', 'step', 'done', 'how' ) );
			return;
		}
		$source = Plugin::source();
		if ( ! $source ) {
			WP_CLI::error( 'Not connected.' );
		}
		try {
			if ( ! empty( $assoc['enable'] ) ) {
				$sync::enable();
			}
			$job = new $sync( $source );
			$s   = $sync::state();
			$s   = 'running' === $s['status'] ? $s : $job->start();
		} catch ( \RuntimeException $e ) {
			WP_CLI::error( $e->getMessage() );
		}
		while ( 'running' === $s['status'] ) {
			$s = $job->step();
		}
		if ( 'error' === $s['status'] ) {
			WP_CLI::error( $s['error'] );
		}
		$h = $s['history'][0];
		foreach ( $h['counts'] as $type => $c ) {
			$parts = array();
			foreach ( $c as $what => $n ) {
				$parts[] = "$n $what";
			}
			WP_CLI::log( sprintf( '%-10s %s', $type, implode( ', ', $parts ) ) );
		}
		foreach ( $h['log'] as $l ) {
			WP_CLI::log( "  {$l[0]}: {$l[1]}" );
		}
		WP_CLI::success( sprintf( 'Synced in %ds.%s', $h['seconds'], $s['conflicts'] ? ' Conflicts: ' . count( $s['conflicts'] ) : '' ) );
	}

	/**
	 * Prints the redirects from the last check: old product and category URLs → new.
	 *
	 * [--format=<format>]
	 * : csv, redirection, rankmath, htaccess or nginx.
	 * ---
	 * default: csv
	 * ---
	 */
	public function redirects( $args, $assoc ) {
		$data = \Relaunch\Redirects\Redirects::get();
		if ( ! $data ) {
			WP_CLI::error( 'Run wp relaunch check first: it builds the redirects.' );
		}
		if ( ! isset( \Relaunch\Redirects\Redirects::FORMATS[ $assoc['format'] ] ) ) {
			WP_CLI::error( 'Unknown format. Use csv, redirection, rankmath, htaccess or nginx.' );
		}
		echo \Relaunch\Redirects\Redirects::export( $assoc['format'], $data['rows'] ); // phpcs:ignore
	}

	/**
	 * Writes the check as a PDF report.
	 *
	 * <file>
	 * : Where to write the PDF.
	 */
	public function pdf( $args, $assoc ) {
		$pdf = \Relaunch\Report\Report::pdf();
		if ( ! $pdf ) {
			WP_CLI::error( 'Run wp relaunch check first.' );
		}
		file_put_contents( $args[0], $pdf ); // phpcs:ignore
		WP_CLI::success( sprintf( 'Report written to %s (%d KB).', $args[0], ceil( strlen( $pdf ) / 1024 ) ) );
	}

	/**
	 * Lists migration runs.
	 */
	public function runs( $args, $assoc ) {
		$rows = array();
		foreach ( Migrator::runs() as $r ) {
			$c      = $r['counts'];
			$rows[] = array(
				'run'        => $r['id'],
				'started'    => wp_date( 'Y-m-d H:i', $r['started_at'] ),
				'status'     => $r['status'],
				'products'   => ( $c['product']['created'] ?? 0 ) . ' new, ' . ( $c['product']['updated'] ?? 0 ) . ' updated',
				'variations' => ( $c['variation']['created'] ?? 0 ) + ( $c['variation']['updated'] ?? 0 ),
				'images'     => ( $c['image']['created'] ?? 0 ) . ' new, ' . ( $c['image']['reused'] ?? 0 ) . ' reused',
				'customers'  => ( $c['customer']['created'] ?? 0 ) . ' new, ' . ( $c['customer']['matched'] ?? 0 ) . ' matched',
				'orders'     => ( $c['order']['created'] ?? 0 ) . ' new, ' . ( $c['order']['updated'] ?? 0 ) . ' updated',
				'in map'     => IdMap::count_run( $r['id'] ),
			);
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'run', 'started', 'status', 'products', 'variations', 'images', 'customers', 'orders', 'in map' ) );
	}

	private function print_run( array $s ) {
		$rows = array();
		foreach ( $s['counts'] as $type => $c ) {
			$rows[] = array( 'type' => $type ) + array_merge( array( 'created' => 0, 'updated' => 0, 'reused' => 0, 'matched' => 0 ), $c );
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'type', 'created', 'updated', 'reused', 'matched' ) );
		$types = $s['log_counts'] ?? array_count_values( array_column( $s['log'], 0 ) );
		foreach ( $types as $t => $n ) {
			$ex = array_values( array_filter( $s['log'], function ( $l ) use ( $t ) {
				return $l[0] === $t;
			} ) );
			WP_CLI::warning( "$t ($n): " . $ex[0][1] );
		}
	}
}
