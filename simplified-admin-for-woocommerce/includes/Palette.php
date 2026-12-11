<?php
/**
 * Colour maths for admin branding: derived shades and WCAG contrast.
 *
 * Keep in sync with src/lib/palette.ts, which runs the same maths in the browser
 * for the live preview. Both are covered by tests with the same expectations.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin;

/**
 * Pure functions, no WordPress calls, so they can be unit tested on their own.
 */
final class Palette {

	public const DEFAULT_PRIMARY = '#2271B1';
	public const DEFAULT_SIDEBAR = '#1D2327';

	/**
	 * WordPress default admin tokens (from the Figma "WordPress default" mode).
	 */
	private const WP_DEFAULTS = array(
		'brand'        => '#2271B1',
		'brand-dark'   => '#135E96',
		'brand-50'     => '#F0F6FC',
		'brand-100'    => '#C5D9ED',
		'on-brand'     => '#FFFFFF',
		'sidebar'      => '#1D2327',
		'sidebar-sub'  => '#2C3338',
		'sidebar-text' => '#C3C4C7',
	);

	private const WHITE     = '#FFFFFF';
	private const BLACK     = '#000000';
	private const INK       = '#1D2327';
	private const MENU_TEXT = '#C3C4C7';

	/**
	 * Normalises a hex colour to #RRGGBB in upper case.
	 *
	 * @param string $hex "#abc", "abc", "#aabbcc" or "aabbcc".
	 * @return string|null Null when the value is not a hex colour.
	 */
	public static function normalize( string $hex ): ?string {
		$hex = ltrim( trim( $hex ), '#' );
		if ( preg_match( '/^[0-9a-fA-F]{3}$/', $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
			return null;
		}
		return '#' . strtoupper( $hex );
	}

	/**
	 * Converts a hex colour to RGB channels 0–255.
	 *
	 * @param string $hex Hex colour.
	 * @return int[] [r, g, b]
	 */
	public static function rgb( string $hex ): array {
		$hex = self::normalize( $hex ) ?? self::BLACK;
		return array(
			(int) hexdec( substr( $hex, 1, 2 ) ),
			(int) hexdec( substr( $hex, 3, 2 ) ),
			(int) hexdec( substr( $hex, 5, 2 ) ),
		);
	}

	/**
	 * Converts RGB channels to a hex colour.
	 *
	 * @param float[] $rgb [r, g, b], 0–255.
	 */
	public static function hex( array $rgb ): string {
		$out = '#';
		foreach ( $rgb as $channel ) {
			$out .= str_pad( strtoupper( dechex( (int) max( 0, min( 255, round( $channel ) ) ) ) ), 2, '0', STR_PAD_LEFT );
		}
		return $out;
	}

	/**
	 * Mixes colour $a towards colour $b.
	 *
	 * @param string $a      Start colour.
	 * @param string $b      Target colour.
	 * @param float  $amount 0 keeps $a, 1 returns $b.
	 */
	public static function mix( string $a, string $b, float $amount ): string {
		$from = self::rgb( $a );
		$to   = self::rgb( $b );
		$out  = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$out[] = $from[ $i ] + ( $to[ $i ] - $from[ $i ] ) * $amount;
		}
		return self::hex( $out );
	}

	/**
	 * WCAG 2 relative luminance.
	 *
	 * @param string $hex Hex colour.
	 */
	public static function luminance( string $hex ): float {
		$lum = array();
		foreach ( self::rgb( $hex ) as $channel ) {
			$c     = $channel / 255;
			$lum[] = $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
		}
		return 0.2126 * $lum[0] + 0.7152 * $lum[1] + 0.0722 * $lum[2];
	}

	/**
	 * WCAG 2 contrast ratio between two colours, 1–21.
	 *
	 * @param string $a First colour.
	 * @param string $b Second colour.
	 */
	public static function contrast( string $a, string $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Darkens a colour step by step until white text on it reaches $ratio.
	 *
	 * @param string $hex   Colour to fix.
	 * @param float  $ratio Target contrast with white, 4.5 for WCAG AA text.
	 * @return string The colour itself when it already passes.
	 */
	public static function accessible( string $hex, float $ratio = 4.5 ): string {
		$color = self::normalize( $hex ) ?? self::DEFAULT_PRIMARY;
		$step  = 0;
		while ( self::contrast( $color, self::WHITE ) < $ratio && $step < 20 ) {
			$color = self::mix( $color, self::BLACK, 0.06 );
			++$step;
		}
		return $color;
	}

	/**
	 * Builds the full set of admin tokens from the two chosen colours.
	 *
	 * @param string $primary Primary colour: buttons, links, active menu item.
	 * @param string $sidebar Menu background.
	 * @return array<string, string> Token name => hex colour.
	 */
	public static function tokens( string $primary, string $sidebar ): array {
		$primary = self::normalize( $primary ) ?? self::DEFAULT_PRIMARY;
		$sidebar = self::normalize( $sidebar ) ?? self::DEFAULT_SIDEBAR;

		$tokens = self::WP_DEFAULTS;

		if ( self::DEFAULT_PRIMARY !== $primary ) {
			$tokens['brand']      = $primary;
			$tokens['brand-dark'] = self::mix( $primary, self::BLACK, 0.2 );
			$tokens['brand-50']   = self::mix( $primary, self::WHITE, 0.925 );
			$tokens['brand-100']  = self::mix( $primary, self::WHITE, 0.8 );
			$tokens['on-brand']   = self::contrast( $primary, self::WHITE ) >= 4.5 ? self::WHITE : self::INK;
		}

		if ( self::DEFAULT_SIDEBAR !== $sidebar ) {
			$tokens['sidebar']      = $sidebar;
			$tokens['sidebar-sub']  = self::luminance( $sidebar ) > 0.03
				? self::mix( $sidebar, self::BLACK, 0.25 )
				: self::mix( $sidebar, self::WHITE, 0.08 );
			$tokens['sidebar-text'] = self::menu_text( $sidebar );
		}

		return $tokens;
	}

	/**
	 * Picks a readable menu text colour for a menu background.
	 *
	 * @param string $sidebar Menu background.
	 */
	public static function menu_text( string $sidebar ): string {
		foreach ( array( self::MENU_TEXT, self::WHITE, self::INK ) as $candidate ) {
			if ( self::contrast( $sidebar, $candidate ) >= 4.5 ) {
				return $candidate;
			}
		}
		return self::contrast( $sidebar, self::WHITE ) >= self::contrast( $sidebar, self::INK ) ? self::WHITE : self::INK;
	}
}
