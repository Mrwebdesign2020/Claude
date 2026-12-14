<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Auth\MagicLink;
use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;

final class MagicLinkTest extends TestCase {

	private function ip(): string {
		return '10.0.' . random_int( 0, 255 ) . '.' . random_int( 1, 254 );
	}

	public function test_link_werkt_een_keer(): void {
		$a   = $this->klant( 'Klant A' );
		$res = MagicLink::vraag_aan( $a['user']->user_email, $this->ip() );
		$this->assertTrue( $res['verstuurd'] );

		$this->assertSame( $a['user']->ID, MagicLink::verzilver_token( $res['token'] )->ID );
		$tweede = MagicLink::verzilver_token( $res['token'] );
		$this->assertInstanceOf( \WP_Error::class, $tweede );
		$this->assertSame( 'mrw_link_gebruikt', $tweede->get_error_code() );
	}

	public function test_verlopen_link_werkt_niet(): void {
		global $wpdb;
		$a   = $this->klant( 'Klant A' );
		$res = MagicLink::vraag_aan( $a['user']->user_email, $this->ip() );
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . Schema::tabel( 'inlogtokens' ) . ' SET verloopt_op = %s', gmdate( 'Y-m-d H:i:s', time() - 60 ) ) );
		$this->assertSame( 'mrw_link_verlopen', MagicLink::verzilver_token( $res['token'] )->get_error_code() );
	}

	public function test_alleen_hashes_in_de_database(): void {
		global $wpdb;
		$a   = $this->klant( 'Klant A' );
		$res = MagicLink::vraag_aan( $a['user']->user_email, $this->ip() );
		$rij = $wpdb->get_row( 'SELECT * FROM ' . Schema::tabel( 'inlogtokens' ) . ' ORDER BY id DESC LIMIT 1' );
		$this->assertStringNotContainsString( $res['token'], wp_json_encode( $rij ) );
		$this->assertStringNotContainsString( $res['code'], (string) $rij->code_hash );
	}

	public function test_code_werkt_en_vijf_fouten_blokkeren(): void {
		$a   = $this->klant( 'Klant A' );
		$res = MagicLink::vraag_aan( $a['user']->user_email, $this->ip() );
		$fout = $res['code'] === '000000' ? '111111' : '000000';
		for ( $i = 0; $i < 4; $i++ ) {
			$this->assertSame( 'mrw_code_onjuist', MagicLink::verzilver_code( $a['user']->user_email, $fout )->get_error_code() );
		}
		$this->assertSame( 'mrw_code_verlopen', MagicLink::verzilver_code( $a['user']->user_email, $fout )->get_error_code() );
		// Ook de juiste code werkt daarna niet meer.
		$this->assertInstanceOf( \WP_Error::class, MagicLink::verzilver_code( $a['user']->user_email, $res['code'] ) );

		$nieuw = MagicLink::vraag_aan( $a['user']->user_email, $this->ip() );
		$this->assertSame( $a['user']->ID, MagicLink::verzilver_code( $a['user']->user_email, substr( $nieuw['code'], 0, 3 ) . ' ' . substr( $nieuw['code'], 3 ) )->ID );
	}

	public function test_nieuwe_aanvraag_maakt_oude_ongeldig(): void {
		$a     = $this->klant( 'Klant A' );
		$eerst = MagicLink::vraag_aan( $a['user']->user_email, $this->ip() );
		$dan   = MagicLink::vraag_aan( $a['user']->user_email, $this->ip() );
		$this->assertInstanceOf( \WP_Error::class, MagicLink::verzilver_token( $eerst['token'] ) );
		$this->assertSame( $a['user']->ID, MagicLink::verzilver_token( $dan['token'] )->ID );
	}

	public function test_team_en_onbekend_krijgen_geen_link(): void {
		$mw = $this->gebruiker( Roles::MEDEWERKER );
		$this->assertFalse( MagicLink::vraag_aan( $mw->user_email, $this->ip() )['verstuurd'] );
		$this->assertFalse( MagicLink::vraag_aan( 'bestaat-niet@test.example', $this->ip() )['verstuurd'] );
	}

	public function test_limiet_per_adres(): void {
		$a = $this->klant( 'Klant A' );
		for ( $i = 0; $i < MagicLink::MAX_AANVRAGEN; $i++ ) {
			$this->assertTrue( MagicLink::vraag_aan( $a['user']->user_email, $this->ip() )['verstuurd'] );
		}
		$this->assertSame( 'limiet', MagicLink::vraag_aan( $a['user']->user_email, $this->ip() )['reden'] );
		delete_transient( 'mrw_limiet_mail_' . md5( $a['user']->user_email ) );
	}

	public function test_api_antwoordt_altijd_hetzelfde(): void {
		$a       = $this->klant( 'Klant A' );
		$bekend  = $this->rest( 'POST', '/auth/link', array( 'email' => $a['user']->user_email ) );
		$onbekend = $this->rest( 'POST', '/auth/link', array( 'email' => 'niemand@test.example' ) );
		$this->assertSame( 200, $bekend->get_status() );
		$this->assertSame( 200, $onbekend->get_status() );
		$this->assertSame( $bekend->get_data()['bericht'], $onbekend->get_data()['bericht'] );
	}
}
