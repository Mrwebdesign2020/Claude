<?php
/**
 * T7 — Uren: weekoverzicht van je eigen tijd, handmatig schrijven en corrigeren (PLAN.md §9).
 * Opslaan gebeurt altijd in exacte minuten; afronden hoort in rapportage en export.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;

defined( 'ABSPATH' ) || exit;

final class Uren {

	private const DAG_KORT = array( 1 => 'Ma', 'Di', 'Wo', 'Do', 'Vr', 'Za', 'Zo' );
	private const MAAND    = array( 1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' );

	/** 42 → "0:42", 1880 → "31:20". */
	public static function duur( int $minuten ): string {
		return intdiv( max( 0, $minuten ), 60 ) . ':' . sprintf( '%02d', max( 0, $minuten ) % 60 );
	}

	/** "1:30", "90", "1,5" of "1.5" → minuten; null als het niet te lezen is. */
	public static function lees_duur( string $tekst ): ?int {
		$tekst = trim( str_replace( ',', '.', $tekst ) );
		if ( preg_match( '/^(\d{1,2}):([0-5]\d)$/', $tekst, $m ) ) {
			return (int) $m[1] * 60 + (int) $m[2];
		}
		if ( preg_match( '/^\d+(\.\d+)?$/', $tekst ) ) {
			return str_contains( $tekst, '.' ) ? (int) round( (float) $tekst * 60 ) : (int) $tekst;
		}
		return null;
	}

	/** Maandag (lokale tijd, 00:00) van de week waar $datum in valt. */
	public static function maandag( ?string $datum = null ): \DateTimeImmutable {
		$d = null;
		if ( $datum && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $datum ) ) {
			$d = \DateTimeImmutable::createFromFormat( '!Y-m-d', $datum, wp_timezone() ) ?: null;
		}
		$d ??= new \DateTimeImmutable( 'today', wp_timezone() );
		return $d->setTime( 0, 0 )->modify( '-' . ( (int) $d->format( 'N' ) - 1 ) . ' days' );
	}

	private static function utc( \DateTimeImmutable $d ): string {
		return $d->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	/** @return object[] */
	private static function rijen( int $user_id, \DateTimeImmutable $van, \DateTimeImmutable $tot ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL -- vaste tabellen.
		return $wpdb->get_results( $wpdb->prepare( 'SELECT t.*, k.nummer, k.titel, k.klant_id, kl.naam AS klant FROM ' . Schema::tabel( 'tijdregels' ) . ' t JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = t.kaart_id LEFT JOIN ' . Schema::tabel( 'klanten' ) . ' kl ON kl.id = k.klant_id WHERE t.user_id = %d AND t.start_op >= %s AND t.start_op < %s ORDER BY t.start_op, t.id', $user_id, self::utc( $van ), self::utc( $tot ) ) );
	}

	/** @return array<string,mixed> */
	public static function regel( \WP_User $kijker, object $r ): array {
		$loopt   = null !== $r->loopt_user_id;
		$start   = Tijd::lokaal( $r->start_op );
		$minuten = $loopt ? (int) floor( ( time() - strtotime( $r->start_op . ' UTC' ) ) / 60 ) : (int) $r->minuten;
		return array(
			'id'            => (int) $r->id,
			'dag'           => $start->format( 'Y-m-d' ),
			'van'           => $start->format( 'H:i' ),
			'tot'           => $loopt || ! $r->eind_op ? null : Tijd::uur( $r->eind_op ),
			'minuten'       => $minuten,
			'duur'          => self::duur( $minuten ),
			'loopt'         => $loopt,
			'nummer'        => $r->nummer,
			'klant'         => $r->klant ?: 'Mr. Webdesign',
			'titel'         => $r->titel,
			'omschrijving'  => (string) $r->omschrijving,
			'factureerbaar' => (bool) (int) $r->factureerbaar,
			'bron'          => $r->bron,
			'op_slot'       => $r->gefactureerd_op && ! $kijker->has_cap( 'mrw_beheer' ),
			'url'           => Bord::url( $r->nummer ),
		);
	}

	/**
	 * Weekoverzicht van de ingelogde persoon.
	 *
	 * @return array<string,mixed>
	 */
	public static function week( \WP_User $user, ?string $week = null, ?string $dag = null ): array {
		$ma      = self::maandag( $week );
		$volgend = $ma->modify( '+7 days' );
		$vandaag = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
		$regels  = array_map( static fn( $r ) => self::regel( $user, $r ), self::rijen( $user->ID, $ma, $volgend ) );

		$per_dag = array();
		foreach ( $regels as $r ) {
			$per_dag[ $r['dag'] ] = ( $per_dag[ $r['dag'] ] ?? 0 ) + $r['minuten'];
		}
		$dagen = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$d   = $ma->modify( "+$i days" );
			$key = $d->format( 'Y-m-d' );
			if ( $i >= 5 && empty( $per_dag[ $key ] ) ) {
				continue; // Weekend alleen tonen als er tijd op staat.
			}
			$dagen[] = array(
				'datum'   => $key,
				'label'   => self::DAG_KORT[ $i + 1 ] . ' ' . $d->format( 'j' ),
				'minuten' => $per_dag[ $key ] ?? 0,
				'duur'    => self::duur( $per_dag[ $key ] ?? 0 ),
				'vandaag' => $key === $vandaag,
			);
		}
		$datums = array_column( $dagen, 'datum' );
		$gekozen = in_array( (string) $dag, $datums, true ) ? (string) $dag : ( in_array( $vandaag, $datums, true ) ? $vandaag : $datums[0] );

		$totaal   = array_sum( array_column( $regels, 'minuten' ) );
		$fact     = array_sum( array_map( static fn( $r ) => $r['factureerbaar'] && ! $r['loopt'] ? $r['minuten'] : 0, $regels ) );
		$contract = 0;
		foreach ( self::rijen( $user->ID, $ma, $volgend ) as $r ) {
			if ( $r->klant_id && ! (int) $r->factureerbaar && null === $r->loopt_user_id ) {
				$contract += (int) $r->minuten;
			}
		}
		$doel = (int) ( get_user_meta( $user->ID, 'mrw_uren_per_week', true ) ?: 40 );
		$vr   = $ma->modify( '+4 days' );
		$zelfde_maand = $ma->format( 'n' ) === $vr->format( 'n' );
		$bereik_kort  = $zelfde_maand
			? $ma->format( 'j' ) . ' – ' . $vr->format( 'j' ) . ' ' . substr( self::MAAND[ (int) $vr->format( 'n' ) ], 0, 3 )
			: $ma->format( 'j' ) . ' ' . substr( self::MAAND[ (int) $ma->format( 'n' ) ], 0, 3 ) . ' – ' . $vr->format( 'j' ) . ' ' . substr( self::MAAND[ (int) $vr->format( 'n' ) ], 0, 3 );
		$bereik_lang  = $zelfde_maand
			? $ma->format( 'j' ) . ' – ' . $vr->format( 'j' ) . ' ' . self::MAAND[ (int) $vr->format( 'n' ) ]
			: $ma->format( 'j' ) . ' ' . self::MAAND[ (int) $ma->format( 'n' ) ] . ' – ' . $vr->format( 'j' ) . ' ' . self::MAAND[ (int) $vr->format( 'n' ) ];

		return array(
			'week'      => $ma->format( 'Y-m-d' ),
			'nummer'    => (int) $ma->format( 'W' ),
			'kop'       => 'Week ' . (int) $ma->format( 'W' ) . ' · ' . $bereik_kort,
			'sub'       => 'Week ' . (int) $ma->format( 'W' ) . ' · ' . $bereik_lang,
			'vorige'    => $ma->modify( '-7 days' )->format( 'Y-m-d' ),
			'volgende'  => $volgend->format( 'Y-m-d' ),
			'dagen'     => $dagen,
			'dag'       => $gekozen,
			'regels'    => array_values( array_filter( $regels, static fn( $r ) => $r['dag'] === $gekozen ) ),
			'totalen'   => array(
				'week'          => self::duur( $totaal ),
				'doel'          => $doel,
				'factureerbaar' => self::duur( $fact ),
				'procent'       => $totaal ? (int) round( $fact / $totaal * 100 ) : 0,
				'contract'      => self::duur( $contract ),
				'vandaag'       => self::duur( $per_dag[ $vandaag ] ?? 0 ),
				'vandaag_regels' => count( array_filter( $regels, static fn( $r ) => $r['dag'] === $vandaag ) ),
			),
		);
	}

	public static function vind( \WP_User $user, int $id ): ?object {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'tijdregels' ) . ' WHERE id = %d', $id ) );
		if ( ! $r || ! Roles::is_team( $user ) ) {
			return null;
		}
		return (int) $r->user_id === $user->ID || $user->has_cap( 'mrw_tijd_alles' ) ? $r : null;
	}

	/**
	 * Handmatig schrijven (zonder $bestaand) of corrigeren. Velden: kaart (nummer), datum, van, tot of duur,
	 * omschrijving, factureerbaar. Bij corrigeren gelden de bestaande waarden voor wat niet is meegegeven.
	 *
	 * @param array<string,mixed> $data
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function opslaan( \WP_User $user, array $data, ?object $bestaand = null ) {
		if ( ! Roles::is_team( $user ) ) {
			return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
		}
		if ( $bestaand ) {
			if ( $bestaand->gefactureerd_op && ! $user->has_cap( 'mrw_beheer' ) ) {
				return new \WP_Error( 'mrw_op_slot', 'Deze tijd is al gefactureerd. Alleen een beheerder kan hem nog aanpassen.', array( 'status' => 403 ) );
			}
			if ( null !== $bestaand->loopt_user_id ) {
				return new \WP_Error( 'mrw_timer_loopt', 'Deze timer loopt nog. Stop hem eerst.', array( 'status' => 409 ) );
			}
			$start = Tijd::lokaal( $bestaand->start_op );
			$kaart = KaartRepository::vind( (int) $bestaand->kaart_id );
			$basis = array(
				'kaart'         => $kaart ? $kaart->nummer : '',
				'datum'         => $start->format( 'Y-m-d' ),
				'van'           => $start->format( 'H:i' ),
				'duur'          => (string) $bestaand->minuten,
				'omschrijving'  => $bestaand->omschrijving,
				'factureerbaar' => (bool) (int) $bestaand->factureerbaar,
			);
			$data  = array_merge( $basis, $data );
		}

		$fouten = array();
		$kaart  = KaartRepository::vind_nummer_voor( $user, strtoupper( trim( (string) ( $data['kaart'] ?? '' ) ) ) );
		if ( ! $kaart || ! Rechten::mag_kaart_bewerken( $user, $kaart ) ) {
			$fouten['kaart'] = 'Kies een kaart, bijvoorbeeld T-1042.';
		}
		$datum = (string) ( $data['datum'] ?? '' );
		$d     = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $datum ) ? \DateTimeImmutable::createFromFormat( '!Y-m-d', $datum, wp_timezone() ) : false;
		if ( ! $d || $d->format( 'Y-m-d' ) !== $datum ) {
			$fouten['datum'] = 'Geen geldige datum.';
		}
		$van = (string) ( $data['van'] ?? '' );
		if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $van ) ) {
			$fouten['van'] = 'Vul een begintijd in, bijvoorbeeld 09:30.';
		}
		$minuten = null;
		if ( isset( $data['tot'] ) && '' !== (string) $data['tot'] ) {
			if ( preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', (string) $data['tot'] ) && empty( $fouten['van'] ) ) {
				$minuten = ( (int) substr( $data['tot'], 0, 2 ) * 60 + (int) substr( $data['tot'], 3 ) ) - ( (int) substr( $van, 0, 2 ) * 60 + (int) substr( $van, 3 ) );
			}
			if ( null === $minuten || $minuten < 1 ) {
				$fouten['tot'] = 'De eindtijd moet na de begintijd liggen.';
			}
		} else {
			$minuten = self::lees_duur( (string) ( $data['duur'] ?? '' ) );
			if ( null === $minuten || $minuten < 1 || $minuten > Timer::MAX_MINUTEN ) {
				$fouten['duur'] = 'Vul een duur in, bijvoorbeeld 1:30.';
			}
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

		$start_lokaal = $d->setTime( (int) substr( $van, 0, 2 ), (int) substr( $van, 3 ) );
		$factureerbaar = array_key_exists( 'factureerbaar', $data ) && null !== $data['factureerbaar']
			? (bool) $data['factureerbaar']
			: Timer::voorstel( $kaart, $minuten, $bestaand ? (int) $bestaand->id : 0 )['factureerbaar'];
		$rij = array(
			'kaart_id'      => (int) $kaart->id,
			'start_op'      => self::utc( $start_lokaal ),
			'eind_op'       => self::utc( $start_lokaal->modify( "+$minuten minutes" ) ),
			'minuten'       => $minuten,
			'omschrijving'  => $omschrijving,
			'factureerbaar' => $factureerbaar ? 1 : 0,
		);

		global $wpdb;
		if ( $bestaand ) {
			$wpdb->update( Schema::tabel( 'tijdregels' ), $rij, array( 'id' => (int) $bestaand->id ) );
			$id = (int) $bestaand->id;
			Tickets::log( (int) $kaart->id, $user->ID, 'tijd_gewijzigd', array( 'tijdregel_id' => $id, 'minuten' => $minuten ) );
		} else {
			$wpdb->insert( Schema::tabel( 'tijdregels' ), $rij + array( 'user_id' => $user->ID, 'bron' => 'handmatig' ) );
			$id = (int) $wpdb->insert_id;
			Tickets::log( (int) $kaart->id, $user->ID, 'tijd_geschreven', array( 'tijdregel_id' => $id, 'minuten' => $minuten ) );
		}
		Project::controleer_budget( (int) $kaart->id );
		return array( 'id' => $id, 'minuten' => $minuten, 'factureerbaar' => $factureerbaar );
	}

	/** Alleen factureerbaar aan/uit zetten (schakelaar in T7). @return true|\WP_Error */
	public static function factureerbaar( \WP_User $user, object $regel, bool $aan ) {
		if ( $regel->gefactureerd_op && ! $user->has_cap( 'mrw_beheer' ) ) {
			return new \WP_Error( 'mrw_op_slot', 'Deze tijd is al gefactureerd. Alleen een beheerder kan hem nog aanpassen.', array( 'status' => 403 ) );
		}
		if ( null !== $regel->loopt_user_id ) {
			return new \WP_Error( 'mrw_timer_loopt', 'Deze timer loopt nog. Je kiest factureerbaar bij het stoppen.', array( 'status' => 409 ) );
		}
		global $wpdb;
		$wpdb->update( Schema::tabel( 'tijdregels' ), array( 'factureerbaar' => $aan ? 1 : 0 ), array( 'id' => (int) $regel->id ) );
		return true;
	}

	/** @return true|\WP_Error */
	public static function verwijder( \WP_User $user, object $regel ) {
		if ( $regel->gefactureerd_op && ! $user->has_cap( 'mrw_beheer' ) ) {
			return new \WP_Error( 'mrw_op_slot', 'Deze tijd is al gefactureerd. Alleen een beheerder kan hem nog verwijderen.', array( 'status' => 403 ) );
		}
		global $wpdb;
		$wpdb->delete( Schema::tabel( 'tijdregels' ), array( 'id' => (int) $regel->id ) );
		Tickets::log( (int) $regel->kaart_id, $user->ID, 'tijd_verwijderd', array( 'minuten' => (int) $regel->minuten ) );
		return true;
	}

	/** Tijdregels op één kaart (tab Tijd in T3). @return array<int, array<string,mixed>> */
	public static function op_kaart( \WP_User $user, int $kaart_id ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL -- vaste tabellen.
		$rijen = $wpdb->get_results( $wpdb->prepare( 'SELECT t.*, k.nummer, k.titel, k.klant_id, NULL AS klant FROM ' . Schema::tabel( 'tijdregels' ) . ' t JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = t.kaart_id WHERE t.kaart_id = %d ORDER BY t.start_op DESC, t.id DESC', $kaart_id ) );
		return array_map(
			static function ( $r ) use ( $user ) {
				$u = get_userdata( (int) $r->user_id );
				return self::regel( $user, $r ) + array(
					'wie'       => $u ? $u->display_name : '',
					'initialen' => $u ? Overzicht::initialen( $u ) : '?',
					'datum'     => Tijd::datum( Tijd::lokaal( $r->start_op ) ),
				);
			},
			$rijen
		);
	}

	/** Kaarten om tijd op te schrijven: open, of de laatste 30 dagen gesloten. @return array<int, array{nummer:string, label:string}> */
	public static function kaartkeuze(): array {
		global $wpdb;
		$grens = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.PreparedSQL -- vaste tabellen.
		$rijen = $wpdb->get_results( $wpdb->prepare( 'SELECT k.nummer, k.titel, kl.naam AS klant FROM ' . Schema::tabel( 'kaarten' ) . ' k LEFT JOIN ' . Schema::tabel( 'klanten' ) . " kl ON kl.id = k.klant_id WHERE k.type IN ('ticket', 'project') AND (k.gesloten_op IS NULL OR k.gesloten_op >= %s) ORDER BY k.id DESC LIMIT 300", $grens ) );
		return array_map( static fn( $r ) => array( 'nummer' => $r->nummer, 'label' => $r->titel . ' · ' . ( $r->klant ?: 'Mr. Webdesign' ) ), $rijen );
	}

	public static function totaal_op_kaart( int $kaart_id ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(minuten), 0) FROM ' . Schema::tabel( 'tijdregels' ) . ' WHERE kaart_id = %d AND eind_op IS NOT NULL', $kaart_id ) );
	}

	/** CSV van de eigen week (puntkomma's, voor Excel in het Nederlands). */
	public static function csv( \WP_User $user, ?string $week = null ): string {
		$ma  = self::maandag( $week );
		$uit = fopen( 'php://temp', 'r+' );
		fputs( $uit, "\xEF\xBB\xBF" ); // BOM, zodat Excel de é's goed leest.
		fputcsv( $uit, array( 'Datum', 'Van', 'Tot', 'Minuten', 'Uren', 'Kaart', 'Klant', 'Titel', 'Omschrijving', 'Factureerbaar' ), ';', '"', '' );
		foreach ( self::rijen( $user->ID, $ma, $ma->modify( '+7 days' ) ) as $r ) {
			if ( null !== $r->loopt_user_id ) {
				continue;
			}
			$g = self::regel( $user, $r );
			fputcsv(
				$uit,
				array_map(
					// Geen formules: een cel die met = + - @ begint, krijgt een apostrof ervoor.
					static fn( $v ) => is_string( $v ) && preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v,
					array( $g['dag'], $g['van'], (string) $g['tot'], (string) $g['minuten'], str_replace( '.', ',', (string) round( $g['minuten'] / 60, 2 ) ), $g['nummer'], $g['klant'], $g['titel'], $g['omschrijving'], $g['factureerbaar'] ? 'ja' : 'nee' )
				),
				';',
				'"',
				''
			);
		}
		rewind( $uit );
		$tekst = (string) stream_get_contents( $uit );
		fclose( $uit );
		return $tekst;
	}
}
