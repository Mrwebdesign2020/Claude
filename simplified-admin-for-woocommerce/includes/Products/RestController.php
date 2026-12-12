<?php
/**
 * REST endpoints for the product editor and the Products list.
 *
 * GET  /sawc/v1/products/search        Products to link as upsells or cross-sells.
 * POST /sawc/v1/products/{id}/quick    Price or stock edited in the Products list.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Products;

defined( 'ABSPATH' ) || exit;

/**
 * Small endpoints; product data is still read and written through WooCommerce's CRUD classes.
 */
final class RestController {

	public const NAMESPACE = 'sawc/v1';

	/**
	 * Registers the routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/products/search',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'search' ),
				'permission_callback' => static fn() => current_user_can( 'edit_products' ),
				'args'                => array(
					'search'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'exclude' => array( // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A REST argument, not a query.
						'type'    => 'array',
						'items'   => array( 'type' => 'integer' ),
						'default' => array(),
					),
				),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/products/(?P<id>\d+)/quick',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'quick' ),
				'permission_callback' => static function ( \WP_REST_Request $request ) {
					$id = (int) $request['id'];
					return 'product' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
				},
				'args'                => array(
					'id'            => array(
						'type'     => 'integer',
						'required' => true,
					),
					'regular_price' => array( 'type' => 'string' ),
					'stock'         => array( 'type' => array( 'integer', 'null' ) ),
				),
			)
		);
	}

	/**
	 * Finds products by name or SKU.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function search( \WP_REST_Request $request ): \WP_REST_Response {
		$search  = trim( (string) $request['search'] );
		$exclude = array_map( 'intval', (array) $request['exclude'] );
		$ids     = array();

		if ( '' !== $search ) {
			$data_store = \WC_Data_Store::load( 'product' );
			$ids        = $data_store->search_products( $search, '', false, false, 20, array(), $exclude );
		} else {
			$ids = wc_get_products(
				array(
					'status'  => array( 'publish', 'private' ),
					// Fetch a few extra and drop the excluded ones below, instead of a NOT IN query.
					'limit'   => 8 + min( count( $exclude ), 50 ),
					'orderby' => 'date',
					'order'   => 'DESC',
					'type'    => array( 'simple', 'variable', 'grouped', 'external' ),
					'return'  => 'ids',
				)
			);
		}

		$items = array();
		foreach ( $ids as $id ) {
			$item = self::summary( (int) $id );
			if ( $item && ! in_array( $item['id'], $exclude, true ) ) {
				$items[] = $item;
			}
			if ( count( $items ) >= 8 ) {
				break;
			}
		}
		return rest_ensure_response( $items );
	}

	/**
	 * Saves a price or stock quantity typed into the Products list.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function quick( \WP_REST_Request $request ) {
		$product = wc_get_product( (int) $request['id'] );
		if ( ! $product || ! $product->is_type( 'simple' ) ) {
			return new \WP_Error( 'sawc_not_simple', __( 'Edit the variations of this product in the product editor.', 'simplified-admin-for-woocommerce' ), array( 'status' => 400 ) );
		}

		$params = $request->get_json_params();
		if ( array_key_exists( 'regular_price', (array) $params ) ) {
			$price = wc_format_decimal( (string) $params['regular_price'] );
			if ( '' !== (string) $params['regular_price'] && ( '' === $price || ! is_numeric( $price ) || (float) $price < 0 ) ) {
				return new \WP_Error( 'sawc_bad_price', __( 'Enter a valid price.', 'simplified-admin-for-woocommerce' ), array( 'status' => 400 ) );
			}
			$sale = $product->get_sale_price( 'edit' );
			if ( '' !== $sale && '' !== $price && (float) $sale >= (float) $price ) {
				return new \WP_Error( 'sawc_bad_price', __( 'The price must be higher than the sale price.', 'simplified-admin-for-woocommerce' ), array( 'status' => 400 ) );
			}
			$product->set_regular_price( $price );
		}
		if ( array_key_exists( 'stock', (array) $params ) ) {
			if ( null === $params['stock'] ) {
				$product->set_manage_stock( false );
			} else {
				$product->set_manage_stock( true );
				$product->set_stock_quantity( (int) $params['stock'] );
			}
		}
		$product->save();

		$product = wc_get_product( $product->get_id() );
		return rest_ensure_response(
			array(
				'price_html' => $product->get_price_html(),
				'stock_html' => ProductList::stock_markup( $product ),
				'price'      => $product->get_regular_price( 'edit' ),
				'stock'      => $product->get_manage_stock() ? $product->get_stock_quantity() : null,
			)
		);
	}

	/**
	 * A product as the editor lists it: name, plain price and thumbnail.
	 *
	 * @param int $id Product ID.
	 * @return array{id: int, name: string, price: string, image: string}|null
	 */
	public static function summary( int $id ): ?array {
		$product = wc_get_product( $id );
		if ( ! $product || $product->is_type( 'variation' ) || 'trash' === $product->get_status() ) {
			return null;
		}
		$image = (int) $product->get_image_id();
		return array(
			'id'    => $product->get_id(),
			'name'  => wp_specialchars_decode( $product->get_name(), ENT_QUOTES ),
			'price' => self::plain_price( $product ),
			'image' => $image ? (string) wp_get_attachment_image_url( $image, 'thumbnail' ) : '',
		);
	}

	/**
	 * "€ 29,95" or "€ 29,95 – € 34,95" as plain text.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function plain_price( \WC_Product $product ): string {
		$text = static fn( $amount ) => html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES );

		if ( $product instanceof \WC_Product_Variable ) {
			$min = $product->get_variation_price( 'min' );
			$max = $product->get_variation_price( 'max' );
			if ( '' === $min ) {
				return '';
			}
			return $min === $max ? $text( $min ) : $text( $min ) . ' – ' . $text( $max );
		}
		$price = $product->get_price();
		return '' === $price ? '' : $text( $price );
	}
}
