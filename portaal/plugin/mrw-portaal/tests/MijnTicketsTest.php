<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Gesprek;

/** K7: Mijn tickets. */
final class MijnTicketsTest extends TestCase {

	private function zet( object $kaart, string $kolom ): object {
		Gesprek::verplaats( $kaart, $kolom, 0, 'test' );
		return KaartRepository::vind( (int) $kaart->id );
	}

	private function lijst( array $params = array() ): array {
		$res = $this->rest( 'GET', '/portaal/tickets', $params );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		return $res->get_data();
	}

	public function test_filters_en_aantallen_alleen_eigen_tickets(): void {
		$a = $this->klant( 'Bakkerij A' );
		$b = $this->klant( 'Garage B' );
		$this->ticket( $a['klant_id'], 'Bestellingen komen niet binnen' );
		$this->zet( $this->ticket( $a['klant_id'], 'Openingstijden aanpassen' ), 'wacht_op_klant' );
		$this->zet( $this->ticket( $a['klant_id'], 'Logo vervangen' ), 'opgelost' );
		$this->ticket( $b['klant_id'], 'Van een ander' );

		wp_set_current_user( $a['user']->ID );
		$lopend = $this->lijst();
		$this->assertSame( array( 'lopend' => 2, 'wacht' => 1, 'afgerond' => 1 ), $lopend['aantallen'] );
		$this->assertSame( 'Openingstijden aanpassen', $lopend['tickets'][0]['titel'], 'Wat op de klant wacht staat bovenaan.' );
		$this->assertTrue( $lopend['tickets'][0]['wacht_op_jou'] );
		$this->assertSame( 'Wij wachten op jouw antwoord', $lopend['tickets'][0]['regel'] );
		$this->assertNotContains( 'Van een ander', array_column( $lopend['tickets'], 'titel' ) );

		$this->assertSame( array( 'Openingstijden aanpassen' ), array_column( $this->lijst( array( 'status' => 'wacht' ) )['tickets'], 'titel' ) );
		$afgerond = $this->lijst( array( 'status' => 'afgerond' ) )['tickets'];
		$this->assertSame( array( 'Logo vervangen' ), array_column( $afgerond, 'titel' ) );
		$this->assertStringStartsWith( 'Afgerond op ', $afgerond[0]['regel'] );

		$this->assertSame( 400, $this->rest( 'GET', '/portaal/tickets', array( 'status' => 'intern' ) )->get_status() );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/portaal/tickets' )->get_status() );
	}

	public function test_zoeken_op_titel_en_nummer_met_veilige_like(): void {
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->ticket( $a['klant_id'], 'Bestellingen komen niet binnen' );
		$this->ticket( $a['klant_id'], 'Foto 100% groter' );
		wp_set_current_user( $a['user']->ID );

		$this->assertSame( array( 'Bestellingen komen niet binnen' ), array_column( $this->lijst( array( 'q' => 'bestelling' ) )['tickets'], 'titel' ) );
		$this->assertSame( array( $k->nummer ), array_column( $this->lijst( array( 'q' => substr( $k->nummer, 2 ) ) )['tickets'], 'nummer' ) );
		$this->assertSame( array( 'Foto 100% groter' ), array_column( $this->lijst( array( 'q' => '100%' ) )['tickets'], 'titel' ), '% is letterlijk, geen joker.' );
		$this->assertSame( array(), $this->lijst( array( 'q' => "' OR 1=1 --" ) )['tickets'] );
		$this->assertSame( 0, $this->lijst( array( 'q' => 'bestaatniet' ) )['aantallen']['lopend'] );
	}

	public function test_nieuwe_reactie_tot_de_klant_het_ticket_opent(): void {
		$a    = $this->klant( 'Bakkerij A' );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		$k    = $this->ticket( $a['klant_id'] );
		wp_set_current_user( $a['user']->ID );
		$this->assertFalse( $this->lijst()['tickets'][0]['nieuwe_reactie'] );

		BerichtRepository::maak( (int) $k->id, $team->ID, '<p>Intern</p>', 'intern' );
		$this->assertFalse( $this->lijst()['tickets'][0]['nieuwe_reactie'], 'Een intern bericht telt niet.' );

		global $wpdb;
		$id = BerichtRepository::maak( (int) $k->id, $team->ID, '<p>Kun je een screenshot sturen?</p>', 'klant' );
		$wpdb->update( Schema::tabel( 'berichten' ), array( 'aangemaakt_op' => gmdate( 'Y-m-d H:i:s', time() - 5 ) ), array( 'id' => $id ) );
		$this->assertTrue( $this->lijst()['tickets'][0]['nieuwe_reactie'] );

		$this->rest( 'GET', '/tickets/' . $k->nummer );
		$this->assertFalse( $this->lijst()['tickets'][0]['nieuwe_reactie'], 'Na openen is de reactie gezien.' );

		$this->rest( 'POST', '/tickets/' . $k->nummer . '/berichten', array( 'tekst' => 'Mijn eigen reactie' ) );
		$this->assertFalse( $this->lijst()['tickets'][0]['nieuwe_reactie'], 'Een eigen reactie is nooit nieuw.' );
	}

	public function test_lijst_bevat_geen_interne_velden(): void {
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->ticket( $a['klant_id'] );
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'prioriteit' => 'P1', 'ai_toelichting' => 'geheim-ai', 'uren_begroot' => 3 ), array( 'id' => $k->id ) );
		wp_set_current_user( $a['user']->ID );
		$data = $this->lijst();
		$json = wp_json_encode( $data );
		foreach ( array( 'prioriteit', 'P1', 'geheim-ai', 'uren', 'ai_' ) as $verboden ) {
			$this->assertStringNotContainsString( $verboden, $json );
		}
		$this->assertSame( array( 'nummer', 'titel', 'type', 'icoon', 'ingediend', 'status', 'regel', 'wacht_op_jou', 'bijgewerkt', 'nieuwe_reactie', 'url' ), array_keys( $data['tickets'][0] ) );
	}

	public function test_paginering(): void {
		$a = $this->klant( 'Bakkerij A' );
		for ( $i = 1; $i <= 27; $i++ ) {
			$this->ticket( $a['klant_id'], "Ticket $i" );
		}
		wp_set_current_user( $a['user']->ID );
		$een  = $this->lijst();
		$twee = $this->lijst( array( 'pagina' => 2 ) );
		$this->assertSame( 2, $een['paginas'] );
		$this->assertCount( 25, $een['tickets'] );
		$this->assertCount( 2, $twee['tickets'] );
		$this->assertSame( array(), array_intersect( array_column( $een['tickets'], 'nummer' ), array_column( $twee['tickets'], 'nummer' ) ) );
		$this->assertSame( 2, $this->lijst( array( 'pagina' => 99 ) )['pagina'], 'Te hoge pagina wordt de laatste.' );
	}
}
