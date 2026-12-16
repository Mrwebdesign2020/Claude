<?php
namespace Relaunch\Report;

use Relaunch\Check\Check;
use Relaunch\Connection;
use Relaunch\Migrate\Migrator;
use Relaunch\Redirects\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * The check as a PDF for the client: what moved, that the numbers match, the spot check, the
 * links and the redirects. No customer data beyond the ten spot-check orders' numbers and totals.
 */
class Report {

	const MARGIN = 48;
	const INK    = array( 0.11, 0.14, 0.16 );
	const MUTED  = array( 0.31, 0.34, 0.37 );
	const GREEN  = array( 0.0, 0.44, 0.09 );
	const RED    = array( 0.70, 0.18, 0.18 );
	const BRAND  = array( 0.13, 0.44, 0.69 );

	/** @var Pdf */
	private $pdf;
	private $y = 0;

	/**
	 * @return string|null the PDF, or null when there is no finished check
	 */
	public static function pdf() {
		$check = Check::report();
		if ( ! $check ) {
			return null;
		}
		return ( new self() )->build( $check, Redirects::get(), Migrator::report(), Connection::get() );
	}

	public function build( array $check, $redirects, $run, $connection ) {
		$this->pdf         = new Pdf();
		$this->pdf->footer = function ( Pdf $pdf, $n, $total ) {
			$pdf->line( self::MARGIN, Pdf::H - 36, Pdf::W - self::MARGIN, Pdf::H - 36 );
			$pdf->text( self::MARGIN, Pdf::H - 22, 'Relaunch · ' . wp_date( 'j F Y', time() ), 8, false, self::MUTED );
			/* translators: 1: page, 2: pages */
			$pdf->text( Pdf::W - self::MARGIN, Pdf::H - 22, sprintf( __( 'Page %1$d of %2$d', 'relaunch' ), $n, $total ), 8, false, self::MUTED, 'right' );
		};
		$this->page();

		// Title block.
		$p = $this->pdf;
		$p->text( self::MARGIN, $this->y, 'RELAUNCH', 9, true, self::BRAND );
		$this->y += 26;
		$p->text( self::MARGIN, $this->y, __( 'Migration report', 'relaunch' ), 22, true );
		$this->y += 20;
		$old = $connection ? self::host( $connection['url'] ) : '—';
		/* translators: 1: old store, 2: new store */
		$p->text( self::MARGIN, $this->y, sprintf( __( 'From %1$s to %2$s', 'relaunch' ), $old, self::host( home_url() ) ), 11, false, self::MUTED );
		$this->y += 15;
		/* translators: %s: date */
		$p->text( self::MARGIN, $this->y, sprintf( __( 'Checked on %s', 'relaunch' ), wp_date( get_option( 'date_format' ) . ' H:i', $check['finished_at'] ) ), 11, false, self::MUTED );
		$this->y += 28;

		// Verdict.
		$ok = ! $check['mismatches'];
		$p->rect( self::MARGIN, $this->y, Pdf::W - 2 * self::MARGIN, 46, $ok ? array( 0.93, 0.98, 0.94 ) : array( 0.99, 0.94, 0.95 ) );
		$p->rect( self::MARGIN, $this->y, 4, 46, $ok ? self::GREEN : self::RED );
		$verdict = $ok
			? __( 'Everything matches.', 'relaunch' )
			/* translators: %d: number of rows */
			: sprintf( _n( '%d number differs.', '%d numbers differ.', $check['mismatches'], 'relaunch' ), $check['mismatches'] );
		$p->text( self::MARGIN + 18, $this->y + 20, $verdict, 14, true, $ok ? self::GREEN : self::RED );
		$p->text( self::MARGIN + 18, $this->y + 36, __( 'The old store was read again and compared with what is on the new store, to the cent.', 'relaunch' ), 9, false, self::MUTED );
		$this->y += 66;

		if ( $run ) {
			$c     = $run['counts'];
			$facts = array(
				array( __( 'Products', 'relaunch' ), ( $c['product']['created'] ?? 0 ) + ( $c['product']['updated'] ?? 0 ) ),
				array( __( 'Customers', 'relaunch' ), ( $c['customer']['created'] ?? 0 ) + ( $c['customer']['matched'] ?? 0 ) ),
				array( __( 'Orders', 'relaunch' ), ( $c['order']['created'] ?? 0 ) + ( $c['order']['updated'] ?? 0 ) ),
				array( __( 'Images', 'relaunch' ), ( $c['image']['created'] ?? 0 ) + ( $c['image']['reused'] ?? 0 ) ),
			);
			$w = ( Pdf::W - 2 * self::MARGIN ) / 4;
			foreach ( $facts as $i => $f ) {
				$x = self::MARGIN + $i * $w;
				$p->text( $x, $this->y, $f[0], 9, false, self::MUTED );
				$p->text( $x, $this->y + 20, number_format_i18n( $f[1] ), 18, true );
			}
			$this->y += 34;
			/* translators: 1: run id, 2: date */
			$p->text( self::MARGIN, $this->y, sprintf( __( 'Migration run %1$s, %2$s', 'relaunch' ), $run['run_id'], wp_date( get_option( 'date_format' ) . ' H:i', $run['started_at'] ) ), 8, false, self::MUTED );
			$this->y += 24;
		}

		// The comparison tables.
		$groups = array(
			'totals' => __( 'Everything moved', 'relaunch' ),
			'status' => __( 'Orders per status', 'relaunch' ),
			'year'   => __( 'Orders per year', 'relaunch' ),
			'links'  => __( 'Links', 'relaunch' ),
			'fields' => __( 'Field-level check', 'relaunch' ),
		);
		foreach ( $groups as $group => $title ) {
			$rows = array_filter( $check['rows'], function ( $r ) use ( $group ) {
				return $r['group'] === $group;
			} );
			if ( $rows ) {
				$this->table( $title, $rows );
			}
		}

		$this->fields( $check );
		$this->spot( $check['spot'] ?? array() );
		$this->redirects( $redirects );

		$this->heading( __( 'Emails', 'relaunch' ) );
		$this->para(
			$check['mail_blocked']
				/* translators: %d: number of emails */
				? sprintf( _n( '%d email was held back during migration runs and sync. None left the new store.', '%d emails were held back during migration runs and sync. None left the new store.', $check['mail_blocked'], 'relaunch' ), $check['mail_blocked'] )
				: __( 'Nothing tried to send an email during the migration runs and sync.', 'relaunch' )
		);
		$this->para( __( 'The old store was only read, with read-only API keys. No payments were made or refunded: refunds were copied as records.', 'relaunch' ) );

		return $this->pdf->output();
	}

