<?php
/**
 * The setup screen (Figma page "Onboarding prototype").
 *
 * A full-screen React app at admin.php?page=sawc-setup. It opens once after
 * the plugin is activated on a new site, and from Settings › Simplified Admin
 * any time later. Nothing is saved until Apply, which calls POST
 * /sawc/v1/setup once.
 *
 * Sites that used the plugin before the setup screen existed never see it
 * open by itself: with no sawc_setup option they count as set up.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Setup;

use SimplifiedAdmin\Menu\MenuSpec;
use SimplifiedAdmin\Menu\Presets;
use SimplifiedAdmin\Menu\Preview;
use SimplifiedAdmin\Options;
use SimplifiedAdmin\Plugin;
use SimplifiedAdmin\Settings\SettingsPage;

defined( 'ABSPATH' ) || exit;

/**
 * Setup screen, activation redirect, Apply endpoint and the reminder notice.
 */
final class Setup {

	public const OPTION        = 'sawc_setup';
	public const PAGE          = 'sawc-setup';
	public const REDIRECT      = 'sawc_setup_redirect';
	public const NOTICE_META   = 'sawc_setup_notice_dismissed';
	public const FEEDBACK_META = 'sawc_feedback_dismissed';
	private const DISMISS      = 'sawc_setup_dismiss';

