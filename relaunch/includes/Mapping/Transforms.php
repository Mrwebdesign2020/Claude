<?php
namespace Relaunch\Mapping;

defined( 'ABSPATH' ) || exit;

/**
 * Turns one old value into new values. Pure functions, no WordPress calls, unit tested.
 *
 * apply() returns ['values' => [slot => value], 'problem' => string|null].
 * Most transforms fill the slot 'main'. "split" fills n1, n2, n3 and unit.
 */
class Transforms {

	const NAMES = array(
		'copy'           => 'Copy as is',
		'split'          => 'Split into numbers',
		'extract_number' => 'Extract number',
		'strip_html'     => 'Strip HTML',
		'value_table'    => 'Value table',
		'yesno'          => 'Yes / no',
		'date'           => 'Date',
		'replace'        => 'Find and replace',
		'fixed'          => 'Fixed value',
		'seo_vars'       => 'Yoast → Rank Math variables',
		'pick'           => 'Take one key',
	);

	const YES = array( 'yes', 'ja', 'y', 'j', '1', 'true', 'on', 'waar' );

	/**
	 * @param string $transform One of LIST.
	 * @param array  $params    Transform settings.
	 * @param mixed  $value     Old value.
	 */
	public static function apply( $transform, array $params, $value ) {
		if ( 'pick' === $transform ) {
			return self::pick( $value, (string) ( $params['key'] ?? '' ) );
		}
		if ( is_array( $value ) || is_object( $value ) ) {
			return 'copy' === $transform || 'fixed' === $transform
				? self::ok( 'fixed' === $transform ? ( $params['value'] ?? '' ) : $value )
				: self::fail( 'Structured data can only be copied as is.' );
		}
		$v = trim( (string) $value );

		switch ( $transform ) {
			case 'copy':
				return self::ok( $value );

			case 'split':
				return self::split( $v );

			case 'extract_number':
				if ( ! preg_match( '/-?\d+(?:[.,]\d+)?/', $v, $m ) ) {
					return self::fail( sprintf( 'No number in "%s".', $v ) );
				}
				return self::ok( self::number( $m[0] ) );

			case 'strip_html':
				return self::ok( trim( preg_replace( '/\s+/', ' ', html_entity_decode( strip_tags( $v ), ENT_QUOTES, 'UTF-8' ) ) ) );

			case 'value_table':
				return self::value_table( $v, $params );

			case 'yesno':
				return self::ok( in_array( strtolower( $v ), self::YES, true ) ? 1 : 0 );

			case 'date':
				$ts = self::parse_date( $v );
				return false === $ts ? self::fail( sprintf( '"%s" is not a date.', $v ) ) : self::ok( gmdate( 'Y-m-d', $ts ) );

			case 'replace':
				$find = (string) ( $params['find'] ?? '' );
				return self::ok( '' === $find ? $v : str_replace( $find, (string) ( $params['replace'] ?? '' ), $v ) );

			case 'fixed':
				return self::ok( (string) ( $params['value'] ?? '' ) );

			case 'seo_vars':
				return self::ok( self::seo_vars( $v ) );
		}
		return self::fail( sprintf( 'Unknown transform "%s".', $transform ) );
	}

	/**
	 * One value out of structured data: a PHP array (the REST API unserializes meta for us),
	 * a serialized string, or JSON. Key is a dot path: "brand", "dimensions.width", "0.name".
	 */
	public static function pick( $value, $key ) {
		if ( '' === $key ) {
			return self::fail( 'Choose which key to take.' );
		}
		$data = self::structured( $value );
		if ( null === $data ) {
			return self::fail( 'Not serialized or JSON data.' );
		}
		foreach ( explode( '.', $key ) as $part ) {
			if ( is_array( $data ) && array_key_exists( $part, $data ) ) {
				$data = $data[ $part ];
			} else {
				return self::fail( sprintf( 'No key "%s" in this value.', $key ) );
			}
		}
		if ( is_array( $data ) ) {
			// A list of plain values becomes "a, b, c"; anything deeper stays structured.
			$flat = array_filter( $data, 'is_scalar' );
			return count( $flat ) === count( $data ) ? self::ok( implode( ', ', $data ) ) : self::ok( $data );
		}
		return self::ok( is_bool( $data ) ? (int) $data : $data );
	}

