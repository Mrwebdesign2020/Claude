<?php
/**
 * Timer (1D, PLAN.md §9): de starttijd staat op de server, één lopende timer per persoon.
 *
 * Een lopende timer is een tijdregel zonder eind_op, met loopt_user_id gevuld. De unieke index
 * op loopt_user_id maakt twee timers tegelijk onmogelijk, ook bij gelijktijdige verzoeken.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Mail\Mailer;
use MrwPortaal\Repositories\KaartRepository;

defined( 'ABSPATH' ) || exit;

final class Timer {

	public const MAX_MINUTEN = 1440;

	/** Na zoveel uur vragen we of de timer nog terecht loopt. */
	public const LANG = 4 * HOUR_IN_SECONDS;

	public static function loopt( int $user_id ): ?object {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL -- vaste tabellen.
		return $wpdb->get_row( $wpdb->prepare( 'SELECT t.*, k.nummer, k.titel, k.klant_id, k.bord_id, k.kolom_id, kl.naam AS klant FROM ' . Schema::tabel( 'tijdregels' ) . ' t JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = t.kaart_id LEFT JOIN ' . Schema::tabel( 'klanten' ) . ' kl ON kl.id = k.klant_id WHERE t.loopt_user_id = %d', $user_id ) ) ?: null;
	}

	/** Voor de topbalk, de kaart en de stopmodal (T10). @return array<string,mixed>|null */
	public static function weergave( ?object $t ): ?array {
		if ( ! $t ) {
			return null;
		}
		$start = strtotime( $t->start_op . ' UTC' );
		$kaart = KaartRepository::vind( (int) $t->kaart_id );
		return array(
			'id'        => (int) $t->id,
			'nummer'    => $t->nummer,
			'titel'     => $t->titel,
			'klant'     => $t->klant ?: 'Mr. Webdesign',
			'start'     => gmdate( 'c', $start ),
			'start_uur' => Tijd::uur( $t->start_op ),
			'seconden'  => max( 0, time() - $start ),
			'status'    => $kaart ? Gesprek::kolom_sleutel( $kaart ) : '',
			'voorstel'  => $kaart ? self::voorstel( $kaart, (int) floor( ( time() - $start ) / 60 ), (int) $t->id ) : array( 'factureerbaar' => true, 'uitleg' => '' ),
			'url'       => Bord::url( $t->nummer ),
		);
	}

	/**
	 * Factureerbaar of niet, standaard: binnen het contracttegoed van deze maand niet, daarbuiten wel.
	 * Een kaart zonder klant (intern) is niet factureerbaar.
	 *
	 * @return array{factureerbaar:bool, uitleg:string}
	 */
	public static function voorstel( object $kaart, int $minuten, int $behalve = 0 ): array {
		if ( ! $kaart->klant_id ) {
			return array( 'factureerbaar' => false, 'uitleg' => 'interne kaart' );
		}
		global $wpdb;
		$contract = $wpdb->get_row( $wpdb->prepare( 'SELECT uren_per_maand FROM ' . Schema::tabel( 'contracten' ) . ' WHERE klant_id = %d AND (eind_op IS NULL OR eind_op >= %s) ORDER BY start_op DESC LIMIT 1', $kaart->klant_id, current_time( 'Y-m-d' ) ) );
		$tegoed   = $contract ? (int) round( (float) $contract->uren_per_maand * 60 ) : 0;
		if ( ! $tegoed ) {
			return array( 'factureerbaar' => true, 'uitleg' => 'geen contracttegoed' );
		}
		$gebruikt = self::contract_gebruikt( (int) $kaart->klant_id, $behalve ) + $minuten;
		$stand    = sprintf( '(%s / %s gebruikt)', Uren::duur( $gebruikt ), Uren::duur( $tegoed ) );
		return $gebruikt <= $tegoed
			? array( 'factureerbaar' => false, 'uitleg' => "binnen contracttegoed $stand" )
			: array( 'factureerbaar' => true, 'uitleg' => "valt buiten contracttegoed $stand" );
	}

	/** Minuten die deze maand tegen het contract zijn geschreven (niet-factureerbaar, op kaarten van de klant). */
	public static function contract_gebruikt( int $klant_id, int $behalve = 0 ): int {
		global $wpdb;
		$maand = ( new \DateTimeImmutable( 'first day of this month 00:00', wp_timezone() ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		// phpcs:ignore WordPress.DB.PreparedSQL -- vaste tabellen.
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(t.minuten), 0) FROM ' . Schema::tabel( 'tijdregels' ) . ' t JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = t.kaart_id WHERE k.klant_id = %d AND t.factureerbaar = 0 AND t.eind_op IS NOT NULL AND t.start_op >= %s AND t.id <> %d', $klant_id, $maand, $behalve ) );
	}

	/** @return array<string,mixed>|\WP_Error */
	public static function start( \WP_User $user, object $kaart ) {
		if ( ! Roles::is_team( $user ) || ! Rechten::mag_kaart_bewerken( $user, $kaart ) ) {
			return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
		}
		$loopt = self::loopt( $user->ID );
		if ( $loopt ) {
			if ( (int) $loopt->kaart_id === (int) $kaart->id ) {
				return self::weergave( $loopt );
			}
			return self::al_bezig( $loopt );
		}
		global $wpdb;
		$wpdb->suppress_errors( true );
		$ok = $wpdb->insert(
			Schema::tabel( 'tijdregels' ),
			array(
				'kaart_id'      => (int) $kaart->id,
				'user_id'       => $user->ID,
				'loopt_user_id' => $user->ID,
				'start_op'      => current_time( 'mysql', true ),
				'bron'          => 'timer',
			)
		);
		$wpdb->suppress_errors( false );
		if ( ! $ok ) {
			// Een gelijktijdig verzoek was ons voor: de unieke index hield de tweede tegen.
			$loopt = self::loopt( $user->ID );
			return $loopt ? self::al_bezig( $loopt ) : new \WP_Error( 'mrw_fout', 'De timer kon niet starten. Probeer het opnieuw.', array( 'status' => 500 ) );
		}
		return self::weergave( self::loopt( $user->ID ) );
	}

	private static function al_bezig( object $loopt ): \WP_Error {
		return new \WP_Error(
			'mrw_timer_loopt',
			'Je timer loopt nog op ' . $loopt->nummer . '. Schrijf die tijd eerst weg.',
			array( 'status' => 409, 'timer' => self::weergave( $loopt ) )
		);
	}

	/**
	 * T10 — stoppen: tijd (aanpasbaar), omschrijving (verplicht), factureerbaar, eventueel de kaart verplaatsen.
	 *
	 * @param array<string,mixed> $data minuten, omschrijving, factureerbaar, kolom
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function stop( \WP_User $user, array $data ) {
		$loopt = self::loopt( $user->ID );
		if ( ! $loopt ) {
			return new \WP_Error( 'mrw_geen_timer', 'Er loopt geen timer.', array( 'status' => 404 ) );
		}
		$kaart  = KaartRepository::vind( (int) $loopt->kaart_id );
		$fouten = array();
		$min    = isset( $data['minuten'] ) && '' !== $data['minuten'] ? (int) $data['minuten'] : (int) floor( ( time() - strtotime( $loopt->start_op . ' UTC' ) ) / 60 );
		if ( $min < 1 || $min > self::MAX_MINUTEN ) {
			$fouten['minuten'] = 'Vul een tijd in tussen 0:01 en 24:00.';
		}
		$omschrijving = trim( sanitize_textarea_field( (string) ( $data['omschrijving'] ?? '' ) ) );
		if ( '' === $omschrijving ) {
			$fouten['omschrijving'] = 'Schrijf kort op wat je hebt gedaan.';
		} elseif ( mb_strlen( $omschrijving ) > 500 ) {
			$fouten['omschrijving'] = 'Maximaal 500 tekens.';
		}
		if ( $fouten ) {
			return new \WP_Error( 'mrw_ongeldig', 'Controleer de gemarkeerde velden.', array( 'status' => 400, 'velden' => $fouten ) );
		}
		$factureerbaar = array_key_exists( 'factureerbaar', $data ) && null !== $data['factureerbaar']
			? (bool) $data['factureerbaar']
			: self::voorstel( $kaart, $min, (int) $loopt->id )['factureerbaar'];

		global $wpdb;
		$bijgewerkt = $wpdb->update(
			Schema::tabel( 'tijdregels' ),
			array(
				'eind_op'       => current_time( 'mysql', true ),
				'minuten'       => $min,
				'omschrijving'  => $omschrijving,
				'factureerbaar' => $factureerbaar ? 1 : 0,
				'loopt_user_id' => null,
			),
			array( 'id' => (int) $loopt->id, 'loopt_user_id' => $user->ID )
		);
		if ( ! $bijgewerkt ) {
			return new \WP_Error( 'mrw_geen_timer', 'Deze timer is al gestopt.', array( 'status' => 409 ) );
		}
		Tickets::log( (int) $kaart->id, $user->ID, 'tijd_geschreven', array( 'tijdregel_id' => (int) $loopt->id, 'minuten' => $min ) );
		Project::controleer_budget( (int) $kaart->id );
		delete_user_meta( $user->ID, 'mrw_timer_gemeld' );

		$kolom = (string) ( $data['kolom'] ?? '' );
		if ( '' !== $kolom && $kolom !== Gesprek::kolom_sleutel( $kaart ) ) {
			$res = Bord::verplaats( $user, $kaart, $kolom );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}
		return array( 'id' => (int) $loopt->id, 'minuten' => $min, 'factureerbaar' => $factureerbaar );
	}

	/** Cron: een timer die langer dan 4 uur loopt, krijgt één mail aan de eigenaar. */
	public static function controleer_lange(): void {
		global $wpdb;
		$grens = gmdate( 'Y-m-d H:i:s', time() - self::LANG );
		$rijen = $wpdb->get_results( $wpdb->prepare( 'SELECT id, user_id FROM ' . Schema::tabel( 'tijdregels' ) . ' WHERE loopt_user_id IS NOT NULL AND start_op < %s', $grens ) );
		foreach ( $rijen as $r ) {
			if ( (int) get_user_meta( (int) $r->user_id, 'mrw_timer_gemeld', true ) === (int) $r->id ) {
				continue;
			}
			$user  = get_userdata( (int) $r->user_id );
			$timer = self::weergave( self::loopt( (int) $r->user_id ) );
			if ( ! $user || ! $timer ) {
				continue;
			}
			Mailer::stuur(
				$user->user_email,
				'Loopt je timer nog terecht?',
				'timer-lang',
				array( 'naam' => $user->first_name ?: $user->display_name, 'timer' => $timer, 'link' => $timer['url'] )
			);
			update_user_meta( (int) $r->user_id, 'mrw_timer_gemeld', (int) $r->id );
		}
	}
}
