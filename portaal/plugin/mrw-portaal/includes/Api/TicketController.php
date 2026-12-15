<?php
/**
 * POST /tickets — klant dient een ticket in (K4/K6).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Gesprek;
use MrwPortaal\Services\Intake;
use MrwPortaal\Services\Rechten;
use MrwPortaal\Services\TicketWeergave;
use MrwPortaal\Services\Tickets;

defined( 'ABSPATH' ) || exit;

final class TicketController extends Controller {

	public function routes(): void {
		$this->route(
			'/tickets',
			'POST',
			array( $this, 'maak' ),
			array( $this, 'klant' ),
			array(
				'type'       => array( 'type' => 'string', 'required' => true, 'enum' => array_keys( Tickets::TYPES ) ),
				'website_id' => array( 'type' => 'integer', 'default' => 0 ),
				'titel'      => array( 'type' => 'string', 'default' => '' ),
				'velden'     => array( 'type' => 'object', 'default' => array() ),
				'bijlagen'   => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'default' => array() ),
				'context'    => array( 'type' => 'object', 'default' => array() ),
				'aanvullingen' => array( 'type' => 'array', 'default' => array() ),
			)
		);
		$this->route(
			'/tickets/intake',
			'POST',
			array( $this, 'intake' ),
			array( $this, 'klant' ),
			array(
				'type'       => array( 'type' => 'string', 'required' => true, 'enum' => array_keys( Tickets::TYPES ) ),
				'website_id' => array( 'type' => 'integer', 'default' => 0 ),
				'titel'      => array( 'type' => 'string', 'default' => '' ),
				'velden'     => array( 'type' => 'object', 'default' => array() ),
				'bijlagen'   => array( 'type' => 'integer', 'default' => 0 ),
			)
		);
		$this->registreer_ticketroutes();
	}

	/** Slimme intake: voorstellen en vervolgvragen terwijl de klant typt. Slaat niets op. */
	public function intake( \WP_REST_Request $request ) {
		$user     = wp_get_current_user();
		$klant_id = Rechten::klant_id_van( $user );
		if ( ! $klant_id || ! $user->has_cap( 'mrw_ticket_indienen' ) ) {
			return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
		}
		$invoer = array(
			'type'       => (string) $request['type'],
			'website_id' => (int) $request['website_id'],
			'titel'      => (string) $request['titel'],
			'velden'     => (array) $request['velden'],
			'bijlagen'   => (int) $request['bijlagen'],
		);
		return new \WP_REST_Response( Intake::analyseer( $invoer, Tickets::websites( $klant_id ) ), 200 );
	}

	public function registreer_ticketroutes(): void {
		$nummer = '/tickets/(?P<nummer>[A-Z]-[0-9]{4,})';
		$this->route( $nummer, 'GET', array( $this, 'toon' ), array( $this, 'klant' ) );
		$this->route(
			"$nummer/berichten",
			'POST',
			array( $this, 'reageer' ),
			array( $this, 'klant' ),
			array(
				'tekst'    => array( 'type' => 'string', 'default' => '' ),
				'bijlagen' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'default' => array() ),
			)
		);
		$this->route( "$nummer/sluiten", 'POST', array( $this, 'sluit' ), array( $this, 'klant' ) );
	}

	/** Andermans ticket bestaat voor deze klant niet: 404, geen 403. */
	private function niet_gevonden(): \WP_Error {
		return new \WP_Error( 'mrw_niet_gevonden', 'Dit ticket bestaat niet of is niet van jou.', array( 'status' => 404 ) );
	}

	public function toon( \WP_REST_Request $request ) {
		$data = TicketWeergave::voor( wp_get_current_user(), (string) $request['nummer'] );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->niet_gevonden();
	}

	public function reageer( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$kaart = TicketWeergave::kaart( $user, (string) $request['nummer'] );
		if ( ! $kaart ) {
			return $this->niet_gevonden();
		}
		$res = Gesprek::reageer( $user, $kaart, (string) $request['tekst'], (array) $request['bijlagen'] );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	public function sluit( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$kaart = TicketWeergave::kaart( $user, (string) $request['nummer'] );
		if ( ! $kaart ) {
			return $this->niet_gevonden();
		}
		$res = Gesprek::sluit( $user, $kaart );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'gesloten' => true ), 200 );
	}

	public function maak( \WP_REST_Request $request ) {
		$resultaat = Tickets::dien_in( wp_get_current_user(), $request->get_params() );
		if ( is_wp_error( $resultaat ) ) {
			return $resultaat;
		}
		return new \WP_REST_Response(
			array(
				'nummer' => $resultaat['nummer'],
				'url'    => home_url( '/portaal/tickets/' . $resultaat['nummer'] ),
			),
			201
		);
	}
}
