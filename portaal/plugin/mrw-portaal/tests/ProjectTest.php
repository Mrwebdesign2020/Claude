<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Project;
use MrwPortaal\Services\Sjablonen;
use MrwPortaal\Services\TeamKaart;

/** Fase 3 — T4 Projectbord, budget, checklist, tickets koppelen, T11 Project. */
final class ProjectTest extends TestCase {

	private function team( string $rol = Roles::MEDEWERKER ): \WP_User {
		$u = $this->gebruiker( $rol );
		wp_set_current_user( $u->ID );
		return $u;
	}

	private function maak_project( int $klant_id, array $extra = array() ): object {
		$res = $this->rest( 'POST', '/projecten', array_merge( array( 'klant_id' => $klant_id, 'titel' => 'Nieuwe website' ), $extra ) );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );
		global $wpdb;
		return KaartRepository::vind( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE nummer = %s', $res->get_data()['nummer'] ) ) );
	}

	private function schrijf( object $kaart, int $user_id, int $minuten ): void {
		global $wpdb;
		$wpdb->insert(
			Schema::tabel( 'tijdregels' ),
			array( 'kaart_id' => $kaart->id, 'user_id' => $user_id, 'start_op' => gmdate( 'Y-m-d H:i:s', time() - 3600 ), 'eind_op' => gmdate( 'Y-m-d H:i:s' ), 'minuten' => $minuten, 'bron' => 'handmatig' )
		);
	}

