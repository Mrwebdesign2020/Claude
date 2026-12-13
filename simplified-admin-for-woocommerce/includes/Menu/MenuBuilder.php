<?php
/**
 * Regroups the WordPress admin menu into the simplified structure.
 *
 * Pure array in, array out: no WordPress calls, so it is unit tested with
 * fixtures of $menu and $submenu as WordPress and WooCommerce build them.
 *
 * Rules (see "The menu is filtered, not replaced" in the build plan):
 *  - Entries are never removed. Items that are not part of the simplified menu
 *    get the "sawc-hidden" class, so their pages, capability checks and
 *    "Full WordPress menu" keep working.
 *  - Existing top-level items keep their slug, capability and submenu.
 *  - Items that WooCommerce registers as submenu pages (Orders, Customers,
 *    Coupons) are promoted to top level with the same URL and capability.
 *  - Unknown items from other plugins stay reachable under "Full WordPress menu".
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Menu;

/**
 * Builds the simplified $menu and $submenu arrays.
 */
final class MenuBuilder {

	public const HIDDEN_CLASS = 'sawc-hidden';
	public const ITEM_CLASS   = 'sawc-item';

	/**
	 * Admin URL of a menu entry, the way WordPress links it.
	 *
	 * Slugs that point at a PHP file are used as they are; plugin page slugs
	 * are reached through admin.php?page=.
	 *
	 * @param string $slug Menu or submenu slug.
	 */
	public static function url( string $slug ): string {
		$slug = html_entity_decode( $slug, ENT_QUOTES );
		if ( false !== strpos( $slug, '.php' ) ) {
			return $slug;
		}
		return 'admin.php?page=' . $slug;
	}

