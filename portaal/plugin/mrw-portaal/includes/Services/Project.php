<?php
/**
 * Fase 3 — projecten (PLAN.md §6, BOUWPLAN.md §5): budget, checklist, gekoppelde tickets, aanmaken (T11)
 * en meldingen bij 80% en 100% van het budget.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Mail\Mailer;
use MrwPortaal\Repositories\KaartRepository;

defined( 'ABSPATH' ) || exit;

final class Project {

	/** Drempels voor de budgetmelding, in procenten. */
	public const DREMPELS = array( 80, 100 );

	public const MAX_CHECKLIST = 100;

	private static function verboden(): \WP_Error {
		return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
	}

	private static function ongeldig( array $velden ): \WP_Error {
		return new \WP_Error( 'mrw_ongeldig', 'Controleer de gemarkeerde velden.', array( 'status' => 400, 'velden' => $velden ) );
	}

	private static function mag( \WP_User $user ): bool {
		return Roles::is_team( $user ) && $user->has_cap( 'mrw_bord_bewerken' );
	}

	/* ------------------------------------------------------------------ Budget */

	/**
	 * Gebruikte minuten per project: eigen tijd plus tijd op gekoppelde tickets (alleen gestopte regels).
	 *
	 * @param int[] $ids
	 * @return array<int,int>
	 */
	public static function minuten( array $ids ): array {
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( ! $ids ) {
			return array();
		}
		global $wpdb;
		$in  = implode( ',', $ids );
		$t   = Schema::tabel( 'tijdregels' );
		$k   = Schema::tabel( 'kaarten' );
		$uit = array_fill_keys( $ids, 0 );
		// phpcs:disable WordPress.DB.PreparedSQL -- alleen integers.
		foreach ( $wpdb->get_results( "SELECT kaart_id, SUM(minuten) AS m FROM $t WHERE eind_op IS NOT NULL AND kaart_id IN ($in) GROUP BY kaart_id" ) as $r ) {
			$uit[ (int) $r->kaart_id ] += (int) $r->m;
		}
		foreach ( $wpdb->get_results( "SELECT k.parent_id, SUM(t.minuten) AS m FROM $t t JOIN $k k ON k.id = t.kaart_id WHERE t.eind_op IS NOT NULL AND k.parent_id IN ($in) GROUP BY k.parent_id" ) as $r ) {
			$uit[ (int) $r->parent_id ] += (int) $r->m;
		}
		// phpcs:enable
		return $uit;
	}

	/** @return array{minuten:int, begroot:int|null, procent:int|null, label:string, soort:string} */
	public static function budget( int $minuten, $uren_begroot ): array {
		$begroot = null === $uren_begroot || '' === $uren_begroot || (float) $uren_begroot <= 0 ? null : (int) round( (float) $uren_begroot * 60 );
		$procent = $begroot ? (int) floor( $minuten / $begroot * 100 ) : null;
		$uur     = static fn( int $m ) => rtrim( rtrim( number_format( $m / 60, 1, ',', '' ), '0' ), ',' );
		return array(
			'minuten' => $minuten,
			'begroot' => $begroot,
			'procent' => $procent,
			'label'   => $begroot ? $uur( $minuten ) . ' / ' . $uur( $begroot ) . ' u' : Uren::duur( $minuten ) . ' u',
			'soort'   => null === $procent ? 'geen' : ( $procent >= 100 ? 'over' : ( $procent >= 80 ? 'bijna' : 'goed' ) ),
		);
	}

	/**
	 * Na het schrijven van tijd: haalt het project 80% of 100% van het budget, dan krijgen
	 * de beheerders en de mensen op het project één keer per drempel een mail.
	 */
	public static function controleer_budget( int $kaart_id ): void {
		$kaart = KaartRepository::vind( $kaart_id );
		if ( $kaart && 'ticket' === $kaart->type && $kaart->parent_id ) {
			$kaart = KaartRepository::vind( (int) $kaart->parent_id );
		}
		if ( ! $kaart || 'project' !== $kaart->type ) {
			return;
		}
		$budget = self::budget( self::minuten( array( (int) $kaart->id ) )[ (int) $kaart->id ] ?? 0, $kaart->uren_begroot );
		if ( null === $budget['procent'] ) {
			return;
		}
		$velden = (array) json_decode( (string) $kaart->velden, true );
		$gemeld = array_map( 'intval', (array) ( $velden['budget_gemeld'] ?? array() ) );
		$nieuw  = array_values( array_filter( self::DREMPELS, static fn( $d ) => $budget['procent'] >= $d && ! in_array( $d, $gemeld, true ) ) );
		if ( ! $nieuw ) {
			return;
		}
		$drempel                 = max( $nieuw );
		$velden['budget_gemeld'] = array_values( array_unique( array_merge( $gemeld, $nieuw ) ) );
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'velden' => wp_json_encode( $velden ) ), array( 'id' => (int) $kaart->id ) );
		Tickets::log( (int) $kaart->id, null, 'budget_melding', array( 'drempel' => $drempel, 'procent' => $budget['procent'] ) );

		$klant = $kaart->klant_id ? (string) $wpdb->get_var( $wpdb->prepare( 'SELECT naam FROM ' . Schema::tabel( 'klanten' ) . ' WHERE id = %d', $kaart->klant_id ) ) : '';
		foreach ( self::budget_ontvangers( (int) $kaart->id ) as $u ) {
			Mailer::stuur(
				$u->user_email,
				sprintf( '%s: %d%% van het budget gebruikt', $kaart->nummer, $drempel ),
				'budget',
				array(
					'naam'    => $u->first_name ?: $u->display_name,
					'nummer'  => $kaart->nummer,
					'titel'   => $kaart->titel,
					'klant'   => $klant,
					'drempel' => $drempel,
					'budget'  => $budget,
					'link'    => home_url( '/team/projecten/' . $kaart->nummer ),
				)
			);
		}
	}

	/** Beheerders plus wie op het project staat. @return \WP_User[] */
	public static function budget_ontvangers( int $kaart_id ): array {
		$users = get_users( array( 'capability' => 'mrw_beheer' ) );
		foreach ( Bord::toegewezen( array( $kaart_id ) )[ $kaart_id ] ?? array() as $w ) {
			$u = get_userdata( $w['id'] );
			if ( $u ) {
				$users[] = $u;
			}
		}
		$uit = array();
		foreach ( $users as $u ) {
			if ( Roles::is_team( $u ) && is_email( $u->user_email ) ) {
				$uit[ $u->ID ] = $u;
			}
		}
		return array_values( $uit );
	}

	/* ------------------------------------------------------------------ Checklist */

	/** @param int[] $ids @return array<int, array{klaar:int, totaal:int}> */
	public static function checklist_telling( array $ids ): array {
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( ! $ids ) {
			return array();
		}
		global $wpdb;
		$uit = array();
		foreach ( $wpdb->get_results( 'SELECT kaart_id, SUM(gedaan) AS klaar, COUNT(*) AS totaal FROM ' . Schema::tabel( 'checklist_items' ) . ' WHERE kaart_id IN (' . implode( ',', $ids ) . ') GROUP BY kaart_id' ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL -- alleen integers.
			$uit[ (int) $r->kaart_id ] = array( 'klaar' => (int) $r->klaar, 'totaal' => (int) $r->totaal );
		}
		return $uit;
	}

	/** @return array<int, array{id:int, tekst:string, gedaan:bool}> */
	public static function checklist( int $kaart_id ): array {
		global $wpdb;
		$rijen = $wpdb->get_results( $wpdb->prepare( 'SELECT id, tekst, gedaan FROM ' . Schema::tabel( 'checklist_items' ) . ' WHERE kaart_id = %d ORDER BY volgorde, id', $kaart_id ) );
		return array_map( static fn( $r ) => array( 'id' => (int) $r->id, 'tekst' => $r->tekst, 'gedaan' => (bool) (int) $r->gedaan ), $rijen );
	}

	private static function item( object $kaart, int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'checklist_items' ) . ' WHERE id = %d AND kaart_id = %d', $id, $kaart->id ) ) ?: null;
	}

	/** @return array|\WP_Error De bijgewerkte checklist. */
	public static function voeg_toe( \WP_User $user, object $kaart, string $tekst ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$tekst = trim( sanitize_text_field( $tekst ) );
		if ( '' === $tekst || mb_strlen( $tekst ) > 255 ) {
			return self::ongeldig( array( 'tekst' => 'Schrijf een punt van maximaal 255 tekens.' ) );
		}
		global $wpdb;
		$t      = Schema::tabel( 'checklist_items' );
		$aantal = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE kaart_id = %d", $kaart->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( $aantal >= self::MAX_CHECKLIST ) {
			return self::ongeldig( array( 'tekst' => 'Maximaal ' . self::MAX_CHECKLIST . ' punten.' ) );
		}
		$max = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(volgorde) FROM $t WHERE kaart_id = %d", $kaart->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$wpdb->insert( $t, array( 'kaart_id' => (int) $kaart->id, 'tekst' => $tekst, 'gedaan' => 0, 'volgorde' => $max + 1 ) );
		self::geraakt( $kaart );
		return self::checklist( (int) $kaart->id );
	}

	/**
	 * Een checklistpunt sjablonen maken meerdere punten tegelijk (0.15.0).
	 *
	 * @param string[] $teksten
	 */
	public static function voeg_veel_toe( object $kaart, array $teksten ): int {
		global $wpdb;
		$t   = Schema::tabel( 'checklist_items' );
		$max = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(volgorde) FROM $t WHERE kaart_id = %d", $kaart->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$n   = 0;
		foreach ( $teksten as $tekst ) {
			$tekst = trim( sanitize_text_field( (string) $tekst ) );
			if ( '' !== $tekst ) {
				$wpdb->insert( $t, array( 'kaart_id' => (int) $kaart->id, 'tekst' => mb_substr( $tekst, 0, 255 ), 'gedaan' => 0, 'volgorde' => $max + ++$n ) );
			}
		}
		return $n;
	}

	/** @param array{tekst?:string, gedaan?:bool} $d @return array|\WP_Error */
	public static function wijzig_item( \WP_User $user, object $kaart, int $id, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$item = self::item( $kaart, $id );
		if ( ! $item ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Dit punt bestaat niet.', array( 'status' => 404 ) );
		}
		$update = array();
		if ( array_key_exists( 'tekst', $d ) && null !== $d['tekst'] ) {
			$tekst = trim( sanitize_text_field( (string) $d['tekst'] ) );
			if ( '' === $tekst || mb_strlen( $tekst ) > 255 ) {
				return self::ongeldig( array( 'tekst' => 'Schrijf een punt van maximaal 255 tekens.' ) );
			}
			$update['tekst'] = $tekst;
		}
		if ( array_key_exists( 'gedaan', $d ) && null !== $d['gedaan'] ) {
			$update['gedaan'] = $d['gedaan'] ? 1 : 0;
		}
		if ( $update ) {
			global $wpdb;
			$wpdb->update( Schema::tabel( 'checklist_items' ), $update, array( 'id' => $id ) );
			if ( isset( $update['gedaan'] ) && (int) $item->gedaan !== $update['gedaan'] ) {
				Tickets::log( (int) $kaart->id, $user->ID, $update['gedaan'] ? 'checklist_af' : 'checklist_open', array( 'tekst' => $item->tekst ) );
			}
			self::geraakt( $kaart );
		}
		return self::checklist( (int) $kaart->id );
	}

	/** @return array|\WP_Error */
	public static function verwijder_item( \WP_User $user, object $kaart, int $id ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		if ( ! self::item( $kaart, $id ) ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Dit punt bestaat niet.', array( 'status' => 404 ) );
		}
		global $wpdb;
		$wpdb->delete( Schema::tabel( 'checklist_items' ), array( 'id' => $id ) );
		self::geraakt( $kaart );
		return self::checklist( (int) $kaart->id );
	}

	/** @param int[] $ids @return array|\WP_Error */
	public static function checklist_volgorde( \WP_User $user, object $kaart, array $ids ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$huidig = array_column( self::checklist( (int) $kaart->id ), 'id' );
		$ids    = array_values( array_unique( array_map( 'intval', $ids ) ) );
		$a      = $ids;
		$b      = $huidig;
		sort( $a );
		sort( $b );
		if ( $a !== $b ) {
			return self::ongeldig( array( 'ids' => 'Stuur alle punten van deze kaart, in de nieuwe volgorde.' ) );
		}
		global $wpdb;
		foreach ( $ids as $i => $id ) {
			$wpdb->update( Schema::tabel( 'checklist_items' ), array( 'volgorde' => $i + 1 ), array( 'id' => $id ) );
		}
		return self::checklist( (int) $kaart->id );
	}

	private static function geraakt( object $kaart ): void {
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => (int) $kaart->id ) );
	}

	/* ------------------------------------------------------------------ Gekoppelde tickets */

	/** @return array<int, array<string,mixed>> Tickets van een project. */
	public static function tickets( int $kaart_id ): array {
		global $wpdb;
		$k     = Schema::tabel( 'kaarten' );
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT k.nummer, k.titel, k.prioriteit, k.gesloten_op, kol.naam AS kolom, kol.is_eindstatus,
					(SELECT COALESCE(SUM(t.minuten), 0) FROM " . Schema::tabel( 'tijdregels' ) . " t WHERE t.kaart_id = k.id AND t.eind_op IS NOT NULL) AS minuten
				FROM $k k JOIN " . Schema::tabel( 'kolommen' ) . ' kol ON kol.id = k.kolom_id WHERE k.parent_id = %d ORDER BY k.gesloten_op IS NOT NULL, k.id DESC', // phpcs:ignore WordPress.DB.PreparedSQL
				$kaart_id
			)
		);
		return array_map(
			static fn( $r ) => array(
				'nummer' => $r->nummer,
				'titel'  => $r->titel,
				'prio'   => $r->prioriteit,
				'status' => $r->kolom,
				'klaar'  => $r->gesloten_op || (int) $r->is_eindstatus,
				'tijd'   => Uren::duur( (int) $r->minuten ),
				'url'    => home_url( '/team/support/' . $r->nummer ),
			),
			$rijen
		);
	}

	/**
	 * Een ticket aan een project koppelen (of loskoppelen met een leeg nummer).
	 *
	 * @return true|\WP_Error
	 */
	public static function koppel( \WP_User $user, object $ticket, string $project_nummer ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		if ( 'ticket' !== $ticket->type ) {
			return self::ongeldig( array( 'project' => 'Alleen tickets kun je aan een project koppelen.' ) );
		}
		$project_nummer = strtoupper( trim( $project_nummer ) );
		$project        = null;
		if ( '' !== $project_nummer ) {
			$project = KaartRepository::vind_nummer_voor( $user, $project_nummer );
			if ( ! $project || 'project' !== $project->type ) {
				return self::ongeldig( array( 'project' => 'Dit project bestaat niet.' ) );
			}
			if ( $ticket->klant_id && $project->klant_id && (int) $ticket->klant_id !== (int) $project->klant_id ) {
				return self::ongeldig( array( 'project' => 'Dit project hoort bij een andere klant.' ) );
			}
		}
		$nieuw = $project ? (int) $project->id : null;
		if ( (int) $ticket->parent_id === (int) $nieuw ) {
			return true;
		}
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'parent_id' => $nieuw, 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => (int) $ticket->id ) );
		Tickets::log( (int) $ticket->id, $user->ID, 'project_gekoppeld', array( 'project' => $project ? $project->nummer : null ) );
		if ( $project ) {
			Tickets::log( (int) $project->id, $user->ID, 'ticket_gekoppeld', array( 'ticket' => $ticket->nummer ) );
			self::controleer_budget( (int) $project->id );
		}
		return true;
	}

	/** Open projecten om aan te koppelen. @return array<int, array{nummer:string, titel:string, klant_id:int}> */
	public static function open_projecten(): array {
		global $wpdb;
		$rijen = $wpdb->get_results( 'SELECT k.nummer, k.titel, k.klant_id, kl.naam AS klant FROM ' . Schema::tabel( 'kaarten' ) . ' k LEFT JOIN ' . Schema::tabel( 'klanten' ) . " kl ON kl.id = k.klant_id WHERE k.type = 'project' AND k.gesloten_op IS NULL ORDER BY k.id DESC LIMIT 200" ); // phpcs:ignore WordPress.DB.PreparedSQL -- vaste query.
		return array_map( static fn( $r ) => array( 'nummer' => $r->nummer, 'titel' => $r->titel, 'klant_id' => (int) $r->klant_id, 'klant' => (string) $r->klant ), $rijen );
	}

	/* ------------------------------------------------------------------ Aanmaken (T11 Project) */

	/**
	 * @param array<string,mixed> $d klant_id, website_id, titel, omschrijving, deadline, uren_begroot, kolom, aan_mij, zichtbaar_voor_klant, sjabloon
	 * @return array{nummer:string, url:string}|\WP_Error
	 */
	public static function maak( \WP_User $user, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		global $wpdb;
		$fouten   = array();
		$klant_id = (int) ( $d['klant_id'] ?? 0 );
		if ( ! $klant_id ) {
			$fouten['klant_id'] = 'Kies voor welke klant het project is.';
		} elseif ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'klanten' ) . " WHERE id = %d AND status = 'actief'", $klant_id ) ) ) {
			$fouten['klant_id'] = 'Kies een klant uit de lijst.';
		}
		$website_id = (int) ( $d['website_id'] ?? 0 );
		if ( $website_id && ( ! $klant_id || ! in_array( $website_id, array_map( static fn( $w ) => (int) $w->id, Tickets::websites( $klant_id ) ), true ) ) ) {
			$fouten['website_id'] = 'Deze website hoort niet bij de klant.';
		}
		$titel = trim( sanitize_text_field( (string) ( $d['titel'] ?? '' ) ) );
		if ( '' === $titel ) {
			$fouten['titel'] = 'Geef het project een naam.';
		} elseif ( mb_strlen( $titel ) > 120 ) {
			$fouten['titel'] = 'Houd de naam korter dan 120 tekens.';
		}
		$omschrijving = trim( sanitize_textarea_field( (string) ( $d['omschrijving'] ?? '' ) ) );
		if ( mb_strlen( $omschrijving ) > 5000 ) {
			$fouten['omschrijving'] = 'Dit is te lang.';
		}
		$deadline = (string) ( $d['deadline'] ?? '' );
		if ( '' !== $deadline && ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) || ! checkdate( (int) substr( $deadline, 5, 2 ), (int) substr( $deadline, 8, 2 ), (int) substr( $deadline, 0, 4 ) ) ) ) {
			$fouten['deadline'] = 'Kies een geldige datum.';
		}
		$uren = self::lees_uren( $d['uren_begroot'] ?? '' );
		if ( false === $uren ) {
			$fouten['uren_begroot'] = 'Schrijf het budget in uren, bijvoorbeeld 24 of 24:30.';
		}
		$kolom = sanitize_key( (string) ( $d['kolom'] ?? 'intake' ) ) ?: 'intake';
		$plek  = $wpdb->get_row( $wpdb->prepare( 'SELECT c.id, c.bord_id FROM ' . Schema::tabel( 'kolommen' ) . ' c JOIN ' . Schema::tabel( 'borden' ) . " b ON b.id = c.bord_id WHERE b.sleutel = 'projecten' AND c.sleutel = %s AND c.is_eindstatus = 0", $kolom ) );
		if ( ! $plek ) {
			$fouten['kolom'] = 'Kies een kolom.';
		}
		$sjabloon = null;
		if ( ! empty( $d['sjabloon'] ) ) {
			$sjabloon = Sjablonen::vind( (int) $d['sjabloon'] );
			if ( ! $sjabloon ) {
				$fouten['sjabloon'] = 'Dit sjabloon bestaat niet.';
			}
		}
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}
		$id = self::maak_kaart(
			$user,
			array(
				'bord_id'              => (int) $plek->bord_id,
				'kolom_id'             => (int) $plek->id,
				'klant_id'             => $klant_id,
				'website_id'           => $website_id ?: null,
				'titel'                => $titel,
				'omschrijving'         => '' === $omschrijving ? '' : wpautop( esc_html( $omschrijving ) ),
				'deadline'             => '' === $deadline ? null : $deadline,
				'uren_begroot'         => $uren,
				'zichtbaar_voor_klant' => ! empty( $d['zichtbaar_voor_klant'] ) ? 1 : 0,
			),
			! empty( $d['aan_mij'] ),
			array( 'door' => 'team' )
		);
		if ( ! $id ) {
			return new \WP_Error( 'mrw_opslaan_mislukt', 'Het project kon niet worden opgeslagen. Probeer het opnieuw.', array( 'status' => 500 ) );
		}
		$kaart = KaartRepository::vind( $id );
		if ( $sjabloon ) {
			self::voeg_veel_toe( $kaart, $sjabloon['punten'] );
		}
		return array( 'nummer' => (string) $kaart->nummer, 'url' => home_url( '/team/projecten/' . $kaart->nummer ) );
	}

	/**
	 * Gedeeld met het omzetten van een lead (T14): maakt de projectkaart en logt.
	 *
	 * @param array<string,mixed> $rij
	 * @param array<string,mixed> $log
	 */
	public static function maak_kaart( \WP_User $user, array $rij, bool $aan_mij, array $log ): int {
		$id = KaartRepository::maak( $rij + array( 'type' => 'project', 'velden' => array(), 'aangemaakt_door' => $user->ID ) );
		if ( ! $id ) {
			return 0;
		}
		if ( $aan_mij ) {
			global $wpdb;
			$wpdb->insert( Schema::tabel( 'kaart_toewijzingen' ), array( 'kaart_id' => $id, 'user_id' => $user->ID ) );
		}
		Tickets::log( $id, $user->ID, 'aangemaakt', $log );
		return $id;
	}

	/**
	 * "24", "24,5", "24:30" → 24.5. Leeg → null.
	 *
	 * @param mixed $waarde
	 * @return float|null|false false bij ongeldige invoer
	 */
	public static function lees_uren( $waarde ) {
		$t = trim( str_replace( ',', '.', (string) $waarde ) );
		if ( '' === $t ) {
			return null;
		}
		if ( preg_match( '/^(\d{1,4}):([0-5]\d)$/', $t, $m ) ) {
			return (float) $m[1] + (int) $m[2] / 60;
		}
		if ( preg_match( '/^\d{1,4}(\.\d{1,2})?$/', $t ) && (float) $t > 0 ) {
			return round( (float) $t, 2 );
		}
		return false;
	}
}
