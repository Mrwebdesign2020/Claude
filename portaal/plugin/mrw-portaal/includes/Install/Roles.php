<?php
/**
 * Eigen rollen en capabilities (PLAN.md §4).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Install;

defined( 'ABSPATH' ) || exit;

final class Roles {

	public const KLANT     = 'mrw_klant';
	public const MEDEWERKER = 'mrw_medewerker';
	public const BEHEERDER = 'mrw_beheerder';
	public const BRIEFING  = 'mrw_briefing';

	/** Alle eigen capabilities met een korte uitleg. */
	public const CAPS = array(
		'mrw_ticket_indienen'        => 'Eigen tickets indienen en bekijken',
		'mrw_reageren'               => 'Reageren op tickets',
		'mrw_team_lezen'             => 'Alle borden en kaarten zien, interne notities lezen',
		'mrw_bord_bewerken'          => 'Kaarten verplaatsen en bewerken, interne notities schrijven',
		'mrw_tijd_schrijven'         => 'Eigen tijd schrijven',
		'mrw_tijd_alles'             => 'Tijd van iedereen schrijven en corrigeren',
		'mrw_rapportage'             => 'Uren- en budgetoverzichten van iedereen',
		'mrw_beheer'                 => 'Klanten, contracten, websites en instellingen beheren',
		'mrw_beoordeling_schrijven'  => 'Prioriteitsbeoordeling terugschrijven',
		'mrw_briefing_opslaan'       => 'Briefing opslaan',
	);

	/** @return array<string, array{naam:string, caps:string[]}> */
	public static function definities(): array {
		return array(
			self::KLANT      => array(
				'naam' => 'Klant',
				'caps' => array( 'mrw_ticket_indienen', 'mrw_reageren' ),
			),
			self::MEDEWERKER => array(
				'naam' => 'Medewerker',
				'caps' => array( 'mrw_reageren', 'mrw_team_lezen', 'mrw_bord_bewerken', 'mrw_tijd_schrijven' ),
			),
			self::BEHEERDER  => array(
				'naam' => 'Beheerder',
				'caps' => array(
					'mrw_reageren', 'mrw_team_lezen', 'mrw_bord_bewerken', 'mrw_tijd_schrijven', 'mrw_tijd_alles',
					'mrw_rapportage', 'mrw_beheer', 'mrw_beoordeling_schrijven', 'mrw_briefing_opslaan',
				),
			),
			self::BRIEFING   => array(
				'naam' => 'Briefing (systeem)',
				'caps' => array( 'mrw_team_lezen', 'mrw_rapportage', 'mrw_beoordeling_schrijven', 'mrw_briefing_opslaan' ),
			),
		);
	}

	/** Maakt de rollen aan of zet ze terug naar de definitie. Idempotent. */
	public static function installeer(): void {
		foreach ( self::definities() as $slug => $def ) {
			remove_role( $slug );
			$caps = array( 'read' => true );
			foreach ( $def['caps'] as $cap ) {
				$caps[ $cap ] = true;
			}
			if ( self::BEHEERDER === $slug ) {
				// Beheerders mogen bij wp-admin voor updates en noodherstel (PLAN.md §8).
				// Zonder de portaalrechten van de administrator, anders erft de beheerder bijv. ook "ticket indienen".
				$beheer = get_role( 'administrator' );
				$wp     = array_diff_key( $beheer ? $beheer->capabilities : array(), self::CAPS );
				$caps   = array_merge( $wp, $caps );
			}
			add_role( $slug, $def['naam'], $caps );
		}
		// De WordPress-beheerder krijgt alle portaalrechten, zodat de eigenaar nooit buitengesloten raakt.
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array_keys( self::CAPS ) as $cap ) {
				$admin->add_cap( $cap );
			}
		}
	}

	public static function verwijder(): void {
		foreach ( array_keys( self::definities() ) as $slug ) {
			remove_role( $slug );
		}
	}

	public static function is_team( ?\WP_User $user ): bool {
		return $user && $user->exists() && $user->has_cap( 'mrw_team_lezen' ) && ! in_array( self::BRIEFING, $user->roles, true );
	}

	public static function is_klant( ?\WP_User $user ): bool {
		return $user && $user->exists() && in_array( self::KLANT, $user->roles, true );
	}
}
