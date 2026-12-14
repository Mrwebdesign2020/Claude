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

	/** "vr 11 dec" (en met jaartal als het niet dit jaar is). */
	public static function datum( \DateTimeInterface|string $datum ): string {
		if ( is_string( $datum ) ) {
			$datum = new \DateTimeImmutable( $datum, wp_timezone() );
		}
		$tekst = self::DAGEN[ (int) $datum->format( 'w' ) ] . ' ' . $datum->format( 'j' ) . ' ' . self::MAANDEN[ (int) $datum->format( 'n' ) ];
		return $datum->format( 'Y' ) === wp_date( 'Y' ) ? $tekst : $tekst . ' ' . $datum->format( 'Y' );
	}
}
