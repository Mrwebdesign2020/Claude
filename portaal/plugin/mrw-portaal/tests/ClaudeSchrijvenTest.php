<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\ClaudeSleutels;
use MrwPortaal\Services\Concepten;
use MrwPortaal\Services\Gesprek;
use MrwPortaal\Services\TeamKaart;
use MrwPortaal\Services\Tickets;

/** 0.23.0 — Schrijven via de Claude-koppeling, met concepten voor alles wat de klant bereikt. */
final class ClaudeSchrijvenTest extends TestCase {

	private \WP_User $team;
	private string $schrijf;
	private string $lees;

	protected function setUp(): void {
		parent::setUp();
		delete_option( ClaudeSleutels::OPTIE );
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_mrw_limiet_mcp%' OR option_name LIKE '_transient_timeout_mrw_limiet_mcp%'" );
		wp_cache_flush();
		$this->team    = $this->gebruiker( Roles::MEDEWERKER );
		$this->schrijf = ClaudeSleutels::maak( $this->team, 'Schrijven', true )['sleutel'];
		$this->lees    = ClaudeSleutels::maak( $this->team, 'Lezen' )['sleutel'];
	}

	private function mcp( array $bericht, string $sleutel ): array {
		$r = new \WP_REST_Request( 'POST', '/mrw/v1/mcp' );
		$r->set_header( 'Authorization', 'Bearer ' . $sleutel );
		$r->set_header( 'Content-Type', 'application/json' );
		$r->set_body( wp_json_encode( $bericht ) );
		$res = rest_do_request( $r );
		wp_set_current_user( 0 );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		return $res->get_data();
	}

