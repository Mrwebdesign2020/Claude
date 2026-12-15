<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Labels;
use MrwPortaal\Services\TeamKaart;

/** 0.18.0 — Labels: beheren (alleen beheer), op een kaart zetten (team), tonen, filteren, nooit voor de klant. */
final class LabelsTest extends TestCase {

	/** @return array<string,mixed> */
	private function label( string $naam, string $kleur = 'teal', string $bord = 'support' ): array {
		$res = $this->rest( 'POST', '/labels', array( 'bord' => $bord, 'naam' => $naam, 'kleur' => $kleur ) );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );
		return $res->get_data();
	}

	public function test_labels_beheren(): void {
		$mw     = $this->gebruiker( Roles::MEDEWERKER );
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$naam   = 'Woo' . wp_generate_password( 4, false, false );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/labels' )->get_status() );
		wp_set_current_user( $mw->ID );
		$this->assertSame( 200, $this->rest( 'GET', '/labels' )->get_status(), 'het team mag de labels lezen' );
		$this->assertSame( 403, $this->rest( 'POST', '/labels', array( 'naam' => $naam ) )->get_status() );

		wp_set_current_user( $beheer->ID );
		$l = $this->label( $naam, 'roest' );
		$this->assertSame( 'roest', $l['kleur'] );
		$this->assertContains( $naam, array_column( Labels::voor_bord( 'support' ), 'naam' ) );
		$this->assertNotContains( $naam, array_column( Labels::voor_bord( 'projecten' ), 'naam' ), 'labels horen bij één bord' );

		$dubbel = $this->rest( 'POST', '/labels', array( 'naam' => strtoupper( $naam ) ) );
		$this->assertSame( 400, $dubbel->get_status() );
		$this->assertArrayHasKey( 'naam', (array) $dubbel->get_data()['velden'] );
		$this->assertSame( 201, $this->rest( 'POST', '/labels', array( 'bord' => 'projecten', 'naam' => $naam ) )->get_status(), 'zelfde naam op een ander bord mag' );
		$this->assertSame( 400, $this->rest( 'POST', '/labels', array( 'naam' => '' ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', '/labels', array( 'naam' => str_repeat( 'x', 31 ) ) )->get_status() );
		$this->assertArrayHasKey( 'kleur', (array) $this->rest( 'POST', '/labels', array( 'naam' => 'Kleurfout', 'kleur' => 'paars' ) )->get_data()['velden'] );

		$w = $this->rest( 'PATCH', '/labels/' . $l['id'], array( 'naam' => $naam . ' 2', 'kleur' => 'lime' ) );
		$this->assertSame( 200, $w->get_status() );
		$this->assertSame( 'lime', $w->get_data()['kleur'] );
		$this->assertSame( 404, $this->rest( 'PATCH', '/labels/999999', array( 'naam' => 'x' ) )->get_status() );

		wp_set_current_user( $mw->ID );
		$this->assertSame( 403, $this->rest( 'DELETE', '/labels/' . $l['id'] )->get_status() );
		wp_set_current_user( $beheer->ID );
		$this->assertSame( 204, $this->rest( 'DELETE', '/labels/' . $l['id'] )->get_status() );
		$this->assertNotContains( $l['id'], array_column( Labels::voor_bord( 'support' ), 'id' ) );
	}

	public function test_labels_op_kaart_bord_en_filter(): void {
		global $wpdb;
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$mw     = $this->gebruiker( Roles::MEDEWERKER );
		$a      = $this->klant( 'Labelklant' );
		$t1     = $this->ticket( $a['klant_id'], 'Met label' );
		$t2     = $this->ticket( $a['klant_id'], 'Zonder label' );
		wp_set_current_user( $beheer->ID );
		$woo  = $this->label( 'Woo' . wp_generate_password( 4, false, false ), 'amber' );
		$host = $this->label( 'Hosting' . wp_generate_password( 4, false, false ) );
		$proj = $this->label( 'Ander bord' . wp_generate_password( 3, false, false ), 'teal', 'projecten' );

		wp_set_current_user( $mw->ID );
		$res = $this->rest( 'PUT', '/kaarten/' . $t1->nummer . '/labels', array( 'labels' => array( $woo['id'], $host['id'] ) ) );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$this->assertCount( 2, $res->get_data()['labels'] );
		$this->assertSame( 400, $this->rest( 'PUT', '/kaarten/' . $t1->nummer . '/labels', array( 'labels' => array( $proj['id'] ) ) )->get_status(), 'geen label van een ander bord' );
		$this->assertSame( 404, $this->rest( 'PUT', '/kaarten/T-99999/labels', array( 'labels' => array() ) )->get_status() );

		// Kaart, logboek en bord.
		$kaart = TeamKaart::voor( $mw, $t1->nummer );
		$this->assertEqualsCanonicalizing( array( $woo['id'], $host['id'] ), array_column( $kaart['labels'], 'id' ) );
		$this->assertContains( $woo['id'], array_column( $kaart['alle_labels'], 'id' ) );
		$this->assertNotContains( $proj['id'], array_column( $kaart['alle_labels'], 'id' ) );
		$this->assertStringStartsWith( 'zette de labels op ', end( $kaart['logboek'] )['wat'] ?: $kaart['logboek'][0]['wat'] );

		$bord   = Bord::voor( $mw, 'support' );
		$kaarten = array();
		foreach ( $bord['kolommen'] as $k ) {
			foreach ( $k['kaarten'] as $c ) {
				$kaarten[ $c['nummer'] ] = $c;
			}
		}
		$this->assertCount( 2, $kaarten[ $t1->nummer ]['labels'] );
		$this->assertSame( array(), $kaarten[ $t2->nummer ]['labels'] );
		$this->assertContains( $woo['id'], array_column( $bord['keuzes']['labels'], 'id' ) );

		$this->assertSame( array( 'label' => (string) $woo['id'] ), Bord::verfijning( array( 'label' => (string) $woo['id'] ) ) );
		$gefilterd = Bord::voor( $mw, 'support', 'alles', array( 'label' => (string) $woo['id'] ) );
		$nrs       = array();
		foreach ( $gefilterd['kolommen'] as $k ) {
			$nrs = array_merge( $nrs, array_column( $k['kaarten'], 'nummer' ) );
		}
		$this->assertSame( array( $t1->nummer ), $nrs );
		$this->assertStringStartsWith( 'Label: Woo', Bord::verfijn_label( $gefilterd, 'label', (string) $woo['id'] ) );
		$this->assertSame( 1, count( array_column( $this->rest( 'GET', '/kaarten', array( 'label' => $woo['id'] ) )->get_data()['lijst'], 'nummer' ) ) );

		// Het stempel verandert, dus collega's zien het.
		$voor = Bord::stempel( 'support' );
		$this->rest( 'PUT', '/kaarten/' . $t1->nummer . '/labels', array( 'labels' => array( $woo['id'] ) ) );
		$this->assertNotSame( $voor, Bord::stempel( 'support' ) );

		// Label verwijderen haalt het van de kaart.
		wp_set_current_user( $beheer->ID );
		$this->assertSame( 1, Labels::voor_bord( 'support' )[ array_search( $woo['id'], array_column( Labels::voor_bord( 'support' ), 'id' ), true ) ]['aantal'] );
		$this->rest( 'DELETE', '/labels/' . $woo['id'] );
		$this->assertSame( 0, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'kaart_labels' ) . ' WHERE label_id = %d', $woo['id'] ) ) );
	}

	public function test_klant_ziet_geen_labels(): void {
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$a      = $this->klant( 'Geheime labels' );
		$t      = $this->ticket( $a['klant_id'], 'Ticket met intern label' );
		wp_set_current_user( $beheer->ID );
		$l = $this->label( 'Lastige klant ' . wp_generate_password( 4, false, false ), 'roest' );
		$this->rest( 'PUT', '/kaarten/' . $t->nummer . '/labels', array( 'labels' => array( $l['id'] ) ) );

		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/labels' )->get_status() );
		$this->assertSame( 403, $this->rest( 'PUT', '/kaarten/' . $t->nummer . '/labels', array( 'labels' => array() ) )->get_status() );
		$ticket = $this->rest( 'GET', '/tickets/' . $t->nummer );
		$this->assertSame( 200, $ticket->get_status() );
		$this->assertStringNotContainsString( 'Lastige klant', wp_json_encode( $ticket->get_data() ) );
		$this->assertStringNotContainsString( 'Lastige klant', wp_json_encode( $this->rest( 'GET', '/tickets' )->get_data() ) );
	}
}
