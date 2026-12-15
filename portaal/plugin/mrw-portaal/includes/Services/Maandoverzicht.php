<?php
/**
 * K8 — Maandoverzicht: op de 1e van de maand een mail met de verbruikte uren van de vorige maand.
 * Alleen voor klanten die hun uren mogen zien en een contract met uren hebben, en alleen voor wie het aanzet.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Schema;
use MrwPortaal\Mail\Mailer;

defined( 'ABSPATH' ) || exit;

final class Maandoverzicht {

	public const OPTIE = 'mrw_maandoverzicht_verstuurd';

	/** Vanaf dit uur (lokale tijd) gaat de mail op de 1e. */
	public const UUR = 8;

	/** Mag deze klant het maandoverzicht krijgen? */
	public static function kan( object $klant ): bool {
		if ( ! (int) $klant->uren_zichtbaar ) {
			return false;
		}
		$c = Klanten::contract( (int) $klant->id );
		return $c && (float) $c->uren_per_maand > 0;
	}

	/** Uurlijks aangeroepen; verstuurt één keer per maand, op de 1e vanaf 08:00. @return int aantal mails */
	public static function controleer( $nu = null ): int {
		$nu = $nu instanceof \DateTimeImmutable ? $nu : new \DateTimeImmutable( 'now', wp_timezone() ); // de cron geeft een lege string mee
		if ( '1' !== $nu->format( 'j' ) || (int) $nu->format( 'G' ) < self::UUR || get_option( self::OPTIE ) === $nu->format( 'Y-m' ) ) {
			return 0;
		}
		update_option( self::OPTIE, $nu->format( 'Y-m' ), false ); // eerst vastleggen: nooit twee keer
		return self::verstuur( $nu->modify( 'first day of last month 00:00' ) );
	}

	/** Verstuurt het overzicht van de gegeven maand aan iedereen die het wil. @return int aantal mails */
	public static function verstuur( \DateTimeImmutable $maand ): int {
		global $wpdb;
		$verstuurd = 0;
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . Schema::tabel( 'klanten' ) . ' WHERE uren_zichtbaar = 1' ) as $klant ) { // phpcs:ignore WordPress.DB.PreparedSQL -- vaste query.
			if ( ! self::kan( $klant ) ) {
				continue;
			}
			$data = self::gegevens( $klant, $maand );
			foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM ' . Schema::tabel( 'klant_contacten' ) . ' WHERE klant_id = %d', $klant->id ) ) as $id ) {
				$u = get_userdata( (int) $id );
				if ( ! $u || ! Gegevens::wil( $u->ID, 'maand' ) ) {
					continue;
				}
				$naam = $u->first_name ? $u->first_name : ( is_email( $u->display_name ) ? '' : $u->display_name );
				if ( Mailer::stuur( $u->user_email, 'Je uren in ' . $data['maand'], 'maandoverzicht', $data + array( 'naam' => $naam ) ) ) {
					++$verstuurd;
				}
			}
		}
		return $verstuurd;
	}

	/** @return array<string,mixed> */
	public static function gegevens( object $klant, \DateTimeImmutable $maand ): array {
		global $wpdb;
		$utc   = new \DateTimeZone( 'UTC' );
		$van   = $maand->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
		$tot   = $maand->modify( '+1 month' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
		$c     = Klanten::contract( (int) $klant->id );
		$tegoed = (int) round( (float) $c->uren_per_maand * 60 );
		$t     = Schema::tabel( 'tijdregels' );
		$k     = Schema::tabel( 'kaarten' );
		// phpcs:disable WordPress.DB.PreparedSQL -- tabellen zijn vast, waarden voorbereid.
		$gebruikt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(t.minuten), 0) FROM $t t JOIN $k k ON k.id = t.kaart_id WHERE k.klant_id = %d AND t.factureerbaar = 0 AND t.eind_op IS NOT NULL AND t.start_op >= %s AND t.start_op < %s", $klant->id, $van, $tot ) );
		$apart    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(t.minuten), 0) FROM $t t JOIN $k k ON k.id = t.kaart_id WHERE k.klant_id = %d AND t.factureerbaar = 1 AND t.eind_op IS NOT NULL AND t.start_op >= %s AND t.start_op < %s", $klant->id, $van, $tot ) );
		// Tickets waar die maand aan gewerkt is, met de meeste tijd bovenaan (alleen tickets: die ziet de klant ook).
		$tickets = $wpdb->get_results( $wpdb->prepare( "SELECT k.nummer, k.titel, SUM(t.minuten) AS minuten FROM $t t JOIN $k k ON k.id = t.kaart_id WHERE k.klant_id = %d AND k.type = 'ticket' AND t.eind_op IS NOT NULL AND t.start_op >= %s AND t.start_op < %s GROUP BY k.id, k.nummer, k.titel ORDER BY minuten DESC LIMIT 5", $klant->id, $van, $tot ) );
		$opgelost = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $k WHERE klant_id = %d AND type = 'ticket' AND gesloten_op >= %s AND gesloten_op < %s", $klant->id, $van, $tot ) );
		// phpcs:enable
		$rest = $tegoed - $gebruikt;
		return array(
			'klant'    => $klant->naam,
			'maand'    => Rapportage::MAANDEN[ (int) $maand->format( 'n' ) ],
			'contract' => $c->naam,
			'gebruikt' => Uren::duur( $gebruikt ),
			'tegoed'   => Uren::duur( $tegoed ),
			'procent'  => $tegoed ? min( 100, (int) round( $gebruikt / $tegoed * 100 ) ) : 0,
			'rest'     => $rest >= 0 ? Uren::duur( $rest ) . ' over' : Uren::duur( -$rest ) . ' boven je tegoed',
			'over'     => $rest < 0,
			'apart'    => $apart ? Uren::duur( $apart ) : '',
			'opgelost' => $opgelost,
			'tickets'  => array_map(
				static fn( $r ) => array( 'nummer' => $r->nummer, 'titel' => $r->titel, 'tijd' => Uren::duur( (int) $r->minuten ), 'link' => home_url( '/portaal/tickets/' . $r->nummer ) ),
				$tickets
			),
			'link'     => home_url( '/portaal/gegevens' ),
		);
	}
}
