<?php
/**
 * Anonymous usage data, sent once a week, only after an administrator opts in.
 *
 * Until then nothing is counted and nothing is sent. What is sent is listed in
 * the readme and shown in Settings › Simplified Admin › Usage data.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Usage;

use SimplifiedAdmin\Menu\Menu;
use SimplifiedAdmin\Options;
use SimplifiedAdmin\Orders\OrderList;
use SimplifiedAdmin\Products\ProductEditor;
use SimplifiedAdmin\Storefront\Swatches;
use SimplifiedAdmin\Variations\Editor;

defined( 'ABSPATH' ) || exit;

/**
 * Opt-in, counting and the weekly report.
 */
final class Usage {

	/** The administrator's choice: '' (not asked yet), 'yes' or 'no'. */
	public const OPTION = 'sawc_usage';

	/** Random install ID, made at opt-in. */
	public const ID = 'sawc_usage_id';

	/** Counters, setup times and the last report. Not autoloaded. */
	public const DATA = 'sawc_usage_data';

	/** Cron hook of the weekly report. */
	public const CRON = 'sawc_usage_send';

	/** Post meta: when a new product was started; and that its setup time was counted. */
	public const META_START = '_sawc_usage_start';
	public const META_TIMED = '_sawc_usage_timed';

	private const CHOICE = 'sawc_usage_choice';

	/** Script handle → screen name. */
	private const SCREENS = array(
		'sawc-home'         => 'home',
		'sawc-order-list'   => 'orders',
		'sawc-order'        => 'order',
		'sawc-product-list' => 'products',
		'sawc-product'      => 'product',
		'sawc-variations'   => 'variations',
		'sawc-settings'     => 'settings',
	);

	/** User meta of the "classic screen" and "full menu" switches → name. */
	private const SWITCHES = array(
		Menu::USER_META          => 'full_menu',
		ProductEditor::USER_META => 'product',
		Editor::USER_META        => 'variations',
		OrderList::USER_META     => 'orders',
	);

