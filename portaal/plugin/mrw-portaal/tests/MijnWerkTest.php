<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\MijnWerk;
use MrwPortaal\Services\Tijd;

/** T13 lijstweergave en T6/T12 Mijn werk. */
final class MijnWerkTest extends TestCase {

	private function zet( object $k, array $velden ): void {
		$this->assertSame( 200, $this->rest( 'PATCH', '/kaarten/' . $k->nummer, $velden )->get_status() );
	}

	public function test_lijst_sorteert_op_prioriteit_en_deadline_met_status_en_laatste_activiteit(): void {
		$a    = $this->klant( 'Bakkerij A' );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $team->ID );
		$p3 = $this->ticket( $a['klant_id'], 'P3' );
		$p1 = $this->ticket( $a['klant_id'], 'P1' );
		$p2l = $this->ticket( $a['klant_id'], 'P2 laat' );
		$p2v = $this->ticket( $a['klant_id'], 'P2 vroeg' );
		$geen = $this->ticket( $a['klant_id'], 'Geen' );
		$this->zet( $p3, array( 'prioriteit' => 'P3' ) );
		$this->zet( $p1, array( 'prioriteit' => 'P1' ) );
		$this->zet( $p2l, array( 'prioriteit' => 'P2', 'deadline' => '2030-01-20' ) );
		$this->zet( $p2v, array( 'prioriteit' => 'P2', 'deadline' => '2030-01-10' ) );
		$this->rest( 'POST', '/kaarten/' . $p3->nummer . '/verplaats', array( 'kolom' => 'bezig' ) );

		$lijst = Bord::voor( $team )['lijst'];
		$volg  = array_values( array_intersect( array_column( $lijst, 'nummer' ), array( $p3->nummer, $p1->nummer, $p2l->nummer, $p2v->nummer, $geen->nummer ) ) );
		$this->assertSame( array( $p1->nummer, $p2v->nummer, $p2l->nummer, $p3->nummer, $geen->nummer ), $volg );

		$rij = current( array_filter( $lijst, static fn( $r ) => $r['nummer'] === $p3->nummer ) );
		$this->assertSame( 'bezig', $rij['status']['sleutel'] );
		$this->assertSame( $team->first_name ?: $team->display_name, $rij['laatst']['wie'] );

		// Opgelost hoort niet in de lijst; het filter werkt ook hier.
		$this->rest( 'POST', '/kaarten/' . $geen->nummer . '/verplaats', array( 'kolom' => 'opgelost' ) );
		$this->assertNotContains( $geen->nummer, array_column( Bord::voor( $team )['lijst'], 'nummer' ) );
		$this->assertSame( array( $p1->nummer, $p2v->nummer, $p2l->nummer ), array_values( array_intersect( array_column( Bord::voor( $team, 'support', 'p12' )['lijst'], 'nummer' ), array( $p1->nummer, $p2v->nummer, $p2l->nummer, $p3->nummer ) ) ) );

		// Een kaart die de klant zelf aanmaakte, toont "Klant".
		$k = $this->ticket( $a['klant_id'], 'Van de klant' );
		\MrwPortaal\Services\Tickets::log( (int) $k->id, $a['user']->ID, 'bericht_klant' );
		$rij = current( array_filter( Bord::voor( $team )['lijst'], static fn( $r ) => $r['nummer'] === $k->nummer ) );
		$this->assertSame( 'Klant', $rij['laatst']['wie'] );
	}

	public function test_kort_tijdstip(): void {
		$nu = time();
		$this->assertSame( 'nu', Tijd::kort( gmdate( 'Y-m-d H:i:s', $nu - 10 ), $nu ) );
		$this->assertSame( '9 min', Tijd::kort( gmdate( 'Y-m-d H:i:s', $nu - 9 * 60 ), $nu ) );
		$this->assertSame( '5 d', Tijd::kort( gmdate( 'Y-m-d H:i:s', $nu - 5 * DAY_IN_SECONDS ), $nu ) );
	}

	public function test_mijn_werk_alleen_eigen_open_kaarten_in_groepen(): void {
		$a     = $this->klant( 'Bakkerij A' );
		$b     = $this->klant( 'Zeilschool B' );
		$ik    = $this->gebruiker( Roles::MEDEWERKER );
		$ander = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $ik->ID );
		$nu    = $this->ticket( $a['klant_id'], 'Nu' );
		$week  = $this->ticket( $b['klant_id'], 'Week' );
		$later = $this->ticket( $a['klant_id'], 'Later' );
		$niet  = $this->ticket( $a['klant_id'], 'Van een ander' );
		$dicht = $this->ticket( $a['klant_id'], 'Opgelost' );
		$this->zet( $nu, array( 'prioriteit' => 'P1', 'toegewezen' => array( $ik->ID ) ) );
		$this->zet( $week, array( 'prioriteit' => 'P3', 'toegewezen' => array( $ik->ID, $ander->ID ) ) );
		$this->zet( $later, array( 'prioriteit' => 'P4', 'deadline' => '2030-01-01', 'toegewezen' => array( $ik->ID ) ) );
		$this->zet( $niet, array( 'prioriteit' => 'P1', 'toegewezen' => array( $ander->ID ) ) );
		$this->zet( $dicht, array( 'toegewezen' => array( $ik->ID ) ) );
		$this->rest( 'POST', '/kaarten/' . $dicht->nummer . '/verplaats', array( 'kolom' => 'opgelost' ) );

		$m = MijnWerk::voor( $ik );
		$this->assertSame( 3, $m['aantal'] );
		$this->assertSame( array( 'vandaag', 'week', 'later' ), array_column( $m['groepen'], 'sleutel' ) );
		$this->assertSame( array( $nu->nummer ), array_column( $m['groepen'][0]['kaarten'], 'nummer' ) );
		$this->assertSame( 'Ticket', $m['groepen'][0]['kaarten'][0]['type']['naam'] );

		// Op deadline en per klant.
		$d = MijnWerk::voor( $ik, 'deadline' );
		$this->assertSame( array( 'later', 'geen' ), array_column( $d['groepen'], 'sleutel' ) );
		$k = MijnWerk::voor( $ik, 'klant' );
		$this->assertSame( array( 'Bakkerij A', 'Zeilschool B' ), array_column( $k['groepen'], 'naam' ) );

		// Een lopende timer zet de kaart bovenaan in "Nu bezig", ook als hij niet aan mij hangt.
		$this->assertSame( 200, $this->rest( 'POST', '/timer/start', array( 'kaart' => $niet->nummer ) )->get_status() );
		$m = MijnWerk::voor( $ik );
		$this->assertSame( 'bezig', $m['groepen'][0]['sleutel'] );
		$this->assertSame( array( $niet->nummer ), array_column( $m['groepen'][0]['kaarten'], 'nummer' ) );
		$this->assertSame( 3, $m['aantal'] );
		$this->assertSame( $nu->nummer, $m['daarna'][0]['nummer'] );

		// De klant heeft hier niets te zoeken.
		$this->assertNull( MijnWerk::voor( $a['user'] ) );
	}
}
