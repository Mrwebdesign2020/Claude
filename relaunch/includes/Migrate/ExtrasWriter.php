<?php
namespace Relaunch\Migrate;

defined( 'ABSPATH' ) || exit;

/**
 * Coupons (with their usage counts) and product reviews (with ratings).
 */
class ExtrasWriter {

	/**
	 * What is read for a review. Not "verified": to answer that, WooCommerce on the old store
	 * looks up the reviewer's orders and saves the answer on the review, which would be a write
	 * to the old store. The new store works it out the same way from the moved orders.
	 */
	const REVIEW_FIELDS = 'id,date_created_gmt,product_id,status,reviewer,reviewer_email,review,rating';

	/** @var string */
	private $run_id;
	public $log    = array();
	public $counts = array();

	public function __construct( $run_id ) {
		$this->run_id = $run_id;
	}

	private function count( $type, $what ) {
		$this->counts[ $type ][ $what ] = ( $this->counts[ $type ][ $what ] ?? 0 ) + 1;
	}

	private function log( $type, $msg ) {
		$this->log[] = array( $type, $msg );
	}

	/**
	 * A coupon code that already exists on the new store is left alone (no surprise overwrites);
	 * the run only links to it.
	 *
	 * @param array $c Old coupon from wc/v3/coupons.
	 */
	public function coupon( array $c ) {
		$known  = IdMap::get( 'coupon', $c['id'] );
		$coupon = $known ? new \WC_Coupon( $known ) : null;
		$ours   = $coupon && $coupon->get_id() && get_post_meta( $coupon->get_id(), '_relaunch_run', true );
		if ( $coupon && $coupon->get_id() && ! $ours ) {
			return $coupon->get_id(); // matched earlier, not ours to change
		}
		if ( ! $coupon || ! $coupon->get_id() ) {
			$existing = wc_get_coupon_id_by_code( $c['code'] );
			if ( $existing ) {
				IdMap::set( $this->run_id, 'coupon', $c['id'], $existing, false );
				$this->log( 'coupon_exists', sprintf( '%s is already on the new store; kept as it is', $c['code'] ) );
				$this->count( 'coupon', 'matched' );
				return $existing;
			}
			$coupon = new \WC_Coupon();
		}
		$created = ! $coupon->get_id();
		$cats    = function ( $ids ) {
			return array_values( IdMap::get_many( 'cat', array_map( 'strval', (array) $ids ) ) );
		};
		$used_by = array();
		foreach ( (array) $c['used_by'] as $u ) {
			// Old user ids become the new ids; guests are listed by email and stay as they are.
			$used_by[] = ctype_digit( (string) $u ) ? (string) IdMap::get( 'customer', $u ) : $u;
		}
		try {
			$coupon->set_props(
				array(
					'code'                        => $c['code'],
					'amount'                      => wc_format_decimal( $c['amount'], false, true ),
					'status'                      => $c['status'],
					'discount_type'               => $c['discount_type'],
					'description'                 => $c['description'],
					'date_created'                => ! empty( $c['date_created_gmt'] ) ? strtotime( $c['date_created_gmt'] . ' UTC' ) : null,
					'date_expires'                => ! empty( $c['date_expires_gmt'] ) ? strtotime( $c['date_expires_gmt'] . ' UTC' ) : null,
					'usage_count'                 => (int) $c['usage_count'],
					'individual_use'              => ! empty( $c['individual_use'] ),
					'product_ids'                 => array_values( IdMap::get_many( 'product', (array) $c['product_ids'] ) ),
					'excluded_product_ids'        => array_values( IdMap::get_many( 'product', (array) $c['excluded_product_ids'] ) ),
					'usage_limit'                 => $c['usage_limit'],
					'usage_limit_per_user'        => $c['usage_limit_per_user'],
					'limit_usage_to_x_items'      => $c['limit_usage_to_x_items'],
					'free_shipping'               => ! empty( $c['free_shipping'] ),
					'product_categories'          => $cats( $c['product_categories'] ),
					'excluded_product_categories' => $cats( $c['excluded_product_categories'] ),
					'exclude_sale_items'          => ! empty( $c['exclude_sale_items'] ),
					'minimum_amount'              => wc_format_decimal( $c['minimum_amount'], false, true ),
					'maximum_amount'              => wc_format_decimal( $c['maximum_amount'], false, true ),
					'email_restrictions'          => (array) $c['email_restrictions'],
				)
			);
			if ( $created ) {
				$coupon->update_meta_data( '_relaunch_run', $this->run_id );
				$coupon->update_meta_data( '_relaunch_old_id', (int) $c['id'] );
			}
			$id = $coupon->save();
		} catch ( \Exception $e ) {
			$this->log( 'coupon_failed', sprintf( '%s: %s', $c['code'], $e->getMessage() ) );
			return 0;
		}
		// WooCommerce keeps "used by" as one meta row per use (written when an order uses the
		// coupon), not through the coupon's save; copy the rows as they were.
		delete_post_meta( $id, '_used_by' );
		foreach ( array_filter( $used_by, 'strlen' ) as $u ) {
			add_post_meta( $id, '_used_by', $u );
		}
		$lost = count( (array) $c['product_categories'] ) + count( (array) $c['excluded_product_categories'] ) - count( $coupon->get_product_categories() ) - count( $coupon->get_excluded_product_categories() );
		if ( $lost > 0 ) {
			$this->log( 'coupon_category', sprintf( '%s: %d of its categories are not on the new store', $c['code'], $lost ) );
		}
		if ( $created ) {
			IdMap::set( $this->run_id, 'coupon', $c['id'], $id, true );
		}
		$this->count( 'coupon', $created ? 'created' : 'updated' );
		return $id;
	}

