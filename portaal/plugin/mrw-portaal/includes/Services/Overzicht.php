<?php
/**
 * K3 — klantveilige weergave van wat er loopt (BOUWPLAN.md §5, 1B).
 *
 * Bevat bewust nooit: prioriteit, ai_*, reactietermijn, interne berichten, uren of toewijzingen.
 * Alles wat hier uitgaat staat expliciet in de whitelist hieronder.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class Overzicht {

	/** @return array<string,mixed>|null Null als de gebruiker geen klantcontact is. */
	public static function voor( \WP_User $user ): ?array {
		$klant_id = Rechten::klant_id_van( $user );
		if ( ! $klant_id ) {
			return null;
		}
		global $wpdb;
		$klant = KlantRepository::vind( $klant_id );
		$k     = Schema::tabel( 'kaarten' );
		$kol   = Schema::tabel( 'kolommen' );
		$web   = Schema::tabel( 'websites' );
		$ber   = Schema::tabel( 'berichten' );

		// Open tickets van deze klant, met het laatste moment dat de klant iets kon zien veranderen.
		$tickets = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL -- filter is voorbereid, rest is vast.
				"SELECT k.nummer, k.titel, k.gewijzigd_op, k.aangemaakt_op, k.wacht_op_klant_sinds,
					kol.sleutel AS status, kol.klant_label, w.domein,
					(SELECT MAX(b.aangemaakt_op) FROM $ber b WHERE b.kaart_id = k.id AND b.zichtbaarheid = 'klant') AS laatste_bericht
				FROM $k k
				JOIN $kol kol ON kol.id = k.kolom_id
				LEFT JOIN $web w ON w.id = k.website_id
				WHERE " . Rechten::kaart_filter_sql( $user ) . " AND k.type = 'ticket' AND k.gesloten_op IS NULL AND kol.is_eindstatus = 0
				ORDER BY k.gewijzigd_op DESC, k.id DESC"
		);

		$wacht = array();
		$open  = array();
		foreach ( $tickets as $t ) {
			$bijgewerkt = max( (string) $t->gewijzigd_op, (string) $t->laatste_bericht );
			$rij        = array(
				'nummer'     => $t->nummer,
				'titel'      => $t->titel,
				'website'    => $t->domein ?: null,
				'status'     => array( 'sleutel' => $t->status, 'label' => $t->klant_label ?: $t->status ),
				'bijgewerkt' => $bijgewerkt,
				'url'        => home_url( '/portaal/tickets/' . $t->nummer ),
			);
			if ( 'wacht_op_klant' === $t->status ) {
				$rij['sinds'] = $t->wacht_op_klant_sinds ?: $bijgewerkt;
				$wacht[]      = $rij;
			} else {
				$open[] = $rij;
			}
		}

		return array(
			'klant'       => array( 'naam' => $klant ? $klant->naam : '' ),
			'contact'     => array(
				'voornaam'   => $user->first_name ?: $user->display_name,
				'naam'       => $user->display_name,
				'initialen'  => self::initialen( $user ),
			),
			'wacht_op_jou' => $wacht,
			'open'         => $open,
			'projecten'    => self::projecten( $user, $klant && (int) $klant->uren_zichtbaar ),
			'contract'     => self::contract( $klant_id ),
			'websites'     => array_map( static fn( $w ) => $w->domein, Tickets::websites( $klant_id ) ),
		);
	}

	/** @return array<int, array<string,mixed>> */
	private static function projecten( \WP_User $user, bool $uren = false ): array {
		global $wpdb;
		$k   = Schema::tabel( 'kaarten' );
		$kol = Schema::tabel( 'kolommen' );
		$rijen = $wpdb->get_results(
			"SELECT k.id, k.nummer, k.titel, k.kolom_id, k.bord_id, k.velden, k.uren_begroot FROM $k k JOIN $kol kol ON kol.id = k.kolom_id
			WHERE " . Rechten::kaart_filter_sql( $user ) . " AND k.type = 'project' AND k.gesloten_op IS NULL AND kol.is_eindstatus = 0
			ORDER BY k.aangemaakt_op DESC" // phpcs:ignore WordPress.DB.PreparedSQL -- filter is voorbereid.
		);
		$uit = array();
		foreach ( $rijen as $p ) {
			$fasen = $wpdb->get_results(
				$wpdb->prepare( "SELECT id, klant_label FROM $kol WHERE bord_id = %d AND is_eindstatus = 0 AND sleutel <> 'nazorg' AND klant_label IS NOT NULL ORDER BY volgorde", $p->bord_id )
			);
			$huidig = array_search( (int) $p->kolom_id, array_map( static fn( $f ) => (int) $f->id, $fasen ), true );
			$velden = (array) json_decode( (string) $p->velden, true );
			$uit[]  = array(
				'nummer'        => $p->nummer,
				'titel'         => $p->titel,
				'fasen'         => array_map(
					static fn( $f, $i ) => array( 'label' => $f->klant_label, 'stand' => false === $huidig ? 'later' : ( $i < $huidig ? 'gedaan' : ( $i === $huidig ? 'nu' : 'later' ) ) ),
					$fasen,
					array_keys( $fasen )
				),
				'volgende_stap' => isset( $velden['volgende_stap'] ) && '' !== $velden['volgende_stap'] ? sanitize_text_field( (string) $velden['volgende_stap'] ) : null,
				// Uren alleen als de klant uren mag zien (T15 Contracten & uren).
				'uren'          => $uren ? self::project_uren( (int) $p->id, $p->uren_begroot ) : null,
			);
		}
		return $uit;
	}

	/** @return array{gebruikt:string, begroot:string|null, procent:int|null} */
	private static function project_uren( int $id, $begroot ): array {
		$b = Project::budget( Project::minuten( array( $id ) )[ $id ] ?? 0, $begroot );
		return array(
			'gebruikt' => Uren::duur( $b['minuten'] ),
			'begroot'  => $b['begroot'] ? Uren::duur( $b['begroot'] ) : null,
			'procent'  => $b['procent'],
		);
	}

	/** Alleen de naam van het contract; uren en reactietermijn blijven intern. */
	private static function contract( int $klant_id ): ?array {
		global $wpdb;
		$naam = $wpdb->get_var(
			$wpdb->prepare( 'SELECT naam FROM ' . Schema::tabel( 'contracten' ) . ' WHERE klant_id = %d AND (eind_op IS NULL OR eind_op >= %s) ORDER BY start_op DESC LIMIT 1', $klant_id, current_time( 'Y-m-d' ) )
		);
		return $naam ? array( 'naam' => $naam ) : null;
	}

	public static function initialen( \WP_User $user ): string {
		$delen = array_filter( array( $user->first_name, $user->last_name ) );
		if ( ! $delen ) {
			$delen = preg_split( '/\s+/', trim( $user->display_name ) ) ?: array( '?' );
		}
		$eerste = mb_substr( (string) reset( $delen ), 0, 1 );
		$laatste = count( $delen ) > 1 ? mb_substr( (string) preg_replace( '/^(van|de|der|den|el|ter|ten)\s+/i', '', (string) end( $delen ) ), 0, 1 ) : '';
		return mb_strtoupper( $eerste . $laatste );
	}
}