	/**
	 * Where reports go: the SAWC_USAGE_ENDPOINT constant, then the
	 * sawc_usage_endpoint filter. Empty means usage data is off in this build.
	 */
	public static function endpoint(): string {
		$url = defined( 'SAWC_USAGE_ENDPOINT' ) ? (string) constant( 'SAWC_USAGE_ENDPOINT' ) : '';

		/**
		 * Filters the URL anonymous usage reports are sent to. Return '' to turn
		 * usage data off completely: no notice, no tab, nothing sent.
		 *
		 * @param string $url Endpoint URL.
		 */
		$url = (string) apply_filters( 'sawc_usage_endpoint', $url );

		// A format check only: wp_http_validate_url() looks the host up in DNS on every
		// page load, and refuses it when the store's server resolves it to an internal
		// address, for example when both sites are on the same hosting.
		$parts = wp_parse_url( $url );
		$valid = is_array( $parts ) && in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) && ! empty( $parts['host'] );
		return $valid ? $url : '';
	}

	/**
	 * Whether the administrator opted in and there is somewhere to send to.
	 */
	public static function enabled(): bool {
		return 'yes' === get_option( self::OPTION, '' ) && '' !== self::endpoint();
	}

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_setting' ) );
		add_action( 'add_option_' . self::OPTION, array( $this, 'option_added' ), 10, 2 );
		add_action( 'update_option_' . self::OPTION, array( $this, 'option_changed' ), 10, 2 );
		add_action( self::CRON, array( $this, 'send' ) );

		if ( '' === self::endpoint() ) {
			return;
		}

		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'admin_post_' . self::CHOICE, array( $this, 'choose' ) );

		if ( ! self::enabled() ) {
			return;
		}

		add_action( 'admin_print_footer_scripts', array( $this, 'count_screen' ) );
		add_action( 'added_user_meta', array( $this, 'count_switch_on' ), 10, 3 );
		add_action( 'deleted_user_meta', array( $this, 'count_switch_off' ), 10, 3 );
		add_filter( 'rest_post_dispatch', array( $this, 'count_rest' ), 10, 3 );
		// The weekly event can go missing (a migrated site, a cleared cron, a deactivation), so check on admin visits.
		add_action( 'admin_init', array( $this, 'ensure_schedule' ) );
	}

	/**
	 * Registers the choice, so the settings screen can save it with /wp/v2/settings.
	 */
	public function register_setting(): void {
		register_setting(
			'sawc',
			self::OPTION,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static fn( $value ) => in_array( $value, array( 'yes', 'no' ), true ) ? $value : '',
				'show_in_rest'      => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( '', 'yes', 'no' ),
					),
				),
			)
		);
	}

	/**
	 * The choice was saved for the first time.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  New value.
	 */
	public function option_added( $option, $value ): void {
		$this->option_changed( '', $value );
	}

	/**
	 * Starts or stops collecting when the choice changes.
	 *
	 * @param mixed $old   Old value.
	 * @param mixed $value New value.
	 */
	public function option_changed( $old, $value ): void {
		if ( 'yes' === $value ) {
			if ( ! get_option( self::ID ) ) {
				update_option( self::ID, wp_generate_uuid4(), false );
			}
			if ( ! get_option( self::DATA ) ) {
				update_option( self::DATA, self::empty_data(), false );
			}
			$this->ensure_schedule();
			return;
		}
		self::forget();
	}

	/**
	 * Stops collecting and deletes everything collected. Also used on deactivation.
	 */
	public static function forget(): void {
		wp_clear_scheduled_hook( self::CRON );
		delete_option( self::ID );
		delete_option( self::DATA );
	}

	/**
	 * Schedules the weekly report if it is not scheduled.
	 */
	public function ensure_schedule(): void {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			// The first report goes out soon, so a new beta store shows up the same day.
			wp_schedule_event( time() + 10 * MINUTE_IN_SECONDS, 'weekly', self::CRON );
		}
	}

	/**
	 * Fresh counters.
	 *
	 * @return array{counts: array<string, int>, times: int[], since: int, last: array<string, mixed>}
	 */
	private static function empty_data(): array {
		return array(
			'counts' => array(),
			'times'  => array(),
			'since'  => time(),
			'last'   => array(),
		);
	}

	/**
	 * Stored counters.
	 *
	 * @return array{counts: array<string, int>, times: int[], since: int, last: array<string, mixed>}
	 */
	private static function data(): array {
		$data = get_option( self::DATA, array() );
		$data = is_array( $data ) ? $data : array();
		return array_merge( self::empty_data(), array_intersect_key( $data, self::empty_data() ) );
	}

	/**
	 * Adds to a counter.
	 *
	 * @param string $key Counter name, for example "screen.orders".
	 */
	public static function count( string $key ): void {
		if ( ! self::enabled() ) {
			return;
		}
		$data           = self::data();
		$data['counts'] = Report::add( $data['counts'], $key );
		update_option( self::DATA, $data, false );
	}

	/**
	 * Counts which of the plugin's screens was opened. Runs in the admin footer,
	 * once the screen's own module has decided to load its app.
	 */
	public function count_screen(): void {
		foreach ( self::SCREENS as $handle => $screen ) {
			if ( wp_script_is( $handle, 'done' ) || wp_script_is( $handle, 'enqueued' ) ) {
				self::count( 'screen.' . $screen );
			}
		}

		// A new product: remember when it was started, to time the setup of variable products.
		global $pagenow, $post;
		if ( 'post-new.php' === $pagenow && $post instanceof \WP_Post && 'product' === $post->post_type && ! get_post_meta( $post->ID, self::META_START, true ) ) {
			update_post_meta( $post->ID, self::META_START, time() );
		}
	}

	/**
	 * Someone switched to a classic screen or the full menu.
	 *
	 * @param int    $meta_id  Meta ID.
	 * @param int    $user_id  User ID.
	 * @param string $meta_key Meta key.
	 */
	public function count_switch_on( $meta_id, $user_id, $meta_key ): void {
		if ( isset( self::SWITCHES[ $meta_key ] ) ) {
			self::count( 'switch.to_classic.' . self::SWITCHES[ $meta_key ] );
		}
	}

	/**
	 * Someone switched back to the simplified screen or menu.
	 *
	 * @param string[] $meta_ids Meta IDs.
	 * @param int      $user_id  User ID.
	 * @param string   $meta_key Meta key.
	 */
	public function count_switch_off( $meta_ids, $user_id, $meta_key ): void {
		if ( isset( self::SWITCHES[ $meta_key ] ) ) {
			self::count( 'switch.to_simplified.' . self::SWITCHES[ $meta_key ] );
		}
	}

	/**
	 * Counts failed saves of the plugin's own endpoints, and times the setup of
	 * a new variable product when its variations are first saved with prices.
	 *
	 * @param \WP_HTTP_Response $response Response.
	 * @param \WP_REST_Server   $server   Server.
	 * @param \WP_REST_Request  $request  Request.
	 * @return \WP_HTTP_Response
	 */
	public function count_rest( $response, $server, $request ) {
		$route = $request instanceof \WP_REST_Request ? $request->get_route() : '';
		if ( ! str_starts_with( $route, '/sawc/v1/' ) || ! $response instanceof \WP_HTTP_Response ) {
			return $response;
		}

		$name   = preg_match( '#/variants$#', $route ) ? 'variants' : 'products';
		$status = (int) $response->get_status();
		if ( $status >= 400 ) {
			self::count( 'error.' . $name . '.' . $status );
			return $response;
		}

		if ( 'variants' === $name && 'GET' !== $request->get_method() && preg_match( '#/products/(\d+)/#', $route, $m ) ) {
			$this->time_setup( (int) $m[1] );
		}
		return $response;
	}

	/**
	 * Records how long a new variable product took to set up, once.
	 *
	 * @param int $product_id Product ID.
	 */
	private function time_setup( int $product_id ): void {
		$start = (int) get_post_meta( $product_id, self::META_START, true );
		if ( ! $start || get_post_meta( $product_id, self::META_TIMED, true ) ) {
			return;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return;
		}
		$priced = false;
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child && '' !== $child->get_regular_price() ) {
				$priced = true;
				break;
			}
		}
		if ( ! $priced ) {
			return;
		}

		update_post_meta( $product_id, self::META_TIMED, 1 );
		delete_post_meta( $product_id, self::META_START );

		$minutes = (int) round( ( time() - $start ) / MINUTE_IN_SECONDS );
		// Longer than a day: someone came back to it later, which says nothing about the editor.
		if ( $minutes > 24 * 60 ) {
			return;
		}
		$data          = self::data();
		$data['times'] = Report::add_time( $data['times'], $minutes );
		update_option( self::DATA, $data, false );
	}

	/**
	 * Store facts, already rounded.
	 *
	 * @return array<string, mixed>
	 */
	private static function env(): array {
		global $wp_version;

		$wc       = defined( 'WC_VERSION' ) ? (string) constant( 'WC_VERSION' ) : '';
		$hpos     = class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$products = wp_count_posts( 'product' );
		$variable = get_term_by( 'slug', 'variable', 'product_type' );
		$orders   = 0;
		if ( function_exists( 'wc_get_orders' ) ) {
			$result = wc_get_orders(
				array(
					'limit'        => 1,
					'paginate'     => true,
					'return'       => 'ids',
					'date_created' => '>' . ( time() - 30 * DAY_IN_SECONDS ),
				)
			);
			$orders = is_object( $result ) && isset( $result->total ) ? (int) $result->total : 0;
		}

		$menu     = Options::menu();
		$branding = Options::branding();

		return array(
			'plugin'      => SAWC_VERSION,
			'wp'          => Report::minor( (string) $wp_version ),
			'wc'          => Report::minor( $wc ),
			'php'         => Report::minor( PHP_VERSION ),
			'locale'      => get_locale(),
			'multisite'   => is_multisite(),
			'hpos'        => $hpos,
			'block_theme' => function_exists( 'wp_is_block_theme' ) && wp_is_block_theme(),
			'products'    => Report::bucket( (int) ( $products->publish ?? 0 ) ),
			'variable'    => Report::bucket( $variable instanceof \WP_Term ? (int) $variable->count : 0 ),
			'orders_30d'  => Report::bucket( $orders ),
			'settings'    => array(
				'menu'           => (bool) $menu['enabled'],
				'menu_roles'     => count( $menu['roles'] ),
				'branding'       => (bool) $branding['enabled'],
				'swatches'       => (bool) Options::swatches()['enabled'],
				'other_swatches' => '' !== Swatches::other_plugin(),
			),
			'classic'     => self::classic_users(),
		);
	}

	/**
	 * How many users are on a classic screen or the full menu right now.
	 *
	 * @return array<string, int>
	 */
	private static function classic_users(): array {
		$users = array();
		foreach ( self::SWITCHES as $meta_key => $name ) {
			$found          = new \WP_User_Query(
				array(
					'meta_key'    => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- once a week.
					'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- once a week.
					'fields'      => 'ID',
					'number'      => 1,
					'count_total' => true,
				)
			);
			$users[ $name ] = (int) $found->get_total();
		}
		return $users;
	}

	/**
	 * The report as it would be sent now.
	 *
	 * @return array<string, mixed>
	 */
	public static function payload(): array {
		$data    = self::data();
		$plugins = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$plugins = array_merge( $plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		return Report::payload(
			(string) get_option( self::ID, '' ),
			self::env(),
			$data['counts'],
			$data['times'],
			(int) floor( ( time() - (int) $data['since'] ) / DAY_IN_SECONDS ),
			Report::plugin_slugs( $plugins, dirname( plugin_basename( SAWC_FILE ) ) )
		);
	}

	/**
	 * Sends the report. Runs from cron; also from WP-CLI for testing:
	 * wp cron event run sawc_usage_send.
	 */
	public function send(): void {
		if ( ! self::enabled() || ! get_option( self::ID ) ) {
			wp_clear_scheduled_hook( self::CRON );
			return;
		}

		$data = self::data();
		// A duplicated cron event must not send twice in a week.
		if ( ! empty( $data['last']['ok'] ) && ! Report::due( (int) $data['last']['time'], time() ) ) {
			return;
		}
		$payload = self::payload();

		$response = wp_remote_post(
			self::endpoint(),
			array(
				'timeout'    => 10,
				// WordPress puts the site URL in its default user agent; this keeps it out.
				'user-agent' => 'SimplifiedAdmin/' . SAWC_VERSION,
				'headers'    => array( 'Content-Type' => 'application/json' ),
				'body'       => (string) wp_json_encode( $payload ),
			)
		);

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$ok   = $code >= 200 && $code < 300;

		// Keep counting into the next report when sending failed.
		if ( $ok ) {
			$data = self::empty_data();
		}
		$data['last'] = array(
			'time' => time(),
			'ok'   => $ok,
			'code' => $code,
		);
		update_option( self::DATA, $data, false );
	}

	/**
	 * The last report, for the settings screen.
	 *
	 * @return array<string, mixed>
	 */
	public static function last(): array {
		return self::data()['last'];
	}

	/**
	 * Asks administrators once, on the plugin's screens, the dashboard and Plugins.
	 */
	public function notice(): void {
		if ( '' !== get_option( self::OPTION, '' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		$ids    = array( 'dashboard', 'plugins', 'settings_page_simplified-admin', 'edit-product', 'product', 'edit-shop_order', 'shop_order', 'woocommerce_page_wc-orders' );
		if ( ! $screen || ! in_array( $screen->id, $ids, true ) ) {
			return;
		}

		$url = static fn( string $choice ) => wp_nonce_url( admin_url( 'admin-post.php?action=' . self::CHOICE . '&choice=' . $choice ), self::CHOICE );
		?>
		<div class="notice notice-info sawc-usage-notice">
			<p><strong><?php esc_html_e( 'Help improve Simplified Admin', 'simplified-admin-for-woocommerce' ); ?></strong></p>
			<p><?php esc_html_e( 'Send anonymous usage data once a week: which screens are used, where people switch back to the classic screens and which saves fail. No store name, web address, personal data or orders are sent.', 'simplified-admin-for-woocommerce' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $url( 'yes' ) ); ?>"><?php esc_html_e( 'Allow', 'simplified-admin-for-woocommerce' ); ?></a>
				<a class="button" href="<?php echo esc_url( $url( 'no' ) ); ?>"><?php esc_html_e( 'No thanks', 'simplified-admin-for-woocommerce' ); ?></a>
				<a style="margin-inline-start: 8px;" href="<?php echo esc_url( admin_url( 'options-general.php?page=simplified-admin#usage' ) ); ?>"><?php esc_html_e( 'See what is sent', 'simplified-admin-for-woocommerce' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Saves the answer from the notice.
	 */
	public function choose(): void {
		check_admin_referer( self::CHOICE );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'simplified-admin-for-woocommerce' ), 403 );
		}
		$choice = sanitize_key( wp_unslash( $_GET['choice'] ?? '' ) );
		update_option( self::OPTION, 'yes' === $choice ? 'yes' : 'no' );

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}
