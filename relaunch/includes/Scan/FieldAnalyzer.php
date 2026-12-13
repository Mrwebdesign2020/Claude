<?php
namespace Relaunch\Scan;

defined( 'ABSPATH' ) || exit;

/**
 * Collects every custom field found on the old products and works out, per field:
 * fill rate, up to 5 sample values, the detected type and the plugin it probably comes from.
 *
 * Pure PHP, no WordPress calls, so it can be unit tested on its own.
 */
class FieldAnalyzer {

	const SAMPLES = 5;

	/** Known prefixes → plugin. First match wins, so put longer prefixes first. */
	const SOURCES = array(
		'_yoast_wpseo_'          => 'Yoast SEO',
		'rank_math_'             => 'Rank Math',
		'_aioseo_'               => 'All in One SEO',
		'_seopress_'             => 'SEOPress',
		'_wc_gpf_'               => 'Product Feed',
		'_woosea_'               => 'Product Feed (AdTribes)',
		'_wpml_'                 => 'WPML',
		'wpml_'                  => 'WPML',
		'_elementor_'            => 'Elementor',
		'_et_pb_'                => 'Divi',
		'_wcfm_'                 => 'WCFM',
		'_alg_ean'               => 'EAN for WooCommerce',
		'_wpm_gtin'              => 'Product GTIN',
		'hwp_product_gtin'       => 'Product GTIN',
		'_ean'                   => 'EAN field',
		'_gtin'                  => 'EAN field',
		'_wcpa_'                 => 'Product Add-ons',
		'_product_addons'        => 'Product Add-ons',
		'_wc_review_count'       => 'WooCommerce',
		'_wp_'                   => 'WordPress',
	);

	const TYPE_LABELS = array(
		'number'     => 'Number',
		'unit'       => 'Number with unit',
		'list'       => 'Text list',
		'text'       => 'Text',
		'html'       => 'HTML',
		'date'       => 'Date',
		'url'        => 'URL',
		'yesno'      => 'Yes / no',
		'id'         => 'ID → product',
		'serialized' => 'Serialized data',
		'json'       => 'JSON data',
	);

	/** @var array key => [filled, samples[], votes[type=>n], numbers[]] */
	private $fields = array();
	private $products = 0;

	/**
	 * Restores state saved between scan steps.
	 */
	public static function from_state( array $state ) {
		$a           = new self();
		$a->fields   = isset( $state['fields'] ) ? $state['fields'] : array();
		$a->products = isset( $state['products'] ) ? (int) $state['products'] : 0;
		return $a;
	}

	public function state() {
		return array( 'fields' => $this->fields, 'products' => $this->products );
	}

	/**
	 * @param array $meta_data WooCommerce REST meta_data: list of {key, value}.
	 */
	public function add_product( array $meta_data ) {
		$this->products++;
		$seen = array();
		foreach ( $meta_data as $m ) {
			if ( ! isset( $m['key'] ) || isset( $seen[ $m['key'] ] ) ) {
				continue;
			}
			$seen[ $m['key'] ] = true;
			$this->add_value( (string) $m['key'], isset( $m['value'] ) ? $m['value'] : null );
		}
	}

	private function add_value( $key, $value ) {
		if ( ! isset( $this->fields[ $key ] ) ) {
			$this->fields[ $key ] = array( 'filled' => 0, 'samples' => array(), 'votes' => array(), 'ints' => array() );
		}
		$f = &$this->fields[ $key ];
		if ( null === $value || '' === $value || array() === $value ) {
			return;
		}
		$f['filled']++;
		$type = self::detect_type( $value );
		$f['votes'][ $type ] = ( isset( $f['votes'][ $type ] ) ? $f['votes'][ $type ] : 0 ) + 1;

		$sample = is_scalar( $value ) ? (string) $value : wp_json_encode_fallback( $value );
		if ( count( $f['samples'] ) < self::SAMPLES && ! in_array( $sample, $f['samples'], true ) ) {
			$f['samples'][] = $sample;
		}
		if ( 'number' === $type && ctype_digit( (string) $value ) && count( $f['ints'] ) < 200 ) {
			$f['ints'][] = (int) $value;
		}
	}

