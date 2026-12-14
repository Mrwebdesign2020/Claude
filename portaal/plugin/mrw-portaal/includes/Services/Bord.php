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

	/** Prioriteit → label op de kaart (Figma: "P1 · Nu"). */
	public const PRIO = array(
		'P1' => 'Nu',
		'P2' => 'Vandaag',
		'P3' => 'Week',
		'P4' => 'Later',
	);

	/** @return array<string,mixed>|null */
	public static function voor( \WP_User $user, string $bord = 'support', string $filter = 'alles' ): ?array {
		if ( ! Roles::is_team( $user ) ) {
			return null;
		}
		global $wpdb;
		$filter = in_array( $filter, self::FILTERS, true ) ? $filter : 'alles';
		$b      = $wpdb->get_row( $wpdb->prepare( 'SELECT id, sleutel, naam FROM ' . Schema::tabel( 'borden' ) . ' WHERE sleutel = %s', $bord ) );
		if ( ! $b ) {
			return null;
		}
		$k       = Schema::tabel( 'kaarten' );
		$kolommen = $wpdb->get_results( $wpdb->prepare( 'SELECT id, sleutel, naam, is_eindstatus FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE bord_id = %d ORDER BY volgorde', $b->id ) );
		$week_start = gmdate( 'Y-m-d H:i:s', ( new \DateTimeImmutable( 'monday this week', wp_timezone() ) )->getTimestamp() );
		$week_eind  = ( new \DateTimeImmutable( 'sunday this week', wp_timezone() ) )->format( 'Y-m-d' );

		// phpcs:disable WordPress.DB.PreparedSQL -- tabellen zijn vast, waarden voorbereid.
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT k.id, k.nummer, k.titel, k.kolom_id, k.volgorde, k.prioriteit, k.deadline, k.gesloten_op, kl.naam AS klant,
					(SELECT COUNT(*) FROM " . Schema::tabel( 'bijlagen' ) . " a WHERE a.kaart_id = k.id) AS bijlagen,
					(SELECT COUNT(*) FROM " . Schema::tabel( 'berichten' ) . " m WHERE m.kaart_id = k.id) AS berichten,
					(SELECT COALESCE(SUM(t.minuten), 0) FROM " . Schema::tabel( 'tijdregels' ) . " t WHERE t.kaart_id = k.id AND t.eind_op IS NOT NULL) AS minuten,
					(SELECT CONCAT(COALESCE(a.user_id, 0), '|', a.aangemaakt_op) FROM " . Schema::tabel( 'activiteit' ) . " a WHERE a.kaart_id = k.id ORDER BY a.id DESC LIMIT 1) AS laatst
				FROM $k k LEFT JOIN " . Schema::tabel( 'klanten' ) . " kl ON kl.id = k.klant_id
				WHERE k.bord_id = %d AND (k.gesloten_op IS NULL OR k.gesloten_op >= %s)
				ORDER BY k.volgorde, k.id",
				$b->id,
				$week_start
			)
		);
		// phpcs:enable
		$toegewezen = self::toegewezen( array_map( static fn( $r ) => (int) $r->id, $rijen ) );

		$eind_ids = array_map( static fn( $c ) => (int) $c->id, array_filter( $kolommen, static fn( $c ) => (int) $c->is_eindstatus ) );
		$open     = array_values( array_filter( $rijen, static fn( $r ) => ! in_array( (int) $r->kolom_id, $eind_ids, true ) && ! $r->gesloten_op ) );
		$test     = array(
			'alles'    => static fn( $r ) => true,
			'mijn'     => static fn( $r ) => in_array( $user->ID, array_column( $toegewezen[ (int) $r->id ] ?? array(), 'id' ), true ),
			'p12'      => static fn( $r ) => in_array( $r->prioriteit, array( 'P1', 'P2' ), true ),
			'deadline' => static fn( $r ) => $r->deadline && $r->deadline <= $week_eind,
		);
		$aantallen = array_map( static fn( $t ) => count( array_filter( $open, $t ) ), $test );

		$statussen = array();
		foreach ( $kolommen as $c ) {
			$statussen[ (int) $c->id ] = array( 'sleutel' => $c->sleutel, 'naam' => $c->naam );
		}
		$maak = static fn( $r ) => self::kaart( $r, $toegewezen[ (int) $r->id ] ?? array(), $statussen[ (int) $r->kolom_id ] ?? null );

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

		$wacht = count( array_filter( $open, static fn( $r ) => self::sleutel_van( $kolommen, (int) $r->kolom_id ) === 'wacht_op_klant' ) );
		$klaar = count( $rijen ) - count( $open );
		return array(
			'bord'      => array( 'sleutel' => $b->sleutel, 'naam' => $b->naam ),
			'filter'    => $filter,
			'aantallen' => $aantallen,
			'samenvatting' => sprintf( '%d open · %d %s op klant · %d opgelost deze week', count( $open ), $wacht, 1 === $wacht ? 'wacht' : 'wachten', $klaar ),
			'kolommen'  => $kol_uit,
			// T13: dezelfde open kaarten als tabel, standaard op prioriteit en deadline.
			'lijst'     => self::sorteer( array_map( $maak, array_values( array_filter( $open, $test[ $filter ] ) ) ) ),
		);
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
			'url'        => home_url( '/team/support/' . $r->nummer ),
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