	/**
	 * Page hook suffix.
	 *
	 * @var string
	 */
	private string $hook = '';

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'maybe_redirect' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'admin_post_' . self::DISMISS, array( $this, 'dismiss_notice' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Runs on plugin activation. A new site starts in the "new" state and
	 * opens the setup once, for the user who activated the plugin.
	 *
	 * @param bool $network_wide Whether the plugin was network activated.
	 */
	public static function activate( $network_wide = false ): void {
		if ( $network_wide ) {
			return;
		}
		if ( false === get_option( self::OPTION ) && false === get_option( Options::MENU ) && false === get_option( Options::BRANDING ) ) {
			update_option( self::OPTION, array( 'state' => 'new' ), false );
		}
		if ( 'new' === self::state()['state'] && get_current_user_id() ) {
			set_transient( self::REDIRECT, get_current_user_id(), MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Where setup stands.
	 *
	 * @return array{state: string, audience: string, completed_at: int}
	 */
	public static function state(): array {
		$saved = get_option( self::OPTION );
		if ( ! is_array( $saved ) ) {
			// Installed before the setup screen existed.
			return array(
				'state'        => 'done',
				'audience'     => '',
				'completed_at' => 0,
			);
		}
		$state = (string) ( $saved['state'] ?? '' );
		return array(
			'state'        => in_array( $state, array( 'new', 'skipped', 'done' ), true ) ? $state : 'new',
			'audience'     => in_array( $saved['audience'] ?? '', array( Plan::CLIENT, Plan::OWN ), true ) ? (string) $saved['audience'] : '',
			'completed_at' => (int) ( $saved['completed_at'] ?? 0 ),
		);
	}

	/**
	 * URL of the setup screen.
	 */
	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * Registers the page without a menu entry.
	 */
	public function add_page(): void {
		$hook       = add_submenu_page(
			'',
			__( 'Set up Simplified Admin', 'simplified-admin-for-woocommerce' ),
			'',
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);
		$this->hook = is_string( $hook ) ? $hook : '';
		if ( '' !== $this->hook ) {
			add_action( 'load-' . $this->hook, array( $this, 'load' ) );
		}
	}

	/**
	 * Before the page renders: a title for the browser tab and no notices
	 * from other plugins on a full-screen page.
	 */
	public function load(): void {
		global $title;
		$title = __( 'Set up Simplified Admin', 'simplified-admin-for-woocommerce' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Hidden pages have no title of their own.
		foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ) as $hook ) {
			remove_all_actions( $hook );
		}
	}

	/**
	 * Full-screen layout on the setup page.
	 *
	 * @param string $classes Space-separated body classes.
	 */
	public function body_class( $classes ) {
		return $this->on_page() ? $classes . ' sawc-setup-screen' : $classes;
	}

	/**
	 * Whether the current admin page is the setup screen.
	 */
	private function on_page(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return '' !== $this->hook && $screen && $screen->id === $this->hook;
	}

	/**
	 * Opens the setup once, right after the plugin is activated.
	 */
	public function maybe_redirect(): void {
		$user = get_transient( self::REDIRECT );
		if ( false === $user ) {
			return;
		}
		if ( wp_doing_ajax() || wp_doing_cron() || is_network_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		delete_transient( self::REDIRECT );

		// Never when several plugins were activated at once.
		if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only read to skip the redirect.
			return;
		}
		if ( get_current_user_id() !== (int) $user || ! current_user_can( 'manage_options' ) || 'new' !== self::state()['state'] ) {
			return;
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Page markup: the React app mounts in #sawc-setup.
	 */
	public function render(): void {
		echo '<div id="sawc-setup" class="sawc-setup"><p class="sawc-setup__loading">' . esc_html__( 'Loading…', 'simplified-admin-for-woocommerce' ) . '</p></div>';
	}

	/**
	 * Loads the app on the setup page only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue( $hook_suffix ): void {
		if ( '' === $this->hook || $hook_suffix !== $this->hook ) {
			return;
		}
		wp_enqueue_media();

		$asset = Plugin::asset( 'setup' );
		wp_enqueue_script( 'sawc-setup', SAWC_URL . 'build/setup.js', $asset['dependencies'], $asset['version'], true );
		wp_enqueue_style( 'sawc-setup', SAWC_URL . 'build/setup.css', array(), $asset['version'] );
		wp_style_add_data( 'sawc-setup', 'rtl', 'replace' );
		wp_set_script_translations( 'sawc-setup', 'simplified-admin-for-woocommerce' );
		wp_add_inline_script( 'sawc-setup', 'window.sawcSetup = ' . wp_json_encode( $this->boot_data() ) . ';', 'before' );
	}

	/**
	 * Initial data for the app.
	 *
	 * @return array<string, mixed>
	 */
	private function boot_data(): array {
		$user     = wp_get_current_user();
		$branding = Options::branding();
		$catalog  = Options::catalog();
		$counts   = count_users();
		$counts   = is_array( $counts['avail_roles'] ?? null ) ? $counts['avail_roles'] : array();

		$roles = array();
		foreach ( wp_roles()->get_names() as $key => $name ) {
			if ( 'administrator' === $key || in_array( $key, Plan::HIDDEN_ROLES, true ) ) {
				continue;
			}
			$roles[] = array(
				'value' => (string) $key,
				'label' => translate_user_role( $name ),
				'users' => (int) ( $counts[ $key ] ?? 0 ),
			);
		}

		// Shop manager and Editor first: the roles most client sites use.
		$first = array( 'shop_manager', 'editor' );
		usort(
			$roles,
			static function ( $a, $b ) use ( $first ) {
				$pa = array_search( $a['value'], $first, true );
				$pb = array_search( $b['value'], $first, true );
				return ( false === $pa ? 99 : $pa ) <=> ( false === $pb ? 99 : $pb );
			}
		);

		$logo_id = (int) $branding['login_logo'];
		$logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : false;

		return array(
			'state'     => self::state(),
			'catalog'   => array(
				'top'   => $catalog ? array_values( (array) $catalog['top'] ) : array(),
				'items' => $catalog ? array_values( (array) $catalog['items'] ) : array(),
			),
			'order'     => array_column( MenuSpec::items(), 'id' ),
			'presets'   => Presets::all(),
			'roles'     => $roles,
			'admins'    => max( 0, (int) ( $counts['administrator'] ?? 0 ) - ( in_array( 'administrator', (array) $user->roles, true ) ? 1 : 0 ) ),
			'userRoles' => array_values( (array) $user->roles ),
			'wcActive'  => Plugin::woocommerce_active(),
			'siteName'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'branding'  => array(
				'accent' => $branding['enabled'] ? (string) $branding['primary'] : '',
				'login'  => (bool) $branding['login'],
				'admin'  => 'everyone' === $branding['scope'],
				'howdy'  => (bool) $branding['howdy'],
				'logo'   => $logo ? array(
					'id'       => $logo_id,
					'url'      => (string) $logo,
					'filename' => wp_basename( (string) get_attached_file( $logo_id ) ),
				) : null,
			),
			// WordPress 6.9 dropped "Howdy," from the toolbar.
			'howdy'     => version_compare( (string) get_bloginfo( 'version' ), '6.9-alpha', '<' ),
			'feedback'  => self::feedback(),
			'urls'      => array(
				'dashboard' => admin_url(),
				'settings'  => admin_url( 'options-general.php?page=' . SettingsPage::SLUG ),
			),
		);
	}

	/**
	 * The feedback-call offer for the Done screen, or null when there is no
	 * booking link yet or this user dismissed it. Nothing is sent anywhere:
	 * the button only opens the booking page.
	 *
	 * @return array{url: string, text: string}|null
	 */
	public static function feedback(): ?array {
		/**
		 * Filters the booking page for the feedback call. Empty hides the offer.
		 *
		 * @param string $url Booking URL.
		 */
		$url = (string) apply_filters( 'sawc_feedback_call_url', defined( 'SAWC_FEEDBACK_CALL_URL' ) ? (string) SAWC_FEEDBACK_CALL_URL : '' );
		if ( '' === $url || ! wp_http_validate_url( $url ) || get_user_meta( get_current_user_id(), self::FEEDBACK_META, true ) ) {
			return null;
		}
		/**
		 * Filters the feedback-call offer text on the Done screen.
		 *
		 * @param string $text Offer.
		 */
		$text = (string) apply_filters(
			'sawc_feedback_call_text',
			__( 'Book a 15-minute call, tell us what you think, and get 50% off the lifetime deal.', 'simplified-admin-for-woocommerce' )
		);
		return array(
			'url'  => esc_url_raw( $url ),
			'text' => $text,
		);
	}

	/**
	 * Registers the setup routes.
	 */
	public function register_routes(): void {
		$admin = static fn() => current_user_can( 'manage_options' );

		register_rest_route(
			'sawc/v1',
			'/setup',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'apply' ),
				'permission_callback' => $admin,
				'args'                => array(
					'audience' => array(
						'type'     => 'string',
						'enum'     => array( Plan::CLIENT, Plan::OWN ),
						'required' => true,
					),
					'preset'   => array(
						'type'     => 'string',
						'required' => true,
					),
					'items'    => array(
						'type'     => 'array',
						'items'    => array( 'type' => 'string' ),
						'maxItems' => 200,
					),
					'roles'    => array(
						'type'     => 'array',
						'items'    => array( 'type' => 'string' ),
						'maxItems' => 100,
					),
					'branding' => array(
						'type' => array( 'object', 'null' ),
					),
				),
			)
		);

		register_rest_route(
			'sawc/v1',
			'/setup/skip',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'skip' ),
				'permission_callback' => $admin,
			)
		);

		register_rest_route(
			'sawc/v1',
			'/setup/reset',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'reset' ),
				'permission_callback' => $admin,
			)
		);

