<?php
/**
 * Tijden zoals mensen ze zeggen: "2 uur geleden", "vandaag 08:55", "gisteren", "vr 11 dec".
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

defined( 'ABSPATH' ) || exit;

final class Tijd {

	private const DAGEN   = array( 'zo', 'ma', 'di', 'wo', 'do', 'vr', 'za' );
	private const MAANDEN = array( 1 => 'jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec' );

	/** @param string|null $utc MySQL-datum in UTC. */
	public static function relatief( ?string $utc, ?int $nu = null ): string {
		if ( ! $utc ) {
			return '';
		}
		$zone = wp_timezone();
		$nu   = ( new \DateTimeImmutable( '@' . ( $nu ?? time() ) ) )->setTimezone( $zone );
		$dan  = ( new \DateTimeImmutable( $utc, new \DateTimeZone( 'UTC' ) ) )->setTimezone( $zone );
		$sec  = $nu->getTimestamp() - $dan->getTimestamp();

		if ( $sec < 60 ) {
			return 'zojuist';
		}
		if ( $sec < HOUR_IN_SECONDS ) {
			$m = intdiv( $sec, 60 );
			return $m . ( 1 === $m ? ' minuut' : ' minuten' ) . ' geleden';
		}
		if ( $sec < 6 * HOUR_IN_SECONDS ) {
			return intdiv( $sec, HOUR_IN_SECONDS ) . ' uur geleden';
		}
		$dagen = (int) $nu->setTime( 0, 0 )->diff( $dan->setTime( 0, 0 ) )->days;
		if ( 0 === $dagen ) {
			return 'vandaag ' . $dan->format( 'H:i' );
		}
		if ( 1 === $dagen ) {
			return 'gisteren';
		}
		return self::datum( $dan );
	}

	/** Kort, voor tabellen: "nu", "9 min", "2 u", "gisteren", "5 d". @param string|null $utc MySQL-datum in UTC. */
	public static function kort( ?string $utc, ?int $nu = null ): string {
		if ( ! $utc ) {
			return '';
		}
		$zone = wp_timezone();
		$nu   = ( new \DateTimeImmutable( '@' . ( $nu ?? time() ) ) )->setTimezone( $zone );
		$dan  = ( new \DateTimeImmutable( $utc, new \DateTimeZone( 'UTC' ) ) )->setTimezone( $zone );
		$sec  = max( 0, $nu->getTimestamp() - $dan->getTimestamp() );
		if ( $sec < 60 ) {
			return 'nu';
		}
		if ( $sec < HOUR_IN_SECONDS ) {
			return intdiv( $sec, 60 ) . ' min';
		}
		$dagen = (int) $nu->setTime( 0, 0 )->diff( $dan->setTime( 0, 0 ) )->days;
		if ( 0 === $dagen ) {
			return intdiv( $sec, HOUR_IN_SECONDS ) . ' u';
		}
		return 1 === $dagen ? 'gisteren' : $dagen . ' d';
	}

	/** "vr 11 dec" (en met jaartal als het niet dit jaar is). */
	public static function datum( \DateTimeInterface|string $datum ): string {
		if ( is_string( $datum ) ) {
			$datum = new \DateTimeImmutable( $datum, wp_timezone() );
		}
		$tekst = self::DAGEN[ (int) $datum->format( 'w' ) ] . ' ' . $datum->format( 'j' ) . ' ' . self::MAANDEN[ (int) $datum->format( 'n' ) ];
		return $datum->format( 'Y' ) === wp_date( 'Y' ) ? $tekst : $tekst . ' ' . $datum->format( 'Y' );
	}

	private const DAGEN_LANG = array( 'Zondag', 'Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag' );
	private const MAANDEN_LANG = array( 1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' );

	/** "maandag 14 december" (lokale datum, Y-m-d). */
	public static function lang( string $datum ): string {
		$d = new \DateTimeImmutable( $datum, wp_timezone() );
		return mb_strtolower( self::DAGEN_LANG[ (int) $d->format( 'w' ) ] ) . ' ' . $d->format( 'j' ) . ' ' . self::MAANDEN_LANG[ (int) $d->format( 'n' ) ];
	}

	public static function lokaal( string $utc ): \DateTimeImmutable {
		return ( new \DateTimeImmutable( $utc, new \DateTimeZone( 'UTC' ) ) )->setTimezone( wp_timezone() );
	}

	/** "09:41" */
	public static function uur( string $utc ): string {
		return self::lokaal( $utc )->format( 'H:i' );
	}

	/** "za 09:41" */
	public static function dag_uur( string $utc ): string {
		$d = self::lokaal( $utc );
		return self::DAGEN[ (int) $d->format( 'w' ) ] . ' ' . $d->format( 'H:i' );
	}

	/** Kopje boven een dag in het gesprek: "Vandaag", "Gisteren", "Zaterdag 12 december". */
	public static function dag_kop( string $utc, ?int $nu = null ): string {
		$d     = self::lokaal( $utc );
		$vandaag = ( new \DateTimeImmutable( '@' . ( $nu ?? time() ) ) )->setTimezone( wp_timezone() )->setTime( 0, 0 );
		$dagen = (int) $vandaag->diff( $d->setTime( 0, 0 ) )->format( '%r%a' );
		if ( 0 === $dagen ) {
			return 'Vandaag';
		}
		if ( -1 === $dagen ) {
			return 'Gisteren';
		}
		$tekst = self::DAGEN_LANG[ (int) $d->format( 'w' ) ] . ' ' . $d->format( 'j' ) . ' ' . self::MAANDEN_LANG[ (int) $d->format( 'n' ) ];
		return $d->format( 'Y' ) === $vandaag->format( 'Y' ) ? $tekst : $tekst . ' ' . $d->format( 'Y' );
	}

	public static function dag_sleutel( string $utc ): string {
		return self::lokaal( $utc )->format( 'Y-m-d' );
	}
}
