<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Services\Rapportage;
use MrwPortaal\Services\TeamTicket;

/** T8 — Rapportage (basis). */
final class RapportageTest extends TestCase {

	private function uren( int $kaart_id, int $user_id, int $minuten, bool $fact, string $start ): void {
		global $wpdb;
		$wpdb->insert( Schema::tabel( 'tijdregels' ), array( 'kaart_id' => $kaart_id, 'user_id' => $user_id, 'start_op' => $start, 'eind_op' => $start, 'minuten' => $minuten, 'factureerbaar' => $fact ? 1 : 0, 'bron' => 'handmatig' ) );
	}

	public function test_alleen_beheer(): void {
		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/rapportage/uren' )->get_status() );
		$this->assertNull( Rapportage::voor( wp_get_current_user() ) );
		$this->assertNull( Rapportage::csv( wp_get_current_user() ) );
		wp_set_current_user( $this->gebruiker( Roles::BEHEERDER )->ID );
		$this->assertSame( 200, $this->rest( 'GET', '/rapportage/uren', array( 'periode' => '2031-03' ) )->get_status() );
	}

	public function test_uren_per_klant_contracten_en_csv(): void {
		global $wpdb;
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$daan   = $this->gebruiker( Roles::MEDEWERKER );
		$a      = $this->klant( 'Bakkerij A' );
		$b      = $this->klant( 'Zeilschool B' );
		$wpdb->insert( Schema::tabel( 'contracten' ), array( 'klant_id' => $a['klant_id'], 'naam' => 'Onderhoud Basis', 'uren_per_maand' => 1.5, 'start_op' => '2031-01-01' ) );
		$ka     = $this->ticket( $a['klant_id'] );
		$kb     = $this->ticket( $b['klant_id'] );
		$intern = TeamTicket::maak( $beheer, array( 'titel' => 'Intern werk' ) );
		$ki     = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE nummer = %s', $intern['nummer'] ) );

		// Maart 2031 (een periode zonder andere testdata).
		$this->uren( $ka->id, $daan->ID, 100, false, '2031-03-05 09:00:00' ); // contract
		$this->uren( $ka->id, $daan->ID, 20, true, '2031-03-06 09:00:00' );   // apart gefactureerd
		$this->uren( $kb->id, $beheer->ID, 52, true, '2031-03-10 09:00:00' );
		$this->uren( $ki, $beheer->ID, 30, false, '2031-03-11 09:00:00' );
		$this->uren( $kb->id, $beheer->ID, 600, true, '2031-04-02 09:00:00' ); // andere maand

		$r = Rapportage::voor( $beheer, array( 'periode' => '2031-03' ) );
		$this->assertSame( 'maart', $r['maand'] );
		$this->assertSame( array( 'Bakkerij A', 'Zeilschool B', 'Intern' ), array_column( $r['per_klant'], 'naam' ), 'Meeste uren eerst, Intern onderaan.' );
		$this->assertSame( '3:22 u', $r['kaarten']['totaal']['waarde'] );
		$this->assertSame( '2 medewerkers', $r['kaarten']['totaal']['sub'] );
		$this->assertSame( '1:12 u', $r['kaarten']['fact']['waarde'] );
		// Contracten: alleen Bakkerij A (de testdatabase heeft ook andere lopende contracten).
		$ra = Rapportage::voor( $beheer, array( 'periode' => '2031-03', 'klant' => $a['klant_id'] ) );
		$this->assertSame( '1:40 / 1:30 u', $ra['kaarten']['contract']['waarde'] );
		$this->assertSame( '1 contract', $ra['kaarten']['contract']['sub'] );
		$this->assertSame( '0:10 u', $ra['kaarten']['buiten']['waarde'] );
		$this->assertTrue( $ra['kaarten']['buiten']['let_op'] );
		$this->assertSame( '+0:10', $ra['contracten'][0]['over'] );
		$this->assertContains( 'Bakkerij A', array_column( $r['contracten'], 'klant' ) );

		$daan_r = Rapportage::voor( $beheer, array( 'periode' => '2031-03', 'medewerker' => $daan->ID ) );
		$this->assertSame( array( 'Bakkerij A' ), array_column( $daan_r['per_klant'], 'naam' ) );
		$this->assertSame( '1 medewerker', $daan_r['kaarten']['totaal']['sub'] );
		$this->assertSame( array( 'Zeilschool B' ), array_column( Rapportage::voor( $beheer, array( 'periode' => '2031-03', 'klant' => $b['klant_id'] ) )['per_klant'], 'naam' ) );

		$csv    = Rapportage::csv( $beheer, array( 'periode' => '2031-03' ) );
		$regels = array_map( static fn( $r ) => str_getcsv( $r, ';' ), array_filter( explode( "\r\n", substr( $csv, 3 ) ) ) );
		$this->assertSame( 'Klant', $regels[0][0] );
		$this->assertSame( array( 'Bakkerij A', '2031-03', '0,25', '1,75', '2,00', 'Onderhoud Basis', '1,50', '0,25', '0,25' ), $regels[1] );
		$this->assertSame( array( 'Zeilschool B', '2031-03', '0,75', '0,00', '0,75', '', '', '', '0,75' ), $regels[2] );
		$this->assertSame( 'Intern', $regels[3][0] );
	}

	public function test_kwartier_en_csv_injectie(): void {
		$this->assertSame( '1,50', Rapportage::kwartier( 95 ) );
		$this->assertSame( '0,25', Rapportage::kwartier( 8 ) );
		$this->assertSame( '0,00', Rapportage::kwartier( 7 ) );
		global $wpdb;
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$a      = $this->klant( '=HYPERLINK("x")' );
		$k      = $this->ticket( $a['klant_id'] );
		$this->uren( $k->id, $beheer->ID, 60, true, '2031-05-05 09:00:00' );
		$this->assertStringContainsString( "\"'=HYPERLINK", Rapportage::csv( $beheer, array( 'periode' => '2031-05' ) ) );
	}
}
