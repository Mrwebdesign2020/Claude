<?php
/**
 * Team-API voor het supportbord (T2) en de geopende kaart (T3).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Gesprek;
use MrwPortaal\Services\Project;
use MrwPortaal\Services\Sjablonen;
use MrwPortaal\Services\TeamKaart;
use MrwPortaal\Services\TeamTicket;
use MrwPortaal\Services\Verwijderen;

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
				'bord'   => array( 'type' => 'string', 'enum' => array( 'support', 'projecten', 'leads' ), 'default' => 'support' ),
				'filter' => array( 'type' => 'string', 'enum' => Bord::alle_filters(), 'default' => 'alles' ),
				'klant'   => array( 'type' => 'integer', 'default' => 0 ),
				'wie'     => array( 'type' => 'string', 'default' => '' ),
				'prio'    => array( 'type' => 'string', 'default' => '' ),
				'termijn' => array( 'type' => 'string', 'default' => '' ),
				'label'   => array( 'type' => 'integer', 'default' => 0 ),
			)
		);
		$this->route(
			'/borden/(?P<bord>support|projecten|leads)/stempel',
			'GET',
			array( $this, 'stempel' ),
			array( $this, 'team' )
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
			"$nummer/concepten/(?P<id>[0-9]+)/versturen",
			'POST',
			array( $this, 'concept_versturen' ),
			$this->cap( 'mrw_reageren' ),
			array(
				'tekst' => array( 'type' => array( 'string', 'null' ), 'default' => null ),
				'kolom' => array( 'type' => array( 'string', 'null' ), 'default' => null ),
			)
		);
		$this->route( "$nummer/concepten/(?P<id>[0-9]+)", 'DELETE', array( $this, 'concept_weg' ), $this->cap( 'mrw_reageren' ) );
		$this->route( $nummer, 'DELETE', array( $this, 'verwijder' ), $this->cap( 'mrw_beheer' ), array( 'ook_gefactureerd' => array( 'type' => 'boolean', 'default' => false ) ) );
		$this->route(
			'/borden/(?P<bord>support|projecten|leads)/afgerond',
			'GET',
			array( $this, 'afgerond' ),
			array( $this, 'team' ),
			array( 'q' => array( 'type' => 'string', 'default' => '' ) )
		);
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
				'uren_begroot' => array( 'type' => array( 'string', 'number', 'null' ) ),
				'zichtbaar_voor_klant' => array( 'type' => 'boolean' ),
				'project'    => array( 'type' => 'string' ),
			)
		);
		$this->route(
			'/projecten',
			'POST',
			array( $this, 'maak_project' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array(
				'klant_id'     => array( 'type' => 'integer', 'default' => 0 ),
				'website_id'   => array( 'type' => 'integer', 'default' => 0 ),
				'titel'        => array( 'type' => 'string', 'default' => '' ),
				'omschrijving' => array( 'type' => 'string', 'default' => '' ),
				'deadline'     => array( 'type' => 'string', 'default' => '' ),
				'uren_begroot' => array( 'type' => array( 'string', 'number' ), 'default' => '' ),
				'kolom'        => array( 'type' => 'string', 'default' => 'intake' ),
				'aan_mij'      => array( 'type' => 'boolean', 'default' => false ),
				'zichtbaar_voor_klant' => array( 'type' => 'boolean', 'default' => false ),
				'sjabloon'     => array( 'type' => 'integer', 'default' => 0 ),
			)
		);
		$this->route( "$nummer/checklist", 'POST', array( $this, 'checklist_nieuw' ), $this->cap( 'mrw_bord_bewerken' ), array( 'tekst' => array( 'type' => 'string', 'default' => '' ) ) );
		$this->route( "$nummer/checklist/volgorde", 'PUT', array( $this, 'checklist_volgorde' ), $this->cap( 'mrw_bord_bewerken' ), array( 'ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'required' => true ) ) );
		$this->route( "$nummer/checklist/sjabloon", 'POST', array( $this, 'checklist_sjabloon' ), $this->cap( 'mrw_bord_bewerken' ), array( 'sjabloon' => array( 'type' => 'integer', 'required' => true ) ) );
		$this->route(
			"$nummer/checklist/(?P<id>[0-9]+)",
			'PATCH',
			array( $this, 'checklist_wijzig' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array(
				'tekst'  => array( 'type' => 'string' ),
				'gedaan' => array( 'type' => 'boolean' ),
			)
		);
		$this->route( "$nummer/checklist/(?P<id>[0-9]+)", 'DELETE', array( $this, 'checklist_weg' ), $this->cap( 'mrw_bord_bewerken' ) );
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
		$data = Bord::voor( wp_get_current_user(), (string) $request['bord'], (string) $request['filter'], Bord::verfijning( $request->get_params() ) );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->verboden();
	}

	/** Verandert zodra er iets op het bord gebeurt; het bord ververst dan (elke 30 s gevraagd). */
	public function stempel( \WP_REST_Request $request ) {
		$res = new \WP_REST_Response( array( 'stempel' => Bord::stempel( (string) $request['bord'] ) ), 200 );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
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

	/** Alleen beheer: de kaart en alles wat erbij hoort definitief weg. */
	public function verwijder( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$kaart = TeamKaart::kaart( $user, (string) $request['nummer'] );
		if ( ! $kaart ) {
			return $this->niet_gevonden();
		}
		$res = Verwijderen::kaart( $user, $kaart, (bool) $request['ook_gefactureerd'] );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( null, 204 );
	}

	public function afgerond( \WP_REST_Request $request ) {
		$data = Bord::afgerond( wp_get_current_user(), (string) $request['bord'], (string) $request['q'] );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->verboden();
	}

	public function wijzig( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$kaart = TeamKaart::kaart( $user, (string) $request['nummer'] );
		if ( ! $kaart ) {
			return $this->niet_gevonden();
		}
		$velden = array_intersect_key( $request->get_json_params() ?: $request->get_params(), array_flip( array( 'titel', 'prioriteit', 'deadline', 'toegewezen', 'uren_begroot', 'zichtbaar_voor_klant', 'volgende_stap' ) ) );
		$res    = TeamKaart::wijzig( $user, $kaart, $velden );
		if ( ! is_wp_error( $res ) && null !== $request['project'] ) {
			$res = Project::koppel( $user, $kaart, (string) $request['project'] );
		}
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

	/** T11 — nieuw project. */
	public function maak_project( \WP_REST_Request $request ) {
		$res = Project::maak( wp_get_current_user(), $request->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	/** @return object|\WP_Error Een projectkaart (checklists horen bij projecten). */
	/* ------------------------------------------------------------------ Concepten (0.23.0) */

	public function concept_versturen( \WP_REST_Request $request ) {
		$kaart = TeamKaart::kaart( wp_get_current_user(), (string) $request['nummer'] );
		if ( ! $kaart ) {
			return $this->niet_gevonden();
		}
		$res = \MrwPortaal\Services\Concepten::verstuur( wp_get_current_user(), $kaart, (int) $request['id'], array( 'tekst' => $request['tekst'], 'kolom' => $request['kolom'] ) );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'ok' => true ), 200 );
	}

	public function concept_weg( \WP_REST_Request $request ) {
		$kaart = TeamKaart::kaart( wp_get_current_user(), (string) $request['nummer'] );
		if ( ! $kaart ) {
			return $this->niet_gevonden();
		}
		$res = \MrwPortaal\Services\Concepten::gooi_weg( wp_get_current_user(), $kaart, (int) $request['id'] );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'ok' => true ), 200 );
	}

	private function project( \WP_REST_Request $request ) {
		$kaart = TeamKaart::kaart( wp_get_current_user(), (string) $request['nummer'] );
		return $kaart && 'project' === $kaart->type ? $kaart : $this->niet_gevonden();
	}

	private function lijst( $res ) {
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'checklist' => $res ), 200 );
	}

	public function checklist_nieuw( \WP_REST_Request $request ) {
		$kaart = $this->project( $request );
		return is_wp_error( $kaart ) ? $kaart : $this->lijst( Project::voeg_toe( wp_get_current_user(), $kaart, (string) $request['tekst'] ) );
	}

	public function checklist_wijzig( \WP_REST_Request $request ) {
		$kaart = $this->project( $request );
		return is_wp_error( $kaart ) ? $kaart : $this->lijst( Project::wijzig_item( wp_get_current_user(), $kaart, (int) $request['id'], array( 'tekst' => $request['tekst'], 'gedaan' => $request['gedaan'] ) ) );
	}

	public function checklist_weg( \WP_REST_Request $request ) {
		$kaart = $this->project( $request );
		return is_wp_error( $kaart ) ? $kaart : $this->lijst( Project::verwijder_item( wp_get_current_user(), $kaart, (int) $request['id'] ) );
	}

	public function checklist_volgorde( \WP_REST_Request $request ) {
		$kaart = $this->project( $request );
		return is_wp_error( $kaart ) ? $kaart : $this->lijst( Project::checklist_volgorde( wp_get_current_user(), $kaart, (array) $request['ids'] ) );
	}

	public function checklist_sjabloon( \WP_REST_Request $request ) {
		$kaart = $this->project( $request );
		if ( is_wp_error( $kaart ) ) {
			return $kaart;
		}
		$s = Sjablonen::vind( (int) $request['sjabloon'] );
		if ( ! $s ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Dit sjabloon bestaat niet.', array( 'status' => 404 ) );
		}
		Project::voeg_veel_toe( $kaart, $s['punten'] );
		return $this->lijst( Project::checklist( (int) $kaart->id ) );
	}
}
