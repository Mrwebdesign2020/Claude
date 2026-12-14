<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Klanten;
use MrwPortaal\Services\Rapportage;
use MrwPortaal\Services\Sjablonen;

/** Fase 3 (0.15.0) — T15 Checklist-sjablonen, K3 projectfase, T9 dossier-tabs, T8 per project en medewerker. */
final class FaseDrieTest extends TestCase {

	private function uren( int $kaart_id, int $user_id, int $minuten, bool $fact, string $start ): void {
		global $wpdb;
		$wpdb->insert( Schema::tabel( 'tijdregels' ), array( 'kaart_id' => $kaart_id, 'user_id' => $user_id, 'start_op' => $start, 'eind_op' => $start, 'minuten' => $minuten, 'factureerbaar' => $fact ? 1 : 0, 'bron' => 'handmatig' ) );
	}

	private function project( int $klant_id, array $extra = array() ): object {
		$id = KaartRepository::maak( array_merge( $this->kolom( 'projecten', 'bouw' ), array( 'type' => 'project', 'klant_id' => $klant_id, 'titel' => 'Webshop' ), $extra ) );
		return KaartRepository::vind( $id );
	}

	public function test_checklist_sjablonen_beheren(): void {
		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/instellingen/checklists' )->get_status() );
		$this->assertSame( 403, $this->rest( 'POST', '/instellingen/checklists', array( 'naam' => 'x', 'punten' => array( 'a' ) ) )->get_status() );

		wp_set_current_user( $this->gebruiker( Roles::BEHEERDER )->ID );
		$voor = count( $this->rest( 'GET', '/instellingen/checklists' )->get_data()['sjablonen'] );

		$fout = $this->rest( 'POST', '/instellingen/checklists', array( 'naam' => '', 'punten' => array( '  ', '' ) ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertEqualsCanonicalizing( array( 'naam', 'punten' ), array_keys( (array) $fout->get_data()['velden'] ) );
		$this->assertSame( 400, $this->rest( 'POST', '/instellingen/checklists', array( 'naam' => 'nieuwe WEBSITE', 'punten' => array( 'a' ) ) )->get_status(), 'Naam bestaat al.' );

		$res = $this->rest( 'POST', '/instellingen/checklists', array( 'naam' => 'Onderhoudsronde', 'punten' => "Updates\n\n<b>Back-up</b> testen\nFormulieren" ) );
		$this->assertSame( 201, $res->get_status() );
		$lijst = $res->get_data()['sjablonen'];
		$this->assertCount( $voor + 1, $lijst );
		$nieuw = end( $lijst );
		$this->assertSame( array( 'Updates', 'Back-up testen', 'Formulieren' ), $nieuw['punten'] );

		$this->assertSame( 200, $this->rest( 'PUT', '/instellingen/checklists/' . $nieuw['id'], array( 'naam' => 'Onderhoud', 'punten' => array( 'Updates' ) ) )->get_status() );
		$this->assertSame( array( 'Updates' ), Sjablonen::vind( $nieuw['id'] )['punten'] );
		$this->assertSame( 404, $this->rest( 'PUT', '/instellingen/checklists/9999', array( 'naam' => 'Iets', 'punten' => array( 'a' ) ) )->get_status() );
		$this->assertSame( 200, $this->rest( 'DELETE', '/instellingen/checklists/' . $nieuw['id'] )->get_status() );
		$this->assertNull( Sjablonen::vind( $nieuw['id'] ) );
		$this->assertSame( 404, $this->rest( 'DELETE', '/instellingen/checklists/' . $nieuw['id'] )->get_status() );
	}

	public function test_projectfase_met_uren_en_volgende_stap(): void {
		global $wpdb;
		$a    = $this->klant( 'Bakkerij Fase' );
		$team = $this->gebruiker( Roles::MEDEWERKER );
		$p    = $this->project( $a['klant_id'], array( 'zichtbaar_voor_klant' => 1, 'uren_begroot' => 10 ) );
		$this->uren( (int) $p->id, $team->ID, 150, true, gmdate( 'Y-m-d H:i:s' ) );

		wp_set_current_user( $team->ID );
		$this->assertSame( 200, $this->rest( 'PATCH', '/kaarten/' . $p->nummer, array( 'volgende_stap' => 'Feedback op het ontwerp' ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'PATCH', '/kaarten/' . $p->nummer, array( 'volgende_stap' => str_repeat( 'x', 201 ) ) )->get_status() );
		$acties = $wpdb->get_col( $wpdb->prepare( 'SELECT actie FROM ' . Schema::tabel( 'activiteit' ) . ' WHERE kaart_id = %d', $p->id ) );
		$this->assertContains( 'volgende_stap', $acties );

		wp_set_current_user( $a['user']->ID );
		$project = $this->rest( 'GET', '/portaal/overzicht' )->get_data()['projecten'][0];
		$this->assertSame( 'Feedback op het ontwerp', $project['volgende_stap'] );
		$this->assertNull( $project['uren'], 'Zonder uren_zichtbaar geen uren.' );

		$wpdb->update( Schema::tabel( 'klanten' ), array( 'uren_zichtbaar' => 1 ), array( 'id' => $a['klant_id'] ) );
		wp_cache_flush();
		$project = $this->rest( 'GET', '/portaal/overzicht' )->get_data()['projecten'][0];
		$this->assertSame( array( 'gebruikt' => '2:30', 'begroot' => '10:00', 'procent' => 25 ), $project['uren'] );
	}

	public function test_dossier_tabbladen(): void {
		global $wpdb;
		$a      = $this->klant( 'Bakkerij Dossier' );
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$open   = $this->ticket( $a['klant_id'], 'Open ticket' );
		$dicht  = $this->ticket( $a['klant_id'], 'Oud ticket' );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'gesloten_op' => current_time( 'mysql', true ) ), array( 'id' => $dicht->id ) );
		$p = $this->project( $a['klant_id'] );
		$this->uren( (int) $open->id, $beheer->ID, 90, true, gmdate( 'Y-m-d H:i:s' ) );
		$this->uren( (int) $p->id, $beheer->ID, 30, false, gmdate( 'Y-m-d H:i:s' ) );
		$wpdb->insert( Schema::tabel( 'bijlagen' ), array( 'kaart_id' => $open->id, 'geupload_door' => $beheer->ID, 'bestandsnaam_origineel' => 'logo.png', 'opslag_pad' => 'x/logo.png', 'mime' => 'image/png', 'bytes' => 2048, 'sha256' => str_repeat( 'a', 64 ), 'zichtbaarheid' => 'intern', 'aangemaakt_op' => current_time( 'mysql', true ) ) );
		\MrwPortaal\Services\Tickets::log( (int) $open->id, $beheer->ID, 'prioriteit_gewijzigd', array( 'naar' => 'P2' ) );

		$this->assertNull( Klanten::tab( $this->gebruiker( Roles::MEDEWERKER ), $a['klant_id'], 'kaarten' ) );
		$this->assertNull( Klanten::tab( $beheer, 999999, 'kaarten' ) );

		$k = Klanten::tab( $beheer, $a['klant_id'], 'kaarten' );
		$this->assertEqualsCanonicalizing( array( $open->nummer, $p->nummer ), array_column( $k['open'], 'nummer' ) );
		$this->assertSame( array( $dicht->nummer ), array_column( $k['dicht'], 'nummer' ) );
		$this->assertEqualsCanonicalizing( array( 'Ticket' => 2, 'Project' => 1 ), $k['tellers'] );

		$u = Klanten::tab( $beheer, $a['klant_id'], 'uren' );
		$this->assertSame( '2:00', $u['jaar'] );
		$this->assertSame( '1:30', $u['maanden'][0]['fact'] );
		$this->assertSame( '0:30', $u['maanden'][0]['niet'] );
		$this->assertSame( $open->nummer, $u['kaarten'][0]['nummer'] );
		$this->assertCount( 12, $u['maanden'] );

		$b = Klanten::tab( $beheer, $a['klant_id'], 'bestanden' )['bestanden'];
		$this->assertSame( 'logo.png', $b[0]['naam'] );
		$this->assertTrue( $b[0]['intern'] );
		$this->assertSame( $open->nummer, $b[0]['kaart'] );

		$log = Klanten::tab( $beheer, $a['klant_id'], 'logboek' )['log'];
		$this->assertSame( $open->nummer, $log[0]['kaart'] );
		$this->assertStringContainsString( 'P2', $log[0]['wat'] );
	}

	public function test_rapportage_per_project_medewerker_en_jaar(): void {
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$daan   = $this->gebruiker( Roles::MEDEWERKER );
		$a      = $this->klant( 'Bakkerij Rapport' );
		$p      = $this->project( $a['klant_id'], array( 'uren_begroot' => 2 ) );
		$t      = $this->ticket( $a['klant_id'] );
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'parent_id' => $p->id ), array( 'id' => $t->id ) );
		$los = $this->ticket( $a['klant_id'], 'Los' );

