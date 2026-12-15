<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Gegevens;
use MrwPortaal\Services\Maandoverzicht;
use MrwPortaal\Services\Rapportage;

/** 0.17.0 — Meer filters (T2), stempel voor verversen, uren markeren als gefactureerd (T8), maandoverzicht (K8). */
final class AfrondingTest extends TestCase {

	private function uren( int $kaart_id, int $user_id, int $minuten, bool $fact, string $start ): int {
		global $wpdb;
		$wpdb->insert( Schema::tabel( 'tijdregels' ), array( 'kaart_id' => $kaart_id, 'user_id' => $user_id, 'start_op' => $start, 'eind_op' => $start, 'minuten' => $minuten, 'factureerbaar' => $fact ? 1 : 0, 'bron' => 'handmatig' ) );
		return (int) $wpdb->insert_id;
	}

	/** @return string[] nummers op het bord (open kolommen) */
	private function nummers( array $bord ): array {
		$uit = array();
		foreach ( $bord['kolommen'] as $k ) {
			foreach ( $k['kaarten'] as $c ) {
				$uit[] = $c['nummer'];
			}
		}
		return $uit;
	}

	public function test_verfijning_wordt_opgeschoond(): void {
		$this->assertSame( array(), Bord::verfijning( array( 'klant' => 'abc', 'wie' => 'iemand', 'prio' => 'P9', 'termijn' => 'ooit' ) ) );
		$this->assertSame(
			array( 'klant' => '12', 'wie' => 'niemand', 'prio' => 'P2', 'termijn' => 'te_laat' ),
			Bord::verfijning( array( 'klant' => '12', 'wie' => 'niemand', 'prio' => 'p2', 'termijn' => 'te_laat' ) )
		);
		$this->assertSame( array( 'wie' => '7' ), Bord::verfijning( array( 'wie' => '7' ) ) );
	}

