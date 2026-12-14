<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Repositories\KlantRepository;
use MrwPortaal\Services\Rechten;

/** Elke test in een transactie die wordt teruggedraaid. */
abstract class TestCase extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		global $wpdb;
		$wpdb->query( 'START TRANSACTION' );
		wp_set_current_user( 0 );
		Rechten::leeg_cache();
	}

	protected function tearDown(): void {
		global $wpdb;
		$wpdb->query( 'ROLLBACK' );
		wp_cache_flush();
		wp_set_current_user( 0 );
		Rechten::leeg_cache();
	}

	protected function gebruiker( string $rol ): \WP_User {
		$login = 'test_' . wp_generate_password( 8, false );
		$id    = wp_insert_user( array( 'user_login' => $login, 'user_email' => $login . '@test.example', 'user_pass' => wp_generate_password(), 'role' => $rol ) );
		return get_user_by( 'id', $id );
	}

	/** @return array{klant_id:int, user:\WP_User} */
	protected function klant( string $naam ): array {
		$klant_id = KlantRepository::maak( array( 'naam' => $naam ) );
		$user     = $this->gebruiker( Roles::KLANT );
		KlantRepository::koppel_contact( $klant_id, $user->ID );
		return array( 'klant_id' => $klant_id, 'user' => $user );
	}

	protected function kolom( string $bord, string $kolom ): array {
		global $wpdb;
		$rij = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT k.id, k.bord_id FROM ' . Schema::tabel( 'kolommen' ) . ' k JOIN ' . Schema::tabel( 'borden' ) . ' b ON b.id = k.bord_id WHERE b.sleutel = %s AND k.sleutel = %s',
				$bord,
				$kolom
			)
		);
		return array( 'bord_id' => (int) $rij->bord_id, 'kolom_id' => (int) $rij->id );
	}

	protected function ticket( int $klant_id, string $titel = 'Testticket' ): object {
		$id = KaartRepository::maak( array_merge( $this->kolom( 'support', 'nieuw' ), array( 'type' => 'ticket', 'klant_id' => $klant_id, 'titel' => $titel ) ) );
		return KaartRepository::vind( $id );
	}

	protected function rest( string $methode, string $route, array $params = array() ): \WP_REST_Response {
		$request = new \WP_REST_Request( $methode, '/mrw/v1' . $route );
		foreach ( $params as $k => $v ) {
			$request->set_param( $k, $v );
		}
		$request->set_header( 'X-WP-Nonce', wp_create_nonce( 'wp_rest' ) );
		return rest_do_request( $request );
	}
}
