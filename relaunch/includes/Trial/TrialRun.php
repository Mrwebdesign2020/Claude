<?php
namespace Relaunch\Trial;

use Relaunch\Mapping\Mapper;
use Relaunch\Mapping\Mapping;
use Relaunch\Migrate\IdMap;
use Relaunch\Mapping\Targets;
use Relaunch\Scan\Scanner;
use Relaunch\Source\SourceException;
use Relaunch\Source\SourceInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Runs the whole migration in memory, in small steps, and reports what would be created and
 * every problem. Writes nothing to either store: GET requests to the old store, reads on the new one.
 */
class TrialRun {

	const OPTION        = 'relaunch_trial';
	const PAGE          = 50;
	const MAX_ITEMS     = 2000; // problem rows kept for the CSV
	const IMAGE_BATCH   = 20;
	const VARIABLE_STEP = 10;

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

	/**
	 * What each problem means and what the migration will do about it.
	 */
	public static function problem_types( array $settings = array() ) {
		$suffix = isset( $settings['duplicate_sku'] ) && 'suffix' === $settings['duplicate_sku'];
		return array(
			'required_empty'   => array( 'error', __( 'Required field empty', 'relaunch' ), __( 'Blocks the migration', 'relaunch' ) ),
			'duplicate_sku'    => $suffix
				? array( 'warn', __( 'Duplicate SKU', 'relaunch' ), __( 'Second product gets -2 added to its SKU', 'relaunch' ) )
				: array( 'error', __( 'Duplicate SKU', 'relaunch' ), __( 'Blocks the migration', 'relaunch' ) ),
			'sku_on_new_store' => array( 'error', __( 'SKU already used on the new store', 'relaunch' ), __( 'Blocks the migration (or choose "update them" in the mapping)', 'relaunch' ) ),
			'duplicate_gtin'   => array( 'warn', __( 'Duplicate GTIN / EAN', 'relaunch' ), __( 'Only the first product gets it; the others are left without', 'relaunch' ) ),
			'image_missing'    => array( 'warn', __( 'Image not found', 'relaunch' ), __( 'Product without that image', 'relaunch' ) ),
			'attr_no_match'    => array( 'warn', __( 'Attribute value with no match', 'relaunch' ), __( 'Value left empty', 'relaunch' ) ),
			'value_no_match'   => array( 'warn', __( 'Field value with no match', 'relaunch' ), __( 'Value left out', 'relaunch' ) ),
			'transform_failed' => array( 'warn', __( 'Value could not be converted', 'relaunch' ), __( 'Field left empty', 'relaunch' ) ),
			'unmapped_field'   => array( 'info', __( 'Field not mapped', 'relaunch' ), __( 'Not moved', 'relaunch' ) ),
			'no_category'      => array( 'info', __( 'Product loses all categories', 'relaunch' ), __( 'Goes to Uncategorized', 'relaunch' ) ),
			'deleted_product'  => array( 'info', __( 'Order refers to deleted product', 'relaunch' ), __( 'Kept as a text line', 'relaunch' ) ),
			'email_on_new'     => array( 'info', __( 'Customer email already on the new store', 'relaunch' ), __( 'Orders linked to the existing account', 'relaunch' ) ),
		);
	}

	public function start() {
		$mapping = Mapping::get();
		$state   = array(
			'status'       => 'running',
			'started_at'   => time(),
			'step'         => 'products',
			'page'         => 1,
			'label'        => __( 'Checking products', 'relaunch' ),
			'progress'     => 0,
			'mapping_hash' => Mapping::hash( $mapping ),
			'acc'          => array(
				'products'   => 0,
				'variations' => 0,
				'skus'       => array(),
				'gtins'      => array(),
				'ids'        => array(),
				'variable'   => array(),
				'images'     => array(),
				'cats_new'   => array(),
				'terms_new'  => array(),
				'customers'  => 0,
				'orders'     => 0,
				'refunds'    => 0,
				'unmapped'   => array(),
				'unmatched'  => array(),
				'attr_unmatched' => array(),
			),
			'problems'     => array(),
			'report'       => array(),
		);
		$this->save( $state );
		return $state;
	}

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

