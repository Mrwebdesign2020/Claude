<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Services\Timer;
use MrwPortaal\Services\Uren;

/** 1D: timer (topbalk, T10) en uren (T7). */
final class TijdTest extends TestCase {

	private function contract( int $klant_id, float $uren ): void {
		global $wpdb;
		$wpdb->insert( Schema::tabel( 'contracten' ), array( 'klant_id' => $klant_id, 'naam' => 'Onderhoud', 'uren_per_maand' => $uren, 'start_op' => '2020-01-01' ) );
	}

	/** Zet de start van de lopende timer terug in de tijd. */
	private function terug( int $user_id, int $minuten ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . Schema::tabel( 'tijdregels' ) . ' SET start_op = %s WHERE loopt_user_id = %d', gmdate( 'Y-m-d H:i:s', time() - $minuten * 60 ), $user_id ) );
	}

	public function test_klant_en_uitgelogd_kunnen_niet_bij_de_timer(): void {
		$a = $this->klant( 'Bakkerij A' );
		$k = $this->ticket( $a['klant_id'] );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/timer' )->get_status() );
		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/timer/start', array( 'kaart' => $k->nummer ) )->get_status() );
		$this->assertSame( 403, $this->rest( 'GET', '/tijdregels' )->get_status() );
	}

	public function test_starten_stoppen_met_omschrijving_en_verplaatsen(): void {
		$this->vang_mail();
		$a    = $this->klant( 'Bakkerij A' );
		$k    = $this->ticket( $a['klant_id'], 'Bestellingen' );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $team->ID );

		$res = $this->rest( 'POST', '/timer/start', array( 'kaart' => $k->nummer ) );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$this->assertSame( $k->nummer, $res->get_data()['timer']['nummer'] );
		// Nog een keer op dezelfde kaart: gewoon de lopende timer terug.
		$this->assertSame( 200, $this->rest( 'POST', '/timer/start', array( 'kaart' => $k->nummer ) )->get_status() );
		$this->assertSame( $k->nummer, $this->rest( 'GET', '/timer' )->get_data()['timer']['nummer'] );

		$this->terug( $team->ID, 42 );
		$leeg = $this->rest( 'POST', '/timer/stop', array( 'omschrijving' => '  ' ) );
		$this->assertSame( 400, $leeg->get_status() );
		$this->assertArrayHasKey( 'omschrijving', (array) $leeg->get_data()['velden'] );

		$res = $this->rest( 'POST', '/timer/stop', array( 'omschrijving' => 'Webhook opnieuw gekoppeld', 'kolom' => 'opgelost' ) );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$this->assertSame( 42, $res->get_data()['minuten'] );
		$this->assertTrue( $res->get_data()['factureerbaar'], 'Zonder contract is tijd factureerbaar.' );
		$this->assertNull( $this->rest( 'GET', '/timer' )->get_data()['timer'] );

		$kaart = $this->rest( 'GET', '/kaarten/' . $k->nummer )->get_data();
		$this->assertSame( 'opgelost', $kaart['status']['sleutel'] );
		$this->assertSame( '0:42', $kaart['totaal'] );
		$this->assertSame( 'Webhook opnieuw gekoppeld', $kaart['tijd'][0]['omschrijving'] );
		$this->assertStringContainsString( 'schreef 0:42 tijd', wp_json_encode( $kaart['logboek'] ) );
		$this->assertSame( 404, $this->rest( 'POST', '/timer/stop', array( 'omschrijving' => 'x' ) )->get_status() );

		// De klant ziet geen uren.
		wp_set_current_user( $a['user']->ID );
		$this->assertStringNotContainsString( 'Webhook opnieuw', wp_json_encode( $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data() ) );
	}

	public function test_twee_timers_tegelijk_kan_niet(): void {
		$a    = $this->klant( 'Bakkerij A' );
		$k1   = $this->ticket( $a['klant_id'], 'Een' );
		$k2   = $this->ticket( $a['klant_id'], 'Twee' );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $team->ID );
		$this->rest( 'POST', '/timer/start', array( 'kaart' => $k1->nummer ) );

		$res = $this->rest( 'POST', '/timer/start', array( 'kaart' => $k2->nummer ) );
		$this->assertSame( 409, $res->get_status() );
		$this->assertSame( 'mrw_timer_loopt', $res->get_data()['code'] );

		// Ook rechtstreeks in de database houdt de unieke index een tweede lopende timer tegen.
		global $wpdb;
		$wpdb->suppress_errors( true );
		$ok = $wpdb->insert( Schema::tabel( 'tijdregels' ), array( 'kaart_id' => $k2->id, 'user_id' => $team->ID, 'loopt_user_id' => $team->ID, 'start_op' => current_time( 'mysql', true ) ) );
		$wpdb->suppress_errors( false );
		$this->assertFalse( (bool) $ok );
	}

	public function test_factureerbaar_volgt_het_contracttegoed(): void {
		$a = $this->klant( 'Bakkerij A' );
		$this->contract( $a['klant_id'], 1 );
		$k    = $this->ticket( $a['klant_id'] );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $team->ID );

		$this->rest( 'POST', '/timer/start', array( 'kaart' => $k->nummer ) );
		$this->terug( $team->ID, 40 );
		$timer = $this->rest( 'GET', '/timer' )->get_data()['timer'];
		$this->assertFalse( $timer['voorstel']['factureerbaar'] );
		$this->assertSame( 'binnen contracttegoed (0:40 / 1:00 gebruikt)', $timer['voorstel']['uitleg'] );
		$this->assertFalse( $this->rest( 'POST', '/timer/stop', array( 'omschrijving' => 'Eerste deel' ) )->get_data()['factureerbaar'] );

		$this->rest( 'POST', '/timer/start', array( 'kaart' => $k->nummer ) );
		$this->terug( $team->ID, 30 );
		$this->assertStringContainsString( 'valt buiten contracttegoed (1:10 / 1:00', $this->rest( 'GET', '/timer' )->get_data()['timer']['voorstel']['uitleg'] );
		$this->assertTrue( $this->rest( 'POST', '/timer/stop', array( 'omschrijving' => 'Tweede deel' ) )->get_data()['factureerbaar'] );
		// Zelf kiezen gaat voor.
		$this->rest( 'POST', '/timer/start', array( 'kaart' => $k->nummer ) );
		$this->terug( $team->ID, 5 );
		$this->assertFalse( $this->rest( 'POST', '/timer/stop', array( 'omschrijving' => 'Kleine fix', 'factureerbaar' => false, 'minuten' => 3 ) )->get_data()['factureerbaar'] );
	}

	public function test_handmatig_schrijven_corrigeren_en_week(): void {
		$a    = $this->klant( 'Bakkerij A' );
		$k    = $this->ticket( $a['klant_id'], 'Contactformulier' );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		$ander = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $team->ID );
		$ma = Uren::maandag()->format( 'Y-m-d' );

		$fout = $this->rest( 'POST', '/tijdregels', array( 'kaart' => 'T-9999', 'datum' => $ma, 'van' => '08:30', 'tot' => '08:00', 'omschrijving' => '' ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertEqualsCanonicalizing( array( 'kaart', 'tot', 'omschrijving' ), array_keys( (array) $fout->get_data()['velden'] ) );

		$res = $this->rest( 'POST', '/tijdregels', array( 'kaart' => $k->nummer, 'datum' => $ma, 'van' => '08:30', 'tot' => '09:10', 'omschrijving' => 'Ontvanger aangepast' ) );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$id = $res->get_data()['id'];
		$this->assertSame( 40, $res->get_data()['minuten'] );
		$this->assertSame( 201, $this->rest( 'POST', '/tijdregels', array( 'kaart' => $k->nummer, 'datum' => $ma, 'van' => '11:00', 'duur' => '1:30', 'omschrijving' => 'Homepage', 'factureerbaar' => false ) )->get_status() );

		$week = $this->rest( 'GET', '/tijdregels', array( 'week' => $ma, 'dag' => $ma ) )->get_data();
		$this->assertSame( '2:10', $week['totalen']['week'] );
		$this->assertSame( '0:40', $week['totalen']['factureerbaar'] );
		$this->assertSame( '1:30', $week['totalen']['contract'] );
		$this->assertCount( 2, $week['regels'] );
		$this->assertSame( array( '08:30', '09:10' ), array( $week['regels'][0]['van'], $week['regels'][0]['tot'] ) );
		$this->assertSame( 'Ma', substr( $week['dagen'][0]['label'], 0, 2 ) );

		// Corrigeren: alleen de duur, de rest blijft staan.
		$res = $this->rest( 'PATCH', '/tijdregels/' . $id, array( 'duur' => '0:50' ) );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$this->assertSame( 50, $res->get_data()['minuten'] );
		$this->assertSame( 200, $this->rest( 'PATCH', '/tijdregels/' . $id, array( 'factureerbaar' => false ) )->get_status() );
		$this->assertSame( '0:00', $this->rest( 'GET', '/tijdregels', array( 'week' => $ma ) )->get_data()['totalen']['factureerbaar'] );

		// Een collega kan er niet bij.
		wp_set_current_user( $ander->ID );
		$this->assertSame( 404, $this->rest( 'PATCH', '/tijdregels/' . $id, array( 'duur' => '9:00' ) )->get_status() );
		$this->assertSame( 404, $this->rest( 'DELETE', '/tijdregels/' . $id )->get_status() );
		$this->assertSame( '0:00', $this->rest( 'GET', '/tijdregels', array( 'week' => $ma ) )->get_data()['totalen']['week'] );

		// Gefactureerd = op slot (behalve voor een beheerder).
		global $wpdb;
		$wpdb->update( Schema::tabel( 'tijdregels' ), array( 'gefactureerd_op' => current_time( 'mysql', true ) ), array( 'id' => $id ) );
		wp_set_current_user( $team->ID );
		$this->assertSame( 403, $this->rest( 'PATCH', '/tijdregels/' . $id, array( 'duur' => '1:00' ) )->get_status() );
		$this->assertSame( 403, $this->rest( 'DELETE', '/tijdregels/' . $id )->get_status() );
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		wp_set_current_user( $beheer->ID );
		$this->assertSame( 204, $this->rest( 'DELETE', '/tijdregels/' . $id )->get_status() );
	}

	public function test_csv_zonder_formules_en_lopende_timer(): void {
		$a    = $this->klant( 'Bakkerij A' );
		$k    = $this->ticket( $a['klant_id'], '=HYPERLINK("x")' );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $team->ID );
		$ma = Uren::maandag()->format( 'Y-m-d' );
		$this->rest( 'POST', '/tijdregels', array( 'kaart' => $k->nummer, 'datum' => $ma, 'van' => '09:00', 'duur' => '1,5', 'omschrijving' => '@SUM(1)' ) );
		$this->rest( 'POST', '/timer/start', array( 'kaart' => $k->nummer ) );

		$csv    = Uren::csv( $team, $ma );
		$regels = array_values( array_filter( explode( "\n", trim( $csv ) ) ) );
		$this->assertCount( 2, $regels, 'Kop plus één regel; de lopende timer telt niet mee.' );
		$this->assertStringContainsString( "'=HYPERLINK", $regels[1] );
		$this->assertStringContainsString( "'@SUM(1)", $regels[1] );
		$this->assertStringContainsString( ';90;1,5;', $regels[1] );
	}

	public function test_lange_timer_geeft_een_mail(): void {
		$this->vang_mail();
		$a    = $this->klant( 'Bakkerij A' );
		$k    = $this->ticket( $a['klant_id'] );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $team->ID );
		$this->rest( 'POST', '/timer/start', array( 'kaart' => $k->nummer ) );
		Timer::controleer_lange();
		$this->assertSame( array(), $this->mails );

		$this->terug( $team->ID, 5 * 60 );
		Timer::controleer_lange();
		Timer::controleer_lange();
		$this->assertCount( 1, $this->mails, 'Eén keer, niet elk uur opnieuw.' );
		$this->assertSame( 'Loopt je timer nog terecht?', $this->mails[0]['subject'] );
		$this->assertSame( $team->user_email, $this->mails[0]['to'] );
	}
}
