<?php
/**
 * Presets, per-role profiles and the menu catalog.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Menu\Catalog;
use SimplifiedAdmin\Menu\MenuBuilder;
use SimplifiedAdmin\Menu\Presets;
use SimplifiedAdmin\Menu\Profiles;

final class MenuProfilesTest extends TestCase {

	/** MenuSpec::items() as it is now, without translations. */
	private static function spec(): array {
		return array(
			array( 'id' => 'dashboard', 'match' => array( 'index.php' ) ),
			array( 'id' => 'orders', 'label' => 'Orders', 'icon' => 'dashicons-cart', 'match' => array( 'admin.php?page=wc-orders', 'edit.php?post_type=shop_order' ) ),
			array( 'id' => 'products', 'match' => array( 'edit.php?post_type=product' ) ),
			array( 'id' => 'customers', 'label' => 'Customers', 'icon' => 'dashicons-groups', 'match' => array( 'admin.php?page=wc-admin&path=/customers' ) ),
			array( 'id' => 'coupons', 'label' => 'Coupons', 'icon' => 'dashicons-tickets-alt', 'match' => array( 'edit.php?post_type=shop_coupon' ) ),
			array( 'id' => 'marketing', 'match' => array( 'admin.php?page=woocommerce-marketing' ) ),
			array( 'id' => 'analytics', 'match' => array( 'admin.php?page=wc-admin&path=/analytics/overview' ) ),
			array( 'id' => 'payments', 'label' => 'Payments', 'icon' => 'dashicons-money-alt', 'match' => array( 'admin.php?page=wc-settings&tab=checkout&from=PAYMENTS_MENU_ITEM', 'admin.php?page=wc-settings&tab=checkout' ) ),
			array( 'id' => 'posts', 'section' => 'site', 'match' => array( 'edit.php' ) ),
			array( 'id' => 'media', 'section' => 'site', 'match' => array( 'upload.php' ) ),
			array( 'id' => 'pages', 'section' => 'site', 'match' => array( 'edit.php?post_type=page' ) ),
			array( 'id' => 'comments', 'section' => 'site', 'match' => array( 'edit-comments.php' ) ),
			array( 'id' => 'appearance', 'section' => 'site', 'match' => array( 'themes.php' ) ),
			array( 'id' => 'plugins', 'section' => 'site', 'match' => array( 'plugins.php' ) ),
			array( 'id' => 'users', 'section' => 'site', 'match' => array( 'users.php', 'profile.php' ) ),
			array( 'id' => 'tools', 'section' => 'site', 'match' => array( 'tools.php' ) ),
			array( 'id' => 'settings', 'section' => 'site', 'match' => array( 'options-general.php' ) ),
		);
	}

	private static function core_ids(): array {
		return array_column( self::spec(), 'id' );
	}

	/** The WordPress + WooCommerce menu fixture from MenuBuilderTest. */
	private static function fixture( string $name ): array {
		$method = new ReflectionMethod( MenuBuilderTest::class, $name );
		$method->setAccessible( true );
		return $method->invoke( null );
	}

	private static function visible( array $items ): array {
		$result = MenuBuilder::build( self::fixture( 'wp_menu' ), self::fixture( 'wp_submenu' ), Presets::spec_for( $items, self::spec() ) );
		$out    = array();
		foreach ( $result['menu'] as $entry ) {
			$classes = (string) ( $entry[4] ?? '' );
			if ( false === strpos( $classes, MenuBuilder::HIDDEN_CLASS ) && '' !== $entry[0] ) {
				$out[] = trim( (string) preg_replace( '/<span.*$/s', '', $entry[0] ) );
			}
		}
		return $out;
	}

	public function test_classic_preset_keeps_the_menu_as_it_was(): void {
		// Same items as MenuBuilderTest::test_visible_items_match_the_design, without the toggle.
		$this->assertSame(
			array( 'Dashboard', 'Orders', 'Products', 'Customers', 'Coupons', 'Marketing', 'Analytics', 'Posts', 'Media', 'Pages', 'Appearance', 'Plugins', 'Users', 'Settings' ),
			self::visible( Presets::items( Presets::CLASSIC ) )
		);
	}

	public function test_presets_match_the_onboarding_design(): void {
		$this->assertSame( array( 'Dashboard', 'Orders', 'Products', 'Customers', 'Analytics', 'Pages' ), self::visible( Presets::items( Presets::SHOP ) ) );
		$this->assertSame( array( 'Dashboard', 'Posts', 'Media', 'Pages', 'Comments' ), self::visible( Presets::items( Presets::CONTENT ) ) );
		$this->assertSame( array( 'Dashboard', 'Orders', 'Pages' ), self::visible( Presets::items( Presets::MINIMAL ) ) );
	}

	public function test_custom_items_can_show_another_plugins_menu_and_new_core_items(): void {
		$items = Presets::clean_items( array( 'orders', 'payments', 'tools', Presets::plugin_id( 'wpseo_dashboard' ) ), self::core_ids() );
		$this->assertSame( array( 'Dashboard', 'Orders', 'Payments', 'Tools', 'Yoast SEO' ), self::visible( $items ) );
	}

	public function test_dashboard_is_always_there_and_unknown_ids_are_dropped(): void {
		$this->assertSame(
			array( 'dashboard', 'orders', 'plugin:edit.php?post_type=wpcf7x' ),
			Presets::clean_items( array( 'orders', 'nope', 'orders', 'plugin:edit.php?post_type=wpcf7"<x>', 'plugin:' ), self::core_ids() )
		);
	}

	public function test_old_settings_become_classic_profiles_with_the_full_menu_link(): void {
		$settings = Profiles::normalize(
			array(
				'enabled' => true,
				'roles'   => array( 'administrator', 'shop_manager' ),
			),
			array( 'administrator', 'shop_manager' ),
			self::core_ids()
		);
		$this->assertSame( array( 'administrator', 'shop_manager' ), $settings['roles'] );
		$this->assertSame( array( 'administrator', 'shop_manager' ), $settings['toggle_roles'] );
		$this->assertSame( 'classic', $settings['profiles']['shop_manager']['preset'] );
		$this->assertSame( Presets::items( Presets::CLASSIC ), $settings['profiles']['administrator']['items'] );
	}

	public function test_nothing_stored_uses_the_default_roles(): void {
		$settings = Profiles::normalize( array(), array( 'administrator', 'shop_manager' ), self::core_ids() );
		$this->assertTrue( $settings['enabled'] );
		$this->assertSame( array( 'administrator', 'shop_manager' ), array_keys( $settings['profiles'] ) );
	}

	public function test_profiles_survive_a_save_and_roles_decide_membership(): void {
		$settings = Profiles::normalize(
			array(
				'enabled'      => true,
				'roles'        => array( 'shop_manager', 'editor' ),
				'profiles'     => array(
					'shop_manager' => array(
						'preset' => 'shop',
						'items'  => Presets::items( Presets::SHOP ),
					),
					'author'       => array( 'preset' => 'minimal' ),
				),
				'toggle_roles' => array( 'author' ),
			),
			array(),
			self::core_ids()
		);
		$this->assertSame( array( 'shop_manager', 'editor' ), array_keys( $settings['profiles'] ) );
		$this->assertSame( 'shop', $settings['profiles']['shop_manager']['preset'] );
		// Editor was added on the settings screen: classic, with the link, as before.
		$this->assertSame( 'classic', $settings['profiles']['editor']['preset'] );
		$this->assertSame( array( 'editor' ), $settings['toggle_roles'] );
	}

	public function test_a_preset_without_items_gets_the_preset_items_and_bad_presets_fall_back(): void {
		$settings = Profiles::normalize(
			array(
				'roles'    => array( 'editor', 'author' ),
				'profiles' => array(
					'editor' => array( 'preset' => 'content' ),
					'author' => array(
						'preset' => 'evil',
						'items'  => array( 'plugins' ),
					),
				),
			),
			array(),
			self::core_ids()
		);
		$this->assertSame( Presets::items( Presets::CONTENT ), $settings['profiles']['editor']['items'] );
		$this->assertSame( 'classic', $settings['profiles']['author']['preset'] );
	}

	public function test_a_user_with_two_roles_sees_both_and_keeps_the_link_if_one_allows_it(): void {
		$settings = Profiles::normalize(
			array(
				'roles'        => array( 'shop_manager', 'editor' ),
				'profiles'     => array(
					'shop_manager' => array( 'preset' => 'minimal' ),
					'editor'       => array( 'preset' => 'content' ),
				),
				'toggle_roles' => array(),
			),
			array(),
			self::core_ids()
		);
		$this->assertSame(
			array(
				'items'  => array( 'dashboard', 'orders', 'pages', 'posts', 'media', 'comments' ),
				'toggle' => false,
			),
			Profiles::for_roles( $settings, array( 'shop_manager', 'editor' ) )
		);
		$this->assertNull( Profiles::for_roles( $settings, array( 'subscriber' ) ) );
	}

	public function test_catalog_lists_the_real_menu(): void {
		$catalog = Catalog::scan( self::fixture( 'wp_menu' ), self::fixture( 'wp_submenu' ), self::spec() );

		$this->assertSame(
			array( 'Dashboard', 'Posts', 'Media', 'Pages', 'Comments', 'Products', 'WooCommerce', 'Payments', 'Analytics', 'Marketing', 'Appearance', 'Plugins', 'Users', 'Tools', 'Settings', 'Yoast SEO' ),
			array_column( $catalog['top'], 'label' )
		);

		$by_id = array_column( $catalog['items'], null, 'id' );
		// Orders and Customers exist as WooCommerce submenu pages.
		$this->assertSame( 'shop', $by_id['orders']['group'] );
		$this->assertSame( 'Orders', $by_id['orders']['label'] );
		$this->assertArrayHasKey( 'customers', $by_id );
		$this->assertArrayHasKey( 'coupons', $by_id );
		$this->assertSame( 'always', $by_id['dashboard']['group'] );
		$this->assertSame( 'plugins', $by_id['plugin:wpseo_dashboard']['group'] );
		$this->assertSame( 'Yoast SEO', $by_id['plugin:wpseo_dashboard']['label'] );
		$this->assertSame( 'plugins', $by_id['plugin:woocommerce']['group'] );
	}
}