	private function problem( array &$s, $type, $example, $item = null ) {
		if ( ! isset( $s['problems'][ $type ] ) ) {
			$s['problems'][ $type ] = array( 'count' => 0, 'examples' => array(), 'items' => array() );
		}
		$p = &$s['problems'][ $type ];
		$p['count']++;
		if ( count( $p['examples'] ) < 3 && ! in_array( $example, $p['examples'], true ) ) {
			$p['examples'][] = $example;
		}
		if ( count( $p['items'] ) < self::MAX_ITEMS ) {
			$p['items'][] = null === $item ? $example : $item;
		}
	}

	// ---------- Steps ----------

	private function step_products( array $s ) {
		$mapping = Mapping::get();
		$report  = Scanner::report();
		$mapper  = new Mapper( $mapping, Targets::attributes(), Targets::categories(), isset( $report['category_list'] ) ? $report['category_list'] : array() );
		$res     = $this->source->get( 'wc/v3/products', array( 'per_page' => self::PAGE, 'page' => $s['page'], 'status' => 'any', 'orderby' => 'id', 'order' => 'asc' ) );
		$acc     = &$s['acc'];

		foreach ( (array) $res['body'] as $p ) {
			$acc['products']++;
			$acc['ids'][] = (int) $p['id'];
			$label        = sprintf( '#%d %s', $p['id'], $p['name'] );
			if ( '' !== (string) $p['sku'] ) {
				$acc['skus'][ $p['sku'] ][] = $label;
			}
			if ( 'variable' === $p['type'] ) {
				$acc['variable'][] = (int) $p['id'];
				foreach ( $p['variations'] as $vid ) {
					$acc['ids'][] = (int) $vid;
				}
			}
			foreach ( $p['images'] as $img ) {
				if ( ! empty( $img['src'] ) && ! isset( $acc['images'][ $img['src'] ] ) ) {
					$acc['images'][ $img['src'] ] = $label;
				}
			}
			foreach ( $p['categories'] as $c ) {
				if ( 'create' === ( $mapping['categories'][ $c['id'] ] ?? 'create' ) ) {
					$acc['cats_new'][ $c['id'] ] = 1;
				}
			}

			$plan = $mapper->product( $p );
			foreach ( $plan['fields'] as $f ) {
				if ( 'core:global_unique_id' === $f['target'] && '' !== (string) $f['raw'] ) {
					$acc['gtins'][ (string) $f['raw'] ][] = $label;
				}
			}
			foreach ( $plan['attributes'] as $a ) {
				$whole_new = __( 'new global attribute', 'relaunch' ) === $a['target'];
				foreach ( $a['values'] as $new ) {
					if ( is_string( $new ) && '' !== $new && ( $whole_new || 0 === strpos( $new, __( 'new: ', 'relaunch' ) ) ) ) {
						$acc['terms_new'][ $a['old'] . '|' . $new ] = 1;
					}
				}
			}
			foreach ( $plan['problems'] as $pr ) {
				list( $type, $msg ) = $pr;
				$extra              = isset( $pr[2] ) ? $pr[2] : array();
				if ( 'unmapped_field' === $type ) {
					$acc['unmapped'][ $msg ] = ( $acc['unmapped'][ $msg ] ?? 0 ) + 1;
					continue;
				}
				if ( 'value_no_match' === $type ) {
					foreach ( $extra['missing'] as $v ) {
						$acc['unmatched'][ $extra['field'] ][ $v ] = ( $acc['unmatched'][ $extra['field'] ][ $v ] ?? 0 ) + 1;
					}
				}
				if ( 'attr_no_match' === $type ) {
					$acc['attr_unmatched'][ $extra['attr'] ][ $extra['value'] ] = ( $acc['attr_unmatched'][ $extra['attr'] ][ $extra['value'] ] ?? 0 ) + 1;
				}
				$this->problem( $s, $type, "$label · $msg" );
			}
		}

		$pages = max( 1, (int) $res['total_pages'] );
		if ( $s['page'] < $pages ) {
			$s['page']++;
			/* translators: 1: done, 2: total */
			$s['label']    = sprintf( __( 'Checking products: %1$d of %2$d', 'relaunch' ), $acc['products'], (int) $res['total'] );
			$s['progress'] = (int) ( 40 * $s['page'] / $pages );
			return $s;
		}
		return $this->next( $s, 'variations', __( 'Checking variations', 'relaunch' ), 40 );
	}

