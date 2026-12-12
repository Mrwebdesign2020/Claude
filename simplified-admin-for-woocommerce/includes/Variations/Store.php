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
	 * Product meta: photos per value, [ attribute key => [ stored value => [ image => id, gallery => ids ] ] ].
	 * The image is a photo swatch; the gallery shows on the product page when the value is chosen.
	 */
	public const META_VALUE_MEDIA = '_sawc_value_media';

	/**
	 * Most variations the editor lets this product have. A product that already
	 * has more (made elsewhere or imported) keeps its count, so it can still be saved.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function max_variations( \WC_Product $product ): int {
		/**
		 * Filters the most variations a product can get in the variations editor.
		 *
		 * @param int         $max     Default 250.
		 * @param \WC_Product $product Product.
		 */
		$max = (int) apply_filters( 'sawc_max_variations', Payload::MAX_VARIATIONS, $product );
		return max( $max, count( $product->get_children() ) );
	}

	/**
	 * The editor data for a product.
	 *
	 * @param \WC_Product $product         Product.
	 * @param bool        $with_variations Whether to read the variations too; the storefront needs only the attributes.
	 * @return array{attributes: array, variations: array}
	 */
	public static function read( \WC_Product $product, bool $with_variations = true ): array {
		$displays   = (array) $product->get_meta( self::META_DISPLAY );
		$swatches   = (array) $product->get_meta( self::META_SWATCHES );
		$media      = (array) $product->get_meta( self::META_VALUE_MEDIA );
		$attributes = array();

		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof \WC_Product_Attribute || ! $attribute->get_variation() ) {
				continue;
			}

			$uid    = self::storage_key( $attribute );
			$values = array();
			if ( $attribute->is_taxonomy() ) {
				foreach ( self::shop_order( $product, $attribute ) as $term_id ) {
					$term = get_term( (int) $term_id, $attribute->get_name() );
					if ( $term instanceof \WP_Term ) {
						$values[] = array(
							'key'   => $term->slug,
							'label' => $term->name,
							'color' => Payload::color( get_term_meta( $term->term_id, self::TERM_COLOR, true ) ),
						) + self::value_media( $media[ $uid ][ $term->slug ] ?? array() );
					}
				}
				$name = wc_attribute_label( $attribute->get_name() );
			} else {
				foreach ( $attribute->get_options() as $option ) {
					$values[] = array(
						'key'   => (string) $option,
						'label' => (string) $option,
						'color' => Payload::color( $swatches[ $uid ][ $option ] ?? null ),
					) + self::value_media( $media[ $uid ][ $option ] ?? array() );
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
		foreach ( $with_variations ? $product->get_children() : array() as $child_id ) {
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
				'id'             => $variation->get_id(),
				'attributes'     => $combo,
				'enabled'        => 'private' !== $variation->get_status( 'edit' ),
				'regular_price'  => (string) $variation->get_regular_price( 'edit' ),
				'sale_price'     => (string) $variation->get_sale_price( 'edit' ),
				'sku'            => (string) $variation->get_sku( 'edit' ),
				'stock'          => true === $variation->get_manage_stock( 'edit' ) ? (int) $variation->get_stock_quantity( 'edit' ) : null,
				'stock_status'   => (string) $variation->get_stock_status( 'edit' ),
				'image_id'       => $image_id,
				'image_url'      => self::image_url( $image_id ),
				'weight'         => (string) $variation->get_weight( 'edit' ),
				'length'         => (string) $variation->get_length( 'edit' ),
				'width'          => (string) $variation->get_width( 'edit' ),
				'height'         => (string) $variation->get_height( 'edit' ),
				'shipping_class' => (int) $variation->get_shipping_class_id( 'edit' ),
				'description'    => (string) $variation->get_description( 'edit' ),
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
		$media          = array();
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
					if ( $value['image_id'] || $value['gallery'] ) {
						$media[ $taxonomy ][ $term->slug ] = self::media_entry( $value );
					}
				}
				if ( $attribute['reorder'] ) {
					self::sync_term_order( $taxonomy, array_values( array_unique( $term_ids ) ) );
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
					if ( $value['image_id'] || $value['gallery'] ) {
						$media[ $key ][ $value['label'] ] = self::media_entry( $value );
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
		foreach ( array(
			self::META_SWATCHES    => $swatches,
			self::META_VALUE_MEDIA => $media,
		) as $meta_key => $meta_value ) {
			if ( $meta_value ) {
				$product->update_meta_data( $meta_key, $meta_value );
			} else {
				$product->delete_meta_data( $meta_key );
			}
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
			$variation->set_weight( $row['weight'] );
			$variation->set_length( $row['length'] );
			$variation->set_width( $row['width'] );
			$variation->set_height( $row['height'] );
			$variation->set_shipping_class_id( $row['shipping_class'] );
			$variation->set_description( wp_kses_post( $row['description'] ) );
			$variation->set_status( $row['enabled'] ? 'publish' : 'private' );

			if ( null === $row['stock'] ) {
				if ( true === $variation->get_manage_stock( 'edit' ) ) {
					$variation->set_stock_status( 'instock' );
				}
				$variation->set_manage_stock( false );
			} else {
				$variation->set_manage_stock( true );
				$variation->set_stock_quantity( $row['stock'] );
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
	 * Shipping classes for the editor, [ { id, name } ].
	 *
	 * @return array<int, array{id: int, name: string}>
	 */
	public static function shipping_classes(): array {
		$classes = array();
		foreach ( WC()->shipping()->get_shipping_classes() as $class ) {
			$classes[] = array(
				'id'   => (int) $class->term_id,
				'name' => (string) $class->name,
			);
		}
		return $classes;
	}

	/**
	 * URL of an attachment image, or "".
	 *
	 * @param int    $id   Attachment ID.
	 * @param string $size Image size.
	 */
	private static function image_url( int $id, string $size = 'thumbnail' ): string {
		return $id ? (string) wp_get_attachment_image_url( $id, $size ) : '';
	}

	/**
	 * The photo fields of a value, from its stored media entry.
	 *
	 * @param mixed $entry Stored [ image => id, gallery => ids ].
	 * @return array{image_id: int, image_url: string, gallery: array}
	 */
	private static function value_media( $entry ): array {
		$entry    = is_array( $entry ) ? $entry : array();
		$image_id = (int) ( $entry['image'] ?? 0 );
		$gallery  = array();
		foreach ( Payload::ids( $entry['gallery'] ?? array() ) as $id ) {
			$url = self::image_url( $id, 'medium' );
			if ( '' !== $url ) {
				$gallery[] = array(
					'id'  => $id,
					'url' => $url,
				);
			}
		}
		return array(
			'image_id'  => $image_id,
			'image_url' => self::image_url( $image_id, 'medium' ),
			'gallery'   => $gallery,
		);
	}

	/**
	 * What is stored for a value's photos.
	 *
	 * @param array $value Normalised value.
	 * @return array{image: int, gallery: int[]}
	 */
	private static function media_entry( array $value ): array {
		return array(
			'image'   => (int) $value['image_id'],
			'gallery' => $value['gallery'],
		);
	}

		/**
		 * Term IDs of a global attribute in the order the shop shows them.
		 * WooCommerce loads the options sorted by name; the product page sorts
		 * them by the attribute's own setting (menu order by default).
		 *
		 * @param \WC_Product           $product   Product.
		 * @param \WC_Product_Attribute $attribute Global attribute.
		 * @return int[]
		 */
	private static function shop_order( \WC_Product $product, \WC_Product_Attribute $attribute ): array {
		$options = array_map( 'intval', $attribute->get_options() );
		$sorted  = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'ids' ) );
		$sorted  = array_values( array_intersect( array_map( 'intval', (array) $sorted ), $options ) );
		return array_merge( $sorted, array_diff( $options, $sorted ) );
	}

	/**
	 * Puts global values in the order the editor shows them. The order is shared
	 * by every product (WooCommerce sorts attribute terms globally), so it is only
	 * written when it actually differs.
	 *
	 * @param string $taxonomy Attribute taxonomy.
	 * @param int[]  $term_ids Terms in the wanted order.
	 */
	private static function sync_term_order( string $taxonomy, array $term_ids ): void {
		if ( count( $term_ids ) < 2 ) {
			return;
		}
				// The order the shop shows now (WooCommerce sorts attribute terms by menu order).
		$current = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'include'    => $term_ids,
				'hide_empty' => false,
				'orderby'    => 'menu_order',
				'fields'     => 'ids',
			)
		);
		if ( is_array( $current ) && array_map( 'intval', $current ) === $term_ids ) {
			return;
		}
		foreach ( $term_ids as $index => $term_id ) {
			update_term_meta( $term_id, 'order', $index );
		}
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
