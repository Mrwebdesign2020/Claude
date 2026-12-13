<?php
/**
 * What the setup screen's Apply saves.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Menu\Presets;
use SimplifiedAdmin\Menu\Profiles;
use SimplifiedAdmin\Setup\Plan;

final class SetupPlanTest extends TestCase {

	private const CORE  = array( 'dashboard', 'orders', 'products', 'customers', 'coupons', 'marketing', 'analytics', 'payments', 'posts', 'media', 'pages', 'comments', 'appearance', 'plugins', 'users', 'tools', 'settings' );
	private const ROLES = array( 'administrator', 'editor', 'author', 'contributor', 'subscriber', 'shop_manager', 'customer' );

	private static function legacy(): array {
		return Profiles::normalize( array(), array( 'administrator', 'shop_manager' ), self::CORE );
	}

	private static function input( array $raw ): ?array {
		return Plan::input( $raw, self::CORE, self::ROLES );
	}

	public function test_bad_answers_are_refused(): void {
		$this->assertNull( self::input( array( 'audience' => 'robots', 'preset' => 'shop' ) ) );
		$this->assertNull( self::input( array( 'audience' => 'client', 'preset' => 'nope' ) ) );
		// The old menu is not one of the setup's choices.
		$this->assertNull( self::input( array( 'audience' => 'client', 'preset' => 'classic' ) ) );
	}

	public function test_client_roles_are_cleaned(): void {
		$input = self::input(
			array(
				'audience' => 'client',
				'preset'   => 'shop',
				'roles'    => array( 'shop_manager', 'editor', 'shop_manager', 'customer', 'ghost', 'subscriber' ),
				'items'    => array( 'plugins' ),
			)
		);
		$this->assertSame( array( 'shop_manager', 'editor' ), $input['roles'] );
		// A preset ignores submitted items.
		$this->assertSame( Presets::items( Presets::SHOP ), $input['items'] );
		$this->assertNull( $input['branding'] );
	}

	public function test_client_path_replaces_the_menu_and_keeps_admins_full(): void {
		$input = self::input(
			array(
				'audience' => 'client',
				'preset'   => 'custom',
				'items'    => array( 'orders', 'plugin:wpseo_dashboard', 'nope' ),
				'roles'    => array( 'shop_manager', 'editor' ),
			)
		);
		$saved = Profiles::normalize( Plan::menu( self::legacy(), $input, 7, array( 'administrator' ) ), array(), self::CORE );

		$this->assertSame( array( 'shop_manager', 'editor' ), $saved['roles'] );
		$this->assertSame( array( 'dashboard', 'orders', 'plugin:wpseo_dashboard' ), $saved['profiles']['editor']['items'] );
		$this->assertSame( array(), $saved['toggle_roles'] );
		$this->assertSame( array(), $saved['exempt_users'] );
		// Administrators are no longer simplified.
		$this->assertNull( Profiles::for_roles( $saved, array( 'administrator' ), 7 ) );
		$this->assertFalse( Profiles::for_roles( $saved, array( 'shop_manager' ), 9 )['toggle'] );
	}

	public function test_ticking_other_administrators_never_simplifies_yourself(): void {
		$input = self::input(
			array(
				'audience' => 'client',
				'preset'   => 'minimal',
				'roles'    => array( 'shop_manager', 'administrator' ),
			)
		);
		$saved = Profiles::normalize( Plan::menu( self::legacy(), $input, 7, array( 'administrator' ) ), array(), self::CORE );

		$this->assertNull( Profiles::for_roles( $saved, array( 'administrator' ), 7 ) );
		$this->assertSame( array( 'dashboard', 'orders', 'pages' ), Profiles::for_roles( $saved, array( 'administrator' ), 8 )['items'] );
	}

	public function test_own_shop_simplifies_your_roles_with_the_link_and_keeps_the_rest(): void {
		$menu          = self::legacy();
		$menu['exempt_users'] = array( 7, 3 );
		$input         = self::input(
			array(
				'audience' => 'own',
				'preset'   => 'shop',
				'roles'    => array( 'editor' ),
				'branding' => array( 'accent' => '#000000' ),
			)
		);
		$this->assertSame( array(), $input['roles'] );
		$this->assertNull( $input['branding'] );

		$saved = Profiles::normalize( Plan::menu( $menu, $input, 7, array( 'administrator' ) ), array(), self::CORE );
		$this->assertSame( 'shop', $saved['profiles']['administrator']['preset'] );
		$this->assertSame( 'classic', $saved['profiles']['shop_manager']['preset'] );
		$this->assertContains( 'administrator', $saved['toggle_roles'] );
		$this->assertSame( array( 3 ), $saved['exempt_users'] );
		$this->assertTrue( Profiles::for_roles( $saved, array( 'administrator' ), 7 )['toggle'] );
	}

	public function test_branding_maps_the_three_switches(): void {
		$current = array(
			'enabled'    => false,
			'preset'     => 'wordpress',
			'primary'    => '#2271B1',
			'sidebar'    => '#1D2327',
			'scope'      => 'everyone',
			'login'      => true,
			'emails'     => true,
			'menu_logo'  => 4,
			'login_logo' => 5,
			'howdy'      => false,
		);
		$input   = self::input(
			array(
				'audience' => 'client',
				'preset'   => 'shop',
				'branding' => array(
					'logo'   => 0,
					'accent' => '0b5c63',
					'login'  => true,
					'admin'  => false,
					'howdy'  => true,
				),
			)
		);
		$saved   = Plan::branding( $current, $input['branding'] );

		$this->assertTrue( $saved['enabled'] );
		$this->assertSame( 'brand', $saved['preset'] );
		$this->assertSame( '#0B5C63', $saved['primary'] );
		$this->assertSame( 'choice', $saved['scope'] );
		$this->assertTrue( $saved['howdy'] );
		// No new logo keeps the old one; untouched settings stay.
		$this->assertSame( 5, $saved['login_logo'] );
		$this->assertTrue( $saved['emails'] );
		$this->assertSame( 4, $saved['menu_logo'] );

		$this->assertSame( $current, Plan::branding( $current, null ) );
	}

	public function test_summary_counts_from_the_real_menu(): void {
		$catalog = array(
			'top'   => array( array( 'id' => 'dashboard' ), array( 'id' => 'posts' ), array( 'id' => 'plugin:woocommerce' ), array( 'id' => 'products' ), array( 'id' => 'pages' ) ),
			'items' => array( array( 'id' => 'dashboard' ), array( 'id' => 'posts' ), array( 'id' => 'plugin:woocommerce' ), array( 'id' => 'products' ), array( 'id' => 'pages' ), array( 'id' => 'orders' ) ),
		);
		$this->assertSame(
			array(
				'before' => 5,
				'after'  => 4,
				'hidden' => 2,
			),
			Plan::summary( $catalog, array( 'orders', 'products', 'customers', 'pages' ) )
		);
	}
}
