<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Services\Volgorde;

final class ApiTest extends TestCase {

	public function test_ik_zonder_login_geeft_401_in_eigen_formaat(): void {
		$res = $this->rest( 'GET', '/ik' );
		$this->assertSame( 401, $res->get_status() );
		$this->assertSame( array( 'code', 'bericht', 'velden' ), array_keys( $res->get_data() ) );
	}

	public function test_ongeldige_invoer_geeft_velden(): void {
		$res = $this->rest( 'POST', '/auth/link', array( 'email' => 'geen-adres' ) );
		$this->assertSame( 400, $res->get_status() );
		$this->assertObjectHasProperty( 'email', $res->get_data()['velden'] );
	}

	public function test_zonder_nonce_geweigerd(): void {
		$request = new \WP_REST_Request( 'POST', '/mrw/v1/auth/link' );
		$request->set_param( 'email', 'a@b.nl' );
		$this->assertSame( 403, rest_do_request( $request )->get_status() );
	}

	public function test_wordpress_endpoints_dicht_voor_bezoekers(): void {
		$res = rest_do_request( new \WP_REST_Request( 'GET', '/wp/v2/users' ) );
		$this->assertSame( 404, $res->get_status() );
		wp_set_current_user( $this->gebruiker( Roles::BEHEERDER )->ID );
		$this->assertSame( 200, rest_do_request( new \WP_REST_Request( 'GET', '/wp/v2/users' ) )->get_status() );
	}

	public function test_rest_prefix_is_api(): void {
		$this->assertStringContainsString( '/api/', rest_url( 'mrw/v1/ik' ) );
	}

	public function test_volgorde(): void {
		$this->assertSame( 1024.0, Volgorde::tussen( null, null ) );
		$this->assertSame( 1536.0, Volgorde::tussen( 1024.0, 2048.0 ) );
		$this->assertSame( 0.0, Volgorde::tussen( null, 1024.0 ) );
		$this->assertSame( 3072.0, Volgorde::tussen( 2048.0, null ) );
		$this->assertTrue( Volgorde::moet_hernummeren( 1.0, 1.0000000001 ) );
	}
}
