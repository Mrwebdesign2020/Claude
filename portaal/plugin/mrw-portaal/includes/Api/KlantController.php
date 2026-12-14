<?php
/**
 * Beheer-API voor klanten: T16 lijst, T9 dossier, nieuwe klant en contact uitnodigen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Klanten;

defined( 'ABSPATH' ) || exit;

final class KlantController extends Controller {

	public function routes(): void {
		$beheer = $this->cap( 'mrw_beheer' );
		$id     = '/klanten/(?P<id>[0-9]+)';
		$this->route( '/klanten', 'GET', array( $this, 'lijst' ), $beheer, array( 'filter' => array( 'type' => 'string', 'enum' => Klanten::FILTERS, 'default' => 'actief' ) ) );
		$this->route(
			'/klanten',
			'POST',
			array( $this, 'maak' ),
			$beheer,
			array(
				'naam'       => array( 'type' => 'string', 'default' => '' ),
				'contact'    => array( 'type' => 'string', 'default' => '' ),
				'email'      => array( 'type' => 'string', 'default' => '' ),
				'domein'     => array( 'type' => 'string', 'default' => '' ),
				'contract'   => array( 'type' => 'string', 'default' => '' ),
				'uren'       => array( 'type' => 'string', 'default' => '' ),
				'uitnodigen' => array( 'type' => 'boolean', 'default' => true ),
			)
		);
		$this->route( $id, 'GET', array( $this, 'toon' ), $beheer );
		$this->route(
			$id,
			'PATCH',
			array( $this, 'wijzig' ),
			$beheer,
			array(
				'notities' => array( 'type' => 'string' ),
				'status'   => array( 'type' => 'string', 'enum' => array( 'actief', 'inactief' ) ),
			)
		);
		$this->route(
			$id . '/contacten',
			'POST',
			array( $this, 'nodig_uit' ),
			$beheer,
			array(
				'contact'      => array( 'type' => 'string', 'default' => '' ),
				'email'        => array( 'type' => 'string', 'default' => '' ),
				'hoofdcontact' => array( 'type' => 'boolean', 'default' => false ),
			)
		);
	}

	public function lijst( \WP_REST_Request $request ) {
		$data = Klanten::lijst( wp_get_current_user(), (string) $request['filter'] );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->verboden();
	}

	public function toon( \WP_REST_Request $request ) {
		$data = Klanten::dossier( wp_get_current_user(), (int) $request['id'] );
		return $data ? new \WP_REST_Response( $data, 200 ) : new \WP_Error( 'mrw_niet_gevonden', 'Deze klant bestaat niet.', array( 'status' => 404 ) );
	}

	public function wijzig( \WP_REST_Request $request ) {
		$d   = array_intersect_key( $request->get_params(), array_flip( array( 'notities', 'status' ) ) );
		$res = Klanten::wijzig( wp_get_current_user(), (int) $request['id'], $d );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( Klanten::dossier( wp_get_current_user(), (int) $request['id'] ), 200 );
	}

	public function maak( \WP_REST_Request $request ) {
		$res = Klanten::maak( wp_get_current_user(), $request->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	public function nodig_uit( \WP_REST_Request $request ) {
		$res = Klanten::nodig_uit( wp_get_current_user(), (int) $request['id'], $request->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}
}