	/**
	 * Builds the simplified menu.
	 *
	 * @param array<int|string, array<int, string>> $menu    WordPress $menu.
	 * @param array<string, array<int, array>>      $submenu WordPress $submenu.
	 * @param array<int, array<string, mixed>>      $spec    Items from MenuSpec::items().
	 * @param array<string, mixed>                  $extra   Optional: 'toggle' => entry appended after the site section,
	 *                                                       'settings_children' => submenu entries added under Settings.
	 * @return array{menu: array, submenu: array, map: array<string, array{0: string, 1: string|null}>}
	 *         map: admin URL => [visible parent URL, visible submenu URL or null], used to highlight the current item.
	 */
	public static function build( array $menu, array $submenu, array $spec, array $extra = array() ): array {
		ksort( $menu, SORT_NUMERIC );

		// Index the existing entries by admin URL.
		$top_by_url = array();
		foreach ( $menu as $position => $entry ) {
			if ( isset( $entry[2] ) ) {
				$top_by_url[ self::url( (string) $entry[2] ) ] = $position;
			}
		}
		$sub_by_url = array();
		foreach ( $submenu as $parent => $entries ) {
			foreach ( (array) $entries as $entry ) {
				if ( isset( $entry[2] ) ) {
					$url = self::url( (string) $entry[2] );
					if ( ! isset( $sub_by_url[ $url ] ) ) {
						$sub_by_url[ $url ] = $entry;
					}
				}
			}
		}

		$used     = array();
		$sections = array(
			'store' => array(),
			'site'  => array(),
		);

		foreach ( $spec as $item ) {
			$section = 'site' === ( $item['section'] ?? 'store' ) ? 'site' : 'store';
			$entry   = null;

			foreach ( (array) $item['match'] as $candidate ) {
				$candidate = html_entity_decode( (string) $candidate, ENT_QUOTES );

				if ( isset( $top_by_url[ $candidate ] ) && ! isset( $used[ $top_by_url[ $candidate ] ] ) ) {
					$position          = $top_by_url[ $candidate ];
					$used[ $position ] = true;
					$entry             = $menu[ $position ];
					if ( ! empty( $item['label'] ) && ! empty( $item['rename'] ) ) {
						$entry[0] = $item['label'];
					}
					break;
				}

				if ( isset( $sub_by_url[ $candidate ] ) ) {
					$source = $sub_by_url[ $candidate ];
					// Keep count bubbles such as WooCommerce's processing orders count.
					$bubble = preg_match( '/<span[^>]*>.*<\/span>/s', (string) $source[0], $found ) ? ' ' . $found[0] : '';
					$entry  = array(
						( $item['label'] ?? self::strip_label( (string) $source[0] ) ) . $bubble,
						(string) $source[1],
						$candidate,
						$item['label'] ?? (string) ( $source[3] ?? $source[0] ),
						'menu-top',
						'sawc-menu-' . $item['id'],
						$item['icon'] ?? 'dashicons-admin-generic',
					);
					break;
				}
			}

			if ( null === $entry ) {
				continue;
			}

			$entry[4]               = trim( ( $entry[4] ?? '' ) . ' ' . self::ITEM_CLASS . ' sawc-item-' . $item['id'] );
			$sections[ $section ][] = $entry;
		}

		// Settings › WooCommerce and other children added under Settings.
		foreach ( (array) ( $extra['settings_children'] ?? array() ) as $child ) {
			$child_url = html_entity_decode( (string) $child[2], ENT_QUOTES );
			if ( isset( $sub_by_url[ $child_url ] ) || isset( $top_by_url[ $child_url ] ) ) {
				$submenu['options-general.php']   = $submenu['options-general.php'] ?? array();
				$submenu['options-general.php'][] = $child;
			}
		}

		// Assemble the new menu.
		$new      = array();
		$position = 2;
		foreach ( $sections['store'] as $entry ) {
			$new[ $position++ ] = $entry;
		}
		if ( $sections['site'] ) {
			$new[ $position++ ] = array( '', 'read', 'separator-sawc-site', '', 'wp-menu-separator sawc-section sawc-section-site' );
			foreach ( $sections['site'] as $entry ) {
				$new[ $position++ ] = $entry;
			}
		}
		if ( ! empty( $extra['toggle'] ) ) {
			$new[ $position++ ] = array( '', 'read', 'separator-sawc-toggle', '', 'wp-menu-separator sawc-section sawc-section-toggle' );
			$new[ $position++ ] = $extra['toggle'];
		}

		// Everything else stays, hidden.
		foreach ( $menu as $old_position => $entry ) {
			if ( isset( $used[ $old_position ] ) ) {
				continue;
			}
			$entry[4]           = trim( ( $entry[4] ?? '' ) . ' ' . self::HIDDEN_CLASS );
			$new[ $position++ ] = $entry;
		}

		// A page promoted to the top level is not listed again under another visible item,
		// for example Coupons, which WooCommerce also puts under Marketing.
		$visible_urls = array();
		foreach ( $new as $entry ) {
			if ( false !== strpos( (string) ( $entry[4] ?? '' ), self::ITEM_CLASS ) ) {
				$visible_urls[ self::url( (string) $entry[2] ) ] = (string) $entry[2];
			}
		}
		foreach ( $visible_urls as $own_url => $slug ) {
			if ( empty( $submenu[ $slug ] ) ) {
				continue;
			}
			$submenu[ $slug ] = array_values(
				array_filter(
					(array) $submenu[ $slug ],
					static function ( $child ) use ( $visible_urls, $own_url ) {
						$child_url = self::url( (string) ( $child[2] ?? '' ) );
						return $child_url === $own_url || ! isset( $visible_urls[ $child_url ] );
					}
				)
			);
		}

		return array(
			'menu'    => $new,
			'submenu' => $submenu,
			'map'     => self::highlight_map( $new, $submenu ),
		);
	}

	/**
	 * Maps every visible admin URL to the menu item and submenu item to highlight.
	 *
	 * @param array $menu    New $menu.
	 * @param array $submenu New $submenu.
	 * @return array<string, array{0: string, 1: string|null}>
	 */
	private static function highlight_map( array $menu, array $submenu ): array {
		$map = array();
		foreach ( $menu as $entry ) {
			$classes = (string) ( $entry[4] ?? '' );
			if ( false === strpos( $classes, self::ITEM_CLASS ) ) {
				continue;
			}
			$slug        = (string) $entry[2];
			$url         = self::url( $slug );
			$map[ $url ] = array( $slug, null );
			foreach ( (array) ( $submenu[ $slug ] ?? array() ) as $child ) {
				$child_url = self::url( (string) $child[2] );
				// A promoted top-level item wins over the same page in another item's submenu.
				if ( ! isset( $map[ $child_url ] ) || $map[ $child_url ][0] === $slug ) {
					$map[ $child_url ] = array( $slug, (string) $child[2] );
				}
			}
		}
		return $map;
	}

