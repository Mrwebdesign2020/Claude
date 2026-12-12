<?php
/**
 * Applies the simplified menu in wp-admin and handles the "Full WordPress menu" switch.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Menu;

use SimplifiedAdmin\Options;
use SimplifiedAdmin\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress wiring around MenuBuilder.
 */
final class Menu {

	public const USER_META = 'sawc_full_menu';
	private const ACTION   = 'sawc_toggle_menu';

	/**
	 * Highlight map from the last build.
	 *
	 * @var array<string, array{0: string, 1: string|null}>
	 */
	private array $map = array();

	/**
	 * Submenu item matched by the parent_file filter, used by submenu_file.
	 *
	 * @var string|null
	 */
	private ?string $matched_submenu = null;

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		// Run after WooCommerce and other plugins registered their pages.
		add_action( 'admin_menu', array( $this, 'apply' ), PHP_INT_MAX );
		// WooCommerce reorders the menu through menu_order; ours has the last word.
		add_filter( 'custom_menu_order', array( $this, 'custom_menu_order' ), PHP_INT_MAX );
		add_filter( 'menu_order', array( $this, 'menu_order' ), PHP_INT_MAX );
		add_filter( 'parent_file', array( $this, 'parent_file' ), PHP_INT_MAX );
		add_filter( 'submenu_file', array( $this, 'submenu_file' ), PHP_INT_MAX );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'toggle' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Whether the current user may use the simplified menu at all.
	 */
	public function user_eligible(): bool {
		if ( is_network_admin() || is_user_admin() ) {
			return false;
		}
		$settings = Options::menu();
		$user     = wp_get_current_user();
		$eligible = $settings['enabled'] && $user->exists() && array_intersect( (array) $user->roles, $settings['roles'] );

		/**
		 * Filters whether a user gets the simplified menu.
		 *
		 * @param bool     $eligible Whether the user's role is enabled in the settings.
		 * @param \WP_User $user     Current user.
		 */
		return (bool) apply_filters( 'sawc_menu_user_eligible', (bool) $eligible, $user );
	}

	/**
	 * Whether the simplified menu is shown for the current user right now.
	 */
	public function active(): bool {
		return $this->user_eligible() && '1' !== get_user_meta( get_current_user_id(), self::USER_META, true );
	}