	public function test_meer_filters_op_het_bord(): void {
		global $wpdb;
		$ik = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $ik->ID );
		$a  = $this->klant( 'Filter A' );
		$b  = $this->klant( 'Filter B' );
		$t1 = $this->ticket( $a['klant_id'], 'Van A, aan mij, P1, te laat' );
		$t2 = $this->ticket( $a['klant_id'], 'Van A, niemand, zonder deadline' );
		$t3 = $this->ticket( $b['klant_id'], 'Van B, P2, deze week' );
		$gisteren = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'prioriteit' => 'P1', 'deadline' => $gisteren ), array( 'id' => $t1->id ) );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'prioriteit' => 'P2', 'deadline' => ( new \DateTimeImmutable( 'sunday this week', wp_timezone() ) )->format( 'Y-m-d' ) ), array( 'id' => $t3->id ) );
		$wpdb->insert( Schema::tabel( 'kaart_toewijzingen' ), array( 'kaart_id' => $t1->id, 'user_id' => $ik->ID ) );

		$alle = $this->nummers( Bord::voor( $ik, 'support' ) );
		foreach ( array( $t1, $t2, $t3 ) as $t ) {
			$this->assertContains( $t->nummer, $alle );
		}

		$bord = Bord::voor( $ik, 'support', 'alles', array( 'klant' => (string) $a['klant_id'] ) );
		$n    = $this->nummers( $bord );
		$this->assertContains( $t1->nummer, $n );
		$this->assertContains( $t2->nummer, $n );
		$this->assertNotContains( $t3->nummer, $n );
		$this->assertSame( 2, $bord['aantallen']['alles'], 'de chips tellen mee met de verfijning' );
		$this->assertSame( array( 'klant' => (string) $a['klant_id'] ), $bord['verfijn'] );
		$this->assertContains( 'Filter A', array_column( $bord['keuzes']['klanten'], 'naam' ) );
		$this->assertContains( $ik->ID, array_column( $bord['keuzes']['team'], 'id' ) );
		$this->assertSame( 'Filter A', Bord::verfijn_label( $bord, 'klant', (string) $a['klant_id'] ) );

		$this->assertSame( array( $t1->nummer ), array_values( array_intersect( array( $t1->nummer, $t2->nummer, $t3->nummer ), $this->nummers( Bord::voor( $ik, 'support', 'alles', array( 'wie' => (string) $ik->ID ) ) ) ) ) );
		$niemand = $this->nummers( Bord::voor( $ik, 'support', 'alles', array( 'wie' => 'niemand', 'klant' => (string) $a['klant_id'] ) ) );
		$this->assertSame( array( $t2->nummer ), $niemand );
		$this->assertSame( array( $t3->nummer ), $this->nummers( Bord::voor( $ik, 'support', 'alles', array( 'prio' => 'P2', 'klant' => (string) $b['klant_id'] ) ) ) );
		$this->assertContains( $t1->nummer, $this->nummers( Bord::voor( $ik, 'support', 'alles', array( 'termijn' => 'te_laat' ) ) ) );
		$this->assertNotContains( $t3->nummer, $this->nummers( Bord::voor( $ik, 'support', 'alles', array( 'termijn' => 'te_laat' ) ) ) );
		$geen = $this->nummers( Bord::voor( $ik, 'support', 'alles', array( 'termijn' => 'geen', 'klant' => (string) $a['klant_id'] ) ) );
		$this->assertSame( array( $t2->nummer ), $geen );
		// Chip "Mijn kaarten" en verfijning samen.
		$this->assertSame( array(), $this->nummers( Bord::voor( $ik, 'support', 'mijn', array( 'klant' => (string) $b['klant_id'] ) ) ) );

		// REST: dezelfde verfijning via de querystring.
		$res = $this->rest( 'GET', '/kaarten', array( 'bord' => 'support', 'klant' => $b['klant_id'] ) );
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( array( $t3->nummer ), $this->nummers( $res->get_data() ) );
	}

	public function test_stempel_verandert_bij_een_wijziging(): void {
		$ik = $this->gebruiker( Roles::MEDEWERKER );
		$a  = $this->klant( 'Stempel A' );
		$t  = $this->ticket( $a['klant_id'] );
		$s1 = Bord::stempel( 'support' );
		$this->assertSame( $s1, Bord::stempel( 'support' ), 'zonder wijziging blijft het stempel gelijk' );
		$p1 = Bord::stempel( 'projecten' );
		$this->assertTrue( true === Bord::verplaats( $ik, $t, 'bezig' ) );
		$s2 = Bord::stempel( 'support' );
		$this->assertNotSame( $s1, $s2 );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/borden/support/stempel' )->get_status() );
		$klant = $this->klant( 'Stempel klant' );
		wp_set_current_user( $klant['user']->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/borden/support/stempel' )->get_status() );
		wp_set_current_user( $ik->ID );
		$res = $this->rest( 'GET', '/borden/support/stempel' );
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( $s2, $res->get_data()['stempel'] );
		$this->assertSame( 'no-store', $res->get_headers()['Cache-Control'] );
		$this->assertIsString( $p1 );
	}

	public function test_uren_markeren_als_gefactureerd(): void {
		global $wpdb;
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$mw     = $this->gebruiker( Roles::MEDEWERKER );
		$a      = $this->klant( 'Factuur A' );
		$b      = $this->klant( 'Factuur B' );
		$ta     = $this->ticket( $a['klant_id'] );
		$tb     = $this->ticket( $b['klant_id'] );
		$r1     = $this->uren( (int) $ta->id, $mw->ID, 90, true, '2031-03-05 10:00:00' );
		$r2     = $this->uren( (int) $ta->id, $mw->ID, 30, false, '2031-03-06 10:00:00' ); // binnen contract: niet factureren
		$r3     = $this->uren( (int) $ta->id, $mw->ID, 45, true, '2031-04-02 10:00:00' ); // andere maand
		$r4     = $this->uren( (int) $tb->id, $mw->ID, 60, true, '2031-03-05 10:00:00' ); // andere klant
		$op     = static fn( int $id ) => $wpdb->get_var( $wpdb->prepare( 'SELECT gefactureerd_op FROM ' . Schema::tabel( 'tijdregels' ) . ' WHERE id = %d', $id ) );

		// Alleen beheer.
		wp_set_current_user( $mw->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/rapportage/gefactureerd', array( 'periode' => '2031-03', 'klant' => $a['klant_id'] ) )->get_status() );
		$this->assertSame( 403, Rapportage::markeer( $mw, '2031-03', $a['klant_id'] )->get_error_data()['status'] );
		wp_set_current_user( $beheer->ID );
		$this->assertSame( 400, $this->rest( 'POST', '/rapportage/gefactureerd', array( 'periode' => '2031-03', 'klant' => 999999 ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', '/rapportage/gefactureerd', array( 'periode' => 'maart', 'klant' => $a['klant_id'] ) )->get_status() );

		$voor = Rapportage::voor( $beheer, array( 'periode' => '2031-03' ) );
		$this->assertTrue( $voor['markeren'] );
		$rij = array_values( array_filter( $voor['per_klant'], static fn( $p ) => $p['id'] === $a['klant_id'] ) )[0];
		$this->assertSame( 90, $rij['open'] );

		$res = $this->rest( 'POST', '/rapportage/gefactureerd', array( 'periode' => '2031-03', 'klant' => $a['klant_id'] ) );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$this->assertSame( 1, $res->get_data()['regels'] );
		$this->assertNotNull( $op( $r1 ) );
		$this->assertNull( $op( $r2 ) );
		$this->assertNull( $op( $r3 ) );
		$this->assertNull( $op( $r4 ) );
		$this->assertSame( 0, $this->rest( 'POST', '/rapportage/gefactureerd', array( 'periode' => '2031-03', 'klant' => $a['klant_id'] ) )->get_data()['regels'], 'twee keer markeren doet niets' );
		$na = Rapportage::voor( $beheer, array( 'periode' => '2031-03' ) );
		$this->assertSame( 0, array_values( array_filter( $na['per_klant'], static fn( $p ) => $p['id'] === $a['klant_id'] ) )[0]['open'] );
		$this->assertStringContainsString( 'Nog te factureren', (string) Rapportage::csv( $beheer, array( 'periode' => '2031-03' ) ) );

		// Op slot voor de medewerker, beheer mag nog.
		wp_set_current_user( $mw->ID );
		$this->assertSame( 403, $this->rest( 'PATCH', '/tijdregels/' . $r1, array( 'factureerbaar' => false ) )->get_status() );
		$this->assertFalse( Rapportage::voor( $mw, array( 'periode' => '2031-03' ) )['markeren'] ?? false );

		// Ongedaan maken.
		wp_set_current_user( $beheer->ID );
		$terug = $this->rest( 'DELETE', '/rapportage/gefactureerd', array( 'periode' => '2031-03', 'klant' => $a['klant_id'] ) );
		$this->assertSame( 1, $terug->get_data()['regels'] );
		$this->assertNull( $op( $r1 ) );
	}

	public function test_maandoverzicht(): void {
		global $wpdb;
		$this->vang_mail();
		$mw = $this->gebruiker( Roles::MEDEWERKER );
		$a  = $this->klant( 'Maand A' );
		$b  = $this->klant( 'Maand B (geen uren zichtbaar)' );
		$wpdb->update( Schema::tabel( 'klanten' ), array( 'uren_zichtbaar' => 1 ), array( 'id' => $a['klant_id'] ) );
		foreach ( array( $a, $b ) as $k ) {
			$wpdb->insert( Schema::tabel( 'contracten' ), array( 'klant_id' => $k['klant_id'], 'naam' => 'Onderhoud Plus', 'uren_per_maand' => 2, 'start_op' => '2020-01-01' ) );
		}
		$t = $this->ticket( $a['klant_id'], 'Contactformulier stuk' );
		$this->uren( (int) $t->id, $mw->ID, 75, false, '2031-02-10 10:00:00' );
		$this->uren( (int) $t->id, $mw->ID, 30, true, '2031-02-11 10:00:00' );
		$this->uren( (int) $t->id, $mw->ID, 500, false, '2031-03-02 10:00:00' ); // valt in maart, telt niet mee

		// Standaard uit, en alleen te zien voor een klant die uren mag zien.
		$this->assertFalse( Gegevens::wil( $a['user']->ID, 'maand' ) );
		$this->assertTrue( Gegevens::wil( $a['user']->ID, 'reactie' ) );
		$this->assertContains( 'maand', array_column( Gegevens::voor( $a['user'] )['meldingen'], 'sleutel' ) );
		$this->assertNotContains( 'maand', array_column( Gegevens::voor( $b['user'] )['meldingen'], 'sleutel' ) );

		$zone = wp_timezone();
		$feb  = new \DateTimeImmutable( '2031-02-01 00:00', $zone );
		$this->assertSame( 0, Maandoverzicht::verstuur( $feb ), 'niemand heeft het aangezet' );

		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 200, $this->rest( 'PATCH', '/portaal/meldingen', array( 'maand' => true ) )->get_status() );
		$this->assertTrue( Gegevens::wil( $a['user']->ID, 'maand' ) );
		update_user_meta( $b['user']->ID, 'mrw_meldingen', array( 'maand' => true ) ); // klant B mag het niet krijgen

		$d = Maandoverzicht::gegevens( \MrwPortaal\Repositories\KlantRepository::vind( $a['klant_id'] ), $feb );
		$this->assertSame( 'februari', $d['maand'] );
		$this->assertSame( '1:15', $d['gebruikt'] );
		$this->assertSame( '2:00', $d['tegoed'] );
		$this->assertSame( '0:45 over', $d['rest'] );
		$this->assertSame( '0:30', $d['apart'] );
		$this->assertSame( $t->nummer, $d['tickets'][0]['nummer'] );
		$this->assertSame( '1:45', $d['tickets'][0]['tijd'] );

		// De uurlijkse controle: alleen op de 1e vanaf 08:00, en één keer.
		delete_option( Maandoverzicht::OPTIE );
		$this->assertSame( 0, Maandoverzicht::controleer( new \DateTimeImmutable( '2031-03-02 09:00', $zone ) ) );
		$this->assertSame( 0, Maandoverzicht::controleer( new \DateTimeImmutable( '2031-03-01 07:30', $zone ) ) );
		$this->mails = array();
		$this->assertSame( 1, Maandoverzicht::controleer( new \DateTimeImmutable( '2031-03-01 08:05', $zone ) ) );
		$this->assertCount( 1, $this->mails );
		$this->assertSame( $a['user']->user_email, $this->mails[0]['to'] );
		$this->assertSame( 'Je uren in februari', $this->mails[0]['subject'] );
		$this->assertStringContainsString( 'Contactformulier stuk', $this->mails[0]['message'] );
		$this->assertStringContainsString( '1:15 / 2:00', $this->mails[0]['message'] );
		$this->assertSame( 0, Maandoverzicht::controleer( new \DateTimeImmutable( '2031-03-01 09:05', $zone ) ), 'niet twee keer per maand' );
		$this->assertSame( 0, Maandoverzicht::controleer( '' ), 'de cron geeft een lege string mee' );
	}
}
