<?php
/**
 * GET /portaal/overzicht — K3, alleen klantveilige velden.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Overzicht;

defined( 'ABSPATH' ) || exit;

final class PortaalController extends Controller {

	public function routes(): void {
		$this->route( '/portaal/overzicht', 'GET', array( $this, 'overzicht' ), array( $this, 'klant' ) );
	}

	public function overzicht() {
		$data = Overzicht::voor( wp_get_current_user() );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->verboden();
	}
}
