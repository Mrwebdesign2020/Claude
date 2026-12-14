<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KlantRepository;
use MrwPortaal\Services\Gegevens;
use MrwPortaal\Services\KlantMail;

/** K8 — Gegevens van de klant. */
final class GegevensTest extends TestCase {

	/** Klant met een hoofdcontact en een collega. */
	private function bedrijf(): array {
		global $wpdb;
		$a     = $this->klant( 'Bakkerij A' );
		$wpdb->update( Schema::tabel( 'klant_contacten' ), array( 'rol' => 'hoofdcontact' ), array( 'user_id' => $a['user']->ID ) );
		$coll  = $this->gebruiker( Roles::KLANT );
		KlantRepository::koppel_contact( $a['klant_id'], $coll->ID );
		return array( $a['klant_id'], $a['user'], $coll );
	}

	public function test_toegang_en_klantveilig(): void {
		global $wpdb;
		list( $klant_id, $hoofd ) = $this->bedrijf();
		$wpdb->insert( Schema::tabel( 'contracten' ), array( 'klant_id' => $klant_id, 'naam' => 'Onderhoud Plus', 'uren_per_maand' => 3, 'reactietijd_uren' => 4, 'start_op' => '2024-01-01' ) );
		$wpdb->update( Schema::tabel( 'klanten' ), array( 'notities_intern' => 'Geheim: betaalt traag' ), array( 'id' => $klant_id ) );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/portaal/gegevens' )->get_status() );
		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/portaal/gegevens' )->get_status() );

		wp_set_current_user( $hoofd->ID );
		$res = $this->rest( 'GET', '/portaal/gegevens' );
		$this->assertSame( 200, $res->get_status() );
		$json = wp_json_encode( $res->get_data() );
		$this->assertStringNotContainsString( 'Geheim', $json );
		$this->assertStringNotContainsString( 'reactie', strtolower( (string) wp_json_encode( $res->get_data()['contract'] ) ) );
		$this->assertSame( 'Onderhoud Plus', $res->get_data()['contract']['naam'] );
		$this->assertNull( $res->get_data()['contract']['uren'], 'Uren alleen als de klant ze mag zien.' );

		$wpdb->update( Schema::tabel( 'klanten' ), array( 'uren_zichtbaar' => 1 ), array( 'id' => $klant_id ) );
		$uren = Gegevens::voor( $hoofd )['contract']['uren'];
		$this->assertSame( '0:00 / 3:00', $uren['gebruikt'] );
		$this->assertStringStartsWith( 'Nog 3:00 uur deze maand · vernieuwt op 1 ', $uren['tekst'] );
	}

