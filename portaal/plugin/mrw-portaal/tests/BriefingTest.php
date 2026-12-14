<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Auth\Inloggen;
use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Briefing;

/** Fase 2 — API voor de ochtendbriefing. */
final class BriefingTest extends TestCase {

	private function briefing(): \WP_User {
		$u = $this->gebruiker( Roles::BRIEFING );
		wp_set_current_user( $u->ID );
		return $u;
	}

	public function test_context_voor_briefing_en_niet_voor_anderen(): void {
		global $wpdb;
		$a = $this->klant( 'Bakkerij Briefing' );
		$wpdb->insert( Schema::tabel( 'contracten' ), array( 'klant_id' => $a['klant_id'], 'naam' => 'Onderhoud Plus', 'uren_per_maand' => 3, 'reactietijd_uren' => 4, 'prioriteitsgewicht' => 1, 'start_op' => '2024-01-01' ) );
		$kaart = $this->ticket( $a['klant_id'], 'Bestellingen komen niet binnen' );
		$wpdb->insert( Schema::tabel( 'berichten' ), array( 'kaart_id' => $kaart->id, 'user_id' => $a['user']->ID, 'zichtbaarheid' => 'klant', 'inhoud' => 'Sinds zaterdag geen bevestigingen.', 'aangemaakt_op' => current_time( 'mysql', true ) ) );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/briefing/context' )->get_status() );
		foreach ( array( Roles::KLANT, Roles::MEDEWERKER ) as $rol ) {
			wp_set_current_user( $this->gebruiker( $rol )->ID );
			$this->assertSame( 403, $this->rest( 'GET', '/briefing/context' )->get_status(), $rol );
		}

		$this->briefing();
		$res = $this->rest( 'GET', '/briefing/context' );
		$this->assertSame( 200, $res->get_status() );
		$data = $res->get_data();
		$this->assertSame( Briefing::vandaag(), $data['datum'] );
		$this->assertArrayHasKey( 'P1', $data['kader'] );
		$t = array_values( array_filter( $data['tickets'], static fn( $t ) => $t['nummer'] === $kaart->nummer ) )[0];
		$this->assertSame( 'Bakkerij Briefing', $t['klant'] );
		$this->assertSame( 'nieuw', $t['kolom'] );
		$this->assertSame( 'klant', $t['berichten'][0]['van'] );
		$this->assertStringContainsString( 'zaterdag', $t['berichten'][0]['tekst'] );
		$this->assertSame( 1, $t['contract']['prioriteitsgewicht'] );
		$this->assertArrayHasKey( 'timers', $data );
		$this->assertArrayHasKey( 'per_persoon', $data['uren_gisteren'] );
	}

