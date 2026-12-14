<?php
/**
 * T16 Klanten, T9 Klantdossier (basis) en een nieuwe klant of contactpersoon uitnodigen (BOUWPLAN.md §5, 1F).
 * Alleen voor beheer (mrw_beheer). Wachtwoorden staan nooit hier: alleen een link naar de wachtwoordmanager.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Mail\Mailer;
use MrwPortaal\Repositories\KlantRepository;
use MrwPortaal\Api\Router;

defined( 'ABSPATH' ) || exit;

final class Klanten {

	public const FILTERS = array( 'actief', 'contract', 'inactief' );

	private static function mag( \WP_User $user ): bool {
		return Roles::is_team( $user ) && $user->has_cap( 'mrw_beheer' );
	}

	private static function verboden(): \WP_Error {
		return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
	}

	private static function ongeldig( array $velden ): \WP_Error {
		return new \WP_Error( 'mrw_ongeldig', 'Controleer de gemarkeerde velden.', array( 'status' => 400, 'velden' => $velden ) );
	}

	/** Begin van deze maand in UTC (voor tijdregels). */
	private static function maand_start(): string {
		return ( new \DateTimeImmutable( 'first day of this month 00:00', wp_timezone() ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	/** "BJ" uit "Bakkerij Jansen". */
	public static function initialen( string $naam ): string {
		$delen = array_values( array_filter( preg_split( '/\s+/', trim( $naam ) ) ?: array(), static fn( $d ) => (bool) preg_match( '/^\p{L}/u', $d ) ) );
		if ( ! $delen ) {
			return '?';
		}
		return mb_strtoupper( mb_substr( $delen[0], 0, 1 ) . ( count( $delen ) > 1 ? mb_substr( (string) end( $delen ), 0, 1 ) : '' ) );
	}

	/** "vandaag", "gisteren", "ma", of "vr 11 dec" als het langer geleden is. */
	public static function dag( ?string $utc ): string {
		if ( ! $utc ) {
			return '–';
		}
		$zone  = wp_timezone();
		$dan   = ( new \DateTimeImmutable( $utc, new \DateTimeZone( 'UTC' ) ) )->setTimezone( $zone );
		$dagen = (int) ( new \DateTimeImmutable( 'today', $zone ) )->diff( $dan->setTime( 0, 0 ) )->days;
		if ( 0 === $dagen ) {
			return 'vandaag';
		}
		if ( 1 === $dagen ) {
			return 'gisteren';
		}
		return $dagen < 7 ? array( 'zo', 'ma', 'di', 'wo', 'do', 'vr', 'za' )[ (int) $dan->format( 'w' ) ] : Tijd::datum( $dan );
	}

	/** Lopend contract van een klant, of null. */
	public static function contract( int $klant_id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'contracten' ) . ' WHERE klant_id = %d AND (eind_op IS NULL OR eind_op >= %s) ORDER BY start_op DESC, id DESC LIMIT 1', $klant_id, current_time( 'Y-m-d' ) ) ) ?: null;
	}

	/** @return array<string,mixed>|null */
	public static function lijst( \WP_User $user, string $filter = 'actief' ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		global $wpdb;
		$filter = in_array( $filter, self::FILTERS, true ) ? $filter : 'actief';
		$kl     = Schema::tabel( 'klanten' );
		$ka     = Schema::tabel( 'kaarten' );
		$co     = Schema::tabel( 'contracten' );
		$vandaag = current_time( 'Y-m-d' );
		// phpcs:disable WordPress.DB.PreparedSQL -- tabellen zijn vast, waarden voorbereid.
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT kl.id, kl.naam, kl.status,
					(SELECT domein FROM " . Schema::tabel( 'websites' ) . " w WHERE w.klant_id = kl.id AND w.omgeving = 'productie' ORDER BY w.id LIMIT 1) AS domein,
					(SELECT c.naam FROM $co c WHERE c.klant_id = kl.id AND (c.eind_op IS NULL OR c.eind_op >= %s) ORDER BY c.start_op DESC, c.id DESC LIMIT 1) AS contract,
					(SELECT c.uren_per_maand FROM $co c WHERE c.klant_id = kl.id AND (c.eind_op IS NULL OR c.eind_op >= %s) ORDER BY c.start_op DESC, c.id DESC LIMIT 1) AS uren,
					(SELECT COUNT(*) FROM $ka k WHERE k.klant_id = kl.id AND k.gesloten_op IS NULL) AS open_kaarten,
					(SELECT COUNT(*) FROM $ka k WHERE k.klant_id = kl.id AND k.gesloten_op IS NULL AND k.prioriteit = 'P1') AS p1,
					(SELECT COALESCE(SUM(t.minuten), 0) FROM " . Schema::tabel( 'tijdregels' ) . " t JOIN $ka k ON k.id = t.kaart_id WHERE k.klant_id = kl.id AND t.eind_op IS NOT NULL AND t.start_op >= %s) AS minuten,
					(SELECT COALESCE(SUM(t.minuten), 0) FROM " . Schema::tabel( 'tijdregels' ) . " t JOIN $ka k ON k.id = t.kaart_id WHERE k.klant_id = kl.id AND t.factureerbaar = 0 AND t.eind_op IS NOT NULL AND t.start_op >= %s) AS contract_min,
					(SELECT MAX(a.aangemaakt_op) FROM " . Schema::tabel( 'activiteit' ) . " a JOIN $ka k ON k.id = a.kaart_id WHERE k.klant_id = kl.id) AS laatst,
					(SELECT c2.user_id FROM " . Schema::tabel( 'klant_contacten' ) . " c2 WHERE c2.klant_id = kl.id ORDER BY c2.rol = 'hoofdcontact' DESC, c2.user_id LIMIT 1) AS contact_id
				FROM $kl kl ORDER BY kl.naam",
				$vandaag,
				$vandaag,
				self::maand_start(),
				self::maand_start()
			)
		);
		// phpcs:enable
		$test = array(
			'actief'   => static fn( $r ) => 'actief' === $r->status,
			'contract' => static fn( $r ) => 'actief' === $r->status && $r->contract,
			'inactief' => static fn( $r ) => 'actief' !== $r->status,
		);
		$aantallen = array_map( static fn( $t ) => count( array_filter( $rijen, $t ) ), $test );
		$klanten   = array();
		foreach ( array_filter( $rijen, $test[ $filter ] ) as $r ) {
			$contact   = $r->contact_id ? get_userdata( (int) $r->contact_id ) : null;
			$tegoed    = (int) round( (float) $r->uren * 60 );
			// Met contract: wat van het tegoed op is (niet apart gefactureerd, zoals Timer::contract_gebruikt). Zonder: alle uren.
			$minuten   = $tegoed ? (int) $r->contract_min : (int) $r->minuten;
			$klanten[] = array(
				'id'        => (int) $r->id,
				'naam'      => $r->naam,
				'initialen' => self::initialen( $r->naam ),
				'contact'   => $contact ? $contact->display_name : '',
				'email'     => $contact ? $contact->user_email : '',
				'domein'    => (string) $r->domein,
				'contract'  => (string) $r->contract,
				'open'      => (int) $r->open_kaarten,
				'p1'        => (int) $r->p1,
				'minuten'   => $minuten,
				'tegoed'    => $tegoed,
				'over'      => $tegoed > 0 && $minuten > $tegoed,
				'uren'      => Uren::duur( $minuten ) . ( $tegoed ? ' / ' . Uren::duur( $tegoed ) : '' ),
				'laatst'    => self::dag( $r->laatst ),
				'url'       => home_url( '/team/klanten/' . $r->id ),
			);
		}
		return array(
			'filter'    => $filter,
			'aantallen' => $aantallen,
			'sub'       => sprintf( '%d actieve %s · %d met onderhoudscontract', $aantallen['actief'], 1 === $aantallen['actief'] ? 'klant' : 'klanten', $aantallen['contract'] ),
			'klanten'   => $klanten,
		);
	}

	/** T9 — het dossier. @return array<string,mixed>|null */
	public static function dossier( \WP_User $user, int $id ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		$klant = KlantRepository::vind( $id );
		if ( ! $klant ) {
			return null;
		}
		global $wpdb;
		$contract = self::contract( $id );
		$tegoed   = $contract ? (int) round( (float) $contract->uren_per_maand * 60 ) : 0;
		$gebruikt = Timer::contract_gebruikt( $id );

		$contacten = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT user_id, rol, ontvangt_mail FROM ' . Schema::tabel( 'klant_contacten' ) . " WHERE klant_id = %d ORDER BY rol = 'hoofdcontact' DESC, user_id", $id ) ) as $c ) {
			$u = get_userdata( (int) $c->user_id );
			if ( ! $u ) {
				continue;
			}
			$ingelogd    = (string) get_user_meta( $u->ID, 'mrw_laatst_ingelogd', true );
			$contacten[] = array(
				'naam'      => $u->display_name,
				'email'     => $u->user_email,
				'initialen' => Overzicht::initialen( $u ),
				'hoofd'     => 'hoofdcontact' === $c->rol,
				'mail'      => (bool) (int) $c->ontvangt_mail,
				'ingelogd'  => $ingelogd ? 'laatst ingelogd ' . self::dag( $ingelogd ) : 'nog niet ingelogd',
			);
		}

		$websites = array_map(
			static fn( $w ) => array(
				'id'        => (int) $w->id,
				'domein'    => $w->domein,
				'omgeving'  => ucfirst( (string) $w->omgeving ),
				'hosting'   => (string) $w->hosting,
				'cms'       => (string) $w->cms_versie,
				'kluis'     => (string) $w->wachtwoord_link,
			),
			$wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'websites' ) . " WHERE klant_id = %d ORDER BY omgeving = 'productie' DESC, domein", $id ) )
		);

		$kolommen = array();
		foreach ( $wpdb->get_results( 'SELECT id, sleutel, naam FROM ' . Schema::tabel( 'kolommen' ) ) as $c ) { // phpcs:ignore WordPress.DB.PreparedSQL -- vaste query.
			$kolommen[ (int) $c->id ] = array( 'sleutel' => $c->sleutel, 'naam' => $c->naam );
		}
		$open = array_map(
			static fn( $k ) => array(
				'nummer'    => $k->nummer,
				'titel'     => $k->titel,
				'prio'      => $k->prioriteit ? array( 'code' => $k->prioriteit, 'label' => Bord::PRIO[ $k->prioriteit ] ?? '' ) : null,
				'prio_rang' => Bord::prio_rang( $k->prioriteit ),
				'deadline_datum' => (string) $k->deadline,
				'status'    => $kolommen[ (int) $k->kolom_id ] ?? null,
				'url'       => in_array( $k->type, array( 'ticket', 'project', 'lead' ), true ) ? Bord::url( $k->nummer ) : '',
			),
			$wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE klant_id = %d AND gesloten_op IS NULL', $id ) )
		);
		$open   = Bord::sorteer( $open );
		$totaal = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE klant_id = %d', $id ) );

		// Uren per maand dit jaar (lokale maanden).
		$zone  = wp_timezone();
		$jaar  = ( new \DateTimeImmutable( 'first day of january this year 00:00', $zone ) )->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		$regels = $wpdb->get_results( $wpdb->prepare( 'SELECT t.start_op, t.minuten FROM ' . Schema::tabel( 'tijdregels' ) . ' t JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = t.kaart_id WHERE k.klant_id = %d AND t.eind_op IS NOT NULL AND t.start_op >= %s', $id, $jaar ) );
		$maanden = array_fill( 1, 12, 0 );
		foreach ( $regels as $r ) {
			$maanden[ (int) ( new \DateTimeImmutable( $r->start_op, new \DateTimeZone( 'UTC' ) ) )->setTimezone( $zone )->format( 'n' ) ] += (int) $r->minuten;
		}
		$hoogste = max( 1, max( $maanden ) );
		$nu      = (int) wp_date( 'n' );
		$letters = array( 1 => 'J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D' );
		$staven  = array();
		foreach ( $maanden as $m => $min ) {
			$staven[] = array( 'maand' => $letters[ $m ], 'minuten' => $min, 'duur' => Uren::duur( $min ), 'hoogte' => (int) round( $min / $hoogste * 100 ), 'nu' => $m === $nu, 'toekomst' => $m > $nu );
		}

		$maanden_nl = array( 1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' );
		$sinds      = ( new \DateTimeImmutable( $klant->aangemaakt_op, new \DateTimeZone( 'UTC' ) ) )->setTimezone( $zone );
		return array(
			'id'        => (int) $klant->id,
			'naam'      => $klant->naam,
			'initialen' => self::initialen( $klant->naam ),
			'actief'    => 'actief' === $klant->status,
			'sub'       => 'Klant sinds ' . $maanden_nl[ (int) $sinds->format( 'n' ) ] . ' ' . $sinds->format( 'Y' ) . ( $contract ? ' · ' . $contract->naam : '' ),
			'contacten' => $contacten,
			'websites'  => $websites,
			'contract'  => $contract ? array(
				'naam'        => $contract->naam,
				'uren'        => Uren::duur( $tegoed ),
				'reactie'     => $contract->reactietijd_uren ? 'binnen ' . (int) $contract->reactietijd_uren . ' uur' : '–',
				'maand'       => ucfirst( $maanden_nl[ $nu ] ),
				'gebruikt'    => Uren::duur( $gebruikt ) . ' / ' . Uren::duur( $tegoed ),
				'procent'     => $tegoed ? min( 100, (int) round( $gebruikt / $tegoed * 100 ) ) : 0,
				'over'        => $tegoed > 0 && $gebruikt > $tegoed,
			) : null,
			'open'      => $open,
			'totaal'    => $totaal,
			'notities'  => (string) $klant->notities_intern,
			'jaar'      => array( 'totaal' => Uren::duur( array_sum( $maanden ) ), 'staven' => $staven ),
		);
	}

	public const DOSSIER_TABS = array( 'overzicht', 'kaarten', 'uren', 'bestanden', 'logboek' );

	/**
	 * T9 — de overige tabbladen van het dossier.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function tab( \WP_User $user, int $id, string $tab ): ?array {
		if ( ! self::mag( $user ) || ! KlantRepository::vind( $id ) ) {
			return null;
		}
		return match ( $tab ) {
			'kaarten'   => self::tab_kaarten( $id ),
			'uren'      => self::tab_uren( $id ),
			'bestanden' => self::tab_bestanden( $id ),
			'logboek'   => self::tab_logboek( $id ),
			default     => array(),
		};
	}

	/** Alle kaarten: eerst open (zoals het bord), dan gesloten (nieuwste eerst). */
	private static function tab_kaarten( int $id ): array {
		global $wpdb;
		$k     = Schema::tabel( 'kaarten' );
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT k.*, c.naam AS kolomnaam, c.is_eindstatus, (SELECT COALESCE(SUM(t.minuten), 0) FROM " . Schema::tabel( 'tijdregels' ) . " t WHERE t.kaart_id = k.id AND t.eind_op IS NOT NULL) AS minuten
				FROM $k k LEFT JOIN " . Schema::tabel( 'kolommen' ) . " c ON c.id = k.kolom_id WHERE k.klant_id = %d ORDER BY k.id DESC",
				$id
			)
		);
		$soorten = array( 'ticket' => 'Ticket', 'project' => 'Project', 'lead' => 'Lead' );
		$open    = array();
		$dicht   = array();
		foreach ( $rijen as $r ) {
			$klaar = $r->gesloten_op || (int) $r->is_eindstatus;
			$rij   = array(
				'nummer'    => $r->nummer,
				'titel'     => $r->titel,
				'soort'     => $soorten[ $r->type ] ?? ucfirst( (string) $r->type ),
				'status'    => (string) $r->kolomnaam,
				'klaar'     => (bool) $klaar,
				'prio'      => $r->prioriteit ? array( 'code' => $r->prioriteit, 'label' => Bord::PRIO[ $r->prioriteit ] ?? '' ) : null,
				'prio_rang' => Bord::prio_rang( $r->prioriteit ),
				'deadline_datum' => (string) $r->deadline,
				'gemaakt'   => Tijd::datum( Tijd::lokaal( (string) $r->aangemaakt_op ) ),
				'tijd'      => Uren::duur( (int) $r->minuten ),
				'url'       => isset( $soorten[ $r->type ] ) ? Bord::url( $r->nummer ) : '',
			);
			if ( $klaar ) {
				$dicht[] = $rij;
			} else {
				$open[] = $rij;
			}
		}
		$tel = array_count_values( array_column( array_merge( $open, $dicht ), 'soort' ) );
		return array( 'open' => Bord::sorteer( $open ), 'dicht' => $dicht, 'tellers' => $tel );
	}

	/** Uren: laatste 12 maanden met factureerbaar en contract, plus per kaart en per medewerker dit jaar. */
	private static function tab_uren( int $id ): array {
		global $wpdb;
		$zone   = wp_timezone();
		$utc    = new \DateTimeZone( 'UTC' );
		$begin  = ( new \DateTimeImmutable( 'first day of this month 00:00', $zone ) )->modify( '-11 months' );
		$jaar   = new \DateTimeImmutable( 'first day of january this year 00:00', $zone );
		$vanaf  = min( $begin, $jaar )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
		$regels = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT t.start_op, t.minuten, t.factureerbaar, t.user_id, k.nummer, k.titel FROM ' . Schema::tabel( 'tijdregels' ) . ' t JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = t.kaart_id
				WHERE k.klant_id = %d AND t.eind_op IS NOT NULL AND t.start_op >= %s',
				$id,
				$vanaf
			)
		);
		$maanden_nl = array( 1 => 'jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec' );
		$maanden    = array();
		for ( $m = $begin; $m <= new \DateTimeImmutable( 'now', $zone ); $m = $m->modify( '+1 month' ) ) {
			$maanden[ $m->format( 'Y-m' ) ] = array( 'label' => $maanden_nl[ (int) $m->format( 'n' ) ] . ' ' . $m->format( 'Y' ), 'fact' => 0, 'niet' => 0 );
		}
		$kaarten = array();
		$mensen  = array();
		$jaar_s  = $jaar->format( 'Y-m' );
		foreach ( $regels as $r ) {
			$lok = ( new \DateTimeImmutable( $r->start_op, $utc ) )->setTimezone( $zone );
			$ym  = $lok->format( 'Y-m' );
			$min = (int) $r->minuten;
			if ( isset( $maanden[ $ym ] ) ) {
				$maanden[ $ym ][ (int) $r->factureerbaar ? 'fact' : 'niet' ] += $min;
			}
			if ( $ym >= $jaar_s ) {
				$kaarten[ $r->nummer ] = array( 'nummer' => $r->nummer, 'titel' => $r->titel, 'minuten' => ( $kaarten[ $r->nummer ]['minuten'] ?? 0 ) + $min );
				$mensen[ (int) $r->user_id ] = ( $mensen[ (int) $r->user_id ] ?? 0 ) + $min;
			}
		}
		$contract = self::contract( $id );
		$tegoed   = $contract ? (int) round( (float) $contract->uren_per_maand * 60 ) : 0;
		$rijen    = array();
		foreach ( array_reverse( $maanden, true ) as $ym => $m ) {
			$totaal  = $m['fact'] + $m['niet'];
			$rijen[] = array(
				'maand'  => $m['label'],
				'fact'   => Uren::duur( $m['fact'] ),
				'niet'   => Uren::duur( $m['niet'] ),
				'totaal' => Uren::duur( $totaal ),
				'minuten' => $totaal,
				'over'   => $tegoed && $m['fact'] > $tegoed ? Uren::duur( $m['fact'] - $tegoed ) : '',
			);
		}
		usort( $kaarten, static fn( $a, $b ) => $b['minuten'] <=> $a['minuten'] );
		arsort( $mensen );
		$hoogste = max( 1, max( array_column( $rijen, 'minuten' ) ?: array( 0 ) ) );
		return array(
			'maanden'  => array_map( static fn( $r ) => $r + array( 'breedte' => (int) round( $r['minuten'] / $hoogste * 100 ) ), $rijen ),
			'tegoed'   => $tegoed ? Uren::duur( $tegoed ) : '',
			'jaar'     => Uren::duur( array_sum( array_column( $kaarten, 'minuten' ) ) ),
			'kaarten'  => array_map( static fn( $k ) => array( 'nummer' => $k['nummer'], 'titel' => $k['titel'], 'tijd' => Uren::duur( $k['minuten'] ), 'url' => Bord::url( $k['nummer'] ) ), array_slice( $kaarten, 0, 15 ) ),
			'mensen'   => array_map(
				static function ( $uid, $min ) {
					$u = get_userdata( $uid );
					return array( 'naam' => $u ? $u->display_name : 'Oud-teamlid', 'tijd' => Uren::duur( $min ) );
				},
				array_keys( $mensen ),
				array_values( $mensen )
			),
		);
	}

	/** Alle bestanden van de klant, ook interne (alleen het team ziet dit dossier). */
	private static function tab_bestanden( int $id ): array {
		global $wpdb;
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT b.id, b.bestandsnaam_origineel, b.mime, b.bytes, b.zichtbaarheid, b.aangemaakt_op, b.geupload_door, k.nummer, k.titel, m.zichtbaarheid AS bericht_zicht FROM ' . Schema::tabel( 'bijlagen' ) . ' b
				JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = b.kaart_id LEFT JOIN ' . Schema::tabel( 'berichten' ) . ' m ON m.id = b.bericht_id
				WHERE k.klant_id = %d ORDER BY b.id DESC LIMIT 200',
				$id
			)
		);
		$nonce = wp_create_nonce( 'wp_rest' );
		return array(
			'bestanden' => array_map(
				static function ( $b ) use ( $nonce ) {
					$u = get_userdata( (int) $b->geupload_door );
					return array(
						'naam'    => $b->bestandsnaam_origineel,
						'grootte' => size_format( (int) $b->bytes, 1 ),
						'intern'  => 'intern' === $b->zichtbaarheid || 'intern' === $b->bericht_zicht,
						'kaart'   => $b->nummer,
						'kaart_titel' => $b->titel,
						'kaart_url' => Bord::url( $b->nummer ),
						'door'    => $u ? $u->display_name : '',
						'wanneer' => Tijd::datum( Tijd::lokaal( (string) $b->aangemaakt_op ) ),
						'url'     => add_query_arg( '_wpnonce', $nonce, rest_url( Router::NS . '/bijlagen/' . (int) $b->id ) ),
					);
				},
				$rijen
			),
		);
	}

	/** Het logboek van alle kaarten van de klant, nieuwste eerst. */
	private static function tab_logboek( int $id ): array {
		global $wpdb;
		$rijen    = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT a.user_id, a.actie, a.data, a.aangemaakt_op, k.nummer FROM ' . Schema::tabel( 'activiteit' ) . ' a JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = a.kaart_id
				WHERE k.klant_id = %d ORDER BY a.aangemaakt_op DESC, a.id DESC LIMIT 150',
				$id
			)
		);
		$kolommen = $wpdb->get_results( 'SELECT sleutel, naam FROM ' . Schema::tabel( 'kolommen' ) ); // phpcs:ignore WordPress.DB.PreparedSQL -- vaste query.
		$log      = TeamKaart::lees_log( $rijen, $kolommen );
		foreach ( $log as $i => &$regel ) {
			$regel['kaart']     = $rijen[ $i ]->nummer;
			$regel['kaart_url'] = Bord::url( $rijen[ $i ]->nummer );
		}
		unset( $regel );
		return array( 'log' => $log );
	}

	/** Interne notities en status (actief/inactief). @return true|\WP_Error */
	public static function wijzig( \WP_User $user, int $id, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		if ( ! KlantRepository::vind( $id ) ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Deze klant bestaat niet.', array( 'status' => 404 ) );
		}
		$set = array();
		if ( array_key_exists( 'notities', $d ) ) {
			$tekst = trim( sanitize_textarea_field( (string) $d['notities'] ) );
			if ( mb_strlen( $tekst ) > 5000 ) {
				return self::ongeldig( array( 'notities' => 'Maximaal 5000 tekens.' ) );
			}
			$set['notities_intern'] = $tekst;
		}
		if ( array_key_exists( 'status', $d ) ) {
			if ( ! in_array( $d['status'], array( 'actief', 'inactief' ), true ) ) {
				return self::ongeldig( array( 'status' => 'Kies actief of inactief.' ) );
			}
			$set['status'] = $d['status'];
		}
		if ( $set ) {
			global $wpdb;
			$wpdb->update( Schema::tabel( 'klanten' ), $set + array( 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => $id ) );
		}
		return true;
	}

	/**
	 * T11 "Klant": klant, website, contract en hoofdcontact in één keer; optioneel meteen de uitnodiging.
	 *
	 * @param array<string,mixed> $d naam, contact, email, domein, contract, uren, uitnodigen
	 * @return array{id:int, url:string, uitgenodigd:bool}|\WP_Error
	 */
	public static function maak( \WP_User $user, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$fouten = array();
		$naam   = trim( sanitize_text_field( (string) ( $d['naam'] ?? '' ) ) );
		if ( '' === $naam ) {
			$fouten['naam'] = 'Vul de naam van de klant in.';
		} elseif ( mb_strlen( $naam ) > 190 ) {
			$fouten['naam'] = 'Deze naam is te lang.';
		}
		$contact = self::controleer_contact( $d, $fouten );
		$domein  = strtolower( trim( sanitize_text_field( (string) ( $d['domein'] ?? '' ) ) ) );
		$domein  = (string) preg_replace( '#^https?://(www\.)?|/.*$#', '', $domein );
		if ( '' !== $domein && ! preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $domein ) ) {
			$fouten['domein'] = 'Vul een domein in zoals bakkerijjansen.nl.';
		}
		$contract = trim( sanitize_text_field( (string) ( $d['contract'] ?? '' ) ) );
		$uren     = '' === (string) ( $d['uren'] ?? '' ) ? 0 : Uren::lees_duur( (string) $d['uren'] );
		if ( null === $uren || $uren < 0 || $uren > 200 * 60 ) {
			$fouten['uren'] = 'Vul uren per maand in zoals 3:00.';
		}
		if ( ! isset( $fouten['email'] ) ) {
			$bestaand = get_user_by( 'email', $contact['email'] );
			if ( $bestaand && ( ! Roles::is_klant( $bestaand ) || KlantRepository::voor_gebruiker( $bestaand->ID ) ) ) {
				$fouten['email'] = 'Dit e-mailadres hoort al bij een ander account.';
			}
		}
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}

		$res = KlantRepository::maak_compleet(
			array(
				'naam'       => $naam,
				'domein'     => $domein,
				'contract'   => $contract,
				'email'      => $contact['email'],
				'voornaam'   => $contact['voornaam'],
				'achternaam' => $contact['achternaam'],
			)
		);
		if ( is_wp_error( $res ) ) {
			return self::ongeldig( array( 'email' => $res->get_error_message() ) );
		}
		if ( '' !== $contract && $uren ) {
			global $wpdb;
			$wpdb->update( Schema::tabel( 'contracten' ), array( 'uren_per_maand' => round( $uren / 60, 2 ) ), array( 'klant_id' => $res['klant_id'] ) );
		}
		$uitgenodigd = ! empty( $d['uitnodigen'] );
		if ( $uitgenodigd ) {
			self::stuur_uitnodiging( $user, get_userdata( $res['user_id'] ), $naam );
		}
		return array( 'id' => $res['klant_id'], 'url' => home_url( '/team/klanten/' . $res['klant_id'] ), 'uitgenodigd' => $uitgenodigd );
	}

	/**
	 * T9 "Nodig contact uit": nieuwe contactpersoon bij deze klant (of een bestaande opnieuw uitnodigen).
	 *
	 * @return array{email:string}|\WP_Error
	 */
	public static function nodig_uit( \WP_User $user, int $klant_id, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$klant = KlantRepository::vind( $klant_id );
		if ( ! $klant ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Deze klant bestaat niet.', array( 'status' => 404 ) );
		}
		return self::contact_toevoegen( $user, $klant, $d );
	}

	/**
	 * Gedeeld door T9 (beheer) en K8 (hoofdcontact): account aanmaken of hergebruiken, koppelen en uitnodigen.
	 * Rechten controleert de aanroeper.
	 *
	 * @return array{email:string}|\WP_Error
	 */
	public static function contact_toevoegen( \WP_User $user, object $klant, array $d, bool $naam_verplicht = true ) {
		$klant_id = (int) $klant->id;
		$fouten   = array();
		$contact  = self::controleer_contact( $d, $fouten, $naam_verplicht );
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}
		$bestaand = get_user_by( 'email', $contact['email'] );
		if ( $bestaand ) {
			$van = KlantRepository::voor_gebruiker( $bestaand->ID );
			if ( ! Roles::is_klant( $bestaand ) || ( $van && (int) $van->id !== $klant_id ) ) {
				return self::ongeldig( array( 'email' => 'Dit e-mailadres hoort al bij een ander account.' ) );
			}
			$nieuw = $bestaand;
		} else {
			$id = wp_insert_user(
				array(
					'user_login'   => sanitize_user( strstr( $contact['email'], '@', true ) . '-' . wp_generate_password( 4, false ), true ),
					'user_email'   => $contact['email'],
					'user_pass'    => wp_generate_password( 32 ),
					'first_name'   => $contact['voornaam'],
					'last_name'    => $contact['achternaam'],
					'display_name' => trim( $contact['voornaam'] . ' ' . $contact['achternaam'] ) ?: $contact['email'],
					'role'         => Roles::KLANT,
				)
			);
			if ( is_wp_error( $id ) ) {
				return self::ongeldig( array( 'email' => 'Dit account kon niet worden aangemaakt.' ) );
			}
			$nieuw = get_userdata( $id );
		}
		if ( ! KlantRepository::voor_gebruiker( $nieuw->ID ) ) {
			KlantRepository::koppel_contact( $klant_id, $nieuw->ID, empty( $d['hoofdcontact'] ) ? 'contact' : 'hoofdcontact' );
		}
		self::stuur_uitnodiging( $user, $nieuw, $klant->naam );
		return array( 'email' => $nieuw->user_email );
	}

	/** @return array{email:string, voornaam:string, achternaam:string} */
	private static function controleer_contact( array $d, array &$fouten, bool $naam_verplicht = true ): array {
		$email = strtolower( trim( sanitize_email( (string) ( $d['email'] ?? '' ) ) ) );
		if ( ! is_email( $email ) ) {
			$fouten['email'] = 'Vul een geldig e-mailadres in.';
		}
		$naam = trim( sanitize_text_field( (string) ( $d['contact'] ?? '' ) ) );
		if ( '' === $naam && $naam_verplicht ) {
			$fouten['contact'] = 'Vul de naam van de contactpersoon in.';
		}
		$delen = preg_split( '/\s+/', $naam, 2 ) ?: array( '' );
		return array( 'email' => $email, 'voornaam' => (string) $delen[0], 'achternaam' => (string) ( $delen[1] ?? '' ) );
	}

	/** E3-variant: uitnodiging. Bevat geen inlogtoken: de link opent het inlogscherm met het adres al ingevuld. */
	private static function stuur_uitnodiging( \WP_User $door, \WP_User $contact, string $klantnaam ): void {
		Mailer::stuur(
			$contact->user_email,
			'Je bent uitgenodigd voor het Mr. Webdesign Portaal',
			'uitnodiging',
			array(
				'naam'  => $contact->first_name ?: ( is_email( $contact->display_name ) ? '' : $contact->display_name ),
				'door'  => $door->first_name ?: $door->display_name,
				'klant' => $klantnaam,
				'link'  => add_query_arg( 'email', rawurlencode( $contact->user_email ), home_url( '/inloggen/' ) ),
			)
		);
		update_user_meta( $contact->ID, 'mrw_uitgenodigd_op', current_time( 'mysql', true ) );
	}
}
