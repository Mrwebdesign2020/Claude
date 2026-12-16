<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Mcp\Gereedschap;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Bestanden;
use MrwPortaal\Services\ClaudeSleutels;

/** 0.22.0 — Claude-koppeling: persoonlijke sleutels en de MCP-route. */
final class ClaudeKoppelingTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		delete_option( ClaudeSleutels::OPTIE );
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_mrw_limiet_mcp%' OR option_name LIKE '_transient_timeout_mrw_limiet_mcp%'" );
		wp_cache_flush();
	}

	private function mcp( $bericht, string $sleutel = '', string $header = 'Authorization' ): \WP_REST_Response {
		$r = new \WP_REST_Request( 'POST', '/mrw/v1/mcp' );
		if ( '' !== $sleutel ) {
			$r->set_header( $header, 'Authorization' === $header ? 'Bearer ' . $sleutel : $sleutel );
		}
		$r->set_header( 'Content-Type', 'application/json' );
		$r->set_body( is_string( $bericht ) ? $bericht : wp_json_encode( $bericht ) );
		$res = rest_do_request( $r );
		wp_set_current_user( 0 );
		return $res;
	}

	private function roep( string $sleutel, string $tool, array $args = array() ): array {
		$res = $this->mcp( array( 'jsonrpc' => '2.0', 'id' => 7, 'method' => 'tools/call', 'params' => array( 'name' => $tool, 'arguments' => $args ) ), $sleutel );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		return $res->get_data()['result'];
	}

	private function sleutel( \WP_User $user ): string {
		$res = ClaudeSleutels::maak( $user, 'Test' );
		$this->assertIsArray( $res );
		return $res['sleutel'];
	}

	/** Echte bijlage in de privé-opslag. */
	private function bijlage( int $kaart_id, string $naam, string $inhoud, ?int $bericht_id = null, string $zichtbaarheid = 'klant' ): int {
		$opslag = Bestanden::sla_op( $this->bestand( $inhoud ), $naam, false );
		$this->assertIsArray( $opslag, is_wp_error( $opslag ) ? $opslag->get_error_message() : '' );
		global $wpdb;
		$wpdb->insert(
			Schema::tabel( 'bijlagen' ),
			$opslag + array(
				'kaart_id'      => $kaart_id,
				'bericht_id'    => $bericht_id,
				'geupload_door' => 1,
				'zichtbaarheid' => $zichtbaarheid,
				'aangemaakt_op' => current_time( 'mysql', true ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	protected function png( int $w = 4, int $h = 4 ): string {
		$img = imagecreatetruecolor( $w, $h );
		imagefill( $img, 0, 0, imagecolorallocate( $img, 13, 59, 59 ) );
		ob_start();
		imagepng( $img );
		return (string) ob_get_clean();
	}

	public function test_sleutels_maken_lijst_en_intrekken(): void {
		$team = $this->gebruiker( Roles::MEDEWERKER );
		$res  = ClaudeSleutels::maak( $team, 'MacBook' );
		$this->assertMatchesRegularExpression( '/^mrwc_[a-f0-9]{12}_[A-Za-z0-9]{40}$/', $res['sleutel'] );
		$this->assertSame( 'MacBook', $res['naam'] );

		$opgeslagen = wp_json_encode( get_option( ClaudeSleutels::OPTIE ) );
		$this->assertStringNotContainsString( substr( $res['sleutel'], 18 ), $opgeslagen, 'Alleen een hash, nooit de sleutel zelf.' );

		$lijst = ClaudeSleutels::lijst( $team );
		$this->assertCount( 1, $lijst );
		$this->assertSame( 'nog niet', $lijst[0]['gebruikt'] );
		$this->assertArrayNotHasKey( 'hash', $lijst[0] );

		$this->assertSame( $team->ID, ClaudeSleutels::controleer( $res['sleutel'] )->ID );
		$this->assertNotSame( 'nog niet', ClaudeSleutels::lijst( $team )[0]['gebruikt'] );
		$this->assertNull( ClaudeSleutels::controleer( substr( $res['sleutel'], 0, -1 ) . ( str_ends_with( $res['sleutel'], 'x' ) ? 'y' : 'x' ) ) );
		$this->assertNull( ClaudeSleutels::controleer( 'onzin' ) );

		$ander = $this->gebruiker( Roles::MEDEWERKER );
		$this->assertTrue( is_wp_error( ClaudeSleutels::trek_in( $ander, $res['id'] ) ), 'Andermans sleutel intrekken kan niet.' );
		$this->assertCount( 0, ClaudeSleutels::lijst( $ander ) );

		$this->assertTrue( ClaudeSleutels::trek_in( $team, $res['id'] ) );
		$this->assertNull( ClaudeSleutels::controleer( $res['sleutel'] ) );
	}

	public function test_maximaal_vijf_en_alleen_voor_het_team(): void {
		$team = $this->gebruiker( Roles::MEDEWERKER );
		for ( $i = 0; $i < ClaudeSleutels::MAX_PER_PERSOON; $i++ ) {
			$this->assertIsArray( ClaudeSleutels::maak( $team ) );
		}
		$this->assertSame( 'mrw_te_veel_sleutels', ClaudeSleutels::maak( $team )->get_error_code() );

		$klant = $this->klant( 'Bakkerij Sleutel' );
		$this->assertSame( 403, ClaudeSleutels::maak( $klant['user'] )->get_error_data()['status'] );
		$briefing = $this->gebruiker( Roles::BRIEFING );
		$this->assertTrue( is_wp_error( ClaudeSleutels::maak( $briefing ) ) );
	}

	public function test_sleutel_werkt_niet_meer_als_iemand_geen_teamlid_meer_is(): void {
		$team    = $this->gebruiker( Roles::MEDEWERKER );
		$sleutel = $this->sleutel( $team );
		$this->assertNotNull( ClaudeSleutels::controleer( $sleutel ) );
		$team->set_role( 'subscriber' );
		$this->assertNull( ClaudeSleutels::controleer( $sleutel ) );

		$ander = $this->gebruiker( Roles::MEDEWERKER );
		$s2    = $this->sleutel( $ander );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $ander->ID );
		$this->assertNull( ClaudeSleutels::controleer( $s2 ) );
		$this->assertSame( array(), array_filter( get_option( ClaudeSleutels::OPTIE ), static fn( $s ) => (int) $s['user_id'] === $ander->ID ) );
	}

	public function test_route_vraagt_een_geldige_sleutel(): void {
		$init = array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => array( 'protocolVersion' => '2025-06-18', 'capabilities' => new \stdClass(), 'clientInfo' => array( 'name' => 'test', 'version' => '1' ) ) );
		$this->assertSame( 401, $this->mcp( $init )->get_status() );
		$this->assertSame( 401, $this->mcp( $init, 'mrwc_000000000000_' . str_repeat( 'a', 40 ) )->get_status() );

		$team    = $this->gebruiker( Roles::MEDEWERKER );
		$sleutel = $this->sleutel( $team );
		$res     = $this->mcp( $init, $sleutel );
		$this->assertSame( 200, $res->get_status() );
		$data = $res->get_data();
		$this->assertSame( 1, $data['id'] );
		$this->assertSame( '2025-06-18', $data['result']['protocolVersion'] );
		$this->assertArrayHasKey( 'tools', $data['result']['capabilities'] );
		$this->assertSame( 'mrw-portaal', $data['result']['serverInfo']['name'] );

		// Ook via de eigen header (voor servers die Authorization weghalen).
		$this->assertSame( 200, $this->mcp( $init, $sleutel, 'X-Mrw-Sleutel' )->get_status() );

		// Onbekende protocolversie: de nieuwste die we kennen.
		$init['params']['protocolVersion'] = '1999-01-01';
		$this->assertSame( \MrwPortaal\Mcp\Server::PROTOCOLLEN[0], $this->mcp( $init, $sleutel )->get_data()['result']['protocolVersion'] );

		// Notificatie: 202 zonder antwoord.
		$n = $this->mcp( array( 'jsonrpc' => '2.0', 'method' => 'notifications/initialized' ), $sleutel );
		$this->assertSame( 202, $n->get_status() );
		$this->assertNull( $n->get_data() );

		// Kapotte JSON en onbekende methode.
		$this->assertSame( 400, $this->mcp( '{kapot', $sleutel )->get_status() );
		$this->assertSame( -32601, $this->mcp( array( 'jsonrpc' => '2.0', 'id' => 2, 'method' => 'iets/anders' ), $sleutel )->get_data()['error']['code'] );

		// De sleutel logt niet in voor andere routes.
		$r = new \WP_REST_Request( 'GET', '/mrw/v1/instellingen/claude' );
		$r->set_header( 'Authorization', 'Bearer ' . $sleutel );
		$this->assertSame( 401, rest_do_request( $r )->get_status() );
		$this->assertSame( 0, get_current_user_id() );

		// GET op de route: geen stroom.
		$this->assertSame( 405, rest_do_request( new \WP_REST_Request( 'GET', '/mrw/v1/mcp' ) )->get_status() );
	}

	public function test_te_veel_foute_sleutels_geeft_429(): void {
		$init = array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping' );
		for ( $i = 0; $i < \MrwPortaal\Api\McpController::LIMIET_FOUT; $i++ ) {
			$this->mcp( $init, 'mrwc_000000000000_' . str_repeat( 'b', 40 ) );
		}
		$team = $this->gebruiker( Roles::MEDEWERKER );
		$this->assertSame( 429, $this->mcp( $init, $this->sleutel( $team ) )->get_status() );
	}

	public function test_tools_lijst_en_tickets_van_een_project(): void {
		$team    = $this->gebruiker( Roles::MEDEWERKER );
		$sleutel = $this->sleutel( $team );
		$lijst   = $this->mcp( array( 'jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/list' ), $sleutel )->get_data()['result']['tools'];
		$this->assertSame( array( 'projecten', 'tickets', 'ticket', 'bijlage' ), array_column( $lijst, 'name' ) );
		foreach ( $lijst as $t ) {
			$this->assertTrue( $t['annotations']['readOnlyHint'] );
			$this->assertSame( 'object', $t['inputSchema']['type'] );
		}

		$a  = $this->klant( 'Bakkerij Koppeling' );
		$w  = $this->website( $a['klant_id'], 'bakkerijkoppeling.nl' );
		$p  = KaartRepository::vind( KaartRepository::maak( array_merge( $this->kolom( 'projecten', 'bouw' ), array( 'type' => 'project', 'klant_id' => $a['klant_id'], 'titel' => 'Nieuwe website', 'uren_begroot' => 10 ) ) ) );
		$t1 = KaartRepository::maak( array_merge( $this->kolom( 'support', 'ingepland' ), array( 'type' => 'ticket', 'klant_id' => $a['klant_id'], 'website_id' => $w, 'parent_id' => $p->id, 'titel' => 'Menu verspringt op mobiel', 'prioriteit' => 'P2', 'subtype' => 'storing' ) ) );
		$t2 = KaartRepository::maak( array_merge( $this->kolom( 'support', 'opgelost' ), array( 'type' => 'ticket', 'klant_id' => $a['klant_id'], 'parent_id' => $p->id, 'titel' => 'Logo groter', 'gesloten_op' => current_time( 'mysql', true ) ) ) );
		$los = $this->ticket( $a['klant_id'], 'Los ticket zonder project' );
		global $wpdb;
		$wpdb->insert( Schema::tabel( 'kaart_toewijzingen' ), array( 'kaart_id' => $t1, 'user_id' => $team->ID ) );

		$projecten = $this->roep( $sleutel, 'projecten', array( 'klant' => 'Koppeling' ) )['content'][0]['text'];
		$this->assertStringContainsString( $p->nummer, $projecten );
		$this->assertStringContainsString( '1 open van 2', $projecten );

		$open = $this->roep( $sleutel, 'tickets', array( 'project' => strtolower( $p->nummer ) ) )['content'][0]['text'];
		$this->assertStringContainsString( 'Menu verspringt op mobiel', $open );
		$this->assertStringContainsString( 'bakkerijkoppeling.nl', $open );
		$this->assertStringNotContainsString( 'Logo groter', $open, 'Standaard alleen open tickets.' );
		$this->assertStringNotContainsString( 'Los ticket', $open );

		$alles = $this->roep( $sleutel, 'tickets', array( 'project' => $p->nummer, 'status' => 'alles' ) )['content'][0]['text'];
		$this->assertStringContainsString( 'Logo groter', $alles );

		$mijn = $this->roep( $sleutel, 'tickets', array( 'toegewezen' => 'ik', 'klant' => 'Koppeling' ) )['content'][0]['text'];
		$this->assertStringContainsString( 'Menu verspringt', $mijn );
		$this->assertStringNotContainsString( 'Los ticket', $mijn );

		$site = $this->roep( $sleutel, 'tickets', array( 'website' => 'bakkerijkoppeling' ) )['content'][0]['text'];
		$this->assertStringContainsString( 'Menu verspringt', $site );

		$geen = $this->roep( $sleutel, 'tickets', array( 'project' => 'P-999999' ) )['content'][0]['text'];
		$this->assertStringContainsString( 'Geen project gevonden', $geen );
		$this->assertNotEmpty( $los );
		$this->assertNotEmpty( $t2 );
	}

	public function test_ticket_lezen_met_interne_notities_en_bijlagen(): void {
		$team    = $this->gebruiker( Roles::MEDEWERKER );
		$sleutel = $this->sleutel( $team );
		$a       = $this->klant( 'Bakkerij Lezen' );
		$k       = $this->ticket( $a['klant_id'], 'Contactformulier stuurt niets' );
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'omschrijving' => '<p>Sinds gisteren komt er niets binnen. Zie <a href="https://bakkerij.nl/contact">de pagina</a>.</p>', 'aangemaakt_door' => $a['user']->ID ), array( 'id' => $k->id ) );
		$bericht = BerichtRepository::maak( (int) $k->id, $team->ID, '<p>Interne notitie: <strong>SMTP</strong> controleren</p>', 'intern' );
		$beeld   = $this->bijlage( (int) $k->id, 'screenshot.png', $this->png() );
		$this->bijlage( (int) $k->id, 'log.txt', "regel 1\nregel 2", $bericht, 'intern' );

		$res  = $this->roep( $sleutel, 'ticket', array( 'nummer' => $k->nummer ) );
		$this->assertArrayNotHasKey( 'isError', $res );
		$text = $res['content'][0]['text'];
		$this->assertStringContainsString( '# ' . $k->nummer . ' · Contactformulier stuurt niets', $text );
		$this->assertStringContainsString( 'de pagina (https://bakkerij.nl/contact)', $text );
		$this->assertStringContainsString( 'interne notitie, klant ziet dit niet', $text );
		$this->assertStringContainsString( '**SMTP**', $text );
		$this->assertStringContainsString( 'id ' . $beeld . ': screenshot.png', $text );
		$this->assertStringContainsString( 'log.txt', $text );

		$fout = $this->roep( $sleutel, 'ticket', array( 'nummer' => 'T-999999' ) );
		$this->assertTrue( $fout['isError'] );
	}

	public function test_bijlagen_als_afbeelding_tekst_of_downloadlink(): void {
		$team    = $this->gebruiker( Roles::MEDEWERKER );
		$sleutel = $this->sleutel( $team );
		$a       = $this->klant( 'Bakkerij Beeld' );
		$k       = $this->ticket( $a['klant_id'] );

		$klein = $this->bijlage( (int) $k->id, 'klein.png', $this->png() );
		$res   = $this->roep( $sleutel, 'bijlage', array( 'id' => $klein ) );
		$this->assertSame( 'image', $res['content'][1]['type'] );
		$this->assertSame( 'image/png', $res['content'][1]['mimeType'] );
		$this->assertSame( $this->png(), base64_decode( $res['content'][1]['data'] ) );

		$groot = $this->bijlage( (int) $k->id, 'groot.png', $this->png( 3000, 1500 ) );
		$res   = $this->roep( $sleutel, 'bijlage', array( 'id' => $groot ) );
		$maat  = getimagesizefromstring( base64_decode( $res['content'][1]['data'] ) );
		$this->assertSame( Gereedschap::MAX_PIXELS, $maat[0], 'Verkleind tot de maximale breedte.' );
		$this->assertSame( 784, $maat[1] );
		$this->assertStringContainsString( 'Verkleind', $res['content'][0]['text'] );

		$tekst = $this->bijlage( (int) $k->id, 'notitie.txt', "Hallo\nwereld" );
		$res   = $this->roep( $sleutel, 'bijlage', array( 'id' => $tekst ) );
		$this->assertCount( 1, $res['content'] );
		$this->assertStringContainsString( "Hallo\nwereld", $res['content'][0]['text'] );

		$pdf = $this->bijlage( (int) $k->id, 'offerte.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF" );
		$res = $this->roep( $sleutel, 'bijlage', array( 'id' => $pdf ) );
		$this->assertMatchesRegularExpression( '#/mcp/bestand/' . $pdf . '\?u=' . $team->ID . '&verloopt=\d+&sig=[a-f0-9]{64}#', $res['content'][0]['text'] );
		$this->assertStringContainsString( 'curl', $res['content'][0]['text'] );

		$this->assertTrue( $this->roep( $sleutel, 'bijlage', array( 'id' => 999999 ) )['isError'] );
	}

	public function test_downloadlink_met_handtekening(): void {
		$team = $this->gebruiker( Roles::MEDEWERKER );
		$a    = $this->klant( 'Bakkerij Link' );
		$k    = $this->ticket( $a['klant_id'] );
		$id   = $this->bijlage( (int) $k->id, 'offerte.pdf', "%PDF-1.4\n%%EOF" );

		$link = Gereedschap::link( $team, $id );
		parse_str( (string) wp_parse_url( $link, PHP_URL_QUERY ), $q );
		$vraag = static function ( array $q ) use ( $id ) {
			$r = new \WP_REST_Request( 'GET', '/mrw/v1/mcp/bestand/' . $id );
			$r->set_query_params( $q );
			return rest_do_request( $r );
		};
		$res = $vraag( $q );
		$this->assertSame( 200, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$this->assertFalse( $res->get_data()['inline'], 'Altijd als download.' );

		$this->assertSame( 403, $vraag( array_merge( $q, array( 'sig' => str_repeat( '0', 64 ) ) ) )->get_status() );
		$this->assertSame( 403, $vraag( array_merge( $q, array( 'u' => $a['user']->ID ) ) )->get_status(), 'Met een andere gebruiker klopt de handtekening niet.' );
		$this->assertNull( Gereedschap::controleer_link( $id, $team->ID, (int) $q['verloopt'], $q['sig'], time() + Gereedschap::LINK_SECONDEN + 5 ), 'Verlopen.' );

		// Een klant kan geen geldige link krijgen, ook niet met een goede handtekening.
		$klantlink = Gereedschap::link( $a['user'], $id );
		parse_str( (string) wp_parse_url( $klantlink, PHP_URL_QUERY ), $kq );
		$this->assertSame( 403, $vraag( $kq )->get_status() );
	}

	public function test_sleutelbeheer_via_rest(): void {
		$team = $this->gebruiker( Roles::BEHEERDER );
		wp_set_current_user( $team->ID );
		$res = $this->rest( 'POST', '/instellingen/claude/sleutels', array( 'naam' => 'Laptop' ) );
		$this->assertSame( 201, $res->get_status() );
		$data = $res->get_data();
		$this->assertStringStartsWith( 'mrwc_', $data['nieuw']['sleutel'] );
		$this->assertStringEndsWith( '/mrw/v1/mcp', $data['url'] );
		$this->assertSame( 'Laptop', $data['sleutels'][0]['naam'] );

		$weg = $this->rest( 'DELETE', '/instellingen/claude/sleutels/' . $data['nieuw']['id'] );
		$this->assertSame( 200, $weg->get_status() );
		$this->assertSame( array(), $weg->get_data()['sleutels'] );

		$klant = $this->klant( 'Bakkerij Rest' );
		wp_set_current_user( $klant['user']->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/instellingen/claude/sleutels' )->get_status() );
	}
}