	private function step_variations( array $s ) {
		$acc   = &$s['acc'];
		$batch = array_slice( $acc['variable'], ( $s['page'] - 1 ) * self::VARIABLE_STEP, self::VARIABLE_STEP );
		foreach ( $batch as $pid ) {
			$page = 1;
			do {
				$res = $this->source->get( "wc/v3/products/$pid/variations", array( 'per_page' => 100, 'page' => $page ) );
				foreach ( (array) $res['body'] as $v ) {
					$acc['variations']++;
					if ( '' !== (string) $v['sku'] ) {
						$acc['skus'][ $v['sku'] ][] = sprintf( '#%d variation of #%d', $v['id'], $pid );
					}
					if ( ! empty( $v['image']['src'] ) && ! isset( $acc['images'][ $v['image']['src'] ] ) ) {
						$acc['images'][ $v['image']['src'] ] = sprintf( '#%d variation of #%d', $v['id'], $pid );
					}
				}
				$page++;
			} while ( $res['total_pages'] && $page <= $res['total_pages'] );
		}
		if ( $s['page'] * self::VARIABLE_STEP < count( $acc['variable'] ) ) {
			$s['page']++;
			return $s;
		}
		return $this->next( $s, 'images', __( 'Checking images', 'relaunch' ), 50 );
	}

	/**
	 * HEAD request per image, 20 at a time in parallel. Only checks the image exists.
	 */
	private function step_images( array $s ) {
		$urls  = array_keys( $s['acc']['images'] );
		$batch = array_slice( $urls, ( $s['page'] - 1 ) * self::IMAGE_BATCH, self::IMAGE_BATCH );
		if ( $batch ) {
			$requests = array();
			foreach ( $batch as $i => $url ) {
				$requests[ $i ] = array( 'url' => $url, 'type' => 'HEAD', 'options' => array( 'timeout' => 15, 'follow_redirects' => true ) );
			}
			$responses = \WpOrg\Requests\Requests::request_multiple( $requests, array( 'verify' => ABSPATH . WPINC . '/certificates/ca-bundle.crt' ) );
			foreach ( $batch as $i => $url ) {
				$r      = $responses[ $i ];
				$status = $r instanceof \WpOrg\Requests\Response ? (int) $r->status_code : 0;
				// WordPress answers a missing upload with a "guessed" page (301, then 200 HTML), so only an image counts.
				$type = $status ? (string) $r->headers['content-type'] : '';
				if ( $status && $status < 400 && $type && 0 !== stripos( $type, 'image/' ) ) {
					$status = 404;
				}
				if ( $status >= 400 || 0 === $status ) {
					$path = (string) wp_parse_url( $url, PHP_URL_PATH );
					$this->problem( $s, 'image_missing', sprintf( '%s · %s (%s)', $s['acc']['images'][ $url ], $path, $status ? $status : __( 'no answer', 'relaunch' ) ) );
				}
			}
		}
		$done = $s['page'] * self::IMAGE_BATCH;
		if ( $done < count( $urls ) ) {
			$s['page']++;
			/* translators: 1: done, 2: total */
			$s['label']    = sprintf( __( 'Checking images: %1$d of %2$d', 'relaunch' ), $done, count( $urls ) );
			$s['progress'] = 50 + (int) ( 15 * $done / max( 1, count( $urls ) ) );
			return $s;
		}
		return $this->next( $s, 'customers', __( 'Checking customers', 'relaunch' ), 65 );
	}

	private function step_customers( array $s ) {
		$res = $this->source->get( 'wc/v3/customers', array( 'per_page' => 100, 'page' => $s['page'], 'role' => 'all', 'orderby' => 'id' ) );
		foreach ( (array) $res['body'] as $c ) {
			$s['acc']['customers']++;
			if ( ! empty( $c['email'] ) && email_exists( $c['email'] ) ) {
				$this->problem( $s, 'email_on_new', sprintf( '#%d %s', $c['id'], $c['email'] ) );
			}
		}
		if ( $s['page'] < max( 1, (int) $res['total_pages'] ) ) {
			$s['page']++;
			return $s;
		}
		return $this->next( $s, 'orders', __( 'Checking orders', 'relaunch' ), 75 );
	}

