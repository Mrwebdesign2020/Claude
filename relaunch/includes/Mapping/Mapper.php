<?php
namespace Relaunch\Mapping;

defined( 'ABSPATH' ) || exit;

/**
 * Applies a mapping to one old product (as the REST API returns it) and says what the new
 * product would get, plus any problems. Used by the preview, the trial run and, later, the migration.
 * Writes nothing.
 */
class Mapper {

	/** @var array */
	private $mapping;
	/** @var array */
	private $attributes;
	/** @var array */
	private $categories;
	/** @var array old category id => name */
	private $old_categories;

	public function __construct( array $mapping, array $new_attributes, array $new_categories, array $old_category_list = array() ) {
		$this->mapping        = $mapping;
		$this->attributes     = $new_attributes;
		$this->categories     = $new_categories;
		$this->old_categories = array();
		foreach ( $old_category_list as $c ) {
			$this->old_categories[ $c['id'] ] = $c['name'];
		}
	}

	/**
	 * @param array $p Old product from wc/v3/products.
	 * @return array fields, attributes, categories, problems
	 */
	public function product( array $p ) {
		$out = array(
			'old_id'     => (int) $p['id'],
			'name'       => isset( $p['name'] ) ? $p['name'] : '',
			'type'       => isset( $p['type'] ) ? $p['type'] : 'simple',
			'sku'        => isset( $p['sku'] ) ? $p['sku'] : '',
			'fields'     => array(),
			'attributes' => array(),
			'categories' => array(),
			'problems'   => array(),
		);
		if ( '' === trim( wp_strip_all_tags( $out['name'] ) ) ) {
			$out['problems'][] = array( 'required_empty', __( 'Product name is empty.', 'relaunch' ) );
		}

		// Custom fields.
		$meta = array();
		foreach ( isset( $p['meta_data'] ) ? $p['meta_data'] : array() as $m ) {
			if ( ! isset( $meta[ $m['key'] ] ) ) {
				$meta[ $m['key'] ] = $m['value'];
			}
		}
		foreach ( $this->mapping['fields'] as $key => $row ) {
			if ( ! array_key_exists( $key, $meta ) || '' === $meta[ $key ] || null === $meta[ $key ] || array() === $meta[ $key ] ) {
				continue;
			}
			$value = $meta[ $key ];
			if ( 'skip' === $row['target'] ) {
				continue;
			}
			if ( '' === $row['target'] ) {
				$out['problems'][] = array( 'unmapped_field', $key );
				continue;
			}
			$res = Transforms::apply( $row['transform'], $row['params'], $value );
			if ( $res['problem'] ) {
				$out['problems'][] = array(
					'value_table' === $row['transform'] ? 'value_no_match' : 'transform_failed',
					sprintf( '%s: %s', $key, $res['problem'] ),
					array( 'field' => $key, 'missing' => isset( $res['missing'] ) ? $res['missing'] : array() ),
				);
			}
			if ( 'split' === $row['transform'] ) {
				$parts = isset( $row['params']['parts'] ) ? $row['params']['parts'] : array();
				foreach ( array( 'n1', 'n2', 'n3', 'unit' ) as $slot ) {
					if ( ! empty( $parts[ $slot ] ) && isset( $res['values'][ $slot ] ) ) {
						$out['fields'][] = $this->field( $key, $value, $parts[ $slot ], $res['values'][ $slot ] );
					}
				}
				$wanted = count( array_filter( array( $parts['n1'] ?? '', $parts['n2'] ?? '', $parts['n3'] ?? '' ) ) );
				$got    = count( array_intersect_key( $res['values'], array( 'n1' => 1, 'n2' => 1, 'n3' => 1 ) ) );
				if ( $got && $got < $wanted ) {
					/* translators: 1: field, 2: value, 3: number of parts expected */
					$out['problems'][] = array( 'transform_failed', sprintf( __( '%1$s: "%2$s" has fewer than %3$d numbers.', 'relaunch' ), $key, $value, $wanted ) );
				}
			} elseif ( isset( $res['values']['main'] ) ) {
				$out['fields'][] = $this->field( $key, $value, $row['target'], $res['values']['main'] );
			}
		}

		// Attributes.
		foreach ( isset( $p['attributes'] ) ? $p['attributes'] : array() as $a ) {
			$id   = empty( $a['id'] ) ? 'local:' . $a['name'] : 'global:' . ( isset( $a['slug'] ) ? $a['slug'] : '' );
			$rule = $this->attribute_rule( $id, $a['name'] );
			if ( ! $rule || 'skip' === $rule['target'] ) {
				continue;
			}
			$values = array();
			foreach ( $a['options'] as $opt ) {
				$values[ $opt ] = $this->attribute_value( $rule, $opt );
				if ( '' === $values[ $opt ] ) {
					/* translators: 1: attribute, 2: value */
					$out['problems'][] = array( 'attr_no_match', sprintf( __( '%1$s: "%2$s"', 'relaunch' ), $a['name'], $opt ), array( 'attr' => $this->attribute_key( $id, $a['name'] ), 'value' => $opt ) );
				}
			}
			$out['attributes'][] = array(
				'old'       => $a['name'],
				'target'    => $this->attribute_target_label( $rule ),
				'values'    => $values,
				'variation' => ! empty( $a['variation'] ),
			);
		}

		// Categories.
		$kept = 0;
		foreach ( isset( $p['categories'] ) ? $p['categories'] : array() as $c ) {
			$target = isset( $this->mapping['categories'][ $c['id'] ] ) ? $this->mapping['categories'][ $c['id'] ] : 'create';
			if ( 'skip' === $target ) {
				$label = __( 'skipped', 'relaunch' );
			} elseif ( 'create' === $target ) {
				/* translators: %s: category name */
				$label = sprintf( __( 'new: %s', 'relaunch' ), wp_specialchars_decode( $c['name'] ) );
				$kept++;
			} else {
				$label = isset( $this->categories[ $target ] ) ? $this->categories[ $target ] : '#' . $target;
				$kept++;
			}
			$out['categories'][] = array( 'old' => wp_specialchars_decode( $c['name'] ), 'new' => $label );
		}
		if ( ! empty( $p['categories'] ) && ! $kept ) {
			$out['problems'][] = array( 'no_category', __( 'All its categories are skipped: it ends up in Uncategorized.', 'relaunch' ) );
		}
		return $out;
	}

