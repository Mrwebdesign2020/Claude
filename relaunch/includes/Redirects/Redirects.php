<?php
namespace Relaunch\Redirects;

use Relaunch\Mapping\Mapping;
use Relaunch\Migrate\IdMap;

defined( 'ABSPATH' ) || exit;

/**
 * Old product and category URLs → their new URL, matched through the ID map. Built at the end of
 * every check (which reads the old URLs anyway) and exported in five formats.
 *
 * Only paths are compared and written: after go-live the old domain points at the new store,
 * so a visitor with an old link arrives on this site with the old path.
 */
class Redirects {

	const OPTION  = 'relaunch_redirects';
	const FORMATS = array(
		'csv'         => array( 'CSV', 'relaunch-redirects.csv', 'text/csv' ),
		'redirection' => array( 'Redirection plugin (CSV import)', 'relaunch-redirection.csv', 'text/csv' ),
		'rankmath'    => array( 'Rank Math (CSV import, Rank Math Pro)', 'relaunch-rankmath.csv', 'text/csv' ),
		'htaccess'    => array( '.htaccess (Apache)', 'relaunch-redirects.htaccess', 'text/plain' ),
		'nginx'       => array( 'nginx', 'relaunch-redirects.nginx.conf', 'text/plain' ),
	);

	public static function get() {
		return get_option( self::OPTION, null );
	}

	/**
	 * @param array $urls ['product' => old id => url, 'cat' => old id => [url, guessed]]
	 */
	public static function build( array $urls ) {
		$rows    = array();
		$missing = array( 'product' => 0, 'cat' => 0 );
		$same    = array( 'product' => 0, 'cat' => 0 );

		$products = IdMap::get_many( 'product', array_map( 'strval', array_keys( $urls['product'] ?? array() ) ) );
		foreach ( (array) ( $urls['product'] ?? array() ) as $old_id => $old_url ) {
			$new_id = $products[ (string) $old_id ] ?? 0;
			$post   = $new_id ? get_post( $new_id ) : null;
			if ( ! $post || 'publish' !== $post->post_status ) {
				$missing['product']++; // skipped, deleted or not published here: nothing to send people to
				continue;
			}
			self::add( $rows, $same, 'product', $old_url, get_permalink( $post ), get_the_title( $post ), false );
		}

		$mapping = (array) ( get_option( Mapping::OPTION )['categories'] ?? array() );
		$cats    = IdMap::get_many( 'cat', array_map( 'strval', array_keys( $urls['cat'] ?? array() ) ) );
		foreach ( (array) ( $urls['cat'] ?? array() ) as $old_id => $c ) {
			list( $old_url, $guessed ) = $c;
			$target = $mapping[ $old_id ] ?? 'create';
			$term   = null;
			if ( is_numeric( $target ) ) {
				$term = get_term( (int) $target, 'product_cat' ); // merged into an existing category by the mapping
			} elseif ( 'create' === $target && isset( $cats[ (string) $old_id ] ) ) {
				$term = get_term( $cats[ (string) $old_id ], 'product_cat' );
			}
			if ( $term && ! is_wp_error( $term ) ) {
				self::add( $rows, $same, 'cat', $old_url, get_term_link( $term ), $term->name, $guessed );
			} elseif ( function_exists( 'wc_get_page_permalink' ) ) {
				// Skipped in the mapping: the shop page is better than a 404.
				self::add( $rows, $same, 'cat', $old_url, wc_get_page_permalink( 'shop' ), __( 'Shop (category skipped)', 'relaunch' ), $guessed );
			}
		}

		$data = array(
			'built_at' => time(),
			'rows'     => $rows,
			'same'     => $same,
			'missing'  => $missing,
		);
		update_option( self::OPTION, $data, false );
		return $data;
	}

