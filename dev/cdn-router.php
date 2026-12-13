<?php
// Dev "CDN" on :8083 (PHP's built-in server). Serves dev/cdn/ like an image CDN does:
//   /img/<name>?w=800  → no extension in the URL; the content type tells what it is
//   /<file>            → the file as is
$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
$dir  = __DIR__ . '/cdn';
if ( preg_match( '#^/img/([a-z0-9-]+)$#', $path, $m ) ) {
	$hits = glob( "$dir/{$m[1]}.*" );
	$file = $hits ? $hits[0] : '';
} else {
	$file = $dir . '/' . basename( $path );
}
if ( ! $file || ! is_file( $file ) ) {
	http_response_code( 404 );
	header( 'Content-Type: text/plain' );
	echo 'not found';
	return;
}
$types = array( 'jpg' => 'image/jpeg', 'webp' => 'image/webp', 'avif' => 'image/avif', 'png' => 'image/png' );
header( 'Content-Type: ' . ( $types[ pathinfo( $file, PATHINFO_EXTENSION ) ] ?? 'application/octet-stream' ) );
header( 'Content-Length: ' . filesize( $file ) );
readfile( $file );
