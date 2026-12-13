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
}