	/**
	 * Finds the menu item to highlight for the current admin URL.
	 *
	 * The best match is the visible URL with the same file whose query
	 * arguments are all present in the current URL, preferring the one with
	 * the most arguments. "admin.php?page=wc-orders&action=edit&id=5" matches
	 * "admin.php?page=wc-orders".
	 *
	 * @param array<string, array{0: string, 1: string|null}> $map     From build().
	 * @param string                                          $current Current admin URL, for example "edit.php?post_type=shop_coupon".
	 * @return array{0: string, 1: string|null}|null
	 */
	public static function match( array $map, string $current ): ?array {
		$current_parts = self::parse( $current );
		$best          = null;
		$best_score    = -1;

		foreach ( $map as $url => $target ) {
			$parts = self::parse( $url );
			if ( $parts['file'] !== $current_parts['file'] ) {
				continue;
			}
			$matches = true;
			foreach ( $parts['args'] as $key => $value ) {
				if ( ! isset( $current_parts['args'][ $key ] ) || (string) $current_parts['args'][ $key ] !== (string) $value ) {
					$matches = false;
					break;
				}
			}
			if ( $matches && count( $parts['args'] ) > $best_score ) {
				$best       = $target;
				$best_score = count( $parts['args'] );
			}
		}
		return $best;
	}

	/**
	 * Splits an admin URL into its file and query arguments.
	 *
	 * @param string $url Admin URL.
	 * @return array{file: string, args: array<string, mixed>}
	 */
	private static function parse( string $url ): array {
		$url  = html_entity_decode( $url, ENT_QUOTES );
		$file = (string) strtok( $url, '?' );
		$args = array();
		$qpos = strpos( $url, '?' );
		if ( false !== $qpos ) {
			parse_str( substr( $url, $qpos + 1 ), $args );
		}
		return array(
			'file' => $file,
			'args' => $args,
		);
	}

	/**
	 * Strips tags from a menu label (WooCommerce adds count bubbles to some labels).
	 *
	 * @param string $label Menu label.
	 */
	private static function strip_label( string $label ): string {
		return trim( (string) preg_replace( '/<span[^>]*>.*?<\/span>|<[^>]*>/s', '', $label ) );
	}

	/**
	 * The menu as WordPress prints it for a user with other capabilities:
	 * without the submenu entries they cannot open, and without top-level
	 * items they cannot open that have no submenu left. WordPress links
	 * the remaining ones to their first submenu entry by itself.
	 *
	 * @param array                  $menu    Menu after the simplified build.
	 * @param array                  $submenu Submenu after the simplified build.
	 * @param callable(string): bool $can     Whether the capability is granted.
	 * @return array{menu: array, submenu: array}
	 */
	public static function restrict_top_level( array $menu, array $submenu, callable $can ): array {
		$submenu = self::drop_subitems( $submenu, $can );

		foreach ( $menu as $id => $entry ) {
			$cap  = (string) ( $entry[1] ?? '' );
			$slug = (string) ( $entry[2] ?? '' );
			if ( '' === $cap || $can( $cap ) ) {
				continue;
			}
			if ( empty( $submenu[ $slug ] ) ) {
				unset( $menu[ $id ] );
			}
		}
		return array(
			'menu'    => $menu,
			'submenu' => $submenu,
		);
	}

	/**
	 * Drops submenu entries whose capability fails, and empty submenus.
	 *
	 * @param array                  $submenu Submenu.
	 * @param callable(string): bool $can     Whether the capability is granted.
	 */
	private static function drop_subitems( array $submenu, callable $can ): array {
		foreach ( $submenu as $parent => $children ) {
			$kept = array_filter(
				(array) $children,
				static function ( $entry ) use ( $can ): bool {
					$cap = is_array( $entry ) ? (string) ( $entry[1] ?? '' ) : '';
					return '' === $cap || (bool) $can( $cap );
				}
			);
			if ( $kept ) {
				$submenu[ $parent ] = $kept;
			} else {
				unset( $submenu[ $parent ] );
			}
		}
		return $submenu;
	}
}