	private function step_orders( array $s ) {
		$res = $this->source->get( 'wc/v3/orders', array( 'per_page' => 100, 'page' => $s['page'], 'orderby' => 'id', 'order' => 'asc' ) );
		$ids = array_flip( $s['acc']['ids'] );
		foreach ( (array) $res['body'] as $o ) {
			$s['acc']['orders']++;
			$s['acc']['refunds'] += count( isset( $o['refunds'] ) ? $o['refunds'] : array() );
			foreach ( $o['line_items'] as $line ) {
				$pid = (int) ( $line['variation_id'] ? $line['variation_id'] : $line['product_id'] );
				if ( ! $pid || ! isset( $ids[ $pid ] ) ) {
					$this->problem( $s, 'deleted_product', sprintf( 'Order #%s · "%s"', $o['number'], $line['name'] ) );
				}
			}
		}
		$pages = max( 1, (int) $res['total_pages'] );
		if ( $s['page'] < $pages ) {
			$s['page']++;
			/* translators: 1: done, 2: total */
			$s['label']    = sprintf( __( 'Checking orders: %1$d of %2$d', 'relaunch' ), $s['acc']['orders'], (int) $res['total'] );
			$s['progress'] = 75 + (int) ( 20 * $s['page'] / $pages );
			return $s;
		}
		return $this->next( $s, 'finish', __( 'Putting the report together', 'relaunch' ), 97 );
	}

	private function step_finish( array $s ) {
		global $wpdb;
		$acc     = $s['acc'];
		$mapping = Mapping::get();

		// Duplicate SKUs on the old store.
		foreach ( $acc['skus'] as $sku => $who ) {
			if ( count( $who ) > 1 ) {
				$this->problem( $s, 'duplicate_sku', sprintf( '%s on %s', $sku, implode( ' and ', $who ) ) );
			}
		}
		// WooCommerce 9.2+ refuses a GTIN that another product already has.
		foreach ( $acc['gtins'] as $gtin => $who ) {
			if ( count( $who ) > 1 ) {
				$this->problem( $s, 'duplicate_gtin', sprintf( '%s on %s', $gtin, implode( ' and ', array_slice( $who, 0, 3 ) ) . ( count( $who ) > 3 ? sprintf( ' (+%d)', count( $who ) - 3 ) : '' ) ) );
				$s['problems']['duplicate_gtin']['count'] += count( $who ) - 2;
			}
		}
		$acc['gtins'] = array();
		// SKUs that already exist on the new store.
		if ( 'update' !== $mapping['settings']['existing'] ) {
			$ours = array_flip( array_merge( array_values( IdMap::get_many( 'product', $acc['ids'] ) ), array_values( IdMap::get_many( 'variation', $acc['ids'] ) ) ) );
			foreach ( array_chunk( array_keys( $acc['skus'] ), 200 ) as $chunk ) {
				$in    = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
				$found = $wpdb->get_results( $wpdb->prepare( "SELECT product_id, sku FROM {$wpdb->prefix}wc_product_meta_lookup WHERE sku IN ($in)", $chunk ), ARRAY_A ); // phpcs:ignore
				foreach ( $found as $row ) {
					$sku = $row['sku'];
					if ( isset( $ours[ (int) $row['product_id'] ] ) ) {
						continue; // moved by an earlier run: a rerun updates it
					}
					$this->problem( $s, 'sku_on_new_store', sprintf( '%s (%s)', $sku, $acc['skus'][ $sku ][0] ) );
				}
			}
		}
		foreach ( $acc['unmapped'] as $field => $count ) {
			/* translators: 1: field, 2: number of products */
			$this->problem( $s, 'unmapped_field', sprintf( _n( '%1$s · filled on %2$d product', '%1$s · filled on %2$d products', $count, 'relaunch' ), $field, $count ) );
			$s['problems']['unmapped_field']['count'] += $count - 1;
		}

		$types  = self::problem_types( $mapping['settings'] );
		$errors = 0;
		foreach ( $s['problems'] as $type => $p ) {
			if ( 'error' === $types[ $type ][0] ) {
				$errors += $p['count'];
			}
		}
		$s['report'] = array(
			'products'       => $acc['products'],
			'variations'     => $acc['variations'],
			'customers'      => $acc['customers'],
			'orders'         => $acc['orders'],
			'refunds'        => $acc['refunds'],
			'images'         => count( $acc['images'] ),
			'categories_new' => count( $acc['cats_new'] ),
			'terms_new'      => count( $acc['terms_new'] ),
			'problems'       => $s['problems'],
			'errors'         => $errors,
			'unmatched'      => $acc['unmatched'],
			'attr_unmatched' => $acc['attr_unmatched'],
			'settings'       => $mapping['settings'],
			'mapping_hash'   => $s['mapping_hash'],
			'seconds'        => time() - $s['started_at'],
			'finished_at'    => time(),
		);
		$s['acc']      = array();
		$s['problems'] = array();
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
}
