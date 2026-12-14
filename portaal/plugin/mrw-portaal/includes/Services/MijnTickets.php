<?php
/**
 * K7 — Mijn tickets: lopend, wacht op jou, afgerond; zoeken op titel en nummer (BOUWPLAN.md §5, 1E).
 *
 * Alleen klantveilige velden: geen prioriteit, ai_*, uren, interne berichten of reactietermijnen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Schema;

defined( 'ABSPATH' ) || exit;

final class MijnTickets {

	public const FILTERS    = array( 'lopend', 'wacht', 'afgerond' );
	public const PER_PAGINA = 25;

	/** Korte typenamen voor in de lijst (Figma K7). */
	public const TYPE_KORT = array(
		'storing'   => 'Storing',
		'wijziging' => 'Aanpassing',
		'verzoek'   => 'Nieuw idee',
		'vraag'     => 'Vraag',
	);

	public const TYPE_ICOON = array(
		'storing'   => 'storing',
		'wijziging' => 'potlood',
		'verzoek'   => 'bliksem',
		'vraag'     => 'bericht',
	);

	private const GELEZEN_META = 'mrw_gelezen';
	private const GELEZEN_MAX  = 300;

	/**
	 * @return array{filter:string, q:string, aantallen:array<string,int>, tickets:array<int,array<string,mixed>>, pagina:int, paginas:int}|null
	 */
	public static function voor( \WP_User $user, string $filter = 'lopend', string $q = '', int $pagina = 1 ): ?array {
		if ( ! Rechten::klant_id_van( $user ) ) {
			return null;
		}
		global $wpdb;
		$filter = in_array( $filter, self::FILTERS, true ) ? $filter : 'lopend';
		$q      = mb_substr( trim( sanitize_text_field( $q ) ), 0, 100 );
		$k      = Schema::tabel( 'kaarten' );
		$kol    = Schema::tabel( 'kolommen' );
		$ber    = Schema::tabel( 'berichten' );

		$basis = Rechten::kaart_filter_sql( $user ) . " AND k.type = 'ticket'";
		if ( '' !== $q ) {
			$like   = '%' . $wpdb->esc_like( $q ) . '%';
			$basis .= $wpdb->prepare( ' AND (k.titel LIKE %s OR k.nummer LIKE %s)', $like, $like );
		}
		$open   = '(k.gesloten_op IS NULL AND kol.is_eindstatus = 0)';
		$soorten = array(
			'lopend'   => $open,
			'wacht'    => "$open AND kol.sleutel = 'wacht_op_klant'",
			'afgerond' => "NOT $open",
		);

		// phpcs:disable WordPress.DB.PreparedSQL -- filters zijn voorbereid, rest is vast.
		$tellen    = $wpdb->get_row(
			"SELECT SUM({$soorten['lopend']}) AS lopend, SUM({$soorten['wacht']}) AS wacht, SUM({$soorten['afgerond']}) AS afgerond
			FROM $k k JOIN $kol kol ON kol.id = k.kolom_id WHERE $basis",
			ARRAY_A
		);
		$aantallen = array_map( 'intval', array_merge( array_fill_keys( self::FILTERS, 0 ), array_filter( (array) $tellen, 'is_numeric' ) ) );
		$paginas   = max( 1, (int) ceil( $aantallen[ $filter ] / self::PER_PAGINA ) );
		$pagina    = min( max( 1, $pagina ), $paginas );

		$volgorde = 'afgerond' === $filter
			? 'COALESCE(k.gesloten_op, k.gewijzigd_op) DESC, k.id DESC'
			: "(kol.sleutel = 'wacht_op_klant') DESC, k.gewijzigd_op DESC, k.id DESC";
		$rijen    = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT k.id, k.nummer, k.titel, k.subtype, k.deadline, k.aangemaakt_op, k.gesloten_op, kol.sleutel AS status, kol.klant_label,
					k.gewijzigd_op, (SELECT MAX(b.aangemaakt_op) FROM $ber b WHERE b.kaart_id = k.id AND b.zichtbaarheid = 'klant') AS laatste_bericht,
					(SELECT MAX(b.aangemaakt_op) FROM $ber b WHERE b.kaart_id = k.id AND b.zichtbaarheid = 'klant' AND b.user_id <> %d) AS laatste_van_team
				FROM $k k JOIN $kol kol ON kol.id = k.kolom_id
				WHERE $basis AND {$soorten[ $filter ]}
				ORDER BY $volgorde LIMIT %d OFFSET %d",
				$user->ID,
				self::PER_PAGINA,
				( $pagina - 1 ) * self::PER_PAGINA
			)
		);
		// phpcs:enable

		$gelezen = self::gelezen( $user );
		$namen   = self::eerste_namen( array_map( static fn( $r ) => (int) $r->id, $rijen ) );
		$tickets = array();
		foreach ( $rijen as $r ) {
			$tickets[] = array(
				'nummer'          => $r->nummer,
				'titel'           => $r->titel,
				'type'            => self::TYPE_KORT[ $r->subtype ] ?? 'Ticket',
				'icoon'           => self::TYPE_ICOON[ $r->subtype ] ?? 'bericht',
				'ingediend'       => Tijd::datum( Tijd::lokaal( $r->aangemaakt_op ) ),
				'status'          => array( 'sleutel' => $r->status, 'label' => $r->klant_label ?: $r->status ),
				'regel'           => self::regel( $r, $namen[ (int) $r->id ] ?? '' ),
				'wacht_op_jou'    => 'wacht_op_klant' === $r->status && ! $r->gesloten_op,
				'bijgewerkt'      => Tijd::relatief( max( (string) $r->gewijzigd_op, (string) $r->laatste_bericht ) ),
				'nieuwe_reactie'  => $r->laatste_van_team && strcmp( (string) $r->laatste_van_team, (string) ( $gelezen[ (int) $r->id ] ?? '' ) ) > 0,
				'url'             => home_url( '/portaal/tickets/' . $r->nummer ),
			);
		}

		return array(
			'filter'    => $filter,
			'q'         => $q,
			'aantallen' => $aantallen,
			'tickets'   => $tickets,
			'pagina'    => $pagina,
			'paginas'   => $paginas,
		);
	}

	/** De zin onder de status: wat er nu gebeurt, zonder termijnen. */
	private static function regel( object $r, string $wie ): string {
		if ( $r->gesloten_op ) {
			return 'Afgerond op ' . Tijd::datum( Tijd::lokaal( $r->gesloten_op ) );
		}
		return match ( $r->status ) {
			'nieuw'          => 'Ontvangen, we bekijken het',
			'ingepland'      => $r->deadline ? 'Gepland voor ' . Tijd::datum( (string) $r->deadline ) : 'Ingepland',
			'bezig'          => 'We zijn ermee bezig' . ( $wie ? ' · ' . $wie : '' ),
			'wacht_op_klant' => 'Wij wachten op jouw antwoord',
			'opgelost'       => 'Opgelost',
			default          => (string) ( $r->klant_label ?: '' ),
		};
	}

	/** @param int[] $ids @return array<int,string> kaart_id => voornaam van de eerste toegewezen medewerker. */
	private static function eerste_namen( array $ids ): array {
		if ( ! $ids ) {
			return array();
		}
		global $wpdb;
		$lijst = implode( ',', array_map( 'intval', $ids ) );
		$rijen = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL -- alleen integers.
			"SELECT t.kaart_id, m.meta_value AS naam FROM " . Schema::tabel( 'kaart_toewijzingen' ) . " t
			JOIN {$wpdb->usermeta} m ON m.user_id = t.user_id AND m.meta_key = 'first_name'
			WHERE t.kaart_id IN ($lijst) ORDER BY t.kaart_id, t.user_id"
		);
		$uit = array();
		foreach ( $rijen as $r ) {
			$uit[ (int) $r->kaart_id ] ??= (string) $r->naam;
		}
		return $uit;
	}

	/** @return array<int,string> kaart_id => UTC-moment waarop de klant het ticket voor het laatst opende. */
	public static function gelezen( \WP_User $user ): array {
		$meta = get_user_meta( $user->ID, self::GELEZEN_META, true );
		return is_array( $meta ) ? $meta : array();
	}

	/** K5 geopend: alle reacties tot nu zijn gezien. */
	public static function markeer_gelezen( \WP_User $user, int $kaart_id ): void {
		$gelezen              = self::gelezen( $user );
		unset( $gelezen[ $kaart_id ] );
		$gelezen[ $kaart_id ] = current_time( 'mysql', true );
		if ( count( $gelezen ) > self::GELEZEN_MAX ) {
			$gelezen = array_slice( $gelezen, -self::GELEZEN_MAX, null, true );
		}
		update_user_meta( $user->ID, self::GELEZEN_META, $gelezen );
	}
}
