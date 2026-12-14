<?php
/**
 * Timer (topbalk, T10) en tijdregels (T7) voor het team.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\TeamKaart;
use MrwPortaal\Services\Timer;
use MrwPortaal\Services\Uren;

defined( 'ABSPATH' ) || exit;

final class TijdController extends Controller {

	public function routes(): void {
		$tijd = $this->cap( 'mrw_tijd_schrijven' );
		$this->route( '/timer', 'GET', array( $this, 'timer' ), $tijd );
		$this->route( '/timer/start', 'POST', array( $this, 'start' ), $tijd, array( 'kaart' => array( 'type' => 'string', 'required' => true ) ) );
		$this->route(
			'/timer/stop',
			'POST',
			array( $this, 'stop' ),
			$tijd,
			array(
				'minuten'       => array( 'type' => array( 'integer', 'null' ), 'default' => null ),
				'omschrijving'  => array( 'type' => 'string', 'default' => '' ),
				'factureerbaar' => array( 'type' => array( 'boolean', 'null' ), 'default' => null ),
				'kolom'         => array( 'type' => 'string', 'default' => '' ),
			)
		);
		$velden = array(
			'kaart'         => array( 'type' => 'string' ),
			'datum'         => array( 'type' => 'string' ),
			'van'           => array( 'type' => 'string' ),
			'tot'           => array( 'type' => 'string' ),
			'duur'          => array( 'type' => 'string' ),
			'omschrijving'  => array( 'type' => 'string' ),
			'factureerbaar' => array( 'type' => array( 'boolean', 'null' ) ),
		);
		$this->route( '/tijdregels', 'GET', array( $this, 'week' ), $tijd, array( 'week' => array( 'type' => 'string' ), 'dag' => array( 'type' => 'string' ) ) );
		$this->route( '/tijdregels', 'POST', array( $this, 'nieuw' ), $tijd, $velden );
		$this->route( '/tijdregels/(?P<id>\d+)', 'PATCH', array( $this, 'wijzig' ), $tijd, $velden );
		$this->route( '/tijdregels/(?P<id>\d+)', 'DELETE', array( $this, 'verwijder' ), $tijd );
	}

	/** Alleen de meegestuurde velden (de routes voor tijdregels hebben geen standaardwaarden). @return array<string,mixed> */
	private function velden( \WP_REST_Request $request, array $namen ): array {
		return array_intersect_key( $request->get_params(), array_flip( $namen ) );
	}

	public function timer() {
		return new \WP_REST_Response( array( 'timer' => Timer::weergave( Timer::loopt( get_current_user_id() ) ) ), 200 );
	}

	public function start( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$kaart = TeamKaart::kaart( $user, (string) $request['kaart'] );
		if ( ! $kaart ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Deze kaart bestaat niet.', array( 'status' => 404 ) );
		}
		$res = Timer::start( $user, $kaart );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'timer' => $res ), 200 );
	}

	public function stop( \WP_REST_Request $request ) {
		$res = Timer::stop( wp_get_current_user(), $this->velden( $request, array( 'minuten', 'omschrijving', 'factureerbaar', 'kolom' ) ) );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 200 );
	}

	public function week( \WP_REST_Request $request ) {
		return new \WP_REST_Response( Uren::week( wp_get_current_user(), $request['week'] ? (string) $request['week'] : null, $request['dag'] ? (string) $request['dag'] : null ), 200 );
	}

	public function nieuw( \WP_REST_Request $request ) {
		$res = Uren::opslaan( wp_get_current_user(), $this->velden( $request, array( 'kaart', 'datum', 'van', 'tot', 'duur', 'omschrijving', 'factureerbaar' ) ) );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 201 );
	}

	public function wijzig( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$regel = Uren::vind( $user, (int) $request['id'] );
		if ( ! $regel ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Deze tijdregel bestaat niet.', array( 'status' => 404 ) );
		}
		$data = $this->velden( $request, array( 'kaart', 'datum', 'van', 'tot', 'duur', 'omschrijving', 'factureerbaar' ) );
		if ( array( 'factureerbaar' ) === array_keys( $data ) ) {
			$res = Uren::factureerbaar( $user, $regel, (bool) $data['factureerbaar'] );
			return is_wp_error( $res ) ? $res : new \WP_REST_Response( array( 'id' => (int) $regel->id, 'factureerbaar' => (bool) $data['factureerbaar'] ), 200 );
		}
		$res = Uren::opslaan( $user, $data, $regel );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( $res, 200 );
	}

	public function verwijder( \WP_REST_Request $request ) {
		$user  = wp_get_current_user();
		$regel = Uren::vind( $user, (int) $request['id'] );
		if ( ! $regel ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Deze tijdregel bestaat niet.', array( 'status' => 404 ) );
		}
		$res = Uren::verwijder( $user, $regel );
		return is_wp_error( $res ) ? $res : new \WP_REST_Response( null, 204 );
	}
}
