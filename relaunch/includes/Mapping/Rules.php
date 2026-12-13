<?php
namespace Relaunch\Mapping;

defined( 'ABSPATH' ) || exit;

/**
 * Fixed rules that suggest a mapping from the scan report. No AI: same names, known plugin
 * fields, a small Dutch–English word list, and the detected field type.
 *
 * Pure PHP. Targets, attributes and categories of the new store are passed in, so it can be unit tested.
 */
class Rules {

	/** Old word (Dutch or English) → words to look for on the new store. */
	const WORDS = array(
		'afmeting'      => array( 'width', 'height', 'dimensions' ),
		'afmetingen'    => array( 'width', 'height', 'dimensions' ),
		'dimensions'    => array( 'width', 'height', 'dimensions' ),
		'allergenen'    => array( 'allergens', 'allergen' ),
		'allergie'      => array( 'allergens', 'allergen' ),
		'houdbaarheid'  => array( 'shelf', 'life', 'shelf_life' ),
		'houdbaar'      => array( 'shelf', 'life' ),
		'seizoen'       => array( 'seasonal', 'season' ),
		'seizoensproduct' => array( 'seasonal', 'season' ),
		'verkrijgbaar'  => array( 'available' ),
		'beschikbaar'   => array( 'available' ),
		'vanaf'         => array( 'from' ),
		'bezorgdag'     => array( 'delivery', 'days' ),
		'bezorgdagen'   => array( 'delivery', 'days' ),
		'levertijd'     => array( 'delivery', 'time' ),
		'gewicht'       => array( 'weight' ),
		'kleur'         => array( 'color', 'colour' ),
		'formaat'       => array( 'size', 'format' ),
		'maat'          => array( 'size' ),
		'merk'          => array( 'brand' ),
		'ingredienten'  => array( 'ingredients' ),
		'video'         => array( 'video' ),
		'ean'           => array( 'gtin', 'ean', 'global_unique_id' ),
		'gtin'          => array( 'gtin', 'ean', 'global_unique_id' ),
		'barcode'       => array( 'gtin', 'ean', 'global_unique_id' ),
		'breedte'       => array( 'width' ),
		'hoogte'        => array( 'height' ),
		'lengte'        => array( 'length' ),
	);

	/** Values: Dutch → English, for value tables. */
	const VALUES = array(
		'rood' => 'red', 'groen' => 'green', 'wit' => 'white', 'bruin' => 'brown', 'zwart' => 'black', 'blauw' => 'blue',
		'geel' => 'yellow', 'oranje' => 'orange', 'roze' => 'pink', 'paars' => 'purple', 'grijs' => 'grey',
		'ei' => 'egg', 'eieren' => 'egg', 'melk' => 'milk', 'noten' => 'nuts', 'pinda' => 'peanuts', 'sesam' => 'sesame', 'soja' => 'soy',
		'ma' => 'monday', 'di' => 'tuesday', 'wo' => 'wednesday', 'do' => 'thursday', 'vr' => 'friday', 'za' => 'saturday', 'zo' => 'sunday',
		'klein' => 'small', 'middel' => 'medium', 'groot' => 'large', 'ja' => 'yes', 'nee' => 'no',
	);

	const NOISE = array( 'old', 'oud', 'product', 'products', 'wc', 'woo', 'custom', 'field', 'meta', 'cm', 'acf', 'in', 'van', 'de', 'het' );

	/** Old fields from plugins → [new field id, transform]. Used when that target exists. */
	const KNOWN = array(
		'_yoast_wpseo_title'    => array( array( 'meta:rank_math_title', 'seo_vars' ), array( 'meta:_yoast_wpseo_title', 'copy' ) ),
		'_yoast_wpseo_metadesc' => array( array( 'meta:rank_math_description', 'seo_vars' ), array( 'meta:_yoast_wpseo_metadesc', 'copy' ) ),
		'_yoast_wpseo_focuskw'  => array( array( 'meta:rank_math_focus_keyword', 'copy' ), array( 'meta:_yoast_wpseo_focuskw', 'copy' ) ),
		'rank_math_title'       => array( array( 'meta:rank_math_title', 'copy' ), array( 'meta:_yoast_wpseo_title', 'copy' ) ),
		'rank_math_description' => array( array( 'meta:rank_math_description', 'copy' ), array( 'meta:_yoast_wpseo_metadesc', 'copy' ) ),
	);