	private static function add( array &$rows, array &$same, $type, $old_url, $new_url, $name, $guessed ) {
		$from = self::path( $old_url );
		$to   = self::path( $new_url );
		if ( '' === $from || $from === $to ) {
			$same[ $type ]++;
			return;
		}
		$rows[] = array(
			'type'    => $type,
			'name'    => wp_specialchars_decode( (string) $name ),
			'from'    => $from,
			'to'      => $to,
			'guessed' => (bool) $guessed,
		);
	}

	/**
	 * The path and query of a URL, with one trailing-slash form, so /a and /a/ count as the same.
	 */
	public static function path( $url ) {
		$p = wp_parse_url( (string) $url );
		if ( ! $p ) {
			return '';
		}
		$path = '/' . ltrim( $p['path'] ?? '/', '/' );
		$path = '/' === $path ? $path : trailingslashit( $path );
		return $path . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
	}

	/**
	 * @param array[] $rows redirect rows
	 * @return string the file
	 */
	public static function export( $format, array $rows ) {
		$lines = array();
		switch ( $format ) {
			case 'csv':
				$lines[] = self::csv( array( 'old_path', 'new_path', 'code', 'type', 'name' ) );
				foreach ( $rows as $r ) {
					$lines[] = self::csv( array( $r['from'], $r['to'], 301, 'cat' === $r['type'] ? 'category' : 'product', $r['name'] ) );
				}
				break;
			case 'redirection':
				// Redirection's CSV import: source, target, regex (0/1), code. No header.
				foreach ( $rows as $r ) {
					$lines[] = self::csv( array( $r['from'], $r['to'], 0, 301 ) );
				}
				break;
			case 'rankmath':
				$lines[] = self::csv( array( 'source', 'matching', 'destination', 'type', 'status' ) );
				foreach ( $rows as $r ) {
					// Rank Math stores sources without the leading slash.
					$lines[] = self::csv( array( ltrim( $r['from'], '/' ), 'exact', $r['to'], 301, 'active' ) );
				}
				break;
			case 'htaccess':
				$lines[] = '# Relaunch redirects: old product and category URLs. Put these above the WordPress block.';
				$lines[] = '<IfModule mod_alias.c>';
				foreach ( $rows as $r ) {
					if ( false !== strpos( $r['from'], '?' ) ) {
						continue; // mod_alias can't match a query string; these are in the CSV
					}
					$lines[] = sprintf( 'RedirectMatch 301 "^%s?$" "%s"', self::regex( $r['from'] ), self::quote( $r['to'] ) );
				}
				$lines[] = '</IfModule>';
				break;
			case 'nginx':
				$lines[] = '# Relaunch redirects: old product and category URLs. Include this inside the server { } block.';
				foreach ( $rows as $r ) {
					if ( false !== strpos( $r['from'], '?' ) ) {
						continue;
					}
					$lines[] = sprintf( 'rewrite "^%s?$" "%s" permanent;', self::regex( $r['from'] ), self::quote( $r['to'] ) );
				}
				break;
			default:
				return '';
		}
		$text = implode( "\n", $lines ) . "\n";
		return in_array( $format, array( 'csv', 'redirection', 'rankmath' ), true ) ? "\xEF\xBB\xBF" . $text : $text;
	}

	/**
	 * Apache and nginx match the decoded path: /cr%C3%A8me/ arrives as /crème/. The trailing
	 * slash is left off so "/?" after it matches both forms.
	 */
	private static function regex( $path ) {
		$path = rtrim( rawurldecode( $path ), '/' );
		return str_replace( '"', '\"', preg_quote( $path, null ) ) . '/';
	}

	private static function quote( $s ) {
		return str_replace( array( '"', '$' ), array( '%22', '\$' ), $s );
	}

	private static function csv( array $fields ) {
		$f = fopen( 'php://temp', 'r+' );
		fputcsv( $f, array_map( function ( $v ) {
			$v = (string) $v;
			return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v; // no formulas in spreadsheets
		}, $fields ), ',', '"', '' );
		rewind( $f );
		$line = rtrim( stream_get_contents( $f ), "\n" );
		fclose( $f );
		return $line;
	}
}