	public function test_beoordeling_schrijft_alleen_voorstel(): void {
		$a     = $this->klant( 'Bakkerij Voorstel' );
		$kaart = $this->ticket( $a['klant_id'] );
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'prioriteit' => 'P3' ), array( 'id' => $kaart->id ) );

		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		$this->assertSame( 403, $this->rest( 'PUT', '/kaarten/' . $kaart->nummer . '/beoordeling', array( 'ai_prioriteit' => 'P1' ) )->get_status() );

		$this->briefing();
		$this->assertSame( 400, $this->rest( 'PUT', '/kaarten/' . $kaart->nummer . '/beoordeling', array( 'ai_prioriteit' => 'P0' ) )->get_status() );
		$this->assertSame( 404, $this->rest( 'PUT', '/kaarten/T-99999/beoordeling', array( 'ai_prioriteit' => 'P1' ) )->get_status() );
		$res = $this->rest( 'PUT', '/kaarten/' . $kaart->nummer . '/beoordeling', array( 'ai_prioriteit' => 'p1', 'ai_toelichting' => "Checkout kapot.\n<script>x</script>" ) );
		$this->assertSame( 200, $res->get_status() );
		$k = KaartRepository::vind( (int) $kaart->id );
		$this->assertSame( array( 'P1', 'P3' ), array( $k->ai_prioriteit, $k->prioriteit ), 'De echte prioriteit blijft staan.' );
		$this->assertStringNotContainsString( '<script>', $k->ai_toelichting );
		$this->assertNotNull( $k->ai_beoordeeld_op );
		$log = $wpdb->get_var( $wpdb->prepare( 'SELECT actie FROM ' . Schema::tabel( 'activiteit' ) . ' WHERE kaart_id = %d ORDER BY id DESC LIMIT 1', $kaart->id ) );
		$this->assertSame( 'ai_voorstel', $log );
	}

	public function test_briefing_kan_verder_niets_wijzigen(): void {
		$a     = $this->klant( 'Bakkerij Veilig' );
		$kaart = $this->ticket( $a['klant_id'] );
		$this->briefing();
		$n = '/kaarten/' . $kaart->nummer;
		$verboden = array(
			array( 'POST', '/kaarten', array( 'titel' => 'x', 'klant_id' => $a['klant_id'] ) ),
			array( 'PATCH', $n, array( 'prioriteit' => 'P1' ) ),
			array( 'POST', $n . '/verplaats', array( 'kolom' => 'opgelost' ) ),
			array( 'POST', $n . '/berichten', array( 'tekst' => 'Hallo klant', 'zichtbaarheid' => 'klant' ) ),
			array( 'POST', $n . '/prioriteit-overnemen', array() ),
			array( 'POST', '/timer/start', array( 'kaart' => $kaart->nummer ) ),
			array( 'POST', '/tijdregels', array() ),
			array( 'POST', '/klanten', array( 'naam' => 'x' ) ),
			array( 'POST', '/instellingen/team', array( 'naam' => 'x', 'email' => 'x@x.example' ) ),
			array( 'PATCH', '/instellingen/email', array( 'telefoon' => '0612345678' ) ),
		);
		// /tickets valideert de invoer vóór de rechten: 400 of 403, maar nooit een ticket.
		$this->assertContains( $this->rest( 'POST', '/tickets', array( 'titel' => 'x' ) )->get_status(), array( 400, 403 ) );
		foreach ( $verboden as list( $m, $pad, $p ) ) {
			$this->assertContains( $this->rest( $m, $pad, $p )->get_status(), array( 403, 404 ), "$m $pad" );
		}
		$this->assertNull( KaartRepository::vind( (int) $kaart->id )->prioriteit );
	}

	public function test_overnemen_door_team(): void {
		$a     = $this->klant( 'Bakkerij Overnemen' );
		$kaart = $this->ticket( $a['klant_id'] );
		$mw    = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $mw->ID );
		$this->assertSame( 409, $this->rest( 'POST', '/kaarten/' . $kaart->nummer . '/prioriteit-overnemen' )->get_status(), 'Zonder voorstel.' );
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'ai_prioriteit' => 'P2' ), array( 'id' => $kaart->id ) );
		$res = $this->rest( 'POST', '/kaarten/' . $kaart->nummer . '/prioriteit-overnemen' );
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( 'P2', $res->get_data()['prioriteit'] );
		$data = json_decode( (string) $wpdb->get_var( $wpdb->prepare( 'SELECT data FROM ' . Schema::tabel( 'activiteit' ) . " WHERE kaart_id = %d AND actie = 'prioriteit_gezet' ORDER BY id DESC LIMIT 1", $kaart->id ) ), true );
		$this->assertSame( array( 'van' => null, 'naar' => 'P2', 'bron' => 'briefing' ), $data );
		wp_set_current_user( $a['user']->ID );
		$this->assertContains( $this->rest( 'POST', '/kaarten/' . $kaart->nummer . '/prioriteit-overnemen' )->get_status(), array( 403, 404 ) );
	}

	public function test_briefing_opslaan_en_mailen(): void {
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$this->briefing();
		$this->assertSame( 400, $this->rest( 'POST', '/briefings', array( 'inhoud_md' => '' ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', '/briefings', array( 'inhoud_md' => 'x', 'datum' => '2026-02-30' ) )->get_status() );

		$this->vang_mail();
		$md  = "# Vandaag in deze volgorde\n1. **[P1]** T-1042 — Bakkerij Jansen\n   Aanpak: mail-log controleren\n\n## Projecten\n- P-0087 82% <script>alert(1)</script>";
		$res = $this->rest( 'POST', '/briefings', array( 'inhoud_md' => $md, 'samenvatting' => array( 'P1' => 1, 'P2' => 3, 'kwaad' => 'x' ), 'mailen' => true ) );
		$this->assertSame( 201, $res->get_status() );
		$this->assertGreaterThanOrEqual( 1, $res->get_data()['gemaild'] );
		$this->assertContains( $beheer->user_email, array_column( $this->mails, 'to' ) );
		$mail = $this->mails[ array_search( $beheer->user_email, array_column( $this->mails, 'to' ), true ) ];
		$this->assertStringContainsString( 'Briefing ', $mail['subject'] );
		$this->assertStringNotContainsString( '<script>', $mail['message'] );
		$this->assertStringContainsString( '/team/support/T-1042', $mail['message'] );

		$b = Briefing::van( Briefing::vandaag() );
		$this->assertSame( array( 'P1' => 1, 'P2' => 3 ), json_decode( $b->samenvatting, true ) );
		$this->rest( 'POST', '/briefings', array( 'inhoud_md' => 'Tweede run' ) );
		global $wpdb;
		$this->assertSame( '1', (string) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'briefings' ) . ' WHERE datum = %s', Briefing::vandaag() ) ), 'Eén briefing per dag.' );
		$this->assertSame( 'Tweede run', Briefing::van( Briefing::vandaag() )->inhoud_md );
		$this->assertSame( Briefing::vandaag(), Briefing::laatste_status()['datum'] );

		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/briefings', array( 'inhoud_md' => 'x' ) )->get_status() );
	}

	public function test_markdown_is_veilig(): void {
		$html = Briefing::html( "## Kop <b>\n- **vet** `code` T-1031\n- tweede\n\ntekst & meer" );
		$this->assertStringContainsString( '<h3>Kop &lt;b&gt;</h3>', $html );
		$this->assertStringContainsString( '<strong>vet</strong>', $html );
		$this->assertStringContainsString( '<code>code</code>', $html );
		$this->assertStringContainsString( '/team/support/T-1031', $html );
		$this->assertSame( 1, substr_count( $html, '<ul>' ) );
		$this->assertStringContainsString( '<p>tekst &amp; meer</p>', $html );
	}

	public function test_briefing_account_logt_niet_in_met_wachtwoord(): void {
		$u = $this->gebruiker( Roles::BRIEFING );
		wp_set_password( 'geheim-wachtwoord-123', $u->ID );
		$res = Inloggen::met_wachtwoord( $u->user_email, 'geheim-wachtwoord-123', '', '10.0.0.' . wp_rand( 1, 250 ) );
		$this->assertInstanceOf( \WP_Error::class, $res );
		$this->assertSame( 'mrw_inloggen_mislukt', $res->get_error_code() );
	}

	public function test_context_snel_met_veel_kaarten(): void {
		$a = $this->klant( 'Bakkerij Veel' );
		for ( $i = 0; $i < 150; $i++ ) {
			$this->ticket( $a['klant_id'], 'Ticket ' . $i );
		}
		$u     = $this->briefing();
		$start = microtime( true );
		$data  = Briefing::context( $u );
		$this->assertLessThan( 2.0, microtime( true ) - $start );
		$this->assertGreaterThanOrEqual( 150, count( $data['tickets'] ) );
	}

	public function test_dagplan_en_scherm(): void {
		$a  = $this->klant( 'Bakkerij Dagplan' );
		$t1 = $this->ticket( $a['klant_id'], 'Checkout kapot' );
		$t2 = $this->ticket( $a['klant_id'], 'Formulier stuk' );
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'prioriteit' => 'P3' ), array( 'id' => $t1->id ) );
		$this->briefing();
		$this->rest( 'PUT', '/kaarten/' . $t1->nummer . '/beoordeling', array( 'ai_prioriteit' => 'P1', 'ai_toelichting' => 'Omzet stopt.' ) );

		$this->assertSame( 400, $this->rest( 'POST', '/briefings', array( 'inhoud_md' => 'x', 'dagplan' => array( array( 'nummer' => 'X-1' ) ) ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', '/briefings', array( 'inhoud_md' => 'x', 'dagplan' => array( 'a' => array( 'nummer' => $t1->nummer ) ) ) )->get_status() );
		$plan = array(
			array( 'nummer' => $t2->nummer, 'minuten' => 30, 'waarom' => 'Leads <b>stoppen</b>', 'aanpak' => 'Testinzending' ),
			array( 'nummer' => $t1->nummer, 'minuten' => 9999, 'aanpak' => array( 'Log', 'Sleutel', '', 'Mails' ) ),
			array( 'nummer' => 'T-99999', 'minuten' => 10 ),
			array( 'nummer' => $t2->nummer, 'minuten' => 5 ),
		);
		$this->assertSame( 201, $this->rest( 'POST', '/briefings', array( 'inhoud_md' => '## Vandaag', 'dagplan' => $plan ) )->get_status() );
		$this->assertSame( 640, json_decode( Briefing::van( Briefing::vandaag() )->samenvatting, true )['minuten_ingepland'], 'Begrensd op 600 per kaart.' );

		$this->assertNull( Briefing::scherm( $this->gebruiker( Roles::KLANT ) ) );
		$this->assertNull( Briefing::scherm( $this->gebruiker( Roles::BRIEFING ) ) );
		$mw = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $mw->ID );
		$s = Briefing::scherm( $mw );
		$this->assertFalse( $s['afgeleid'] );
		$this->assertSame( array( $t2->nummer, $t1->nummer ), array_column( $s['plan'], 'nummer' ), 'Onbekende en dubbele kaarten vallen weg.' );
		$this->assertSame( 'Leads stoppen', $s['plan'][0]['waarom'] );
		$this->assertSame( array( 'Log', 'Sleutel', 'Mails' ), $s['plan'][1]['aanpak'] );
		$this->assertSame( array( 'P3', 'P1' ), array( $s['plan'][1]['prio'], $s['plan'][1]['voorstel'] ) );
		$this->assertSame( 630, $s['minuten'] );
		$this->assertNotNull( $s['briefing'] );

		// Eigen volgorde, alleen voor het team.
		$res = $this->rest( 'PUT', '/briefing/volgorde', array( 'nummers' => array( $t1->nummer, $t2->nummer, 'onzin' ) ) );
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( array( $t1->nummer, $t2->nummer ), $res->get_data()['nummers'] );
		$this->assertSame( array( $t1->nummer, $t2->nummer ), array_column( Briefing::scherm( $mw )['plan'], 'nummer' ) );
		$this->briefing();
		$this->assertSame( 403, $this->rest( 'PUT', '/briefing/volgorde', array( 'nummers' => array() ) )->get_status() );
		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'PUT', '/briefing/volgorde', array( 'nummers' => array() ) )->get_status() );
	}

	public function test_scherm_zonder_briefing_leidt_af_uit_voorstellen(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::tabel( 'briefings' ) . ' WHERE datum = %s', Briefing::vandaag() ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$a  = $this->klant( 'Bakkerij Afleiding' );
		$t1 = $this->ticket( $a['klant_id'] );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'ai_prioriteit' => 'P1', 'prioriteit' => 'P4' ), array( 'id' => $t1->id ) );
		$mw = $this->gebruiker( Roles::MEDEWERKER );
		$s  = Briefing::scherm( $mw );
		$this->assertNull( $s['briefing'] );
		$this->assertTrue( $s['afgeleid'] );
		$this->assertContains( $t1->nummer, array_column( $s['plan'], 'nummer' ) );
		$this->assertSame( 'P1', $s['plan'][0]['voorstel'], 'P1-voorstellen staan bovenaan.' );
	}
}
