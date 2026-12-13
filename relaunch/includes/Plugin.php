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
