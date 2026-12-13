<?php
/**
 * Dev only (old store, symlinked into mu-plugins): attachments with a `_dev_cdn_url` meta are
 * served from the dev CDN on :8083, the way WP Offload Media or a CDN plugin rewrites them.
 */
add_filter(
	'wp_get_attachment_url',
	function ( $url, $id ) {
		$cdn = get_post_meta( $id, '_dev_cdn_url', true );
		return $cdn ? $cdn : $url;
	},
	10,
	2
);