	public function test_project_aanmaken_met_sjabloon(): void {
		$a = $this->klant( 'Bakkerij Project' );
		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/projecten', array( 'klant_id' => $a['klant_id'], 'titel' => 'x' ) )->get_status() );

		$this->team();
		$fout = $this->rest( 'POST', '/projecten', array( 'klant_id' => 0, 'titel' => '', 'uren_begroot' => 'veel', 'kolom' => 'opgelost' ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertEqualsCanonicalizing( array( 'klant_id', 'titel', 'uren_begroot', 'kolom' ), array_keys( (array) $fout->get_data()['velden'] ) );

		$sjabloon = Sjablonen::alle()[0];
		$p        = $this->maak_project( $a['klant_id'], array( 'uren_begroot' => '24:30', 'deadline' => '2027-03-01', 'sjabloon' => $sjabloon['id'], 'kolom' => 'design' ) );
		$this->assertSame( 'project', $p->type );
		$this->assertStringStartsWith( 'P-', $p->nummer );
		$this->assertEqualsWithDelta( 24.5, (float) $p->uren_begroot, 0.001 );
		$this->assertCount( count( $sjabloon['punten'] ), Project::checklist( (int) $p->id ) );
		$this->assertSame( 'design', Bord::voor( wp_get_current_user(), 'projecten' )['kolommen'][1]['sleutel'] );
		$this->assertSame( home_url( '/team/projecten/' . $p->nummer ), Bord::url( $p->nummer ) );
	}

	public function test_bord_toont_budget_checklist_en_filters(): void {
		$a  = $this->klant( 'Bakkerij Bord' );
		$me = $this->team();
		$p  = $this->maak_project( $a['klant_id'], array( 'uren_begroot' => '10', 'aan_mij' => true ) );
		$this->schrijf( $p, $me->ID, 9 * 60 );
		Project::voeg_toe( $me, $p, 'Logo ontvangen' );

		$bord = $this->rest( 'GET', '/kaarten', array( 'bord' => 'projecten' ) )->get_data();
		$this->assertSame( 'Projectbord', $bord['bord']['titel'] );
		$this->assertArrayHasKey( 'budget', $bord['filters'] );
		$kaart = null;
		foreach ( $bord['kolommen'] as $k ) {
			foreach ( $k['kaarten'] as $c ) {
				if ( $c['nummer'] === $p->nummer ) {
					$kaart = $c;
				}
			}
		}
		$this->assertNotNull( $kaart );
		$this->assertSame( 90, $kaart['budget']['procent'] );
		$this->assertSame( 'bijna', $kaart['budget']['soort'] );
		$this->assertSame( '9 / 10 u', $kaart['budget']['label'] );
		$this->assertSame( array( 'klaar' => 0, 'totaal' => 1 ), $kaart['checklist'] );
		$this->assertGreaterThanOrEqual( 1, $bord['aantallen']['budget'] );
		$this->assertGreaterThanOrEqual( 1, $bord['aantallen']['mijn'] );

		$filter = $this->rest( 'GET', '/kaarten', array( 'bord' => 'projecten', 'filter' => 'budget' ) )->get_data();
		$nummers = array_merge( ...array_map( static fn( $k ) => array_column( $k['kaarten'], 'nummer' ), $filter['kolommen'] ) );
		$this->assertContains( $p->nummer, $nummers );
		$this->assertSame( 400, $this->rest( 'GET', '/kaarten', array( 'bord' => 'projecten', 'filter' => 'onzin' ) )->get_status() );
	}

	public function test_budgetmelding_een_keer_per_drempel(): void {
		$a      = $this->klant( 'Bakkerij Budget' );
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$me     = $this->team();
		$p      = $this->maak_project( $a['klant_id'], array( 'uren_begroot' => '10', 'aan_mij' => true ) );
		$this->vang_mail();

		$this->schrijf( $p, $me->ID, 7 * 60 );
		Project::controleer_budget( (int) $p->id );
		$this->assertCount( 0, $this->mails, 'Onder 80% geen melding.' );

		// Via de API: handmatig tijd schrijven over 80%.
		$res = $this->rest( 'POST', '/tijdregels', array( 'kaart' => $p->nummer, 'datum' => wp_date( 'Y-m-d' ), 'van' => '08:00', 'duur' => '1:30', 'omschrijving' => 'Bouw' ) );
		$this->assertContains( $res->get_status(), array( 200, 201 ), wp_json_encode( $res->get_data() ) );
		$aan = array_column( $this->mails, 'to' );
		$this->assertContains( $beheer->user_email, $aan );
		$this->assertContains( $me->user_email, $aan );
		$this->assertStringContainsString( '80%', $this->mails[0]['subject'] );
		$this->assertStringContainsString( $p->nummer, $this->mails[0]['message'] );

		$n = count( $this->mails );
		Project::controleer_budget( (int) $p->id );
		$this->assertCount( $n, $this->mails, 'Dezelfde drempel meldt maar één keer.' );

		// Tijd op een gekoppeld ticket telt mee: over 100%.
		$t = $this->ticket( $a['klant_id'], 'Contactformulier' );
		$this->assertSame( 200, $this->rest( 'PATCH', '/kaarten/' . $t->nummer, array( 'project' => $p->nummer ) )->get_status() );
		$this->schrijf( $t, $me->ID, 120 );
		Project::controleer_budget( (int) $t->id );
		$this->assertGreaterThan( $n, count( $this->mails ) );
		$this->assertStringContainsString( '100%', end( $this->mails )['subject'] );
		$velden = json_decode( (string) KaartRepository::vind( (int) $p->id )->velden, true );
		$this->assertEqualsCanonicalizing( array( 80, 100 ), $velden['budget_gemeld'] );

		// Budget verhogen zet de meldingen terug.
		$this->assertSame( 200, $this->rest( 'PATCH', '/kaarten/' . $p->nummer, array( 'uren_begroot' => '40' ) )->get_status() );
		$velden = json_decode( (string) KaartRepository::vind( (int) $p->id )->velden, true );
		$this->assertSame( array(), $velden['budget_gemeld'] ?? array() );
		$this->assertSame( 26, TeamKaart::voor( $me, $p->nummer )['project']['budget']['procent'] );
	}

	public function test_checklist_crud_en_volgorde(): void {
		$a  = $this->klant( 'Bakkerij Lijst' );
		$this->team();
		$p  = $this->maak_project( $a['klant_id'] );
		$n  = '/kaarten/' . $p->nummer . '/checklist';

		$this->assertSame( 400, $this->rest( 'POST', $n, array( 'tekst' => '  ' ) )->get_status() );
		$this->rest( 'POST', $n, array( 'tekst' => 'Teksten aanleveren' ) );
		$this->rest( 'POST', $n, array( 'tekst' => 'Logo <b>vectoren</b>' ) );
		$lijst = $this->rest( 'POST', $n, array( 'tekst' => 'Domein verhuizen' ) )->get_data()['checklist'];
		$this->assertCount( 3, $lijst );
		$this->assertSame( 'Logo vectoren', $lijst[1]['tekst'] );

		$id    = $lijst[0]['id'];
		$res   = $this->rest( 'PATCH', $n . '/' . $id, array( 'gedaan' => true ) );
		$this->assertTrue( $res->get_data()['checklist'][0]['gedaan'] );
		$this->assertSame( 200, $this->rest( 'PATCH', $n . '/' . $id, array( 'tekst' => 'Teksten binnen' ) )->get_status() );

		$ids = array_reverse( array_column( $lijst, 'id' ) );
		$this->assertSame( $ids, array_column( $this->rest( 'PUT', $n . '/volgorde', array( 'ids' => $ids ) )->get_data()['checklist'], 'id' ) );
		$this->assertSame( 400, $this->rest( 'PUT', $n . '/volgorde', array( 'ids' => array( $ids[0] ) ) )->get_status() );

		$this->assertCount( 2, $this->rest( 'DELETE', $n . '/' . $ids[0] )->get_data()['checklist'] );
		$this->assertSame( 404, $this->rest( 'DELETE', $n . '/' . $ids[0] )->get_status() );

		$sjabloon = Sjablonen::alle()[1];
		$na       = $this->rest( 'POST', $n . '/sjabloon', array( 'sjabloon' => $sjabloon['id'] ) )->get_data()['checklist'];
		$this->assertCount( 2 + count( $sjabloon['punten'] ), $na );

		global $wpdb;
		$acties = $wpdb->get_col( $wpdb->prepare( 'SELECT actie FROM ' . Schema::tabel( 'activiteit' ) . ' WHERE kaart_id = %d', $p->id ) );
		$this->assertContains( 'checklist_af', $acties );

		// Een ticket heeft geen checklist.
		$t = $this->ticket( $a['klant_id'] );
		$this->assertSame( 404, $this->rest( 'POST', '/kaarten/' . $t->nummer . '/checklist', array( 'tekst' => 'x' ) )->get_status() );
	}

	public function test_ticket_koppelen_alleen_binnen_dezelfde_klant(): void {
		$a  = $this->klant( 'Bakkerij Koppel' );
		$b  = $this->klant( 'Slagerij Anders' );
		$me = $this->team();
		$p  = $this->maak_project( $a['klant_id'] );
		$t  = $this->ticket( $a['klant_id'], 'Formulier' );
		$x  = $this->ticket( $b['klant_id'], 'Ander' );

		$this->assertSame( 400, $this->rest( 'PATCH', '/kaarten/' . $x->nummer, array( 'project' => $p->nummer ) )->get_status() );
		$this->assertSame( 200, $this->rest( 'PATCH', '/kaarten/' . $t->nummer, array( 'project' => $p->nummer ) )->get_status() );
		$this->assertSame( (int) $p->id, (int) KaartRepository::vind( (int) $t->id )->parent_id );

		$k = TeamKaart::voor( $me, $p->nummer );
		$this->assertSame( 'projecten', $k['bord'] );
		$this->assertSame( array( $t->nummer ), array_column( $k['project']['tickets'], 'nummer' ) );
		$this->assertSame( $p->nummer, TeamKaart::voor( $me, $t->nummer )['parent']['nummer'] );

		$this->assertSame( 200, $this->rest( 'PATCH', '/kaarten/' . $t->nummer, array( 'project' => '' ) )->get_status() );
		$this->assertEmpty( KaartRepository::vind( (int) $t->id )->parent_id );
	}

	public function test_zichtbaarheid_en_rechten(): void {
		$a = $this->klant( 'Bakkerij Zicht' );
		$this->team();
		$p = $this->maak_project( $a['klant_id'], array( 'zichtbaar_voor_klant' => false ) );
		$this->assertSame( 0, (int) $p->zichtbaar_voor_klant );
		$this->assertSame( 200, $this->rest( 'PATCH', '/kaarten/' . $p->nummer, array( 'zichtbaar_voor_klant' => true ) )->get_status() );
		$this->assertSame( 1, (int) KaartRepository::vind( (int) $p->id )->zichtbaar_voor_klant );

		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/kaarten/' . $p->nummer . '/checklist', array( 'tekst' => 'x' ) )->get_status() );
		wp_set_current_user( $this->gebruiker( Roles::BRIEFING )->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/kaarten/' . $p->nummer . '/checklist', array( 'tekst' => 'x' ) )->get_status() );
	}
}
