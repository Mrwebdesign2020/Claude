<?php
/**
 * The simplified product editor (Figma screens 08 and 09) on the standard edit screen.
 *
 * WordPress still renders post.php with every meta box and field. The plugin
 * hides the boxes it replaces and draws cards that read and write those same
 * fields, so saving goes through WordPress and WooCommerce as usual and other
 * plugins' boxes keep working under "More settings".
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Products;

use SimplifiedAdmin\Plugin;
use SimplifiedAdmin\Variations\Editor as VariationsEditor;
use SimplifiedAdmin\Variations\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the product editor into post.php and post-new.php for products.
 */
final class ProductEditor {

	/** User meta: "1" when the user switched back to the classic product screen. */
	public const USER_META = 'sawc_classic_product_editor';

	private const ACTION = 'sawc_toggle_product_editor';

	/** Product types the cards know how to edit. Other types keep the classic screen. */
	private const TYPES = array( 'simple', 'variable' );

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'toggle' ) );
		add_action( 'rest_api_init', array( new RestController(), 'register_routes' ) );

		if ( ! Plugin::woocommerce_active() ) {
			return;
		}
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'edit_form_top', array( $this, 'print_header' ) );
		add_action( 'edit_form_after_editor', array( $this, 'print_roots' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'sawc_variations_boot_data', array( $this, 'embed_variations' ) );
	}

	/**
	 * Whether the current user wants the simplified product editor.
	 */
	public function wanted(): bool {
		$wanted = '1' !== get_user_meta( get_current_user_id(), self::USER_META, true );

		/**
		 * Filters whether the simplified product editor replaces the classic product screen.
		 *
		 * @param bool $wanted Whether the editor is on for the current user.
		 */
		return (bool) apply_filters( 'sawc_product_editor_active', $wanted );
	}

	/**
	 * Whether the product being edited on this request gets the simplified editor.
	 */
	public function active(): bool {
		static $active = null;
		if ( null !== $active ) {
			return $active;
		}
		$active = false;
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type || 'post' !== $screen->base || ! $this->wanted() ) {
			return false;
		}
		$product = $this->product();
		$active  = $product && in_array( $product->get_type(), self::TYPES, true );
		return $active;
	}

	/**
	 * The product on this edit screen.
	 *
	 * @return \WC_Product|null
	 */
	private function product() {
		global $post;
		if ( ! $post instanceof \WP_Post || 'product' !== $post->post_type ) {
			return null;
		}
		$product = wc_get_product( $post->ID );
		return $product instanceof \WC_Product ? $product : null;
	}

	/**
	 * Marks the screen so the stylesheet only applies here.
	 *
	 * @param string $classes Space-separated body classes.
	 */
	public function body_class( $classes ) {
		return $this->active() ? $classes . ' sawc-product-editor' : $classes;
	}

	/**
	 * Prints where the page header mounts, or on the classic screen the way back.
	 *
	 * @param \WP_Post $post Post being edited.
	 */
	public function print_header( $post ): void {
		if ( ! $post instanceof \WP_Post || 'product' !== $post->post_type ) {
			return;
		}
		if ( $this->active() ) {
			echo '<div id="sawc-product-header" class="sawc-product-header-root"></div>';
			return;
		}
		$product = wc_get_product( $post->ID );
		if ( $product && in_array( $product->get_type(), self::TYPES, true ) && ! $this->wanted() ) {
			printf(
				'<p class="sawc-switch-editor"><a href="%s">%s</a></p>',
				esc_url( $this->toggle_url() ),
				esc_html__( 'Use the simplified product editor', 'simplified-admin-for-woocommerce' )
			);
		}
	}

	/**
	 * Prints where the cards mount, below the title and description.
	 *
	 * @param \WP_Post $post Post being edited.
	 */
	public function print_roots( $post ): void {
		if ( ! $post instanceof \WP_Post || ! $this->active() ) {
			return;
		}
		echo '<div id="sawc-product-main" class="sawc-product-main"></div>';
		echo '<div id="sawc-product-side" class="sawc-product-side"></div>';
	}

	/**
	 * Tells the variations editor it sits in a card of this editor.
	 *
	 * @param array $boot Variations editor boot data.
	 */
	public function embed_variations( $boot ) {
		$boot['embedded'] = $this->active();
		return $boot;
	}

	/**
	 * Switches the current user between this editor and the classic screen.
	 */
	public function toggle(): void {
		check_admin_referer( self::ACTION );
		$user_id = get_current_user_id();
		if ( '1' === get_user_meta( $user_id, self::USER_META, true ) ) {
			delete_user_meta( $user_id, self::USER_META );
		} else {
			update_user_meta( $user_id, self::USER_META, '1' );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=product' ) );
		exit;
	}

	/**
	 * URL of the switch between the editors.
	 */
	private function toggle_url(): string {
		return add_query_arg(
			array(
				'action'   => self::ACTION,
				'_wpnonce' => wp_create_nonce( self::ACTION ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Loads the editor.
	 *
	 * @param string $hook Admin page hook.
	 */
	public function enqueue( $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $this->active() ) {
			return;
		}
		$product = $this->product();
		if ( ! $product ) {
			return;
		}

		wp_enqueue_media();
		// Shared styles (inputs, popovers, chips) live in the variations stylesheet.
		$variations = Plugin::asset( 'variations' );
		wp_enqueue_style( 'sawc-variations', SAWC_URL . 'build/variations.css', array( 'wp-components' ), $variations['version'] );
		wp_style_add_data( 'sawc-variations', 'rtl', 'replace' );

		$asset = Plugin::asset( 'product' );
		wp_enqueue_style( 'sawc-product', SAWC_URL . 'build/product.css', array( 'sawc-variations' ), $asset['version'] );
		wp_style_add_data( 'sawc-product', 'rtl', 'replace' );
		wp_enqueue_script( 'sawc-product', SAWC_URL . 'build/product.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'sawc-product', 'simplified-admin-for-woocommerce' );
		wp_add_inline_script( 'sawc-product', 'window.sawcProduct = ' . wp_json_encode( $this->boot( $product, 'post-new.php' === $hook ) ) . ';', 'before' );
	}

	/**
	 * Everything the cards need that is not already in the form.
	 *
	 * @param \WC_Product $product Product being edited.
	 * @param bool        $is_new  Whether this is "Add New Product".
	 */
	private function boot( \WC_Product $product, bool $is_new ): array {
		$id   = $product->get_id();
		$post = get_post( $id );

		$images = array();
		foreach ( array_merge( array( (int) $product->get_image_id( 'edit' ) ), array_map( 'intval', $product->get_gallery_image_ids( 'edit' ) ) ) as $image_id ) {
			$url = $image_id ? (string) wp_get_attachment_image_url( $image_id, 'medium' ) : '';
			if ( '' !== $url ) {
				$images[] = array(
					'id'  => $image_id,
					'url' => $url,
				);
			}
		}

		$linked = array();
		foreach ( array(
			'upsell'    => $product->get_upsell_ids( 'edit' ),
			'crosssell' => $product->get_cross_sell_ids( 'edit' ),
		) as $kind => $ids ) {
			foreach ( $ids as $linked_id ) {
				$item = RestController::summary( (int) $linked_id );
				if ( $item ) {
					$item['kind'] = $kind;
					$linked[]     = $item;
				}
			}
		}

		$status = $post ? $post->post_status : 'draft';

		return array(
			'productId'            => $id,
			'isNew'                => $is_new || 'auto-draft' === $status,
			'status'               => $status,
			'canPublish'           => current_user_can( 'publish_products' ),
			'listUrl'              => admin_url( 'edit.php?post_type=product' ),
			'viewUrl'              => (string) get_permalink( $id ),
			'classicUrl'           => $this->toggle_url(),
			'variationsClassicUrl' => VariationsEditor::switch_url(),
			'priceText'            => RestController::plain_price( $product ),
			'duplicateUrl'         => $is_new ? '' : add_query_arg(
				array(
					'post_type' => 'product',
					'action'    => 'duplicate_product',
					'post'      => $id,
					'_wpnonce'  => wp_create_nonce( 'woocommerce-duplicate-product_' . $id ),
				),
				admin_url( 'edit.php' )
			),
			// get_delete_post_link() escapes & for HTML; this URL goes to JavaScript.
			'trashUrl'             => $is_new ? '' : html_entity_decode( (string) get_delete_post_link( $id ) ),
			'images'               => $images,
			'linked'               => $linked,
			'currency'             => array(
				'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES ),
				'position' => (string) get_option( 'woocommerce_currency_pos', 'left' ),
				'decimal'  => wc_get_price_decimal_separator(),
				'thousand' => wc_get_price_thousand_separator(),
				'decimals' => wc_get_price_decimals(),
			),
			'taxes'                => array(
				'enabled' => wc_tax_enabled(),
				'classes' => wc_tax_enabled() ? self::tax_classes() : array(),
			),
			'shipping'             => array(
				'classes'       => Store::shipping_classes(),
				'weightUnit'    => (string) get_option( 'woocommerce_weight_unit', 'kg' ),
				'dimensionUnit' => (string) get_option( 'woocommerce_dimension_unit', 'cm' ),
			),
			'lowStock'             => (int) get_option( 'woocommerce_notify_low_stock_amount', 2 ),
			'site'                 => array(
				'name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'url'  => home_url( '/' ),
				'base' => self::product_base(),
			),
			'analytics'            => 'yes' === get_option( 'woocommerce_analytics_enabled', 'yes' ) && ! $is_new,
		);
	}

	/**
	 * Tax classes with the rate when a class has a single one: "Standard · 21%".
	 *
	 * @return array<int, array{slug: string, label: string}>
	 */
	private static function tax_classes(): array {
		$classes = array(
			array(
				'slug'  => '',
				'label' => __( 'Standard', 'simplified-admin-for-woocommerce' ),
			),
		);
		foreach ( \WC_Tax::get_tax_class_slugs() as $index => $slug ) {
			$names     = \WC_Tax::get_tax_classes();
			$classes[] = array(
				'slug'  => (string) $slug,
				'label' => (string) ( $names[ $index ] ?? $slug ),
			);
		}
		foreach ( $classes as &$class ) {
			$rates = \WC_Tax::get_rates_for_tax_class( $class['slug'] );
			$rates = array_unique(
				array_map(
					static function ( $rate ) {
						return (float) $rate->tax_rate;
					},
					$rates
				)
			);
			if ( 1 === count( $rates ) ) {
				$class['label'] .= ' · ' . wc_format_decimal( reset( $rates ), '' ) . '%';
			}
		}
		return $classes;
	}

	/**
	 * The product permalink base, for the search engine preview: "products".
	 */
	private static function product_base(): string {
		$permalinks = wc_get_permalink_structure();
		return trim( (string) ( $permalinks['product_rewrite_slug'] ?? 'product' ), '/' );
	}
}
