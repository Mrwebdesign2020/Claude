<?php
namespace Relaunch\Source;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the old store through the WooCommerce REST API with read-only consumer keys.
 *
 * Over HTTPS the keys go in a Basic auth header. Plain HTTP is only allowed for local
 * development hosts (localhost, *.test, *.local); there WooCommerce requires OAuth 1.0a
 * signatures, which this class adds.
 */
class RestSource implements SourceInterface {

	private $url;
	private $key;
	private $secret;
	private $rest_style;

	/**
	 * @param string $rest_style 'pretty' (/wp-json/...) or 'query' (?rest_route=..., for stores without pretty permalinks).
	 */
	public function __construct( $url, $key, $secret, $rest_style = 'pretty' ) {
		$this->url        = untrailingslashit( $url );
		$this->key        = $key;
		$this->secret     = $secret;
		$this->rest_style = $rest_style;
	}

	public static function is_local_host( $url ) {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		return in_array( $host, array( 'localhost', '127.0.0.1' ), true ) || preg_match( '/\.(test|local|localhost)$/', $host );
	}

	public static function check_url( $url ) {
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || ! wp_parse_url( $url, PHP_URL_HOST ) ) {
			throw new SourceException( __( 'That is not a valid store address.', 'relaunch' ), 'bad_url' );
		}
		if ( 'https' !== $scheme && ! self::is_local_host( $url ) ) {
			throw new SourceException( __( 'The old store must use HTTPS, so the keys are not sent in the clear.', 'relaunch' ), 'not_https' );
		}
	}

	public function get( $route, array $query = array() ) {
		return $this->request( 'GET', $route, $query );
	}

	/**
	 * Public site info from the REST index (name, description, home). Needs no keys.
	 */
	public function index() {
		$res = $this->request( 'GET', '', array(), false );
		return is_array( $res['body'] ) ? $res['body'] : array();
	}

	/**
	 * Finds out whether the keys can write, without writing anything: a POST to a route that
	 * doesn't exist is refused by WooCommerce's key check (read-only keys) before routing,
	 * and answered with "no route" when the key may write.
	 *
	 * @return bool|null true = read-only, false = can write, null = could not tell.
	 */
	public function is_read_only() {
		try {
			$this->request( 'POST', 'wc/v3/relaunch-permission-check' );
		} catch ( SourceException $e ) {
			if ( 401 === $e->getCode() && false !== stripos( $e->getMessage(), 'write' ) ) {
				return true;
			}
			if ( 404 === $e->getCode() && 'rest_no_route' === $e->error_code ) {
				return false;
			}
		}
		return null;
	}

	/**
	 * Tries the pretty /wp-json/ URL first and falls back to ?rest_route= for stores
	 * without pretty permalinks. Returns the style that works.
	 */
	public function detect_rest_style() {
		foreach ( array( 'pretty', 'query' ) as $style ) {
			$this->rest_style = $style;
			try {
				$res = $this->request( 'GET', '', array(), false );
				if ( is_array( $res['body'] ) && isset( $res['body']['namespaces'] ) ) {
					if ( ! in_array( 'wc/v3', $res['body']['namespaces'], true ) ) {
						throw new SourceException( __( 'WordPress answered, but WooCommerce\'s REST API (wc/v3) is not available on the old store.', 'relaunch' ), 'no_wc' );
					}
					return $style;
				}
			} catch ( SourceException $e ) {
				if ( 'no_wc' === $e->error_code ) {
					throw $e;
				}
			}
		}
		throw new SourceException( __( 'No WordPress REST API found at that address. Check the URL.', 'relaunch' ), 'no_rest' );
	}

	public function rest_style() {
		return $this->rest_style;
	}

	private function endpoint( $route ) {
		$route = '/' . ltrim( $route, '/' );
		if ( 'query' === $this->rest_style ) {
			return array( $this->url . '/', array( 'rest_route' => $route ) );
		}
		return array( $this->url . '/wp-json' . $route, array() );
	}

	/** At most this many requests to the old store at the same time: a cheap host must cope. */
	const PARALLEL = 8;

	public function get_many( array $requests ) {
		$out   = array();
		$multi = self::multi_class();
		if ( ! $multi || ( class_exists( 'WP_HTTP_Proxy' ) && ( new \WP_HTTP_Proxy() )->is_enabled() ) ) {
			foreach ( $requests as $k => $r ) { // no parallel HTTP here: one by one
				try {
					$out[ $k ] = $this->get( $r[0], $r[1] ?? array() );
				} catch ( SourceException $e ) {
					$out[ $k ] = $e;
				}
			}
			return $out;
		}
		self::check_url( $this->url );
		foreach ( array_chunk( $requests, self::PARALLEL, true ) as $chunk ) {
			$batch = array();
			foreach ( $chunk as $k => $r ) {
				list( $url, $args ) = $this->prepare( 'GET', $r[0], $r[1] ?? array() );
				$batch[ $k ] = array(
					'url'     => $url,
					'headers' => $args['headers'],
					'type'    => 'GET',
					'options' => array(
						'timeout'   => $args['timeout'],
						'useragent' => $args['user-agent'],
						'verify'    => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
					),
				);
			}
			$responses = $multi::request_multiple( $batch );
			foreach ( $chunk as $k => $r ) {
				$res = $responses[ $k ] ?? null;
				try {
					if ( ! is_object( $res ) || ! isset( $res->status_code ) ) {
						$msg = is_object( $res ) && method_exists( $res, 'getMessage' ) ? $res->getMessage() : 'no answer';
						/* translators: %s: error from the HTTP library */
						throw new SourceException( sprintf( __( 'Could not reach the old store: %s', 'relaunch' ), $msg ), 'http_error' );
					}
					$out[ $k ] = $this->parse( 'GET', (int) $res->status_code, (string) $res->body, function ( $name ) use ( $res ) {
						return (string) ( $res->headers[ $name ] ?? '' );
					} );
				} catch ( SourceException $e ) {
					$out[ $k ] = $e;
				}
			}
		}
		return $out;
	}

	/** WordPress 6.2+ ships Requests 2 (namespaced); older versions the global Requests class. */
	private static function multi_class() {
		if ( class_exists( '\WpOrg\Requests\Requests' ) ) {
			return '\WpOrg\Requests\Requests';
		}
		if ( class_exists( '\Requests' ) ) {
			return '\Requests';
		}
		return null;
	}

	/** @return array [url, wp_remote_request args] */
	private function prepare( $method, $route, array $query = array(), $auth = true ) {
		list( $base, $extra ) = $this->endpoint( $route );
		$query = array_merge( $extra, $query );
		// Make every value a string first, so the signed values and the sent values are the same.
		foreach ( $query as $k => $v ) {
			$query[ $k ] = is_bool( $v ) ? ( $v ? 'true' : 'false' ) : (string) $v;
		}
		$headers = array( 'Accept' => 'application/json' );

		if ( $auth ) {
			if ( 'https' === wp_parse_url( $this->url, PHP_URL_SCHEME ) ) {
				$headers['Authorization'] = 'Basic ' . base64_encode( $this->key . ':' . $this->secret );
			} else {
				$query = $this->oauth_sign( $method, $base, $query );
			}
		}

		$url  = $query ? $base . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ) : $base;
		$args = array(
			'method'     => $method,
			'timeout'    => 45,
			'headers'    => $headers,
			'user-agent' => 'Relaunch/' . ( defined( 'RELAUNCH_VERSION' ) ? RELAUNCH_VERSION : 'dev' ),
		);
		return array( $url, $args );
	}

	private function request( $method, $route, array $query = array(), $auth = true ) {
		self::check_url( $this->url );
		list( $url, $args ) = $this->prepare( $method, $route, $query, $auth );
		$res = wp_remote_request( $url, $args );
		if ( is_wp_error( $res ) ) {
			/* translators: %s: error from the HTTP library */
			throw new SourceException( sprintf( __( 'Could not reach the old store: %s', 'relaunch' ), $res->get_error_message() ), 'http_error' );
		}
		return $this->parse( $method, (int) wp_remote_retrieve_response_code( $res ), wp_remote_retrieve_body( $res ), function ( $name ) use ( $res ) {
			return (string) wp_remote_retrieve_header( $res, $name );
		} );
	}

	/**
	 * @param callable $header fn( name ) => header value or ''
	 */
	private function parse( $method, $status, $raw, callable $header ) {
		$body = json_decode( $raw, true );

		if ( $status >= 400 ) {
			$code = is_array( $body ) && isset( $body['code'] ) ? $body['code'] : 'http_' . $status;
			$msg  = is_array( $body ) && isset( $body['message'] ) ? wp_strip_all_tags( $body['message'] ) : sprintf( 'HTTP %d', $status );
			if ( 'woocommerce_rest_authentication_error' === $code && 'GET' === $method ) {
				$msg = __( 'The old store refused the keys. Check the consumer key and secret.', 'relaunch' ) . ' (' . $msg . ')';
			}
			throw new SourceException( $msg, $code, $status );
		}
		if ( null === $body && 'GET' === $method ) {
			throw new SourceException( __( 'The old store did not answer with JSON. Is this the right address?', 'relaunch' ), 'not_json', $status );
		}

		$total = $header( 'x-wp-total' );
		$pages = $header( 'x-wp-totalpages' );
		return array(
			'body'        => $body,
			'total'       => '' === $total ? null : (int) $total,
			'total_pages' => '' === $pages ? null : (int) $pages,
		);
	}

	/**
	 * OAuth 1.0a one-legged signature, the way WooCommerce checks it over plain HTTP
	 * (WC_REST_Authentication::check_oauth_signature): parameters sorted by key, each
	 * "key=value" pair percent-encoded twice, joined with %26, signed with "consumer_secret&".
	 */
	private function oauth_sign( $method, $base, array $query ) {
		$params = array_merge(
			$query,
			array(
				'oauth_consumer_key'     => $this->key,
				'oauth_nonce'            => wp_generate_password( 24, false ),
				'oauth_signature_method' => 'HMAC-SHA256',
				'oauth_timestamp'        => (string) time(),
			)
		);
		uksort( $params, 'strcmp' );
		$pairs = array();
		foreach ( $params as $k => $v ) {
			// Encoded once per key and value, then the whole "key=value" pair once more.
			$pairs[] = rawurlencode( rawurlencode( (string) $k ) . '=' . rawurlencode( (string) $v ) );
		}
		$string_to_sign            = $method . '&' . rawurlencode( $base ) . '&' . implode( '%26', $pairs );
		$params['oauth_signature'] = base64_encode( hash_hmac( 'sha256', $string_to_sign, $this->secret . '&', true ) );
		return $params;
	}
}
