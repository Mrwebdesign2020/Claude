<?php
/**
 * T8 — Rapportage (basis, 1F): uren per klant per maand, contracten en een CSV voor de facturatie.
 * Ruwe minuten in de database; de CSV rondt af op een kwartier.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;

defined( 'ABSPATH' ) || exit;

final class Rapportage {

	public const MAANDEN = array( 1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' );

	private static function mag( \WP_User $user ): bool {
		return Roles::is_team( $user ) && $user->has_cap( 'mrw_rapportage' );
	}

	/** "142 u" of "6:30 u". */
	public static function uren( int $minuten ): string {
		return ( 0 === $minuten % 60 ? (string) intdiv( $minuten, 60 ) : Uren::duur( $minuten ) ) . ' u';
	}

	/** Afgerond op een kwartier, als decimaal getal met komma: 95 min → "1,50". */
	public static function kwartier( int $minuten ): string {
		return number_format( round( $minuten / 15 ) * 15 / 60, 2, ',', '' );
	}

	/** @return array{0:\DateTimeImmutable,1:string,2:string} lokale maandstart, UTC-start, UTC-eind */
	private static function maand( string $periode ): array {
		$zone = wp_timezone();
		$dt   = preg_match( '/^(\d{4})-(\d{2})$/', $periode, $m ) && checkdate( (int) $m[2], 1, (int) $m[1] )
			? new \DateTimeImmutable( "{$m[1]}-{$m[2]}-01 00:00", $zone )
			: new \DateTimeImmutable( 'first day of this month 00:00', $zone );
		$utc  = new \DateTimeZone( 'UTC' );
		return array( $dt, $dt->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $dt->modify( '+1 month' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ) );
	}

	/** De laatste twaalf maanden voor de keuzelijst. @return array<int,array{waarde:string,naam:string}> */
	public static function maanden(): array {
		$nu  = new \DateTimeImmutable( 'first day of this month', wp_timezone() );
		$uit = array();
		for ( $i = 0; $i < 12; $i++ ) {
			$m     = $nu->modify( "-$i month" );
			$uit[] = array( 'waarde' => $m->format( 'Y-m' ), 'naam' => ucfirst( self::MAANDEN[ (int) $m->format( 'n' ) ] ) . ' ' . $m->format( 'Y' ) );
		}
		return $uit;
	}

	/**
	 * @param array{periode?:string, medewerker?:int, klant?:int} $f
	 * @return array<string,mixed>|null
	 */
	public static function voor( \WP_User $user, array $f = array() ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		global $wpdb;
		list( $start, $van, $tot ) = self::maand( (string) ( $f['periode'] ?? '' ) );
		$medewerker = (int) ( $f['medewerker'] ?? 0 );
		$klant      = (int) ( $f['klant'] ?? 0 );
		$t          = Schema::tabel( 'tijdregels' );
		$k          = Schema::tabel( 'kaarten' );

		$waar = $wpdb->prepare( 't.eind_op IS NOT NULL AND t.start_op >= %s AND t.start_op < %s', $van, $tot );
		if ( $medewerker ) {
			$waar .= $wpdb->prepare( ' AND t.user_id = %d', $medewerker );
		}
		if ( $klant ) {
			$waar .= $wpdb->prepare( ' AND k.klant_id = %d', $klant );
		}
		// phpcs:disable WordPress.DB.PreparedSQL -- $waar is hierboven voorbereid, tabellen zijn vast.
		$rijen = $wpdb->get_results(
			"SELECT k.klant_id, SUM(CASE WHEN t.factureerbaar = 1 THEN t.minuten ELSE 0 END) AS fact, SUM(CASE WHEN t.factureerbaar = 1 THEN 0 ELSE t.minuten END) AS niet
			FROM $t t JOIN $k k ON k.id = t.kaart_id WHERE $waar GROUP BY k.klant_id"
		);
		$mensen = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT t.user_id) FROM $t t JOIN $k k ON k.id = t.kaart_id WHERE $waar" );
		// phpcs:enable

		$namen = array();
		foreach ( $wpdb->get_results( 'SELECT id, naam FROM ' . Schema::tabel( 'klanten' ) . ' ORDER BY naam' ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL -- vaste query.
			$namen[ (int) $r->id ] = $r->naam;
		}
		$per_klant = array();
		foreach ( $rijen as $r ) {
			$fact        = (int) $r->fact;
			$niet        = (int) $r->niet;
			$per_klant[] = array(
				'id'      => (int) $r->klant_id,
				'naam'    => $r->klant_id ? ( $namen[ (int) $r->klant_id ] ?? 'Onbekende klant' ) : 'Intern',
				'fact'    => $fact,
				'niet'    => $niet,
				'totaal'  => $fact + $niet,
				'uren'    => self::uren( $fact + $niet ),
			);
		}
		usort( $per_klant, static fn( $a, $b ) => array( 0 === $a['id'], -$a['totaal'], $a['naam'] ) <=> array( 0 === $b['id'], -$b['totaal'], $b['naam'] ) );
		$hoogste = max( array_merge( array( 1 ), array_column( $per_klant, 'totaal' ) ) );
		foreach ( $per_klant as &$p ) {
			$p['breedte_fact'] = round( $p['fact'] / $hoogste * 100, 1 );
			$p['breedte_niet'] = round( $p['niet'] / $hoogste * 100, 1 );
		}
		unset( $p );

		$totaal   = (int) array_sum( array_column( $per_klant, 'totaal' ) );
		$fact     = (int) array_sum( array_column( $per_klant, 'fact' ) );
		$contract = self::contracten( $start, $van, $tot, $klant );
		$maand    = self::MAANDEN[ (int) $start->format( 'n' ) ];

		return array(
			'filters'    => array( 'periode' => $start->format( 'Y-m' ), 'medewerker' => $medewerker, 'klant' => $klant ),
			'maand'      => $maand,
			'kaarten'    => array(
				'totaal'   => array( 'waarde' => self::uren( $totaal ), 'sub' => $mensen . ' ' . ( 1 === $mensen ? 'medewerker' : 'medewerkers' ) ),
				'fact'     => array( 'waarde' => self::uren( $fact ), 'sub' => $totaal ? round( $fact / $totaal * 100 ) . '%' : '–' ),
				'contract' => array( 'waarde' => ( 0 === $contract['gebruikt'] % 60 && 0 === $contract['tegoed'] % 60 ? self::uren_kort( $contract['gebruikt'] ) . ' / ' . self::uren_kort( $contract['tegoed'] ) : Uren::duur( $contract['gebruikt'] ) . ' / ' . Uren::duur( $contract['tegoed'] ) ) . ' u', 'sub' => count( $contract['lijst'] ) . ' ' . ( 1 === count( $contract['lijst'] ) ? 'contract' : 'contracten' ) ),
				'buiten'   => array( 'waarde' => self::uren( $contract['buiten'] ), 'sub' => 'factureren', 'let_op' => $contract['buiten'] > 0 ),
			),
			'per_klant'  => $per_klant,
			'contracten' => $contract['lijst'],
		);
	}

	/** "21" of "21:30" (zonder "u"). */
	private static function uren_kort( int $minuten ): string {
		return 0 === $minuten % 60 ? (string) intdiv( $minuten, 60 ) : Uren::duur( $minuten );
	}

	/**
	 * Contracten die in deze maand liepen: verbruik (niet apart gefactureerd) tegen het tegoed, voor alle medewerkers.
	 *
	 * @return array{gebruikt:int, tegoed:int, buiten:int, lijst:array<int,array<string,mixed>>}
	 */
	private static function contracten( \DateTimeImmutable $start, string $van, string $tot, int $klant ): array {
		global $wpdb;
		$eerste  = $start->format( 'Y-m-d' );
		$laatste = $start->modify( 'last day of this month' )->format( 'Y-m-d' );
		$sql     = 'SELECT c.klant_id, c.naam, c.uren_per_maand, kl.naam AS klant FROM ' . Schema::tabel( 'contracten' ) . ' c JOIN ' . Schema::tabel( 'klanten' ) . ' kl ON kl.id = c.klant_id WHERE c.start_op <= %s AND (c.eind_op IS NULL OR c.eind_op >= %s) AND c.uren_per_maand > 0';
		$args    = array( $laatste, $eerste );
		if ( $klant ) {
			$sql   .= ' AND c.klant_id = %d';
			$args[] = $klant;
		}
		$lijst = array();
		$som   = array( 'gebruikt' => 0, 'tegoed' => 0, 'buiten' => 0 );
		foreach ( $wpdb->get_results( $wpdb->prepare( $sql . ' ORDER BY kl.naam', ...$args ) ) as $c ) { // phpcs:ignore WordPress.DB.PreparedSQL
			if ( isset( $lijst[ (int) $c->klant_id ] ) ) {
				continue; // Eén contract per klant per maand.
			}
			$tegoed   = (int) round( (float) $c->uren_per_maand * 60 );
			$gebruikt = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(t.minuten), 0) FROM ' . Schema::tabel( 'tijdregels' ) . ' t JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = t.kaart_id WHERE k.klant_id = %d AND t.factureerbaar = 0 AND t.eind_op IS NOT NULL AND t.start_op >= %s AND t.start_op < %s', $c->klant_id, $van, $tot ) );
			$buiten   = max( 0, $gebruikt - $tegoed );
			$lijst[ (int) $c->klant_id ] = array(
				'klant'    => $c->klant,
				'contract' => $c->naam,
				'gebruikt' => $gebruikt,
				'tegoed'   => $tegoed,
				'buiten'   => $buiten,
				'tekst'    => Uren::duur( $gebruikt ) . ' / ' . Uren::duur( $tegoed ),
				'over'     => $buiten ? '+' . Uren::duur( $buiten ) : '',
				'url'      => home_url( '/team/klanten/' . $c->klant_id ),
			);
			$som['gebruikt'] += $gebruikt;
			$som['tegoed']   += $tegoed;
			$som['buiten']   += $buiten;
		}
		return $som + array( 'lijst' => array_values( $lijst ) );
	}

	/** Keuzes voor de filters. @return array<string,mixed> */
	public static function keuzes(): array {
		global $wpdb;
		$team = get_users( array( 'role__in' => array( Roles::MEDEWERKER, Roles::BEHEERDER ), 'orderby' => 'display_name' ) );
		return array(
			'maanden'     => self::maanden(),
			'medewerkers' => array_map( static fn( $u ) => array( 'id' => $u->ID, 'naam' => $u->display_name ), $team ),
			'klanten'     => array_map( static fn( $k ) => array( 'id' => (int) $k->id, 'naam' => $k->naam ), $wpdb->get_results( 'SELECT id, naam FROM ' . Schema::tabel( 'klanten' ) . ' ORDER BY naam' ) ), // phpcs:ignore WordPress.DB.PreparedSQL
		);
	}

	/** CSV per klant voor de facturatie, uren afgerond op een kwartier. Puntkomma's zodat Excel (NL) het meteen goed opent. */
	public static function csv( \WP_User $user, array $f = array() ): ?string {
		$r = self::voor( $user, $f );
		if ( ! $r ) {
			return null;
		}
		$contract = array();
		foreach ( $r['contracten'] as $c ) {
			$contract[ $c['klant'] ] = $c;
		}
		$regels   = array( array( 'Klant', 'Maand', 'Factureerbaar (uur)', 'Niet factureerbaar (uur)', 'Totaal (uur)', 'Contract', 'Tegoed (uur)', 'Buiten contract (uur)' ) );
		$maand    = $r['filters']['periode'];
		foreach ( $r['per_klant'] as $p ) {
			$c        = $contract[ $p['naam'] ] ?? null;
			$regels[] = array( $p['naam'], $maand, self::kwartier( $p['fact'] ), self::kwartier( $p['niet'] ), self::kwartier( $p['totaal'] ), $c ? $c['contract'] : '', $c ? self::kwartier( $c['tegoed'] ) : '', $c ? self::kwartier( $c['buiten'] ) : '' );
		}
		$uit = "\xEF\xBB\xBF"; // BOM: Excel leest dan UTF-8.
		foreach ( $regels as $regel ) {
			$uit .= implode( ';', array_map( static fn( $v ) => '"' . str_replace( '"', '""', (string) preg_replace( '/^([=+\-@])/', "'$1", (string) $v ) ) . '"', $regel ) ) . "\r\n";
		}
		return $uit;
	}
}
