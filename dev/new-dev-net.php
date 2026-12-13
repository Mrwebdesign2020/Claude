<?php
/**
 * Dev only (new store, symlinked into mu-plugins): lets WordPress's safe HTTP requests reach the
 * dev CDN on 127.0.0.1:8083. A real CDN is on the public internet and needs neither of these.
 */
add_filter(
	'http_request_host_is_external',
	function ( $external, $host ) {
		return $external || '127.0.0.1' === $host;
	},
	10,
	2
);
add_filter(
	'http_allowed_safe_ports',
	function ( $ports ) {
		$ports[] = 8083;
		return $ports;
	}
);
