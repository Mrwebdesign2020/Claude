<?php
namespace Relaunch\Mapping;

use Relaunch\Scan\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * The saved mapping: fields, attributes, categories and settings.
 * Fields the rules suggested but the user never saved are filled in from the rules on load.
 */
class Mapping {

	const OPTION  = 'relaunch_mapping';
	const VERSION = 1;

	/**
	 * Saved mapping merged with fresh suggestions for anything new in the scan.
	 */
	public static function get() {
		$report = Scanner::report();
		if ( ! $report ) {
			return null;
		}
		$suggested = Rules::suggest( $report, Targets::all(), Targets::attributes(), Targets::categories() );
		$saved     = get_option( self::OPTION );
		if ( ! is_array( $saved ) ) {
			$suggested['saved_at'] = 0;
			return $suggested;
		}
		$out = array(
			'fields'     => array(),
			'attributes' => array(),
			'categories' => array(),
			'settings'   => array_merge( $suggested['settings'], isset( $saved['settings'] ) ? $saved['settings'] : array() ),
			'saved_at'   => isset( $saved['saved_at'] ) ? $saved['saved_at'] : 0,
		);
		foreach ( $suggested['fields'] as $key => $row ) {
			$out['fields'][ $key ] = isset( $saved['fields'][ $key ] ) ? array_merge( $row, $saved['fields'][ $key ] ) : $row;
		}
		foreach ( $suggested['attributes'] as $id => $row ) {
			if ( isset( $saved['attributes'][ $id ] ) ) {
				$s             = $saved['attributes'][ $id ];
				$row['target'] = $s['target'];
				$row['values'] = array_merge( $row['values'], isset( $s['values'] ) ? $s['values'] : array() );
				$row['confidence'] = 'manual';
			}
			$out['attributes'][ $id ] = $row;
		}
		foreach ( $suggested['categories'] as $id => $target ) {
			$out['categories'][ $id ] = isset( $saved['categories'][ $id ] ) ? $saved['categories'][ $id ] : $target;
		}
		return $out;
	}

	public static function save( array $mapping ) {
		$mapping['saved_at'] = time();
		$mapping['version']  = self::VERSION;
		update_option( self::OPTION, $mapping, false );
	}

	public static function reset() {
		delete_option( self::OPTION );
	}

	/**
	 * A short fingerprint, so the trial can say when the mapping changed after it ran.
	 */
	public static function hash( array $mapping ) {
		unset( $mapping['saved_at'] );
		return substr( md5( wp_json_encode( $mapping ) ), 0, 12 );
	}

	/**
	 * Cleans a mapping that came from the browser or from an uploaded template.
	 *
	 * @param array $in      Raw mapping.
	 * @param array $current The current mapping, to know which fields, attributes and categories exist.
	 */
	public static function sanitize( array $in, array $current ) {
		$targets = Targets::all();
		$valid   = function ( $t ) use ( $targets ) {
			return '' === $t || 'skip' === $t || isset( $targets[ $t ] ) || ( 0 === strpos( $t, 'meta:' ) && preg_match( '/^meta:[A-Za-z0-9_\-]{1,190}$/', $t ) );
		};
		$out = array( 'fields' => array(), 'attributes' => array(), 'categories' => array(), 'settings' => array() );

		foreach ( $current['fields'] as $key => $row ) {
			if ( ! isset( $in['fields'][ $key ] ) || ! is_array( $in['fields'][ $key ] ) ) {
				continue;
			}
			$r         = $in['fields'][ $key ];
			$target    = sanitize_text_field( isset( $r['target'] ) ? $r['target'] : '' );
			$transform = sanitize_key( isset( $r['transform'] ) ? $r['transform'] : 'copy' );
			if ( ! $valid( $target ) || ! isset( Transforms::NAMES[ $transform ] ) ) {
				continue;
			}
			$params = array();
			$p      = isset( $r['params'] ) && is_array( $r['params'] ) ? $r['params'] : array();
			if ( 'split' === $transform ) {
				foreach ( array( 'n1', 'n2', 'n3', 'unit' ) as $slot ) {
					$t                         = sanitize_text_field( isset( $p['parts'][ $slot ] ) ? $p['parts'][ $slot ] : '' );
					$params['parts'][ $slot ] = $valid( $t ) && 'skip' !== $t ? $t : '';
				}
				$target = $params['parts']['n1'] ? $params['parts']['n1'] : $target;
			} elseif ( 'value_table' === $transform ) {
				$params['separator'] = in_array( isset( $p['separator'] ) ? $p['separator'] : '', array( ',', ';', '|', '/' ), true ) ? $p['separator'] : '';
				$params['values']    = array();
				foreach ( isset( $p['values'] ) && is_array( $p['values'] ) ? $p['values'] : array() as $old => $new ) {
					$params['values'][ sanitize_text_field( (string) $old ) ] = sanitize_text_field( (string) $new );
				}
			} elseif ( in_array( $transform, array( 'replace', 'fixed', 'pick' ), true ) ) {
				foreach ( array( 'find', 'replace', 'value', 'key' ) as $k ) {
					if ( isset( $p[ $k ] ) ) {
						$params[ $k ] = sanitize_text_field( (string) $p[ $k ] );
					}
				}
			}
			$changed = $target !== $row['target'] || $transform !== $row['transform'];
			$out['fields'][ $key ] = array(
				'target'     => $target,
				'transform'  => $transform,
				'params'     => $params,
				'confidence' => $changed ? 'manual' : $row['confidence'],
				'why'        => $changed ? 'Set by you' : $row['why'],
			);
		}

		$attr_targets = array_keys( Targets::attributes() );
		foreach ( $current['attributes'] as $id => $row ) {
			if ( ! isset( $in['attributes'][ $id ] ) ) {
				continue;
			}
			$r      = $in['attributes'][ $id ];
			$target = sanitize_text_field( isset( $r['target'] ) ? $r['target'] : '' );
			if ( ! in_array( $target, array( 'create', 'local', 'skip' ), true ) && ! in_array( substr( $target, 5 ), $attr_targets, true ) ) {
				continue;
			}
			$values = array();
			foreach ( isset( $r['values'] ) && is_array( $r['values'] ) ? $r['values'] : array() as $old => $new ) {
				$values[ sanitize_text_field( (string) $old ) ] = sanitize_text_field( (string) $new );
			}
			$out['attributes'][ $id ] = array( 'target' => $target, 'values' => $values );
		}

		foreach ( $current['categories'] as $id => $target ) {
			if ( isset( $in['categories'][ $id ] ) ) {
				$t = sanitize_text_field( (string) $in['categories'][ $id ] );
				if ( in_array( $t, array( 'create', 'skip' ), true ) || ctype_digit( $t ) ) {
					$out['categories'][ $id ] = $t;
				}
			}
		}

		$s                    = isset( $in['settings'] ) && is_array( $in['settings'] ) ? $in['settings'] : array();
		$out['settings']      = array(
			'duplicate_sku' => in_array( isset( $s['duplicate_sku'] ) ? $s['duplicate_sku'] : '', array( 'block', 'suffix' ), true ) ? $s['duplicate_sku'] : 'block',
			'existing'      => in_array( isset( $s['existing'] ) ? $s['existing'] : '', array( 'create', 'update' ), true ) ? $s['existing'] : 'create',
		);
		return $out;
	}
}
