<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Gesprek;

/** K5: ticket bekijken, reageren en sluiten. */
final class GesprekTest extends TestCase {

	private function zet_kolom( object $kaart, string $kolom ): object {
		Gesprek::verplaats( $kaart, $kolom, 0, 'test' );
		return KaartRepository::vind( (int) $kaart->id );
	}

	private function bijlage_op( int $kaart_id, ?int $bericht_id, string $zichtbaarheid = 'klant' ): int {
		global $wpdb;
		$wpdb->insert(
			Schema::tabel( 'bijlagen' ),
			array(
				'kaart_id'               => $kaart_id,
				'bericht_id'             => $bericht_id,
				'geupload_door'          => 1,
				'bestandsnaam_origineel' => 'geheim-' . wp_generate_password( 4, false ) . '.png',
				'opslag_pad'             => '2026/12/x.png',
				'mime'                   => 'image/png',
				'bytes'                  => 10,
				'sha256'                 => str_repeat( 'a', 64 ),
				'zichtbaarheid'          => $zichtbaarheid,
				'aangemaakt_op'          => current_time( 'mysql', true ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	public function test_klant_ziet_eigen_ticket_maar_niet_dat_van_een_ander(): void {
		$a = $this->klant( 'Bakkerij A' );
		$b = $this->klant( 'Garage B' );
		$k = $this->ticket( $a['klant_id'], 'Bestellingen komen niet binnen' );

		wp_set_current_user( $a['user']->ID );
		$res = $this->rest( 'GET', '/tickets/' . $k->nummer );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$data = $res->get_data();
		$this->assertSame( $k->nummer, $data['nummer'] );
		$this->assertSame( 'Ontvangen', $data['status']['label'] );
		$this->assertSame( array( 'nu', 'later', 'later', 'later' ), array_column( $data['stappen'], 'stand' ) );

		wp_set_current_user( $b['user']->ID );
		$this->assertSame( 404, $this->rest( 'GET', '/tickets/' . $k->nummer )->get_status() );
		$this->assertSame( 404, $this->rest( 'POST', '/tickets/' . $k->nummer . '/berichten', array( 'tekst' => 'hoi' ) )->get_status() );
		$this->assertSame( 404, $this->rest( 'POST', '/tickets/' . $k->nummer . '/sluiten' )->get_status() );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/tickets/' . $k->nummer )->get_status() );
	}

	public function test_interne_berichten_en_hun_bijlagen_blijven_verborgen(): void {
		$a     = $this->klant( 'Bakkerij A' );
		$team  = $this->gebruiker( Roles::MEDEWERKER );
		$k     = $this->ticket( $a['klant_id'] );
		$intern = BerichtRepository::maak( (int) $k->id, $team->ID, '<p>Interne notitie: klant is lastig</p>', 'intern' );
		$extern = BerichtRepository::maak( (int) $k->id, $team->ID, '<p>We kijken ernaar.</p>', 'klant' );
		$geheim = $this->bijlage_op( (int) $k->id, $intern );
		$open   = $this->bijlage_op( (int) $k->id, $extern );

		wp_set_current_user( $a['user']->ID );
		$data = $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data();
		$json = wp_json_encode( $data );
		$this->assertStringNotContainsString( 'Interne notitie', $json );
		$this->assertStringContainsString( 'We kijken ernaar.', $json );

		$ids = array();
		foreach ( $data['gesprek'] as $g ) {
			foreach ( $g['bijlagen'] ?? array() as $bl ) {
				$ids[] = $bl['id'];
			}
		}
		$this->assertContains( $open, $ids );
		$this->assertNotContains( $geheim, $ids );
		$this->assertSame( 404, $this->rest( 'GET', '/bijlagen/' . $geheim )->get_status(), 'Bijlage aan een intern bericht is ook direct niet op te vragen.' );

		foreach ( array( 'prioriteit', 'klant_urgentie', 'geschat', 'tijd', 'toegewezen', 'labels', 'interne' ) as $verboden ) {
			$this->assertArrayNotHasKey( $verboden, $data );
		}
	}

	public function test_reactie_op_wachtend_ticket_gaat_terug_naar_ingepland_en_mailt_het_team(): void {
		$this->vang_mail();
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->zet_kolom( $this->ticket( $a['klant_id'] ), 'wacht_op_klant' );
		$this->assertNotNull( $k->wacht_op_klant_sinds );

		wp_set_current_user( $a['user']->ID );
		$res = $this->rest( 'POST', '/tickets/' . $k->nummer . '/berichten', array( 'tekst' => "Hier is de inlog.\nZie https://voorbeeld.test" ) );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );

		$k = KaartRepository::vind( (int) $k->id );
		$this->assertSame( $this->kolom( 'support', 'ingepland' )['kolom_id'], (int) $k->kolom_id );
		$this->assertNull( $k->wacht_op_klant_sinds );

		$bericht = BerichtRepository::vind_voor( $a['user'], (int) $res->get_data()['id'] );
		$this->assertSame( 'klant', $bericht->zichtbaarheid );
		$this->assertStringContainsString( 'rel="nofollow noopener"', $bericht->inhoud );

		$team = array_values( array_filter( $this->mails, static fn( $m ) => str_starts_with( $m['subject'], 'Reactie op ' . $k->nummer ) ) );
		$this->assertNotEmpty( $team, 'Elk teamlid (of de toegewezen medewerker) krijgt één mail.' );
		$this->assertSame( count( $team ), count( array_unique( array_column( $team, 'to' ) ) ) );
		$this->assertStringContainsString( 'Hier is de inlog.', $team[0]['message'] );
	}

	public function test_reactie_op_opgelost_ticket_heropent_het(): void {
		$this->vang_mail();
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->zet_kolom( $this->ticket( $a['klant_id'] ), 'opgelost' );
		$this->assertNotNull( $k->gesloten_op );

		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 201, $this->rest( 'POST', '/tickets/' . $k->nummer . '/berichten', array( 'tekst' => 'Het gebeurt weer.' ) )->get_status() );
		$k = KaartRepository::vind( (int) $k->id );
		$this->assertSame( $this->kolom( 'support', 'ingepland' )['kolom_id'], (int) $k->kolom_id );
		$this->assertNull( $k->gesloten_op );
		$this->assertNotEmpty( $this->mails );
	}

	public function test_lege_reactie_wordt_geweigerd(): void {
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->ticket( $a['klant_id'] );
		wp_set_current_user( $a['user']->ID );
		$res = $this->rest( 'POST', '/tickets/' . $k->nummer . '/berichten', array( 'tekst' => "   \n " ) );
		$this->assertSame( 400, $res->get_status() );
		$this->assertArrayHasKey( 'tekst', (array) $res->get_data()['velden'] );
	}

	public function test_alleen_eigen_concept_bijlagen_worden_gekoppeld(): void {
		$a = $this->klant( 'Bakkerij A' );
		$b = $this->klant( 'Garage B' );
		$k = $this->ticket( $a['klant_id'] );

		wp_set_current_user( $b['user']->ID );
		$vreemd = $this->upload( 'van-b.png', $this->png() )->get_data()['id'];

		wp_set_current_user( $a['user']->ID );
		$eigen = $this->upload( 'van-a.png', $this->png() )->get_data()['id'];
		$res   = $this->rest( 'POST', '/tickets/' . $k->nummer . '/berichten', array( 'tekst' => '', 'bijlagen' => array( $eigen, $vreemd ) ) );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );

		global $wpdb;
		$rij = static fn( $id ) => $wpdb->get_row( $wpdb->prepare( 'SELECT kaart_id, bericht_id FROM ' . Schema::tabel( 'bijlagen' ) . ' WHERE id = %d', $id ) );
		$this->assertSame( (int) $k->id, (int) $rij( $eigen )->kaart_id );
		$this->assertSame( (int) $res->get_data()['id'], (int) $rij( $eigen )->bericht_id );
		$this->assertNull( $rij( $vreemd )->kaart_id, 'Andermans concept blijft los.' );

		$data = $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data();
		$this->assertSame( array( 'van-a.png' ), array_column( $data['bestanden'], 'naam' ) );
	}

	public function test_klant_sluit_ticket_en_kan_niet_twee_keer_sluiten(): void {
		$this->vang_mail();
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->zet_kolom( $this->ticket( $a['klant_id'] ), 'bezig' );

		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 200, $this->rest( 'POST', '/tickets/' . $k->nummer . '/sluiten' )->get_status() );
		$k = KaartRepository::vind( (int) $k->id );
		$this->assertSame( $this->kolom( 'support', 'opgelost' )['kolom_id'], (int) $k->kolom_id );
		$this->assertNotNull( $k->gesloten_op );
		$this->assertNotEmpty( $this->mails );

		$res = $this->rest( 'POST', '/tickets/' . $k->nummer . '/sluiten' );
		$this->assertSame( 409, $res->get_status() );

		$data = $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data();
		$this->assertFalse( $data['open'] );
		$this->assertSame( array( 'gedaan', 'gedaan', 'gedaan', 'gedaan' ), array_column( $data['stappen'], 'stand' ) );
		$this->assertSame( 'klaar', $data['band']['soort'] );
	}

	public function test_wacht_op_klant_toont_wacht_band_zonder_tijdsbelofte(): void {
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->zet_kolom( $this->ticket( $a['klant_id'] ), 'wacht_op_klant' );
		wp_set_current_user( $a['user']->ID );
		$data = $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data();
		$this->assertTrue( $data['wacht_op_jou'] );
		$this->assertSame( 'wacht', $data['band']['soort'] );
		$this->assertSame( 'nu', $data['stappen'][2]['stand'] );
		foreach ( array( 'vandaag', 'binnen', 'uur' ) as $belofte ) {
			$this->assertStringNotContainsStringIgnoringCase( $belofte, $data['band']['tekst'] );
		}
	}
}