	/**
	 * @param array $r Old review from wc/v3/products/reviews.
	 * @return int product id whose rating needs a recount, 0 when nothing was written.
	 */
	public function review( array $r ) {
		$pid = IdMap::get( 'product', $r['product_id'] );
		if ( ! $pid ) {
			$this->log( 'review_skipped', sprintf( 'Review #%d by %s: product #%d not on the new store', $r['id'], $r['reviewer'], $r['product_id'] ) );
			return 0;
		}
		$status   = array( 'approved' => 1, 'hold' => 0, 'spam' => 'spam', 'trash' => 'trash' )[ $r['status'] ] ?? 0;
		$gmt      = gmdate( 'Y-m-d H:i:s', strtotime( $r['date_created_gmt'] . ' UTC' ) );
		$user     = get_user_by( 'email', $r['reviewer_email'] );
		$data     = array(
			'comment_post_ID'      => $pid,
			'comment_author'       => $r['reviewer'],
			'comment_author_email' => $r['reviewer_email'],
			'comment_content'      => self::unautop( $r['review'] ),
			'comment_type'         => 'review',
			'comment_approved'     => $status,
			'comment_date'         => get_date_from_gmt( $gmt ),
			'comment_date_gmt'     => $gmt,
			'user_id'              => $user ? $user->ID : 0,
		);
		$known = IdMap::get( 'review', $r['id'] );
		if ( $known && get_comment( $known ) ) {
			$data['comment_ID'] = $known;
			wp_update_comment( $data );
			$id = $known;
			$this->count( 'review', 'updated' );
		} else {
			$id = wp_insert_comment( $data ); // no notification emails, unlike wp_new_comment()
			if ( ! $id ) {
				$this->log( 'review_failed', sprintf( 'Review #%d by %s', $r['id'], $r['reviewer'] ) );
				return 0;
			}
			IdMap::set( $this->run_id, 'review', $r['id'], $id, true );
			$this->count( 'review', 'created' );
		}
		update_comment_meta( $id, 'rating', (int) $r['rating'] );
		if ( isset( $r['verified'] ) ) {
			update_comment_meta( $id, 'verified', $r['verified'] ? 1 : 0 );
		} else {
			delete_comment_meta( $id, 'verified' ); // WooCommerce works it out here, from the moved orders
		}
		return $pid;
	}

	/**
	 * The API hands reviews over formatted ("<p>Lekker!</p>\n"); WordPress stores the plain text
	 * and formats it when showing it.
	 */
	public static function unautop( $html ) {
		$t = trim( (string) $html );
		$t = preg_replace( '#</p>\s*<p>#', "\n\n", $t );
		$t = preg_replace( '#^<p>|</p>$#', '', $t );
		$t = preg_replace( '#<br\s*/?>\n?#', "\n", $t );
		return trim( $t );
	}
}
