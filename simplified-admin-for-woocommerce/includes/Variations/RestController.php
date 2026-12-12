<?php
/**
 * REST endpoint for the variations editor: GET and PUT /sawc/v1/products/{id}/variants.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Variations;

defined( 'ABSPATH' ) || exit;

/**
 * Loads and saves a product's attributes and variations in one request.
 */
final class RestController {

	public const NAMESPACE = 'sawc/v1';

	/**
	 * Registers the route.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/products/(?P<id>\d+)/variants',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get' ),
					'permission_callback' => array( $this, 'can_edit' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update' ),
					'permission_callback' => array( $this, 'can_edit' ),
				),
				'args' => array(
					'id' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Only people who may edit this product.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function can_edit( \WP_REST_Request $request ): bool {
		$id = (int) $request['id'];
		return 'product' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
	}

	/**
	 * Returns the editor data.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get( \WP_REST_Request $request ) {
		$product = wc_get_product( (int) $request['id'] );
		if ( ! $product ) {
			return new \WP_Error( 'sawc_not_found', __( 'Product not found.', 'simplified-admin-for-woocommerce' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( Store::read( $product ) );
	}

	/**
	 * Saves attributes and variations together.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update( \WP_REST_Request $request ) {
		try {
			$product = wc_get_product( (int) $request['id'] );
			$limit   = $product ? Store::max_variations( $product ) : Payload::MAX_VARIATIONS;
			$data    = Payload::normalize( $request->get_json_params(), $limit );
			return rest_ensure_response( Store::write( (int) $request['id'], $data ) );
		} catch ( \InvalidArgumentException | \WC_Data_Exception $e ) {
			return new \WP_Error( 'sawc_invalid_variants', $e->getMessage(), array( 'status' => 400 ) );
		}
	}
}