	/**
	 * Rebuilds the global $menu and $submenu. Runs late on admin_menu.
	 */
	public function apply(): void {
		global $menu, $submenu;

		if ( ! $this->user_eligible() || ! is_array( $menu ) ) {
			return;
		}

		if ( ! $this->active() ) {
			// Full WordPress menu: leave it alone, only add the way back.
			$menu[] = $this->toggle_entry( false ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			return;
		}

		$result = MenuBuilder::build(
			$menu,
			is_array( $submenu ) ? $submenu : array(),
			MenuSpec::items(),
			array(
				'toggle'            => $this->toggle_entry( true ),
				'settings_children' => Plugin::woocommerce_active() ? MenuSpec::settings_children() : array(),
			)
		);

		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Regrouping the menu is the point of this module.
		$menu    = $result['menu'];
		$submenu = $result['submenu'];
		// phpcs:enable
		$this->map = $result['map'];
	}

	/**
	 * Menu entry for the switch between the simplified and the full menu.
	 *
	 * @param bool $simplified Whether the simplified menu is showing now.
	 * @return array<int, string>
	 */
	private function toggle_entry( bool $simplified ): array {
		$url   = 'admin-post.php?action=' . self::ACTION . '&_wpnonce=' . wp_create_nonce( self::ACTION );
		$label = $simplified
			? __( 'Full WordPress menu', 'simplified-admin-for-woocommerce' )
			: __( 'Simplified menu', 'simplified-admin-for-woocommerce' );

		return array( $label, 'read', $url, $label, 'menu-top sawc-menu-toggle', 'sawc-menu-toggle', $simplified ? 'dashicons-menu-alt3' : 'dashicons-editor-contract' );
	}

	/**
	 * Turns on custom ordering while the simplified menu is built.
	 *
	 * @param bool $custom Whether another plugin asked for custom ordering.
	 */
	public function custom_menu_order( $custom ) {
		return $this->map ? true : $custom;
	}

	/**
	 * Keeps the order MenuBuilder produced, after WooCommerce moved items around.
	 *
	 * @param array $order Menu slugs in the order other plugins want.
	 */
	public function menu_order( $order ) {
		global $menu;

		if ( ! $this->map || ! is_array( $menu ) ) {
			return $order;
		}
		return array_values( array_map( 'strval', array_column( $menu, 2 ) ) );
	}

	/**
	 * Highlights the simplified item for the current page.
	 *
	 * Runs inside menu-header.php, after the access checks. WordPress calls
	 * get_admin_page_parent() right after this filter, and that resets the
	 * parent to the first submenu listing the current page, which is often a
	 * hidden one (WooCommerce › Orders). So the current page is taken out of
	 * every other submenu for this render.
	 *
	 * @param string $parent_file Parent menu slug WordPress picked.
	 */
	public function parent_file( $parent_file ) {
		global $submenu;

		if ( ! $this->map ) {
			return $parent_file;
		}

		$target = MenuBuilder::match( $this->map, $this->current_url() );
		if ( null === $target ) {
			return $parent_file;
		}

		if ( is_array( $submenu ) ) {
			$current = $this->page_keys();
			foreach ( $submenu as $parent => $children ) {
				if ( $parent === $target[0] ) {
					continue;
				}
				foreach ( (array) $children as $index => $child ) {
					if ( in_array( (string) ( $child[2] ?? '' ), $current, true ) ) {
						unset( $submenu[ $parent ][ $index ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
					}
				}
			}
		}

		$this->matched_submenu = $target[1];
		return $target[0];
	}

	/**
	 * Submenu slugs get_admin_page_parent() would match for the current page.
	 *
	 * @return string[]
	 */
	private function page_keys(): array {
		global $pagenow, $typenow, $plugin_page;

		$keys = array();
		if ( ! empty( $plugin_page ) ) {
			$keys[] = (string) $plugin_page;
		}
		if ( ! empty( $typenow ) ) {
			$keys[] = $pagenow . '?post_type=' . $typenow;
		} elseif ( $pagenow ) {
			$keys[] = (string) $pagenow;
		}
		return $keys;
	}

	/**
	 * Highlights the matching submenu item, if parent_file changed the parent.
	 *
	 * @param string|null $submenu_file Submenu slug WordPress picked.
	 */
	public function submenu_file( $submenu_file ) {
		return $this->matched_submenu ?? $submenu_file;
	}

	/**
	 * The current admin page as "file.php?arg=value", like menu slugs.
	 */
	private function current_url(): string {
		global $pagenow, $typenow;

		// Editing a post: highlight the list screen of its post type.
		if ( in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) && $typenow ) {
			return 'edit.php?post_type=' . $typenow;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Only compared against menu slugs.
		$query = isset( $_SERVER['QUERY_STRING'] ) ? (string) $_SERVER['QUERY_STRING'] : '';
		return (string) $pagenow . ( '' !== $query ? '?' . $query : '' );
	}

	/**
	 * Adds body classes the stylesheet uses.
	 *
	 * @param string $classes Space-separated body classes.
	 */
	public function body_class( $classes ) {
		if ( $this->active() ) {
			$classes .= ' sawc-simplified';
		}
		return $classes;
	}

	/**
	 * Switches the current user between the simplified and the full menu.
	 */
	public function toggle(): void {
		check_admin_referer( self::ACTION );

		$user_id = get_current_user_id();
		if ( '1' === get_user_meta( $user_id, self::USER_META, true ) ) {
			delete_user_meta( $user_id, self::USER_META );
		} else {
			update_user_meta( $user_id, self::USER_META, '1' );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Loads the menu stylesheet and the store header script.
	 */
	public function enqueue(): void {
		if ( ! $this->active() ) {
			return;
		}

		$asset = Plugin::asset( 'admin' );
		wp_enqueue_style( 'sawc-admin', SAWC_URL . 'build/admin.css', array(), $asset['version'] );
		wp_style_add_data( 'sawc-admin', 'rtl', 'replace' );
		wp_enqueue_script( 'sawc-admin', SAWC_URL . 'build/admin.js', $asset['dependencies'], $asset['version'], true );

		$branding = Options::branding();
		$logo_id  = $branding['enabled'] ? (int) $branding['menu_logo'] : 0;
		$icon_id  = (int) get_option( 'site_icon' );

		wp_localize_script(
			'sawc-admin',
			'sawcAdmin',
			array(
				'storeName'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'storeUrl'     => home_url( '/' ),
				'logoUrl'      => $logo_id ? (string) wp_get_attachment_image_url( $logo_id, 'medium' ) : '',
				'iconUrl'      => $icon_id ? (string) wp_get_attachment_image_url( $icon_id, 'thumbnail' ) : '',
				'sectionLabel' => __( 'Site', 'simplified-admin-for-woocommerce' ),
				'visitLabel'   => __( 'Visit store', 'simplified-admin-for-woocommerce' ),
			)
		);
	}
}
