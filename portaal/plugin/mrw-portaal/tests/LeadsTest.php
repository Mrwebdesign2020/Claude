<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Repositories\KlantRepository;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Leads;
use MrwPortaal\Services\Project;
use MrwPortaal\Services\Sjablonen;

/** Fase 4 — webhook (HMAC), koppeling, dubbele inzendingen, handmatige lead, omzetten (T14), rechten. */
final class LeadsTest extends TestCase {

	private const GEHEIM = 'mrwl_testgeheim_0123456789';

	protected function setUp(): void {
		parent::setUp();
		update_option( Leads::OPTIE, array( 'geheim' => self::GEHEIM ), false );
	}

	private function team( string $rol = Roles::MEDEWERKER ): \WP_User {
		$u = $this->gebruiker( $rol );
		wp_set_current_user( $u->ID );
		return $u;
	}

	private function inbound( string $body, ?string $tijd = null, ?string $sig = null ): \WP_REST_Response {
		$tijd    = $tijd ?? (string) time();
		$request = new \WP_REST_Request( 'POST', '/mrw/v1/leads/inbound' );
		$request->set_body( $body );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_header( 'X-MRW-Timestamp', $tijd );
		$request->set_header( 'X-MRW-Signature', $sig ?? Leads::handtekening( $tijd, $body, self::GEHEIM ) );
		return rest_do_request( $request );
	}

