<?php
/**
 * Fase 4 — leads (PLAN.md §7): weergave op het leadbord. Inkomende scans en omzetten volgen in 0.16.0.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

defined( 'ABSPATH' ) || exit;

final class Leads {

	/** Extra gegevens voor een leadkaart op het bord. @return array<string,mixed> */
	public static function bordinfo( object $r ): array {
		$velden = (array) json_decode( (string) ( $r->velden ?? '' ), true );
		$stil   = $r->gewijzigd_op ? (int) floor( ( time() - strtotime( $r->gewijzigd_op . ' UTC' ) ) / DAY_IN_SECONDS ) : 0;
		return array(
			'lead' => array(
				'bron'       => (string) ( $velden['bron'] ?? '' ),
				'bedrijf'    => (string) ( $velden['bedrijf'] ?? '' ),
				'website'    => (string) ( $velden['website'] ?? '' ),
				'score'      => isset( $velden['score'] ) && is_numeric( $velden['score'] ) ? (int) $velden['score'] : null,
				'dagen_stil' => $stil,
				'nieuw'      => $r->aangemaakt_op >= gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ),
				'waarde'     => isset( $velden['waarde'] ) && is_numeric( $velden['waarde'] ) ? (float) $velden['waarde'] : null,
			),
		);
	}

	/** @param object[] $open @param object[] $kolommen */
	public static function samenvatting( array $open, array $kolommen ): string {
		$week = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );
		$nieuw = count( array_filter( $open, static fn( $r ) => $r->aangemaakt_op >= $week ) );
		return sprintf( '%d open %s · %d nieuw deze week', count( $open ), 1 === count( $open ) ? 'lead' : 'leads', $nieuw );
	}
}
