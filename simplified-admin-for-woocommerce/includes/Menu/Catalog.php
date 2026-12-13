<?php
/**
 * The menu catalog: what the full admin menu of this site holds.
 *
 * The setup screen and the menu settings need the real menu: the "before"
 * count, the core items that exist here and the menus other plugins added.
 * Plugins register their menus on every request, so the catalog is read from
 * the full menu while an administrator loads wp-admin, and stored.
 *
 * Pure: no WordPress calls, so it is unit tested directly.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Menu;

/**
 * Reads a catalog from $menu and $submenu.
 */
final class Catalog {

	/**
	 * Lists the items of the full menu.
	 *
	 * @param array<int|string, array<int, string>> $menu    WordPress $menu, before simplifying.
	 * @param array<string, array<int, array>>      $submenu WordPress $submenu.
	 * @param array<int, array<string, mixed>>      $spec    MenuSpec::items().
	 * @return array{top: array<int, array{id: string, label: string}>, items: array<int, array{id: string, label: string, group: string}>}
	 *         top:   the top-level entries in menu order (the "before" menu).
	 *         items: everything a profile can show: core items found here (top level
	 *                or as a submenu page, like Orders) and menus of other plugins.
	 */
	public static function scan( array $menu, array $submenu, array $spec ): array {
		ksort( $menu, SORT_NUMERIC );

		$core_by_url = array();
		foreach ( $spec as $item ) {
			foreach ( (array) $item['match'] as $url ) {
				$url = html_entity_decode( (string) $url, ENT_QUOTES );
				if ( ! isset( $core_by_url[ $url ] ) ) {
					$core_by_url[ $url ] = (string) $item['id'];
				}
			}
		}

		$sub_urls = array();
		foreach ( $submenu as $entries ) {
			foreach ( (array) $entries as $entry ) {
				if ( isset( $entry[2] ) ) {
					$sub_urls[ MenuBuilder::url( (string) $entry[2] ) ] = self::label( (string) $entry[0] );
				}
			}
		}

		$top   = array();
		$found = array();
		foreach ( $menu as $entry ) {
			$slug    = (string) ( $entry[2] ?? '' );
			$classes = (string) ( $entry[4] ?? '' );
			if ( '' === $slug || false !== strpos( $classes, 'wp-menu-separator' ) || false !== strpos( $classes, 'sawc-menu-toggle' ) ) {
				continue;
			}
			$label = self::label( (string) $entry[0] );
			$url   = MenuBuilder::url( $slug );
			$id    = $core_by_url[ $url ] ?? Presets::plugin_id( $slug );
			if ( isset( $found[ $id ] ) ) {
				continue;
			}
			$top[]        = array(
				'id'    => $id,
				'label' => $label,
			);
			$found[ $id ] = $label;
		}

		// Core items that only exist as a submenu page, such as Orders and Customers.
		foreach ( $spec as $item ) {
			$id = (string) $item['id'];
			if ( isset( $found[ $id ] ) ) {
				continue;
			}
			foreach ( (array) $item['match'] as $url ) {
				$url = html_entity_decode( (string) $url, ENT_QUOTES );
				if ( isset( $sub_urls[ $url ] ) ) {
					$found[ $id ] = (string) ( $item['label'] ?? $sub_urls[ $url ] );
					break;
				}
			}
		}

		// WooCommerce's own top-level menu belongs with the shop items.
		$group_of = array(
			Presets::ALWAYS                     => 'always',
			Presets::plugin_id( 'woocommerce' ) => 'shop',
		);
		foreach ( Presets::groups() as $group => $ids ) {
			foreach ( $ids as $id ) {
				$group_of[ $id ] = $group;
			}
		}

		$items = array();
		foreach ( $found as $id => $label ) {
			$items[] = array(
				'id'    => $id,
				'label' => $label,
				'group' => $group_of[ $id ] ?? ( 0 === strpos( $id, Presets::PLUGIN_PREFIX ) ? 'plugins' : 'site' ),
			);
		}

		return array(
			'top'   => $top,
			'items' => $items,
		);
	}

	/**
	 * Menu label without count bubbles and markup.
	 *
	 * @param string $label Raw label.
	 */
	private static function label( string $label ): string {
		return trim( html_entity_decode( (string) preg_replace( '/<span[^>]*>.*?<\/span>|<[^>]*>/s', '', $label ), ENT_QUOTES ) );
	}
}
