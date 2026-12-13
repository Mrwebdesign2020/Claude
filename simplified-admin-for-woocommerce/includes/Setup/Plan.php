<?php
/**
 * What the setup screen's Apply changes: the menu and branding options.
 *
 * Pure: no WordPress calls, so it is unit tested directly. Setup.php checks
 * permissions, reads the options, and saves what this class returns.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Setup;

use SimplifiedAdmin\Menu\Presets;
use SimplifiedAdmin\Palette;

/**
 * Turns the answers on the setup screen into option values.
 */
final class Plan {

	public const CLIENT = 'client';
	public const OWN    = 'own';

	/**
	 * Roles never offered on the Roles step: they don't work in wp-admin.
	 */
	public const HIDDEN_ROLES = array( 'customer', 'subscriber' );

	/**
	 * Cleans the submitted answers.
	 *
	 * @param array<string, mixed> $raw         Request body.
	 * @param string[]             $core_ids    Ids from MenuSpec::items().
	 * @param string[]             $known_roles Role keys that exist on this site.
	 * @return array{audience: string, preset: string, items: string[], roles: string[], branding: array<string, mixed>|null}|null Null when the answers can't be used.
	 */
	public static function input( array $raw, array $core_ids, array $known_roles ): ?array {
		$audience = (string) ( $raw['audience'] ?? '' );
		$preset   = (string) ( $raw['preset'] ?? '' );
		if ( ! in_array( $audience, array( self::CLIENT, self::OWN ), true ) ) {
			return null;
		}
		// "Classic" is the menu as it was; the setup offers the new presets.
		if ( Presets::CLASSIC === $preset || ! in_array( $preset, Presets::names(), true ) ) {
			return null;
		}

		$items = Presets::CUSTOM === $preset
			? Presets::clean_items( $raw['items'] ?? array(), $core_ids )
			: (array) Presets::items( $preset );

		$roles = array();
		if ( self::CLIENT === $audience ) {
			foreach ( is_array( $raw['roles'] ?? null ) ? $raw['roles'] : array() as $role ) {
				$role = (string) $role;
				if ( in_array( $role, $known_roles, true ) && ! in_array( $role, self::HIDDEN_ROLES, true ) && ! in_array( $role, $roles, true ) ) {
					$roles[] = $role;
				}
			}
		}

		$branding = null;
		if ( self::CLIENT === $audience && is_array( $raw['branding'] ?? null ) ) {
			$b        = $raw['branding'];
			$branding = array(
				'logo'   => max( 0, (int) ( $b['logo'] ?? 0 ) ),
				'accent' => Palette::normalize( (string) ( $b['accent'] ?? '' ) ) ?? Palette::DEFAULT_PRIMARY,
				'login'  => (bool) ( $b['login'] ?? false ),
				'admin'  => (bool) ( $b['admin'] ?? false ),
				'howdy'  => (bool) ( $b['howdy'] ?? false ),
			);
		}

		return array(
			'audience' => $audience,
			'preset'   => $preset,
			'items'    => $items,
			'roles'    => $roles,
			'branding' => $branding,
		);
	}

	/**
	 * The new sawc_menu value.
	 *
	 * Client: exactly the ticked roles get the profile, without the "Full
	 * WordPress menu" link. Ticking administrators simplifies the other
	 * administrators; the user running setup always keeps the full menu.
	 *
	 * Own shop: the user's own roles get the profile and keep the link, so
	 * they can always switch back. Other roles stay as they were.
	 *
	 * @param array<string, mixed> $menu       Current, normalised sawc_menu.
	 * @param array<string, mixed> $input      Result of input().
	 * @param int                  $user_id    User running setup.
	 * @param string[]             $user_roles Their roles.
	 * @return array<string, mixed> Raw option; Options::sanitize_menu() cleans it on save.
	 */
	public static function menu( array $menu, array $input, int $user_id, array $user_roles ): array {
		$profile = array(
			'preset' => $input['preset'],
			'items'  => $input['items'],
		);

		if ( self::CLIENT === $input['audience'] ) {
			$profiles = array();
			foreach ( $input['roles'] as $role ) {
				$profiles[ $role ] = $profile;
			}
			return array(
				'enabled'      => true,
				'roles'        => $input['roles'],
				'profiles'     => $profiles,
				'toggle_roles' => array(),
				'exempt_users' => in_array( 'administrator', $input['roles'], true ) ? array( $user_id ) : array(),
			);
		}

		$roles    = (array) ( $menu['roles'] ?? array() );
		$profiles = (array) ( $menu['profiles'] ?? array() );
		$toggle   = (array) ( $menu['toggle_roles'] ?? array() );
		foreach ( $user_roles as $role ) {
			$role              = (string) $role;
			$profiles[ $role ] = $profile;
			$roles[]           = $role;
			$toggle[]          = $role;
		}

		return array(
			'enabled'      => true,
			'roles'        => array_values( array_unique( $roles ) ),
			'profiles'     => $profiles,
			'toggle_roles' => array_values( array_unique( $toggle ) ),
			'exempt_users' => array_values( array_diff( (array) ( $menu['exempt_users'] ?? array() ), array( $user_id ) ) ),
		);
	}

	/**
	 * The new sawc_branding value; unchanged when the step was skipped.
	 *
	 * @param array<string, mixed>      $current  Current, sanitised sawc_branding.
	 * @param array<string, mixed>|null $branding The "branding" part of input().
	 * @return array<string, mixed>
	 */
	public static function branding( array $current, ?array $branding ): array {
		if ( null === $branding ) {
			return $current;
		}
		return array_merge(
			$current,
			array(
				'enabled'    => $branding['login'] || $branding['admin'] || $branding['howdy'],
				'preset'     => 'brand',
				'primary'    => $branding['accent'],
				// Off: the colours are only offered under Users › Profile, not forced.
				'scope'      => $branding['admin'] ? 'everyone' : 'choice',
				'login'      => $branding['login'],
				'login_logo' => $branding['logo'] ? $branding['logo'] : (int) ( $current['login_logo'] ?? 0 ),
				'howdy'      => $branding['howdy'],
			)
		);
	}

	/**
	 * Numbers for the Done screen, from the menu catalog.
	 *
	 * @param array<string, mixed> $catalog Options::catalog().
	 * @param string[]             $items   Item ids of the applied profile.
	 * @return array{before: int, after: int, hidden: int}
	 */
	public static function summary( array $catalog, array $items ): array {
		$top     = array_column( (array) ( $catalog['top'] ?? array() ), 'id' );
		$here    = array_column( (array) ( $catalog['items'] ?? array() ), 'id' );
		$visible = array_values( array_intersect( array_unique( array_merge( array( Presets::ALWAYS ), $items ) ), $here ) );
		return array(
			'before' => count( $top ),
			'after'  => count( $visible ),
			'hidden' => count( array_diff( $top, $visible ) ),
		);
	}
}
