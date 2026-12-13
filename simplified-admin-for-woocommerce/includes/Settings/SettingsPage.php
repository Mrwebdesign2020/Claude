<?php
/**
 * Settings › Simplified Admin (Figma screen 27).
 *
 * The screen is a React app. It saves through the core /wp/v2/settings
 * endpoint: the plugin options plus the core site_logo and site_icon settings.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Settings;

use SimplifiedAdmin\Branding\Branding;
use SimplifiedAdmin\Options;
use SimplifiedAdmin\Plugin;
use SimplifiedAdmin\Storefront\Swatches;
use SimplifiedAdmin\Usage\Usage;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the settings screen and loads its app.
 */
final class SettingsPage {

	public const SLUG = 'simplified-admin';

	/**
	 * Page hook suffix returned by add_options_page().
	 *
	 * @var string
	 */
	private string $hook = '';

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SAWC_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds the page under Settings.
	 */
	public function add_page(): void {
		$hook       = add_options_page(
			__( 'Simplified Admin', 'simplified-admin-for-woocommerce' ),
			__( 'Simplified Admin', 'simplified-admin-for-woocommerce' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
		$this->hook = is_string( $hook ) ? $hook : '';
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'simplified-admin-for-woocommerce' ) . '</a>' );
		return $links;
	}

	/**
	 * Page markup: the React app mounts in #sawc-settings.
	 */
	public function render(): void {
		echo '<div class="wrap sawc-settings-wrap"><div id="sawc-settings"><p>' . esc_html__( 'Loading…', 'simplified-admin-for-woocommerce' ) . '</p></div></div>';
	}

	/**
	 * Loads the app on the settings screen only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue( $hook_suffix ): void {
		if ( '' === $this->hook || $hook_suffix !== $this->hook ) {
			return;
		}

		wp_enqueue_media();

		$asset = Plugin::asset( 'settings' );
		wp_enqueue_script( 'sawc-settings', SAWC_URL . 'build/settings.js', $asset['dependencies'], $asset['version'], true );
		wp_enqueue_style( 'sawc-settings', SAWC_URL . 'build/settings.css', array( 'wp-components' ), $asset['version'] );
		wp_style_add_data( 'sawc-settings', 'rtl', 'replace' );
		wp_set_script_translations( 'sawc-settings', 'simplified-admin-for-woocommerce' );

		wp_add_inline_script( 'sawc-settings', 'window.sawcSettings = ' . wp_json_encode( $this->boot_data() ) . ';', 'before' );
	}

	/**
	 * Initial data for the app.
	 *
	 * @return array<string, mixed>
	 */
	private function boot_data(): array {
		$branding = Options::branding();
		$roles    = array();
		foreach ( wp_roles()->get_names() as $key => $name ) {
			$roles[] = array(
				'value' => $key,
				'label' => translate_user_role( $name ),
			);
		}

		$site_logo = (int) get_theme_mod( 'custom_logo' );
		if ( ! $site_logo ) {
			$site_logo = (int) get_option( 'site_logo' );
		}
		$site_icon = (int) get_option( 'site_icon' );

		return array(
			'branding'            => $branding,
			'menu'                => Options::menu(),
			'swatches'            => Options::swatches(),
			'swatchesOtherPlugin' => Swatches::other_plugin(),
			'roles'               => $roles,
			'siteName'            => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'wcActive'            => Plugin::woocommerce_active(),
			'media'               => array(
				'menuLogo' => self::media( (int) $branding['menu_logo'] ),
				'siteLogo' => self::media( $site_logo ),
				'siteIcon' => self::media( $site_icon ),
			),
			'loginUrl'            => wp_login_url(),
			'emailsUrl'           => admin_url( 'admin.php?page=wc-settings&tab=email' ),
			'tokens'              => ( new Branding() )->tokens(),
			'usage'               => self::usage(),
			'setupUrl'            => \SimplifiedAdmin\Setup\Setup::url(),
			'previews'            => \SimplifiedAdmin\Menu\Preview::roles(),
		);
	}

	/**
	 * The Usage data tab: the choice, the report as it would be sent now and the last report.
	 *
	 * @return array<string, mixed>|null Null when usage data is off in this build.
	 */
	private static function usage(): ?array {
		if ( '' === Usage::endpoint() ) {
			return null;
		}
		$last = Usage::last();
		return array(
			'choice'  => (string) get_option( Usage::OPTION, '' ),
			'payload' => (string) wp_json_encode( Usage::payload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ),
			'last'    => empty( $last['time'] ) ? null : array(
				'when' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['time'] ),
				'ok'   => (bool) $last['ok'],
			),
		);
	}

	/**
	 * Attachment summary for the app.
	 *
	 * @param int $id Attachment ID.
	 * @return array{id: int, url: string, filename: string}|null
	 */
	private static function media( int $id ): ?array {
		if ( ! $id ) {
			return null;
		}
		$url = wp_get_attachment_image_url( $id, 'medium' );
		if ( ! $url ) {
			return null;
		}
		return array(
			'id'       => $id,
			'url'      => (string) $url,
			'filename' => wp_basename( (string) get_attached_file( $id ) ),
		);
	}
}
