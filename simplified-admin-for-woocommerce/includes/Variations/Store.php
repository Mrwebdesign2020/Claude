<?php
/**
 * Reads and writes a variable product's attributes and variations through the WooCommerce CRUD.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Variations;

defined( 'ABSPATH' ) || exit;

// Exception messages are returned as JSON by the REST API and shown as plain text, never echoed as HTML.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

/**
 * Bridge between the editor payload (see Payload) and WooCommerce products.
 */
final class Store {

	/** Term meta with a global attribute value's swatch colour. */
	public const TERM_COLOR = 'sawc_swatch_color';

	/** Product meta: swatch colours of custom attributes, [ attribute key => [ value => #hex ] ]. */
	public const META_SWATCHES = '_sawc_swatches';

	/** Product meta: how each attribute shows on the product page, [ attribute key => display ]. */
	public const META_DISPLAY = '_sawc_attribute_display';

	/**
	 * The editor data for a product.
	 *
	 * @param \WC_Product $product Product.
	 * @return array{attributes: array, variations: array}
	 */
	public static function read( \WC_Product $product ): array {
		$displays   = (array) $product->get_meta( self::META_DISPLAY );
		$swatches   = (array) $product->get_meta( self::META_SWATCHES );
		$attributes = array();

		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof \WC_Product_Attribute || ! $attribute->get_variation() ) {
				continue;
			}

			$uid    = self::storage_key( $attribute );
			$values = array();
			if ( $attribute->is_taxonomy() ) {
				foreach ( $attribute->get_options() as $term_id ) {
					$term = get_term( (int) $term_id, $attribute->get_name() );
					if ( $term instanceof \WP_Term ) {
						$values[] = array(
							'key'   => $term->slug,
							'label' => $term->name,
							'color' => Payload::color( get_term_meta( $term->term_id, self::TERM_COLOR, true ) ),
						);
					}
				}
				$name = wc_attribute_label( $attribute->get_name() );
			} else {
				foreach ( $attribute->get_options() as $option ) {
					$values[] = array(
						'key'   => (string) $option,
						'label' => (string) $option,
						'color' => Payload::color( $swatches[ $uid ][ $option ] ?? null ),
					);
				}
				$name = $attribute->get_name();
			}

