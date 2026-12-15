<?php
/**
 * T8 — GET /rapportage/uren?periode=YYYY-MM&medewerker=&klant= (alleen beheer). De CSV loopt via /team/rapportage?export=csv.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Rapportage;

defined( 'ABSPATH' ) || exit;

final class RapportageController extends Controller {

	public function routes(): void {
		$this->route(
			'/rapportage/uren',
			'GET',
			array( $this, 'uren' ),
			$this->cap( 'mrw_rapportage' ),
			array(
				'periode'    => array( 'type' => 'string', 'default' => '', 'pattern' => '^(\d{4}(-\d{2})?)?$' ),
				'medewerker' => array( 'type' => 'integer', 'default' => 0 ),
				'klant'      => array( 'type' => 'integer', 'default' => 0 ),
				'weergave'   => array( 'type' => 'string', 'enum' => array_keys( Rapportage::WEERGAVEN ), 'default' => 'klant' ),
			)
		);
		foreach ( array( 'POST', 'DELETE' ) as $methode ) {
			$this->route(
				'/rapportage/gefactureerd',
				$methode,
				array( $this, 'markeer' ),
				$this->cap( 'mrw_beheer' ),
				array(
					'periode' => array( 'type' => 'string', 'required' => true, 'pattern' => '^\d{4}(-\d{2})?$' ),
					'klant'   => array( 'type' => 'integer', 'required' => true ),
				)
			);
		}
	}

	public function markeer( \WP_REST_Request $request ) {
		$res = Rapportage::markeer( wp_get_current_user(), (string) $request['periode'], (int) $request['klant'], 'DELETE' !== $request->get_method() );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 200 );
	}

	public function uren( \WP_REST_Request $request ) {
		$data = Rapportage::voor( wp_get_current_user(), array( 'periode' => (string) $request['periode'], 'medewerker' => (int) $request['medewerker'], 'klant' => (int) $request['klant'], 'weergave' => (string) $request['weergave'] ) );
		return $data ? new \WP_REST_Response( $data, 200 ) : $this->verboden();
	}
}
