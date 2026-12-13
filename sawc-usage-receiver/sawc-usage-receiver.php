<?php
/**
 * Plugin Name:       Simplified Admin Usage Receiver
 * Description:       Receives the anonymous usage reports that Simplified Admin for WooCommerce sends after a store opts in, and shows them under Usage in wp-admin.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            mrwebdesign
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sawc-usage-receiver
 *
 * @package SawcUsageReceiver
 */

defined( 'ABSPATH' ) || exit;

define( 'SAWC_UR_VERSION', '1.0.0' );
define( 'SAWC_UR_FILE', __FILE__ );

require_once __DIR__ . '/includes/Clean.php';
require_once __DIR__ . '/includes/Aggregate.php';
require_once __DIR__ . '/includes/Store.php';
require_once __DIR__ . '/includes/Endpoint.php';
require_once __DIR__ . '/includes/Reports.php';

register_activation_hook( __FILE__, array( \SawcUsageReceiver\Store::class, 'install' ) );
register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( \SawcUsageReceiver\Store::PURGE );
	}
);

add_action( 'plugins_loaded', array( \SawcUsageReceiver\Store::class, 'maybe_upgrade' ) );
add_action( \SawcUsageReceiver\Store::PURGE, array( \SawcUsageReceiver\Store::class, 'purge' ) );
add_action( 'rest_api_init', array( new \SawcUsageReceiver\Endpoint(), 'register_routes' ) );
( new \SawcUsageReceiver\Reports() )->register();