			$has_color    = (bool) array_filter( array_column( $values, 'color' ) );
			$attributes[] = array(
				'uid'      => $uid,
				'name'     => $name,
				'taxonomy' => $attribute->is_taxonomy() ? $attribute->get_name() : '',
				'display'  => in_array( $displays[ $uid ] ?? '', Payload::DISPLAYS, true ) ? $displays[ $uid ] : ( $has_color ? 'color' : 'dropdown' ),
				'values'   => $values,
			);
		}

		$variations = array();
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof \WC_Product_Variation ) {
				continue;
			}
			$combo = array();
			foreach ( $variation->get_attributes( 'edit' ) as $key => $value ) {
				$combo[ (string) $key ] = (string) $value;
			}
			$image_id     = (int) $variation->get_image_id( 'edit' );
			$variations[] = array(
				'id'            => $variation->get_id(),
				'attributes'    => $combo,
				'regular_price' => (string) $variation->get_regular_price( 'edit' ),
				'sale_price'    => (string) $variation->get_sale_price( 'edit' ),
				'sku'           => (string) $variation->get_sku( 'edit' ),
				'stock'         => true === $variation->get_manage_stock( 'edit' ) ? (int) $variation->get_stock_quantity( 'edit' ) : null,
				'stock_status'  => (string) $variation->get_stock_status( 'edit' ),
				'image_id'      => $image_id,
				'image_url'     => $image_id ? (string) wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '',
			);
		}

		return array(
			'attributes' => $attributes,
			'variations' => $variations,
		);
	}

	/**
	 * Saves the editor data and returns it as read back from the database.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $data       Payload::normalize() output.
	 * @return array{attributes: array, variations: array}
	 * @throws \InvalidArgumentException When the data cannot be saved; nothing is written then.
	 */
	public static function write( int $product_id, array $data ): array {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			throw new \InvalidArgumentException( 'Product not found.' );
		}
		if ( ! $product->is_type( 'variable' ) ) {
			$class   = \WC_Product_Factory::get_product_classname( $product_id, 'variable' );
			$product = new $class( $product_id );
		}

		// Check everything that can fail before writing anything.
		$existing = array_map( 'intval', $product->get_children() );
		foreach ( $data['variations'] as $variation ) {
			if ( $variation['id'] && ! in_array( $variation['id'], $existing, true ) ) {
				throw new \InvalidArgumentException( 'A variation does not belong to this product.' );
			}
			if ( '' !== $variation['sku'] && ! wc_product_has_unique_sku( $variation['id'], $variation['sku'] ) ) {
				throw new \InvalidArgumentException( sprintf( 'The SKU "%s" is already used by another product.', $variation['sku'] ) );
			}
		}
		foreach ( $data['attributes'] as $attribute ) {
			if ( '' !== $attribute['taxonomy'] && ! taxonomy_exists( $attribute['taxonomy'] ) ) {
				throw new \InvalidArgumentException( sprintf( 'The attribute "%s" no longer exists.', $attribute['name'] ) );
			}
		}

		// Attributes. Plain (non-variation) attributes stay as they are.
		$new_attributes = array();
		$value_map      = array(); // uid => [ key => stored value ].
		$storage_keys   = array(); // uid => attribute key on variations.
		$displays       = array();
		$swatches       = array();
		$position       = 0;

		foreach ( $data['attributes'] as $attribute ) {
			$wc_attribute = new \WC_Product_Attribute();
			$uid          = $attribute['uid'];

			if ( '' !== $attribute['taxonomy'] ) {
				$taxonomy = $attribute['taxonomy'];
				$term_ids = array();
				foreach ( $attribute['values'] as $value ) {
					$term = self::ensure_term( $taxonomy, $value['key'], $value['label'] );
					if ( $value['color'] ) {
						update_term_meta( $term->term_id, self::TERM_COLOR, $value['color'] );
					} else {
						delete_term_meta( $term->term_id, self::TERM_COLOR );
					}
					$term_ids[]                         = $term->term_id;
					$value_map[ $uid ][ $value['key'] ] = $term->slug;
				}
				$wc_attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
				$wc_attribute->set_name( $taxonomy );
				$wc_attribute->set_options( array_values( array_unique( $term_ids ) ) );
				$storage_keys[ $uid ] = $taxonomy;
			} else {
				$options = array();
				$key     = sanitize_title( $attribute['name'] );
				foreach ( $attribute['values'] as $value ) {
					$options[]                          = $value['label'];
					$value_map[ $uid ][ $value['key'] ] = $value['label'];
					if ( $value['color'] ) {
						$swatches[ $key ][ $value['label'] ] = $value['color'];
					}
				}
				$wc_attribute->set_id( 0 );
				$wc_attribute->set_name( $attribute['name'] );
				$wc_attribute->set_options( $options );
				$storage_keys[ $uid ] = $key;
			}

			$wc_attribute->set_position( $position++ );
			$wc_attribute->set_visible( true );
			$wc_attribute->set_variation( true );
			$new_attributes[]                  = $wc_attribute;
			$displays[ $storage_keys[ $uid ] ] = $attribute['display'];
		}

		foreach ( $product->get_attributes() as $old ) {
			if ( $old instanceof \WC_Product_Attribute && ! $old->get_variation() && ! in_array( self::storage_key( $old ), $storage_keys, true ) ) {
				$old->set_position( $position++ );
				$new_attributes[] = $old;
			}
		}

		$product->set_attributes( $new_attributes );

		// Defaults that no longer exist would preselect nothing on the product page.
		$defaults = array();
		foreach ( $product->get_default_attributes( 'edit' ) as $key => $value ) {
			$uid = array_search( $key, $storage_keys, true );
			if ( false !== $uid && in_array( $value, $value_map[ $uid ], true ) ) {
				$defaults[ $key ] = $value;
			}
		}
		$product->set_default_attributes( $defaults );
		$product->update_meta_data( self::META_DISPLAY, $displays );
		if ( $swatches ) {
			$product->update_meta_data( self::META_SWATCHES, $swatches );
		} else {
			$product->delete_meta_data( self::META_SWATCHES );
		}
		$product->save();

		// Two editor values can be the same stored value (a label that matches an existing term).
		$stored_combos = array();
		foreach ( $data['variations'] as $row ) {
			$combo = array();
			foreach ( $row['attributes'] as $uid => $key ) {
				$combo[ $uid ] = $value_map[ $uid ][ $key ];
			}
			$signature = implode( '|', $combo );
			if ( isset( $stored_combos[ $signature ] ) ) {
				throw new \InvalidArgumentException( 'Two variations have the same attributes.' );
			}
			$stored_combos[ $signature ] = true;
		}

		// Variations.
		$keep = array();
		foreach ( $data['variations'] as $row ) {
			$variation = $row['id'] ? wc_get_product( $row['id'] ) : new \WC_Product_Variation();
			if ( ! $variation instanceof \WC_Product_Variation ) {
				continue;
			}
			$variation->set_parent_id( $product_id );

			$combo = array();
			foreach ( $row['attributes'] as $uid => $key ) {
				$combo[ $storage_keys[ $uid ] ] = $value_map[ $uid ][ $key ];
			}
			$variation->set_attributes( $combo );
			$variation->set_regular_price( $row['regular_price'] );
			$variation->set_sale_price( $row['sale_price'] );
			$variation->set_sku( $row['sku'] );
			$variation->set_image_id( $row['image_id'] );

			if ( null === $row['stock'] ) {
				if ( true === $variation->get_manage_stock( 'edit' ) ) {
					$variation->set_stock_status( 'instock' );
				}
				$variation->set_manage_stock( false );
			} else {
				$variation->set_manage_stock( true );
				$variation->set_stock_quantity( $row['stock'] );
			}

			if ( ! $row['id'] ) {
				$variation->set_status( 'publish' );
			}
			$keep[] = $variation->save();
		}

		foreach ( array_diff( $existing, $keep ) as $removed ) {
			$variation = wc_get_product( $removed );
			if ( $variation ) {
				$variation->delete( true );
			}
		}

		\WC_Product_Variable::sync( $product_id );
		wc_delete_product_transients( $product_id );

		return self::read( wc_get_product( $product_id ) );
	}

	/**
	 * Global attributes and their values, for suggestions in the editor.
	 *
	 * @return array<int, array{taxonomy: string, label: string, values: array}>
	 */
	public static function global_attributes(): array {
		$result = array();
		foreach ( wc_get_attribute_taxonomies() as $tax ) {
			$taxonomy = wc_attribute_taxonomy_name( $tax->attribute_name );
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			$terms  = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => 200,
				)
			);
			$values = array();
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$values[] = array(
					'key'   => $term->slug,
					'label' => $term->name,
					'color' => Payload::color( get_term_meta( $term->term_id, self::TERM_COLOR, true ) ),
				);
			}
			$result[] = array(
				'taxonomy' => $taxonomy,
				'label'    => (string) $tax->attribute_label,
				'values'   => $values,
			);
		}
		return $result;
	}

	/**
	 * The key an attribute has on variations: the taxonomy, or the sanitised name.
	 *
	 * @param \WC_Product_Attribute $attribute Attribute.
	 */
	private static function storage_key( \WC_Product_Attribute $attribute ): string {
		return $attribute->is_taxonomy() ? $attribute->get_name() : sanitize_title( $attribute->get_name() );
	}

	/**
	 * Finds a term by slug or name, or creates it.
	 *
	 * @param string $taxonomy Attribute taxonomy.
	 * @param string $key      Value key from the editor: a slug, or a label for new values.
	 * @param string $label    Value label.
	 * @throws \InvalidArgumentException When the term cannot be created.
	 */
	private static function ensure_term( string $taxonomy, string $key, string $label ): \WP_Term {
		$term = get_term_by( 'slug', $key, $taxonomy );
		if ( ! $term ) {
			$term = get_term_by( 'name', $label, $taxonomy );
		}
		if ( $term instanceof \WP_Term ) {
			// Existing global values are reused as they are, never renamed from here.
			return $term;
		}

		$created = wp_insert_term( $label, $taxonomy );
		if ( is_wp_error( $created ) ) {
			throw new \InvalidArgumentException( esc_html( $created->get_error_message() ) );
		}
		return get_term( (int) $created['term_id'], $taxonomy );
	}
}