	/**
	 * @param array $report     Scan report.
	 * @param array $targets    Targets::all().
	 * @param array $attributes Targets::attributes().
	 * @param array $categories Targets::categories().
	 */
	public static function suggest( array $report, array $targets, array $attributes, array $categories ) {
		$fields = array();
		foreach ( $report['fields'] as $f ) {
			$fields[ $f['key'] ] = self::suggest_field( $f, $targets );
		}
		return array(
			'fields'     => $fields,
			'attributes' => self::suggest_attributes( $report, $attributes ),
			'categories' => self::suggest_categories( isset( $report['category_list'] ) ? $report['category_list'] : array(), $categories ),
			'settings'   => array( 'duplicate_sku' => 'block', 'existing' => 'create' ),
		);
	}

	public static function suggest_field( array $f, array $targets ) {
		$key  = $f['key'];
		$row  = array( 'target' => '', 'transform' => 'copy', 'params' => array(), 'confidence' => 'choose', 'why' => '' );

		// 1. Known plugin fields.
		if ( isset( self::KNOWN[ $key ] ) ) {
			foreach ( self::KNOWN[ $key ] as list( $target, $transform ) ) {
				if ( isset( $targets[ $target ] ) ) {
					return array_merge( $row, array( 'target' => $target, 'transform' => $transform, 'confidence' => 'high', 'why' => 'Known plugin field' ) );
				}
			}
		}
		// 2. Same name on the new store.
		foreach ( $targets as $id => $t ) {
			if ( isset( $t['name'] ) && $t['name'] === $key && 'attribute' !== $t['type'] ) {
				return array_merge( $row, array( 'target' => $id, 'confidence' => 'high', 'why' => 'Same field name' ) ) + self::transform_for( $f, $t, $row );
			}
		}
		// 3. Structured data with a key named like a new field: take that key.
		if ( in_array( $f['type'], array( 'serialized', 'json' ), true ) ) {
			foreach ( self::sample_keys( $f['samples'] ) as $k ) {
				$kt = self::tokens( $k );
				foreach ( $targets as $id => $t ) {
					if ( 'attribute' === $t['type'] || ! $kt ) {
						continue;
					}
					$tw  = array_merge( self::tokens( $t['name'] ?? '' ), self::tokens( $t['label'] ) );
					$all = true;
					foreach ( $kt as $w ) { // every word of the key, or its translation, is in the field's name
						$all = $all && array_intersect( array_merge( array( $w ), self::WORDS[ $w ] ?? array() ), $tw );
					}
					if ( $all ) {
						return array_merge( $row, array( 'target' => $id, 'transform' => 'pick', 'params' => array( 'key' => $k ), 'confidence' => 'medium', 'why' => sprintf( 'Key "%s" inside the stored data', $k ) ) );
					}
				}
			}
		}
		// 4. Data from a feed or SEO plugin that isn't on the new store: skip.
		if ( 'serialized' === $f['type'] && $f['source'] ) {
			return array_merge( $row, array( 'target' => 'skip', 'confidence' => 'medium', 'why' => $f['source'] . ' data, plugin not on the new store' ) );
		}
		// 5. Similar name, through the word list.
		$words = self::words( $key );
		if ( ! $words ) {
			return $row;
		}
		$scores = array();
		foreach ( $targets as $id => $t ) {
			if ( 'attribute' === $t['type'] ) {
				continue;
			}
			$tw = array_merge( self::tokens( isset( $t['name'] ) ? $t['name'] : '' ), self::tokens( $t['label'] ), array( substr( $id, strpos( $id, ':' ) + 1 ) ) );
			$hit = count( array_intersect( $words, $tw ) );
			if ( $hit ) {
				$scores[ $id ] = $hit + ( 0 === strpos( $id, 'acf:' ) ? 0.5 : 0 ); // a field built for the redesign beats a generic one
			}
		}
		if ( ! $scores ) {
			return $row;
		}
		arsort( $scores );

		// "30x40 cm" with a width and a height on the new store: split.
		if ( 'unit' === $f['type'] && self::has_two_numbers( $f['samples'] ) ) {
			$width  = self::best_with( $scores, $targets, 'width' );
			$height = self::best_with( $scores, $targets, 'height' );
			if ( $width && $height ) {
				return array_merge( $row, array(
					'target'     => $width,
					'transform'  => 'split',
					'params'     => array( 'parts' => array( 'n1' => $width, 'n2' => $height, 'n3' => '', 'unit' => '' ) ),
					'confidence' => 'high',
					'why'        => 'Two numbers, and width and height exist',
				) );
			}
		}
		$best = (string) key( $scores );
		$t    = $targets[ $best ];
		$row  = array_merge( $row, array( 'target' => $best, 'confidence' => 'medium', 'why' => 'Similar name' ) );
		return array_merge( $row, self::transform_for( $f, $t, $row ) );
	}