	private function field( $old_key, $old_value, $target, $value ) {
		return array(
			'old'       => $old_key,
			'old_value' => is_scalar( $old_value ) ? (string) $old_value : wp_json_encode( $old_value ),
			'target'    => $target,
			'label'     => Targets::label( $target ),
			'value'     => $this->display( $target, $value ),
			'raw'       => $value,
		);
	}

	/**
	 * Shows choice keys as their labels ("egg" → "Egg").
	 */
	private function display( $target, $value ) {
		$t = Targets::get( $target );
		if ( $t && ! empty( $t['choices'] ) ) {
			$labels = array_map( function ( $v ) use ( $t ) {
				return isset( $t['choices'][ $v ] ) ? $t['choices'][ $v ] : $v;
			}, (array) $value );
			return implode( ', ', $labels );
		}
		if ( $t && 'true_false' === $t['type'] ) {
			return $value ? __( 'Yes', 'relaunch' ) : __( 'No', 'relaunch' );
		}
		return is_array( $value ) ? implode( ', ', $value ) : (string) $value;
	}

	private function attribute_rule( $id, $name ) {
		if ( isset( $this->mapping['attributes'][ $id ] ) ) {
			return $this->mapping['attributes'][ $id ];
		}
		// Global attributes come back from products without a slug: find them by name.
		foreach ( $this->mapping['attributes'] as $key => $rule ) {
			if ( 0 === strpos( $key, 'global:' ) && isset( $rule['name'] ) && $rule['name'] === $name ) {
				return $rule;
			}
		}
		return null;
	}

	private function attribute_key( $id, $name ) {
		if ( isset( $this->mapping['attributes'][ $id ] ) ) {
			return $id;
		}
		foreach ( $this->mapping['attributes'] as $key => $rule ) {
			if ( 0 === strpos( $key, 'global:' ) && isset( $rule['name'] ) && $rule['name'] === $name ) {
				return $key;
			}
		}
		return $id;
	}

	private function attribute_value( array $rule, $opt ) {
		$map = isset( $rule['values'] ) ? $rule['values'] : array();
		$v   = null;
		foreach ( $map as $old => $new ) {
			if ( Transforms::norm( $old ) === Transforms::norm( $opt ) ) {
				$v = $new;
				break;
			}
		}
		if ( in_array( $rule['target'], array( 'create', 'local' ), true ) ) {
			return null === $v || '' === $v || '__create' === $v ? $opt : ( '__skip' === $v ? '—' : $v );
		}
		$tax = substr( $rule['target'], 5 );
		if ( null === $v || '' === $v ) {
			return '';
		}
		if ( '__create' === $v ) {
			/* translators: %s: value */
			return sprintf( __( 'new: %s', 'relaunch' ), $opt );
		}
		return isset( $this->attributes[ $tax ]['terms'][ $v ] ) ? $this->attributes[ $tax ]['terms'][ $v ] : $v;
	}

	private function attribute_target_label( array $rule ) {
		switch ( $rule['target'] ) {
			case 'create':
				return __( 'new global attribute', 'relaunch' );
			case 'local':
				return __( 'per product, as now', 'relaunch' );
		}
		$tax = substr( $rule['target'], 5 );
		return isset( $this->attributes[ $tax ] ) ? $this->attributes[ $tax ]['label'] : $tax;
	}
}
