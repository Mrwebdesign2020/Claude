<?php
/**
 * Plugin options: registration, defaults and sanitising.
 *
 * Both options are registered with show_in_rest, so the settings screen saves
 * them through the core /wp/v2/settings endpoint with its permission checks.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin;

defined( 'ABSPATH' ) || exit;

/**
 * Option names, defaults and getters.
 */
final class Options {

	public const BRANDING = 'sawc_branding';
	public const MENU     = 'sawc_menu';
	public const SWATCHES = 'sawc_swatches';
	public const CATALOG  = 'sawc_menu_catalog';

	/**
	 * Default branding settings: WordPress default colours, branding off.
	 *
	 * @return array<string, mixed>
	 */
	public static function branding_defaults(): array {
		return array(
			'enabled'    => false,
			'preset'     => 'wordpress',
			'primary'    => Palette::DEFAULT_PRIMARY,
			'sidebar'    => Palette::DEFAULT_SIDEBAR,
			'scope'      => 'everyone',
			'login'      => true,
			'emails'     => false,
			'menu_logo'  => 0,
			'login_logo' => 0,
			'howdy'      => false,
		);
	}

	/**
	 * Default menu settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function menu_defaults(): array {
		return array(
			'enabled' => true,
			'roles'   => array( 'administrator', 'shop_manager' ),
		);
	}

	/**
	 * Default storefront swatch settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function swatches_defaults(): array {
		return array(
			'enabled'        => true,
			'dropdown_after' => 12,
			'mobile_bar'     => true,
		);
	}

	/**
	 * Registers the settings for the options API and the REST API.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'register_settings' ) );
		add_action( 'init', array( self::class, 'register_swatches' ) );
	}

	/**
	 * Callback for init.
	 */
	public static function register_settings(): void {
		register_setting(
			'sawc',
			self::BRANDING,
			array(
				'type'              => 'object',
				'default'           => self::branding_defaults(),
				'sanitize_callback' => array( self::class, 'sanitize_branding' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'enabled'    => array( 'type' => 'boolean' ),
							'preset'     => array( 'type' => 'string' ),
							'primary'    => array( 'type' => 'string' ),
							'sidebar'    => array( 'type' => 'string' ),
							'scope'      => array(
								'type' => 'string',
								'enum' => array( 'everyone', 'choice' ),
							),
							'login'      => array( 'type' => 'boolean' ),
							'emails'     => array( 'type' => 'boolean' ),
							'menu_logo'  => array( 'type' => 'integer' ),
							'login_logo' => array( 'type' => 'integer' ),
							'howdy'      => array( 'type' => 'boolean' ),
						),
					),
				),
			)
		);

		register_setting(
			'sawc',
			self::MENU,
			array(
				'type'              => 'object',
				'default'           => self::menu_defaults(),
				'sanitize_callback' => array( self::class, 'sanitize_menu' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'enabled'      => array( 'type' => 'boolean' ),
							'roles'        => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
							'profiles'     => array(
								'type'                 => 'object',
								'additionalProperties' => array(
									'type'       => 'object',
									'properties' => array(
										'preset' => array( 'type' => 'string' ),
										'items'  => array(
											'type'  => 'array',
											'items' => array( 'type' => 'string' ),
										),
									),
								),
							),
							'toggle_roles' => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
							'exempt_users' => array(
								'type'  => 'array',
								'items' => array( 'type' => 'integer' ),
							),
						),
					),
				),
			)
		);
	}

	/**
	 * Callback for init: the storefront swatch setting.
	 */
	public static function register_swatches(): void {
		register_setting(
			'sawc',
			self::SWATCHES,
			array(
				'type'              => 'object',
				'default'           => self::swatches_defaults(),
				'sanitize_callback' => array( self::class, 'sanitize_swatches' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'enabled'        => array( 'type' => 'boolean' ),
							'dropdown_after' => array(
								'type'    => 'integer',
								'minimum' => 2,
								'maximum' => 100,
							),
							'mobile_bar'     => array( 'type' => 'boolean' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Current storefront swatch settings merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function swatches(): array {
		$saved = get_option( self::SWATCHES, array() );
		return self::sanitize_swatches( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Sanitises the swatch option.
	 *
	 * @param mixed $value Raw value.
	 * @return array<string, mixed>
	 */
	public static function sanitize_swatches( $value ): array {
		$defaults = self::swatches_defaults();
		$value    = is_array( $value ) ? $value : array();
		$after    = (int) ( $value['dropdown_after'] ?? $defaults['dropdown_after'] );

		return array(
			'enabled'        => (bool) ( $value['enabled'] ?? $defaults['enabled'] ),
			'dropdown_after' => min( 100, max( 2, $after ) ),
			'mobile_bar'     => (bool) ( $value['mobile_bar'] ?? $defaults['mobile_bar'] ),
		);
	}

	/**
	 * Current branding settings merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function branding(): array {
		$saved = get_option( self::BRANDING, array() );
		return self::sanitize_branding( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Current menu settings merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function menu(): array {
		$saved = get_option( self::MENU, array() );
		return self::sanitize_menu( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Sanitises the branding option.
	 *
	 * @param mixed $value Raw value.
	 * @return array<string, mixed>
	 */
	public static function sanitize_branding( $value ): array {
		$defaults = self::branding_defaults();
		$value    = is_array( $value ) ? $value : array();

		$presets = array( 'brand', 'wordpress', 'modern', 'midnight', 'ocean', 'coffee' );

		return array(
			'enabled'    => (bool) ( $value['enabled'] ?? $defaults['enabled'] ),
			'preset'     => in_array( $value['preset'] ?? '', $presets, true ) ? $value['preset'] : $defaults['preset'],
			'primary'    => Palette::normalize( (string) ( $value['primary'] ?? '' ) ) ?? $defaults['primary'],
			'sidebar'    => Palette::normalize( (string) ( $value['sidebar'] ?? '' ) ) ?? $defaults['sidebar'],
			'scope'      => in_array( $value['scope'] ?? '', array( 'everyone', 'choice' ), true ) ? $value['scope'] : $defaults['scope'],
			'login'      => (bool) ( $value['login'] ?? $defaults['login'] ),
			'emails'     => (bool) ( $value['emails'] ?? $defaults['emails'] ),
			'menu_logo'  => max( 0, (int) ( $value['menu_logo'] ?? 0 ) ),
			'login_logo' => max( 0, (int) ( $value['login_logo'] ?? 0 ) ),
			'howdy'      => (bool) ( $value['howdy'] ?? $defaults['howdy'] ),
		);
	}

	/**
	 * Sanitises the menu option.
	 *
	 * @param mixed $value Raw value.
	 * @return array<string, mixed>
	 */
	public static function sanitize_menu( $value ): array {
		return Menu\Profiles::normalize(
			is_array( $value ) ? $value : array(),
			self::menu_defaults()['roles'],
			array_column( Menu\MenuSpec::items(), 'id' )
		);
	}

	/**
	 * The menu catalog stored by Menu::record_catalog(), or null before an
	 * administrator has loaded wp-admin.
	 *
	 * @return array{top: array, items: array, updated: int}|null
	 */
	public static function catalog(): ?array {
		$saved = get_option( self::CATALOG );
		return is_array( $saved ) && isset( $saved['top'], $saved['items'] ) ? $saved : null;
	}
}
