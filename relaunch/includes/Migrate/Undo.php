<?php
namespace Relaunch\Migrate;

defined( 'ABSPATH' ) || exit;

/**
 * Undoes one run: deletes everything that run created on the new store and nothing else.
 * Things the run only matched (an existing category, a product updated by SKU) stay; the
 * run just forgets them. Batched like the other jobs.
 */
class Undo {

	const OPTION = 'relaunch_undo';
	const BATCH  = 25;
	/**
	 * Children before parents: notes and refunds before their order, orders before the
	 * customer, variations before products, terms before their attribute.
	 */
	const ORDER = array( 'review', 'coupon', 'note', 'refund', 'order', 'customer', 'variation', 'product', 'image', 'term', 'tag', 'cat', 'attribute' );

	public static function state() {
		return get_option( self::OPTION, null );
	}

	public static function is_active() {
		$s = self::state();
		return $s && 'running' === $s['status'];
	}

	public function start( $run_id ) {
		$runs = Migrator::runs();
		if ( ! isset( $runs[ $run_id ] ) ) {
			throw new \RuntimeException( __( 'No such run.', 'relaunch' ) );
		}
		if ( Migrator::is_active() && Migrator::state()['run_id'] === $run_id && 'paused' !== Migrator::state()['status'] ) {
			throw new \RuntimeException( __( 'Pause the run before you undo it.', 'relaunch' ) );
		}
		if ( self::is_active() ) {
			throw new \RuntimeException( __( 'An undo is already going.', 'relaunch' ) );
		}
		$total = IdMap::count_run( $run_id );
		$state = array(
			'status'   => 'running',
			'run_id'   => $run_id,
			'total'    => max( 1, $total ),
			'done'     => 0,
			'deleted'  => array(),
			'label'    => __( 'Undoing', 'relaunch' ),
			'progress' => 0,
		);
		// A paused run that gets undone is over.
		$m = Migrator::state();
		if ( $m && $m['run_id'] === $run_id ) {
			$m['status'] = 'undone';
			update_option( Migrator::OPTION, $m, false );
			\Relaunch\Sync\Sync::reset(); // sync wrote under this run: it goes too
		}
		Migrator::update_run( $run_id, array( 'status' => 'undoing' ) );
		update_option( self::OPTION, $state, false );
		return $state;
	}

	public function step() {
		$s = self::state();
		if ( ! $s || 'running' !== $s['status'] ) {
			return $s;
		}
		$left = self::BATCH;
		foreach ( self::ORDER as $type ) {
			while ( $left > 0 ) {
				$rows = IdMap::rows( $s['run_id'], $type, false, $left );
				if ( ! $rows ) {
					break;
				}
				foreach ( $rows as $r ) {
					if ( $r['created'] && $this->delete( $type, (int) $r['new_id'] ) ) {
						$s['deleted'][ $type ] = ( $s['deleted'][ $type ] ?? 0 ) + 1;
					}
				}
				IdMap::delete_rows( array_column( $rows, 'id' ) );
				$s['done'] += count( $rows );
				$left      -= count( $rows );
			}
			if ( $left <= 0 ) {
				break;
			}
		}
		if ( $left > 0 ) { // nothing left in the map for this run
			wc_recount_all_terms();
			delete_transient( 'wc_attribute_taxonomies' );
			$s['status']   = 'done';
			$s['progress'] = 100;
			$s['label']    = __( 'Undone', 'relaunch' );
			Migrator::update_run( $s['run_id'], array( 'status' => 'undone', 'undone_at' => time(), 'undo_deleted' => $s['deleted'] ) );
		} else {
			$s['progress'] = min( 99, (int) ( 100 * $s['done'] / $s['total'] ) );
			/* translators: 1: done, 2: total */
			$s['label'] = sprintf( __( 'Undoing: %1$d of %2$d', 'relaunch' ), $s['done'], $s['total'] );
		}
		update_option( self::OPTION, $s, false );
		return $s;
	}

	private function delete( $type, $id ) {
		switch ( $type ) {
			case 'note':
			case 'review':
				$c = get_comment( $id );
				if ( ! $c ) {
					return false;
				}
				wp_delete_comment( $id, true );
				if ( 'review' === $c->comment_type && wc_get_product( $c->comment_post_ID ) ) {
					\WC_Comments::clear_transients( $c->comment_post_ID ); // recounts the product's rating
				}
				return true;
			case 'coupon':
				return (bool) wp_delete_post( $id, true );
			case 'refund':
			case 'order':
				$o = wc_get_order( $id );
				if ( ! $o ) {
					return false;
				}
				$o->delete( true );
				return true;
			case 'customer':
				require_once ABSPATH . 'wp-admin/includes/user.php';
				// Only accounts this run made, and never one that has since got orders of its own.
				if ( ! get_user_meta( $id, '_relaunch_run', true ) || wc_get_orders( array( 'customer_id' => $id, 'limit' => 1, 'return' => 'ids' ) ) ) {
					return false;
				}
				return wp_delete_user( $id );
			case 'product':
			case 'variation':
				$p = wc_get_product( $id );
				if ( ! $p ) {
					return false;
				}
				if ( $p->is_type( 'variable' ) ) {
					foreach ( $p->get_children() as $child ) {
						wp_delete_post( $child, true );
					}
				}
				$p->delete( true );
				return true;
			case 'image':
				return (bool) wp_delete_attachment( $id, true );
			case 'term':
				$t = get_term( $id );
				return $t && ! is_wp_error( $t ) ? true === wp_delete_term( $id, $t->taxonomy ) : false;
			case 'tag':
				return true === wp_delete_term( $id, 'product_tag' );
			case 'cat':
				return true === wp_delete_term( $id, 'product_cat' );
			case 'attribute':
				return true === wc_delete_attribute( $id );
		}
		return false;
	}
}