	/**
	 * Picks the transform from the old type and the target type.
	 */
	private static function transform_for( array $f, array $t, array $row ) {
		$type = $t['type'];
		if ( in_array( $type, array( 'number', 'range' ), true ) && in_array( $f['type'], array( 'unit', 'text' ), true ) ) {
			return array( 'transform' => 'extract_number', 'params' => array() );
		}
		if ( in_array( $type, array( 'checkbox', 'select', 'radio', 'button_group' ), true ) && ! empty( $t['choices'] ) ) {
			$sep = 'list' === $f['type'] ? ',' : '';
			return array( 'transform' => 'value_table', 'params' => array( 'separator' => $sep, 'values' => self::match_values( self::sample_items( $f['samples'], $sep ), $t['choices'] ) ) );
		}
		if ( 'true_false' === $type && 'yesno' === $f['type'] ) {
			return array( 'transform' => 'yesno', 'params' => array() );
		}
		if ( 'date_picker' === $type && 'date' === $f['type'] ) {
			return array( 'transform' => 'date', 'params' => array() );
		}
		if ( 'html' === $f['type'] && in_array( $type, array( 'text', 'textarea', 'number' ), true ) ) {
			return array( 'transform' => 'strip_html', 'params' => array() );
		}
		return array( 'transform' => $row['transform'], 'params' => $row['params'] );
	}

	/**
	 * Old values → choice keys of the new field. Unknown values stay '' (no match).
	 */
	public static function match_values( array $old_values, array $choices ) {
		$out = array();
		foreach ( $old_values as $v ) {
			$out[ $v ] = self::match_one( $v, $choices );
		}
		return $out;
	}

	public static function match_one( $v, array $choices ) {
		$n  = Transforms::norm( $v );
		$tr = isset( self::VALUES[ $n ] ) ? self::VALUES[ $n ] : null;
		foreach ( $choices as $key => $label ) {
			$k = Transforms::norm( $key );
			$l = Transforms::norm( $label );
			if ( $n === $k || $n === $l ) {
				return (string) $key;
			}
			if ( $tr && ( $tr === $k || $tr === $l || 0 === strpos( $tr, $k ) || 0 === strpos( $l, $tr ) ) ) {
				return (string) $key;
			}
		}
		return '';
	}

	public static function suggest_attributes( array $report, array $attributes ) {
		$out = array();
		$old = array();
		foreach ( isset( $report['global_attributes'] ) ? $report['global_attributes'] : array() as $a ) {
			$values = array();
			foreach ( $a['terms'] as $term ) {
				$values[ $term['name'] ] = isset( $a['usage'][ $term['name'] ] ) ? $a['usage'][ $term['name'] ] : $term['count'];
			}
			$old[ 'global:' . $a['slug'] ] = array( $a['name'], $values );
		}
		foreach ( isset( $report['local_attributes'] ) ? $report['local_attributes'] : array() as $a ) {
			$old[ 'local:' . $a['name'] ] = array( $a['name'], $a['values'] );
		}

		foreach ( $old as $id => list( $name, $values ) ) {
			$target = '';
			$words  = array_merge( self::words( $name ), array( Transforms::norm( $name ) ) );
			foreach ( $attributes as $tax => $a ) {
				$tw = array_merge( self::tokens( $a['label'] ), self::tokens( substr( $tax, 3 ) ) );
				if ( array_intersect( $words, $tw ) ) {
					$target = "attr:$tax";
					break;
				}
			}
			$map = array();
			foreach ( $values as $value => $count ) {
				$map[ $value ] = $target ? self::match_one( $value, $attributes[ substr( $target, 5 ) ]['terms'] ) : '__create';
			}
			$out[ $id ] = array(
				'name'       => $name,
				'target'     => $target ? $target : ( 0 === strpos( $id, 'global:' ) ? 'create' : 'local' ),
				'values'     => $map,
				'counts'     => $values,
				'confidence' => $target ? 'medium' : 'low',
			);
		}
		return $out;
	}