	/**
	 * @param mixed $value
	 */
	public static function detect_type( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return 'serialized'; // The REST API hands serialized PHP arrays over already unserialized.
		}
		$v = trim( (string) $value );
		if ( preg_match( '/^(a|O|s|i|b|d):\d*[:;]/', $v ) && false !== @unserialize( $v ) ) { // phpcs:ignore
			return 'serialized';
		}
		if ( ( '{' === substr( $v, 0, 1 ) || '[' === substr( $v, 0, 1 ) ) && null !== json_decode( $v ) ) {
			return 'json';
		}
		if ( preg_match( '/^(yes|no|ja|nee|true|false|on|off)$/i', $v ) ) {
			return 'yesno';
		}
		if ( preg_match( '#^https?://\S+$#i', $v ) ) {
			return 'url';
		}
		if ( preg_match( '/<[a-z][a-z0-9]*[\s>\/]/i', $v ) ) {
			return 'html';
		}
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}(:\d{2})?)?$/', $v ) || preg_match( '#^\d{1,2}[-/.]\d{1,2}[-/.]\d{4}$#', $v ) ) {
			return 'date';
		}
		if ( preg_match( '/^-?\d+([.,]\d+)?$/', $v ) ) {
			return 'number';
		}
		if ( preg_match( '/^\d+([.,]\d+)?(\s*[x×]\s*\d+([.,]\d+)?)*\s*(mm|cm|m|g|gr|gram|kg|ml|cl|l|st|stuks|dag|dagen|days?|uur|hours?|min)\.?$/iu', $v ) ) {
			return 'unit';
		}
		if ( false !== strpos( $v, ',' ) && strlen( $v ) <= 120 ) {
			$parts = array_map( 'trim', explode( ',', $v ) );
			$short = array_filter( $parts, function ( $p ) {
				return '' !== $p && strlen( $p ) <= 25 && ! preg_match( '/[.!?]$/', $p );
			} );
			if ( count( $parts ) >= 2 && count( $short ) === count( $parts ) ) {
				return 'list';
			}
		}
		return 'text';
	}

	public static function source_for( $key ) {
		foreach ( self::SOURCES as $prefix => $source ) {
			if ( 0 === strpos( $key, $prefix ) ) {
				return $source;
			}
		}
		return '';
	}

	/**
	 * Builds the final list, most-filled first.
	 *
	 * @param int[] $product_ids IDs of all old products, to recognise fields that point to products.
	 * @return array[] key, filled, fill_rate, samples, type, type_label, source
	 */
	public function report( array $product_ids = array() ) {
		$ids  = array_flip( $product_ids );
		$acf  = array();
		$skip = array();
		// ACF stores "_field" => "field_abc123" next to "field" => value.
		foreach ( $this->fields as $key => $f ) {
			if ( '_' === $key[0] && isset( $this->fields[ substr( $key, 1 ) ] ) && $f['samples'] && 0 === strpos( $f['samples'][0], 'field_' ) ) {
				$acf[ substr( $key, 1 ) ] = true;
				$skip[ $key ]             = true;
			}
		}

		$out = array();
		foreach ( $this->fields as $key => $f ) {
			if ( isset( $skip[ $key ] ) || 0 === $f['filled'] ) {
				continue;
			}
			arsort( $f['votes'] );
			$type = (string) key( $f['votes'] );
			// A list field where some products have just one item ("za" next to "za, zo") is still a list.
			if ( 'text' === $type && isset( $f['votes']['list'] ) ) {
				$single_words = array_filter( $f['samples'], function ( $s ) {
					return false === strpos( $s, ',' ) && strlen( $s ) <= 25 && ! preg_match( '/\s.*\s/', $s );
				} );
				$non_list = array_filter( $f['samples'], function ( $s ) {
					return false === strpos( $s, ',' );
				} );
				if ( count( $single_words ) === count( $non_list ) ) {
					$type = 'list';
				}
			}
			if ( 'number' === $type && $f['ints'] && $ids ) {
				$hits = count( array_filter( $f['ints'], function ( $i ) use ( $ids ) {
					return isset( $ids[ $i ] );
				} ) );
				if ( $hits / count( $f['ints'] ) >= 0.8 ) {
					$type = 'id';
				}
			}
			$source = isset( $acf[ $key ] ) ? 'ACF' : self::source_for( $key );
			$out[]  = array(
				'key'        => $key,
				'filled'     => $f['filled'],
				'fill_rate'  => $this->products ? (int) round( 100 * $f['filled'] / $this->products ) : 0,
				'samples'    => $f['samples'],
				'type'       => $type,
				'type_label' => self::TYPE_LABELS[ $type ],
				'source'     => $source,
			);
		}
		usort( $out, function ( $a, $b ) {
			return $b['filled'] - $a['filled'] ?: strcmp( $a['key'], $b['key'] );
		} );
		return $out;
	}
}

/**
 * json_encode that works without WordPress loaded (unit tests).
 */
function wp_json_encode_fallback( $value ) {
	$json = function_exists( 'wp_json_encode' ) ? wp_json_encode( $value ) : json_encode( $value );
	return strlen( $json ) > 120 ? substr( $json, 0, 117 ) . '…' : $json;
}
