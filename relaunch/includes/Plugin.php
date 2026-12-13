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
		if ( is_admin() ) {
			( new Admin\Admin() )->register();
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'relaunch', Cli\Commands::class );
		}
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