		register_rest_route(
			'sawc/v1',
			'/setup/feedback',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'dismiss_feedback' ),
				'permission_callback' => $admin,
			)
		);
	}

	/**
	 * Applies the answers: menu profiles, branding, and setup done.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function apply( \WP_REST_Request $request ) {
		$user     = wp_get_current_user();
		$core_ids = array_column( MenuSpec::items(), 'id' );
		$input    = Plan::input( (array) $request->get_json_params(), $core_ids, array_keys( wp_roles()->get_names() ) );
		if ( null === $input ) {
			return new \WP_Error( 'sawc_setup_invalid', __( 'These answers could not be applied. Reload the page and try again.', 'simplified-admin-for-woocommerce' ), array( 'status' => 400 ) );
		}

		update_option( Options::MENU, Plan::menu( Options::menu(), $input, (int) $user->ID, (array) $user->roles ) );
		if ( null !== $input['branding'] ) {
			update_option( Options::BRANDING, Plan::branding( Options::branding(), $input['branding'] ) );
		}
		update_option(
			self::OPTION,
			array(
				'state'        => 'done',
				'audience'     => $input['audience'],
				'completed_at' => time(),
			),
			false
		);

		$summary = Plan::summary( (array) Options::catalog(), $input['items'] );
		return rest_ensure_response(
			array_merge(
				$summary,
				array(
					'roles'   => Plan::CLIENT === $input['audience'] ? count( $input['roles'] ) : 0,
					'preview' => Plan::CLIENT === $input['audience'] ? self::preview_link( $input['roles'] ) : null,
				)
			)
		);
	}

	/**
	 * Link to preview the first client role that was simplified.
	 *
	 * @param string[] $roles Roles from the answers.
	 * @return array{url: string, label: string}|null
	 */
	private static function preview_link( array $roles ): ?array {
		foreach ( Preview::roles() as $option ) {
			if ( 'administrator' !== $option['role'] && in_array( $option['role'], $roles, true ) ) {
				return array(
					'url'   => $option['url'],
					'label' => $option['label'],
				);
			}
		}
		return null;
	}

	/**
	 * "Skip setup": remembered so the dashboard can offer it again. A site
	 * that was already set up stays set up.
	 */
	public function skip(): \WP_REST_Response {
		$state = self::state();
		if ( 'done' !== $state['state'] ) {
			update_option( self::OPTION, array_merge( $state, array( 'state' => 'skipped' ) ), false );
		}
		return rest_ensure_response( array( 'state' => self::state()['state'] ) );
	}

	/**
	 * "Reset menus and branding": the menu and branding settings go back to
	 * how they are on a new install, and setup starts over. Swatches, the
	 * product and order screens, usage data and each user's own switches
	 * are left alone.
	 */
	public function reset(): \WP_REST_Response {
		delete_option( Options::MENU );
		delete_option( Options::BRANDING );
		update_option( self::OPTION, array( 'state' => 'new' ), false );

		$user_id = get_current_user_id();
		delete_user_meta( $user_id, self::NOTICE_META );
		delete_user_meta( $user_id, Preview::META );
		delete_user_meta( $user_id, Preview::SEEN_META );

		return rest_ensure_response(
			array(
				'state'    => 'new',
				'setupUrl' => self::url(),
			)
		);
	}

	/**
	 * "No thanks" on the feedback-call offer, per user.
	 */
	public function dismiss_feedback(): \WP_REST_Response {
		update_user_meta( get_current_user_id(), self::FEEDBACK_META, '1' );
		return rest_ensure_response( array( 'dismissed' => true ) );
	}

	/**
	 * Reminder on the Dashboard and Plugins screens until setup is done or
	 * the notice is dismissed.
	 */
	public function notice(): void {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( 'done' === self::state()['state'] || get_user_meta( get_current_user_id(), self::NOTICE_META, true ) ) {
			return;
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::DISMISS ), self::DISMISS );
		printf(
			'<div class="notice notice-info sawc-setup-notice"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> <a class="button-link" href="%5$s">%6$s</a></p></div>',
			esc_html__( 'Simplified Admin is active.', 'simplified-admin-for-woocommerce' ),
			esc_html__( 'Take 2 minutes to choose what each role sees in wp-admin.', 'simplified-admin-for-woocommerce' ),
			esc_url( self::url() ),
			esc_html__( 'Start setup', 'simplified-admin-for-woocommerce' ),
			esc_url( $dismiss ),
			esc_html__( 'Dismiss', 'simplified-admin-for-woocommerce' )
		);
	}

	/**
	 * Hides the reminder for this user.
	 */
	public function dismiss_notice(): void {
		check_admin_referer( self::DISMISS );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'simplified-admin-for-woocommerce' ), 403 );
		}
		update_user_meta( get_current_user_id(), self::NOTICE_META, '1' );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}
