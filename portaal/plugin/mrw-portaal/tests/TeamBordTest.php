<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Gesprek;

/** 1C: supportbord (T2), kaart geopend (T3), E2 en statusmails aan de klant. */
final class TeamBordTest extends TestCase {

	private function team(): \WP_User {
		return $this->gebruiker( Roles::MEDEWERKER );
	}

	private function nummers_in( array $bord, string $kolom ): array {
		foreach ( $bord['kolommen'] as $k ) {
			if ( $k['sleutel'] === $kolom ) {
				return array_column( $k['kaarten'], 'nummer' );
			}
		}
		return array();
	}

	public function test_alleen_het_team_ziet_het_bord_en_de_kaart(): void {
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->ticket( $a['klant_id'] );

		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/kaarten' )->get_status() );
		$this->assertSame( 403, $this->rest( 'GET', '/kaarten/' . $k->nummer )->get_status() );
		$this->assertSame( 403, $this->rest( 'POST', '/kaarten/' . $k->nummer . '/berichten', array( 'tekst' => 'x', 'zichtbaarheid' => 'klant' ) )->get_status() );
		$this->assertSame( 403, $this->rest( 'POST', '/kaarten/' . $k->nummer . '/verplaats', array( 'kolom' => 'opgelost' ) )->get_status() );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/kaarten' )->get_status() );

		wp_set_current_user( $this->team()->ID );
		$bord = $this->rest( 'GET', '/kaarten' );
		$this->assertSame( 200, $bord->get_status() );
		$this->assertContains( $k->nummer, $this->nummers_in( $bord->get_data(), 'nieuw' ) );
		$this->assertSame( 200, $this->rest( 'GET', '/kaarten/' . $k->nummer )->get_status() );
		$this->assertSame( 404, $this->rest( 'GET', '/kaarten/T-9999' )->get_status() );
	}

	public function test_slepen_tussen_buren_en_naar_andere_kolom(): void {
		$a = $this->klant( 'Bakkerij A' );
		$k1 = $this->ticket( $a['klant_id'], 'Een' );
		$k2 = $this->ticket( $a['klant_id'], 'Twee' );
		$k3 = $this->ticket( $a['klant_id'], 'Drie' );
		wp_set_current_user( $this->team()->ID );

		// Drie tussen een en twee zetten.
		$this->assertSame( 200, $this->rest( 'POST', '/kaarten/' . $k3->nummer . '/verplaats', array( 'kolom' => 'nieuw', 'voor' => $k1->nummer, 'na' => $k2->nummer ) )->get_status() );
		$bord = $this->rest( 'GET', '/kaarten' )->get_data();
		$volg = array_values( array_intersect( $this->nummers_in( $bord, 'nieuw' ), array( $k1->nummer, $k2->nummer, $k3->nummer ) ) );
		$this->assertSame( array( $k1->nummer, $k3->nummer, $k2->nummer ), $volg );

		// Twee naar Bezig, bovenaan.
		$this->rest( 'POST', '/kaarten/' . $k2->nummer . '/verplaats', array( 'kolom' => 'bezig' ) );
		$this->assertSame( $this->kolom( 'support', 'bezig' )['kolom_id'], (int) KaartRepository::vind( (int) $k2->id )->kolom_id );
		$this->assertSame( 400, $this->rest( 'POST', '/kaarten/' . $k2->nummer . '/verplaats', array( 'kolom' => 'bestaatniet' ) )->get_status() );
	}

	public function test_interne_notitie_blijft_intern_en_mailt_de_klant_niet(): void {
		$this->vang_mail();
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->ticket( $a['klant_id'] );
		wp_set_current_user( $this->team()->ID );

		$res = $this->rest( 'POST', '/kaarten/' . $k->nummer . '/berichten', array( 'tekst' => 'Klant is ongeduldig, eerst webhook checken' ) );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$this->assertSame( array(), array_filter( $this->mails, static fn( $m ) => $m['to'] === $a['user']->user_email ) );

		$team = $this->rest( 'GET', '/kaarten/' . $k->nummer )->get_data();
		$this->assertTrue( end( $team['gesprek'] )['intern'] );

		wp_set_current_user( $a['user']->ID );
		$this->assertStringNotContainsString( 'ongeduldig', wp_json_encode( $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data() ) );
	}

