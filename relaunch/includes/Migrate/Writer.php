<?php
namespace Relaunch\Migrate;

use Relaunch\Mapping\Mapper;
use Relaunch\Mapping\Targets;
use Relaunch\Mapping\Transforms;

defined( 'ABSPATH' ) || exit;

/**
 * Writes old store data into the new store, through WooCommerce's own classes, and records
 * every new ID in the ID map. Each method is safe to call again: it looks in the map first.
 */
class Writer {

	/** @var string */
	private $run_id;
	/** @var array */
	private $mapping;
	/** @var Mapper */
	private $mapper;
	/** @var string old store host, for image downloads */
	private $source_host;
	/** @var array messages for the run log: [type, message] */
	public $log = array();
	/** @var array what happened: created / updated per type */
	public $counts = array();

	public function __construct( $run_id, array $mapping, Mapper $mapper, $source_url ) {
		$this->run_id      = $run_id;
		$this->mapping     = $mapping;
		$this->mapper      = $mapper;
		$this->source_host = (string) wp_parse_url( $source_url, PHP_URL_HOST );
	}

	private function count( $type, $what ) {
		$this->counts[ $type ][ $what ] = ( $this->counts[ $type ][ $what ] ?? 0 ) + 1;
	}

	private function log( $type, $msg ) {
		$this->log[] = array( $type, $msg );
	}

	// ---------- Categories and tags ----------

	/**
	 * @param array $cat     id, name, slug, parent from the scan.
	 * @param array $by_id   all old categories by id, to create parents first.
	 * @return int new term id, or 0 when skipped.
	 */
	public function category( array $cat, array $by_id, $depth = 0 ) {
		$target = $this->mapping['categories'][ $cat['id'] ] ?? 'create';
		if ( 'skip' === $target ) {
			return 0;
		}
		if ( 'create' !== $target ) {
			return (int) $target;
		}
		$known = IdMap::get( 'cat', $cat['id'] );
		if ( $known && term_exists( $known, 'product_cat' ) ) {
			return $known;
		}
		$parent = 0;
		if ( $cat['parent'] && isset( $by_id[ $cat['parent'] ] ) && $depth < 10 ) {
			$parent = $this->category( $by_id[ $cat['parent'] ], $by_id, $depth + 1 );
		}
		$name     = wp_specialchars_decode( $cat['name'] );
		$existing = term_exists( $name, 'product_cat', $parent );
		if ( $existing ) {
			IdMap::set( $this->run_id, 'cat', $cat['id'], (int) $existing['term_id'], false );
			return (int) $existing['term_id'];
		}
		$slug = sanitize_title( $cat['slug'] );
		$args = array( 'parent' => $parent );
		if ( ! get_term_by( 'slug', $slug, 'product_cat' ) ) {
			$args['slug'] = $slug; // keep the old URL when it's free
		}
		$t = wp_insert_term( $name, 'product_cat', $args );
		if ( is_wp_error( $t ) ) {
			$this->log( 'category_failed', sprintf( '%s: %s', $name, $t->get_error_message() ) );
			return 0;
		}
		IdMap::set( $this->run_id, 'cat', $cat['id'], (int) $t['term_id'], true );
		$this->count( 'cat', 'created' );
		return (int) $t['term_id'];
	}

	public function tag( array $tag ) {
		$known = IdMap::get( 'tag', $tag['id'] );
		if ( $known && term_exists( $known, 'product_tag' ) ) {
			return $known;
		}
		$name     = wp_specialchars_decode( $tag['name'] );
		$existing = term_exists( $name, 'product_tag' );
		if ( $existing ) {
			IdMap::set( $this->run_id, 'tag', $tag['id'], (int) $existing['term_id'], false );
			return (int) $existing['term_id'];
		}
		$t = wp_insert_term( $name, 'product_tag', array( 'slug' => sanitize_title( $tag['slug'] ?? $name ) ) );
		if ( is_wp_error( $t ) ) {
			return 0;
		}
		IdMap::set( $this->run_id, 'tag', $tag['id'], (int) $t['term_id'], true );
		$this->count( 'tag', 'created' );
		return (int) $t['term_id'];
	}

	// ---------- Attributes ----------

