<?php
namespace Relaunch\Source;

defined( 'ABSPATH' ) || exit;

/**
 * Everything Relaunch reads from the old store goes through a source.
 * 0.9 uses the WooCommerce REST API (RestSource). Later the source agent (AgentSource) implements the same interface.
 */
interface SourceInterface {

	/**
	 * GET a route on the old store, for example 'wc/v3/products'.
	 *
	 * @return array{body: mixed, total: int|null, total_pages: int|null}
	 * @throws SourceException When the request fails.
	 */
	public function get( $route, array $query = array() );

	/**
	 * Several GETs at once, for example the notes of 20 orders. Results in the same order and
	 * with the same keys as the requests; a failed request is a SourceException in its place.
	 *
	 * @param array $requests key => [route, query]
	 * @return array key => array{body, total, total_pages}|SourceException
	 */
	public function get_many( array $requests );
}
