<?php
/**
 * Fase 2 — API voor de ochtendbriefing. De briefing-gebruiker (mrw_briefing) logt in met een applicatiewachtwoord.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Briefing;

defined( 'ABSPATH' ) || exit;

final class BriefingController extends Controller {

	public function routes(): void {
		$nummer = '/kaarten/(?P<nummer>[A-Z]-[0-9]{4,})';
		$this->route( '/briefing/context', 'GET', array( $this, 'context' ), $this->cap( 'mrw_briefing_opslaan' ) );
		$this->route(
			"$nummer/beoordeling",
			'PUT',
			array( $this, 'beoordeling' ),
			$this->cap( 'mrw_beoordeling_schrijven' ),
			array(
				'ai_prioriteit'  => array( 'type' => 'string', 'required' => true ),
				'ai_toelichting' => array( 'type' => 'string', 'default' => '' ),
			)
		);
		$this->route(
			'/briefings',
			'POST',
			array( $this, 'bewaar' ),
			$this->cap( 'mrw_briefing_opslaan' ),
			array(
				'datum'        => array( 'type' => 'string', 'default' => '' ),
				'inhoud_md'    => array( 'type' => 'string', 'required' => true ),
				'samenvatting' => array( 'type' => 'object', 'default' => array() ),
				'mailen'       => array( 'type' => 'boolean', 'default' => false ),
				'dagplan'      => array( 'type' => 'array', 'default' => array() ),
			)
		);
		$this->route( '/briefing/volgorde', 'PUT', array( $this, 'volgorde' ), $this->cap( 'mrw_team_lezen' ), array( 'nummers' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'required' => true ) ) );
		$this->route( "$nummer/prioriteit-overnemen", 'POST', array( $this, 'neem_over' ), $this->cap( 'mrw_bord_bewerken' ) );
	}

	private function kaart( \WP_REST_Request $r ) {
		$kaart = KaartRepository::vind_nummer_voor( wp_get_current_user(), (string) $r['nummer'] );
		return $kaart ?: new \WP_Error( 'mrw_niet_gevonden', 'Deze kaart bestaat niet.', array( 'status' => 404 ) );
	}

	public function context() {
		$data = Briefing::context( wp_get_current_user() );
		return null === $data ? $this->verboden() : new \WP_REST_Response( $data, 200 );
	}

	public function beoordeling( \WP_REST_Request $r ) {
		$kaart = $this->kaart( $r );
		if ( is_wp_error( $kaart ) ) {
			return $kaart;
		}
		$res = Briefing::beoordeel( wp_get_current_user(), $kaart, $r->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'nummer' => $kaart->nummer, 'ai_prioriteit' => strtoupper( (string) $r['ai_prioriteit'] ) ), 200 );
	}

	public function bewaar( \WP_REST_Request $r ) {
		$res = Briefing::bewaar( wp_get_current_user(), $r->get_params() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	public function volgorde( \WP_REST_Request $r ) {
		$res = Briefing::volgorde( wp_get_current_user(), (array) $r['nummers'] );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'nummers' => $res ), 200 );
	}

	public function neem_over( \WP_REST_Request $r ) {
		$kaart = $this->kaart( $r );
		if ( is_wp_error( $kaart ) ) {
			return $kaart;
		}
		$res = Briefing::neem_over( wp_get_current_user(), $kaart );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$nieuw = KaartRepository::vind( (int) $kaart->id );
		return new \WP_REST_Response( array( 'nummer' => $nieuw->nummer, 'prioriteit' => $nieuw->prioriteit ), 200 );
	}
}