		$this->uren( (int) $p->id, $daan->ID, 60, true, '2031-05-03 09:00:00' );
		$this->uren( (int) $t->id, $beheer->ID, 30, false, '2031-05-04 09:00:00' );
		$this->uren( (int) $los->id, $daan->ID, 45, true, '2031-05-05 09:00:00' );

		$r = Rapportage::voor( $beheer, array( 'periode' => '2031-05', 'weergave' => 'project' ) );
		$this->assertSame( 'project', $r['filters']['weergave'] );
		$this->assertSame( array( $p->nummer ), array_column( $r['per_project'], 'nummer' ), 'Losse tickets tellen niet als project.' );
		$this->assertSame( 90, $r['per_project'][0]['totaal'] );
		$this->assertSame( 75, $r['per_project'][0]['budget']['procent'] );

		$m = Rapportage::voor( $beheer, array( 'periode' => '2031-05', 'weergave' => 'medewerker' ) );
		$namen = array_column( $m['per_medewerker'], 'totaal', 'naam' );
		$this->assertSame( 105, $namen[ $daan->display_name ] );
		$this->assertSame( 30, $namen[ $beheer->display_name ] );

		$csv = Rapportage::csv( $beheer, array( 'periode' => '2031-05', 'weergave' => 'project' ) );
		$this->assertStringContainsString( '"Project";"Naam"', $csv );
		$this->assertStringContainsString( '"' . $p->nummer . '";"Webshop";"Bakkerij Rapport";"2031-05";"1,00";"0,50";"1,50";"1,50";"2,00";"75"', $csv );
		$this->assertStringContainsString( '"Medewerker"', Rapportage::csv( $beheer, array( 'periode' => '2031-05', 'weergave' => 'medewerker' ) ) );

		// Heel vorig jaar: twaalf maanden contracten, data uit twee maanden.
		$vorig = (string) ( (int) wp_date( 'Y' ) - 1 );
		$this->uren( (int) $los->id, $daan->ID, 60, true, $vorig . '-03-10 09:00:00' );
		$this->uren( (int) $los->id, $daan->ID, 30, true, $vorig . '-11-10 09:00:00' );
		$j = Rapportage::voor( $beheer, array( 'periode' => $vorig, 'klant' => $a['klant_id'] ) );
		$this->assertSame( $vorig, $j['filters']['periode'] );
		$this->assertSame( $vorig, $j['maand'] );
		$this->assertSame( '1:30 u', $j['kaarten']['totaal']['waarde'] );
		$this->assertSame( 200, $this->restAls( $beheer, array( 'periode' => $vorig, 'weergave' => 'medewerker' ) ) );
		$this->assertSame( 400, $this->restAls( $beheer, array( 'weergave' => 'onzin' ) ) );
	}

	private function restAls( \WP_User $u, array $params ): int {
		wp_set_current_user( $u->ID );
		return $this->rest( 'GET', '/rapportage/uren', $params )->get_status();
	}
}