	public function test_naam_en_bedrijfsgegevens(): void {
		list( $klant_id, $hoofd, $coll ) = $this->bedrijf();

		wp_set_current_user( $coll->ID );
		$this->assertSame( 200, $this->rest( 'PATCH', '/portaal/gegevens', array( 'voornaam' => 'Peter', 'achternaam' => 'Jansen' ) )->get_status() );
		$this->assertSame( 'Peter Jansen', get_userdata( $coll->ID )->display_name );
		$this->assertSame( 403, $this->rest( 'PATCH', '/portaal/gegevens', array( 'kvk' => '12345678' ) )->get_status(), 'Een collega wijzigt geen bedrijfsgegevens.' );

		wp_set_current_user( $hoofd->ID );
		$fout = $this->rest( 'PATCH', '/portaal/gegevens', array( 'voornaam' => '', 'kvk' => '123', 'btw' => 'abc', 'factuur_email' => 'geen' ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertEqualsCanonicalizing( array( 'voornaam', 'kvk', 'btw', 'factuur_email' ), array_keys( (array) $fout->get_data()['velden'] ) );

		$res = $this->rest( 'PATCH', '/portaal/gegevens', array( 'kvk' => '1234 5678', 'btw' => 'nl123456789b01', 'factuur_email' => 'Administratie@Bakkerij-A.example' ) );
		$this->assertSame( 200, $res->get_status() );
		$b = KlantRepository::vind( $klant_id );
		$this->assertSame( array( '12345678', 'NL123456789B01', 'administratie@bakkerij-a.example' ), array( $b->kvk, $b->btw, $b->factuur_email ) );
	}

	public function test_meldingen_uitzetten(): void {
		list( $klant_id, $hoofd, $coll ) = $this->bedrijf();
		wp_set_current_user( $coll->ID );
		$this->assertSame( 200, $this->rest( 'PATCH', '/portaal/meldingen', array( 'reactie' => false ) )->get_status() );
		$this->assertFalse( Gegevens::wil( $coll->ID, 'reactie' ) );
		$this->assertTrue( Gegevens::wil( $coll->ID, 'status' ) );

		$this->vang_mail();
		$kaart = $this->ticket( $klant_id );
		KlantMail::reactie( $kaart, $this->gebruiker( Roles::MEDEWERKER ), 'We kijken ernaar.', 0 );
		$this->assertSame( array( $hoofd->user_email ), array_column( $this->mails, 'to' ), 'De collega met reactiemails uit krijgt geen E2.' );
	}

	public function test_collegas_uitnodigen_en_weghalen(): void {
		list( $klant_id, $hoofd, $coll ) = $this->bedrijf();
		$ander = $this->klant( 'Zeilschool B' );
		$this->vang_mail();

		wp_set_current_user( $coll->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/portaal/collegas', array( 'email' => 'lisa@bakkerij-a.example' ) )->get_status() );

		wp_set_current_user( $hoofd->ID );
		$res = $this->rest( 'POST', '/portaal/collegas', array( 'email' => 'lisa@bakkerij-a.example' ) );
		$this->assertSame( 201, $res->get_status() );
		$lisa = get_user_by( 'email', 'lisa@bakkerij-a.example' );
		$this->assertSame( $klant_id, (int) KlantRepository::voor_gebruiker( $lisa->ID )->id );
		$rij = current( array_filter( $res->get_data()['personen'], static fn( $p ) => $p['id'] === $lisa->ID ) );
		$this->assertTrue( (bool) $rij['uitgenodigd'] );
		$this->assertTrue( $rij['beheren'] );
		$this->assertCount( 1, $this->mails );
		$this->assertStringContainsString( 'Welkom bij het portaal', $this->mails[0]['message'] );

		$this->assertSame( 400, $this->rest( 'POST', '/portaal/collegas', array( 'email' => $ander['user']->user_email ) )->get_status(), 'Geen contact van een andere klant.' );
		$this->assertSame( 400, $this->rest( 'POST', '/portaal/collegas', array( 'email' => 'geen-adres' ) )->get_status() );

		// Weghalen: niet jezelf, niet iemand van een andere klant; wel een collega.
		$this->assertSame( 404, $this->rest( 'DELETE', '/portaal/collegas/' . $hoofd->ID )->get_status() );
		$this->assertSame( 404, $this->rest( 'DELETE', '/portaal/collegas/' . $ander['user']->ID )->get_status() );
		$this->assertSame( 200, $this->rest( 'DELETE', '/portaal/collegas/' . $lisa->ID )->get_status() );
		$this->assertNull( KlantRepository::voor_gebruiker( $lisa->ID ) );
		$this->assertFalse( Roles::is_klant( get_userdata( $lisa->ID ) ) );

		wp_set_current_user( $coll->ID );
		$this->assertSame( 403, $this->rest( 'DELETE', '/portaal/collegas/' . $hoofd->ID )->get_status() );
	}

	public function test_maximaal_uitnodigingen_per_dag(): void {
		list( , $hoofd ) = $this->bedrijf();
		wp_set_current_user( $hoofd->ID );
		$this->vang_mail();
		for ( $i = 0; $i < Gegevens::UITNODIGINGEN_PER_DAG; $i++ ) {
			$this->assertSame( 201, $this->rest( 'POST', '/portaal/collegas', array( 'email' => "c$i@bakkerij-a.example" ) )->get_status() );
		}
		$this->assertSame( 429, $this->rest( 'POST', '/portaal/collegas', array( 'email' => 'nog1@bakkerij-a.example' ) )->get_status() );
		delete_transient( 'mrw_collegas_' . $hoofd->ID );
	}
}