	public function test_bericht_naar_klant_mailt_e2_met_bijlage_en_klant_ziet_het(): void {
		$this->vang_mail();
		$a    = $this->klant( 'Bakkerij A' );
		$k    = $this->ticket( $a['klant_id'], 'Openingstijden' );
		$team = $this->team();
		wp_set_current_user( $team->ID );
		$bijlage = $this->upload( 'voorbeeld.png', $this->png() )->get_data()['id'];

		$res = $this->rest( 'POST', '/kaarten/' . $k->nummer . '/berichten', array( 'tekst' => 'Zijn jullie op 2e kerstdag open?', 'zichtbaarheid' => 'klant', 'bijlagen' => array( $bijlage ) ) );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );

		$e2 = array_values( array_filter( $this->mails, static fn( $m ) => $m['to'] === $a['user']->user_email ) );
		$this->assertCount( 1, $e2 );
		$this->assertStringContainsString( 'heeft gereageerd op je ticket ' . $k->nummer, $e2[0]['subject'] );
		$this->assertStringContainsString( '2e kerstdag', $e2[0]['message'] );
		$this->assertStringContainsString( 'voorbeeld.png', $e2[0]['message'] );
		$this->assertStringContainsString( 'Bekijk en reageer', $e2[0]['message'] );

		wp_set_current_user( $a['user']->ID );
		$klant = $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data();
		$this->assertStringContainsString( '2e kerstdag', wp_json_encode( $klant ) );
		$this->assertContains( 'voorbeeld.png', array_column( $klant['bestanden'], 'naam' ) );
	}

	public function test_bijlage_bij_interne_notitie_is_voor_de_klant_onzichtbaar(): void {
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->ticket( $a['klant_id'] );
		wp_set_current_user( $this->team()->ID );
		$bijlage = $this->upload( 'intern.png', $this->png() )->get_data()['id'];
		$this->rest( 'POST', '/kaarten/' . $k->nummer . '/berichten', array( 'tekst' => 'log', 'bijlagen' => array( $bijlage ) ) );

		global $wpdb;
		$this->assertSame( 'intern', $wpdb->get_var( $wpdb->prepare( 'SELECT zichtbaarheid FROM ' . Schema::tabel( 'bijlagen' ) . ' WHERE id = %d', $bijlage ) ) );
		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 404, $this->rest( 'GET', '/bijlagen/' . $bijlage )->get_status() );
		$this->assertNotContains( 'intern.png', array_column( $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data()['bestanden'], 'naam' ) );
	}

	public function test_statusmails_bij_wacht_en_opgelost_zonder_dubbele_mail_na_e2(): void {
		$this->vang_mail();
		$a = $this->klant( 'Bakkerij A' );
		$b = $this->ticket( $a['klant_id'], 'Zonder vraag' );
		$c = $this->ticket( $a['klant_id'], 'Met vraag' );
		wp_set_current_user( $this->team()->ID );
		$aan = static fn( $mails ) => array_values( array_filter( $mails, static fn( $m ) => $m['to'] === $a['user']->user_email ) );

		$this->rest( 'POST', '/kaarten/' . $b->nummer . '/verplaats', array( 'kolom' => 'wacht_op_klant' ) );
		$this->assertSame( array( "We hebben je antwoord nodig ({$b->nummer})" ), array_column( $aan( $this->mails ), 'subject' ) );

		$this->mails = array();
		$this->rest( 'POST', '/kaarten/' . $c->nummer . '/berichten', array( 'tekst' => 'Welke pagina bedoel je?', 'zichtbaarheid' => 'klant' ) );
		$this->rest( 'POST', '/kaarten/' . $c->nummer . '/verplaats', array( 'kolom' => 'wacht_op_klant' ) );
		$this->assertCount( 1, $aan( $this->mails ), 'Na een E2 geen tweede mail voor "Wacht op jou".' );

		$this->mails = array();
		$this->rest( 'POST', '/kaarten/' . $b->nummer . '/verplaats', array( 'kolom' => 'opgelost' ) );
		$this->assertSame( array( "Je ticket {$b->nummer} is opgelost" ), array_column( $aan( $this->mails ), 'subject' ) );
		$this->assertNotNull( KaartRepository::vind( (int) $b->id )->gesloten_op );

		$this->mails = array();
		$this->rest( 'POST', '/kaarten/' . $c->nummer . '/verplaats', array( 'kolom' => 'wacht_op_klant', 'voor' => null ) );
		$this->assertSame( array(), $aan( $this->mails ), 'Binnen dezelfde kolom: geen mail.' );
	}

	public function test_wijzigen_prioriteit_deadline_toegewezen_titel_met_logboek(): void {
		$a    = $this->klant( 'Bakkerij A' );
		$k    = $this->ticket( $a['klant_id'] );
		$team = $this->team();
		wp_set_current_user( $team->ID );

		$res = $this->rest( 'PATCH', '/kaarten/' . $k->nummer, array( 'prioriteit' => 'P1', 'deadline' => '2026-12-17', 'toegewezen' => array( $team->ID ), 'titel' => 'Nieuwe titel' ) );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$data = $res->get_data();
		$this->assertSame( 'P1', $data['prio']['code'] );
		$this->assertSame( '2026-12-17', $data['deadline']['datum'] );
		$this->assertSame( array( $team->ID ), array_column( $data['toegewezen'], 'id' ) );
		$this->assertSame( 'Nieuwe titel', $data['titel'] );
		$this->assertGreaterThanOrEqual( 4, count( $data['logboek'] ) );

		$this->assertSame( 400, $this->rest( 'PATCH', '/kaarten/' . $k->nummer, array( 'deadline' => '2026-02-31' ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'PATCH', '/kaarten/' . $k->nummer, array( 'toegewezen' => array( $a['user']->ID ) ) )->get_status(), 'Een klant kan niet toegewezen worden.' );

		// De klant ziet de prioriteit nooit, wel wie eraan werkt.
		Gesprek::verplaats( KaartRepository::vind( (int) $k->id ), 'bezig', 0 );
		wp_set_current_user( $a['user']->ID );
		$klant = $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data();
		$this->assertStringNotContainsString( 'P1', wp_json_encode( $klant ) );
		$this->assertStringContainsString( 'werken er nu aan', $klant['band']['tekst'] );
	}

	public function test_filters_op_het_bord(): void {
		$a    = $this->klant( 'Bakkerij A' );
		$team = $this->team();
		$k1   = $this->ticket( $a['klant_id'], 'Spoed' );
		$k2   = $this->ticket( $a['klant_id'], 'Later' );
		wp_set_current_user( $team->ID );
		$this->rest( 'PATCH', '/kaarten/' . $k1->nummer, array( 'prioriteit' => 'P1', 'toegewezen' => array( $team->ID ) ) );
		$this->rest( 'PATCH', '/kaarten/' . $k2->nummer, array( 'prioriteit' => 'P4' ) );

		$mijn = $this->rest( 'GET', '/kaarten', array( 'filter' => 'mijn' ) )->get_data();
		$this->assertSame( array( $k1->nummer ), $this->nummers_in( $mijn, 'nieuw' ) );
		$this->assertSame( 1, $mijn['aantallen']['mijn'] );
		$p12 = $this->nummers_in( $this->rest( 'GET', '/kaarten', array( 'filter' => 'p12' ) )->get_data(), 'nieuw' );
		$this->assertContains( $k1->nummer, $p12 );
		$this->assertNotContains( $k2->nummer, $p12 );
	}
}
