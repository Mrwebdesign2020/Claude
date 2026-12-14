<?php
/**
 * POST /tickets — klant dient een ticket in (K4/K6).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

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
			)
		);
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
