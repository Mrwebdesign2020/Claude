<?php
/**
 * Validates and normalises the variations editor payload. Pure PHP, no WordPress calls.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Variations;

// Exception messages are returned as JSON by the REST API and shown as plain text, never echoed as HTML.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

/**
 * Validates the editor payload, which is also the GET response shape.
 *
 * Shape:
 *     attributes: [ { uid, name, taxonomy, display, values: [ { key, label, color, image_id, gallery } ] } ]
 *     variations: [ { id, attributes: { uid: key }, enabled, regular_price, sale_price, sku, stock,
 *                     image_id, weight, length, width, height, shipping_class, description } ]
 *
 * The uid identifies an attribute inside one request; the key identifies a value
 * inside its attribute (a term slug, or the label for a new term or a
 * custom attribute).
 */
final class Payload {

	public const DISPLAYS = array( 'dropdown', 'buttons', 'color' );

	/** Most variations one product may have; keeps the editor and the shop usable. */
	public const MAX_VARIATIONS = 250;

	/**
	 * Checks the payload and returns it cleaned up.
	 *
	 * @param mixed $data Decoded JSON body.
	 * @param int   $limit Most variations allowed.
	 * @return array{attributes: array, variations: array}
	 * @throws \InvalidArgumentException With a message for the user when something is wrong.
	 */
	public static function normalize( $data, int $limit = self::MAX_VARIATIONS ): array {
		if ( ! is_array( $data ) ) {
			throw new \InvalidArgumentException( 'The request body must be an object.' );
		}

		$attributes = array();
		$names      = array();
		foreach ( (array) ( $data['attributes'] ?? array() ) as $raw ) {
			$uid  = trim( (string) ( $raw['uid'] ?? '' ) );
			$name = trim( (string) ( $raw['name'] ?? '' ) );
			if ( '' === $uid ) {
				throw new \InvalidArgumentException( 'Every attribute needs a uid.' );
			}
			if ( '' === $name ) {
				throw new \InvalidArgumentException( 'Every attribute needs a name.' );
			}
			if ( isset( $attributes[ $uid ] ) ) {
				throw new \InvalidArgumentException( sprintf( 'Attribute uid "%s" is used twice.', $uid ) );
			}
			$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name ) : strtolower( $name );
			if ( isset( $names[ $lower ] ) ) {
				throw new \InvalidArgumentException( sprintf( 'There are two attributes called "%s".', $name ) );
			}
			$names[ $lower ] = true;

			$values = array();
			$labels = array();
			foreach ( (array) ( $raw['values'] ?? array() ) as $value ) {
				$key   = trim( (string) ( $value['key'] ?? '' ) );
				$label = trim( (string) ( $value['label'] ?? $key ) );
				if ( '' === $key || '' === $label ) {
					continue;
				}
				$folded = function_exists( 'mb_strtolower' ) ? mb_strtolower( $label ) : strtolower( $label );
				if ( isset( $values[ $key ] ) || isset( $labels[ $folded ] ) ) {
					throw new \InvalidArgumentException( sprintf( '"%s" is listed twice under %s.', $label, $name ) );
				}
				$labels[ $folded ] = true;
				$values[ $key ]    = array(
					'key'      => $key,
					'label'    => $label,
					'color'    => self::color( $value['color'] ?? null ),
					'image_id' => max( 0, (int) ( $value['image_id'] ?? 0 ) ),
					'gallery'  => self::ids( $value['gallery'] ?? array() ),
				);
			}
			if ( ! $values ) {
				throw new \InvalidArgumentException( sprintf( 'Add at least one value to %s.', $name ) );
			}

			$taxonomy = (string) ( $raw['taxonomy'] ?? '' );
			if ( '' !== $taxonomy && ! preg_match( '/^pa_[a-z0-9_\-]+$/', $taxonomy ) ) {
				throw new \InvalidArgumentException( sprintf( 'Unknown attribute taxonomy "%s".', $taxonomy ) );
			}

			$display            = (string) ( $raw['display'] ?? 'dropdown' );
			$attributes[ $uid ] = array(
				'uid'      => $uid,
				'name'     => $name,
				'taxonomy' => $taxonomy,
				'display'  => in_array( $display, self::DISPLAYS, true ) ? $display : 'dropdown',
				'values'   => array_values( $values ),
				// The values were moved by hand; for global attributes this changes the shared order.
				'reorder'  => ! empty( $raw['reordered'] ),
			);
		}

