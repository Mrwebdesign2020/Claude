<?php
/**
 * MenuBuilder tests against a menu as WordPress 6.x and WooCommerce 9.x build it.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Menu\MenuBuilder;

final class MenuBuilderTest extends TestCase {

	/** The simplified structure, as in MenuSpec::items() but without translations. */
	private static function spec(): array {
		return array(
			array( 'id' => 'dashboard', 'match' => array( 'index.php' ) ),
			array( 'id' => 'orders', 'label' => 'Orders', 'icon' => 'dashicons-cart', 'match' => array( 'admin.php?page=wc-orders', 'edit.php?post_type=shop_order' ) ),
			array( 'id' => 'products', 'match' => array( 'edit.php?post_type=product' ) ),
			array( 'id' => 'customers', 'label' => 'Customers', 'icon' => 'dashicons-groups', 'match' => array( 'admin.php?page=wc-admin&path=/customers' ) ),
			array( 'id' => 'coupons', 'label' => 'Coupons', 'icon' => 'dashicons-tickets-alt', 'match' => array( 'edit.php?post_type=shop_coupon' ) ),
			array( 'id' => 'marketing', 'match' => array( 'admin.php?page=woocommerce-marketing' ) ),
			array( 'id' => 'analytics', 'match' => array( 'admin.php?page=wc-admin&path=/analytics/overview' ) ),
			array( 'id' => 'posts', 'section' => 'site', 'match' => array( 'edit.php' ) ),
			array( 'id' => 'media', 'section' => 'site', 'match' => array( 'upload.php' ) ),
			array( 'id' => 'pages', 'section' => 'site', 'match' => array( 'edit.php?post_type=page' ) ),
			array( 'id' => 'appearance', 'section' => 'site', 'match' => array( 'themes.php' ) ),
			array( 'id' => 'plugins', 'section' => 'site', 'match' => array( 'plugins.php' ) ),
			array( 'id' => 'users', 'section' => 'site', 'match' => array( 'users.php', 'profile.php' ) ),
			array( 'id' => 'settings', 'section' => 'site', 'match' => array( 'options-general.php' ) ),
		);
	}

	private static function extra(): array {
		return array(
			'toggle'            => array( 'Full WordPress menu', 'read', 'admin-post.php?action=sawc_toggle_menu&_wpnonce=abc', 'Full WordPress menu', 'menu-top sawc-menu-toggle', 'sawc-menu-toggle', 'dashicons-menu-alt3' ),
			'settings_children' => array( array( 'WooCommerce', 'manage_woocommerce', 'admin.php?page=wc-settings' ) ),
		);
	}

	/** $menu with WooCommerce (HPOS) and one unknown plugin. */
	private static function wp_menu(): array {
		return array(
			2      => array( 'Dashboard', 'read', 'index.php', '', 'menu-top menu-top-first menu-icon-dashboard', 'menu-dashboard', 'dashicons-dashboard' ),
			4      => array( '', 'read', 'separator1', '', 'wp-menu-separator' ),
			5      => array( 'Posts', 'edit_posts', 'edit.php', '', 'menu-top menu-icon-post', 'menu-posts', 'dashicons-admin-post' ),
			10     => array( 'Media', 'upload_files', 'upload.php', '', 'menu-top menu-icon-media', 'menu-media', 'dashicons-admin-media' ),
			20     => array( 'Pages', 'edit_pages', 'edit.php?post_type=page', '', 'menu-top menu-icon-page', 'menu-pages', 'dashicons-admin-page' ),
			25     => array( 'Comments', 'edit_posts', 'edit-comments.php', '', 'menu-top menu-icon-comments', 'menu-comments', 'dashicons-admin-comments' ),
			26     => array( 'Products', 'edit_products', 'edit.php?post_type=product', 'Products', 'menu-top menu-icon-product', 'menu-posts-product', 'dashicons-archive' ),
			'55.5' => array( 'WooCommerce', 'edit_others_shop_orders', 'woocommerce', 'WooCommerce', 'menu-top toplevel_page_woocommerce', 'toplevel_page_woocommerce', 'data:image/svg+xml;base64,xyz' ),
			'55.6' => array( 'Payments', 'manage_woocommerce', 'admin.php?page=wc-settings&tab=checkout', 'Payments', 'menu-top', 'toplevel_page_payments', 'dashicons-money-alt' ),
			'55.8' => array( 'Analytics', 'view_woocommerce_reports', 'wc-admin&path=/analytics/overview', 'Analytics', 'menu-top', 'toplevel_page_wc-admin-path--analytics-overview', 'dashicons-chart-bar' ),
			'58'   => array( 'Marketing', 'manage_woocommerce', 'woocommerce-marketing', 'Marketing', 'menu-top', 'toplevel_page_woocommerce-marketing', 'dashicons-megaphone' ),
			59     => array( '', 'read', 'separator2', '', 'wp-menu-separator' ),
			60     => array( 'Appearance', 'switch_themes', 'themes.php', '', 'menu-top menu-icon-appearance', 'menu-appearance', 'dashicons-admin-appearance' ),
			65     => array( 'Plugins', 'activate_plugins', 'plugins.php', '', 'menu-top menu-icon-plugins', 'menu-plugins', 'dashicons-admin-plugins' ),
			70     => array( 'Users', 'list_users', 'users.php', '', 'menu-top menu-icon-users', 'menu-users', 'dashicons-admin-users' ),
			75     => array( 'Tools', 'edit_posts', 'tools.php', '', 'menu-top menu-icon-tools', 'menu-tools', 'dashicons-admin-tools' ),
			80     => array( 'Settings', 'manage_options', 'options-general.php', '', 'menu-top menu-icon-settings', 'menu-settings', 'dashicons-admin-settings' ),
			81     => array( 'Yoast SEO', 'manage_options', 'wpseo_dashboard', 'Yoast SEO', 'menu-top', 'toplevel_page_wpseo_dashboard', 'dashicons-chart-area' ),
			99     => array( '', 'read', 'separator-last', '', 'wp-menu-separator' ),
		);
	}

	private static function wp_submenu(): array {
		return array(
			'index.php'                  => array(
				array( 'Home', 'read', 'index.php' ),
				array( 'Updates', 'update_core', 'update-core.php' ),
			),
			'woocommerce'                => array(
				array( 'Home', 'manage_woocommerce', 'wc-admin' ),
				array( 'Orders <span class="awaiting-mod update-plugins count-3"><span class="processing-count">3</span></span>', 'edit_others_shop_orders', 'wc-orders', 'Orders' ),
				array( 'Customers', 'manage_woocommerce', 'wc-admin&path=/customers' ),
				array( 'Reports', 'view_woocommerce_reports', 'wc-reports' ),
				array( 'Settings', 'manage_woocommerce', 'wc-settings' ),
				array( 'Status', 'manage_woocommerce', 'wc-status' ),
			),
			'edit.php?post_type=product' => array(
				array( 'All Products', 'edit_products', 'edit.php?post_type=product' ),
				array( 'Add New Product', 'edit_products', 'post-new.php?post_type=product' ),
				array( 'Categories', 'manage_product_terms', 'edit-tags.php?taxonomy=product_cat&amp;post_type=product' ),
				array( 'Tags', 'manage_product_terms', 'edit-tags.php?taxonomy=product_tag&amp;post_type=product' ),
				array( 'Attributes', 'manage_product_terms', 'product_attributes' ),
				array( 'Reviews', 'moderate_comments', 'product-reviews' ),
			),
			'woocommerce-marketing'      => array(
				array( 'Overview', 'manage_woocommerce', 'admin.php?page=wc-admin&path=/marketing' ),
				array( 'Coupons', 'edit_shop_coupons', 'edit.php?post_type=shop_coupon' ),
			),
			'options-general.php'        => array(
				array( 'General', 'manage_options', 'options-general.php' ),
				array( 'Simplified Admin', 'manage_options', 'simplified-admin' ),
			),
		);
	}

	private static function build( ?array $menu = null, ?array $submenu = null ): array {
		return MenuBuilder::build( $menu ?? self::wp_menu(), $submenu ?? self::wp_submenu(), self::spec(), self::extra() );
	}

	private static function visible( array $menu ): array {
		$out = array();
		foreach ( $menu as $entry ) {
			if ( false === strpos( (string) ( $entry[4] ?? '' ), MenuBuilder::HIDDEN_CLASS ) ) {
				$out[] = '' === $entry[0] ? '—' . $entry[2] : strip_label( $entry[0] );
			}
		}
		return $out;
	}

	public function test_visible_items_match_the_design(): void {
		$result = self::build();
		$this->assertSame(
			array(
				'Dashboard', 'Orders', 'Products', 'Customers', 'Coupons', 'Marketing', 'Analytics',
				'—separator-sawc-site',
				'Posts', 'Media', 'Pages', 'Appearance', 'Plugins', 'Users', 'Settings',
				'—separator-sawc-toggle',
				'Full WordPress menu',
			),
			self::visible( $result['menu'] )
		);
	}

	public function test_no_existing_entry_is_removed(): void {
		$result   = self::build();
		$old      = array_column( self::wp_menu(), 2 );
		$new      = array_column( $result['menu'], 2 );
		$this->assertSame( array(), array_values( array_diff( $old, $new ) ) );
		// Unknown plugin items stay, hidden, with their slug and capability.
		$yoast = current( array_filter( $result['menu'], static fn( $e ) => 'wpseo_dashboard' === $e[2] ) );
		$this->assertStringContainsString( MenuBuilder::HIDDEN_CLASS, $yoast[4] );
		$this->assertSame( 'manage_options', $yoast[1] );
	}

	public function test_orders_is_promoted_with_its_capability_and_count(): void {
		$result = self::build();
		$orders = current( array_filter( $result['menu'], static fn( $e ) => str_contains( (string) $e[4], 'sawc-item-orders' ) ) );
		$this->assertSame( 'admin.php?page=wc-orders', $orders[2] );
		$this->assertSame( 'edit_others_shop_orders', $orders[1] );
		$this->assertStringStartsWith( 'Orders <span class="awaiting-mod', $orders[0] );
		$this->assertSame( 'dashicons-cart', $orders[6] );
	}

	public function test_orders_falls_back_to_the_legacy_screen_without_hpos(): void {
		$submenu                  = self::wp_submenu();
		$submenu['woocommerce'][1] = array( 'Orders', 'edit_shop_orders', 'edit.php?post_type=shop_order' );
		$result                   = self::build( null, $submenu );
		$this->assertContains( 'edit.php?post_type=shop_order', array_column( $result['menu'], 2 ) );
	}

	public function test_existing_items_keep_slug_and_submenu(): void {
		$result = self::build();
		$this->assertSame( self::wp_submenu()['edit.php?post_type=product'], $result['submenu']['edit.php?post_type=product'] );
	}

	public function test_woocommerce_settings_is_added_under_settings(): void {
		$result = self::build();
		$this->assertContains( 'admin.php?page=wc-settings', array_column( $result['submenu']['options-general.php'], 2 ) );
	}

	public function test_without_woocommerce_only_wordpress_items_show(): void {
		$menu = array_filter( self::wp_menu(), static fn( $e ) => ! in_array( $e[2], array( 'edit.php?post_type=product', 'woocommerce', 'admin.php?page=wc-settings&tab=checkout', 'wc-admin&path=/analytics/overview', 'woocommerce-marketing' ), true ) );
		$sub  = self::wp_submenu();
		unset( $sub['woocommerce'], $sub['edit.php?post_type=product'], $sub['woocommerce-marketing'] );
		$result = self::build( $menu, $sub );

		$visible = self::visible( $result['menu'] );
		$this->assertSame( 'Dashboard', $visible[0] );
		$this->assertSame( '—separator-sawc-site', $visible[1] );
		$this->assertNotContains( 'admin.php?page=wc-settings', array_column( $result['submenu']['options-general.php'], 2 ) );
	}

	public function test_url_matches_how_wordpress_links_items(): void {
		$this->assertSame( 'admin.php?page=wc-orders', MenuBuilder::url( 'wc-orders' ) );
		$this->assertSame( 'edit.php?post_type=product', MenuBuilder::url( 'edit.php?post_type=product' ) );
		$this->assertSame( 'edit-tags.php?taxonomy=product_cat&post_type=product', MenuBuilder::url( 'edit-tags.php?taxonomy=product_cat&amp;post_type=product' ) );
	}

	public function test_current_page_highlighting(): void {
		$map = self::build()['map'];

		$this->assertSame( array( 'admin.php?page=wc-orders', null ), MenuBuilder::match( $map, 'admin.php?page=wc-orders&action=edit&id=5' ) );
		$this->assertSame( array( 'options-general.php', 'admin.php?page=wc-settings' ), MenuBuilder::match( $map, 'admin.php?page=wc-settings&tab=email' ) );
		// The promoted Coupons item wins over Marketing › Coupons.
		$this->assertSame( array( 'edit.php?post_type=shop_coupon', null ), MenuBuilder::match( $map, 'edit.php?post_type=shop_coupon' ) );
		$this->assertSame(
			array( 'edit.php?post_type=product', 'edit-tags.php?taxonomy=product_cat&amp;post_type=product' ),
			MenuBuilder::match( $map, 'edit-tags.php?taxonomy=product_cat&post_type=product' )
		);
		$this->assertNull( MenuBuilder::match( $map, 'tools.php' ) );
	}

	public function test_filter_can_rename_an_existing_item(): void {
		$spec      = self::spec();
		$spec[0]   = array( 'id' => 'dashboard', 'label' => 'Home', 'rename' => true, 'match' => array( 'index.php' ) );
		$result    = MenuBuilder::build( self::wp_menu(), self::wp_submenu(), $spec, self::extra() );
		$this->assertSame( 'Home', $result['menu'][2][0] );
	}
}

function strip_label( string $label ): string {
	return trim( (string) preg_replace( '/<span.*<\/span>/s', '', $label ) );
}
