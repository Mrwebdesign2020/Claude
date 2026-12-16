<?php
/**
 * Schrijfgereedschappen van de Claude-koppeling (0.23.0). Alleen voor sleutels die mogen schrijven.
 *
 * Wat de klant niet bereikt, gebeurt direct: interne notitie, status (zonder klantmail), prioriteit,
 * toewijzen, tijd en checklist. Wat de klant wel bereikt (reactie, status met klantmail) wordt een
 * concept dat het team in het portaal verstuurt. Alles komt in het logboek met "via Claude Code".
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Mcp;

use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Concepten;
use MrwPortaal\Services\Gesprek;
use MrwPortaal\Services\Project;
use MrwPortaal\Services\TeamKaart;
use MrwPortaal\Services\Tickets;
use MrwPortaal\Services\Uren;

defined( 'ABSPATH' ) || exit;

final class Schrijven {

	public const VIA = 'Claude Code';

	/** @return array<int, array<string,mixed>> */
	public static function lijst(): array {
		$direct = array( 'readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => false, 'openWorldHint' => false );
		$nummer = array( 'type' => 'string', 'description' => 'Bijvoorbeeld T-1042 of P-1004.' );
		return array(
			array(
				'name'        => 'notitie',
				'title'       => 'Interne notitie',
				'description' => 'Interne notitie op een ticket of project. De klant ziet dit nooit. Handig om vast te leggen wat je hebt gedaan of gevonden.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array( 'nummer' => $nummer, 'tekst' => array( 'type' => 'string', 'description' => 'Platte tekst; links worden klikbaar.' ) ),
					'required'   => array( 'nummer', 'tekst' ),
				),
				'annotations' => $direct + array( 'title' => 'Interne notitie' ),
			),
			array(
				'name'        => 'status',
				'title'       => 'Status wijzigen',
				'description' => 'Ticket of project naar een andere kolom. Krijgt de klant bij die kolom mail (zoals bij Wacht op klant en Opgelost), dan wordt het een concept dat het team in het portaal verstuurt. Anders gebeurt het direct. De mogelijke kolommen staan bij "ticket".',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array( 'nummer' => $nummer, 'kolom' => array( 'type' => 'string', 'description' => 'Sleutel van de kolom, bijvoorbeeld bezig, wacht_op_klant of opgelost.' ) ),
					'required'   => array( 'nummer', 'kolom' ),
				),
				'annotations' => $direct + array( 'title' => 'Status wijzigen' ),
			),
			array(
				'name'        => 'prioriteit',
				'title'       => 'Prioriteit zetten',
				'description' => 'Prioriteit van een ticket of project: P1 (nu), P2 (vandaag), P3 (deze week), P4 (later) of "geen".',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array( 'nummer' => $nummer, 'prioriteit' => array( 'type' => 'string', 'enum' => array( 'P1', 'P2', 'P3', 'P4', 'geen' ) ) ),
					'required'   => array( 'nummer', 'prioriteit' ),
				),
				'annotations' => $direct + array( 'idempotentHint' => true, 'title' => 'Prioriteit zetten' ),
			),
			array(
				'name'        => 'toewijzen',
				'title'       => 'Toewijzen',
				'description' => 'Iemand aan een ticket of project toevoegen of eraf halen.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'nummer' => $nummer,
						'wie'    => array( 'type' => 'string', 'description' => '"ik", of (een deel van) de naam van een collega.' ),
						'actie'  => array( 'type' => 'string', 'enum' => array( 'toevoegen', 'verwijderen', 'alleen' ), 'description' => 'Standaard toevoegen. "alleen": deze persoon wordt de enige.' ),
					),
					'required'   => array( 'nummer', 'wie' ),
				),
				'annotations' => $direct + array( 'title' => 'Toewijzen' ),
			),
			array(
				'name'        => 'tijd_schrijven',
				'title'       => 'Tijd schrijven',
				'description' => 'Bestede tijd op een ticket of project schrijven, op naam van de eigenaar van de sleutel. Schrijf alleen tijd die echt is besteed.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'nummer'        => $nummer,
						'duur'          => array( 'type' => 'string', 'description' => 'Bijvoorbeeld 0:45, 1:30 of 90 (minuten).' ),
						'omschrijving'  => array( 'type' => 'string', 'description' => 'Kort wat er is gedaan, maximaal 500 tekens.' ),
						'datum'         => array( 'type' => 'string', 'description' => 'JJJJ-MM-DD. Standaard vandaag.' ),
						'factureerbaar' => array( 'type' => 'boolean', 'description' => 'Laat weg om het portaal te laten kiezen (contracturen).' ),
					),
					'required'   => array( 'nummer', 'duur', 'omschrijving' ),
				),
				'annotations' => $direct + array( 'title' => 'Tijd schrijven' ),
			),
			array(
				'name'        => 'checklist',
				'title'       => 'Checklistpunt afvinken',
				'description' => 'Een punt op de checklist van een project afvinken of weer openzetten. De id\'s staan bij "ticket".',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'nummer' => array( 'type' => 'string', 'description' => 'Projectnummer, bijvoorbeeld P-1004.' ),
						'punt'   => array( 'type' => 'integer', 'description' => 'Id van het punt.' ),
						'gedaan' => array( 'type' => 'boolean', 'description' => 'Standaard true.' ),
					),
					'required'   => array( 'nummer', 'punt' ),
				),
				'annotations' => $direct + array( 'idempotentHint' => true, 'title' => 'Checklistpunt afvinken' ),
			),
			array(
				'name'        => 'concept_reactie',
				'title'       => 'Concept-reactie aan de klant',
				'description' => 'Zet een reactie aan de klant klaar als concept, eventueel met de status waar het ticket daarna naartoe gaat. De klant krijgt niets tot het team het concept in het portaal verstuurt. Een nieuw concept vervangt jouw vorige concept op dit ticket.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'nummer' => $nummer,
						'tekst'  => array( 'type' => 'string', 'description' => 'De reactie, in het Nederlands, aan de klant gericht. Geen termijnen beloven, geen interne informatie.' ),
						'status' => array( 'type' => 'string', 'description' => 'Optioneel: kolom na versturen, bijvoorbeeld wacht_op_klant of opgelost.' ),
					),
					'required'   => array( 'nummer', 'tekst' ),
				),
				'annotations' => array( 'readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false, 'title' => 'Concept-reactie aan de klant' ),
			),
		);
	}

	/** @return string[] */
	public static function namen(): array {
		return array_column( self::lijst(), 'name' );
	}

	/**
	 * @param array<string,mixed> $a
	 * @return array{content: array<int, array<string,mixed>>, isError?: bool}
	 */
	public static function voer_uit( \WP_User $user, string $naam, array $a ): array {
		$kaart = TeamKaart::kaart( $user, (string) ( $a['nummer'] ?? '' ) );
		if ( ! $kaart || 'lead' === $kaart->type ) {
			return self::fout( 'Geen ticket of project gevonden met nummer "' . sanitize_text_field( (string) ( $a['nummer'] ?? '' ) ) . '".' );
		}
		Tickets::$via = self::VIA;
		try {
			$res = match ( $naam ) {
				'notitie'         => self::notitie( $user, $kaart, (string) ( $a['tekst'] ?? '' ) ),
				'status'          => self::status( $user, $kaart, (string) ( $a['kolom'] ?? '' ) ),
				'prioriteit'      => self::prioriteit( $user, $kaart, (string) ( $a['prioriteit'] ?? '' ) ),
				'toewijzen'       => self::toewijzen( $user, $kaart, (string) ( $a['wie'] ?? '' ), (string) ( $a['actie'] ?? 'toevoegen' ) ),
				'tijd_schrijven'  => self::tijd( $user, $kaart, $a ),
				'checklist'       => self::checklist( $user, $kaart, (int) ( $a['punt'] ?? 0 ), ! array_key_exists( 'gedaan', $a ) || (bool) $a['gedaan'] ),
				'concept_reactie' => self::concept( $user, $kaart, (string) ( $a['tekst'] ?? '' ), isset( $a['status'] ) ? (string) $a['status'] : null ),
				default           => new \WP_Error( 'onbekend', 'Onbekend gereedschap.' ),
			};
		} finally {
			Tickets::$via = null;
		}
		if ( is_wp_error( $res ) ) {
			$velden = (array) ( $res->get_error_data()['velden'] ?? array() );
			return self::fout( $res->get_error_message() . ( $velden ? ' ' . implode( ' ', array_map( 'strval', $velden ) ) : '' ) );
		}
		return array( 'content' => array( array( 'type' => 'text', 'text' => $res ) ) );
	}

	/** @return array{content: array<int, array<string,mixed>>, isError: bool} */
	private static function fout( string $tekst ): array {
		return array( 'content' => array( array( 'type' => 'text', 'text' => $tekst ) ), 'isError' => true );
	}

	private static function kolomnaam( object $kaart, string $sleutel ): ?string {
		global $wpdb;
		$naam = $wpdb->get_var( $wpdb->prepare( 'SELECT naam FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE bord_id = %d AND sleutel = %s', $kaart->bord_id, $sleutel ) );
		return null === $naam ? null : (string) $naam;
	}

	/** @return string[] "sleutel (Naam)" van alle kolommen op het bord. */
	private static function kolommen( object $kaart ): array {
		global $wpdb;
		$rijen = $wpdb->get_results( $wpdb->prepare( 'SELECT sleutel, naam FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE bord_id = %d ORDER BY volgorde', $kaart->bord_id ) );
		return array_map( static fn( $r ) => $r->sleutel . ' (' . $r->naam . ')', $rijen );
	}

	/** @return string|\WP_Error */
	private static function notitie( \WP_User $user, object $kaart, string $tekst ) {
		$res = Gesprek::team_bericht( $user, $kaart, $tekst, 'intern' );
		return is_wp_error( $res ) ? $res : 'Interne notitie geplaatst op ' . $kaart->nummer . '. De klant ziet hem niet.';
	}

	/** @return string|\WP_Error */
	private static function status( \WP_User $user, object $kaart, string $kolom ) {
		$kolom = sanitize_key( $kolom );
		$naam  = self::kolomnaam( $kaart, $kolom );
		if ( null === $naam ) {
			return new \WP_Error( 'mrw_ongeldig', 'Die kolom bestaat niet op dit bord. Kies uit: ' . implode( ', ', self::kolommen( $kaart ) ) . '.' );
		}
		if ( Gesprek::kolom_sleutel( $kaart ) === $kolom ) {
			return $kaart->nummer . ' staat al op ' . $naam . '.';
		}
		if ( Concepten::mailt_klant( $kaart, $kolom ) ) {
			$res = Concepten::bewaar( $user, $kaart, null, $kolom );
			return is_wp_error( $res ) ? $res : 'Bij "' . $naam . '" krijgt de klant mail. Daarom staat de statuswissel als concept klaar bij ' . $kaart->nummer . ': het team verstuurt hem in het portaal (' . Bord::url( $kaart->nummer ) . '). Wil je er een reactie bij? Gebruik dan concept_reactie.';
		}
		$res = Bord::verplaats( $user, $kaart, $kolom );
		return is_wp_error( $res ) ? $res : $kaart->nummer . ' staat nu op ' . $naam . '.';
	}

	/** @return string|\WP_Error */
	private static function prioriteit( \WP_User $user, object $kaart, string $prio ) {
		$prio = 'geen' === strtolower( trim( $prio ) ) ? '' : strtoupper( trim( $prio ) );
		$res  = TeamKaart::wijzig( $user, $kaart, array( 'prioriteit' => $prio ) );
		return is_wp_error( $res ) ? $res : ( '' === $prio ? 'De prioriteit van ' . $kaart->nummer . ' is weggehaald.' : $kaart->nummer . ' heeft nu prioriteit ' . $prio . ' (' . Bord::PRIO[ $prio ] . ').' );
	}

	/** @return string|\WP_Error */
	private static function toewijzen( \WP_User $user, object $kaart, string $wie, string $actie ) {
		$wie = trim( $wie );
		if ( 'ik' === strtolower( $wie ) || '' === $wie ) {
			$persoon = $user;
		} else {
			$kandidaten = array_values( array_filter( Tickets::teamleden(), static fn( $u ) => false !== mb_stripos( $u->display_name, $wie ) ) );
			if ( 1 !== count( $kandidaten ) ) {
				$namen = implode( ', ', array_map( static fn( $u ) => $u->display_name, Tickets::teamleden() ) );
				return new \WP_Error( 'mrw_ongeldig', ( $kandidaten ? 'Meerdere collega\'s passen bij "' . $wie . '".' : 'Geen collega gevonden met "' . $wie . '".' ) . ' Het team: ' . $namen . '.' );
			}
			$persoon = $kandidaten[0];
		}
		$nu = array_column( Bord::toegewezen( array( (int) $kaart->id ) )[ (int) $kaart->id ] ?? array(), 'id' );
		$nieuw = match ( $actie ) {
			'verwijderen' => array_values( array_diff( $nu, array( $persoon->ID ) ) ),
			'alleen'      => array( $persoon->ID ),
			default       => array_values( array_unique( array_merge( $nu, array( $persoon->ID ) ) ) ),
		};
		$res = TeamKaart::wijzig( $user, $kaart, array( 'toegewezen' => $nieuw ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$namen = array_column( Bord::toegewezen( array( (int) $kaart->id ) )[ (int) $kaart->id ] ?? array(), 'naam' );
		return 'Aan ' . $kaart->nummer . ' werken nu: ' . ( $namen ? implode( ', ', $namen ) : 'niemand' ) . '.';
	}

	/** @param array<string,mixed> $a @return string|\WP_Error */
	private static function tijd( \WP_User $user, object $kaart, array $a ) {
		$minuten = Uren::lees_duur( (string) ( $a['duur'] ?? '' ) );
		$vandaag = current_time( 'Y-m-d' );
		$datum   = '' !== trim( (string) ( $a['datum'] ?? '' ) ) ? trim( (string) $a['datum'] ) : $vandaag;
		$van     = '09:00';
		if ( $datum === $vandaag && $minuten ) {
			$nu    = new \DateTimeImmutable( 'now', wp_timezone() );
			$begin = $nu->modify( '-' . $minuten . ' minutes' );
			$van   = $begin->format( 'Y-m-d' ) === $vandaag ? $begin->format( 'H:i' ) : '00:00';
		}
		$data = array(
			'kaart'        => $kaart->nummer,
			'datum'        => $datum,
			'van'          => $van,
			'duur'         => (string) ( $a['duur'] ?? '' ),
			'omschrijving' => (string) ( $a['omschrijving'] ?? '' ),
		);
		if ( array_key_exists( 'factureerbaar', $a ) && null !== $a['factureerbaar'] ) {
			$data['factureerbaar'] = (bool) $a['factureerbaar'];
		}
		$res = Uren::opslaan( $user, $data );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return Uren::duur( (int) $res['minuten'] ) . ' geschreven op ' . $kaart->nummer . ' (' . $datum . ', ' . ( $res['factureerbaar'] ? 'factureerbaar' : 'niet factureerbaar' ) . ').';
	}

	/** @return string|\WP_Error */
	private static function checklist( \WP_User $user, object $kaart, int $punt, bool $gedaan ) {
		if ( 'project' !== $kaart->type ) {
			return new \WP_Error( 'mrw_ongeldig', 'Alleen projecten hebben een checklist.' );
		}
		$lijst = Project::wijzig_item( $user, $kaart, $punt, array( 'gedaan' => $gedaan ) );
		if ( is_wp_error( $lijst ) ) {
			return $lijst;
		}
		$klaar = count( array_filter( $lijst, static fn( $c ) => $c['gedaan'] ) );
		$item  = array_values( array_filter( $lijst, static fn( $c ) => $c['id'] === $punt ) )[0] ?? null;
		return ( $gedaan ? 'Afgevinkt: ' : 'Weer open: ' ) . ( $item ? $item['tekst'] : '#' . $punt ) . '. Checklist ' . $kaart->nummer . ': ' . $klaar . ' van ' . count( $lijst ) . ' klaar.';
	}

	/** @return string|\WP_Error */
	private static function concept( \WP_User $user, object $kaart, string $tekst, ?string $status ) {
		if ( '' === trim( $tekst ) ) {
			return new \WP_Error( 'mrw_ongeldig', 'Schrijf de reactie in "tekst".' );
		}
		if ( null !== $status && '' !== $status && null === self::kolomnaam( $kaart, sanitize_key( $status ) ) ) {
			return new \WP_Error( 'mrw_ongeldig', 'Die status bestaat niet op dit bord. Kies uit: ' . implode( ', ', self::kolommen( $kaart ) ) . '.' );
		}
		$res = Concepten::bewaar( $user, $kaart, $tekst, null === $status ? null : sanitize_key( $status ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$verse = KaartRepository::vind( (int) $kaart->id );
		$c     = array_values( array_filter( Concepten::voor_kaart( $verse ), static fn( $x ) => $x['id'] === $res['id'] ) )[0] ?? null;
		return ( $res['vervangen'] ? 'Je vorige concept is vervangen. ' : '' ) . 'Het concept staat klaar bij ' . $kaart->nummer
			. ( $c && $c['kolom'] ? ', daarna status ' . $c['kolom']['naam'] : '' )
			. '. De klant krijgt nog niets: het team leest het en verstuurt het in het portaal (' . Bord::url( $kaart->nummer ) . ').';
	}
}