	public static function suggest_categories( array $old, array $new ) {
		$by_name = array();
		foreach ( $new as $id => $path ) {
			$parts                                         = explode( ' › ', $path );
			$by_name[ Transforms::norm( end( $parts ) ) ] = $id;
		}
		$out = array();
		foreach ( $old as $c ) {
			$n = Transforms::norm( $c['name'] );
			if ( isset( $by_name[ $n ] ) ) {
				$out[ $c['id'] ] = (string) $by_name[ $n ];
			} elseif ( preg_match( '/\b(sale|actie|uitverkoop|outlet)\b|\b20\d\d\b/i', $c['name'] ) ) {
				$out[ $c['id'] ] = 'skip';
			} else {
				$out[ $c['id'] ] = 'create';
			}
		}
		return $out;
	}

	// ---------- word helpers ----------

	public static function tokens( $s ) {
		$s = strtolower( preg_replace( '/([a-z])([A-Z])/', '$1 $2', (string) $s ) );
		$s = preg_replace( '/\(.*?\)/', ' ', $s );
		return array_values( array_filter( preg_split( '/[^a-z0-9]+/', $s ), function ( $w ) {
			return '' !== $w && ! in_array( $w, self::NOISE, true );
		} ) );
	}

	/**
	 * Tokens of an old field name plus their translations.
	 */
	public static function words( $key ) {
		$out = array();
		foreach ( self::tokens( $key ) as $w ) {
			$out[] = $w;
			if ( isset( self::WORDS[ $w ] ) ) {
				$out = array_merge( $out, self::WORDS[ $w ] );
			}
		}
		return array_values( array_unique( $out ) );
	}

	private static function best_with( array $scores, array $targets, $word ) {
		foreach ( array_keys( $scores ) as $id ) {
			$t = $targets[ $id ];
			if ( in_array( $word, array_merge( self::tokens( isset( $t['name'] ) ? $t['name'] : '' ), self::tokens( $t['label'] ) ), true ) ) {
				return $id;
			}
		}
		return null;
	}

	private static function has_two_numbers( array $samples ) {
		foreach ( $samples as $s ) {
			if ( preg_match( '/\d\s*[x×]\s*\d/u', $s ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Keys seen in serialized or JSON samples ("brand", "dimensions.width" shows as "dimensions",
	 * "width"). Works on the scan's shortened samples too, so it reads keys with a pattern.
	 */
	public static function sample_keys( array $samples ) {
		$keys = array();
		foreach ( $samples as $s ) {
			if ( preg_match_all( '/"([A-Za-z_][\w\-]{0,40})"\s*:/', (string) $s, $m ) ) {
				$keys = array_merge( $keys, $m[1] );
			}
			if ( preg_match_all( '/s:\d+:"([A-Za-z_][\w\-]{0,40})";/', (string) $s, $m ) ) {
				$keys = array_merge( $keys, $m[1] );
			}
		}
		return array_slice( array_values( array_unique( $keys ) ), 0, 12 );
	}

	public static function sample_items( array $samples, $sep ) {
		$items = array();
		foreach ( $samples as $s ) {
			foreach ( '' === $sep ? array( $s ) : explode( $sep, $s ) as $i ) {
				$i = trim( $i );
				if ( '' !== $i ) {
					$items[ $i ] = true;
				}
			}
		}
		return array_keys( $items );
	}
}
