<?php
/**
 * Pure rules for storefront swatches, kept free of WordPress calls so they
 * can be unit tested.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Storefront;

/**
 * Decides how an attribute shows and what the swatch data looks like.
 */
final class SwatchModel {

	/**
	 * Whether an attribute gets swatches: not for dropdowns, and long lists
	 * fall back to the dropdown.
	 *
	 * @param string $display        Display chosen in the variations editor: dropdown, buttons or color.
	 * @param int    $count          Number of values the product uses.
	 * @param int    $dropdown_after Most values that still show as swatches.
	 * @return bool
	 */
	public static function use_swatches( string $display, int $count, int $dropdown_after ): bool {
		return in_array( $display, array( 'buttons', 'color' ), true ) && $count > 0 && $count <= $dropdown_after;
	}

	/**
	 * Short URL name for an attribute field: "attribute_pa_color" => "color".
	 *
	 * @param string $field    Field name of the select (attribute_...).
	 * @param array  $reserved Query vars WordPress already uses; those keep the long name.
	 * @return string
	 */
	public static function short_name( string $field, array $reserved = array() ): string {
		$short = preg_replace( '/^attribute_(pa_)?/', '', $field );
		$short = is_string( $short ) ? $short : $field;
		return '' === $short || in_array( $short, $reserved, true ) ? $field : $short;
	}

	/**
	 * Whether a colour is so light it needs an outline (White on a white page).
	 *
	 * @param string $hex Colour as #rrggbb.
	 * @return bool
	 */
	public static function is_light( string $hex ): bool {
		if ( ! preg_match( '/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hex, $m ) ) {
			return false;
		}
		$channel   = static function ( string $part ): float {
			$c = hexdec( $part ) / 255;
			return $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
		};
		$luminance = 0.2126 * $channel( $m[1] ) + 0.7152 * $channel( $m[2] ) + 0.0722 * $channel( $m[3] );
		return $luminance > 0.8;
	}

	/**
	 * Whether a stock level counts as low ("Only 3 left").
	 *
	 * @param int|null $stock     Units in stock, or null when stock is not tracked.
	 * @param int      $threshold Low stock threshold.
	 * @return bool
	 */
	public static function is_low( ?int $stock, int $threshold ): bool {
		return null !== $stock && $stock > 0 && $stock <= $threshold;
	}

	/**
	 * Orders the values the product uses the way the variations editor shows them.
	 *
	 * @param array<int, array{key: string}> $values  Values from the editor data, in editor order.
	 * @param array<int, string>             $options Values WooCommerce passes to the select.
	 * @return array<int, array> Values present in $options, editor order first, then any others.
	 */
	public static function ordered_values( array $values, array $options ): array {
		$options = array_map( 'strval', $options );
		$known   = array();
		$out     = array();
		foreach ( $values as $value ) {
			$key = (string) $value['key'];
			if ( in_array( $key, $options, true ) ) {
				$out[]   = $value;
				$known[] = $key;
			}
		}
		foreach ( $options as $option ) {
			if ( ! in_array( $option, $known, true ) ) {
				$out[] = array(
					'key'   => $option,
					'label' => $option,
					'color' => null,
				);
			}
		}
		return $out;
	}
}
