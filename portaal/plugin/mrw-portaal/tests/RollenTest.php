<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;

/** De rechtentabel uit PLAN.md §4 als data. */
final class RollenTest extends TestCase {

	public static function matrix(): array {
		// cap => [klant, medewerker, beheerder, briefing]
		return array(
			'mrw_ticket_indienen'       => array( 'mrw_ticket_indienen', true, false, false, false ),
			'mrw_reageren'              => array( 'mrw_reageren', true, true, true, false ),
			'mrw_team_lezen'            => array( 'mrw_team_lezen', false, true, true, true ),
			'mrw_bord_bewerken'         => array( 'mrw_bord_bewerken', false, true, true, false ),
			'mrw_tijd_schrijven'        => array( 'mrw_tijd_schrijven', false, true, true, false ),
			'mrw_tijd_alles'            => array( 'mrw_tijd_alles', false, false, true, false ),
			'mrw_rapportage'            => array( 'mrw_rapportage', false, false, true, true ),
			'mrw_beheer'                => array( 'mrw_beheer', false, false, true, false ),
			'mrw_beoordeling_schrijven' => array( 'mrw_beoordeling_schrijven', false, false, true, true ),
			'mrw_briefing_opslaan'      => array( 'mrw_briefing_opslaan', false, false, true, true ),
			'wp-admin (manage_options)' => array( 'manage_options', false, false, true, false ),
		);
	}

	/** @dataProvider matrix */
	#[\PHPUnit\Framework\Attributes\DataProvider( 'matrix' )]
	public function test_rechten( string $cap, bool $klant, bool $mw, bool $beheer, bool $briefing ): void {
		$verwacht = array( Roles::KLANT => $klant, Roles::MEDEWERKER => $mw, Roles::BEHEERDER => $beheer, Roles::BRIEFING => $briefing );
		foreach ( $verwacht as $rol => $mag ) {
			$this->assertSame( $mag, user_can( $this->gebruiker( $rol ), $cap ), "$rol / $cap" );
		}
	}

	public function test_briefing_is_geen_teamlid_voor_schermen(): void {
		$this->assertFalse( Roles::is_team( $this->gebruiker( Roles::BRIEFING ) ) );
		$this->assertTrue( Roles::is_team( $this->gebruiker( Roles::MEDEWERKER ) ) );
		$this->assertTrue( Roles::is_klant( $this->gebruiker( Roles::KLANT ) ) );
	}
}
