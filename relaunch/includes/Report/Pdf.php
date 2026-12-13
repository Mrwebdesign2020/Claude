<?php
namespace Relaunch\Report;

defined( 'ABSPATH' ) || exit;

/**
 * The smallest PDF writer the report needs: A4 pages, Helvetica and Helvetica Bold (built into
 * every PDF reader, so nothing is embedded), text, lines and filled boxes. Text is written in
 * WinAnsi, which covers Dutch, German, French and the euro sign.
 *
 * Coordinates are points from the top left. A4 is 595 × 842.
 */
class Pdf {

	const W = 595.28;
	const H = 841.89;

	/** @var string[] content stream per page */
	private $pages = array();
	private $page  = -1;
	/** @var callable|null fn( Pdf $pdf, int $n, int $total ) draws a footer on each page */
	public $footer;

	/** Helvetica widths per 1000, characters 32–126. */
	const WIDTHS = array(
		278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
		1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
		333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
	);
	const WIDTHS_BOLD = array(
		278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611,
		975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556,
		333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584,
	);

	public function add_page() {
		$this->pages[] = '';
		$this->page    = count( $this->pages ) - 1;
	}

	public function page_count() {
		return count( $this->pages );
	}

	/**
	 * @param string $align left, right or center (x is the left edge, right edge or middle)
	 * @param array  $rgb   0–1 floats
	 */
	public function text( $x, $y, $str, $size = 10, $bold = false, array $rgb = array( 0.11, 0.14, 0.16 ), $align = 'left' ) {
		$str = (string) $str;
		if ( 'right' === $align ) {
			$x -= $this->width( $str, $size, $bold );
		} elseif ( 'center' === $align ) {
			$x -= $this->width( $str, $size, $bold ) / 2;
		}
		$this->out(
			sprintf(
				"BT %s rg /F%d %s Tf %s %s Td (%s) Tj ET\n",
				self::rgb( $rgb ),
				$bold ? 2 : 1,
				self::n( $size ),
				self::n( $x ),
				self::n( self::H - $y ),
				self::escape( self::ansi( $str ) )
			)
		);
	}

	public function line( $x1, $y1, $x2, $y2, array $rgb = array( 0.86, 0.86, 0.87 ), $w = 0.5 ) {
		$this->out( sprintf( "%s RG %s w %s %s m %s %s l S\n", self::rgb( $rgb ), self::n( $w ), self::n( $x1 ), self::n( self::H - $y1 ), self::n( $x2 ), self::n( self::H - $y2 ) ) );
	}

	public function rect( $x, $y, $w, $h, array $rgb ) {
		$this->out( sprintf( "%s rg %s %s %s %s re f\n", self::rgb( $rgb ), self::n( $x ), self::n( self::H - $y - $h ), self::n( $w ), self::n( $h ) ) );
	}

	public function width( $str, $size, $bold = false ) {
		$table = $bold ? self::WIDTHS_BOLD : self::WIDTHS;
		$sum   = 0;
		foreach ( str_split( self::ansi( (string) $str ) ) as $c ) {
			$o = ord( $c );
			if ( $o >= 32 && $o <= 126 ) {
				$sum += $table[ $o - 32 ];
			} elseif ( 0x80 === $o || 0xD7 === $o ) {
				$sum += 556; // € and ×
			} elseif ( 0x97 === $o ) {
				$sum += 1000; // —
			} else {
				$base = self::ansi( remove_accents( self::utf8( $c ) ) ); // é is as wide as e
				$b    = ord( $base[0] ?? 'a' );
				$sum += ( $b >= 32 && $b <= 126 ) ? $table[ $b - 32 ] : 556;
			}
		}
		return $sum * $size / 1000;
	}

	/** Cuts text to fit a width, with an ellipsis. */
	public function fit( $str, $max, $size, $bold = false ) {
		$str = (string) $str;
		if ( $this->width( $str, $size, $bold ) <= $max ) {
			return $str;
		}
		while ( '' !== $str && $this->width( $str . '…', $size, $bold ) > $max ) {
			$str = mb_substr( $str, 0, -1 );
		}
		return $str . '…';
	}

	/** Splits text into lines that fit a width. */
	public function wrap( $str, $max, $size, $bold = false ) {
		$lines = array();
		$line  = '';
		foreach ( preg_split( '/\s+/u', trim( (string) $str ) ) as $word ) {
			$try = '' === $line ? $word : $line . ' ' . $word;
			if ( '' !== $line && $this->width( $try, $size, $bold ) > $max ) {
				$lines[] = $line;
				$line    = $word;
			} else {
				$line = $try;
			}
		}
		if ( '' !== $line ) {
			$lines[] = $line;
		}
		return $lines;
	}

	public function output() {
		$total = count( $this->pages );
		if ( $this->footer ) {
			foreach ( array_keys( $this->pages ) as $i ) {
				$this->page = $i;
				call_user_func( $this->footer, $this, $i + 1, $total );
			}
		}
		// 1 catalog, 2 pages, 3 Helvetica, 4 Helvetica Bold, then a page and its content per page.
		$objects    = array();
		$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
		$kids       = array();
		foreach ( $this->pages as $i => $content ) {
			$page_id  = 5 + $i * 2;
			$kids[]   = "$page_id 0 R";
			$stream   = function_exists( 'gzcompress' ) ? gzcompress( $content ) : $content;
			$filter   = function_exists( 'gzcompress' ) ? ' /Filter /FlateDecode' : '';
			$objects[ $page_id ]     = sprintf( '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', self::n( self::W ), self::n( self::H ), $page_id + 1 );
			$objects[ $page_id + 1 ] = sprintf( "<< /Length %d%s >>\nstream\n%s\nendstream", strlen( $stream ), $filter, $stream );
		}
		$objects[2] = sprintf( '<< /Type /Pages /Kids [%s] /Count %d >>', implode( ' ', $kids ), $total );
		$objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
		$objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
		ksort( $objects );

		$pdf     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
		$offsets = array();
		foreach ( $objects as $id => $body ) {
			$offsets[ $id ] = strlen( $pdf );
			$pdf           .= "$id 0 obj\n$body\nendobj\n";
		}
		$xref = strlen( $pdf );
		$max  = max( array_keys( $objects ) );
		$pdf .= 'xref' . "\n0 " . ( $max + 1 ) . "\n0000000000 65535 f \n";
		for ( $i = 1; $i <= $max; $i++ ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offsets[ $i ] ?? 0 );
		}
		$pdf .= sprintf( "trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n", $max + 1, $xref );
		return $pdf;
	}

	private function out( $s ) {
		if ( $this->page < 0 ) {
			$this->add_page();
		}
		$this->pages[ $this->page ] .= $s;
	}

	private static function n( $v ) {
		return rtrim( rtrim( number_format( (float) $v, 2, '.', '' ), '0' ), '.' );
	}

	private static function rgb( array $c ) {
		return implode( ' ', array_map( array( __CLASS__, 'n' ), $c ) );
	}

	/** UTF-8 to WinAnsi (Windows-1252); what it can't hold becomes "?". */
	private static function ansi( $s ) {
		$out = @iconv( 'UTF-8', 'Windows-1252//TRANSLIT', $s ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return false === $out ? preg_replace( '/[^\x20-\x7E]/', '?', $s ) : $out;
	}

	private static function utf8( $c ) {
		$out = @iconv( 'Windows-1252', 'UTF-8', $c ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return false === $out ? 'a' : $out;
	}

	private static function escape( $s ) {
		return str_replace( array( '\\', '(', ')', "\r", "\n" ), array( '\\\\', '\\(', '\\)', '', ' ' ), $s );
	}
}