	/**
	 * Makes the global attributes the mapping says to create. Returns taxonomy per mapping key.
	 */
	public function global_attribute( $key, array $rule ) {
		if ( 'create' !== $rule['target'] ) {
			return 0 === strpos( $rule['target'], 'attr:' ) ? substr( $rule['target'], 5 ) : '';
		}
		$slug = 0 === strpos( $key, 'global:pa_' ) ? substr( $key, 10 ) : sanitize_title( $rule['name'] );
		$slug = substr( wc_sanitize_taxonomy_name( $slug ), 0, 27 );
		$id   = wc_attribute_taxonomy_id_by_name( $slug );
		if ( ! $id ) {
			$id = wc_create_attribute( array( 'name' => $rule['name'], 'slug' => $slug, 'type' => 'select', 'has_archives' => false ) );
			if ( is_wp_error( $id ) ) {
				$this->log( 'attribute_failed', sprintf( '%s: %s', $rule['name'], $id->get_error_message() ) );
				return '';
			}
			IdMap::set( $this->run_id, 'attribute', $key, (int) $id, true );
			$this->count( 'attribute', 'created' );
		} elseif ( ! IdMap::get( 'attribute', $key ) ) {
			IdMap::set( $this->run_id, 'attribute', $key, (int) $id, false );
		}
		$tax = wc_attribute_taxonomy_name( $slug );
		if ( ! taxonomy_exists( $tax ) ) { // created in this request: WordPress doesn't know it yet
			register_taxonomy( $tax, array( 'product', 'product_variation' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
		}
		return $tax;
	}

	/**
	 * Where an old attribute value goes. Returns [taxonomy or '', term id or local value] or null to drop it.
	 */
	public function attribute_value( $key, array $rule, $tax, $opt ) {
		$map = $rule['values'] ?? array();
		$v   = null;
		foreach ( $map as $old => $new ) {
			if ( Transforms::norm( $old ) === Transforms::norm( $opt ) ) {
				$v = $new;
				break;
			}
		}
		if ( '__skip' === $v ) {
			return null;
		}
		if ( 'local' === $rule['target'] ) {
			return array( '', trim( $opt ) );
		}
		if ( 'create' === $rule['target'] ) {
			return $tax ? array( $tax, $this->term( $tax, '' === (string) $v || '__create' === $v || null === $v ? trim( $opt ) : $v, true ) ) : null;
		}
		if ( null === $v || '' === $v ) {
			$this->log( 'attr_no_match', sprintf( '%s: "%s" left out', $rule['name'], $opt ) );
			return null;
		}
		if ( '__create' === $v ) {
			return array( $tax, $this->term( $tax, trim( $opt ), true ) );
		}
		$term = get_term_by( 'slug', $v, $tax );
		return $term ? array( $tax, (int) $term->term_id ) : null;
	}

	/**
	 * Finds or makes a term in an attribute taxonomy. Spellings that only differ in case
	 * or spaces end up as one term.
	 */
	private function term( $tax, $name, $may_create ) {
		$name = trim( (string) $name );
		$key  = $tax . '|' . Transforms::norm( $name );
		$id   = IdMap::get( 'term', $key );
		if ( $id && term_exists( $id, $tax ) ) {
			return $id;
		}
		foreach ( array( get_term_by( 'slug', sanitize_title( $name ), $tax ), get_term_by( 'name', $name, $tax ) ) as $t ) {
			if ( $t ) {
				return (int) $t->term_id;
			}
		}
		if ( ! $may_create ) {
			return 0;
		}
		$t = wp_insert_term( $name, $tax );
		if ( is_wp_error( $t ) ) {
			$id = (int) $t->get_error_data( 'term_exists' );
			return $id;
		}
		IdMap::set( $this->run_id, 'term', $key, (int) $t['term_id'], true );
		$this->count( 'term', 'created' );
		return (int) $t['term_id'];
	}

	/**
	 * WC_Product_Attribute objects for an old product, plus how variations name their values.
	 *
	 * @return array [attributes, variation_lookup] where lookup is attribute key => [old option => new value]
	 */
	public function product_attributes( array $old_attributes, array $taxonomies ) {
		$out    = array();
		$lookup = array();
		$pos    = 0;
		foreach ( $old_attributes as $a ) {
			$id   = empty( $a['id'] ) ? 'local:' . $a['name'] : 'global:' . ( $a['slug'] ?? '' );
			$rule = $this->mapper->attribute_rule( $id, $a['name'] );
			if ( ! $rule || 'skip' === $rule['target'] ) {
				continue;
			}
			$key = $this->mapper->attribute_key( $id, $a['name'] );
			$tax = $taxonomies[ $key ] ?? '';
			$opts = array();
			foreach ( $a['options'] as $opt ) {
				$r = $this->attribute_value( $key, $rule, $tax, $opt );
				if ( ! $r || ! $r[1] ) {
					continue;
				}
				$opts[ $opt ] = $r[1];
			}
			if ( ! $opts ) {
				continue;
			}
			$attr = new \WC_Product_Attribute();
			if ( 'local' === $rule['target'] || ! $tax ) {
				$attr->set_id( 0 );
				$attr->set_name( $a['name'] );
				$attr->set_options( array_values( array_unique( $opts ) ) );
				$name                = sanitize_title( $a['name'] );
				$lookup[ $a['name'] ] = array( 'key' => $name, 'values' => $opts );
			} else {
				$attr->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
				$attr->set_name( $tax );
				$attr->set_options( array_values( array_unique( array_map( 'intval', $opts ) ) ) );
				$slugs = array();
				foreach ( $opts as $old => $term_id ) {
					$t              = get_term( $term_id, $tax );
					$slugs[ $old ] = $t && ! is_wp_error( $t ) ? $t->slug : '';
				}
				$lookup[ $a['name'] ] = array( 'key' => $tax, 'values' => $slugs );
			}
			$attr->set_position( $pos++ );
			$attr->set_visible( ! empty( $a['visible'] ) );
			$attr->set_variation( ! empty( $a['variation'] ) );
			$out[ $attr->get_name() ] = $attr;
		}
		return array( $out, $lookup );
	}

	// ---------- Products ----------

	/**
	 * Creates or updates one product (not its variations or images).
	 *
	 * @param array $p           Old product from wc/v3/products.
	 * @param array $cat_ids     old category id => new term id (0 = skipped).
	 * @param array $taxonomies  attribute mapping key => taxonomy.
	 * @param array $seen_skus   SKUs used so far in this run, for the -2 rule.
	 * @return array|null [new id, variation lookup] or null when it failed.
	 */
	public function product( array $p, array $cat_ids, array $taxonomies, array &$seen_skus ) {
		$type    = in_array( $p['type'], array( 'simple', 'variable', 'grouped', 'external' ), true ) ? $p['type'] : 'simple';
		$new_id  = IdMap::get( 'product', $p['id'] );
		$created = false;
		$product = $new_id ? wc_get_product( $new_id ) : null;
		if ( $new_id && ! $product ) { // deleted by hand since the last run
			IdMap::forget( 'product', $p['id'] );
			$new_id = 0;
		}
		$sku = $this->sku( (string) $p['sku'], (int) $p['id'], $seen_skus );
		if ( ! $product && '' !== $sku && 'update' === $this->mapping['settings']['existing'] ) {
			$match = wc_get_product_id_by_sku( $sku );
			if ( $match ) {
				$product = wc_get_product( $match );
				IdMap::set( $this->run_id, 'product', $p['id'], $match, false );
			}
		}
		$class = \WC_Product_Factory::get_product_classname( 0, $type );
		if ( ! $product ) {
			$product = new $class();
			$created = true;
		} elseif ( $product->get_type() !== $type ) {
			$product = new $class( $product->get_id() );
		}

		$props = array(
			'name'               => wp_specialchars_decode( $p['name'] ),
			'status'             => in_array( $p['status'], array( 'publish', 'draft', 'pending', 'private' ), true ) ? $p['status'] : 'draft',
			'featured'           => ! empty( $p['featured'] ),
			'catalog_visibility' => $p['catalog_visibility'] ?? 'visible',
			'description'        => $p['description'] ?? '',
			'short_description'  => $p['short_description'] ?? '',
			'menu_order'         => (int) ( $p['menu_order'] ?? 0 ),
			'reviews_allowed'    => ! empty( $p['reviews_allowed'] ),
			'purchase_note'      => $p['purchase_note'] ?? '',
			'tax_status'         => $p['tax_status'] ?? 'taxable',
			'tax_class'          => $p['tax_class'] ?? '',
			'sold_individually'  => ! empty( $p['sold_individually'] ),
			'virtual'            => ! empty( $p['virtual'] ),
			'weight'             => $p['weight'] ?? '',
			'length'             => $p['dimensions']['length'] ?? '',
			'width'              => $p['dimensions']['width'] ?? '',
			'height'             => $p['dimensions']['height'] ?? '',
		);
		if ( $created && ! empty( $p['date_created_gmt'] ) ) {
			$props['date_created'] = strtotime( $p['date_created_gmt'] . ' UTC' );
		}
		if ( $created ) {
			$props['slug'] = $p['slug'];
		}
		if ( 'variable' !== $type && 'grouped' !== $type ) {
			$props += $this->price_props( $p );
		}
		if ( 'external' === $type ) {
			$props['product_url'] = $p['external_url'] ?? '';
			$props['button_text'] = $p['button_text'] ?? '';
		} else {
			$props += $this->stock_props( $p );
		}
		$product->set_props( $props );
		$this->set_sku( $product, $sku, $p );
		if ( ! empty( $p['shipping_class'] ) ) {
			$sc = get_term_by( 'slug', $p['shipping_class'], 'product_shipping_class' );
			$product->set_shipping_class_id( $sc ? $sc->term_id : 0 );
		}

		$cats = array();
		foreach ( $p['categories'] as $c ) {
			if ( ! empty( $cat_ids[ $c['id'] ] ) ) {
				$cats[] = $cat_ids[ $c['id'] ];
			}
		}
		$product->set_category_ids( array_values( array_unique( $cats ) ) );
		$tags = array();
		foreach ( $p['tags'] ?? array() as $t ) {
			$tid = $this->tag( $t );
			if ( $tid ) {
				$tags[] = $tid;
			}
		}
		$product->set_tag_ids( $tags );

		list( $attributes, $lookup ) = $this->product_attributes( $p['attributes'], $taxonomies );
		$product->set_attributes( $attributes );

		// Mapped custom fields that are product properties.
		$plan  = $this->mapper->product( $p );
		$later = array();
		foreach ( $plan['fields'] as $f ) {
			if ( 0 === strpos( $f['target'], 'core:' ) ) {
				$setter = 'set_' . substr( $f['target'], 5 );
				if ( is_callable( array( $product, $setter ) ) ) {
					try {
						$product->$setter( $f['raw'] );
					} catch ( \WC_Data_Exception $e ) {
						$this->log( 'field_failed', sprintf( '#%d %s: %s', $p['id'], $f['old'], $e->getMessage() ) );
					}
				}
			} else {
				$later[] = $f;
			}
		}

		$product->update_meta_data( '_relaunch_old_id', (int) $p['id'] );
		if ( $created ) {
			$product->update_meta_data( '_relaunch_run', $this->run_id );
		}
		try {
			$id = $product->save();
		} catch ( \Exception $e ) {
			$this->log( 'product_failed', sprintf( '#%d %s: %s', $p['id'], $p['name'], $e->getMessage() ) );
			return null;
		}
		if ( ! $id ) {
			$this->log( 'product_failed', sprintf( '#%d %s', $p['id'], $p['name'] ) );
			return null;
		}
		if ( $created ) {
			IdMap::set( $this->run_id, 'product', $p['id'], $id, true );
		}
		$this->count( 'product', $created ? 'created' : 'updated' );
		foreach ( $later as $f ) {
			$this->custom_field( $id, $f['target'], $f['raw'] );
		}
		return array( $id, $lookup );
	}

	private function price_props( array $p ) {
		$props = array(
			'regular_price' => $p['regular_price'] ?? '',
			'sale_price'    => $p['sale_price'] ?? '',
		);
		foreach ( array( 'date_on_sale_from', 'date_on_sale_to' ) as $k ) {
			$props[ $k ] = ! empty( $p[ $k . '_gmt' ] ) ? strtotime( $p[ $k . '_gmt' ] . ' UTC' ) : null;
		}
		return $props;
	}

	private function stock_props( array $p ) {
		$manage = ! empty( $p['manage_stock'] ) && 'parent' !== $p['manage_stock'];
		return array(
			'manage_stock'   => $manage,
			'stock_quantity' => $manage ? (int) $p['stock_quantity'] : null,
			'backorders'     => $p['backorders'] ?? 'no',
			'stock_status'   => $p['stock_status'] ?? 'instock',
		);
	}

	/**
	 * The -2 rule for SKUs that appear twice on the old store.
	 */
	private function sku( $sku, $old_id, array &$seen ) {
		if ( '' === $sku ) {
			return '';
		}
		if ( isset( $seen[ $sku ] ) && $seen[ $sku ] !== $old_id && 'suffix' === $this->mapping['settings']['duplicate_sku'] ) {
			$n = 2;
			while ( isset( $seen[ "$sku-$n" ] ) ) {
				$n++;
			}
			$this->log( 'sku_suffixed', sprintf( '#%d: %s became %s', $old_id, $sku, "$sku-$n" ) );
			$sku = "$sku-$n";
		}
		$seen[ $sku ] = $old_id;
		return $sku;
	}

	private function set_sku( \WC_Product $product, $sku, array $p ) {
		try {
			$product->set_sku( $sku );
		} catch ( \WC_Data_Exception $e ) {
			$this->log( 'sku_taken', sprintf( '#%d %s: SKU %s is already used on the new store, left empty', $p['id'], $p['name'], $sku ) );
			$product->set_sku( '' );
		}
	}

	/**
	 * ACF fields through ACF (so its field reference is set), other custom fields as post meta.
	 */
	private function custom_field( $post_id, $target, $value ) {
		if ( 0 === strpos( $target, 'tax:' ) ) {
			$tax = substr( $target, 4 );
			$ids = array();
			foreach ( array_filter( array_map( 'trim', explode( ',', (string) $value ) ), 'strlen' ) as $name ) {
				$ids[] = $this->term( $tax, $name, true );
			}
			wp_set_object_terms( $post_id, array_values( array_filter( $ids ) ), $tax );
			return;
		}
		if ( 0 === strpos( $target, 'acf:' ) ) {
			$t = Targets::get( $target );
			if ( $t && 'date_picker' === $t['type'] && is_string( $value ) ) {
				$value = str_replace( '-', '', $value ); // ACF stores dates as Ymd
			}
			if ( $t && 'true_false' === $t['type'] ) {
				$value = $value ? 1 : 0;
			}
			if ( function_exists( 'update_field' ) ) {
				update_field( substr( $target, 4 ), $value, $post_id );
			} elseif ( $t ) {
				update_post_meta( $post_id, $t['name'], $value );
				update_post_meta( $post_id, '_' . $t['name'], substr( $target, 4 ) );
			}
			return;
		}
		if ( 0 === strpos( $target, 'meta:' ) ) {
			update_post_meta( $post_id, substr( $target, 5 ), $value );
		}
	}

	/**
	 * Creates or updates one variation.
	 *
	 * @param array $v      Old variation from wc/v3/products/{id}/variations.
	 * @param array $lookup From product(): old attribute name => key and values.
	 */
	public function variation( array $v, $parent_id, array $lookup, array &$seen_skus ) {
		$new_id    = IdMap::get( 'variation', $v['id'] );
		$variation = $new_id ? wc_get_product( $new_id ) : null;
		$created   = ! $variation;
		if ( $created ) {
			$variation = new \WC_Product_Variation();
		}
		$attrs = array();
		foreach ( $v['attributes'] as $a ) {
			if ( ! isset( $lookup[ $a['name'] ] ) ) {
				continue;
			}
			$l   = $lookup[ $a['name'] ];
			$val = '';
			foreach ( $l['values'] as $old => $new ) {
				if ( Transforms::norm( $old ) === Transforms::norm( $a['option'] ) ) {
					$val = $new;
					break;
				}
			}
			$attrs[ $l['key'] ] = (string) $val;
		}
		$props = array(
			'parent_id'   => $parent_id,
			'status'      => 'private' === ( $v['status'] ?? '' ) ? 'private' : 'publish',
			'description' => $v['description'] ?? '',
			'menu_order'  => (int) ( $v['menu_order'] ?? 0 ),
			'tax_class'   => $v['tax_class'] ?? 'parent',
			'virtual'     => ! empty( $v['virtual'] ),
			'weight'      => $v['weight'] ?? '',
			'length'      => $v['dimensions']['length'] ?? '',
			'width'       => $v['dimensions']['width'] ?? '',
			'height'      => $v['dimensions']['height'] ?? '',
		) + $this->price_props( $v ) + $this->stock_props( $v );
		$variation->set_props( $props );
		$variation->set_attributes( $attrs );
		$this->set_sku( $variation, $this->sku( (string) $v['sku'], (int) $v['id'], $seen_skus ), array( 'id' => $v['id'], 'name' => 'variation' ) );
		$variation->update_meta_data( '_relaunch_old_id', (int) $v['id'] );
		if ( $created ) {
			$variation->update_meta_data( '_relaunch_run', $this->run_id );
		}
		try {
			$id = $variation->save();
		} catch ( \Exception $e ) {
			$this->log( 'variation_failed', sprintf( '#%d: %s', $v['id'], $e->getMessage() ) );
			return 0;
		}
		if ( $created ) {
			IdMap::set( $this->run_id, 'variation', $v['id'], $id, true );
		}
		$this->count( 'variation', $created ? 'created' : 'updated' );
		return $id;
	}

	// ---------- Images ----------

	/**
	 * Downloads one old image (or reuses it) and returns the new attachment id, 0 when it failed.
	 *
	 * @param array $img id, src, name, alt from the REST API.
	 */
	/**
	 * A file name WordPress accepts. CDN URLs often have no extension ("/img/8f3a?w=800") or one
	 * that doesn't match what they serve (a .jpg URL that returns WebP); the content type decides.
	 */
	public static function image_filename( $url, $content_type ) {
		$base = sanitize_file_name( rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) );
		$type = strtolower( trim( explode( ';', $content_type )[0] ) );
		$exts = array( 'image/jpeg' => 'jpg', 'image/jpg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/avif' => 'avif', 'image/heic' => 'heic', 'image/svg+xml' => 'svg', 'image/bmp' => 'bmp', 'image/tiff' => 'tif' );
		$want = $exts[ $type ] ?? '';
		$name = pathinfo( $base, PATHINFO_FILENAME );
		$ext  = strtolower( pathinfo( $base, PATHINFO_EXTENSION ) );
		if ( '' === $name ) {
			$name = 'image-' . substr( md5( $url ), 0, 8 );
		}
		if ( '' === $want || $ext === $want || ( 'jpg' === $want && 'jpeg' === $ext ) ) {
			return '' !== $ext ? "$name.$ext" : $name . '.' . ( $want ? $want : 'jpg' );
		}
		return "$name.$want";
	}

	public function image( array $img, $parent_id, $label ) {
		$old_key = ! empty( $img['id'] ) ? (string) $img['id'] : md5( $img['src'] );
		$known   = IdMap::get( 'image', $old_key );
		if ( $known && get_post( $known ) ) {
			return $known;
		}
		$url = $img['src'];
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp  = wp_tempnam( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
		$args = array( 'timeout' => 60, 'stream' => true, 'filename' => $tmp, 'redirection' => 3 );
		// The old store itself passed the connect check (which allows local test stores);
		// other hosts, like a CDN, go through WordPress's safe request.
		$res = wp_parse_url( $url, PHP_URL_HOST ) === $this->source_host ? wp_remote_get( $url, $args ) : wp_safe_remote_get( $url, $args );
		$ok  = ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res )
			&& 0 === stripos( (string) wp_remote_retrieve_header( $res, 'content-type' ), 'image/' );
		if ( ! $ok ) {
			@unlink( $tmp ); // phpcs:ignore
			$code = (int) wp_remote_retrieve_response_code( $res );
			$why  = is_wp_error( $res ) ? $res->get_error_message() : ( 200 === $code ? '404' : $code ); // 200 without an image is WordPress's "guessed" page
			$this->log( 'image_missing', sprintf( '%s · %s (%s)', $label, wp_parse_url( $url, PHP_URL_PATH ), $why ) );
			return 0;
		}

		// Same file already in the media library (from an earlier run or another product)?
		$hash = md5_file( $tmp );
		$same = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => 1, 'meta_key' => '_relaunch_hash', 'meta_value' => $hash ) ); // phpcs:ignore
		if ( $same ) {
			@unlink( $tmp ); // phpcs:ignore
			IdMap::set( $this->run_id, 'image', $old_key, (int) $same[0], false );
			$this->count( 'image', 'reused' );
			return (int) $same[0];
		}

		$file = array( 'name' => self::image_filename( $url, (string) wp_remote_retrieve_header( $res, 'content-type' ) ), 'tmp_name' => $tmp );
		$id   = media_handle_sideload( $file, $parent_id, $img['name'] ?? '' );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp ); // phpcs:ignore
			$this->log( 'image_failed', sprintf( '%s · %s: %s', $label, $url, $id->get_error_message() ) );
			return 0;
		}
		update_post_meta( $id, '_relaunch_hash', $hash );
		update_post_meta( $id, '_relaunch_run', $this->run_id );
		if ( ! empty( $img['alt'] ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $img['alt'] ) );
		}
		IdMap::set( $this->run_id, 'image', $old_key, (int) $id, true );
		$this->count( 'image', 'created' );
		return (int) $id;
	}
}
