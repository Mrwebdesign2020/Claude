<?php
/**
 * T2 — Supportbord voor het team: kolommen, kaarten, filters, verplaatsen (BOUWPLAN.md §5, 1C).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;

defined( 'ABSPATH' ) || exit;

final class Bord {

	public const FILTERS = array( 'alles', 'mijn', 'p12', 'deadline' );

	/** Filters per bord (T2, T4, T5). */
	public const FILTERS_PER = array(
		'support'   => array( 'alles' => 'Alles', 'mijn' => 'Mijn kaarten', 'p12' => 'P1 + P2', 'deadline' => 'Deadline deze week' ),
		'projecten' => array( 'alles' => 'Alles', 'mijn' => 'Mijn projecten', 'budget' => 'Bijna over budget', 'deadline' => 'Deadline < 30 dagen' ),
		'leads'     => array( 'alles' => 'Alles', 'mijn' => 'Mijn leads', 'nieuw' => 'Nieuw binnen', 'stil' => 'Opvolgen', 'scan' => 'Bron: gratis scan' ),
	);

	/** "Meer filters" (T2/T4/T5): bovenop de chips, in de URL zodat een gefilterd bord deelbaar is. */
	public const VERFIJN = array( 'klant', 'wie', 'prio', 'termijn', 'label' );

	public const TERMIJNEN = array( 'te_laat' => 'Te laat', 'week' => 'Deze week', 'geen' => 'Zonder deadline' );

	/**
	 * Verfijning uit de querystring, opgeschoond. wie = user-id of "niemand".
	 *
	 * @param array<string,mixed> $q
	 * @return array<string,string>
	 */
	public static function verfijning( array $q ): array {
		$uit = array();
		$klant = absint( $q['klant'] ?? 0 );
		if ( $klant ) {
			$uit['klant'] = (string) $klant;
		}
		$wie = sanitize_key( (string) ( $q['wie'] ?? '' ) );
		if ( 'niemand' === $wie || absint( $wie ) ) {
			$uit['wie'] = 'niemand' === $wie ? 'niemand' : (string) absint( $wie );
		}
		$prio = strtoupper( sanitize_key( (string) ( $q['prio'] ?? '' ) ) );
		if ( isset( self::PRIO[ $prio ] ) ) {
			$uit['prio'] = $prio;
		}
		$label = absint( $q['label'] ?? 0 );
		if ( $label ) {
			$uit['label'] = (string) $label;
		}
		$termijn = sanitize_key( (string) ( $q['termijn'] ?? '' ) );
		if ( isset( self::TERMIJNEN[ $termijn ] ) ) {
			$uit['termijn'] = $termijn;
		}
		return $uit;
	}

	public const TITELS = array( 'support' => 'Supportbord', 'projecten' => 'Projectbord', 'leads' => 'Leadbord' );

	/** Alle filtersleutels, voor de REST-validatie. @return string[] */
	public static function alle_filters(): array {
		return array_values( array_unique( array_merge( ...array_map( 'array_keys', array_values( self::FILTERS_PER ) ) ) ) );
	}

	/** Teampagina van een kaart, op basis van het nummer (T-, P-, L-). */
	public static function url( string $nummer ): string {
		$bord = array( 'T' => 'support', 'P' => 'projecten', 'L' => 'leads' )[ $nummer[0] ?? 'T' ] ?? 'support';
		return home_url( "/team/$bord/$nummer" );
	}

	/** Prioriteit → label op de kaart (Figma: "P1 · Nu"). */
	public const PRIO = array(
		'P1' => 'Nu',
		'P2' => 'Vandaag',
		'P3' => 'Week',
		'P4' => 'Later',
	);

	/** @return array<string,mixed>|null */
	/** @param array<string,string> $verfijn uit verfijning() */
	public static function voor( \WP_User $user, string $bord = 'support', string $filter = 'alles', array $verfijn = array() ): ?array {
		if ( ! Roles::is_team( $user ) ) {
			return null;
		}
		global $wpdb;
		$filter = isset( self::FILTERS_PER[ $bord ][ $filter ] ) ? $filter : 'alles';
		$b      = $wpdb->get_row( $wpdb->prepare( 'SELECT id, sleutel, naam FROM ' . Schema::tabel( 'borden' ) . ' WHERE sleutel = %s', $bord ) );
		if ( ! $b ) {
			return null;
		}
		$k       = Schema::tabel( 'kaarten' );
		$kolommen = $wpdb->get_results( $wpdb->prepare( 'SELECT id, sleutel, naam, is_eindstatus FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE bord_id = %d ORDER BY volgorde', $b->id ) );
		$week_start = gmdate( 'Y-m-d H:i:s', ( new \DateTimeImmutable( 'monday this week', wp_timezone() ) )->getTimestamp() );
		// Leads: de eindkolommen (gewonnen/verloren) tellen deze maand, de andere borden deze week.
		$sinds      = 'leads' === $bord ? gmdate( 'Y-m-d H:i:s', ( new \DateTimeImmutable( 'first day of this month 00:00', wp_timezone() ) )->getTimestamp() ) : $week_start;
		$week_eind  = ( new \DateTimeImmutable( 'sunday this week', wp_timezone() ) )->format( 'Y-m-d' );

		// phpcs:disable WordPress.DB.PreparedSQL -- tabellen zijn vast, waarden voorbereid.
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT k.id, k.nummer, k.type, k.titel, k.kolom_id, k.volgorde, k.prioriteit, k.deadline, k.gesloten_op, k.uren_begroot, k.velden,
					k.aangemaakt_op, k.gewijzigd_op, k.klant_id, kl.naam AS klant,
					(SELECT COUNT(*) FROM " . Schema::tabel( 'bijlagen' ) . " a WHERE a.kaart_id = k.id) AS bijlagen,
					(SELECT COUNT(*) FROM " . Schema::tabel( 'berichten' ) . " m WHERE m.kaart_id = k.id) AS berichten,
					(SELECT COALESCE(SUM(t.minuten), 0) FROM " . Schema::tabel( 'tijdregels' ) . " t WHERE t.kaart_id = k.id AND t.eind_op IS NOT NULL) AS minuten,
					(SELECT CONCAT(COALESCE(a.user_id, 0), '|', a.aangemaakt_op) FROM " . Schema::tabel( 'activiteit' ) . " a WHERE a.kaart_id = k.id ORDER BY a.id DESC LIMIT 1) AS laatst
				FROM $k k LEFT JOIN " . Schema::tabel( 'klanten' ) . " kl ON kl.id = k.klant_id
				WHERE k.bord_id = %d AND (k.gesloten_op IS NULL OR k.gesloten_op >= %s)
				ORDER BY k.volgorde, k.id",
				$b->id,
				$sinds
			)
		);
		// phpcs:enable
		$toegewezen = self::toegewezen( array_map( static fn( $r ) => (int) $r->id, $rijen ) );
		$labels     = Labels::van_kaarten( array_map( static fn( $r ) => (int) $r->id, $rijen ) );

		$eind_ids = array_map( static fn( $c ) => (int) $c->id, array_filter( $kolommen, static fn( $c ) => (int) $c->is_eindstatus ) );
		$open     = array_values( array_filter( $rijen, static fn( $r ) => ! in_array( (int) $r->kolom_id, $eind_ids, true ) && ! $r->gesloten_op ) );
		$ids      = array_map( static fn( $r ) => (int) $r->id, $rijen );
		$extra    = array();
		if ( 'projecten' === $bord ) {
			$minuten = Project::minuten( $ids );
			$lijsten = Project::checklist_telling( $ids );
			foreach ( $rijen as $r ) {
				$extra[ (int) $r->id ] = array(
					'budget'    => Project::budget( $minuten[ (int) $r->id ] ?? 0, $r->uren_begroot ),
					'checklist' => $lijsten[ (int) $r->id ] ?? array( 'klaar' => 0, 'totaal' => 0 ),
				);
			}
		} elseif ( 'leads' === $bord ) {
			foreach ( $rijen as $r ) {
				$extra[ (int) $r->id ] = Leads::bordinfo( $r );
			}
		}
		$maand    = ( new \DateTimeImmutable( 'today +30 days', wp_timezone() ) )->format( 'Y-m-d' );
		$week_ago = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );
		$test     = array(
			'alles'    => static fn( $r ) => true,
			'mijn'     => static fn( $r ) => in_array( $user->ID, array_column( $toegewezen[ (int) $r->id ] ?? array(), 'id' ), true ),
			'p12'      => static fn( $r ) => in_array( $r->prioriteit, array( 'P1', 'P2' ), true ),
			'deadline' => 'projecten' === $bord
				? static fn( $r ) => $r->deadline && $r->deadline <= $maand
				: static fn( $r ) => $r->deadline && $r->deadline <= $week_eind,
			'budget'   => static fn( $r ) => ( $extra[ (int) $r->id ]['budget']['procent'] ?? 0 ) >= 80,
			'nieuw'    => static fn( $r ) => $r->aangemaakt_op >= $week_ago,
			'stil'     => static fn( $r ) => $r->gewijzigd_op < $week_ago,
			'scan'     => static fn( $r ) => 'scanformulier' === ( $extra[ (int) $r->id ]['lead']['bron'] ?? '' ),
		);
		$test      = array_intersect_key( $test, self::FILTERS_PER[ $bord ] ?? self::FILTERS_PER['support'] );
		$vandaag   = wp_date( 'Y-m-d' );
		$past      = static function ( $r ) use ( $verfijn, $toegewezen, $labels, $vandaag, $week_eind ): bool {
			if ( isset( $verfijn['label'] ) && ! in_array( (int) $verfijn['label'], array_column( $labels[ (int) $r->id ] ?? array(), 'id' ), true ) ) {
				return false;
			}
			if ( isset( $verfijn['klant'] ) && (int) $r->klant_id !== (int) $verfijn['klant'] ) {
				return false;
			}
			if ( isset( $verfijn['wie'] ) ) {
				$ids = array_column( $toegewezen[ (int) $r->id ] ?? array(), 'id' );
				if ( 'niemand' === $verfijn['wie'] ? (bool) $ids : ! in_array( (int) $verfijn['wie'], $ids, true ) ) {
					return false;
				}
			}
			if ( isset( $verfijn['prio'] ) && $r->prioriteit !== $verfijn['prio'] ) {
				return false;
			}
			switch ( $verfijn['termijn'] ?? '' ) {
				case 'te_laat':
					return $r->deadline && $r->deadline < $vandaag;
				case 'week':
					return $r->deadline && $r->deadline <= $week_eind;
				case 'geen':
					return ! $r->deadline;
			}
			return true;
		};
		if ( $verfijn ) {
			$test = array_map( static fn( $t ) => static fn( $r ) => $past( $r ) && $t( $r ), $test );
		}
		$aantallen = array_map( static fn( $t ) => count( array_filter( $open, $t ) ), $test );

		$statussen = array();
		foreach ( $kolommen as $c ) {
			$statussen[ (int) $c->id ] = array( 'sleutel' => $c->sleutel, 'naam' => $c->naam );
		}
		$concepten = Concepten::kaarten_met( array_map( static fn( $r ) => (int) $r->id, $rijen ) );
		$maak      = static fn( $r ) => self::kaart( $r, $toegewezen[ (int) $r->id ] ?? array(), $statussen[ (int) $r->kolom_id ] ?? null ) + array( 'labels' => $labels[ (int) $r->id ] ?? array(), 'concept' => isset( $concepten[ (int) $r->id ] ) ) + ( $extra[ (int) $r->id ] ?? array() );

		$kol_uit = array();
		foreach ( $kolommen as $c ) {
			$hier = array_values( array_filter( $rijen, static fn( $r ) => (int) $r->kolom_id === (int) $c->id ) );
			$eind = (bool) (int) $c->is_eindstatus;
			$kol_uit[] = array(
				'sleutel' => $c->sleutel,
				'naam'    => $c->naam,
				'eind'    => $eind,
				'aantal'  => count( $hier ),
				// Een eindkolom toont alleen het aantal van deze week, geen kaarten.
				'kaarten' => $eind ? array() : array_map( $maak, array_values( array_filter( $hier, $test[ $filter ] ) ) ),
			);
		}

		$klaar = count( $rijen ) - count( $open );
		if ( 'projecten' === $bord ) {
			$eind_maand = ( new \DateTimeImmutable( 'last day of this month', wp_timezone() ) )->format( 'Y-m-d' );
			$dl         = count( array_filter( $open, static fn( $r ) => $r->deadline && $r->deadline <= $eind_maand ) );
			$samen      = sprintf( '%d lopende %s · %d %s deze maand', count( $open ), 1 === count( $open ) ? 'project' : 'projecten', $dl, 1 === $dl ? 'deadline' : 'deadlines' );
		} elseif ( 'leads' === $bord ) {
			$samen = Leads::samenvatting( $open, $kolommen );
		} else {
			$wacht = count( array_filter( $open, static fn( $r ) => self::sleutel_van( $kolommen, (int) $r->kolom_id ) === 'wacht_op_klant' ) );
			$samen = sprintf( '%d open · %d %s op klant · %d opgelost deze week', count( $open ), $wacht, 1 === $wacht ? 'wacht' : 'wachten', $klaar );
		}
		return array(
			'bord'      => array( 'sleutel' => $b->sleutel, 'naam' => $b->naam, 'titel' => self::TITELS[ $b->sleutel ] ?? $b->naam ),
			'filter'    => $filter,
			'verfijn'   => $verfijn,
			'keuzes'    => self::keuzes( $rijen, 'support' === $b->sleutel ) + array( 'labels' => Labels::voor_bord( $b->sleutel ) ),
			'aantallen' => $aantallen,
			'samenvatting' => $samen,
			'filters'   => self::FILTERS_PER[ $b->sleutel ] ?? self::FILTERS_PER['support'],
			'kolommen'  => $kol_uit,
			// T13: dezelfde open kaarten als tabel, standaard op prioriteit en deadline.
			'lijst'     => self::sorteer( array_map( $maak, array_values( array_filter( $open, $test[ $filter ] ) ) ) ),
		);
	}

	/**
	 * Keuzes voor "Meer filters": klanten met kaarten op dit bord en het team.
	 *
	 * @param object[] $rijen
	 * @return array<string,mixed>
	 */
	private static function keuzes( array $rijen, bool $met_prio ): array {
		$klanten = array();
		foreach ( $rijen as $r ) {
			if ( $r->klant_id && $r->klant ) {
				$klanten[ (int) $r->klant_id ] = $r->klant;
			}
		}
		asort( $klanten, SORT_NATURAL | SORT_FLAG_CASE );
		$team = array();
		foreach ( Tickets::teamleden() as $u ) {
			$team[] = array( 'id' => $u->ID, 'naam' => $u->display_name );
		}
		usort( $team, static fn( $a, $b ) => strnatcasecmp( $a['naam'], $b['naam'] ) );
		return array(
			'klanten'  => array_map( static fn( $id, $naam ) => array( 'id' => $id, 'naam' => $naam ), array_keys( $klanten ), $klanten ),
			'team'     => $team,
			'prio'     => $met_prio ? self::PRIO : array(),
			'termijn'  => self::TERMIJNEN,
		);
	}

	/** Leesbare naam van een actieve verfijning, voor de wis-chips. @param array<string,mixed> $b uit voor() */
	public static function verfijn_label( array $b, string $sleutel, string $waarde ): string {
		$k = $b['keuzes'];
		switch ( $sleutel ) {
			case 'klant':
				foreach ( $k['klanten'] as $c ) {
					if ( (string) $c['id'] === $waarde ) {
						return $c['naam'];
					}
				}
				return 'Klant';
			case 'wie':
				if ( 'niemand' === $waarde ) {
					return 'Niet toegewezen';
				}
				foreach ( $k['team'] as $t ) {
					if ( (string) $t['id'] === $waarde ) {
						return $t['naam'];
					}
				}
				return 'Teamlid';
			case 'prio':
				return $waarde . ' · ' . ( self::PRIO[ $waarde ] ?? '' );
			case 'label':
				foreach ( $k['labels'] ?? array() as $l ) {
					if ( (string) $l['id'] === $waarde ) {
						return 'Label: ' . $l['naam'];
					}
				}
				return 'Label';
			default:
				return self::TERMIJNEN[ $waarde ] ?? $waarde;
		}
	}

	/** Zoveel afgeronde kaarten toont de weergave Afgerond per keer. */
	public const AFGEROND_MAX = 200;

	/**
	 * Weergave "Afgerond": kaarten in een eindkolom (Opgelost, Opgeleverd, Gewonnen, Verloren), nieuwste eerst.
	 * Zoeken op nummer, titel of klant.
	 *
	 * @return array{bord:array{sleutel:string, titel:string}, q:string, kaarten:array<int, array<string,mixed>>, meer:bool}|null
	 */
	public static function afgerond( \WP_User $user, string $bord, string $q = '' ): ?array {
		if ( ! Roles::is_team( $user ) || ! isset( self::TITELS[ $bord ] ) ) {
			return null;
		}
		global $wpdb;
		$k  = Schema::tabel( 'kaarten' );
		$c  = Schema::tabel( 'kolommen' );
		$b  = Schema::tabel( 'borden' );
		$q  = trim( mb_substr( sanitize_text_field( $q ), 0, 80 ) );
		$zoek = '';
		$args = array( $bord );
		if ( '' !== $q ) {
			$like  = '%' . $wpdb->esc_like( $q ) . '%';
			$zoek  = ' AND (k.nummer LIKE %s OR k.titel LIKE %s OR kl.naam LIKE %s)';
			$args  = array_merge( $args, array( $like, $like, $like ) );
		}
		$args[] = self::AFGEROND_MAX + 1;
		// phpcs:disable WordPress.DB.PreparedSQL -- tabellen zijn vast, waarden voorbereid.
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT k.id, k.nummer, k.type, k.titel, k.gesloten_op, k.gewijzigd_op, kl.naam AS klant, c.sleutel AS kolom, c.naam AS kolomnaam,
					(SELECT COALESCE(SUM(t.minuten), 0) FROM " . Schema::tabel( 'tijdregels' ) . " t WHERE t.kaart_id = k.id AND t.eind_op IS NOT NULL) AS minuten
				FROM $k k JOIN $c c ON c.id = k.kolom_id JOIN $b b ON b.id = k.bord_id LEFT JOIN " . Schema::tabel( 'klanten' ) . " kl ON kl.id = k.klant_id
				WHERE b.sleutel = %s AND c.is_eindstatus = 1$zoek
				ORDER BY COALESCE(k.gesloten_op, k.gewijzigd_op) DESC, k.id DESC
				LIMIT %d",
				...$args
			)
		);
		// phpcs:enable
		$meer  = count( $rijen ) > self::AFGEROND_MAX;
		$rijen = array_slice( $rijen, 0, self::AFGEROND_MAX );
		$wie   = self::toegewezen( array_map( static fn( $r ) => (int) $r->id, $rijen ) );
		return array(
			'bord'    => array( 'sleutel' => $bord, 'titel' => self::TITELS[ $bord ] ),
			'q'       => $q,
			'meer'    => $meer,
			'kaarten' => array_map(
				static fn( $r ) => array(
					'nummer'     => $r->nummer,
					'titel'      => $r->titel,
					'klant'      => $r->klant ?: '',
					'status'     => array( 'sleutel' => $r->kolom, 'naam' => $r->kolomnaam ),
					'afgerond'   => Tijd::datum( get_date_from_gmt( (string) ( $r->gesloten_op ?: $r->gewijzigd_op ) ) ),
					'toegewezen' => $wie[ (int) $r->id ] ?? array(),
					'tijd'       => Uren::duur( (int) $r->minuten ),
					'url'        => self::url( $r->nummer ),
				),
				$rijen
			),
		);
	}

	/**
	 * Stempel van een bord: verandert zodra er op dat bord iets gebeurt (kaart, logboek of tijd).
	 * Het bord vraagt dit elke 30 s op en ververst alleen als het anders is (BOUWPLAN.md 1C).
	 */
	public static function stempel( string $bord ): string {
		global $wpdb;
		$k = Schema::tabel( 'kaarten' );
		// phpcs:disable WordPress.DB.PreparedSQL -- tabellen zijn vast, waarden voorbereid.
		$rij = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) n, MAX(k.gewijzigd_op) g, MAX(k.volgorde) v, SUM(k.kolom_id) s,
					(SELECT MAX(a.id) FROM " . Schema::tabel( 'activiteit' ) . " a JOIN $k k2 ON k2.id = a.kaart_id JOIN " . Schema::tabel( 'borden' ) . " b2 ON b2.id = k2.bord_id WHERE b2.sleutel = %s) a,
					(SELECT CONCAT(COUNT(*), '-', COALESCE(MAX(t.id), 0), '-', SUM(t.eind_op IS NULL)) FROM " . Schema::tabel( 'tijdregels' ) . ' t) t
				FROM ' . $k . ' k JOIN ' . Schema::tabel( 'borden' ) . ' b ON b.id = k.bord_id WHERE b.sleutel = %s',
				$bord,
				$bord
			),
			ARRAY_A
		);
		// phpcs:enable
		return substr( md5( (string) wp_json_encode( $rij ) ), 0, 12 );
	}

	/** Kolommen van een bord, voor keuzelijsten (T10, T11). @return array<int, array{sleutel:string, naam:string, eind:bool}> */
	public static function kolommen( string $bord = 'support' ): array {
		global $wpdb;
		$rijen = $wpdb->get_results( $wpdb->prepare( 'SELECT c.sleutel, c.naam, c.is_eindstatus FROM ' . Schema::tabel( 'kolommen' ) . ' c JOIN ' . Schema::tabel( 'borden' ) . ' b ON b.id = c.bord_id WHERE b.sleutel = %s ORDER BY c.volgorde', $bord ) );
		return array_map( static fn( $c ) => array( 'sleutel' => $c->sleutel, 'naam' => $c->naam, 'eind' => (bool) (int) $c->is_eindstatus ), $rijen );
	}

	/** Rang voor sorteren: P1 eerst, geen prioriteit als laatste. */
	public static function prio_rang( ?string $prio ): int {
		return $prio && isset( self::PRIO[ $prio ] ) ? (int) substr( $prio, 1 ) : 9;
	}

	/**
	 * Op prioriteit, dan deadline (zonder deadline achteraan), dan nummer.
	 *
	 * @param array<int, array<string,mixed>> $kaarten
	 * @return array<int, array<string,mixed>>
	 */
	public static function sorteer( array $kaarten ): array {
		usort(
			$kaarten,
			static fn( $a, $b ) => array( $a['prio_rang'], $a['deadline_datum'] ?: '9999', $a['nummer'] ) <=> array( $b['prio_rang'], $b['deadline_datum'] ?: '9999', $b['nummer'] )
		);
		return $kaarten;
	}

	/** "Daan · 9 min", "Klant · gisteren" — wie het laatst iets deed op de kaart. @return array{wie:string, wanneer:string, op:string}|null */
	public static function laatst( ?string $ruw ): ?array {
		if ( ! $ruw || ! str_contains( $ruw, '|' ) ) {
			return null;
		}
		list( $uid, $op ) = explode( '|', $ruw, 2 );
		$u   = (int) $uid ? get_userdata( (int) $uid ) : null;
		$wie = ! $u ? 'Portaal' : ( Roles::is_team( $u ) ? ( $u->first_name ?: $u->display_name ) : 'Klant' );
		return array( 'wie' => $wie, 'wanneer' => Tijd::kort( $op ), 'op' => $op );
	}

	/**
	 * @param array<int, array<string,mixed>> $wie
	 * @param array{sleutel:string, naam:string}|null $status
	 */
	private static function kaart( object $r, array $wie, ?array $status = null ): array {
		return array(
			'status'     => $status,
			'prio_rang'  => self::prio_rang( $r->prioriteit ),
			'deadline_datum' => (string) $r->deadline,
			'laatst'     => self::laatst( $r->laatst ?? null ),
			'nummer'     => $r->nummer,
			'titel'      => $r->titel,
			'klant'      => $r->klant ?: '',
			'prio'       => $r->prioriteit ? array( 'code' => $r->prioriteit, 'label' => self::PRIO[ $r->prioriteit ] ?? '' ) : null,
			'deadline'   => self::deadline( $r->deadline ),
			'bijlagen'   => (int) $r->bijlagen,
			'berichten'  => (int) $r->berichten,
			'toegewezen' => $wie,
			'minuten'    => (int) $r->minuten,
			'tijd'       => Uren::duur( (int) $r->minuten ),
			'url'        => self::url( $r->nummer ),
			'type'       => $r->type ?? 'ticket',
		);
	}

	/** @return array{tekst:string, soort:string}|null */
	public static function deadline( ?string $datum ): ?array {
		if ( ! $datum ) {
			return null;
		}
		$vandaag = wp_date( 'Y-m-d' );
		if ( $datum === $vandaag ) {
			return array( 'tekst' => 'Vandaag', 'soort' => 'vandaag' );
		}
		$tekst = Tijd::datum( $datum );
		return array( 'tekst' => mb_strtoupper( mb_substr( $tekst, 0, 1 ) ) . mb_substr( $tekst, 1 ), 'soort' => $datum < $vandaag ? 'verlopen' : 'later' );
	}

	/** @param int[] $ids @return array<int, array<int, array{id:int, initialen:string, naam:string}>> */
	public static function toegewezen( array $ids ): array {
		if ( ! $ids ) {
			return array();
		}
		global $wpdb;
		$rijen = $wpdb->get_results( 'SELECT kaart_id, user_id FROM ' . Schema::tabel( 'kaart_toewijzingen' ) . ' WHERE kaart_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ') ORDER BY user_id' ); // phpcs:ignore WordPress.DB.PreparedSQL -- alleen integers.
		$uit   = array();
		foreach ( $rijen as $r ) {
			$u = get_userdata( (int) $r->user_id );
			if ( $u ) {
				$uit[ (int) $r->kaart_id ][] = array( 'id' => $u->ID, 'initialen' => Overzicht::initialen( $u ), 'naam' => $u->display_name );
			}
		}
		return $uit;
	}

	/**
	 * Kaart naar een kolom slepen, tussen twee buren (nummers; null = begin of eind).
	 * Wordt de status "Wacht op klant" of "Opgelost", dan krijgt de klant een mail.
	 *
	 * @return true|\WP_Error
	 */
	public static function verplaats( \WP_User $user, object $kaart, string $kolom, ?string $voor = null, ?string $na = null ) {
		if ( ! Rechten::mag_kaart_bewerken( $user, $kaart ) ) {
			return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
		}
		global $wpdb;
		$doel = $wpdb->get_row( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE bord_id = %d AND sleutel = %s', $kaart->bord_id, $kolom ) );
		if ( ! $doel ) {
			return new \WP_Error( 'mrw_ongeldig', 'Die kolom bestaat niet op dit bord.', array( 'status' => 400 ) );
		}
		$buur = static function ( ?string $nummer ) use ( $wpdb, $doel, $kaart ): ?float {
			if ( ! $nummer || $nummer === $kaart->nummer ) {
				return null;
			}
			$v = $wpdb->get_var( $wpdb->prepare( 'SELECT volgorde FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE nummer = %s AND kolom_id = %d', $nummer, $doel->id ) );
			return null === $v ? null : (float) $v;
		};
		$v = $buur( $voor );
		$n = $buur( $na );
		if ( null === $v && null === $n ) {
			$max = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(volgorde) FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE kolom_id = %d AND id <> %d', $doel->id, $kaart->id ) );
			$v   = null === $max ? null : (float) $max;
		}
		if ( Volgorde::moet_hernummeren( $v, $n ) ) {
			self::hernummer( (int) $doel->id );
			$v = $buur( $voor );
			$n = $buur( $na );
		}
		$van = Gesprek::kolom_sleutel( $kaart );
		Gesprek::verplaats( $kaart, $kolom, $user->ID, 'team', Volgorde::tussen( $v, $n ) );
		if ( $van !== $kolom && $kaart->klant_id && 'ticket' === $kaart->type ) {
			KlantMail::status( KaartRepository::vind( (int) $kaart->id ), $kolom );
		}
		return true;
	}

	private static function hernummer( int $kolom_id ): void {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE kolom_id = %d ORDER BY volgorde, id', $kolom_id ) );
		foreach ( $ids as $i => $id ) {
			$wpdb->update( Schema::tabel( 'kaarten' ), array( 'volgorde' => ( $i + 1 ) * Volgorde::STAP ), array( 'id' => (int) $id ) );
		}
	}

	/** @param object[] $kolommen */
	private static function sleutel_van( array $kolommen, int $id ): string {
		foreach ( $kolommen as $c ) {
			if ( (int) $c->id === $id ) {
				return $c->sleutel;
			}
		}
		return '';
	}
}
