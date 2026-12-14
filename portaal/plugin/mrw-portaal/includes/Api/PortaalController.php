<?php
/**
 * GET /portaal/overzicht — K3, alleen klantveilige velden.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Gegevens;
use MrwPortaal\Services\MijnTickets;
use MrwPortaal\Services\Overzicht;

defined( 'ABSPATH' ) || exit;

final class PortaalController extends Controller {

	public function routes(): void {
		$this->route( '/portaal/overzicht', 'GET', array( $this, 'overzicht' ), array( $this, 'klant' ) );
		$this->route(
			'/portaal/tickets',
			'GET',
			array( $this, 'tickets' ),
			array( $this, 'klant' ),
			array(
				'status' => array( 'type' => 'string', 'enum' => MijnTickets::FILTERS, 'default' => 'lopend' ),
				'q'      => array( 'type' => 'string', 'default' => '', 'maxLength' => 100 ),
				'pagina' => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1 ),
			)
		);
		// K8 — Gegevens.
		$klant = array( $this, 'klant' );
		$this->route( '/portaal/gegevens', 'GET', array( $this, 'gegevens' ), $klant );
		$this->route(
			'/portaal/gegevens',
			'PATCH',
			array( $this, 'wijzig_gegevens' ),
			$klant,
			array(
				'voornaam'      => array( 'type' => 'string' ),
				'achternaam'    => array( 'type' => 'string' ),
				'factuur_email' => array( 'type' => 'string' ),
				'kvk'           => array( 'type' => 'string' ),
				'btw'           => array( 'type' => 'string' ),
			)
		);
		$this->route( '/portaal/meldingen', 'PATCH', array( $this, 'meldingen' ), $klant );
		$this->route(
			'/portaal/collegas',
			'POST',
			array( $this, 'collega' ),
			$klant,
			array(
				'email' => array( 'type' => 'string', 'default' => '' ),
				'naam'  => array( 'type' => 'string', 'default' => '' ),
			)
		);
		$this->route( '/portaal/collegas/(?P<id>[0-9]+)', 'DELETE', array( $this, 'verwijder_collega' ), $klant );
		$this->route( '/portaal/uitloggen-overal', 'POST', array( $this, 'overal_uitloggen' ), $klant );
	}

	public function gegevens() {
		$data = Gegevens::voor( wp_get_current_user() );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->verboden();
	}

	public function wijzig_gegevens( \WP_REST_Request $request ) {
		$d   = array_intersect_key( $request->get_params(), array_flip( array( 'voornaam', 'achternaam', 'factuur_email', 'kvk', 'btw' ) ) );
		$res = Gegevens::wijzig( wp_get_current_user(), $d );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( Gegevens::voor( wp_get_current_user() ), 200 );
	}

	public function meldingen( \WP_REST_Request $request ) {
		$res = Gegevens::meldingen( wp_get_current_user(), $request->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( Gegevens::voor( wp_get_current_user() ), 200 );
	}

	public function collega( \WP_REST_Request $request ) {
		$res = Gegevens::nodig_collega_uit( wp_get_current_user(), $request->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( Gegevens::voor( wp_get_current_user() ), 201 );
	}

	public function verwijder_collega( \WP_REST_Request $request ) {
		$res = Gegevens::verwijder_collega( wp_get_current_user(), (int) $request['id'] );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( Gegevens::voor( wp_get_current_user() ), 200 );
	}

	public function overal_uitloggen() {
		Gegevens::overal_uitloggen( wp_get_current_user() );
		return new \WP_REST_Response( array( 'doorsturen' => add_query_arg( 'uitgelogd', '1', home_url( '/inloggen/' ) ) ), 200 );
	}

	/** K7 — GET /portaal/tickets?status=lopend|wacht|afgerond&q=&pagina= */
	public function tickets( \WP_REST_Request $request ) {
		$data = MijnTickets::voor( wp_get_current_user(), (string) $request['status'], (string) $request['q'], (int) $request['pagina'] );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->verboden();
	}

	public function overzicht() {
		$data = Overzicht::voor( wp_get_current_user() );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->verboden();
	}
}
