<?php
/**
 * Tests for the capability steps used by the role preview.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Menu\MenuBuilder;

/**
 * MenuBuilder::restrict_top_level().
 */
final class MenuPreviewFilterTest extends TestCase {

	/**
	 * An editor's capabilities, enough for these entries.
	 *
	 * @param string $cap Capability.
	 */
	public static function editor( string $cap ): bool {
		return in_array( $cap, array( 'read', 'edit_posts', 'edit_pages', 'moderate_comments' ), true );
	}

	/**
	 * Products as WooCommerce registers it, with Reviews added on admin_menu.
	 *
	 * @return array{menu: array, submenu: array}
	 */
	private static function products(): array {
		return array(
			'menu'    => array(
				2  => array( 'Dashboard', 'read', 'index.php' ),
				20 => array( 'Pages', 'edit_pages', 'edit.php?post_type=page' ),
				26 => array( 'Products', 'edit_products', 'edit.php?post_type=product' ),
				80 => array( 'Settings', 'manage_options', 'options-general.php' ),
			),
			'submenu' => array(
				'edit.php?post_type=product' => array(
					5  => array( 'All Products', 'edit_products', 'edit.php?post_type=product' ),
					15 => array( 'Categories', 'manage_product_terms', 'edit-tags.php?taxonomy=product_cat&amp;post_type=product' ),
					20 => array( 'Reviews', 'moderate_comments', 'product-reviews' ),
				),
				'options-general.php'        => array(
					10 => array( 'General', 'manage_options', 'options-general.php' ),
				),
			),
		);
	}

	public function test_top_level_items_without_access_or_submenu_are_removed(): void {
		$in     = self::products();
		$result = MenuBuilder::restrict_top_level( $in['menu'], $in['submenu'], array( self::class, 'editor' ) );

		// Products stays for its Reviews entry, and keeps its slug so the page
		// checks still work; WordPress links it to Reviews. Settings goes.
		$this->assertSame( array( 2, 20, 26 ), array_keys( $result['menu'] ) );
		$this->assertSame( 'edit.php?post_type=product', $result['menu'][26][2] );
		$this->assertSame( array( 20 ), array_keys( $result['submenu']['edit.php?post_type=product'] ) );
		$this->assertArrayNotHasKey( 'options-general.php', $result['submenu'] );
	}

	public function test_entries_without_a_capability_stay(): void {
		$menu   = array( 99 => array( '', '', 'separator-last', '', 'wp-menu-separator' ) );
		$result = MenuBuilder::restrict_top_level( $menu, array(), static fn(): bool => false );

		$this->assertSame( array( 99 ), array_keys( $result['menu'] ) );
	}
}
