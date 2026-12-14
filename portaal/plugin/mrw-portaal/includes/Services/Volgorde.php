<?php
/**
 * Fractionele volgorde: slepen werkt maar één rij bij (PLAN.md §5).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

defined( 'ABSPATH' ) || exit;

final class Volgorde {

	public const STAP = 1024.0;

	/** Positie tussen twee buren. null = geen buur aan die kant. */
	public static function tussen( ?float $voor, ?float $na ): float {
		if ( null === $voor && null === $na ) {
			return self::STAP;
		}
		if ( null === $voor ) {
			return $na - self::STAP;
		}
		if ( null === $na ) {
			return $voor + self::STAP;
		}
		return ( $voor + $na ) / 2;
	}

	/** Zijn de buren zo dicht bij elkaar dat de kolom opnieuw genummerd moet worden? */
	public static function moet_hernummeren( ?float $voor, ?float $na ): bool {
		return null !== $voor && null !== $na && abs( $na - $voor ) < 1e-6;
	}
}
