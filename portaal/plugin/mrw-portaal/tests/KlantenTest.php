<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KlantRepository;
use MrwPortaal\Services\Klanten;

/** T16 Klanten, T9 Klantdossier, nieuwe klant en uitnodigen (1F). */
final class KlantenTest extends TestCase {

	private function uren( int $kaart_id, int $user_id, int $minuten, bool $factureerbaar = false ): void {
		global $wpdb;
		$wpdb->insert(
			Schema::tabel( 'tijdregels' ),
			array(
				'kaart_id'      => $kaart_id,
				'user_id'       => $user_id,
				'start_op'      => current_time( 'mysql', true ),
				'eind_op'       => current_time( 'mysql', true ),
				'minuten'       => $minuten,
				'factureerbaar' => $factureerbaar ? 1 : 0,
				'bron'          => 'handmatig',
			)
		);
	}

	public function test_alleen_beheer(): void {
		$a = $this->klant( 'Bakkerij A' );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/klanten' )->get_status() );
		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/klanten' )->get_status() );
		$med = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $med->ID );
		foreach ( array( array( 'GET', '/klanten' ), array( 'GET', '/klanten/' . $a['klant_id'] ), array( 'POST', '/klanten' ), array( 'PATCH', '/klanten/' . $a['klant_id'] ), array( 'POST', '/klanten/' . $a['klant_id'] . '/contacten' ) ) as $r ) {
			$this->assertSame( 403, $this->rest( $r[0], $r[1], array( 'notities' => 'x' ) )->get_status(), implode( ' ', $r ) );
		}
		$this->assertNull( Klanten::dossier( $med, $a['klant_id'] ) );
	}

	public function test_lijst_met_contract_open_kaarten_en_uren(): void {
		global $wpdb;
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$voor   = Klanten::lijst( $beheer )['aantallen'];
		$a      = $this->klant( 'Bakkerij A' );
		$b      = $this->klant( 'Zeilschool B' );
		$this->website( $a['klant_id'], 'bakkerij-a.nl' );
		$wpdb->insert( Schema::tabel( 'contracten' ), array( 'klant_id' => $a['klant_id'], 'naam' => 'Onderhoud Plus', 'uren_per_maand' => 1.5, 'start_op' => '2024-03-01' ) );
		$wpdb->update( Schema::tabel( 'klanten' ), array( 'status' => 'inactief' ), array( 'id' => $b['klant_id'] ) );

		$k1 = $this->ticket( $a['klant_id'], 'Menu stuk' );
		$this->ticket( $a['klant_id'], 'Tekst aanpassen' );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'prioriteit' => 'P1' ), array( 'id' => $k1->id ) );
		$this->uren( $k1->id, $beheer->ID, 100 );       // contract
		$this->uren( $k1->id, $beheer->ID, 60, true );  // apart gefactureerd: telt niet mee voor het tegoed

		$l = Klanten::lijst( $beheer );
		$this->assertSame( array( 'actief' => $voor['actief'] + 1, 'contract' => $voor['contract'] + 1, 'inactief' => $voor['inactief'] + 1 ), $l['aantallen'] );
		$this->assertSame( sprintf( '%d actieve %s · %d met onderhoudscontract', $voor['actief'] + 1, 0 === $voor['actief'] ? 'klant' : 'klanten', $voor['contract'] + 1 ), $l['sub'] );
		$rij = current( array_filter( $l['klanten'], static fn( $k ) => $k['id'] === $a['klant_id'] ) );
		$this->assertSame( 'BA', $rij['initialen'] );
		$this->assertSame( 'bakkerij-a.nl', $rij['domein'] );
		$this->assertSame( 'Onderhoud Plus', $rij['contract'] );
		$this->assertSame( array( 2, 1 ), array( $rij['open'], $rij['p1'] ) );
		$this->assertSame( '1:40 / 1:30', $rij['uren'] );
		$this->assertTrue( $rij['over'] );

		$this->assertContains( 'Zeilschool B', array_column( Klanten::lijst( $beheer, 'inactief' )['klanten'], 'naam' ) );
		$this->assertNotContains( 'Zeilschool B', array_column( $l['klanten'], 'naam' ) );
	}

	public function test_dossier_en_notities(): void {
		global $wpdb;
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$a      = $this->klant( 'Bakkerij A' );
		$web    = $this->website( $a['klant_id'], 'bakkerij-a.nl' );
		$wpdb->update( Schema::tabel( 'websites' ), array( 'wachtwoord_link' => 'https://kluis.example/item/1' ), array( 'id' => $web ) );
		$wpdb->insert( Schema::tabel( 'contracten' ), array( 'klant_id' => $a['klant_id'], 'naam' => 'Onderhoud Basis', 'uren_per_maand' => 3, 'reactietijd_uren' => 4, 'start_op' => '2024-03-01' ) );
		$k = $this->ticket( $a['klant_id'], 'Menu stuk' );
		$this->uren( $k->id, $beheer->ID, 45 );
		update_user_meta( $a['user']->ID, 'mrw_laatst_ingelogd', current_time( 'mysql', true ) );

		$d = Klanten::dossier( $beheer, $a['klant_id'] );
		$this->assertSame( 'Bakkerij A', $d['naam'] );
		$this->assertStringContainsString( 'Onderhoud Basis', $d['sub'] );
		$this->assertSame( 'laatst ingelogd vandaag', $d['contacten'][0]['ingelogd'] );
		$this->assertSame( 'https://kluis.example/item/1', $d['websites'][0]['kluis'] );
		$this->assertSame( '0:45 / 3:00', $d['contract']['gebruikt'] );
		$this->assertSame( 25, $d['contract']['procent'] );
		$this->assertSame( 'binnen 4 uur', $d['contract']['reactie'] );
		$this->assertSame( array( $k->nummer ), array_column( $d['open'], 'nummer' ) );
		$this->assertSame( '0:45', $d['jaar']['totaal'] );
		$this->assertCount( 12, $d['jaar']['staven'] );
		$this->assertArrayNotHasKey( 'wachtwoord', $d['websites'][0] );

		wp_set_current_user( $beheer->ID );
		$res = $this->rest( 'PATCH', '/klanten/' . $a['klant_id'], array( 'notities' => "Marieke beslist.\nUpdates op maandag." ) );
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( "Marieke beslist.\nUpdates op maandag.", $res->get_data()['notities'] );
		$this->assertSame( 400, $this->rest( 'PATCH', '/klanten/' . $a['klant_id'], array( 'notities' => str_repeat( 'x', 5001 ) ) )->get_status() );
		$this->assertSame( 404, $this->rest( 'GET', '/klanten/999999' )->get_status() );
	}

	public function test_nieuwe_klant_met_uitnodiging(): void {
		global $wpdb;
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		wp_set_current_user( $beheer->ID );
		$this->vang_mail();

		$fout = $this->rest( 'POST', '/klanten', array( 'naam' => '', 'contact' => '', 'email' => 'geen-adres', 'domein' => 'geen domein', 'contract' => 'Onderhoud Plus', 'uren' => 'veel' ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertEqualsCanonicalizing( array( 'naam', 'contact', 'email', 'domein', 'uren' ), array_keys( (array) $fout->get_data()['velden'] ) );

		$res = $this->rest( 'POST', '/klanten', array( 'naam' => 'Fysio Oost', 'contact' => 'Jeroen de Bakker', 'email' => 'jeroen@fysio-oost.example', 'domein' => 'https://www.fysio-oost.nl/', 'contract' => 'Onderhoud Basis', 'uren' => '1:30', 'uitnodigen' => true ) );
		$this->assertSame( 201, $res->get_status() );
		$id = $res->get_data()['id'];
		$d  = Klanten::dossier( $beheer, $id );
		$this->assertSame( 'fysio-oost.nl', $d['websites'][0]['domein'] );
		$this->assertSame( '1:30', $d['contract']['uren'] );
		$this->assertSame( 'Jeroen de Bakker', $d['contacten'][0]['naam'] );
		$this->assertTrue( $d['contacten'][0]['hoofd'] );
		$this->assertSame( 'nog niet ingelogd', $d['contacten'][0]['ingelogd'] );

		$this->assertCount( 1, $this->mails );
		$this->assertSame( 'jeroen@fysio-oost.example', $this->mails[0]['to'] );
		$this->assertStringContainsString( 'inloggen/?email=jeroen%40fysio-oost.example', $this->mails[0]['message'] );
		$this->assertStringNotContainsString( 'token', $this->mails[0]['message'] );

		// Een teamadres of een contact van een andere klant kan geen nieuwe klant worden.
		$team = $this->gebruiker( Roles::MEDEWERKER );
		$this->assertSame( 400, $this->rest( 'POST', '/klanten', array( 'naam' => 'X', 'contact' => 'X', 'email' => $team->user_email ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', '/klanten', array( 'naam' => 'Y', 'contact' => 'Y', 'email' => 'jeroen@fysio-oost.example' ) )->get_status() );
		$this->assertSame( 1, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'klanten' ) . ' WHERE id >= %d', $id ) ) );
	}

	public function test_contact_uitnodigen(): void {
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$a      = $this->klant( 'Bakkerij A' );
		$b      = $this->klant( 'Zeilschool B' );
		wp_set_current_user( $beheer->ID );
		$this->vang_mail();

		$res = $this->rest( 'POST', '/klanten/' . $a['klant_id'] . '/contacten', array( 'contact' => 'Kees Jansen', 'email' => 'kees@bakkerij-a.example' ) );
		$this->assertSame( 201, $res->get_status() );
		$kees = get_user_by( 'email', 'kees@bakkerij-a.example' );
		$this->assertTrue( Roles::is_klant( $kees ) );
		$this->assertSame( $a['klant_id'], (int) KlantRepository::voor_gebruiker( $kees->ID )->id );
		$this->assertSame( 'Kees', $kees->first_name );
		$this->assertCount( 1, $this->mails );
		$this->assertStringContainsString( 'Bakkerij A', $this->mails[0]['message'] );

		// Opnieuw uitnodigen mag; een contact van een andere klant of een teamaccount niet.
		$this->assertSame( 201, $this->rest( 'POST', '/klanten/' . $a['klant_id'] . '/contacten', array( 'contact' => 'Kees Jansen', 'email' => 'kees@bakkerij-a.example' ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', '/klanten/' . $a['klant_id'] . '/contacten', array( 'contact' => 'Ander', 'email' => $b['user']->user_email ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', '/klanten/' . $a['klant_id'] . '/contacten', array( 'contact' => 'Team', 'email' => $beheer->user_email ) )->get_status() );
		$this->assertSame( $b['klant_id'], (int) KlantRepository::voor_gebruiker( $b['user']->ID )->id );
		$this->assertSame( 404, $this->rest( 'POST', '/klanten/999999/contacten', array( 'contact' => 'X', 'email' => 'x@x.example' ) )->get_status() );
	}

	public function test_login_onthoudt_laatst_ingelogd(): void {
		$a = $this->klant( 'Bakkerij A' );
		\MrwPortaal\Auth\Inloggen::log_in( $a['user'] );
		$this->assertNotEmpty( get_user_meta( $a['user']->ID, 'mrw_laatst_ingelogd', true ) );
	}
}
