<?php
/**
 * Wie ben ik: gebruikt door de schermen voor naam, rol en tellers.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Install\Roles;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class IkController extends Controller {

	public function routes(): void {
		$this->route( '/ik', 'GET', array( $this, 'ik' ), array( $this, 'ingelogd' ) );
	}

	public function ik(): \WP_REST_Response {
		$user  = wp_get_current_user();
		$klant = Roles::is_klant( $user ) ? KlantRepository::voor_gebruiker( $user->ID ) : null;
		return new \WP_REST_Response(
			array(
				'id'    => $user->ID,
				'naam'  => $user->display_name,
				'rol'   => Roles::is_klant( $user ) ? 'klant' : ( Roles::is_team( $user ) ? 'team' : 'overig' ),
				'klant' => $klant ? array( 'id' => (int) $klant->id, 'naam' => $klant->naam ) : null,
			)
		);
	}
}
