<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Bestanden;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Leads;
use MrwPortaal\Services\Verwijderen;

/** 0.19.0 — Kaarten verwijderen (alleen beheer) en de weergave Afgerond. */
final class VerwijderenTest extends TestCase {

	private function tel( string $tabel, string $waar ): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Schema::tabel( $tabel ) . ' WHERE ' . $waar ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	private function tijd( object $kaart, int $user_id, int $minuten, ?string $gefactureerd = null ): void {
		global $wpdb;
		$wpdb->insert(
			Schema::tabel( 'tijdregels' ),
			array(
				'kaart_id'        => (int) $kaart->id,
				'user_id'         => $user_id,
				'start_op'        => gmdate( 'Y-m-d H:i:s', time() - 7200 ),
				'eind_op'         => gmdate( 'Y-m-d H:i:s', time() - 7200 + $minuten * 60 ),
				'minuten'         => $minuten,
				'omschrijving'    => 'Test',
				'gefactureerd_op' => $gefactureerd,
			)
		);
	}

	public function test_alleen_beheer_en_alles_gaat_mee(): void {
		global $wpdb;
		$a      = $this->klant( 'Bakkerij Weg' );
		$mw     = $this->gebruiker( Roles::MEDEWERKER );
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$k      = $this->ticket( $a['klant_id'], 'Testticket om te verwijderen' );
		$id     = (int) $k->id;

		wp_set_current_user( $mw->ID );
		$bijlage = $this->upload( 'scherm.png', $this->png() )->get_data()['id'];
		$this->assertSame( 201, $this->rest( 'POST', '/kaarten/' . $k->nummer . '/berichten', array( 'tekst' => 'Notitie', 'bijlagen' => array( $bijlage ) ) )->get_status() );
		$this->tijd( $k, $mw->ID, 45 );
		$wpdb->insert( Schema::tabel( 'kaart_toewijzingen' ), array( 'kaart_id' => $id, 'user_id' => $mw->ID ) );
		$wpdb->insert( Schema::tabel( 'kaart_labels' ), array( 'kaart_id' => $id, 'label_id' => 987654 ) );
		$pad = Bestanden::volledig_pad( $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'bijlagen' ) . ' WHERE id = %d', $bijlage ) ) );
		$this->assertFileExists( $pad );

		$g = Verwijderen::gevolgen( $k );
		$this->assertSame( 1, $g['berichten'] );
		$this->assertSame( 1, $g['bijlagen'] );
		$this->assertSame( 45, $g['minuten'] );
		$this->assertFalse( $g['gefactureerd'] );

		// Medewerker, klant en uitgelogd mogen niet.
		$this->assertSame( 403, $this->rest( 'DELETE', '/kaarten/' . $k->nummer )->get_status() );
		wp_set_current_user( $a['user']->ID );
		$this->assertContains( $this->rest( 'DELETE', '/kaarten/' . $k->nummer )->get_status(), array( 403, 404 ) );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'DELETE', '/kaarten/' . $k->nummer )->get_status() );
		$this->assertNotNull( KaartRepository::vind( $id ), 'nog niets weg' );

		wp_set_current_user( $beheer->ID );
		$this->assertSame( 204, $this->rest( 'DELETE', '/kaarten/' . $k->nummer )->get_status() );
		$this->assertNull( KaartRepository::vind( $id ) );
		foreach ( array( 'berichten', 'activiteit', 'tijdregels', 'kaart_toewijzingen', 'kaart_labels' ) as $tabel ) {
			$this->assertSame( 0, $this->tel( $tabel, 'kaart_id = ' . $id ), "$tabel is leeg" );
		}
		$this->assertSame( 0, $this->tel( 'bijlagen', 'id = ' . (int) $bijlage ) );
		$this->assertFileDoesNotExist( $pad, 'het bestand is ook weg' );
		$this->assertSame( 404, $this->rest( 'GET', '/kaarten/' . $k->nummer )->get_status() );
		$this->assertSame( 404, $this->rest( 'DELETE', '/kaarten/' . $k->nummer )->get_status() );
		$this->assertSame( $k->nummer, Verwijderen::log()[0]['nummer'] );
		$this->assertSame( $beheer->display_name, Verwijderen::log()[0]['wie'] );

		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 404, $this->rest( 'GET', '/tickets/' . $k->nummer )->get_status(), 'de klant ziet het ticket niet meer' );
	}

	public function test_gefactureerde_uren_blokkeren(): void {
		$a      = $this->klant( 'Bakkerij Factuur' );
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		$k      = $this->ticket( $a['klant_id'] );
		$this->tijd( $k, $beheer->ID, 30, gmdate( 'Y-m-d H:i:s' ) );

		wp_set_current_user( $beheer->ID );
		$res = $this->rest( 'DELETE', '/kaarten/' . $k->nummer );
		$this->assertSame( 409, $res->get_status() );
		$this->assertSame( 'mrw_gefactureerd', $res->get_data()['code'] );
		$this->assertNotNull( KaartRepository::vind( (int) $k->id ) );
		$this->assertSame( 1, $this->tel( 'tijdregels', 'kaart_id = ' . (int) $k->id ) );
		$this->assertSame( 30, Verwijderen::gevolgen( $k )['gefactureerd_minuten'] );

		// 0.20.0: bewust aangevinkt, dan gaan de gefactureerde uren mee.
		$mw = $this->gebruiker( Roles::MEDEWERKER );
		wp_set_current_user( $mw->ID );
		$this->assertSame( 403, $this->rest( 'DELETE', '/kaarten/' . $k->nummer, array( 'ook_gefactureerd' => true ) )->get_status() );
		wp_set_current_user( $beheer->ID );
		$this->assertSame( 204, $this->rest( 'DELETE', '/kaarten/' . $k->nummer, array( 'ook_gefactureerd' => true ) )->get_status() );
		$this->assertNull( KaartRepository::vind( (int) $k->id ) );
		$this->assertSame( 0, $this->tel( 'tijdregels', 'kaart_id = ' . (int) $k->id ) );
		$this->assertSame( 30, Verwijderen::log()[0]['gefactureerde_minuten'] );
	}

	public function test_verwijzende_kaarten_blijven(): void {
		$a      = $this->klant( 'Bakkerij Project' );
		$beheer = $this->gebruiker( Roles::BEHEERDER );
		wp_set_current_user( $beheer->ID );
		$u     = wp_generate_password( 6, false, false );
		$lead  = KaartRepository::vind( (int) $this->id_van( Leads::verwerk( array( 'bedrijf' => "Lead $u", 'email' => "$u@lead.example", 'url' => "$u.example" ) )['nummer'] ) );
		$p_id  = KaartRepository::maak( array_merge( $this->kolom( 'projecten', 'intake' ), array( 'type' => 'project', 'klant_id' => $a['klant_id'], 'titel' => 'Website', 'parent_id' => (int) $lead->id, 'velden' => wp_json_encode( array( 'lead' => $lead->nummer ) ) ) ) );
		$p     = KaartRepository::vind( $p_id );
		global $wpdb;
		$v = json_decode( (string) $lead->velden, true ) ?: array();
		$v['project'] = $p->nummer;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'velden' => wp_json_encode( $v ) ), array( 'id' => (int) $lead->id ) );
		$t = $this->ticket( $a['klant_id'], 'Hoort bij project' );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'parent_id' => $p_id ), array( 'id' => (int) $t->id ) );

		$this->assertSame( 1, Verwijderen::gevolgen( $p )['tickets'] );
		$this->assertSame( 204, $this->rest( 'DELETE', '/kaarten/' . $p->nummer )->get_status() );
		$this->assertNull( KaartRepository::vind( (int) $t->id )->parent_id, 'het ticket blijft, los van het project' );
		$this->assertArrayNotHasKey( 'project', Leads::lees_velden( KaartRepository::vind( (int) $lead->id ) ), 'de lead kan opnieuw worden omgezet' );

		// Andersom: een lead weg, het project blijft.
		$p2 = KaartRepository::maak( array_merge( $this->kolom( 'projecten', 'intake' ), array( 'type' => 'project', 'klant_id' => $a['klant_id'], 'titel' => 'Tweede', 'parent_id' => (int) $lead->id ) ) );
		$this->assertSame( 204, $this->rest( 'DELETE', '/kaarten/' . $lead->nummer )->get_status() );
		$this->assertNotNull( KaartRepository::vind( $p2 ) );
		$this->assertNull( KaartRepository::vind( $p2 )->parent_id );
	}

	public function test_weergave_afgerond(): void {
		global $wpdb;
		$a    = $this->klant( 'Bakkerij Klaar' );
		$mw   = $this->gebruiker( Roles::MEDEWERKER );
		$u    = wp_generate_password( 6, false, false );
		$open = $this->ticket( $a['klant_id'], "Nog open $u" );
		$klaar = $this->ticket( $a['klant_id'], "Opgelost $u" );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'kolom_id' => $this->kolom( 'support', 'opgelost' )['kolom_id'], 'gesloten_op' => gmdate( 'Y-m-d H:i:s', strtotime( '-40 days' ) ) ), array( 'id' => (int) $klaar->id ) );

		$res = Bord::afgerond( $mw, 'support', $u );
		$this->assertSame( array( $klaar->nummer ), array_column( $res['kaarten'], 'nummer' ), 'alleen de afgeronde, ook als het langer dan een week geleden is' );
		$this->assertSame( 'opgelost', $res['kaarten'][0]['status']['sleutel'] );
		$this->assertSame( array(), Bord::afgerond( $mw, 'projecten', $u )['kaarten'] );
		$this->assertSame( array( $klaar->nummer ), array_column( Bord::afgerond( $mw, 'support', $klaar->nummer )['kaarten'], 'nummer' ), 'zoeken op nummer' );
		$this->assertSame( array( $klaar->nummer ), array_column( Bord::afgerond( $mw, 'support', 'Bakkerij Klaar' )['kaarten'], 'nummer' ), 'zoeken op klant' );
		$this->assertNull( Bord::afgerond( $a['user'], 'support' ), 'de klant niet' );

		wp_set_current_user( $mw->ID );
		$rest = $this->rest( 'GET', '/borden/support/afgerond', array( 'q' => $u ) );
		$this->assertSame( 200, $rest->get_status() );
		$this->assertCount( 1, $rest->get_data()['kaarten'] );
		wp_set_current_user( $a['user']->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/borden/support/afgerond' )->get_status() );
		unset( $open );
	}

	private function id_van( string $nummer ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE nummer = %s', $nummer ) );
	}
}
