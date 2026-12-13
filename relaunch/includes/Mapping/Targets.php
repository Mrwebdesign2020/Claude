<?php
namespace Relaunch\Mapping;

defined( 'ABSPATH' ) || exit;

/**
 * Everything an old field can be mapped to on the new store: WooCommerce fields, ACF fields,
 * SEO plugin fields, custom fields already used on products, and global attributes.
 *
 * Target ids: core:<prop>, tax:<taxonomy>, acf:<field_key>, meta:<meta_key>, attr:<taxonomy>, skip.
 */
class Targets {

	/** @var array|null */
	private static $cache;

	/**
	 * @return array[] id => [id, label, group, type, choices?]
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$t = array();

		// WooCommerce product fields that are often kept in custom fields on old stores.
		$core = array(
			'weight'        => array( 'Weight', 'number' ),
			'length'        => array( 'Length', 'number' ),
			'width'         => array( 'Width', 'number' ),
			'height'        => array( 'Height', 'number' ),
			'purchase_note' => array( 'Purchase note', 'text' ),
			'menu_order'    => array( 'Menu order', 'number' ),
		);
		if ( method_exists( 'WC_Product', 'set_global_unique_id' ) ) { // WooCommerce 9.2+
			$core = array( 'global_unique_id' => array( 'GTIN, UPC, EAN or ISBN', 'text' ) ) + $core;
		}
		foreach ( $core as $prop => list( $label, $type ) ) {
			$t[ "core:$prop" ] = array( 'id' => "core:$prop", 'label' => $label, 'group' => 'WooCommerce', 'type' => $type );
		}

		// Taxonomies that hold one product fact each. Brands are built into WooCommerce since 9.6.
		if ( taxonomy_exists( 'product_brand' ) ) {
			$t['tax:product_brand'] = array( 'id' => 'tax:product_brand', 'label' => 'Brand', 'name' => 'brand', 'group' => 'WooCommerce', 'type' => 'taxonomy', 'taxonomy' => 'product_brand' );
		}

		// ACF fields on products.
		if ( function_exists( 'acf_get_field_groups' ) ) {
			foreach ( acf_get_field_groups( array( 'post_type' => 'product' ) ) as $group ) {
				foreach ( (array) acf_get_fields( $group ) as $f ) {
					if ( in_array( $f['type'], array( 'tab', 'message', 'accordion', 'group', 'repeater', 'flexible_content', 'clone' ), true ) ) {
						continue;
					}
					$t[ 'acf:' . $f['key'] ] = array(
						'id'      => 'acf:' . $f['key'],
						'label'   => $f['label'] . ' (ACF)',
						'name'    => $f['name'],
						'group'   => 'ACF · ' . $group['title'],
						'type'    => $f['type'],
						'choices' => isset( $f['choices'] ) && is_array( $f['choices'] ) ? $f['choices'] : array(),
					);
				}
			}
		}

		// SEO plugins on the new store.
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			foreach ( array( 'rank_math_title' => 'SEO title', 'rank_math_description' => 'SEO description', 'rank_math_focus_keyword' => 'Focus keyword' ) as $k => $label ) {
				$t[ "meta:$k" ] = array( 'id' => "meta:$k", 'label' => "$label (Rank Math)", 'group' => 'Rank Math', 'type' => 'text', 'name' => $k );
			}
		}
		if ( defined( 'WPSEO_VERSION' ) ) {
			foreach ( array( '_yoast_wpseo_title' => 'SEO title', '_yoast_wpseo_metadesc' => 'SEO description', '_yoast_wpseo_focuskw' => 'Focus keyword' ) as $k => $label ) {
				$t[ "meta:$k" ] = array( 'id' => "meta:$k", 'label' => "$label (Yoast)", 'group' => 'Yoast SEO', 'type' => 'text', 'name' => $k );
			}
		}

		// Custom fields already used on products of the new store.
		foreach ( self::existing_meta_keys() as $k ) {
			if ( ! isset( $t[ "meta:$k" ] ) ) {
				$t[ "meta:$k" ] = array( 'id' => "meta:$k", 'label' => $k, 'group' => 'Custom fields on this store', 'type' => 'text', 'name' => $k );
			}
		}

		// Global attributes.
		foreach ( wc_get_attribute_taxonomies() as $a ) {
			$tax          = wc_attribute_taxonomy_name( $a->attribute_name );
			$t[ "attr:$tax" ] = array( 'id' => "attr:$tax", 'label' => $a->attribute_label . ' (attribute)', 'group' => 'Attributes', 'type' => 'attribute', 'taxonomy' => $tax, 'name' => $a->attribute_name );
		}

		self::$cache = $t;
		return $t;
	}

	public static function get( $id ) {
		if ( 0 === strpos( (string) $id, 'meta:' ) ) {
			$all = self::all();
			$key = substr( $id, 5 );
			return isset( $all[ $id ] ) ? $all[ $id ] : array( 'id' => $id, 'label' => $key . ' (custom field)', 'group' => 'Custom field', 'type' => 'text', 'name' => $key );
		}
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	public static function label( $id ) {
		if ( 'skip' === $id ) {
			return __( 'Skip this field', 'relaunch' );
		}
		$t = self::get( $id );
		return $t ? $t['label'] : $id;
	}

	/**
	 * Global attributes of the new store with their terms.
	 *
	 * @return array[] taxonomy => [label, terms => [slug => name]]
	 */
	public static function attributes() {
		$out = array();
		foreach ( wc_get_attribute_taxonomies() as $a ) {
			$tax   = wc_attribute_taxonomy_name( $a->attribute_name );
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
			$list  = array();
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$list[ $term->slug ] = $term->name;
			}
			$out[ $tax ] = array( 'label' => $a->attribute_label, 'terms' => $list );
		}
		return $out;
	}

	/**
	 * Product categories of the new store as id => "Parent › Child".
	 */
	public static function categories() {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$by_id = array();
		foreach ( $terms as $term ) {
			$by_id[ $term->term_id ] = $term;
		}
		$out = array();
		foreach ( $terms as $term ) {
			$path = array( $term->name );
			$p    = $term->parent;
			while ( $p && isset( $by_id[ $p ] ) && count( $path ) < 6 ) {
				array_unshift( $path, $by_id[ $p ]->name );
				$p = $by_id[ $p ]->parent;
			}
			$out[ $term->term_id ] = html_entity_decode( implode( ' › ', $path ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		asort( $out );
		return $out;
	}

	private static function existing_meta_keys() {
		global $wpdb;
		$keys = $wpdb->get_col(
			"SELECT DISTINCT pm.meta_key FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_type = 'product'
			 LIMIT 500"
		);
		return array_values( array_filter( $keys, function ( $k ) {
			// Leave out WooCommerce's own fields and other plugins' bookkeeping.
			return ! preg_match( '/^(_(price|regular_price|sale_price|sku|stock|stock_status|manage_stock|backorders|sold_individually|weight|length|width|height|upsell_ids|crosssell_ids|purchase_note|default_attributes|virtual|downloadable|product_image_gallery|download_limit|download_expiry|thumbnail_id|tax_status|tax_class|product_attributes|product_version|wc_|edit_|global_unique_id)|total_sales|_wp_|_oembed|_acf|rank_math_internal)/', $k )
				&& ! ( '_' === $k[0] && function_exists( 'acf_get_field_groups' ) );
		} ) );
	}
}
