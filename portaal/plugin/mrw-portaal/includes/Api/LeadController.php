<?php
/**
 * Fase 4 — leads: webhook van de hoofdsite, handmatige leads, omzetten (T14) en de instellingen van het scanformulier (T15).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Leads;
use MrwPortaal\Services\TeamKaart;

defined( 'ABSPATH' ) || exit;

final class LeadController extends Controller {

	public function routes(): void {
		$nummer = '/kaarten/(?P<nummer>L-[0-9]{4,})';

		// Geen login: de handtekening (HMAC) is de controle.
		$this->route( '/leads/inbound', 'POST', array( $this, 'inbound' ), '__return_true' );

		$this->route(
			'/leads',
			'POST',
			array( $this, 'maak' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array(
				'bedrijf'  => array( 'type' => 'string', 'default' => '' ),
				'naam'     => array( 'type' => 'string', 'default' => '' ),
				'email'    => array( 'type' => 'string', 'default' => '' ),
				'telefoon' => array( 'type' => 'string', 'default' => '' ),
				'website'  => array( 'type' => 'string', 'default' => '' ),
				'waarde'   => array( 'type' => array( 'string', 'number' ), 'default' => '' ),
				'bron'     => array( 'type' => 'string', 'default' => 'anders' ),
				'kolom'    => array( 'type' => 'string', 'default' => 'nieuw_binnen' ),
				'notitie'  => array( 'type' => 'string', 'default' => '' ),
				'aan_mij'  => array( 'type' => 'boolean', 'default' => false ),
			)
		);
		$this->route(
			"$nummer/lead",
			'PATCH',
			array( $this, 'wijzig' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array(
				'bedrijf'  => array( 'type' => 'string' ),
				'naam'     => array( 'type' => 'string' ),
				'email'    => array( 'type' => 'string' ),
				'telefoon' => array( 'type' => 'string' ),
				'website'  => array( 'type' => 'string' ),
				'score'    => array( 'type' => array( 'string', 'integer' ) ),
				'waarde'   => array( 'type' => array( 'string', 'number' ) ),
				'bron'     => array( 'type' => 'string' ),
			)
		);
		$this->route(
			"$nummer/omzetten",
			'POST',
			array( $this, 'omzet' ),
			$this->cap( 'mrw_bord_bewerken' ),
			array(
				'klant'        => array( 'type' => 'string', 'enum' => array( 'nieuw', 'bestaand' ), 'default' => 'nieuw' ),
				'klant_id'     => array( 'type' => 'integer', 'default' => 0 ),
				'klantnaam'    => array( 'type' => 'string', 'default' => '' ),
				'email'        => array( 'type' => 'string', 'default' => '' ),
				'titel'        => array( 'type' => 'string', 'default' => '' ),
				'sjabloon'     => array( 'type' => 'integer', 'default' => 0 ),
				'uren_begroot' => array( 'type' => array( 'string', 'number' ), 'default' => '' ),
				'deadline'     => array( 'type' => 'string', 'default' => '' ),
				'leider'       => array( 'type' => 'integer', 'default' => 0 ),
				'checklist'    => array( 'type' => 'boolean', 'default' => true ),
				'meenemen'     => array( 'type' => 'boolean', 'default' => true ),
				'uitnodigen'   => array( 'type' => 'boolean', 'default' => false ),
				'winnen'       => array( 'type' => 'boolean', 'default' => true ),
			)
		);

		$b = $this->cap( 'mrw_beheer' );
		$this->route( '/instellingen/scanformulier', 'GET', array( $this, 'scherm' ), $b );
		$this->route( '/instellingen/scanformulier/geheim', 'POST', array( $this, 'geheim' ), $b );
		$this->route(
			'/instellingen/scanformulier/koppeling',
			'PUT',
			array( $this, 'koppeling' ),
			$b,
			array( 'koppeling' => array( 'type' => 'object', 'required' => true ) )
		);
	}

	public function inbound( \WP_REST_Request $request ) {
		$res = Leads::ontvang(
			(string) $request->get_body(),
			(string) $request->get_header( 'x_mrw_timestamp' ),
			(string) $request->get_header( 'x_mrw_signature' )
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return new \WP_REST_Response( $res, 'dubbel' === $res['status'] ? 200 : 201 );
	}

	public function maak( \WP_REST_Request $request ) {
		$res = Leads::maak( wp_get_current_user(), $request->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	private function lead( \WP_REST_Request $request ) {
		$kaart = TeamKaart::kaart( wp_get_current_user(), (string) $request['nummer'] );
		return $kaart && 'lead' === $kaart->type ? $kaart : new \WP_Error( 'mrw_niet_gevonden', 'Deze lead bestaat niet.', array( 'status' => 404 ) );
	}

	public function wijzig( \WP_REST_Request $request ) {
		$kaart = $this->lead( $request );
		if ( is_wp_error( $kaart ) ) {
			return $kaart;
		}
		$d   = array_intersect_key( $request->get_json_params() ?: $request->get_params(), array_flip( array( 'bedrijf', 'naam', 'email', 'telefoon', 'website', 'score', 'waarde', 'bron' ) ) );
		$res = Leads::wijzig( wp_get_current_user(), $kaart, $d );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( TeamKaart::voor( wp_get_current_user(), $kaart->nummer ), 200 );
	}

	public function omzet( \WP_REST_Request $request ) {
		$kaart = $this->lead( $request );
		if ( is_wp_error( $kaart ) ) {
			return $kaart;
		}
		$res = Leads::omzet( wp_get_current_user(), $kaart, $request->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	public function scherm() {
		$res = Leads::scherm( wp_get_current_user() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 200 );
	}

	public function geheim() {
		$res = Leads::nieuw_geheim( wp_get_current_user() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	public function koppeling( \WP_REST_Request $request ) {
		$res = Leads::bewaar_koppeling( wp_get_current_user(), (array) $request['koppeling'] );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( Leads::scherm( wp_get_current_user() ), 200 );
	}
}
