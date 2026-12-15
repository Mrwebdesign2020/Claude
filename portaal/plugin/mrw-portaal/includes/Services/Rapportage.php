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

	public const WEERGAVEN = array( 'klant' => 'Per klant', 'project' => 'Per project', 'medewerker' => 'Per medewerker' );

	/**
	 * Een maand (YYYY-MM) of een heel jaar (YYYY, tot en met deze maand).
	 *
	 * @return array{0:\DateTimeImmutable,1:string,2:string,3:\DateTimeImmutable[],4:string} lokale start, UTC-start, UTC-eind, maanden, sleutel
	 */
	private static function maand( string $periode ): array {
		$zone = wp_timezone();
		$utc  = new \DateTimeZone( 'UTC' );
		$nu   = new \DateTimeImmutable( 'first day of this month 00:00', $zone );
		if ( preg_match( '/^(\d{4})$/', $periode, $m ) && (int) $m[1] >= 2000 && (int) $m[1] <= (int) $nu->format( 'Y' ) ) {
			$dt    = new \DateTimeImmutable( "{$m[1]}-01-01 00:00", $zone );
			$eind  = $m[1] === $nu->format( 'Y' ) ? $nu->modify( '+1 month' ) : $dt->modify( '+1 year' );
			$lijst = array();
			for ( $x = $dt; $x < $eind; $x = $x->modify( '+1 month' ) ) {
				$lijst[] = $x;
			}
			return array( $dt, $dt->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $eind->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $lijst, $m[1] );
		}
		$dt = preg_match( '/^(\d{4})-(\d{2})$/', $periode, $m ) && checkdate( (int) $m[2], 1, (int) $m[1] )
			? new \DateTimeImmutable( "{$m[1]}-{$m[2]}-01 00:00", $zone )
			: $nu;
		return array( $dt, $dt->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $dt->modify( '+1 month' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), array( $dt ), $dt->format( 'Y-m' ) );
	}

	/** De laatste twaalf maanden voor de keuzelijst. @return array<int,array{waarde:string,naam:string}> */
	public static function maanden(): array {
		$nu  = new \DateTimeImmutable( 'first day of this month', wp_timezone() );
		$uit = array();
		for ( $i = 0; $i < 12; $i++ ) {
			$m     = $nu->modify( "-$i month" );
			$uit[] = array( 'waarde' => $m->format( 'Y-m' ), 'naam' => ucfirst( self::MAANDEN[ (int) $m->format( 'n' ) ] ) . ' ' . $m->format( 'Y' ) );
		}
		$jaar = (int) $nu->format( 'Y' );
		$uit[] = array( 'waarde' => (string) $jaar, 'naam' => 'Heel ' . $jaar );
		$uit[] = array( 'waarde' => (string) ( $jaar - 1 ), 'naam' => 'Heel ' . ( $jaar - 1 ) );
		return $uit;
	}

	/**
	 * @param array{periode?:string, medewerker?:int, klant?:int, weergave?:string} $f
	 * @return array<string,mixed>|null
	 */
	public static function voor( \WP_User $user, array $f = array() ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		global $wpdb;
		list( $start, $van, $tot, $maanden, $sleutel ) = self::maand( (string) ( $f['periode'] ?? '' ) );
		$weergave   = isset( self::WEERGAVEN[ $f['weergave'] ?? '' ] ) ? (string) $f['weergave'] : 'klant';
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
			"SELECT k.klant_id, SUM(CASE WHEN t.factureerbaar = 1 THEN t.minuten ELSE 0 END) AS fact, SUM(CASE WHEN t.factureerbaar = 1 THEN 0 ELSE t.minuten END) AS niet,
				SUM(CASE WHEN t.factureerbaar = 1 AND t.gefactureerd_op IS NULL THEN t.minuten ELSE 0 END) AS open_fact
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
				// Nog te factureren: factureerbare tijd die nog niet als gefactureerd is gemarkeerd.
				'open'    => (int) $r->open_fact,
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
		$contract = self::contracten_periode( $maanden, $klant );
		$maand    = 1 === count( $maanden ) ? self::MAANDEN[ (int) $start->format( 'n' ) ] : $start->format( 'Y' );

		return array(
			'filters'    => array( 'periode' => $sleutel, 'medewerker' => $medewerker, 'klant' => $klant, 'weergave' => $weergave ),
			'markeren'   => $user->has_cap( 'mrw_beheer' ) && ! $medewerker,
			'per_project'    => 'project' === $weergave ? self::per_project( $waar ) : array(),
			'per_medewerker' => 'medewerker' === $weergave ? self::per_medewerker( $waar ) : array(),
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

	/**
	 * Factureerbare uren van een klant in een periode als gefactureerd markeren (of dat terugdraaien).
	 * Daarna zitten die regels op slot voor iedereen behalve beheer (T7).
	 *
	 * @return array{regels:int, tekst:string}|\WP_Error
	 */
	public static function markeer( \WP_User $user, string $periode, int $klant, bool $aan = true ) {
		if ( ! Roles::is_team( $user ) || ! $user->has_cap( 'mrw_beheer' ) ) {
			return new \WP_Error( 'mrw_verboden', 'Alleen beheer kan uren als gefactureerd markeren.', array( 'status' => 403 ) );
		}
		if ( $klant <= 0 || ! \MrwPortaal\Repositories\KlantRepository::vind( $klant ) ) {
			return new \WP_Error( 'mrw_ongeldig', 'Kies een klant.', array( 'status' => 400, 'velden' => array( 'klant' => 'Kies een klant.' ) ) );
		}
		global $wpdb;
		list( , $van, $tot, , $sleutel ) = self::maand( $periode );
		$t = Schema::tabel( 'tijdregels' );
		// phpcs:disable WordPress.DB.PreparedSQL -- tabellen zijn vast, waarden voorbereid.
		$waar = $wpdb->prepare(
			'factureerbaar = 1 AND eind_op IS NOT NULL AND start_op >= %s AND start_op < %s AND kaart_id IN (SELECT id FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE klant_id = %d)',
			$van,
			$tot,
			$klant
		);
		$aantal = $aan
			? $wpdb->query( $wpdb->prepare( "UPDATE $t SET gefactureerd_op = %s WHERE gefactureerd_op IS NULL AND $waar", current_time( 'mysql', true ) ) )
			: $wpdb->query( "UPDATE $t SET gefactureerd_op = NULL WHERE gefactureerd_op IS NOT NULL AND $waar" );
		// phpcs:enable
		$aantal = (int) $aantal;
		$tekst  = $aan
			? ( $aantal ? sprintf( '%d %s als gefactureerd gemarkeerd.', $aantal, 1 === $aantal ? 'tijdregel' : 'tijdregels' ) : 'Er was niets meer te factureren.' )
			: sprintf( '%d %s weer open gezet.', $aantal, 1 === $aantal ? 'tijdregel' : 'tijdregels' );
		return array( 'regels' => $aantal, 'tekst' => $tekst, 'periode' => $sleutel );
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

	/**
	 * Contracten over meerdere maanden: per maand verbruik tegen tegoed, opgeteld per klant.
	 *
	 * @param \DateTimeImmutable[] $maanden
	 * @return array{gebruikt:int, tegoed:int, buiten:int, lijst:array<int,array<string,mixed>>}
	 */
	private static function contracten_periode( array $maanden, int $klant ): array {
		$utc = new \DateTimeZone( 'UTC' );
		if ( 1 === count( $maanden ) ) {
			$m = $maanden[0];
			return self::contracten( $m, $m->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $m->modify( '+1 month' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $klant );
		}
		$som   = array( 'gebruikt' => 0, 'tegoed' => 0, 'buiten' => 0 );
		$lijst = array();
		foreach ( $maanden as $m ) {
			$r = self::contracten( $m, $m->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $m->modify( '+1 month' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $klant );
			foreach ( array( 'gebruikt', 'tegoed', 'buiten' ) as $k ) {
				$som[ $k ] += $r[ $k ];
			}
			foreach ( $r['lijst'] as $c ) {
				$id = $c['url'];
				if ( ! isset( $lijst[ $id ] ) ) {
					$lijst[ $id ] = $c;
				} else {
					foreach ( array( 'gebruikt', 'tegoed', 'buiten' ) as $k ) {
						$lijst[ $id ][ $k ] += $c[ $k ];
					}
				}
			}
		}
		foreach ( $lijst as &$c ) {
			$c['tekst'] = Uren::duur( $c['gebruikt'] ) . ' / ' . Uren::duur( $c['tegoed'] );
			$c['over']  = $c['buiten'] ? '+' . Uren::duur( $c['buiten'] ) : '';
		}
		unset( $c );
		return $som + array( 'lijst' => array_values( $lijst ) );
	}

	/**
	 * Per project: tijd in de periode (eigen tijd en gekoppelde tickets), plus begroot tegenover besteed over de hele looptijd.
	 *
	 * @return array<int, array<string,mixed>>
	 */
	private static function per_project( string $waar ): array {
		global $wpdb;
		$t = Schema::tabel( 'tijdregels' );
		$k = Schema::tabel( 'kaarten' );
		// phpcs:disable WordPress.DB.PreparedSQL -- $waar is voorbereid, tabellen zijn vast.
		$rijen = $wpdb->get_results(
			"SELECT CASE WHEN k.type = 'project' THEN k.id ELSE k.parent_id END AS pid,
				SUM(CASE WHEN t.factureerbaar = 1 THEN t.minuten ELSE 0 END) AS fact, SUM(CASE WHEN t.factureerbaar = 1 THEN 0 ELSE t.minuten END) AS niet
			FROM $t t JOIN $k k ON k.id = t.kaart_id WHERE $waar AND (k.type = 'project' OR k.parent_id IS NOT NULL) GROUP BY pid"
		);
		// phpcs:enable
		$ids = array_values( array_filter( array_map( static fn( $r ) => (int) $r->pid, $rijen ) ) );
		if ( ! $ids ) {
			return array();
		}
		$in       = implode( ',', $ids );
		$projecten = array();
		foreach ( $wpdb->get_results( "SELECT p.id, p.nummer, p.titel, p.uren_begroot, p.gesloten_op, kl.naam AS klant FROM $k p LEFT JOIN " . Schema::tabel( 'klanten' ) . " kl ON kl.id = p.klant_id WHERE p.type = 'project' AND p.id IN ($in)" ) as $p ) { // phpcs:ignore WordPress.DB.PreparedSQL -- ids zijn integers.
			$projecten[ (int) $p->id ] = $p;
		}
		$totaal = Project::minuten( array_keys( $projecten ) );
		$uit    = array();
		foreach ( $rijen as $r ) {
			$p = $projecten[ (int) $r->pid ] ?? null;
			if ( ! $p ) {
				continue;
			}
			$budget = Project::budget( $totaal[ (int) $p->id ] ?? 0, $p->uren_begroot );
			$uit[]  = array(
				'nummer'  => $p->nummer,
				'titel'   => $p->titel,
				'klant'   => (string) $p->klant,
				'fact'    => (int) $r->fact,
				'niet'    => (int) $r->niet,
				'totaal'  => (int) $r->fact + (int) $r->niet,
				'uren'    => self::uren( (int) $r->fact + (int) $r->niet ),
				'budget'  => $budget,
				'url'     => Bord::url( $p->nummer ),
			);
		}
		usort( $uit, static fn( $a, $b ) => $b['totaal'] <=> $a['totaal'] );
		return $uit;
	}

	/** @return array<int, array<string,mixed>> */
	private static function per_medewerker( string $waar ): array {
		global $wpdb;
		$t = Schema::tabel( 'tijdregels' );
		$k = Schema::tabel( 'kaarten' );
		// phpcs:ignore WordPress.DB.PreparedSQL -- $waar is voorbereid, tabellen zijn vast.
		$rijen   = $wpdb->get_results( "SELECT t.user_id, SUM(CASE WHEN t.factureerbaar = 1 THEN t.minuten ELSE 0 END) AS fact, SUM(CASE WHEN t.factureerbaar = 1 THEN 0 ELSE t.minuten END) AS niet, COUNT(DISTINCT t.kaart_id) AS kaarten FROM $t t JOIN $k k ON k.id = t.kaart_id WHERE $waar GROUP BY t.user_id" );
		$uit     = array();
		foreach ( $rijen as $r ) {
			$u      = get_userdata( (int) $r->user_id );
			$totaal = (int) $r->fact + (int) $r->niet;
			$uit[]  = array(
				'naam'    => $u ? $u->display_name : 'Oud-teamlid',
				'fact'    => (int) $r->fact,
				'niet'    => (int) $r->niet,
				'totaal'  => $totaal,
				'uren'    => self::uren( $totaal ),
				'procent' => $totaal ? (int) round( (int) $r->fact / $totaal * 100 ) : 0,
				'kaarten' => (int) $r->kaarten,
			);
		}
		usort( $uit, static fn( $a, $b ) => $b['totaal'] <=> $a['totaal'] );
		$hoogste = max( array_merge( array( 1 ), array_column( $uit, 'totaal' ) ) );
		foreach ( $uit as &$m ) {
			$m['breedte_fact'] = round( $m['fact'] / $hoogste * 100, 1 );
			$m['breedte_niet'] = round( $m['niet'] / $hoogste * 100, 1 );
		}
		unset( $m );
		return $uit;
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
		$periode = $r['filters']['periode'];
		$regels  = array();
		if ( 'project' === $r['filters']['weergave'] ) {
			$regels[] = array( 'Project', 'Naam', 'Klant', 'Periode', 'Factureerbaar (uur)', 'Niet factureerbaar (uur)', 'Totaal in periode (uur)', 'Besteed totaal (uur)', 'Begroot (uur)', 'Budget gebruikt (%)' );
			foreach ( $r['per_project'] as $p ) {
				$b        = $p['budget'];
				$regels[] = array( $p['nummer'], $p['titel'], $p['klant'], $periode, self::kwartier( $p['fact'] ), self::kwartier( $p['niet'] ), self::kwartier( $p['totaal'] ), self::kwartier( $b['minuten'] ), $b['begroot'] ? self::kwartier( $b['begroot'] ) : '', null === $b['procent'] ? '' : (string) $b['procent'] );
			}
		} elseif ( 'medewerker' === $r['filters']['weergave'] ) {
			$regels[] = array( 'Medewerker', 'Periode', 'Factureerbaar (uur)', 'Niet factureerbaar (uur)', 'Totaal (uur)', 'Factureerbaar (%)', 'Kaarten' );
			foreach ( $r['per_medewerker'] as $m ) {
				$regels[] = array( $m['naam'], $periode, self::kwartier( $m['fact'] ), self::kwartier( $m['niet'] ), self::kwartier( $m['totaal'] ), (string) $m['procent'], (string) $m['kaarten'] );
			}
		} else {
			$contract = array();
			foreach ( $r['contracten'] as $c ) {
				$contract[ $c['klant'] ] = $c;
			}
			$regels[] = array( 'Klant', 'Maand', 'Factureerbaar (uur)', 'Niet factureerbaar (uur)', 'Totaal (uur)', 'Contract', 'Tegoed (uur)', 'Buiten contract (uur)', 'Nog te factureren (uur)' );
			foreach ( $r['per_klant'] as $p ) {
				$c        = $contract[ $p['naam'] ] ?? null;
				$regels[] = array( $p['naam'], $periode, self::kwartier( $p['fact'] ), self::kwartier( $p['niet'] ), self::kwartier( $p['totaal'] ), $c ? $c['contract'] : '', $c ? self::kwartier( $c['tegoed'] ) : '', $c ? self::kwartier( $c['buiten'] ) : '', self::kwartier( $p['open'] ) );
			}
		}
		$uit = "\xEF\xBB\xBF"; // BOM: Excel leest dan UTF-8.
		foreach ( $regels as $regel ) {
			$uit .= implode( ';', array_map( static fn( $v ) => '"' . str_replace( '"', '""', (string) preg_replace( '/^([=+\-@])/', "'$1", (string) $v ) ) . '"', $regel ) ) . "\r\n";
		}
		return $uit;
	}
}
