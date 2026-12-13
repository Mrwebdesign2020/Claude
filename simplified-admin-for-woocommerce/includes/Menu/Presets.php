<?php
/**
 * Menu presets: which menu items a role sees.
 *
 * A preset is a list of item ids. Core ids come from MenuSpec::items();
 * menus from other plugins use "plugin:" followed by their menu slug.
 *
 * Pure: no WordPress calls, so it is unit tested directly.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Menu;

/**
 * Preset definitions and the spec for a list of items.
 */
final class Presets {

	public const CLASSIC = 'classic';
	public const SHOP    = 'shop';
	public const CONTENT = 'content';
	public const MINIMAL = 'minimal';
	public const CUSTOM  = 'custom';

	public const PLUGIN_PREFIX = 'plugin:';

	/** Shown to every simplified role, whatever else is picked. */
	public const ALWAYS = 'dashboard';

	/**
	 * Item ids per preset. "classic" is the simplified menu as it was before
	 * presets existed, so existing sites keep exactly the same menu.
	 *
	 * @return array<string, string[]>
	 */
	public static function all(): array {
		return array(
			self::CLASSIC => array( 'dashboard', 'orders', 'products', 'customers', 'coupons', 'marketing', 'analytics', 'posts', 'media', 'pages', 'appearance', 'plugins', 'users', 'settings' ),
			self::SHOP    => array( 'dashboard', 'orders', 'products', 'customers', 'analytics', 'pages' ),
			self::CONTENT => array( 'dashboard', 'pages', 'posts', 'media', 'comments' ),
			self::MINIMAL => array( 'dashboard', 'orders', 'pages' ),
		);
	}

	/**
	 * Preset names that can be stored, including "custom".
	 *
	 * @return string[]
	 */
	public static function names(): array {
		return array_merge( array_keys( self::all() ), array( self::CUSTOM ) );
	}

	/**
	 * Item ids of a preset, or null for "custom" and unknown names.
	 *
	 * @param string $preset Preset name.
	 * @return string[]|null
	 */
	public static function items( string $preset ): ?array {
		return self::all()[ $preset ] ?? null;
	}

	/**
	 * Groups for the item picker, in display order. Menus of other plugins
	 * form their own group, filled from the menu catalog.
	 *
	 * @return array<string, string[]>
	 */
	public static function groups(): array {
		return array(
			'shop'    => array( 'orders', 'products', 'customers', 'coupons', 'analytics', 'payments', 'marketing' ),
			'content' => array( 'pages', 'media', 'posts', 'comments' ),
			'site'    => array( 'appearance', 'plugins', 'users', 'tools', 'settings' ),
		);
	}

	/**
	 * Item id for a menu that another plugin added.
	 *
	 * @param string $slug Top-level menu slug.
	 */
	public static function plugin_id( string $slug ): string {
		return self::PLUGIN_PREFIX . self::clean_slug( $slug );
	}

	/**
	 * Keeps the characters a menu slug can hold: plugin pages ("wpseo_dashboard")
	 * and post type screens ("edit.php?post_type=wpcf7_contact_form").
	 *
	 * @param string $slug Raw slug.
	 */
	public static function clean_slug( string $slug ): string {
		return (string) preg_replace( '/[^A-Za-z0-9_\-.?=&\/%]/', '', html_entity_decode( $slug, ENT_QUOTES ) );
	}

	/**
	 * Cleans a list of item ids: known core ids and plugin ids only, no
	 * duplicates, Dashboard always first.
	 *
	 * @param mixed    $items    Raw ids.
	 * @param string[] $core_ids Ids from MenuSpec::items().
	 * @return string[]
	 */
	public static function clean_items( $items, array $core_ids ): array {
		$clean = array( self::ALWAYS );
		foreach ( is_array( $items ) ? $items : array() as $id ) {
			$id = (string) $id;
			if ( 0 === strpos( $id, self::PLUGIN_PREFIX ) ) {
				$slug = self::clean_slug( substr( $id, strlen( self::PLUGIN_PREFIX ) ) );
				$id   = '' === $slug ? '' : self::PLUGIN_PREFIX . $slug;
			} elseif ( ! in_array( $id, $core_ids, true ) ) {
				$id = '';
			}
			if ( '' !== $id && ! in_array( $id, $clean, true ) ) {
				$clean[] = $id;
			}
			if ( count( $clean ) >= 200 ) {
				break;
			}
		}
		return $clean;
	}

	/**
	 * The MenuBuilder spec for a list of item ids: core items in MenuSpec
	 * order, then the picked menus of other plugins in the site section.
	 *
	 * @param string[]                         $items Item ids.
	 * @param array<int, array<string, mixed>> $spec  MenuSpec::items().
	 * @return array<int, array<string, mixed>>
	 */
	public static function spec_for( array $items, array $spec ): array {
		$out = array();
		foreach ( $spec as $item ) {
			if ( self::ALWAYS === $item['id'] || in_array( $item['id'], $items, true ) ) {
				$out[] = $item;
			}
		}
		foreach ( $items as $id ) {
			if ( 0 !== strpos( (string) $id, self::PLUGIN_PREFIX ) ) {
				continue;
			}
			$slug  = substr( (string) $id, strlen( self::PLUGIN_PREFIX ) );
			$out[] = array(
				'id'      => 'plugin-' . substr( md5( $slug ), 0, 8 ),
				'section' => 'site',
				'match'   => array( MenuBuilder::url( $slug ) ),
			);
		}
		return $out;
	}
}
