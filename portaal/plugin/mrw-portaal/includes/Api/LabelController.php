<?php
/**
 * Labels: GET/POST /labels (beheer voor schrijven), PATCH/DELETE /labels/{id}, PUT /kaarten/{nummer}/labels (team).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Labels;
use MrwPortaal\Services\TeamKaart;

defined( 'ABSPATH' ) || exit;

final class LabelController extends Controller {

	public function routes(): void {
		$bord = array( 'type' => 'string', 'enum' => array( 'support', 'projecten', 'leads' ), 'default' => 'support' );
		$this->route( '/labels', 'GET', array( $this, 'lijst' ), array( $this, 'team' ), array( 'bord' => $bord ) );
		$this->route(
			'/labels',
			'POST',
			array( $this, 'maak' ),
			$this->cap( 'mrw_beheer' ),
			array(
				'bord'  => $bord,
				'naam'  => array( 'type' => 'string', 'default' => '' ),
				'kleur' => array( 'type' => 'string', 'default' => 'neutraal' ),
			)
		);
		$this->route( '/labels/(?P<id>\d+)', 'PATCH', array( $this, 'wijzig' ), $this->cap( 'mrw_beheer' ) );
		$this->route( '/labels/(?P<id>\d+)', 'DELETE', array( $this, 'verwijder' ), $this->cap( 'mrw_beheer' ) );
		$this->route(
			'/kaarten/(?P<nummer>[A-Z]-[0-9]{4,})/labels',
			'PUT',
			array( $this, 'zet' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array( 'labels' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'default' => array() ) )
		);
	}

	public function lijst( \WP_REST_Request $request ) {
		return new \WP_REST_Response( Labels::voor_bord( (string) $request['bord'] ), 200 );
	}

	public function maak( \WP_REST_Request $request ) {
		$res = Labels::maak( wp_get_current_user(), (string) $request['bord'], $request->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	public function wijzig( \WP_REST_Request $request ) {
		$d   = array_intersect_key( $request->get_json_params() ?: $request->get_params(), array_flip( array( 'naam', 'kleur' ) ) );
		$res = Labels::wijzig( wp_get_current_user(), (int) $request['id'], $d );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 200 );
	}

	public function verwijder( \WP_REST_Request $request ) {
		$res = Labels::verwijder( wp_get_current_user(), (int) $request['id'] );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( null, 204 );
	}

	public function zet( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$kaart = TeamKaart::kaart( $user, (string) $request['nummer'] );
		if ( ! $kaart ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Deze kaart bestaat niet.', array( 'status' => 404 ) );
		}
		$res = Labels::zet( $user, $kaart, (array) $request['labels'] );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'labels' => $res ), 200 );
	}
}
