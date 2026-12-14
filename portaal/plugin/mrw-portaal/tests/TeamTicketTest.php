<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\TeamKaart;
use MrwPortaal\Services\TeamTicket;

/** T11 — het team maakt zelf een ticket aan. */
final class TeamTicketTest extends TestCase {

	public function test_alleen_het_team_maakt_tickets_aan(): void {
		$a = $this->klant( 'Bakkerij A' );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'POST', '/kaarten', array( 'titel' => 'x' ) )->get_status() );
		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/kaarten', array( 'titel' => 'x' ) )->get_status() );
	}

	public function test_namens_klant_in_gekozen_kolom_toegewezen_en_zichtbaar_voor_de_klant(): void {
		$a    = $this->klant( 'Bakkerij A' );
		$web  = $this->website( $a['klant_id'], 'bakkerij-a.nl' );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $team->ID );
		$this->vang_mail();

		$res = $this->rest( 'POST', '/kaarten', array( 'klant_id' => $a['klant_id'], 'website_id' => $web, 'titel' => 'Belde: menu werkt niet', 'omschrijving' => 'Op iPhone klapt het menu niet open.', 'prioriteit' => 'P2', 'deadline' => '2030-01-02', 'kolom' => 'ingepland', 'aan_mij' => true ) );
		$this->assertSame( 201, $res->get_status() );
		$nr    = $res->get_data()['nummer'];
		$kaart = KaartRepository::vind_nummer_voor( $team, $nr );
		$this->assertSame( 'P2', $kaart->prioriteit );
		$this->assertSame( '2030-01-02', $kaart->deadline );
		$this->assertSame( (int) $web, (int) $kaart->website_id );

		$k = TeamKaart::voor( $team, $nr );
		$this->assertSame( 'ingepland', $k['status']['sleutel'] );
		$this->assertSame( array( $team->ID ), array_column( $k['toegewezen'], 'id' ) );
		$this->assertStringContainsString( 'namens de klant', end( $k['logboek'] )['wat'] );
		$this->assertCount( 0, $this->mails, 'Geen automatische mails bij een ticket van het team.' );

		// De klant ziet het ticket in het eigen portaal.
		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 200, $this->rest( 'GET', '/tickets/' . $nr )->get_status() );
	}

	public function test_intern_ticket_zonder_klant_en_validatie(): void {
		$a    = $this->klant( 'Bakkerij A' );
		$b    = $this->klant( 'Zeilschool B' );
		$webb = $this->website( $b['klant_id'], 'zeilschool-b.nl' );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $team->ID );

		$res = TeamTicket::maak( $team, array( 'titel' => 'SSL-certificaten nalopen' ) );
		$this->assertIsArray( $res );
		$kaart = KaartRepository::vind_nummer_voor( $team, $res['nummer'] );
		$this->assertNull( $kaart->klant_id );
		$this->assertContains( $res['nummer'], array_column( Bord::voor( $team )['lijst'], 'nummer' ) );

		$fout = $this->rest( 'POST', '/kaarten', array( 'klant_id' => $a['klant_id'], 'website_id' => $webb, 'titel' => '', 'prioriteit' => 'P9', 'deadline' => '2030-02-31', 'kolom' => 'opgelost' ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertEqualsCanonicalizing( array( 'website_id', 'titel', 'prioriteit', 'deadline', 'kolom' ), array_keys( (array) $fout->get_data()['velden'] ) );
		$this->assertSame( 400, $this->rest( 'POST', '/kaarten', array( 'klant_id' => 999999, 'titel' => 'x' ) )->get_status() );

		$namen = array_column( TeamTicket::klanten(), 'naam' );
		$this->assertContains( 'Zeilschool B', $namen );
	}
}