	/** @return array|null */
	public static function structured( $value ) {
		if ( is_object( $value ) ) {
			$value = json_decode( json_encode( $value ), true );
		}
		if ( is_array( $value ) ) {
			return $value;
		}
		if ( ! is_string( $value ) ) {
			return null;
		}
		$v = trim( $value );
		if ( preg_match( '/^(a|O):\d+:/', $v ) ) {
			$u = @unserialize( $v, array( 'allowed_classes' => false ) ); // phpcs:ignore -- no objects, ever
			return is_array( $u ) ? $u : null;
		}
		if ( '' !== $v && ( '{' === $v[0] || '[' === $v[0] ) ) {
			$j = json_decode( $v, true );
			return is_array( $j ) ? $j : null;
		}
		return null;
	}

	/**
	 * "30x40 cm" → n1 30, n2 40, unit cm. "12 cm" → n1 12, unit cm.
	 */
	public static function split( $v ) {
		if ( ! preg_match_all( '/\d+(?:[.,]\d+)?/', $v, $m ) || ! $m[0] ) {
			return self::fail( sprintf( 'No numbers in "%s".', $v ) );
		}
		$values = array();
		foreach ( array_slice( $m[0], 0, 3 ) as $i => $n ) {
			$values[ 'n' . ( $i + 1 ) ] = self::number( $n );
		}
		if ( preg_match( '/([a-zA-Zµ]+)\.?\s*$/u', $v, $u ) ) {
			$values['unit'] = strtolower( $u[1] );
		}
		return array( 'values' => $values, 'problem' => null );
	}

	/**
	 * Translates a value, or each item of a list ("gluten, ei" with separator ",").
	 * A value missing from the table is left out and reported.
	 */
	public static function value_table( $v, array $params ) {
		$table = isset( $params['values'] ) && is_array( $params['values'] ) ? $params['values'] : array();
		$sep   = (string) ( $params['separator'] ?? '' );
		$items = '' === $sep ? array( $v ) : array_filter( array_map( 'trim', explode( $sep, $v ) ), 'strlen' );
		$norm  = array();
		foreach ( $table as $old => $new ) {
			$norm[ self::norm( $old ) ] = $new;
		}
		$out     = array();
		$missing = array();
		foreach ( $items as $item ) {
			$key = self::norm( $item );
			if ( isset( $norm[ $key ] ) && '' !== $norm[ $key ] ) {
				if ( '__skip' !== $norm[ $key ] ) {
					$out[] = $norm[ $key ];
				}
			} else {
				$missing[] = $item;
			}
		}
		$out = array_values( array_unique( $out ) );
		return array(
			'values'  => array( 'main' => '' === $sep ? ( $out ? $out[0] : '' ) : $out ),
			'problem' => $missing ? sprintf( 'No match in the value table for: %s.', implode( ', ', $missing ) ) : null,
			'missing' => $missing,
		);
	}

	public static function norm( $s ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $s ) ) : strtolower( trim( (string) $s ) );
	}

	/**
	 * Yoast uses %%title%%, Rank Math uses %title%. Common ones get their Rank Math name.
	 */
	public static function seo_vars( $v ) {
		$map = array(
			'%%title%%'            => '%title%',
			'%%sitename%%'         => '%sitename%',
			'%%sep%%'              => '%sep%',
			'%%excerpt%%'          => '%excerpt%',
			'%%page%%'             => '%page%',
			'%%primary_category%%' => '%primary_taxonomy_terms%',
			'%%category%%'         => '%categories%',
			'%%currentyear%%'      => '%currentyear%',
		);
		$v = strtr( $v, $map );
		return preg_replace( '/%%([a-z_]+)%%/', '%$1%', $v );
	}

	public static function parse_date( $v ) {
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $v, $m ) ) {
			return gmmktime( 0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] );
		}
		if ( preg_match( '#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$#', $v, $m ) ) { // Dutch order: day-month-year
			return gmmktime( 0, 0, 0, (int) $m[2], (int) $m[1], (int) $m[3] );
		}
		if ( preg_match( '/^\d{8}$/', $v ) ) { // ACF stores Ymd
			return gmmktime( 0, 0, 0, (int) substr( $v, 4, 2 ), (int) substr( $v, 6, 2 ), (int) substr( $v, 0, 4 ) );
		}
		return false;
	}

	private static function number( $s ) {
		$n = (float) str_replace( ',', '.', $s );
		return floor( $n ) === $n ? (int) $n : $n;
	}

	private static function ok( $v ) {
		return array( 'values' => array( 'main' => $v ), 'problem' => null );
	}

	private static function fail( $msg ) {
		return array( 'values' => array(), 'problem' => $msg );
	}
}