		$variations = array();
		$seen       = array();
		foreach ( (array) ( $data['variations'] ?? array() ) as $raw ) {
			$combo = array();
			foreach ( $attributes as $uid => $attribute ) {
				$key = (string) ( $raw['attributes'][ $uid ] ?? '' );
				if ( ! in_array( $key, array_column( $attribute['values'], 'key' ), true ) ) {
					throw new \InvalidArgumentException( sprintf( 'A variation has no valid %s.', $attribute['name'] ) );
				}
				$combo[ $uid ] = $key;
			}
			$signature = (string) json_encode( $combo ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Only used as an array key.
			if ( isset( $seen[ $signature ] ) ) {
				throw new \InvalidArgumentException( 'Two variations have the same attributes.' );
			}
			$seen[ $signature ] = true;

			$variations[] = array(
				'id'             => max( 0, (int) ( $raw['id'] ?? 0 ) ),
				'attributes'     => $combo,
				'enabled'        => ! array_key_exists( 'enabled', $raw ) || (bool) $raw['enabled'],
				'regular_price'  => self::price( $raw['regular_price'] ?? '' ),
				'sale_price'     => self::price( $raw['sale_price'] ?? '' ),
				'sku'            => trim( (string) ( $raw['sku'] ?? '' ) ),
				'stock'          => self::stock( $raw['stock'] ?? null ),
				'image_id'       => max( 0, (int) ( $raw['image_id'] ?? 0 ) ),
				'weight'         => self::measure( $raw['weight'] ?? '', 'weight' ),
				'length'         => self::measure( $raw['length'] ?? '', 'length' ),
				'width'          => self::measure( $raw['width'] ?? '', 'width' ),
				'height'         => self::measure( $raw['height'] ?? '', 'height' ),
				'shipping_class' => max( 0, (int) ( $raw['shipping_class'] ?? 0 ) ),
				'description'    => trim( (string) ( $raw['description'] ?? '' ) ),
			);
		}

		if ( count( $variations ) > $limit ) {
			throw new \InvalidArgumentException( sprintf( 'A product can have at most %d variations.', $limit ) );
		}

		$skus = array_filter( array_column( $variations, 'sku' ) );
		if ( count( $skus ) !== count( array_unique( $skus ) ) ) {
			throw new \InvalidArgumentException( 'Two variations have the same SKU.' );
		}

		foreach ( $variations as $variation ) {
			if ( '' !== $variation['sale_price'] && '' !== $variation['regular_price'] && (float) $variation['sale_price'] >= (float) $variation['regular_price'] ) {
				throw new \InvalidArgumentException( 'A sale price must be lower than the price.' );
			}
		}

		return array(
			'attributes' => array_values( $attributes ),
			'variations' => $variations,
		);
	}

	/**
	 * A price as WooCommerce stores it: "" or a plain decimal string.
	 *
	 * @param mixed $value Price from the request.
	 * @throws \InvalidArgumentException When it is not a number.
	 */
	public static function price( $value ): string {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( ! preg_match( '/^\d+(\.\d+)?$/', $value ) ) {
			throw new \InvalidArgumentException( sprintf( '"%s" is not a valid price.', $value ) );
		}
		return $value;
	}

	/**
	 * A weight or dimension: "" (same as the product) or a plain decimal string.
	 *
	 * @param mixed  $value Value from the request.
	 * @param string $field Field name, for the error message.
	 * @throws \InvalidArgumentException When it is not a number.
	 */
	public static function measure( $value, string $field ): string {
		$value = str_replace( ',', '.', trim( (string) $value ) );
		if ( '' === $value ) {
			return '';
		}
		if ( ! preg_match( '/^\d+(\.\d+)?$/', $value ) ) {
			throw new \InvalidArgumentException( sprintf( '"%s" is not a valid %s.', $value, $field ) );
		}
		return $value;
	}

	/**
	 * A list of attachment IDs: positive, unique, in order.
	 *
	 * @param mixed $value IDs from the request.
	 * @return int[]
	 */
	public static function ids( $value ): array {
		$ids = array();
		foreach ( (array) $value as $id ) {
			$id = (int) ( is_array( $id ) ? ( $id['id'] ?? 0 ) : $id );
			if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/**
	 * Stock: null when not tracked, otherwise a whole number.
	 *
	 * @param mixed $value Stock from the request.
	 * @throws \InvalidArgumentException When it is not a whole number.
	 */
	public static function stock( $value ): ?int {
		if ( null === $value || '' === $value ) {
			return null;
		}
		if ( ! is_numeric( $value ) || (int) $value != $value ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- "5" and 5 are both fine.
			throw new \InvalidArgumentException( sprintf( '"%s" is not a valid stock amount.', (string) $value ) );
		}
		return (int) $value;
	}

	/**
	 * A swatch colour as #RRGGBB, or null.
	 *
	 * @param mixed $value Colour from the request.
	 */
	public static function color( $value ): ?string {
		$value = strtoupper( trim( (string) $value ) );
		return preg_match( '/^#[0-9A-F]{6}$/', $value ) ? $value : null;
	}
}