	private function page() {
		$this->pdf->add_page();
		$this->y = 56;
	}

	private function room( $h ) {
		if ( $this->y + $h > Pdf::H - 56 ) {
			$this->page();
		}
	}

	private function heading( $title ) {
		$this->room( 60 );
		$this->y += 8;
		$this->pdf->text( self::MARGIN, $this->y, $title, 13, true );
		$this->y += 12;
	}

	private function para( $text, $size = 9.5 ) {
		foreach ( $this->pdf->wrap( $text, Pdf::W - 2 * self::MARGIN, $size ) as $line ) {
			$this->room( 14 );
			$this->pdf->text( self::MARGIN, $this->y + 10, $line, $size, false, self::MUTED );
			$this->y += 14;
		}
		$this->y += 6;
	}

	private function table( $title, array $rows ) {
		$p     = $this->pdf;
		$right = Pdf::W - self::MARGIN;
		$cols  = array( $right - 170, $right - 80 ); // right edges of the old and new columns
		$money = function ( $cents ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( $cents / 100, array( 'currency' => get_woocommerce_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
		};
		$this->heading( $title );
		$p->text( $cols[0], $this->y + 10, __( 'Old store', 'relaunch' ), 8, true, self::MUTED, 'right' );
		$p->text( $cols[1], $this->y + 10, __( 'New store', 'relaunch' ), 8, true, self::MUTED, 'right' );
		$this->y += 16;
		$p->line( self::MARGIN, $this->y, $right, $this->y, array( 0.7, 0.7, 0.72 ) );
		foreach ( $rows as $r ) {
			$this->room( 18 );
			$fmt = function ( $v ) use ( $r, $money ) {
				return $r['money'] ? $money( $v ) : number_format_i18n( $v );
			};
			if ( ! $r['ok'] ) {
				$p->rect( self::MARGIN, $this->y, $right - self::MARGIN, 18, array( 0.99, 0.94, 0.95 ) );
			}
			$p->text( self::MARGIN + 4, $this->y + 12.5, $p->fit( $r['label'], $cols[0] - self::MARGIN - 90, 9.5 ), 9.5 );
			$p->text( $cols[0], $this->y + 12.5, $fmt( $r['old'] ), 9.5, false, self::INK, 'right' );
			$p->text( $cols[1], $this->y + 12.5, $fmt( $r['new'] ), 9.5, false, self::INK, 'right' );
			$p->text( $right - 4, $this->y + 12.5, $r['ok'] ? __( 'matches', 'relaunch' ) : __( 'differs', 'relaunch' ), 8.5, true, $r['ok'] ? self::GREEN : self::RED, 'right' );
			$this->y += 18;
			$p->line( self::MARGIN, $this->y, $right, $this->y );
		}
		$this->y += 14;
	}

	/**
	 * What the field-level check compared, and where it found differences: which item and which
	 * field, never the values (they can be customer data).
	 */
	private function fields( array $check ) {
		if ( empty( $check['fields'] ) ) {
			return;
		}
		$this->para( __( 'Field-level check: a random sample of products, customers and orders was read again from the old store and compared with the new store field by field, after the mapping: names, prices, stock, mapped custom fields, every billing and shipping field, payment details and every order line. This catches data that landed in the wrong field while all counts and totals still match.', 'relaunch' ), 8.5 );
		$diffs = $check['field_diffs'] ?? array();
		if ( ! $diffs ) {
			return;
		}
		$p     = $this->pdf;
		$right = Pdf::W - self::MARGIN;
		$this->heading( __( 'Field-level differences', 'relaunch' ) );
		foreach ( array_slice( $diffs, 0, 40 ) as $d ) {
			$this->room( 16 );
			$p->text( self::MARGIN + 4, $this->y + 11, $p->fit( ucfirst( $d['type'] ) . ' ' . $d['ref'], 200, 9 ), 9 );
			$where = $d['found_label'] ? sprintf( /* translators: %s: field */ __( 'value found in: %s', 'relaunch' ), $d['found_label'] ) : '';
			$p->text( self::MARGIN + 210, $this->y + 11, $p->fit( $d['label'], 200, 9 ), 9, false, self::RED );
			$p->text( $right - 4, $this->y + 11, $p->fit( $where, 110, 8 ), 8, false, self::MUTED, 'right' );
			$this->y += 16;
			$p->line( self::MARGIN, $this->y, $right, $this->y );
		}
		$more = count( $diffs ) - min( 40, count( $diffs ) ) + (int) ( $check['field_diffs_more'] ?? 0 );
		if ( $more ) {
			/* translators: %d: number */
			$this->para( sprintf( __( 'And %d more.', 'relaunch' ), $more ) );
		}
		$this->y += 10;
	}

	private function spot( array $spot ) {
		if ( ! $spot ) {
			return;
		}
		$p     = $this->pdf;
		$right = Pdf::W - self::MARGIN;
		$this->heading( __( 'Spot check: 10 random orders, field by field', 'relaunch' ) );
		$this->para( __( 'Number, date, status, customer, every order line, shipping, VAT, total and refunds, compared between the old and the new store.', 'relaunch' ) );
		$x = array( self::MARGIN + 4, self::MARGIN + 70, self::MARGIN + 170, $right - 150 );
		foreach ( array( __( 'Order', 'relaunch' ), __( 'Date', 'relaunch' ), __( 'Lines', 'relaunch' ), __( 'Total', 'relaunch' ) ) as $i => $h ) {
			$p->text( $x[ $i ], $this->y + 10, $h, 8, true, self::MUTED );
		}
		$this->y += 16;
		$p->line( self::MARGIN, $this->y, $right, $this->y, array( 0.7, 0.7, 0.72 ) );
		foreach ( $spot as $s ) {
			$this->room( 18 );
			$o = $s['old'];
			$p->text( $x[0], $this->y + 12.5, '#' . $o['number'], 9.5 );
			$p->text( $x[1], $this->y + 12.5, substr( $o['date'], 0, 10 ), 9.5 );
			$p->text( $x[2], $this->y + 12.5, (string) count( array_filter( explode( "\n", $o['items'] ) ) ), 9.5 );
			$p->text( $x[3], $this->y + 12.5, html_entity_decode( wp_strip_all_tags( wc_price( $o['total'], array( 'currency' => get_woocommerce_currency() ) ) ), ENT_QUOTES, 'UTF-8' ), 9.5 );
			$same = ! $s['diff'];
			$p->text( $right - 4, $this->y + 12.5, $same ? __( 'the same', 'relaunch' ) : implode( ', ', $s['diff'] ), 8.5, true, $same ? self::GREEN : self::RED, 'right' );
			$this->y += 18;
			$p->line( self::MARGIN, $this->y, $right, $this->y );
		}
		$this->y += 14;
	}

	private function redirects( $r ) {
		$this->heading( __( 'Redirects', 'relaunch' ) );
		if ( ! $r ) {
			$this->para( __( 'No redirects built yet.', 'relaunch' ) );
			return;
		}
		$p        = $this->pdf;
		$products = count( array_filter( $r['rows'], function ( $x ) {
			return 'product' === $x['type'];
		} ) );
		$cats     = count( $r['rows'] ) - $products;
		$this->para(
			sprintf(
				/* translators: 1: changed product URLs, 2: changed category URLs, 3: unchanged product URLs, 4: unchanged category URLs */
				__( 'Every old product and category URL that changed now sends visitors and search engines to its new page (301). Changed: %1$d product URLs and %2$d category URLs. Unchanged, no redirect needed: %3$d product URLs and %4$d category URLs.', 'relaunch' ),
				$products,
				$cats,
				$r['same']['product'],
				$r['same']['cat']
			)
		);
		$right = Pdf::W - self::MARGIN;
		$mid   = self::MARGIN + ( $right - self::MARGIN ) / 2;
		$show  = array_slice( $r['rows'], 0, 40 );
		foreach ( $show as $row ) {
			$this->room( 15 );
			$p->text( self::MARGIN + 4, $this->y + 10, $p->fit( rawurldecode( $row['from'] ), $mid - self::MARGIN - 20, 8.5 ), 8.5, false, self::MUTED );
			$p->text( $mid - 8, $this->y + 10, '»', 8.5, false, self::MUTED );
			$p->text( $mid + 6, $this->y + 10, $p->fit( rawurldecode( $row['to'] ), $right - $mid - 10, 8.5 ), 8.5 );
			$this->y += 15;
		}
		if ( count( $r['rows'] ) > count( $show ) ) {
			/* translators: %d: number of redirects not shown */
			$this->para( sprintf( __( 'And %d more. The full list is in the redirect export.', 'relaunch' ), count( $r['rows'] ) - count( $show ) ) );
		}
		$this->y += 8;
	}

	private static function host( $url ) {
		$port = wp_parse_url( $url, PHP_URL_PORT );
		return wp_parse_url( $url, PHP_URL_HOST ) . ( $port ? ':' . $port : '' );
	}
}
