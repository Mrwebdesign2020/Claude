<?php
/**
 * The simplified menu structure (Figma screen 10).
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Menu;

defined( 'ABSPATH' ) || exit;

/**
 * Describes which existing admin pages make up the simplified menu.
 *
 * Every item lists the admin URLs it can come from, in order of preference.
 * The first one that exists on the site is used. Agencies can change the
 * structure with the "sawc_menu_items" filter.
 */
final class MenuSpec {

	/**
	 * Menu items in display order.
	 *
	 * Keys: id, section (store|site), match (admin URLs), label and icon (used
	 * when a submenu page is promoted to the top level), rename (also apply
	 * the label to an existing top-level item).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function items(): array {
		$items = array(
			array(
				'id'    => 'dashboard',
				'match' => array( 'index.php' ),
			),
			array(
				'id'    => 'orders',
				'label' => __( 'Orders', 'simplified-admin-for-woocommerce' ),
				'icon'  => 'dashicons-cart',
				// HPOS first, then the legacy posts screen.
				'match' => array( 'admin.php?page=wc-orders', 'edit.php?post_type=shop_order' ),
			),
			array(
				'id'    => 'products',
				'match' => array( 'edit.php?post_type=product' ),
			),
			array(
				'id'    => 'customers',
				'label' => __( 'Customers', 'simplified-admin-for-woocommerce' ),
				'icon'  => 'dashicons-groups',
				'match' => array( 'admin.php?page=wc-admin&path=/customers' ),
			),
			array(
				'id'    => 'coupons',
				'label' => __( 'Coupons', 'simplified-admin-for-woocommerce' ),
				'icon'  => 'dashicons-tickets-alt',
				'match' => array( 'edit.php?post_type=shop_coupon' ),
			),
			array(
				'id'    => 'marketing',
				'match' => array( 'admin.php?page=woocommerce-marketing' ),
			),
			array(
				'id'    => 'analytics',
				'match' => array( 'admin.php?page=wc-admin&path=/analytics/overview' ),
			),
			array(
				'id'    => 'payments',
				'label' => __( 'Payments', 'simplified-admin-for-woocommerce' ),
				'icon'  => 'dashicons-money-alt',
				// WooCommerce's own top-level Payments item, then its settings tab.
				'match' => array( 'admin.php?page=wc-settings&tab=checkout&from=PAYMENTS_MENU_ITEM', 'admin.php?page=wc-settings&tab=checkout' ),
			),
			array(
				'id'      => 'posts',
				'section' => 'site',
				'match'   => array( 'edit.php' ),
			),
			array(
				'id'      => 'media',
				'section' => 'site',
				'match'   => array( 'upload.php' ),
			),
			array(
				'id'      => 'pages',
				'section' => 'site',
				'match'   => array( 'edit.php?post_type=page' ),
			),
			array(
				'id'      => 'comments',
				'section' => 'site',
				'match'   => array( 'edit-comments.php' ),
			),
			array(
				'id'      => 'appearance',
				'section' => 'site',
				'match'   => array( 'themes.php' ),
			),
			array(
				'id'      => 'plugins',
				'section' => 'site',
				'match'   => array( 'plugins.php' ),
			),
			array(
				'id'      => 'users',
				'section' => 'site',
				// Users without list_users get "Profile" at the same spot.
				'match'   => array( 'users.php', 'profile.php' ),
			),
			array(
				'id'      => 'tools',
				'section' => 'site',
				'match'   => array( 'tools.php' ),
			),
			array(
				'id'      => 'settings',
				'section' => 'site',
				'match'   => array( 'options-general.php' ),
			),
		);

		/**
		 * Filters the simplified admin menu structure.
		 *
		 * @param array<int, array<string, mixed>> $items Menu items in display order.
		 */
		return (array) apply_filters( 'sawc_menu_items', $items );
	}

	/**
	 * Pages added under Settings in the simplified menu.
	 *
	 * @return array<int, array<int, string>> Submenu entries: label, capability, slug.
	 */
	public static function settings_children(): array {
		return array(
			array( __( 'WooCommerce', 'simplified-admin-for-woocommerce' ), 'manage_woocommerce', 'admin.php?page=wc-settings' ),
		);
	}
}
