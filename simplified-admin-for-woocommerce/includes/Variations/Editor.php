<?php
/**
 * Puts the "Attributes & variations" tab into the WooCommerce product editor.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Variations;

use SimplifiedAdmin\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the variations editor into post.php for products.
 */
final class Editor {

	/** User meta: "1" when the user switched back to WooCommerce's own editor. */
	public const USER_META = 'sawc_classic_variations';

	private const ACTION = 'sawc_toggle_variations_editor';
	private const TAB    = 'sawc_variants';
	private const PANEL  = 'sawc_variants_panel';

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( new RestController(), 'register_routes' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'toggle' ) );

		if ( ! Plugin::woocommerce_active() ) {
			return;
		}
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'tabs' ), 99 );
		add_action( 'woocommerce_product_data_panels', array( $this, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'keep_saved_attributes' ) );
		add_action( 'woocommerce_variable_product_before_variations', array( $this, 'switch_back_link' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'get_user_metadata', array( $this, 'skip_variable_product_tour' ), 10, 3 );
	}

	/**
	 * Marks WooCommerce's variable product tour as seen while this editor is on.
	 *
	 * The tour points at the Attributes and Variations tabs, which this editor hides,
	 * and its overlay would block the page.
	 *
	 * @param mixed  $value    Value to short-circuit with, or null.
	 * @param int    $user_id  User ID.
	 * @param string $meta_key Meta key being read.
	 * @return mixed
	 */
	public function skip_variable_product_tour( $value, $user_id, $meta_key ) {
		if ( 'woocommerce_admin_variable_product_tour_shown' !== $meta_key || get_current_user_id() !== (int) $user_id ) {
			return $value;
		}
		return $this->active() ? array( 'yes' ) : $value;
	}

	/**
	 * Whether the current user uses this editor (instead of WooCommerce's).
	 */
	public function active(): bool {
		$active = '1' !== get_user_meta( get_current_user_id(), self::USER_META, true );

		/**
		 * Filters whether the simplified variations editor replaces WooCommerce's.
		 *
		 * @param bool $active Whether the editor is on for the current user.
		 */
		return (bool) apply_filters( 'sawc_variations_editor_active', $active );
	}

	/**
	 * Adds our tab and hides WooCommerce's Attributes and Variations tabs for variable products.
	 *
	 * @param array $tabs Product data tabs.
	 */
	public function tabs( $tabs ) {
		if ( ! $this->active() ) {
			return $tabs;
		}

		foreach ( array( 'attribute', 'variations' ) as $key ) {
			if ( isset( $tabs[ $key ] ) ) {
				$classes               = array_diff( (array) ( $tabs[ $key ]['class'] ?? array() ), array( 'show_if_variable' ) );
				$classes[]             = 'hide_if_variable';
				$tabs[ $key ]['class'] = array_values( $classes );
			}
		}

		$tabs[ self::TAB ] = array(
			'label'    => __( 'Attributes & variations', 'simplified-admin-for-woocommerce' ),
			'target'   => self::PANEL,
			'class'    => array( 'show_if_variable' ),
			'priority' => 55,
		);
		return $tabs;
	}

	/**
	 * Prints the panel the React editor mounts into.
	 */
	public function panel(): void {
		if ( ! $this->active() ) {
			return;
		}
		printf(
			'<div id="%1$s" class="panel sawc-variants-panel hidden"><div id="sawc-variations"></div><input type="hidden" name="sawc_variants_editor" value="1" /></div>',
			esc_attr( self::PANEL )
		);
	}

	/**
	 * Our editor saves attributes through the REST API before the form submits.
	 * WooCommerce's hidden attribute fields still hold the old values, so put
	 * the saved ones back before WooCommerce writes the product.
	 *
	 * @param \WC_Product $product Product being saved from the edit form.
	 */
	public function keep_saved_attributes( $product ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the meta box nonce before this hook.
		if ( empty( $_POST['sawc_variants_editor'] ) || ! $product instanceof \WC_Product || ! $product->is_type( 'variable' ) || ! $product->get_id() ) {
			return;
		}
		$saved = wc_get_product( $product->get_id() );
		if ( $saved instanceof \WC_Product_Variable ) {
			$product->set_attributes( $saved->get_attributes() );
			$product->set_default_attributes( $saved->get_default_attributes( 'edit' ) );
		}
	}

	/**
	 * In WooCommerce's own variations panel, a link back to the simplified editor.
	 */
	public function switch_back_link(): void {
		if ( $this->active() ) {
			return;
		}
		printf(
			'<p class="sawc-switch-editor" style="padding:0 12px"><a href="%s">%s</a></p>',
			esc_url( $this->toggle_url() ),
			esc_html__( 'Use the simplified variations editor', 'simplified-admin-for-woocommerce' )
		);
	}

	/**
	 * Switches the current user between this editor and WooCommerce's.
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
		return self::switch_url();
	}

	/**
	 * URL that switches the current user between this editor and WooCommerce's.
	 */
	public static function switch_url(): string {
		return add_query_arg(
			array(
				'action'   => self::ACTION,
				'_wpnonce' => wp_create_nonce( self::ACTION ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Loads the editor on the product edit screen.
	 *
	 * @param string $hook Admin page hook.
	 */
	public function enqueue( $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'product' !== get_current_screen()->post_type || ! $this->active() ) {
			return;
		}

		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) {
			return;
		}

		wp_enqueue_media();
		$asset = Plugin::asset( 'variations' );
		wp_enqueue_style( 'sawc-variations', SAWC_URL . 'build/variations.css', array( 'wp-components' ), $asset['version'] );
		wp_style_add_data( 'sawc-variations', 'rtl', 'replace' );
		wp_enqueue_script( 'sawc-variations', SAWC_URL . 'build/variations.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'sawc-variations', 'simplified-admin-for-woocommerce' );

		$boot = array(
			'productId'     => $product->get_id(),
			'data'          => Store::read( $product ),
			'globals'       => Store::global_attributes(),
			'currency'      => array(
				'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES ),
				'position' => (string) get_option( 'woocommerce_currency_pos', 'left' ),
				'decimal'  => wc_get_price_decimal_separator(),
				'thousand' => wc_get_price_thousand_separator(),
				'decimals' => wc_get_price_decimals(),
			),
			'lowStock'      => (int) get_option( 'woocommerce_notify_low_stock_amount', 2 ),
			'maxVariations' => Store::max_variations( $product ),
			'classicUrl'    => $this->toggle_url(),
			'shipping'      => array(
				'classes'       => Store::shipping_classes(),
				'weightUnit'    => (string) get_option( 'woocommerce_weight_unit', 'kg' ),
				'dimensionUnit' => (string) get_option( 'woocommerce_dimension_unit', 'cm' ),
			),
		);
		/**
		 * Filters the data the variations editor starts with.
		 *
		 * @param array $boot Boot data.
		 */
		$boot = apply_filters( 'sawc_variations_boot_data', $boot );
		wp_add_inline_script( 'sawc-variations', 'window.sawcVariations = ' . wp_json_encode( $boot ) . ';', 'before' );
	}
}
