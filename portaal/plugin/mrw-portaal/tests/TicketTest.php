<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;

final class TicketTest extends TestCase {

	private function storing( array $extra = array() ): array {
		return array_replace_recursive(
			array(
				'type'    => 'storing',
				'titel'   => 'Bestellingen komen niet binnen',
				'velden'  => array( 'pagina' => 'bakkerij.test/afrekenen', 'wat_gebeurt' => 'Geen bevestiging.', 'verwacht' => 'Wel een mail.', 'last' => 'alles_stil', 'apparaat' => 'alle' ),
				'context' => array( 'browser' => 'Testbrowser', 'scherm' => '1440x900' ),
			),
			$extra
		);
	}

	public function test_storing_indienen_maakt_ticket_in_nieuw_met_velden_en_mail(): void {
		$this->vang_mail();
		$a = $this->klant( 'Bakkerij A' );
		$this->website( $a['klant_id'], 'bakkerij-a.test' );
		wp_set_current_user( $a['user']->ID );

		$res = $this->rest( 'POST', '/tickets', $this->storing() );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$nummer = $res->get_data()['nummer'];
		$this->assertMatchesRegularExpression( '/^T-\d{4,}$/', $nummer );

		$kaart = KaartRepository::vind_nummer_voor( $a['user'], $nummer );
		$this->assertSame( $this->kolom( 'support', 'nieuw' )['kolom_id'], (int) $kaart->kolom_id );
		$this->assertSame( 'storing', $kaart->subtype );
		$this->assertSame( 'hoog', $kaart->klant_urgentie );
		$this->assertNull( $kaart->prioriteit, 'De klant zet nooit zelf de prioriteit.' );
		$this->assertNotNull( $kaart->website_id, 'Eén website: automatisch gekozen.' );
		$velden = json_decode( $kaart->velden, true );
		$this->assertSame( 'Testbrowser', $velden['context']['browser'] );

		$onderwerpen = array_column( $this->mails, 'subject' );
		$this->assertContains( "We hebben je melding ontvangen ($nummer)", $onderwerpen );
		$team = array_values( array_filter( $onderwerpen, static fn( $o ) => str_starts_with( $o, 'STORING' ) ) );
		$this->assertNotEmpty( $team, 'Alles ligt stil → opvallend onderwerp voor het team.' );
		$klantmail = $this->mails[ array_search( "We hebben je melding ontvangen ($nummer)", $onderwerpen, true ) ]['message'];
		$this->assertStringNotContainsStringIgnoringCase( 'binnen 4 uur', $klantmail );
		$this->assertStringNotContainsString( 'reactietijd', $klantmail );
	}

	public function test_verplichte_velden_per_type(): void {
		$a = $this->klant( 'Bakkerij A' );
		wp_set_current_user( $a['user']->ID );
		$res = $this->rest( 'POST', '/tickets', array( 'type' => 'storing', 'titel' => '', 'velden' => array( 'pagina' => 'x' ) ) );
		$this->assertSame( 400, $res->get_status() );
		$velden = (array) $res->get_data()['velden'];
		foreach ( array( 'wat_gebeurt', 'verwacht', 'last' ) as $veld ) {
			$this->assertArrayHasKey( $veld, $velden );
		}
		$this->assertArrayNotHasKey( 'pagina', $velden );

		$res = $this->rest( 'POST', '/tickets', array( 'type' => 'vraag', 'titel' => 'Hoe werkt X?', 'velden' => array( 'vraag' => 'Waar vind ik de factuur?' ) ) );
		$this->assertSame( 201, $res->get_status() );

		// Zonder titel (mobiel, K6): eerste zin van de omschrijving.
		$res   = $this->rest( 'POST', '/tickets', array( 'type' => 'vraag', 'velden' => array( 'vraag' => 'Waar vind ik de factuur van november? Ik kan hem niet vinden.' ) ) );
		$kaart = \MrwPortaal\Repositories\KaartRepository::vind_nummer_voor( $a['user'], $res->get_data()['nummer'] );
		$this->assertSame( 'Waar vind ik de factuur van november?', $kaart->titel );
	}

	public function test_ongeldige_keuze_en_type(): void {
		$a = $this->klant( 'Bakkerij A' );
		wp_set_current_user( $a['user']->ID );
		$res = $this->rest( 'POST', '/tickets', $this->storing( array( 'velden' => array( 'last' => 'spoed' ) ) ) );
		$this->assertSame( 400, $res->get_status() );
		$this->assertArrayHasKey( 'last', (array) $res->get_data()['velden'] );
		$this->assertSame( 400, $this->rest( 'POST', '/tickets', array( 'type' => 'hack' ) )->get_status() );
	}

	public function test_website_van_andere_klant_geweigerd(): void {
		$a = $this->klant( 'Bakkerij A' );
		$b = $this->klant( 'Garage B' );
		$this->website( $a['klant_id'], 'a.test' );
		$this->website( $a['klant_id'], 'a2.test' );
		$web_b = $this->website( $b['klant_id'], 'b.test' );
		wp_set_current_user( $a['user']->ID );

		$res = $this->rest( 'POST', '/tickets', $this->storing( array( 'website_id' => $web_b ) ) );
		$this->assertSame( 400, $res->get_status() );
		$this->assertArrayHasKey( 'website_id', (array) $res->get_data()['velden'] );

		$res = $this->rest( 'POST', '/tickets', $this->storing() );
		$this->assertSame( 400, $res->get_status(), 'Twee websites: kiezen is verplicht.' );
	}

	public function test_alleen_eigen_conceptbijlagen_worden_gekoppeld(): void {
		$a = $this->klant( 'Bakkerij A' );
		$b = $this->klant( 'Garage B' );
		wp_set_current_user( $b['user']->ID );
		$van_b = $this->upload( 'b.png', $this->png() )->get_data()['id'];
		wp_set_current_user( $a['user']->ID );
		$van_a = $this->upload( 'a.png', $this->png() )->get_data()['id'];

		$res = $this->rest( 'POST', '/tickets', $this->storing( array( 'bijlagen' => array( $van_a, $van_b ) ) ) );
		$this->assertSame( 201, $res->get_status() );
		global $wpdb;
		$kaart_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE nummer = %s', $res->get_data()['nummer'] ) );
		$this->assertSame( $kaart_id, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT kaart_id FROM ' . Schema::tabel( 'bijlagen' ) . ' WHERE id = %d', $van_a ) ) );
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( 'SELECT kaart_id FROM ' . Schema::tabel( 'bijlagen' ) . ' WHERE id = %d', $van_b ) ) );
	}

	public function test_team_en_bezoeker_kunnen_geen_klantticket_indienen(): void {
		$this->assertSame( 401, $this->rest( 'POST', '/tickets', $this->storing() )->get_status() );
		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/tickets', $this->storing() )->get_status() );
	}
}
