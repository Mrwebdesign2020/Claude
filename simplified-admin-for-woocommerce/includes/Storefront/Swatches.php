<?php
/**
 * Colour and button swatches on the product page (Figma screens 04–06).
 *
 * WooCommerce's own variation selects stay in the form: the swatches sit next
 * to them and change them, so WooCommerce's variation script, the cart and
 * other plugins keep working, in classic and block themes alike. Without
 * JavaScript the selects simply show as before.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Storefront;

use SimplifiedAdmin\Options;
use SimplifiedAdmin\Variations\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Renders swatches and the data the swatch script needs.
 */
final class Swatches {

	/**
	 * Editor attribute data per product, keyed by storage key.
	 *
	 * @var array<int, array<string, array>>
	 */
	private array $attributes = array();

	/**
	 * Products on this page that got swatches.
	 *
	 * @var array<int, true>
	 */
	private array $rendered = array();

	/**
	 * Hooks the swatches in on the front end.
	 */
	public function register(): void {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( $this, 'render' ), 20, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'variation_data' ), 20, 3 );
		add_action( 'woocommerce_after_variations_form', array( $this, 'print_data' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Swatch plugins that draw over the same variation selects, by a constant they define.
	 */
	private const OTHER_PLUGINS = array(
		'WOO_VARIATION_SWATCHES_PLUGIN_VERSION' => 'Variation Swatches for WooCommerce',
		'YITH_WCCL'                             => 'YITH WooCommerce Color and Label Variations',
		'CFVSW_VER'                             => 'Variation Swatches for WooCommerce by CartFlows',
		'WPCVS_VERSION'                         => 'WPC Variation Swatches',
	);

	/**
	 * Name of another active swatch plugin, or '' when there is none.
	 * Two swatch plugins on one select fight over it, so ours steps aside.
	 */
	public static function other_plugin(): string {
		$found = '';
		foreach ( self::OTHER_PLUGINS as $constant => $name ) {
			if ( defined( $constant ) ) {
				$found = $name;
				break;
			}
		}
		/**
		 * Filters the name of another swatch plugin that makes ours step aside.
		 * Return '' to show our swatches anyway.
		 *
		 * @param string $found Plugin name, or ''.
		 */
		return (string) apply_filters( 'sawc_other_swatch_plugin', $found );
	}

	/**
	 * Whether swatches are switched on in Settings › Simplified Admin.
	 */
	private function enabled(): bool {
		$enabled = Options::swatches()['enabled'] && '' === self::other_plugin();
		return (bool) apply_filters( 'sawc_swatches_enabled', $enabled );
	}

	/**
	 * Registers the script and stylesheet; they load once a product shows swatches.
	 */
	public function register_assets(): void {
		$asset_file = SAWC_DIR . 'build/swatches.asset.php';
		$asset      = file_exists( $asset_file ) ? require $asset_file : array(
			'dependencies' => array(),
			'version'      => SAWC_VERSION,
		);
		$deps       = array_unique( array_merge( $asset['dependencies'], array( 'jquery', 'wc-add-to-cart-variation' ) ) );

		wp_register_script( 'sawc-swatches', SAWC_URL . 'build/swatches.js', $deps, $asset['version'], true );
		wp_register_style( 'sawc-swatches', SAWC_URL . 'build/swatches.css', array(), $asset['version'] );
		wp_style_add_data( 'sawc-swatches', 'rtl', 'replace' );
	}

	/**
	 * Adds swatches after WooCommerce's select for one attribute.
	 *
	 * @param string $html Select markup.
	 * @param array  $args wc_dropdown_variation_attribute_options() arguments.
	 * @return string
	 */
	public function render( $html, $args ): string {
		$html    = (string) $html;
		$product = $args['product'] ?? null;
		if ( ! $product instanceof \WC_Product || ! $this->enabled() ) {
			return $html;
		}

		$name      = (string) ( $args['attribute'] ?? '' );
		$attribute = $this->attribute( $product, $name );
		$options   = array_map( 'strval', (array) ( $args['options'] ?? array() ) );
		if ( ! $attribute || ! $options ) {
			return $html;
		}

		$values  = SwatchModel::ordered_values( $attribute['values'], $options );
		$display = (string) apply_filters( 'sawc_swatch_display', $attribute['display'], $name, $product );
		$after   = (int) apply_filters( 'sawc_swatches_dropdown_after', Options::swatches()['dropdown_after'], $name, $product );
		if ( ! SwatchModel::use_swatches( $display, count( $values ), $after ) ) {
			return $html;
		}

		$field    = (string) ( $args['name'] ?? '' );
		$field    = '' !== $field ? $field : 'attribute_' . sanitize_title( $name );
		$selected = (string) ( $args['selected'] ?? '' );
		$label    = wc_attribute_label( $name, $product );

		$buttons = '';
		foreach ( $values as $value ) {
			$buttons .= $this->swatch( $value, $display, $value['key'] === $selected );
		}

		$this->rendered[ $product->get_id() ] = true;
		wp_enqueue_script( 'sawc-swatches' );
		wp_enqueue_style( 'sawc-swatches' );

		return sprintf(
			'<div class="sawc-swatch-field">%1$s<div class="sawc-swatches sawc-swatches--%2$s" role="radiogroup" aria-label="%3$s" data-field="%4$s" hidden>%5$s</div><p class="sawc-swatch-note" aria-live="polite" hidden></p></div>',
			$html,
			esc_attr( $display ),
			esc_attr( $label ),
			esc_attr( $field ),
			$buttons
		);
	}

	/**
	 * One swatch button.
	 *
	 * @param array  $value    Value from the editor data.
	 * @param string $display  color or buttons.
	 * @param bool   $selected Whether it is the selected value.
	 */
	private function swatch( array $value, string $display, bool $selected ): string {
		$key   = (string) $value['key'];
		$label = (string) ( $value['label'] ?? $key );
		$inner = '';
		$class = 'sawc-swatch';

		$image = (int) ( $value['image_id'] ?? 0 );
		$color = (string) ( $value['color'] ?? '' );
		if ( 'color' === $display && $image ) {
			$class .= ' sawc-swatch--image';
			$inner  = '<span class="sawc-swatch__fill">' . wp_get_attachment_image( $image, 'thumbnail', false, array( 'alt' => '' ) ) . '</span>';
		} elseif ( 'color' === $display && '' !== $color ) {
			$class .= ' sawc-swatch--color' . ( SwatchModel::is_light( $color ) ? ' is-light' : '' );
			$inner  = '<span class="sawc-swatch__fill" style="background-color:' . esc_attr( $color ) . '"></span>';
		} else {
			$class .= ' sawc-swatch--text';
			$inner  = '<span class="sawc-swatch__text">' . esc_html( $label ) . '</span>';
		}

		return sprintf(
			'<button type="button" class="%1$s" role="radio" aria-checked="%2$s" tabindex="-1" data-value="%3$s" data-label="%4$s" aria-label="%4$s">%5$s</button>',
			esc_attr( $class ),
			$selected ? 'true' : 'false',
			esc_attr( $key ),
			esc_attr( $label ),
			$inner
		);
	}

	/**
	 * The editor's data for one attribute of a product.
	 *
	 * @param \WC_Product $product Variable product.
	 * @param string      $name    Attribute name as WooCommerce passes it: pa_color, or a custom name.
	 * @return array|null
	 */
	private function attribute( \WC_Product $product, string $name ): ?array {
		$id = $product->get_id();
		if ( ! isset( $this->attributes[ $id ] ) ) {
			$this->attributes[ $id ] = array();
			foreach ( Store::read( $product, false )['attributes'] as $attribute ) {
				$this->attributes[ $id ][ (string) $attribute['uid'] ] = $attribute;
			}
		}
		$key = taxonomy_exists( $name ) ? $name : sanitize_title( $name );
		return $this->attributes[ $id ][ $key ] ?? null;
	}

	/**
	 * Adds stock details to each variation the variation script receives.
	 *
	 * @param array                 $data      Variation data.
	 * @param \WC_Product           $product   Parent product.
	 * @param \WC_Product_Variation $variation Variation.
	 * @return array
	 */
	public function variation_data( $data, $product, $variation ): array {
		$data = (array) $data;
		if ( ! $variation instanceof \WC_Product_Variation || ! $this->enabled() ) {
			return $data;
		}
		$stock             = $variation->managing_stock() ? (int) $variation->get_stock_quantity() : null;
		$data['sawc_low']  = SwatchModel::is_low( $stock, (int) wc_get_low_stock_amount( $variation ) );
		$data['sawc_left'] = $stock;

		// No photo of its own: show the first photo of its colour, not the product's main photo.
		$photo = $variation->get_image_id( 'edit' ) ? 0 : $this->value_photo( $variation );
		if ( $photo ) {
			$data['image']    = wc_get_product_attachment_props( $photo );
			$data['image_id'] = $photo;
		}
		return $data;
	}

	/**
	 * First gallery photo of a value the variation has, such as its colour.
	 *
	 * @param \WC_Product_Variation $variation Variation.
	 */
	private function value_photo( \WC_Product_Variation $variation ): int {
		$parent = wc_get_product( $variation->get_parent_id() );
		if ( ! $parent instanceof \WC_Product ) {
			return 0;
		}
		foreach ( $variation->get_attributes() as $name => $value ) {
			$attribute = $this->attribute( $parent, (string) $name );
			foreach ( $attribute['values'] ?? array() as $entry ) {
				if ( (string) $entry['key'] === (string) $value && ! empty( $entry['gallery'][0]['id'] ) ) {
					return (int) $entry['gallery'][0]['id'];
				}
			}
		}
		return 0;
	}

	/**
	 * Prints what the script needs after the variations form: stock per
	 * combination, each colour's photos and the texts.
	 */
	public function print_data(): void {
		global $product;
		if ( ! $product instanceof \WC_Product_Variable || empty( $this->rendered[ $product->get_id() ] ) ) {
			return;
		}

		$settings = Options::swatches();
		$data     = array(
			'product'    => $product->get_id(),
			'variants'   => $this->variants( $product ),
			'galleries'  => $this->galleries( $product ),
			'reserved'   => $this->reserved_query_vars(),
			'mobileBar'  => (bool) apply_filters( 'sawc_swatches_mobile_bar', $settings['mobile_bar'], $product ),
			'strings'    => $this->strings(),
			'priceLabel' => wp_strip_all_tags( wc_price( (float) $product->get_variation_price( 'min', true ) ) ),
		);

		printf(
			'<script type="application/json" class="sawc-swatch-data">%s</script>',
			wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE )
		);
	}

	/**
	 * Every combination with whether it can be bought now. Kept small, so it
	 * works for products whose variations WooCommerce loads on demand.
	 *
	 * @param \WC_Product_Variable $product Product.
	 * @return array<int, array{a: array<string, string>, s: bool}>
	 */
	private function variants( \WC_Product_Variable $product ): array {
		$out = array();
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof \WC_Product_Variation || 'publish' !== $variation->get_status() ) {
				continue;
			}
			$attributes = array();
			foreach ( $variation->get_variation_attributes() as $field => $value ) {
				$attributes[ (string) $field ] = (string) $value;
			}
			$out[] = array(
				'a' => $attributes,
				's' => $variation->is_in_stock() && $variation->is_purchasable(),
			);
		}
		return $out;
	}

	/**
	 * Gallery markup per value that has its own photos, plus the product's own.
	 *
	 * @param \WC_Product_Variable $product Product.
	 * @return array{default: string, values: array<string, array<string, array{html: string, label: string}>>}
	 */
	private function galleries( \WC_Product_Variable $product ): array {
		$values = array();
		foreach ( $this->attributes[ $product->get_id() ] ?? array() as $attribute ) {
			$field = 'attribute_' . ( '' !== $attribute['taxonomy'] ? $attribute['taxonomy'] : sanitize_title( $attribute['name'] ) );
			foreach ( $attribute['values'] as $value ) {
				$ids = array_map( 'intval', array_column( (array) ( $value['gallery'] ?? array() ), 'id' ) );
				if ( $ids ) {
					$values[ $field ][ (string) $value['key'] ] = array(
						'html'  => $this->gallery_html( $ids ),
						'label' => (string) $value['label'],
					);
				}
			}
		}

		$default = array_filter( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ) );

		return array(
			'default' => $values ? $this->gallery_html( $default ) : '',
			'values'  => $values,
		);
	}

	/**
	 * Slides in WooCommerce's gallery markup, so the theme's gallery script shows them.
	 *
	 * @param int[] $ids Attachment IDs; the first is the main image.
	 */
	private function gallery_html( array $ids ): string {
		if ( ! $ids ) {
			return wc_get_gallery_image_html( 0, true );
		}
		$html = '';
		foreach ( array_values( $ids ) as $index => $id ) {
			$html .= wc_get_gallery_image_html( $id, 0 === $index );
		}
		return $html;
	}

	/**
	 * Query vars WordPress already uses; attributes with these names keep their long URL name.
	 *
	 * @return string[]
	 */
	private function reserved_query_vars(): array {
		global $wp;
		$vars = $wp instanceof \WP && is_array( $wp->public_query_vars ) ? $wp->public_query_vars : array();
		return array_values( array_unique( array_merge( $vars, array( 'p', 'page', 'name', 'product', 'add-to-cart', 'quantity', 'variation_id' ) ) ) );
	}

	/**
	 * Texts for the script. %s placeholders are filled in there.
	 *
	 * @return array<string, string>
	 */
	private function strings(): array {
		return array(
			/* translators: %s: value, for example "Black". */
			'inStock'         => __( '%s · in stock', 'simplified-admin-for-woocommerce' ),
			/* translators: %s: the other choice, for example "Sand". */
			'soldOutIn'       => __( 'Sold out in %s', 'simplified-admin-for-woocommerce' ),
			/* translators: %s: values where it is available, for example "Black, White". */
			'availableIn'     => __( 'available in %s', 'simplified-admin-for-woocommerce' ),
			/* translators: %s: value. */
			'soldOut'         => __( '%s · sold out', 'simplified-admin-for-woocommerce' ),
			/* translators: %s: value. */
			'notOffered'      => __( '%s · not available with this choice', 'simplified-admin-for-woocommerce' ),
			/* translators: 1: one value, for example "M", 2: the other choice, for example "Sand". */
			'noteSoldOutOne'  => __( '%1$s is sold out in %2$s.', 'simplified-admin-for-woocommerce' ),
			/* translators: 1: values, for example "M and XL", 2: the other choice, for example "Sand". */
			'noteSoldOutMany' => __( '%1$s are sold out in %2$s.', 'simplified-admin-for-woocommerce' ),
			/* translators: 1: number of units, 2: the chosen variation, for example "Sand / L". */
			'onlyLeft'        => __( 'Only %1$d left in %2$s', 'simplified-admin-for-woocommerce' ),
			/* translators: %s: value name. */
			'showingPhoto'    => __( 'Showing %s photos', 'simplified-admin-for-woocommerce' ),
			'and'             => __( 'and', 'simplified-admin-for-woocommerce' ),
			'chooseFirst'     => __( 'Choose options', 'simplified-admin-for-woocommerce' ),
			'addToCart'       => __( 'Add to cart', 'simplified-admin-for-woocommerce' ),
		);
	}
}