	private function roep( string $tool, array $args, ?string $sleutel = null ): array {
		return $this->mcp( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => array( 'name' => $tool, 'arguments' => $args ) ), $sleutel ?? $this->schrijf )['result'];
	}

	private function tekst( array $res ): string {
		return $res['content'][0]['text'];
	}

	private function vers( object $k ): object {
		return KaartRepository::vind( (int) $k->id );
	}

	public function test_alleen_lezen_sleutel_ziet_en_mag_geen_schrijfgereedschap(): void {
		$lees = $this->mcp( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list' ), $this->lees )['result']['tools'];
		$this->assertSame( array( 'projecten', 'tickets', 'ticket', 'bijlage' ), array_column( $lees, 'name' ) );

		$alles = $this->mcp( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list' ), $this->schrijf )['result']['tools'];
		$this->assertSame( array( 'projecten', 'tickets', 'ticket', 'bijlage', 'notitie', 'status', 'prioriteit', 'toewijzen', 'tijd_schrijven', 'checklist', 'concept_reactie' ), array_column( $alles, 'name' ) );
		foreach ( array_slice( $alles, 4 ) as $t ) {
			$this->assertFalse( $t['annotations']['readOnlyHint'], $t['name'] );
			$this->assertFalse( $t['annotations']['destructiveHint'], $t['name'] );
		}

		$a   = $this->klant( 'Bakkerij Lees' );
		$k   = $this->ticket( $a['klant_id'] );
		$res = $this->roep( 'notitie', array( 'nummer' => $k->nummer, 'tekst' => 'Mag niet' ), $this->lees );
		$this->assertTrue( $res['isError'] );
		$this->assertStringContainsString( 'alleen lezen', $this->tekst( $res ) );
		global $wpdb;
		$this->assertSame( 0, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'berichten' ) . ' WHERE kaart_id = %d', $k->id ) ) );

		$this->assertSame( array( 'Lezen en schrijven', 'Alleen lezen' ), array_map( static fn( $s ) => $s['schrijven'] ? 'Lezen en schrijven' : 'Alleen lezen', ClaudeSleutels::lijst( $this->team ) ) );
	}

	public function test_notitie_prioriteit_toewijzen_en_tijd_gaan_direct_met_via_in_het_logboek(): void {
		$this->vang_mail();
		$a = $this->klant( 'Bakkerij Direct' );
		$k = $this->ticket( $a['klant_id'], 'Formulier kapot' );
		$collega = $this->gebruiker( Roles::MEDEWERKER );
		wp_update_user( array( 'ID' => $collega->ID, 'display_name' => 'Sanne Testpersoon' ) );

		$this->assertStringContainsString( 'De klant ziet hem niet', $this->tekst( $this->roep( 'notitie', array( 'nummer' => $k->nummer, 'tekst' => 'SMTP-instelling hersteld in wp-config.' ) ) ) );
		global $wpdb;
		$b = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'berichten' ) . ' WHERE kaart_id = %d', $k->id ) );
		$this->assertSame( 'intern', $b->zichtbaarheid );
		$this->assertSame( 'Claude Code', $b->bron );
		$this->assertSame( (int) $this->team->ID, (int) $b->user_id );
		$this->assertSame( array(), array_filter( $this->mails, static fn( $m ) => str_contains( (string) wp_json_encode( $m['to'] ), $a['user']->user_email ) ), 'De klant krijgt geen mail van een interne notitie.' );

		$this->assertStringContainsString( 'P1', $this->tekst( $this->roep( 'prioriteit', array( 'nummer' => $k->nummer, 'prioriteit' => 'P1' ) ) ) );
		$this->assertSame( 'P1', $this->vers( $k )->prioriteit );
		$this->roep( 'prioriteit', array( 'nummer' => $k->nummer, 'prioriteit' => 'geen' ) );
		$this->assertNull( $this->vers( $k )->prioriteit );

		$this->roep( 'toewijzen', array( 'nummer' => $k->nummer, 'wie' => 'ik' ) );
		$res = $this->tekst( $this->roep( 'toewijzen', array( 'nummer' => $k->nummer, 'wie' => 'Testpersoon' ) ) );
		$this->assertStringContainsString( 'Sanne Testpersoon', $res );
		$this->assertEqualsCanonicalizing( array( $this->team->ID, $collega->ID ), array_column( Bord::toegewezen( array( (int) $k->id ) )[ (int) $k->id ], 'id' ) );
		$this->roep( 'toewijzen', array( 'nummer' => $k->nummer, 'wie' => 'ik', 'actie' => 'verwijderen' ) );
		$this->assertSame( array( $collega->ID ), array_column( Bord::toegewezen( array( (int) $k->id ) )[ (int) $k->id ], 'id' ) );
		$this->assertTrue( $this->roep( 'toewijzen', array( 'nummer' => $k->nummer, 'wie' => 'Niemand Bestaat' ) )['isError'] );

		$res = $this->tekst( $this->roep( 'tijd_schrijven', array( 'nummer' => $k->nummer, 'duur' => '0:45', 'omschrijving' => 'Formulier gerepareerd' ) ) );
		$this->assertStringContainsString( '0:45 geschreven op ' . $k->nummer, $res );
		$regel = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'tijdregels' ) . ' WHERE kaart_id = %d', $k->id ) );
		$this->assertSame( 45, (int) $regel->minuten );
		$this->assertSame( (int) $this->team->ID, (int) $regel->user_id );
		$this->assertTrue( $this->roep( 'tijd_schrijven', array( 'nummer' => $k->nummer, 'duur' => 'veel', 'omschrijving' => 'x' ) )['isError'] );

		$log = TeamKaart::voor( $this->team, $k->nummer )['logboek'];
		$this->assertNotEmpty( $log );
		foreach ( $log as $l ) {
			$this->assertStringEndsWith( '(via Claude Code)', $l['wat'] );
		}
		$this->assertNull( Tickets::$via, 'Na de aanroep staat "via" weer uit.' );
		$this->assertSame( 'Claude Code', TeamKaart::voor( $this->team, $k->nummer )['gesprek'][0]['via'] );
	}

	public function test_status_zonder_klantmail_direct_met_klantmail_als_concept(): void {
		$this->vang_mail();
		$a = $this->klant( 'Bakkerij Status' );
		$k = $this->ticket( $a['klant_id'] );

		$this->assertStringContainsString( 'staat nu op Bezig', $this->tekst( $this->roep( 'status', array( 'nummer' => $k->nummer, 'kolom' => 'bezig' ) ) ) );
		$this->assertSame( 'bezig', Gesprek::kolom_sleutel( $this->vers( $k ) ) );

		$res = $this->tekst( $this->roep( 'status', array( 'nummer' => $k->nummer, 'kolom' => 'opgelost' ) ) );
		$this->assertStringContainsString( 'concept', $res );
		$this->assertSame( 'bezig', Gesprek::kolom_sleutel( $this->vers( $k ) ), 'Nog niet verplaatst.' );
		$this->assertCount( 0, $this->mails );

		$res = $this->tekst( $this->roep( 'concept_reactie', array( 'nummer' => $k->nummer, 'tekst' => "Hoi,\n\nHet formulier werkt weer." ) ) );
		$this->assertStringContainsString( 'vervangen', $res );
		$this->assertStringContainsString( 'daarna status Opgelost', $res, 'De status van het eerdere concept blijft staan.' );
		$c = Concepten::voor_kaart( $this->vers( $k ) );
		$this->assertCount( 1, $c );
		$this->assertSame( "Hoi,\n\nHet formulier werkt weer.", $c[0]['tekst'] );
		$this->assertSame( 'opgelost', $c[0]['kolom']['sleutel'] );
		$this->assertTrue( $c[0]['kolom']['mail'] );
		$this->assertSame( 'Claude Code', $c[0]['bron'] );
		$this->assertCount( 0, $this->mails, 'De klant krijgt niets van een concept.' );
		global $wpdb;
		$this->assertSame( 0, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'berichten' ) . " WHERE kaart_id = %d AND zichtbaarheid = 'klant'", $k->id ) ) );

		$this->assertTrue( $this->roep( 'status', array( 'nummer' => $k->nummer, 'kolom' => 'bestaat_niet' ) )['isError'] );
		$this->assertStringContainsString( 'Concepten die nog verstuurd moeten worden', $this->tekst( $this->roep( 'ticket', array( 'nummer' => $k->nummer ) ) ) );

		// Zichtbaar op het bord.
		$kaarten = array_merge( ...array_map( static fn( $kol ) => $kol['kaarten'], Bord::voor( $this->team, 'support' )['kolommen'] ) );
		$hier    = array_values( array_filter( $kaarten, static fn( $x ) => $x['nummer'] === $k->nummer ) );
		$this->assertTrue( $hier[0]['concept'] );

		// De klant ziet het concept niet.
		wp_set_current_user( $a['user']->ID );
		$this->assertStringNotContainsString( 'formulier werkt weer', wp_json_encode( $this->rest( 'GET', '/tickets/' . $k->nummer )->get_data() ) );
	}

	public function test_concept_versturen_door_een_teamlid_met_aanpassing(): void {
		$a = $this->klant( 'Bakkerij Versturen' );
		$k = $this->ticket( $a['klant_id'] );
		$this->roep( 'concept_reactie', array( 'nummer' => $k->nummer, 'tekst' => 'Concepttekst', 'status' => 'wacht_op_klant' ) );
		$id = Concepten::voor_kaart( $this->vers( $k ) )[0]['id'];

		$this->vang_mail();
		$collega = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $collega->ID );
		$res = $this->rest( 'POST', '/kaarten/' . $k->nummer . '/concepten/' . $id . '/versturen', array( 'tekst' => 'Aangepaste tekst voor de klant', 'kolom' => 'wacht_op_klant' ) );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );

		global $wpdb;
		$b = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'berichten' ) . ' WHERE kaart_id = %d', $k->id ) );
		$this->assertSame( 'klant', $b->zichtbaarheid );
		$this->assertStringContainsString( 'Aangepaste tekst', $b->inhoud );
		$this->assertSame( (int) $collega->ID, (int) $b->user_id, 'Op naam van wie verstuurt.' );
		$this->assertNull( $b->bron, 'Door een mens verstuurd, niet via Claude.' );
		$this->assertSame( 'wacht_op_klant', Gesprek::kolom_sleutel( $this->vers( $k ) ) );
		$this->assertNotEmpty( array_filter( $this->mails, static fn( $m ) => str_contains( (string) wp_json_encode( $m['to'] ), $a['user']->user_email ) ), 'Nu krijgt de klant mail.' );
		$this->assertSame( array(), Concepten::voor_kaart( $this->vers( $k ) ) );
		$this->assertStringContainsString( 'verstuurde het concept', wp_json_encode( TeamKaart::voor( $collega, $k->nummer )['logboek'] ) );

		$this->assertSame( 404, $this->rest( 'POST', '/kaarten/' . $k->nummer . '/concepten/' . $id . '/versturen' )->get_status(), 'Niet twee keer.' );
	}

	public function test_concept_alleen_status_en_weggooien(): void {
		$a = $this->klant( 'Bakkerij Weg' );
		$k = $this->ticket( $a['klant_id'] );
		$this->roep( 'status', array( 'nummer' => $k->nummer, 'kolom' => 'opgelost' ) );
		$id = Concepten::voor_kaart( $this->vers( $k ) )[0]['id'];

		wp_set_current_user( $this->team->ID );
		$this->assertSame( 200, $this->rest( 'POST', '/kaarten/' . $k->nummer . '/concepten/' . $id . '/versturen', array( 'tekst' => '' ) )->get_status() );
		$this->assertSame( 'opgelost', Gesprek::kolom_sleutel( $this->vers( $k ) ) );
		$this->assertNotNull( $this->vers( $k )->gesloten_op );

		$k2 = $this->ticket( $a['klant_id'] );
		$this->roep( 'concept_reactie', array( 'nummer' => $k2->nummer, 'tekst' => 'Weg ermee' ) );
		$id2 = Concepten::voor_kaart( $this->vers( $k2 ) )[0]['id'];
		$klant = $a['user'];
		wp_set_current_user( $klant->ID );
		$this->assertContains( $this->rest( 'DELETE', '/kaarten/' . $k2->nummer . '/concepten/' . $id2 )->get_status(), array( 403, 404 ) );
		wp_set_current_user( $this->team->ID );
		$this->assertSame( 200, $this->rest( 'DELETE', '/kaarten/' . $k2->nummer . '/concepten/' . $id2 )->get_status() );
		$this->assertSame( array(), Concepten::voor_kaart( $this->vers( $k2 ) ) );
		global $wpdb;
		$this->assertSame( 0, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'berichten' ) . ' WHERE kaart_id = %d', $k2->id ) ) );
	}

	public function test_projecten_checklist_en_grenzen(): void {
		$a = $this->klant( 'Bakkerij Checklist' );
		$p = KaartRepository::vind( KaartRepository::maak( array_merge( $this->kolom( 'projecten', 'bouw' ), array( 'type' => 'project', 'klant_id' => $a['klant_id'], 'titel' => 'Nieuwe site' ) ) ) );
		global $wpdb;
		$wpdb->insert( Schema::tabel( 'checklist_items' ), array( 'kaart_id' => $p->id, 'tekst' => 'Teksten aanleveren', 'gedaan' => 0, 'volgorde' => 1 ) );
		$item = (int) $wpdb->insert_id;
		$wpdb->insert( Schema::tabel( 'checklist_items' ), array( 'kaart_id' => $p->id, 'tekst' => 'Live zetten', 'gedaan' => 0, 'volgorde' => 2 ) );

		$this->assertStringContainsString( '(id ' . $item . ')', $this->tekst( $this->roep( 'ticket', array( 'nummer' => $p->nummer ) ) ) );
		$res = $this->tekst( $this->roep( 'checklist', array( 'nummer' => $p->nummer, 'punt' => $item ) ) );
		$this->assertStringContainsString( 'Afgevinkt: Teksten aanleveren', $res );
		$this->assertStringContainsString( '1 van 2', $res );
		$this->assertSame( 1, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT gedaan FROM ' . Schema::tabel( 'checklist_items' ) . ' WHERE id = %d', $item ) ) );

		// Projectstatus gaat direct (de klant krijgt bij projecten geen statusmail).
		$this->assertStringContainsString( 'staat nu op Live', $this->tekst( $this->roep( 'status', array( 'nummer' => $p->nummer, 'kolom' => 'live' ) ) ) );

		$k = $this->ticket( $a['klant_id'] );
		$this->assertTrue( $this->roep( 'checklist', array( 'nummer' => $k->nummer, 'punt' => $item ) )['isError'], 'Een ticket heeft geen checklist.' );

		$lead = KaartRepository::maak( array_merge( $this->kolom( 'leads', 'nieuw_binnen' ), array( 'type' => 'lead', 'titel' => 'Lead' ) ) );
		$this->assertTrue( $this->roep( 'notitie', array( 'nummer' => KaartRepository::vind( $lead )->nummer, 'tekst' => 'x' ) )['isError'], 'Leads niet via de koppeling.' );

		$intern = KaartRepository::vind( KaartRepository::maak( array_merge( $this->kolom( 'support', 'nieuw' ), array( 'type' => 'ticket', 'titel' => 'Intern werk' ) ) ) );
		$this->assertStringContainsString( 'hoort niet bij een klant', $this->tekst( $this->roep( 'concept_reactie', array( 'nummer' => $intern->nummer, 'tekst' => 'Hoi' ) ) ) );
		$this->assertStringContainsString( 'staat nu op Opgelost', $this->tekst( $this->roep( 'status', array( 'nummer' => $intern->nummer, 'kolom' => 'opgelost' ) ) ), 'Zonder klant geen mail, dus direct.' );
	}
}
