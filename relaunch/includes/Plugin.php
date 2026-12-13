<?php
namespace Relaunch;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin together.
 */
class Plugin {

	public static function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Relaunch needs WooCommerce on this (new) store.', 'relaunch' ) . '</p></div>';
				}
			);
			return;
		}
		Migrate\IdMap::install();
		// Sync until go-live: every 15 minutes through WP-Cron.
		add_filter( 'cron_schedules', array( __CLASS__, 'cron_schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval
		add_action( Sync\Sync::HOOK, array( Sync\Sync::class, 'tick' ) );
		// Safety rule: no emails leave the new store while a migration is running or paused, or
		// while sync is on (until go-live).
		if ( Migrate\Migrator::is_active() || Sync\Sync::is_enabled() ) {
			add_filter( 'pre_wp_mail', array( __CLASS__, 'block_mail' ), 999 );
		}
		// A moved order keeps the number customers know it by (old invoices, emails, the
		// accountant). Stays on after the migration: it is how the new store shows those orders.
		add_filter( 'woocommerce_order_number', array( __CLASS__, 'order_number' ), 10, 2 );
		// ...and can be found by it: in the orders search, both order storages...
		add_filter( 'woocommerce_shop_order_search_fields', array( __CLASS__, 'search_keys' ) );
		add_filter( 'woocommerce_order_table_search_query_meta_keys', array( __CLASS__, 'search_keys' ) );
		add_filter( 'woocommerce_hpos_admin_search_filters', array( __CLASS__, 'search_filters' ) );
		add_filter( 'woocommerce_hpos_generate_where_for_search_filter', array( __CLASS__, 'search_where' ), 10, 3 );
		// ...and in the order tracking form customers fill in with the number from their email.
		add_filter( 'woocommerce_shortcode_order_tracking_order_id', array( __CLASS__, 'tracking_order_id' ), 20 );
		if ( is_admin() ) {
			( new Admin\Admin() )->register();
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'relaunch', Cli\Commands::class );
		}
	}

	/**
	 * Swallows an email during a run and counts it, so the screen can say what was held back.
	 */
	public static function block_mail( $short ) {
		update_option( 'relaunch_mail_blocked', (int) get_option( 'relaunch_mail_blocked', 0 ) + 1, false );
		return false;
	}

	public static function cron_schedules( $schedules ) {
		$schedules['relaunch_15min'] = array( 'interval' => 15 * MINUTE_IN_SECONDS, 'display' => 'Every 15 minutes (Relaunch sync)' );
		return $schedules;
	}

	public static function order_number( $number, $order ) {
		$old = $order instanceof \WC_Order ? $order->get_meta( '_relaunch_order_number' ) : '';
		return '' !== $old ? $old : $number;
	}

	public static function search_keys( $keys ) {
		$keys[] = '_relaunch_order_number';
		return $keys;
	}

	/** An exact "Old order number" choice in the HPOS orders search. */
	public static function search_filters( $filters ) {
		$filters['relaunch_old_number'] = __( 'Old order number', 'relaunch' );
		return $filters;
	}

	public static function search_where( $where, $term, $filter ) {
		if ( 'relaunch_old_number' !== $filter ) {
			return $where;
		}
		global $wpdb;
		$orders = \Automattic\WooCommerce\Utilities\OrderUtil::get_table_for_orders();
		$meta   = \Automattic\WooCommerce\Utilities\OrderUtil::get_table_for_order_meta();
		return $wpdb->prepare( "`$orders`.id IN ( SELECT order_id FROM `$meta` WHERE meta_key = '_relaunch_order_number' AND meta_value = %s )", ltrim( trim( $term ), '#' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * A customer types the number from an old email. When a moved order has that number and the
	 * email they entered matches it, that order is the one they mean.
	 */
	public static function tracking_order_id( $order_id ) {
		$number = ltrim( wc_clean( wp_unslash( $_REQUEST['orderid'] ?? '' ) ), '#' ); // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce checks the form nonce
		$email  = sanitize_email( wp_unslash( $_REQUEST['order_email'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $number || '' === $email ) {
			return $order_id;
		}
		$ids = wc_get_orders( array( 'limit' => 2, 'return' => 'ids', 'type' => 'shop_order', 'meta_key' => '_relaunch_order_number', 'meta_value' => $number ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $ids as $id ) {
			$order = wc_get_order( $id );
			if ( $order && strtolower( $order->get_billing_email() ) === strtolower( $email ) ) {
				return $id;
			}
		}
		return $order_id;
	}

	/**
	 * The source the new store reads the old store from. 0.9: WooCommerce REST keys.
	 *
	 * @return Source\SourceInterface|null
	 */
	public static function source() {
		$c = Connection::get();
		if ( ! $c ) {
			return null;
		}
		return new Source\RestSource( $c['url'], $c['key'], $c['secret'], $c['rest_style'] ?? 'pretty' );
	}
}
