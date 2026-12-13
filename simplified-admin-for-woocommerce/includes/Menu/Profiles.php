<?php
/**
 * Per-role menu profiles stored in the sawc_menu option.
 *
 * Shape of the option:
 *   enabled      bool
 *   roles        string[]  roles that get the simplified menu (kept for the settings screen and older code)
 *   profiles     role => { preset, items }
 *   toggle_roles string[]  roles that keep the "Full WordPress menu" link
 *   exempt_users int[]     users who keep the full menu whatever their roles (the
 *                          administrator who ran setup)
 *
 * Settings saved before profiles existed hold only "enabled" and "roles".
 * Each of those roles gets the "classic" preset and keeps the link, so the
 * menu looks and works exactly as before.
 *
 * Pure: no WordPress calls, so it is unit tested directly.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Menu;

/**
 * Normalising and resolving menu profiles.
 */
final class Profiles {

	/**
	 * Cleans a stored or submitted menu option.
	 *
	 * "roles" decides who is simplified: a role added there without a profile
	 * gets "classic" and the link, a profile whose role is gone is dropped.
	 *
	 * @param array<string, mixed> $value         Raw option.
	 * @param string[]             $default_roles Roles used when none are stored.
	 * @param string[]             $core_ids      Ids from MenuSpec::items().
	 * @return array{enabled: bool, roles: string[], profiles: array<string, array{preset: string, items: string[]}>, toggle_roles: string[], exempt_users: int[]}
	 */
	public static function normalize( array $value, array $default_roles, array $core_ids ): array {
		$roles = self::clean_roles( isset( $value['roles'] ) && is_array( $value['roles'] ) ? $value['roles'] : $default_roles );
		$given = isset( $value['profiles'] ) && is_array( $value['profiles'] ) ? $value['profiles'] : array();

		$profiles = array();
		$new      = array();
		foreach ( $roles as $role ) {
			$profile = isset( $given[ $role ] ) && is_array( $given[ $role ] ) ? self::clean_profile( $given[ $role ], $core_ids ) : null;
			if ( null === $profile ) {
				$profile = array(
					'preset' => Presets::CLASSIC,
					'items'  => (array) Presets::items( Presets::CLASSIC ),
				);
				$new[]   = $role;
			}
			$profiles[ $role ] = $profile;
		}

		if ( isset( $value['toggle_roles'] ) && is_array( $value['toggle_roles'] ) ) {
			$toggle = array_values( array_intersect( self::clean_roles( $value['toggle_roles'] ), $roles ) );
			$toggle = array_values( array_unique( array_merge( $toggle, $new ) ) );
		} else {
			// Before profiles, everyone with the simplified menu had the link.
			$toggle = $roles;
		}

		return array(
			'enabled'      => (bool) ( $value['enabled'] ?? true ),
			'roles'        => $roles,
			'profiles'     => $profiles,
			'toggle_roles' => $toggle,
			'exempt_users' => self::clean_users( $value['exempt_users'] ?? array() ),
		);
	}

	/**
	 * What a user with these roles gets: the items of all their profiles
	 * together, and whether any of their roles keeps the full-menu link.
	 *
	 * @param array<string, mixed> $settings   Normalised option.
	 * @param string[]             $user_roles The user's roles.
	 * @param int                  $user_id    The user, for exempt_users; 0 to skip that check.
	 * @return array{items: string[], toggle: bool}|null Null when no role of the user is simplified.
	 */
	public static function for_roles( array $settings, array $user_roles, int $user_id = 0 ): ?array {
		if ( $user_id && in_array( $user_id, (array) ( $settings['exempt_users'] ?? array() ), true ) ) {
			return null;
		}
		$items  = array();
		$found  = false;
		$toggle = false;
		foreach ( $user_roles as $role ) {
			if ( ! isset( $settings['profiles'][ $role ] ) ) {
				continue;
			}
			$found = true;
			$items = array_merge( $items, (array) $settings['profiles'][ $role ]['items'] );
			if ( in_array( $role, (array) $settings['toggle_roles'], true ) ) {
				$toggle = true;
			}
		}
		if ( ! $found ) {
			return null;
		}
		return array(
			'items'  => array_values( array_unique( array_merge( array( Presets::ALWAYS ), $items ) ) ),
			'toggle' => $toggle,
		);
	}

	/**
	 * Cleans one profile; null when it cannot be used.
	 *
	 * @param array<string, mixed> $profile  Raw profile.
	 * @param string[]             $core_ids Ids from MenuSpec::items().
	 * @return array{preset: string, items: string[]}|null
	 */
	private static function clean_profile( array $profile, array $core_ids ): ?array {
		$preset = (string) ( $profile['preset'] ?? '' );
		if ( ! in_array( $preset, Presets::names(), true ) ) {
			return null;
		}
		$items = isset( $profile['items'] ) && is_array( $profile['items'] ) && $profile['items']
			? $profile['items']
			: (array) Presets::items( $preset );

		return array(
			'preset' => $preset,
			'items'  => Presets::clean_items( $items, $core_ids ),
		);
	}

	/**
	 * Role keys as sanitize_key() leaves them, without duplicates.
	 *
	 * @param array<int, mixed> $roles Raw role keys.
	 * @return string[]
	 */
	private static function clean_roles( array $roles ): array {
		$clean = array();
		foreach ( $roles as $role ) {
			$role = (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $role ) );
			if ( '' !== $role && ! in_array( $role, $clean, true ) ) {
				$clean[] = $role;
			}
		}
		return $clean;
	}

	/**
	 * User ids as positive integers, without duplicates.
	 *
	 * @param mixed $users Raw value.
	 * @return int[]
	 */
	private static function clean_users( $users ): array {
		$clean = array();
		foreach ( is_array( $users ) ? $users : array() as $user ) {
			$user = (int) $user;
			if ( $user > 0 && ! in_array( $user, $clean, true ) ) {
				$clean[] = $user;
			}
		}
		return array_slice( $clean, 0, 50 );
	}
}
