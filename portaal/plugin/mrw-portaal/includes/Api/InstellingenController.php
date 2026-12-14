<?php
/**
 * T15 — Instellingen-API (alleen beheer). Elke wijziging geeft de bijgewerkte tab terug.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Services\Instellingen;

defined( 'ABSPATH' ) || exit;

final class InstellingenController extends Controller {

	public function routes(): void {
		$b    = $this->cap( 'mrw_beheer' );
		$bord = '(?P<bord>support|projecten|leads)';
		$id   = '(?P<id>[0-9]+)';

		$this->route( '/instellingen/borden/' . $bord, 'GET', array( $this, 'borden' ), $b );
		$this->route( '/instellingen/borden/' . $bord . '/kolommen', 'POST', array( $this, 'nieuwe_kolom' ), $b, array( 'naam' => array( 'type' => 'string', 'default' => '' ), 'klant_label' => array( 'type' => 'string', 'default' => '' ) ) );
		$this->route( '/instellingen/borden/' . $bord . '/volgorde', 'PUT', array( $this, 'volgorde' ), $b, array( 'ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'required' => true ) ) );
		$this->route(
			'/instellingen/kolommen/' . $id,
			'PATCH',
			array( $this, 'wijzig_kolom' ),
			$b,
			array(
				'naam'        => array( 'type' => 'string' ),
				'klant_label' => array( 'type' => 'string' ),
				'mail_klant'  => array( 'type' => 'boolean' ),
			)
		);
		$this->route( '/instellingen/kolommen/' . $id, 'DELETE', array( $this, 'verwijder_kolom' ), $b );

		$sjabloon = array( 'naam' => array( 'type' => 'string', 'default' => '' ), 'punten' => array( 'type' => array( 'string', 'array' ), 'default' => array() ) );
		$this->route( '/instellingen/checklists', 'GET', array( $this, 'checklists' ), $b );
		$this->route( '/instellingen/checklists', 'POST', array( $this, 'nieuw_sjabloon' ), $b, $sjabloon );
		$this->route( '/instellingen/checklists/' . $id, 'PUT', array( $this, 'wijzig_sjabloon' ), $b, $sjabloon );
		$this->route( '/instellingen/checklists/' . $id, 'DELETE', array( $this, 'verwijder_sjabloon' ), $b );

		$this->route( '/instellingen/contracten', 'GET', array( $this, 'contracten' ), $b );
		$this->route(
			'/instellingen/contracten/' . $id,
			'PUT',
			array( $this, 'bewaar_contract' ),
			$b,
			array(
				'naam'        => array( 'type' => 'string', 'default' => '' ),
				'uren'        => array( 'type' => 'string', 'default' => '' ),
				'reactietijd' => array( 'type' => 'string', 'default' => '' ),
				'start'       => array( 'type' => 'string', 'default' => '' ),
				'eind'        => array( 'type' => 'string', 'default' => '' ),
			)
		);
		$this->route( '/instellingen/contracten/' . $id, 'DELETE', array( $this, 'beeindig_contract' ), $b );
		$this->route( '/instellingen/contracten/' . $id . '/zichtbaar', 'PUT', array( $this, 'zichtbaar' ), $b, array( 'aan' => array( 'type' => 'boolean', 'required' => true ) ) );

		$this->route( '/instellingen/team', 'GET', array( $this, 'teamlijst' ), $b );
		$this->route(
			'/instellingen/team',
			'POST',
			array( $this, 'nodig_uit' ),
			$b,
			array(
				'naam'  => array( 'type' => 'string', 'default' => '' ),
				'email' => array( 'type' => 'string', 'default' => '' ),
				'rol'   => array( 'type' => 'string', 'default' => 'mrw_medewerker' ),
			)
		);
		$this->route( '/instellingen/team/' . $id, 'PATCH', array( $this, 'zet_rol' ), $b, array( 'rol' => array( 'type' => 'string', 'required' => true ) ) );
		$this->route( '/instellingen/team/' . $id, 'DELETE', array( $this, 'trek_in' ), $b );
		$this->route( '/instellingen/team/' . $id . '/uitloggen', 'POST', array( $this, 'log_uit' ), $b );

		$this->route( '/instellingen/email', 'GET', array( $this, 'email' ), $b );
		$this->route(
			'/instellingen/email',
			'PATCH',
			array( $this, 'bewaar_email' ),
			$b,
			array(
				'afzender'      => array( 'type' => 'string' ),
				'afzender_naam' => array( 'type' => 'string' ),
				'team_melding'  => array( 'type' => 'string' ),
				'telefoon'      => array( 'type' => 'string' ),
			)
		);

		$this->route( '/instellingen/beveiliging', 'GET', array( $this, 'beveiliging' ), $b );
		$this->route( '/instellingen/beveiliging', 'PATCH', array( $this, 'zet_2fa' ), $b, array( 'verplicht' => array( 'type' => 'boolean', 'required' => true ) ) );

		$this->route( '/instellingen/briefing', 'GET', array( $this, 'briefing' ), $b );
		$this->route( '/instellingen/briefing/account', 'POST', array( $this, 'briefing_account' ), $b );
		$this->route( '/instellingen/briefing/sleutels', 'POST', array( $this, 'briefing_sleutel' ), $b );
		$this->route( '/instellingen/briefing/sleutels/(?P<uuid>[a-f0-9-]{36})', 'DELETE', array( $this, 'briefing_intrekken' ), $b );
		$this->route( '/instellingen/briefing/ontvangers', 'PUT', array( $this, 'briefing_ontvangers' ), $b, array( 'ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'required' => true ) ) );
	}

	private function ik(): \WP_User {
		return wp_get_current_user();
	}

	/** @param mixed $res */
	private function antwoord( $res, callable $daarna, int $status = 200 ) {
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$data = $daarna();
		return null === $data ? $this->verboden() : new \WP_REST_Response( $data, $status );
	}

	public function borden( \WP_REST_Request $r ) {
		return $this->antwoord( true, fn() => Instellingen::borden( $this->ik(), (string) $r['bord'] ) );
	}

	public function nieuwe_kolom( \WP_REST_Request $r ) {
		$res = Instellingen::nieuwe_kolom( $this->ik(), (string) $r['bord'], $r->get_params() );
		return $this->antwoord( $res, fn() => Instellingen::borden( $this->ik(), (string) $r['bord'] ), 201 );
	}

	public function volgorde( \WP_REST_Request $r ) {
		$res = Instellingen::volgorde( $this->ik(), (string) $r['bord'], (array) $r['ids'] );
		return $this->antwoord( $res, fn() => Instellingen::borden( $this->ik(), (string) $r['bord'] ) );
	}

	private function bord_van_kolom( int $id ): string {
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT b.sleutel FROM ' . \MrwPortaal\Install\Schema::tabel( 'kolommen' ) . ' c JOIN ' . \MrwPortaal\Install\Schema::tabel( 'borden' ) . ' b ON b.id = c.bord_id WHERE c.id = %d', $id ) );
	}

	public function wijzig_kolom( \WP_REST_Request $r ) {
		$d    = array_intersect_key( $r->get_params(), array_flip( array( 'naam', 'klant_label', 'mail_klant' ) ) );
		$bord = $this->bord_van_kolom( (int) $r['id'] );
		$res  = Instellingen::wijzig_kolom( $this->ik(), (int) $r['id'], $d );
		return $this->antwoord( $res, fn() => Instellingen::borden( $this->ik(), $bord ) );
	}

	public function verwijder_kolom( \WP_REST_Request $r ) {
		$bord = $this->bord_van_kolom( (int) $r['id'] );
		$res  = Instellingen::verwijder_kolom( $this->ik(), (int) $r['id'] );
		return $this->antwoord( $res, fn() => Instellingen::borden( $this->ik(), $bord ) );
	}

	public function contracten() {
		return $this->antwoord( true, fn() => Instellingen::contracten( $this->ik() ) );
	}

	public function bewaar_contract( \WP_REST_Request $r ) {
		$res = Instellingen::bewaar_contract( $this->ik(), (int) $r['id'], $r->get_params() );
		return $this->antwoord( $res, fn() => Instellingen::contracten( $this->ik() ) );
	}

	public function beeindig_contract( \WP_REST_Request $r ) {
		$res = Instellingen::beeindig_contract( $this->ik(), (int) $r['id'] );
		return $this->antwoord( $res, fn() => Instellingen::contracten( $this->ik() ) );
	}

	public function zichtbaar( \WP_REST_Request $r ) {
		$res = Instellingen::uren_zichtbaar( $this->ik(), (int) $r['id'], (bool) $r['aan'] );
		return $this->antwoord( $res, fn() => Instellingen::contracten( $this->ik() ) );
	}

	public function teamlijst() {
		return $this->antwoord( true, fn() => array( 'team' => Instellingen::team( $this->ik() ) ) );
	}

	public function nodig_uit( \WP_REST_Request $r ) {
		$res = Instellingen::nodig_teamlid_uit( $this->ik(), $r->get_params() );
		return $this->antwoord( $res, fn() => array( 'team' => Instellingen::team( $this->ik() ) ), 201 );
	}

	public function zet_rol( \WP_REST_Request $r ) {
		$res = Instellingen::zet_rol( $this->ik(), (int) $r['id'], (string) $r['rol'] );
		return $this->antwoord( $res, fn() => array( 'team' => Instellingen::team( $this->ik() ) ) );
	}

	public function trek_in( \WP_REST_Request $r ) {
		$res = Instellingen::trek_in( $this->ik(), (int) $r['id'] );
		return $this->antwoord( $res, fn() => array( 'team' => Instellingen::team( $this->ik() ) ) );
	}

	public function log_uit( \WP_REST_Request $r ) {
		$res = Instellingen::log_uit( $this->ik(), (int) $r['id'] );
		return $this->antwoord( $res, fn() => Instellingen::beveiliging( $this->ik() ) );
	}

	public function checklists() {
		return $this->antwoord( true, fn() => Instellingen::checklists( $this->ik() ) );
	}

	public function nieuw_sjabloon( \WP_REST_Request $r ) {
		$res = Instellingen::bewaar_sjabloon( $this->ik(), 0, array( 'naam' => $r['naam'], 'punten' => $r['punten'] ) );
		return $this->antwoord( $res, fn() => Instellingen::checklists( $this->ik() ), 201 );
	}

	public function wijzig_sjabloon( \WP_REST_Request $r ) {
		$res = Instellingen::bewaar_sjabloon( $this->ik(), (int) $r['id'], array( 'naam' => $r['naam'], 'punten' => $r['punten'] ) );
		return $this->antwoord( $res, fn() => Instellingen::checklists( $this->ik() ) );
	}

	public function verwijder_sjabloon( \WP_REST_Request $r ) {
		$res = Instellingen::verwijder_sjabloon( $this->ik(), (int) $r['id'] );
		return $this->antwoord( $res, fn() => Instellingen::checklists( $this->ik() ) );
	}

	public function email() {
		return $this->antwoord( true, fn() => Instellingen::email( $this->ik() ) );
	}

	public function bewaar_email( \WP_REST_Request $r ) {
		$d   = array_intersect_key( $r->get_params(), array_flip( array( 'afzender', 'afzender_naam', 'team_melding', 'telefoon' ) ) );
		$res = Instellingen::bewaar_email( $this->ik(), $d );
		return $this->antwoord( $res, fn() => Instellingen::email( $this->ik() ) );
	}

	public function beveiliging() {
		return $this->antwoord( true, fn() => Instellingen::beveiliging( $this->ik() ) );
	}

	public function zet_2fa( \WP_REST_Request $r ) {
		$res = Instellingen::zet_2fa_verplicht( $this->ik(), (bool) $r['verplicht'] );
		return $this->antwoord( $res, fn() => Instellingen::beveiliging( $this->ik() ) );
	}

	public function briefing() {
		return $this->antwoord( true, fn() => Instellingen::briefing( $this->ik() ) );
	}

	public function briefing_account() {
		return $this->antwoord( Instellingen::maak_briefing_account( $this->ik() ), fn() => Instellingen::briefing( $this->ik() ), 201 );
	}

	/** Het nieuwe wachtwoord staat alleen in dit antwoord. */
	public function briefing_sleutel() {
		$res = Instellingen::nieuwe_briefing_sleutel( $this->ik() );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$antwoord = new \WP_REST_Response( array( 'nieuw' => $res ) + Instellingen::briefing( $this->ik() ), 201 );
		$antwoord->header( 'Cache-Control', 'no-store' );
		return $antwoord;
	}

	public function briefing_intrekken( \WP_REST_Request $r ) {
		return $this->antwoord( Instellingen::trek_briefing_sleutel_in( $this->ik(), (string) $r['uuid'] ), fn() => Instellingen::briefing( $this->ik() ) );
	}

	public function briefing_ontvangers( \WP_REST_Request $r ) {
		return $this->antwoord( Instellingen::bewaar_ontvangers( $this->ik(), (array) $r['ids'] ), fn() => Instellingen::briefing( $this->ik() ) );
	}
}
