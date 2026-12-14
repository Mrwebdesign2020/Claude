<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Instellingen;
use MrwPortaal\Services\Klanten;
use MrwPortaal\Services\TicketWeergave;

/** T15 — Instellingen, fase 1. */
final class InstellingenTest extends TestCase {

	private function beheerder(): \WP_User {
		$u = $this->gebruiker( Roles::BEHEERDER );
		wp_set_current_user( $u->ID );
		return $u;
	}

	private function sleutels( string $bord = 'support' ): array {
		return array_column( Instellingen::kolommen( $bord ), 'sleutel' );
	}

	public function test_alleen_beheer(): void {
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/instellingen/borden/support' )->get_status() );
		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		foreach ( array( 'borden/support', 'contracten', 'team', 'email', 'beveiliging' ) as $pad ) {
			$this->assertSame( 403, $this->rest( 'GET', '/instellingen/' . $pad )->get_status(), $pad );
		}
		$this->assertSame( 403, $this->rest( 'PATCH', '/instellingen/email', array( 'telefoon' => '0612345678' ) )->get_status() );
		wp_set_current_user( $this->gebruiker( Roles::KLANT )->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/instellingen/team' )->get_status() );
		$this->beheerder();
		$this->assertSame( 200, $this->rest( 'GET', '/instellingen/borden/support' )->get_status() );
	}

	public function test_klantmail_staat_standaard_op_wacht_en_opgelost(): void {
		$mail = array();
		foreach ( Instellingen::kolommen( 'support' ) as $k ) {
			if ( ! $k['eigen'] ) {
				$mail[ $k['sleutel'] ] = $k['mail_klant'];
			}
		}
		$this->assertSame( array( 'nieuw' => false, 'ingepland' => false, 'bezig' => false, 'wacht_op_klant' => true, 'opgelost' => true ), $mail );
	}

	public function test_kolom_toevoegen_hernoemen_en_verwijderen(): void {
		$this->beheerder();
		$res = $this->rest( 'POST', '/instellingen/borden/support/kolommen', array( 'naam' => 'Contrôle QA' ) );
		$this->assertSame( 201, $res->get_status() );
		$sleutels = $this->sleutels();
		$this->assertContains( 'eigen_controle_qa', $sleutels );
		$this->assertSame( 'opgelost', end( $sleutels ), 'Een nieuwe kolom komt vóór de eindkolom.' );
		$id = $res->get_data()['kolommen'][ array_search( 'eigen_controle_qa', array_column( $res->get_data()['kolommen'], 'sleutel' ), true ) ]['id'];

		$this->assertSame( 201, $this->rest( 'POST', '/instellingen/borden/support/kolommen', array( 'naam' => 'Contrôle QA' ) )->get_status() );
		$this->assertContains( 'eigen_controle_qa_2', $this->sleutels(), 'Dezelfde naam krijgt een unieke sleutel.' );
		$this->assertSame( 400, $this->rest( 'POST', '/instellingen/borden/support/kolommen', array( 'naam' => '' ) )->get_status() );

		$fout = $this->rest( 'PATCH', '/instellingen/kolommen/' . $id, array( 'mail_klant' => true ) );
		$this->assertSame( 400, $fout->get_status(), 'Klantmail zonder klantlabel kan niet.' );
		$ok = $this->rest( 'PATCH', '/instellingen/kolommen/' . $id, array( 'naam' => 'Controle', 'klant_label' => 'We testen het', 'mail_klant' => true ) );
		$this->assertSame( 200, $ok->get_status() );
		$k = Instellingen::kolommen( 'support' )[ array_search( $id, array_column( Instellingen::kolommen( 'support' ), 'id' ), true ) ];
		$this->assertSame( array( 'Controle', 'We testen het', true ), array( $k['naam'], $k['klant_label'], $k['mail_klant'] ) );
		$this->assertContains( array( 'sleutel' => 'eigen_controle_qa', 'naam' => 'Controle', 'eind' => false ), Bord::kolommen( 'support' ), 'Het bord toont de nieuwe kolom.' );

		// Systeemkolom blijft; eigen kolom met een kaart ook.
		$nieuw = $this->kolom( 'support', 'nieuw' )['kolom_id'];
		$this->assertSame( 409, $this->rest( 'DELETE', '/instellingen/kolommen/' . $nieuw )->get_status() );
		$this->assertSame( 200, $this->rest( 'PATCH', '/instellingen/kolommen/' . $nieuw, array( 'naam' => 'Binnen' ) )->get_status(), 'Hernoemen mag wel.' );
		$klant = $this->klant( 'Bakkerij T15' );
		$kaart = $this->ticket( $klant['klant_id'] );
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'kolom_id' => $id ), array( 'id' => $kaart->id ) );
		$this->assertSame( 409, $this->rest( 'DELETE', '/instellingen/kolommen/' . $id )->get_status() );
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'kolom_id' => $nieuw ), array( 'id' => $kaart->id ) );
		$this->assertSame( 200, $this->rest( 'DELETE', '/instellingen/kolommen/' . $id )->get_status() );
		$this->assertNotContains( 'eigen_controle_qa', $this->sleutels() );
	}

	public function test_volgorde_eindkolom_blijft_achteraan(): void {
		$this->beheerder();
		$kol = Instellingen::kolommen( 'support' );
		$ids = array_column( $kol, 'id' );
		$this->assertSame( 409, $this->rest( 'PUT', '/instellingen/borden/support/volgorde', array( 'ids' => array_slice( $ids, 1 ) ) )->get_status(), 'Alle kolommen moeten erin staan.' );
		$res = $this->rest( 'PUT', '/instellingen/borden/support/volgorde', array( 'ids' => array_reverse( $ids ) ) );
		$this->assertSame( 200, $res->get_status() );
		$sleutels = $this->sleutels();
		$this->assertSame( 'opgelost', end( $sleutels ) );
		$this->assertSame( array( 'wacht_op_klant', 'bezig', 'ingepland', 'nieuw' ), array_values( array_intersect( $sleutels, array( 'nieuw', 'ingepland', 'bezig', 'wacht_op_klant' ) ) ) );
	}

	public function test_statusmail_volgt_de_kolom(): void {
		$beheer = $this->beheerder();
		$res    = Instellingen::nieuwe_kolom( $beheer, 'support', array( 'naam' => 'Controle', 'klant_label' => 'We testen het' ) );
		$klant  = $this->klant( 'Bakkerij Mail' );
		$kaart  = $this->ticket( $klant['klant_id'] );
		$this->vang_mail();

		$this->assertTrue( Bord::verplaats( $beheer, $kaart, 'eigen_controle' ) );
		$this->assertSame( array(), $this->mails, 'Een nieuwe kolom mailt de klant niet vanzelf.' );

		Instellingen::wijzig_kolom( $beheer, $res['id'], array( 'mail_klant' => true ) );
		Bord::verplaats( $beheer, $kaart, 'bezig' );
		Bord::verplaats( $beheer, \MrwPortaal\Repositories\KaartRepository::vind( (int) $kaart->id ), 'eigen_controle' );
		$this->assertCount( 1, $this->mails );
		$this->assertSame( 'Je ticket ' . $kaart->nummer . ' staat op: We testen het', $this->mails[0]['subject'] );
		$this->assertStringContainsString( 'We testen het', $this->mails[0]['message'] );

		// De klant ziet een eigen kolom als stap "In behandeling".
		$stappen = TicketWeergave::voor( $klant['user'], $kaart->nummer )['stappen'];
		$this->assertSame( 'nu', $stappen[2]['stand'] );
		$this->assertSame( 'gedaan', $stappen[1]['stand'] );

		// Mail uit op "Opgelost" werkt ook.
		Instellingen::wijzig_kolom( $beheer, $this->kolom( 'support', 'opgelost' )['kolom_id'], array( 'mail_klant' => false ) );
		$this->mails = array();
		Bord::verplaats( $beheer, \MrwPortaal\Repositories\KaartRepository::vind( (int) $kaart->id ), 'opgelost' );
		$this->assertSame( array(), $this->mails );
	}

	public function test_contract_bewaren_en_beeindigen(): void {
		$this->beheerder();
		$klant = $this->klant( 'Bakkerij Contract' );
		$pad   = '/instellingen/contracten/' . $klant['klant_id'];
		$fout  = $this->rest( 'PUT', $pad, array( 'naam' => '', 'uren' => 'x', 'reactietijd' => 'snel', 'start' => '2026-13-01' ) );
		$this->assertSame( 400, $fout->get_status() );
		$this->assertEqualsCanonicalizing( array( 'naam', 'uren', 'reactietijd', 'start' ), array_keys( (array) $fout->get_data()['velden'] ) );
		$this->assertSame( 400, $this->rest( 'PUT', $pad, array( 'naam' => 'Plus', 'start' => '2026-06-01', 'eind' => '2026-01-01' ) )->get_status() );

		$this->assertSame( 200, $this->rest( 'PUT', $pad, array( 'naam' => 'Onderhoud Plus', 'uren' => '4:30', 'reactietijd' => '8', 'start' => '2026-01-01' ) )->get_status() );
		$c = Klanten::contract( $klant['klant_id'] );
		$this->assertSame( array( 'Onderhoud Plus', 4.5, 8 ), array( $c->naam, (float) $c->uren_per_maand, (int) $c->reactietijd_uren ) );

		$this->rest( 'PUT', $pad, array( 'naam' => 'Onderhoud Basis', 'uren' => '2:00' ) );
		global $wpdb;
		$this->assertSame( '1', (string) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'contracten' ) . ' WHERE klant_id = %d', $klant['klant_id'] ) ), 'Het lopende contract wordt bijgewerkt.' );
		$rij = array_values( array_filter( $this->rest( 'GET', '/instellingen/contracten' )->get_data()['klanten'], static fn( $k ) => $k['id'] === $klant['klant_id'] ) )[0];
		$this->assertSame( '2:00', $rij['contract']['uren'] );

		$this->assertSame( 200, $this->rest( 'DELETE', $pad )->get_status() );
		$this->assertNull( Klanten::contract( $klant['klant_id'] ) );
		$this->assertSame( 404, $this->rest( 'DELETE', $pad )->get_status() );

		$this->assertSame( 200, $this->rest( 'PUT', $pad . '/zichtbaar', array( 'aan' => true ) )->get_status() );
		$this->assertSame( '1', (string) \MrwPortaal\Repositories\KlantRepository::vind( $klant['klant_id'] )->uren_zichtbaar );
	}

	public function test_team_rollen_uitnodigen_intrekken(): void {
		$ik  = $this->beheerder();
		$mw  = $this->gebruiker( Roles::MEDEWERKER );
		$this->assertSame( 400, $this->rest( 'PATCH', '/instellingen/team/' . $ik->ID, array( 'rol' => Roles::MEDEWERKER ) )->get_status(), 'Niet je eigen rol.' );
		$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
		if ( $admin ) {
			$this->assertSame( 400, $this->rest( 'PATCH', '/instellingen/team/' . $admin[0]->ID, array( 'rol' => Roles::MEDEWERKER ) )->get_status(), 'De WordPress-beheerder blijft buiten schot.' );
		}
		$this->assertSame( 400, $this->rest( 'PATCH', '/instellingen/team/' . $mw->ID, array( 'rol' => 'administrator' ) )->get_status() );
		$this->assertSame( 200, $this->rest( 'PATCH', '/instellingen/team/' . $mw->ID, array( 'rol' => Roles::BEHEERDER ) )->get_status() );
		$this->assertTrue( get_userdata( $mw->ID )->has_cap( 'mrw_beheer' ) );

		$this->vang_mail();
		$fout = $this->rest( 'POST', '/instellingen/team', array( 'naam' => '', 'email' => $mw->user_email ) );
		$this->assertEqualsCanonicalizing( array( 'naam', 'email' ), array_keys( (array) $fout->get_data()['velden'] ) );
		$res = $this->rest( 'POST', '/instellingen/team', array( 'naam' => 'Sanne Bakker', 'email' => 'Sanne.T15@team.example', 'rol' => Roles::MEDEWERKER ) );
		$this->assertSame( 201, $res->get_status() );
		$sanne = get_user_by( 'email', 'sanne.t15@team.example' );
		$this->assertSame( array( Roles::MEDEWERKER ), array_values( $sanne->roles ) );
		$this->assertSame( 'Sanne Bakker', $sanne->display_name );
		$this->assertCount( 1, $this->mails );
		$this->assertStringContainsString( 'action=rp', $this->mails[0]['message'] );
		$this->assertContains( 'Sanne Bakker', array_column( $res->get_data()['team'], 'naam' ) );

		$this->assertSame( 400, $this->rest( 'DELETE', '/instellingen/team/' . $ik->ID )->get_status() );
		$this->assertSame( 200, $this->rest( 'DELETE', '/instellingen/team/' . $sanne->ID )->get_status() );
		$sanne = get_userdata( $sanne->ID );
		$this->assertFalse( Roles::is_team( $sanne ) );
		$this->assertNotNull( $sanne, 'Het account blijft bestaan, met zijn uren.' );
		$this->assertSame( 404, $this->rest( 'DELETE', '/instellingen/team/' . $sanne->ID )->get_status() );
	}

	public function test_email_instellingen(): void {
		$this->beheerder();
		$fout = $this->rest( 'PATCH', '/instellingen/email', array( 'afzender' => 'geen', 'team_melding' => 'ook geen', 'telefoon' => 'bel me' ) );
		$this->assertEqualsCanonicalizing( array( 'afzender', 'team_melding', 'telefoon' ), array_keys( (array) $fout->get_data()['velden'] ) );
		$res = $this->rest( 'PATCH', '/instellingen/email', array( 'afzender_naam' => 'MRW Support', 'team_melding' => 'Support@Team.example', 'telefoon' => '+31 85 004 3397' ) );
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( 'support@team.example', get_option( 'mrw_portaal_team_melding' ) );
		$this->assertSame( 'MRW Support', apply_filters( 'wp_mail_from_name', 'WordPress' ) );
		$this->rest( 'PATCH', '/instellingen/email', array( 'afzender_naam' => '' ) );
		$this->assertFalse( get_option( 'mrw_portaal_afzender_naam' ) );
		$this->assertSame( 'Mr. Webdesign', apply_filters( 'wp_mail_from_name', 'WordPress' ) );
	}

	public function test_beveiliging(): void {
		$ik = $this->beheerder();
		if ( ! class_exists( '\Two_Factor_Core' ) ) {
			$res = $this->rest( 'PATCH', '/instellingen/beveiliging', array( 'verplicht' => true ) );
			$this->assertSame( 400, $res->get_status() );
			$this->assertSame( 'mrw_2fa_plugin', $res->get_data()['code'] );
			$this->assertFalse( (bool) get_option( 'mrw_2fa_verplicht' ) );
		}
		$this->assertSame( 200, $this->rest( 'PATCH', '/instellingen/beveiliging', array( 'verplicht' => false ) )->get_status() );

		$mw     = $this->gebruiker( Roles::MEDEWERKER );
		$tokens = \WP_Session_Tokens::get_instance( $mw->ID );
		$tokens->create( time() + 3600 );
		$tokens->create( time() + 3600 );
		$rij = array_values( array_filter( $this->rest( 'GET', '/instellingen/beveiliging' )->get_data()['team'], static fn( $u ) => $u['id'] === $mw->ID ) )[0];
		$this->assertSame( 2, $rij['sessies'] );
		$this->assertFalse( $rij['twee_stap'] );
		$this->assertSame( 200, $this->rest( 'POST', '/instellingen/team/' . $mw->ID . '/uitloggen' )->get_status() );
		$this->assertSame( array(), \WP_Session_Tokens::get_instance( $mw->ID )->get_all() );
		$this->assertSame( 404, $this->rest( 'POST', '/instellingen/team/' . $this->gebruiker( Roles::KLANT )->ID . '/uitloggen' )->get_status() );
	}

	public function test_briefing_koppeling(): void {
		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		$this->assertSame( 403, $this->rest( 'GET', '/instellingen/briefing' )->get_status() );
		$this->assertSame( 403, $this->rest( 'POST', '/instellingen/briefing/sleutels' )->get_status() );

		$this->beheerder();
		$res = $this->rest( 'POST', '/instellingen/briefing/account' );
		$this->assertSame( 201, $res->get_status() );
		$account = $res->get_data()['account'];
		$this->assertNotNull( $account );
		$this->assertSame( $account, $this->rest( 'POST', '/instellingen/briefing/account' )->get_data()['account'], 'Een tweede keer maakt geen nieuw account.' );
		$u = get_userdata( $account['id'] );
		$this->assertTrue( in_array( Roles::BRIEFING, $u->roles, true ) );

		$voor = count( $this->rest( 'GET', '/instellingen/briefing' )->get_data()['sleutels'] );
		$res  = $this->rest( 'POST', '/instellingen/briefing/sleutels' );
		$this->assertSame( 201, $res->get_status() );
		$nieuw = $res->get_data()['nieuw'];
		$this->assertSame( 24, strlen( str_replace( ' ', '', $nieuw['wachtwoord'] ) ) );
		$this->assertCount( $voor + 1, $res->get_data()['sleutels'] );
		$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
		add_filter( 'application_password_is_api_request', '__return_true' );
		$this->assertInstanceOf( \WP_User::class, wp_authenticate_application_password( null, $nieuw['login'], $nieuw['wachtwoord'] ) );
		remove_filter( 'application_password_is_api_request', '__return_true' );
		$uuid = end( $res->get_data()['sleutels'] )['uuid'];
		$this->assertCount( $voor, $this->rest( 'DELETE', '/instellingen/briefing/sleutels/' . $uuid )->get_data()['sleutels'] );
		$this->assertSame( 404, $this->rest( 'DELETE', '/instellingen/briefing/sleutels/' . $uuid )->get_status() );

		$mw = $this->gebruiker( Roles::MEDEWERKER );
		$d  = $this->rest( 'PUT', '/instellingen/briefing/ontvangers', array( 'ids' => array( $mw->ID ) ) )->get_data();
		$this->assertFalse( $d['standaard'] );
		$this->assertSame( array( $mw->ID ), array_map( static fn( $u ) => $u->ID, \MrwPortaal\Services\Briefing::ontvangers() ) );
		$klant = $this->gebruiker( Roles::KLANT );
		$this->assertSame( 400, $this->rest( 'PUT', '/instellingen/briefing/ontvangers', array( 'ids' => array( $klant->ID ) ) )->get_status() );
		$this->assertTrue( $this->rest( 'PUT', '/instellingen/briefing/ontvangers', array( 'ids' => array() ) )->get_data()['standaard'] );
	}
}
