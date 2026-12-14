<?php
/**
 * T15 — Checklist-sjablonen: vaste lijsten punten die je bij een nieuw project (of later) op de checklist zet.
 * Opgeslagen als één optie; het zijn er hooguit een paar tientallen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

defined( 'ABSPATH' ) || exit;

final class Sjablonen {

	public const OPTIE      = 'mrw_checklist_sjablonen';
	public const MAX        = 30;
	public const MAX_PUNTEN = 50;

	/** Standaardsjablonen bij de eerste keer. */
	public const STANDAARD = array(
		array(
			'naam'   => 'Nieuwe website',
			'punten' => array( 'Intakegesprek gevoerd', 'Sitemap en wireframes', 'Design goedgekeurd', 'Teksten en beeld ontvangen', 'Pagina\'s gebouwd', 'Formulieren getest', 'SEO-basis (titels, meta, redirects)', 'Snelheid en mobiel gecontroleerd', 'AVG: cookiebanner en privacyverklaring', 'Klant akkoord', 'Live gezet', 'Back-up en monitoring aan' ),
		),
		array(
			'naam'   => 'Landingspagina',
			'punten' => array( 'Doel en doelgroep helder', 'Tekst ontvangen', 'Design', 'Bouw', 'Formulier en tracking getest', 'Live' ),
		),
	);

	/** @return array<int, array{id:int, naam:string, punten:string[]}> */
	public static function alle(): array {
		$lijst = get_option( self::OPTIE, null );
		if ( ! is_array( $lijst ) ) {
			$lijst = array();
			foreach ( self::STANDAARD as $i => $s ) {
				$lijst[] = array( 'id' => $i + 1, 'naam' => $s['naam'], 'punten' => $s['punten'] );
			}
			update_option( self::OPTIE, $lijst, false );
		}
		return array_values( array_filter( $lijst, static fn( $s ) => is_array( $s ) && isset( $s['id'], $s['naam'] ) ) );
	}

	/** @return array{id:int, naam:string, punten:string[]}|null */
	public static function vind( int $id ): ?array {
		foreach ( self::alle() as $s ) {
			if ( (int) $s['id'] === $id ) {
				return $s;
			}
		}
		return null;
	}

	/**
	 * Nieuw (id 0) of bijwerken.
	 *
	 * @param array{naam?:string, punten?:mixed} $d
	 * @return array|\WP_Error De lijst sjablonen.
	 */
	public static function bewaar( int $id, array $d ) {
		$naam   = trim( sanitize_text_field( (string) ( $d['naam'] ?? '' ) ) );
		$punten = $d['punten'] ?? array();
		if ( is_string( $punten ) ) {
			$punten = explode( "\n", $punten );
		}
		$punten = array_values( array_filter( array_map( static fn( $p ) => mb_substr( trim( sanitize_text_field( (string) $p ) ), 0, 255 ), (array) $punten ), 'strlen' ) );
		$fouten = array();
		if ( '' === $naam || mb_strlen( $naam ) > 80 ) {
			$fouten['naam'] = 'Geef het sjabloon een naam van maximaal 80 tekens.';
		}
		if ( ! $punten ) {
			$fouten['punten'] = 'Zet er minstens één punt in.';
		} elseif ( count( $punten ) > self::MAX_PUNTEN ) {
			$fouten['punten'] = 'Maximaal ' . self::MAX_PUNTEN . ' punten.';
		}
		$lijst = self::alle();
		if ( ! $id && count( $lijst ) >= self::MAX ) {
			$fouten['naam'] = 'Maximaal ' . self::MAX . ' sjablonen.';
		}
		foreach ( $lijst as $s ) {
			if ( (int) $s['id'] !== $id && 0 === strcasecmp( $s['naam'], $naam ) ) {
				$fouten['naam'] = 'Er is al een sjabloon met deze naam.';
			}
		}
		if ( $fouten ) {
			return new \WP_Error( 'mrw_ongeldig', 'Controleer de gemarkeerde velden.', array( 'status' => 400, 'velden' => $fouten ) );
		}
		if ( $id ) {
			$gevonden = false;
			foreach ( $lijst as &$s ) {
				if ( (int) $s['id'] === $id ) {
					$s        = array( 'id' => $id, 'naam' => $naam, 'punten' => $punten );
					$gevonden = true;
				}
			}
			unset( $s );
			if ( ! $gevonden ) {
				return new \WP_Error( 'mrw_niet_gevonden', 'Dit sjabloon bestaat niet.', array( 'status' => 404 ) );
			}
		} else {
			$lijst[] = array( 'id' => max( array_merge( array( 0 ), array_map( static fn( $s ) => (int) $s['id'], $lijst ) ) ) + 1, 'naam' => $naam, 'punten' => $punten );
		}
		update_option( self::OPTIE, $lijst, false );
		return $lijst;
	}

	/** @return array|\WP_Error */
	public static function verwijder( int $id ) {
		$lijst = self::alle();
		$nieuw = array_values( array_filter( $lijst, static fn( $s ) => (int) $s['id'] !== $id ) );
		if ( count( $nieuw ) === count( $lijst ) ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Dit sjabloon bestaat niet.', array( 'status' => 404 ) );
		}
		update_option( self::OPTIE, $nieuw, false );
		return $nieuw;
	}
}
