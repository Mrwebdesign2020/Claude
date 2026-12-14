<?php
/**
 * Team-API voor het supportbord (T2) en de geopende kaart (T3).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Gesprek;
use MrwPortaal\Services\TeamKaart;
use MrwPortaal\Services\TeamTicket;

defined( 'ABSPATH' ) || exit;

final class KaartController extends Controller {

	public function routes(): void {
		$nummer = '/kaarten/(?P<nummer>[A-Z]-[0-9]{4,})';
		$this->route(
			'/kaarten',
			'GET',
			array( $this, 'bord' ),
			array( $this, 'team' ),
			array(
				'bord'   => array( 'type' => 'string', 'enum' => array( 'support' ), 'default' => 'support' ),
				'filter' => array( 'type' => 'string', 'enum' => Bord::FILTERS, 'default' => 'alles' ),
			)
		);
		$this->route(
			'/kaarten',
			'POST',
			array( $this, 'maak' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array(
				'klant_id'     => array( 'type' => 'integer', 'default' => 0 ),
				'website_id'   => array( 'type' => 'integer', 'default' => 0 ),
				'titel'        => array( 'type' => 'string', 'default' => '' ),
				'omschrijving' => array( 'type' => 'string', 'default' => '' ),
				'prioriteit'   => array( 'type' => 'string', 'default' => '' ),
				'deadline'     => array( 'type' => 'string', 'default' => '' ),
				'kolom'        => array( 'type' => 'string', 'default' => 'nieuw' ),
				'aan_mij'      => array( 'type' => 'boolean', 'default' => false ),
			)
		);
		$this->route( $nummer, 'GET', array( $this, 'toon' ), array( $this, 'team' ) );
		$this->route(
			$nummer,
			'PATCH',
			array( $this, 'wijzig' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array(
				'titel'      => array( 'type' => 'string' ),
				'prioriteit' => array( 'type' => 'string', 'enum' => array( '', 'P1', 'P2', 'P3', 'P4' ) ),
				'deadline'   => array( 'type' => 'string' ),
				'toegewezen' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
			)
		);
		$this->route(
			"$nummer/verplaats",
			'POST',
			array( $this, 'verplaats' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array(
				'kolom' => array( 'type' => 'string', 'required' => true ),
				'voor'  => array( 'type' => array( 'string', 'null' ), 'default' => null ),
				'na'    => array( 'type' => array( 'string', 'null' ), 'default' => null ),
			)
		);
		$this->route(
			"$nummer/berichten",
			'POST',
			array( $this, 'bericht' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array(
				'tekst'         => array( 'type' => 'string', 'default' => '' ),
				'zichtbaarheid' => array( 'type' => 'string', 'enum' => array( 'intern', 'klant' ), 'default' => 'intern' ),
				'bijlagen'      => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'default' => array() ),
			)
		);
	}

	private function niet_gevonden(): \WP_Error {
		return new \WP_Error( 'mrw_niet_gevonden', 'Deze kaart bestaat niet.', array( 'status' => 404 ) );
	}

	public function bord( \WP_REST_Request $request ) {
		$data = Bord::voor( wp_get_current_user(), (string) $request['bord'], (string) $request['filter'] );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->verboden();
	}

	/** T11 — nieuw ticket door het team. */
	public function maak( \WP_REST_Request $request ) {
		$res = TeamTicket::maak( wp_get_current_user(), $request->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	public function toon( \WP_REST_Request $request ) {
		$data = TeamKaart::voor( wp_get_current_user(), (string) $request['nummer'] );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->niet_gevonden();
	}

	public function wijzig( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$kaart = TeamKaart::kaart( $user, (string) $request['nummer'] );
		if ( ! $kaart ) {
			return $this->niet_gevonden();
		}
		$velden = array_intersect_key( $request->get_json_params() ?: $request->get_params(), array_flip( array( 'titel', 'prioriteit', 'deadline', 'toegewezen' ) ) );
		$res    = TeamKaart::wijzig( $user, $kaart, $velden );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( TeamKaart::voor( $user, $kaart->nummer ), 200 );
	}

	public function verplaats( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$kaart = TeamKaart::kaart( $user, (string) $request['nummer'] );
		if ( ! $kaart ) {
			return $this->niet_gevonden();
		}
		$res = Bord::verplaats( $user, $kaart, (string) $request['kolom'], $request['voor'] ? (string) $request['voor'] : null, $request['na'] ? (string) $request['na'] : null );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'ok' => true ), 200 );
	}

	public function bericht( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$kaart = TeamKaart::kaart( $user, (string) $request['nummer'] );
		if ( ! $kaart ) {
			return $this->niet_gevonden();
		}
		$res = Gesprek::team_bericht( $user, $kaart, (string) $request['tekst'], (string) $request['zichtbaarheid'], (array) $request['bijlagen'] );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}
}
