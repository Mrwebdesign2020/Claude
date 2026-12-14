<?php
/**
 * GET /portaal/overzicht — K3, alleen klantveilige velden.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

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
