<?php
/**
 * Admin branding: brand colours in wp-admin, the login page and WooCommerce emails.
 *
 * Colours are printed as CSS custom properties and used by one stylesheet,
 * registered as an admin colour scheme with wp_admin_css_color(). "Everyone on
 * this site" forces that scheme for every user; "Let each user choose" only
 * adds it to Users › Profile › Admin Color Scheme.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Branding;

use SimplifiedAdmin\Options;
use SimplifiedAdmin\Palette;
use SimplifiedAdmin\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Branding module.
 */
final class Branding {

	public const SCHEME = 'sawc-brand';

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'register_scheme' ) );
		add_filter( 'get_user_option_admin_color', array( $this, 'force_scheme' ) );
		add_action( 'admin_head', array( $this, 'print_tokens' ), 1 );
		add_action( 'admin_head-profile.php', array( $this, 'hide_scheme_picker' ) );
		add_action( 'admin_head-user-edit.php', array( $this, 'hide_scheme_picker' ) );

		add_action( 'login_enqueue_scripts', array( $this, 'login_styles' ) );
		add_filter( 'login_headerurl', array( $this, 'login_url' ) );
		add_filter( 'login_headertext', array( $this, 'login_text' ) );
		add_action( 'admin_bar_menu', array( $this, 'replace_howdy' ), 9999 );

		add_filter( 'pre_option_woocommerce_email_base_color', array( $this, 'email_base_color' ) );
		add_filter( 'pre_option_woocommerce_email_header_image', array( $this, 'email_header_image' ) );
	}

	/**
	 * Current branding settings.
	 *
	 * @return array<string, mixed>
	 */
	private function settings(): array {
		return Options::branding();
	}

	/**
	 * Admin tokens for the saved colours.
	 *
	 * @return array<string, string>
	 */
	public function tokens(): array {
		$settings = $this->settings();
		return Palette::tokens( (string) $settings['primary'], (string) $settings['sidebar'] );
	}

	/**
	 * Registers the brand colour scheme.
	 */
	public function register_scheme(): void {
		$settings = $this->settings();
		if ( ! $settings['enabled'] ) {
			return;
		}
		$tokens = $this->tokens();
		$asset  = Plugin::asset( 'colors' );

		wp_admin_css_color(
			self::SCHEME,
			__( 'Your brand', 'simplified-admin-for-woocommerce' ),
			add_query_arg( 'ver', $asset['version'], SAWC_URL . 'build/colors.css' ),
			array( $tokens['sidebar'], $tokens['sidebar-sub'], $tokens['brand'], $tokens['brand-50'] ),
			array(
				'base'    => $tokens['sidebar-text'],
				'focus'   => $tokens['on-brand'],
				'current' => $tokens['on-brand'],
			)
		);
	}

	/**
	 * Forces the brand scheme for everyone, when chosen.
	 *
	 * @param mixed $scheme The user's saved admin colour scheme.
	 * @return mixed
	 */
	public function force_scheme( $scheme ) {
		$settings = $this->settings();
		if ( $settings['enabled'] && 'everyone' === $settings['scope'] ) {
			return self::SCHEME;
		}
		return $scheme;
	}

	/**
	 * Hides the colour scheme picker in profiles when the brand is forced.
	 */
	public function hide_scheme_picker(): void {
		$settings = $this->settings();
		if ( $settings['enabled'] && 'everyone' === $settings['scope'] ) {
			remove_action( 'admin_color_scheme_picker', 'admin_color_scheme_picker' );
		}
	}

	/**
	 * CSS custom properties for the tokens.
	 *
	 * @param array<string, string> $tokens Token name => hex colour.
	 */
	public static function css_variables( array $tokens ): string {
		$css = '';
		foreach ( $tokens as $name => $hex ) {
			$hex = Palette::normalize( $hex );
			if ( null !== $hex ) {
				$css .= '--sawc-' . sanitize_key( $name ) . ':' . $hex . ';';
			}
		}
		return ':root{' . $css . '}';
	}

	/**
	 * Prints the colour tokens in wp-admin.
	 */
	public function print_tokens(): void {
		if ( ! $this->settings()['enabled'] ) {
			return;
		}
		$tokens = $this->tokens();
		$css    = self::css_variables( $tokens );

		// @wordpress/components and wc-admin also read the theme colour as an "r, g, b" list.
		if ( 'everyone' === $this->settings()['scope'] || self::SCHEME === get_user_option( 'admin_color' ) ) {
			$css .= ':root{--wp-admin-theme-color--rgb:' . implode( ',', Palette::rgb( $tokens['brand'] ) ) . ';}';
		}

		printf( "<style id=\"sawc-tokens\">%s</style>\n", $css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from normalised hex colours and integers only.
	}

	/**
	 * URL of the logo for light backgrounds: the WordPress Site Logo.
	 */
	public static function site_logo_url(): string {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( ! $logo_id ) {
			$logo_id = (int) get_option( 'site_logo' );
		}
		return $logo_id ? (string) wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
	}

	/**
	 * Whether the login page uses the branding.
	 */
	private function login_enabled(): bool {
		$settings = $this->settings();
		return $settings['enabled'] && $settings['login'];
	}

	/**
	 * Logo and primary colour on the login screen.
	 */
	public function login_styles(): void {
		if ( ! $this->login_enabled() ) {
			return;
		}
		$tokens = $this->tokens();
		$login  = (int) $this->settings()['login_logo'];
		$logo   = $login ? (string) wp_get_attachment_image_url( $login, 'medium' ) : '';
		$logo   = '' !== $logo ? $logo : self::site_logo_url();

		$css = self::css_variables( $tokens );
		if ( '' !== $logo ) {
			$css .= sprintf(
				'#login h1 a,.login h1 a{background-image:url("%s");background-size:contain;background-position:center;width:100%%;max-width:280px;height:80px;}',
				esc_url_raw( $logo )
			);
		}
		$css .= '.login .button-primary{background:var(--sawc-brand);border-color:var(--sawc-brand);color:var(--sawc-on-brand);}'
			. '.login .button-primary:hover,.login .button-primary:focus{background:var(--sawc-brand-dark);border-color:var(--sawc-brand-dark);color:var(--sawc-on-brand);}'
			. '.login input[type=text]:focus,.login input[type=password]:focus,.login input[type=checkbox]:focus{border-color:var(--sawc-brand);box-shadow:0 0 0 1px var(--sawc-brand);}'
			. '.login #backtoblog a:hover,.login #nav a:hover,.login .privacy-policy-link:hover{color:var(--sawc-brand);}'
			. '.login .button.wp-hide-pw{color:var(--sawc-brand);}';

		wp_register_style( 'sawc-login', false, array(), SAWC_VERSION );
		wp_enqueue_style( 'sawc-login' );
		wp_add_inline_style( 'sawc-login', $css );
	}

	/**
	 * Shows just the user's name in the toolbar instead of "Howdy, name".
	 *
	 * @param \WP_Admin_Bar $bar The toolbar.
	 */
	public function replace_howdy( $bar ): void {
		$settings = $this->settings();
		if ( ! $settings['enabled'] || ! $settings['howdy'] || ! is_object( $bar ) ) {
			return;
		}
		$node = $bar->get_node( 'my-account' );
		$user = wp_get_current_user();
		if ( ! $node || ! $user->exists() ) {
			return;
		}
		$avatar = get_avatar( $user->ID, 26 );
		$bar->add_node(
			array(
				'id'    => 'my-account',
				'title' => '<span class="display-name">' . esc_html( $user->display_name ) . '</span>' . ( $avatar ? $avatar : '' ),
			)
		);
	}

	/**
	 * Links the login logo to the store instead of wordpress.org.
	 *
	 * @param string $url Default URL.
	 */
	public function login_url( $url ) {
		return $this->login_enabled() ? home_url( '/' ) : $url;
	}

	/**
	 * Uses the site name as the login logo text.
	 *
	 * @param string $text Default text.
	 */
	public function login_text( $text ) {
		return $this->login_enabled() ? get_bloginfo( 'name' ) : $text;
	}

	/**
	 * Whether WooCommerce emails use the branding.
	 */
	private function emails_enabled(): bool {
		$settings = $this->settings();
		return $settings['enabled'] && $settings['emails'] && Plugin::woocommerce_active();
	}

	/**
	 * Uses the primary colour as the WooCommerce email base colour.
	 *
	 * @param mixed $value False to use the saved option.
	 * @return mixed
	 */
	public function email_base_color( $value ) {
		return $this->emails_enabled() ? $this->settings()['primary'] : $value;
	}

	/**
	 * Uses the Site Logo as the WooCommerce email header image.
	 *
	 * @param mixed $value False to use the saved option.
	 * @return mixed
	 */
	public function email_header_image( $value ) {
		if ( ! $this->emails_enabled() ) {
			return $value;
		}
		$logo = self::site_logo_url();
		return '' !== $logo ? $logo : $value;
	}
}
