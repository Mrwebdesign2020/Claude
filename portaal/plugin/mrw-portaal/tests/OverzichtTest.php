<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\KaartRepository;

final class OverzichtTest extends TestCase {

	/** Sleutels die nooit in een klantantwoord mogen staan (BOUWPLAN.md §4). */
	private const VERBODEN = array( 'prioriteit', 'ai_prioriteit', 'ai_toelichting', 'reactietijd_uren', 'klant_urgentie', 'notities_intern', 'uren_per_maand', 'minuten', 'zichtbaarheid', 'inhoud' );

	public function test_klant_ziet_eigen_open_tickets_en_wacht_op_jou_apart(): void {
		$a = $this->klant( 'Bakkerij A' );
		$b = $this->klant( 'Garage B' );
		global $wpdb;
		$t1 = $this->ticket( $a['klant_id'], 'Bestellingen' );
		$t2 = $this->ticket( $a['klant_id'], 'Openingstijden' );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'kolom_id' => $this->kolom( 'support', 'wacht_op_klant' )['kolom_id'], 'wacht_op_klant_sinds' => gmdate( 'Y-m-d H:i:s' ), 'prioriteit' => 'P1' ), array( 'id' => $t2->id ) );
		$dicht = $this->ticket( $a['klant_id'], 'Opgelost' );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'kolom_id' => $this->kolom( 'support', 'opgelost' )['kolom_id'], 'gesloten_op' => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => $dicht->id ) );
		$this->ticket( $b['klant_id'], 'Van B' );
		BerichtRepository::maak( (int) $t1->id, 1, '<p>Geheim intern</p>', 'intern' );

		wp_set_current_user( $a['user']->ID );
		$res = $this->rest( 'GET', '/portaal/overzicht' );
		$this->assertSame( 200, $res->get_status() );
		$data = $res->get_data();

		$this->assertSame( array( $t1->nummer ), array_column( $data['open'], 'nummer' ) );
		$this->assertSame( array( $t2->nummer ), array_column( $data['wacht_op_jou'], 'nummer' ) );
		$this->assertSame( 'Ontvangen', $data['open'][0]['status']['label'] );
		$this->assertSame( 'Bakkerij A', $data['klant']['naam'] );

		$json = wp_json_encode( $data );
		$this->assertStringNotContainsString( 'Geheim intern', $json );
		$this->assertStringNotContainsString( 'Van B', $json );
		$this->assertGeenVerbodenSleutels( $data );
	}

	public function test_projectfase_alleen_als_zichtbaar(): void {
		$a     = $this->klant( 'Bakkerij A' );
		$kolom = $this->kolom( 'projecten', 'design' );
		KaartRepository::maak( array_merge( $kolom, array( 'type' => 'project', 'klant_id' => $a['klant_id'], 'titel' => 'Verborgen project' ) ) );
		KaartRepository::maak( array_merge( $kolom, array( 'type' => 'project', 'klant_id' => $a['klant_id'], 'titel' => 'Webshop', 'zichtbaar_voor_klant' => 1, 'uren_begroot' => 40, 'velden' => array( 'volgende_stap' => 'Intakegesprek' ) ) ) );
		wp_set_current_user( $a['user']->ID );
		$data = $this->rest( 'GET', '/portaal/overzicht' )->get_data();
		$this->assertCount( 1, $data['projecten'] );
		$project = $data['projecten'][0];
		$this->assertSame( 'Webshop', $project['titel'] );
		$this->assertSame( array( 'gedaan', 'nu', 'later', 'later', 'later' ), array_column( $project['fasen'], 'stand' ) );
		$this->assertSame( 'Intakegesprek', $project['volgende_stap'] );
		$this->assertGeenVerbodenSleutels( $data );
		$this->assertStringNotContainsString( 'uren_begroot', wp_json_encode( $data ) );
	}

	public function test_alleen_voor_klanten(): void {
		$this->assertSame( 401, $this->rest( 'GET', '/portaal/overzicht' )->get_status() );
		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/portaal/overzicht' )->get_status() );
	}

	private function assertGeenVerbodenSleutels( array $data ): void {
		array_walk_recursive(
			$data,
			function ( $waarde, $sleutel ) {
				$this->assertNotContains( $sleutel, self::VERBODEN, "Sleutel $sleutel hoort niet in een klantantwoord." );
				$this->assertFalse( is_string( $sleutel ) && str_starts_with( $sleutel, 'ai_' ) );
			}
		);
		foreach ( $data as $sleutel => $waarde ) {
			$this->assertNotContains( $sleutel, self::VERBODEN );
			if ( is_array( $waarde ) ) {
				$this->assertGeenVerbodenSleutels( $waarde );
			}
		}
	}
}