	private function tel( string $tabel, string $waar = '1=1' ): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Schema::tabel( $tabel ) . " WHERE $waar" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	private function kaart( string $nummer ): object {
		global $wpdb;
		return KaartRepository::vind( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE nummer = %s', $nummer ) ) );
	}

	private function uniek(): string {
		return 'lead' . strtolower( wp_generate_password( 6, false, false ) );
	}

	public function test_handtekening_tijd_en_dubbel(): void {
		$this->vang_mail();
		$naam  = $this->uniek();
		$body  = wp_json_encode( array( 'naam' => 'Sanne de Wit', 'bedrijf' => 'Bloemist ' . $naam, 'email' => "$naam@voorbeeld.nl", 'url' => "https://www.$naam.nl/", 'score' => '42', 'utm_source' => 'google', 'paginasnelheid' => 'traag' ) );
		$leads = $this->tel( 'kaarten', "type = 'lead'" );
		$inz   = $this->tel( 'lead_inzendingen' );

		// Foute handtekening, oude tijd, geen geheim: 401 en niets opgeslagen.
		$this->assertSame( 401, $this->inbound( $body, null, 'sha256=' . str_repeat( 'a', 64 ) )->get_status() );
		$oud = (string) ( time() - 301 );
		$this->assertSame( 401, $this->inbound( $body, $oud, Leads::handtekening( $oud, $body, self::GEHEIM ) )->get_status() );
		$this->assertSame( 401, $this->inbound( $body . ' ', null, Leads::handtekening( (string) time(), $body, self::GEHEIM ) )->get_status() );
		$this->assertSame( $leads, $this->tel( 'kaarten', "type = 'lead'" ) );
		$this->assertSame( $inz, $this->tel( 'lead_inzendingen' ) );

		$res = $this->inbound( $body );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$this->assertSame( 'verwerkt', $res->get_data()['status'] );
		$k = $this->kaart( $res->get_data()['nummer'] );
		$v = Leads::lees_velden( $k );
		$this->assertSame( 'lead', $k->type );
		$this->assertStringStartsWith( 'L-', $k->nummer );
		$this->assertSame( 'Bloemist ' . $naam, $k->titel );
		$this->assertSame( "$naam.nl", $v['website'] );
		$this->assertSame( 42, $v['score'] );
		$this->assertSame( 'scanformulier', $v['bron'] );
		$this->assertSame( 'google', $v['utm'] );
		$this->assertStringContainsString( 'paginasnelheid', $k->omschrijving );
		global $wpdb;
		$this->assertSame( 'nieuw_binnen', $wpdb->get_var( $wpdb->prepare( 'SELECT sleutel FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE id = %d', $k->kolom_id ) ) );
		$this->assertNotEmpty( array_filter( $this->mails, static fn( $m ) => str_contains( $m['subject'], $k->nummer ) ) );

		// Zelfde e-mail + website (andere schrijfwijze) binnen 24 uur: dubbel, geen nieuwe kaart.
		$zelfde = wp_json_encode( array( 'email' => strtoupper( "$naam@voorbeeld.nl" ), 'url' => "http://$naam.nl" ) );
		$res2   = $this->inbound( $zelfde );
		$this->assertSame( 200, $res2->get_status() );
		$this->assertSame( array( 'status' => 'dubbel', 'nummer' => $k->nummer ), $res2->get_data() );
		$this->assertSame( $leads + 1, $this->tel( 'kaarten', "type = 'lead'" ) );

		// Geen JSON: WordPress weigert al vóór de callback. Geen e-mail/website: opgeslagen als fout.
		$this->assertSame( 400, $this->inbound( 'geen json' )->get_status() );
		$nu   = (string) time();
		$weg  = Leads::ontvang( 'geen json', $nu, Leads::handtekening( $nu, 'geen json', self::GEHEIM ) );
		$this->assertSame( 400, $weg->get_error_data()['status'] );
		$this->assertSame( 422, $this->inbound( wp_json_encode( array( 'naam' => 'Alleen naam' ) ) )->get_status() );
		$statussen = array_reverse( $wpdb->get_col( 'SELECT status FROM ' . Schema::tabel( 'lead_inzendingen' ) . ' ORDER BY id DESC LIMIT 4' ) );
		$this->assertSame( array( 'verwerkt', 'dubbel', 'fout', 'fout' ), $statussen );
	}

	public function test_koppeling_en_instellingen(): void {
		$this->team();
		$this->assertSame( 403, $this->rest( 'GET', '/instellingen/scanformulier' )->get_status() );

		$this->team( Roles::BEHEERDER );
		$scherm = $this->rest( 'GET', '/instellingen/scanformulier' )->get_data();
		$this->assertTrue( $scherm['heeft_geheim'] );
		$this->assertSame( substr( self::GEHEIM, -4 ), $scherm['geheim_eind'] );
		$this->assertStringNotContainsString( self::GEHEIM, wp_json_encode( $scherm ) );
		$this->assertStringContainsString( 'leads/inbound', $scherm['endpoint'] );
		$this->assertStringContainsString( 'X-MRW-Signature', $scherm['snippet'] );

		$nieuw = $this->rest( 'POST', '/instellingen/scanformulier/geheim' );
		$this->assertSame( 201, $nieuw->get_status() );
		$this->assertStringStartsWith( 'mrwl_', $nieuw->get_data()['geheim'] );
		$this->assertSame( $nieuw->get_data()['geheim'], Leads::instelling()['geheim'] );

		$fout = $this->rest( 'PUT', '/instellingen/scanformulier/koppeling', array( 'koppeling' => array( 'email' => 'mail adres', 'website' => '' ) ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertArrayHasKey( 'email', (array) $fout->get_data()['velden'] );

		$ok = $this->rest( 'PUT', '/instellingen/scanformulier/koppeling', array( 'koppeling' => array( 'email' => 'contact.mail', 'website' => 'site', 'bedrijf' => 'firma', 'score' => 'scan.score', 'naam' => '' ) ) );
		$this->assertSame( 200, $ok->get_status() );
		$u   = $this->uniek();
		$res = Leads::verwerk( array( 'firma' => 'Garage ' . $u, 'site' => "$u.nl", 'naam' => 'Niet gekoppeld', 'contact' => array( 'mail' => "$u@garage.nl" ), 'scan' => array( 'score' => 130 ) ) );
		$v   = Leads::lees_velden( $this->kaart( $res['nummer'] ) );
		$this->assertSame( "$u@garage.nl", $v['email'] );
		$this->assertSame( 100, $v['score'] );
		$this->assertArrayNotHasKey( 'naam', $v );
		$this->assertSame( 'verwerkt', $this->rest( 'GET', '/instellingen/scanformulier' )->get_data()['inzendingen'][0]['status'] );
	}

	public function test_handmatige_lead_en_wijzigen(): void {
		$a = $this->klant( 'Klant Lead' );
		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/leads', array( 'bedrijf' => 'x' ) )->get_status() );

		$this->team();
		$fout = $this->rest( 'POST', '/leads', array( 'email' => 'geen-mail', 'website' => 'niet een site', 'bron' => 'raar', 'kolom' => 'gewonnen' ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertEqualsCanonicalizing( array( 'email', 'website', 'bron', 'kolom', 'bedrijf' ), array_keys( (array) $fout->get_data()['velden'] ) );

		$res = $this->rest( 'POST', '/leads', array( 'bedrijf' => 'Kapsalon Knip', 'website' => 'https://kapsalonknip.nl', 'bron' => 'doorverwijzing', 'waarde' => '2.500', 'kolom' => 'contact_gelegd', 'aan_mij' => true, 'notitie' => 'Via Jan.' ) );
		$this->assertSame( 201, $res->get_status() );
		$k = $this->kaart( $res->get_data()['nummer'] );
		$this->assertSame( 2500.0, (float) Leads::lees_velden( $k )['waarde'] );

		$bord = Bord::voor( wp_get_current_user(), 'leads', 'mijn' );
		$kol  = array_values( array_filter( $bord['kolommen'], static fn( $c ) => 'contact_gelegd' === $c['sleutel'] ) )[0];
		$hier = array_values( array_filter( $kol['kaarten'], static fn( $c ) => $c['nummer'] === $k->nummer ) )[0];
		$this->assertSame( 'Doorverwijzing', $hier['lead']['bron_label'] );
		$this->assertSame( 'kapsalonknip.nl', $hier['lead']['website'] );

		$this->assertSame( 400, $this->rest( 'PATCH', '/kaarten/' . $k->nummer . '/lead', array( 'score' => '120' ) )->get_status() );
		$ok = $this->rest( 'PATCH', '/kaarten/' . $k->nummer . '/lead', array( 'score' => '64', 'email' => 'Info@KapsalonKnip.nl' ) );
		$this->assertSame( 200, $ok->get_status() );
		$this->assertSame( 64, $ok->get_data()['lead']['score'] );
		$this->assertSame( 'info@kapsalonknip.nl', $ok->get_data()['lead']['email'] );
		$this->assertSame( 'wijzigde de leadgegevens', $ok->get_data()['logboek'][0]['wat'] );
	}

	public function test_omzetten_naar_nieuwe_klant(): void {
		$this->vang_mail();
		$leider = $this->gebruiker( Roles::MEDEWERKER );
		$me     = $this->team();
		$u      = $this->uniek();
		$lead   = $this->kaart( Leads::verwerk( array( 'bedrijf' => "Bakkerij $u", 'naam' => 'Piet van Dam', 'email' => "$u@bakkerij.nl", 'url' => "$u.nl", 'score' => 38 ) )['nummer'] );
		$this->rest( 'POST', '/kaarten/' . $lead->nummer . '/berichten', array( 'tekst' => 'Wil vóór de zomer live.' ) );
		$sjabloon = Sjablonen::alle()[0];
		$this->mails = array();

		$fout = $this->rest( 'POST', '/kaarten/' . $lead->nummer . '/omzetten', array( 'klantnaam' => '', 'titel' => '', 'email' => $me->user_email, 'uren_begroot' => 'veel', 'leider' => 999999 ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertEqualsCanonicalizing( array( 'klantnaam', 'titel', 'email', 'uren_begroot', 'leider' ), array_keys( (array) $fout->get_data()['velden'] ) );
		$this->assertArrayNotHasKey( 'project', Leads::lees_velden( KaartRepository::vind( (int) $lead->id ) ) );

		$res = $this->rest(
			'POST',
			'/kaarten/' . $lead->nummer . '/omzetten',
			array(
				'klantnaam'    => "Bakkerij $u",
				'email'        => "$u@bakkerij.nl",
				'titel'        => "Bakkerij $u — nieuwe website",
				'sjabloon'     => $sjabloon['id'],
				'uren_begroot' => '40',
				'deadline'     => '2027-04-01',
				'leider'       => $leider->ID,
				'uitnodigen'   => true,
			)
		);
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$p = $this->kaart( $res->get_data()['nummer'] );
		$this->assertSame( 'project', $p->type );
		$this->assertSame( (int) $lead->id, (int) $p->parent_id );
		$this->assertEqualsWithDelta( 40.0, (float) $p->uren_begroot, 0.001 );
		$this->assertCount( count( $sjabloon['punten'] ), Project::checklist( (int) $p->id ) );
		$this->assertSame( array( $leider->ID ), array_column( Bord::toegewezen( array( (int) $p->id ) )[ (int) $p->id ] ?? array(), 'id' ) );
		$this->assertStringContainsString( $lead->nummer, $p->omschrijving );
		$this->assertSame( 1, $this->tel( 'berichten', 'kaart_id = ' . (int) $p->id ) );

		$klant = KlantRepository::vind( (int) $p->klant_id );
		$this->assertSame( "Bakkerij $u", $klant->naam );
		$contact = get_user_by( 'email', "$u@bakkerij.nl" );
		$this->assertTrue( Roles::is_klant( $contact ) );
		$this->assertSame( (int) $p->klant_id, (int) KlantRepository::voor_gebruiker( $contact->ID )->id );
		$this->assertSame( 'Piet', $contact->first_name );
		global $wpdb;
		$this->assertSame( "$u.nl", $wpdb->get_var( $wpdb->prepare( 'SELECT domein FROM ' . Schema::tabel( 'websites' ) . ' WHERE id = %d', $p->website_id ) ) );
		$this->assertNotEmpty( array_filter( $this->mails, static fn( $m ) => $m['to'] === "$u@bakkerij.nl" ) );

		$nu = KaartRepository::vind( (int) $lead->id );
		$this->assertSame( 'gewonnen', $wpdb->get_var( $wpdb->prepare( 'SELECT sleutel FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE id = %d', $nu->kolom_id ) ) );
		$this->assertNotNull( $nu->gesloten_op );
		$this->assertSame( $p->nummer, Leads::lees_velden( $nu )['project'] );
		$this->assertContains( 'zette de lead om naar project ' . $p->nummer, array_column( $this->rest( 'GET', '/kaarten/' . $lead->nummer )->get_data()['logboek'], 'wat' ) );

		// Nog een keer omzetten kan niet.
		$this->assertSame( 409, $this->rest( 'POST', '/kaarten/' . $lead->nummer . '/omzetten', array( 'klantnaam' => 'x', 'titel' => 'y' ) )->get_status() );
		// De lead telt op het bord in Gewonnen (deze maand).
		$gewonnen = array_values( array_filter( Bord::voor( wp_get_current_user(), 'leads' )['kolommen'], static fn( $c ) => 'gewonnen' === $c['sleutel'] ) )[0];
		$this->assertGreaterThanOrEqual( 1, $gewonnen['aantal'] );
	}

	public function test_omzetten_naar_bestaande_klant_zonder_winnen(): void {
		$a    = $this->klant( 'Bestaande Klant BV' );
		$this->website( $a['klant_id'], 'bestaandeklant.nl' );
		$this->team();
		$lead = $this->kaart( $this->rest( 'POST', '/leads', array( 'bedrijf' => 'Bestaande Klant BV', 'website' => 'bestaandeklant.nl', 'bron' => 'telefoon' ) )->get_data()['nummer'] );
		$klanten = $this->tel( 'klanten' );

		$this->assertSame( 400, $this->rest( 'POST', '/kaarten/' . $lead->nummer . '/omzetten', array( 'klant' => 'bestaand', 'klant_id' => 0, 'titel' => 'Webshop' ) )->get_status() );
		$res = $this->rest( 'POST', '/kaarten/' . $lead->nummer . '/omzetten', array( 'klant' => 'bestaand', 'klant_id' => $a['klant_id'], 'titel' => 'Webshop', 'checklist' => false, 'meenemen' => false, 'winnen' => false ) );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$p = $this->kaart( $res->get_data()['nummer'] );
		$this->assertSame( $a['klant_id'], (int) $p->klant_id );
		$this->assertNotNull( $p->website_id );
		$this->assertSame( $klanten, $this->tel( 'klanten' ) );
		$this->assertSame( array(), Project::checklist( (int) $p->id ) );
		$this->assertNull( KaartRepository::vind( (int) $lead->id )->gesloten_op );

		// Klant mag niets met leads.
		wp_set_current_user( $a['user']->ID );
		$this->assertContains( $this->rest( 'GET', '/kaarten/' . $lead->nummer )->get_status(), array( 403, 404 ) );
		$this->assertSame( 403, $this->rest( 'POST', '/kaarten/' . $lead->nummer . '/omzetten', array( 'titel' => 'x' ) )->get_status() );
	}
}
