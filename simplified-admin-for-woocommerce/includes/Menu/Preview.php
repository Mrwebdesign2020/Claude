<?php
/**
 * Lets an administrator look at the menu of a simplified role.
 *
 * The preview changes the menu (and the Dashboard overview) only. The
 * administrator keeps their own permissions, so pages they open still work
 * as usual; the banner says so.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Menu;

use SimplifiedAdmin\Options;
use SimplifiedAdmin\Settings\SettingsPage;

defined( 'ABSPATH' ) || exit;

/**
 * Preview mode: a short-lived user meta on the administrator.
 */
final class Preview {

	public const META      = 'sawc_preview_role';
	public const SEEN_META = 'sawc_previewed';
	private const START    = 'sawc_preview';
	private const STOP     = 'sawc_preview_exit';
	private const TTL      = HOUR_IN_SECONDS;

	/**
	 * The preview of the current user, resolved once per request.
	 *
	 * @var array{role: string, until: int, back: string, full: bool}|null|false False until resolved.
	 */
	private static $state = false;

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::START, array( $this, 'start' ) );
		add_action( 'admin_post_' . self::STOP, array( $this, 'stop' ) );
		add_action( 'admin_head', array( $this, 'styles' ) );
		add_action( 'in_admin_header', array( $this, 'banner' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	/**
	 * The role being previewed by the current user, or null.
	 */
	public static function role(): ?string {
		$state = self::state();
		return $state ? $state['role'] : null;
	}

	/**
	 * Whether the previewed role has switched to the full WordPress menu.
	 */
	public static function full_menu(): bool {
		$state = self::state();
		return $state ? $state['full'] : false;
	}

	/**
	 * Flips the full-menu switch inside the preview, so the administrator's
	 * own choice is left alone.
	 */
	public static function toggle_full_menu(): void {
		$state = self::state();
		if ( ! $state ) {
			return;
		}
		$state['full'] = ! $state['full'];
		update_user_meta( get_current_user_id(), self::META, $state );
		self::$state = $state;
	}

	/**
	 * Link that starts a preview of a role.
	 *
	 * @param string $role Role slug.
	 */
	public static function url( string $role ): string {
		// Not wp_nonce_url(): it escapes "&" for HTML, and this URL goes into JSON.
		return add_query_arg(
			array(
				'action'   => self::START,
				'role'     => rawurlencode( $role ),
				'_wpnonce' => wp_create_nonce( self::START ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Roles that can be previewed: those with a simplified menu.
	 *
	 * @return array<int, array{role: string, label: string, url: string}>
	 */
	public static function roles(): array {
		$settings = Options::menu();
		if ( ! $settings['enabled'] ) {
			return array();
		}
		$out = array();
		foreach ( (array) $settings['roles'] as $role ) {
			if ( self::previewable( (string) $role ) ) {
				$out[] = array(
					'role'  => (string) $role,
					'label' => self::label( (string) $role ),
					'url'   => self::url( (string) $role ),
				);
			}
		}
		return $out;
	}

	/**
	 * Translated name of a role.
	 *
	 * @param string $role Role slug.
	 */
	public static function label( string $role ): string {
		$names = wp_roles()->get_names();
		return isset( $names[ $role ] ) ? translate_user_role( $names[ $role ] ) : $role;
	}

	/**
	 * Whether a role exists and has a simplified menu right now.
	 *
	 * @param string $role Role slug.
	 */
	private static function previewable( string $role ): bool {
		$settings = Options::menu();
		return $settings['enabled']
			&& null !== get_role( $role )
			&& null !== Profiles::for_roles( $settings, array( $role ) );
	}

	/**
	 * The stored preview, cleared once it has expired or no longer applies.
	 *
	 * @return array{role: string, until: int, back: string, full: bool}|null
	 */
	private static function state(): ?array {
		if ( false !== self::$state ) {
			return self::$state;
		}
		self::$state = null;

		$user_id = get_current_user_id();
		if ( ! $user_id || ! current_user_can( 'manage_options' ) ) {
			return null;
		}
		$raw = get_user_meta( $user_id, self::META, true );
		if ( ! is_array( $raw ) ) {
			return null;
		}
		$state = array(
			'role'  => (string) ( $raw['role'] ?? '' ),
			'until' => (int) ( $raw['until'] ?? 0 ),
			'back'  => (string) ( $raw['back'] ?? '' ),
			'full'  => ! empty( $raw['full'] ),
		);
		if ( $state['until'] < time() || ! self::previewable( $state['role'] ) ) {
			delete_user_meta( $user_id, self::META );
			return null;
		}
		self::$state = $state;
		return $state;
	}

	/**
	 * Starts a preview and opens the Dashboard.
	 */
	public function start(): void {
		check_admin_referer( self::START );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to preview menus.', 'simplified-admin-for-woocommerce' ), '', array( 'response' => 403 ) );
		}

		$role = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : '';
		if ( ! self::previewable( $role ) ) {
			wp_die( esc_html__( 'This role has no simplified menu to preview.', 'simplified-admin-for-woocommerce' ), '', array( 'response' => 400 ) );
		}

		$back = (string) wp_get_referer();
		update_user_meta( get_current_user_id(), self::SEEN_META, '1' );
		update_user_meta(
			get_current_user_id(),
			self::META,
			array(
				'role'  => $role,
				'until' => time() + self::TTL,
				'back'  => $back ? $back : '',
				'full'  => false,
			)
		);

		wp_safe_redirect( admin_url() );
		exit;
	}

	/**
	 * Ends the preview and goes back to where it was started.
	 */
	public function stop(): void {
		check_admin_referer( self::STOP );

		$user_id = get_current_user_id();
		$raw     = get_user_meta( $user_id, self::META, true );
		delete_user_meta( $user_id, self::META );

		$settings = admin_url( 'options-general.php?page=' . SettingsPage::SLUG . '#menu' );
		$back     = is_array( $raw ) ? (string) ( $raw['back'] ?? '' ) : '';
		// The setup screen would start over, so finish on the Menu settings instead.
		if ( '' === $back || false !== strpos( $back, 'page=sawc-setup' ) ) {
			$back = $settings;
		}

		wp_safe_redirect( wp_validate_redirect( $back, $settings ) );
		exit;
	}

	/**
	 * Adds a body class while previewing.
	 *
	 * @param string $classes Space-separated body classes.
	 */
	public function body_class( $classes ) {
		return self::role() ? $classes . ' sawc-previewing' : $classes;
	}

	/**
	 * Banner styles. Small enough to inline, and needed on every screen.
	 */
	public function styles(): void {
		if ( ! self::role() ) {
			return;
		}
		?>
		<style id="sawc-preview-css">
			.sawc-preview{--sawc-preview-h:48px;position:fixed;inset:0 0 auto;z-index:100000;box-sizing:border-box;height:var(--sawc-preview-h);display:flex;align-items:center;gap:12px;padding:0 16px 0 20px;background:#0b5c63;color:#fff;font-size:13px;line-height:1.3}
			.sawc-preview__icon{flex:none;width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
			.sawc-preview__text{flex:1;min-width:0;margin:0}
			.sawc-preview__text strong{font-weight:600}
			.sawc-preview__note{opacity:.85}
			.sawc-preview__exit{flex:none;display:inline-flex;align-items:center;min-height:32px;padding:0 14px;border-radius:4px;background:#fff;color:#0b5c63;font-weight:600;text-decoration:none}
			.sawc-preview__exit:hover,.sawc-preview__exit:focus{background:#e6f1f2;color:#073f44}
			.sawc-preview__exit:focus{outline:2px solid #fff;outline-offset:2px;box-shadow:none}
			html.wp-toolbar{padding-top:calc(32px + 48px)}
			#wpadminbar{top:48px}
			@media screen and (max-width:782px){
				html.wp-toolbar{padding-top:calc(46px + 48px)}
				.sawc-preview__note{display:none}
			}
			@media screen and (max-width:600px){
				/* Here the toolbar scrolls with the page, placed against the body, which starts below both bars. */
				#wpadminbar{top:-46px!important}
			}
		</style>
		<?php
	}

	/**
	 * The banner with "Exit preview", above the toolbar.
	 */
	public function banner(): void {
		$role = self::role();
		if ( ! $role ) {
			return;
		}
		$exit = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::STOP ), self::STOP );
		?>
		<div class="sawc-preview" role="region" aria-label="<?php esc_attr_e( 'Menu preview', 'simplified-admin-for-woocommerce' ); ?>">
			<svg class="sawc-preview__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
			<p class="sawc-preview__text">
				<strong>
				<?php
				/* translators: %s: role name, such as Shop manager. */
				echo esc_html( sprintf( __( 'Previewing the %s menu.', 'simplified-admin-for-woocommerce' ), self::label( $role ) ) );
				?>
				</strong>
				<span class="sawc-preview__note"><?php esc_html_e( 'Pages you open still use your own permissions.', 'simplified-admin-for-woocommerce' ); ?></span>
			</p>
			<a class="sawc-preview__exit" href="<?php echo esc_url( $exit ); ?>"><?php esc_html_e( 'Exit preview', 'simplified-admin-for-woocommerce' ); ?></a>
		</div>
		<?php
	}
}
