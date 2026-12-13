<?php
/**
 * Step 7: check and redirects. Old store next to new store per type, per order status and per
 * year (orders, order total, refunds), the links, a 10-order spot check, the redirects with
 * their downloads, and the PDF report.
 */
defined( 'ABSPATH' ) || exit;

use Relaunch\Admin\Admin;
use Relaunch\Check\Check;

$state     = Check::state();
$report    = Check::report();
$autostart = ! empty( $_GET['autostart'] ); // phpcs:ignore WordPress.Security.NonceVerification
$running   = $state && 'running' === $state['status'];
$failed    = $state && 'error' === $state['status'];
if ( $running ) {
	$mode = 'resume';
} elseif ( $autostart || ( ! $report && ! $failed ) ) {
	$mode = 'start';
} else {
	$mode = '';
}
$show_run = '' !== $mode || $failed;
$money    = function ( $cents ) {
	return wc_price( $cents / 100, array( 'currency' => get_woocommerce_currency() ) );
};
?>

<div class="relaunch-card" data-relaunch-job="check" <?php echo $show_run ? '' : 'hidden'; ?> data-autostart="<?php echo esc_attr( $mode ); ?>">
	<h2><?php esc_html_e( 'Checking the numbers', 'relaunch' ); ?></h2>
	<p class="relaunch-muted"><?php esc_html_e( 'Reads the old store again (read-only) and counts what is on this store.', 'relaunch' ); ?></p>
	<div class="relaunch-bar is-large"><span style="width:0%"></span></div>
	<p class="relaunch-job-label"><?php esc_html_e( 'Starting…', 'relaunch' ); ?></p>
	<?php if ( $failed && ! $autostart ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $state['error'] ); ?></p></div>
	<?php endif; ?>
	<p class="relaunch-job-error notice notice-error inline" hidden></p>
	<p><button type="button" class="button relaunch-job-start" <?php echo $failed && ! $autostart ? '' : 'hidden'; ?>><?php esc_html_e( 'Start the check', 'relaunch' ); ?></button></p>
</div>

<?php
if ( ! $report || $autostart || $running ) {
	return;
}
$groups = array(
	'totals' => __( 'Everything moved', 'relaunch' ),
	'status' => __( 'Orders per status', 'relaunch' ),
	'year'   => __( 'Orders per year', 'relaunch' ),
	'links'  => __( 'Links', 'relaunch' ),
	'fields' => __( 'Field-level check', 'relaunch' ),
	'spot'   => __( 'Spot check', 'relaunch' ),
);
$ok = ! $report['mismatches'];
?>

<div class="relaunch-columns">
	<div class="relaunch-main">
		<div class="notice <?php echo $ok ? 'notice-success' : 'notice-error'; ?> inline relaunch-notice"><p>
			<strong>
			<?php
			if ( $ok ) {
				esc_html_e( 'Everything matches.', 'relaunch' );
			} else {
				/* translators: %d: number of rows that differ */
				printf( esc_html( _n( '%d number differs.', '%d numbers differ.', $report['mismatches'], 'relaunch' ) ), (int) $report['mismatches'] );
			}
			?>
			</strong>
			<?php
			/* translators: %s: date and time */
			printf( esc_html__( 'Checked %s.', 'relaunch' ), esc_html( wp_date( get_option( 'date_format' ) . ' H:i', $report['finished_at'] ) ) );
			?>
		</p></div>

		<?php foreach ( $groups as $group => $title ) :
			$rows = array_filter( $report['rows'], function ( $r ) use ( $group ) {
				return $r['group'] === $group;
			} );
			if ( ! $rows ) {
				continue;
			}
			?>
			<div class="relaunch-card">
				<h2><?php echo esc_html( $title ); ?></h2>
				<table class="widefat relaunch-table relaunch-check">
					<thead><tr>
						<th></th>
						<th class="num"><?php esc_html_e( 'Old store', 'relaunch' ); ?></th>
						<th class="num"><?php esc_html_e( 'This store', 'relaunch' ); ?></th>
						<th></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr class="<?php echo $r['ok'] ? '' : 'is-mismatch'; ?>">
							<td>
								<?php echo esc_html( $r['label'] ); ?>
								<?php if ( ! $r['ok'] && ! empty( $r['examples'] ) ) : ?>
									<br><span class="relaunch-muted relaunch-small">
										<?php
										/* translators: %s: order numbers */
										printf( esc_html__( 'For example %s. Delete the test orders on this store before go-live.', 'relaunch' ), esc_html( '#' . implode( ', #', $r['examples'] ) ) );
										?>
									</span>
								<?php endif; ?>
							</td>
							<td class="num"><?php echo $r['money'] ? wp_kses_post( $money( $r['old'] ) ) : esc_html( number_format_i18n( $r['old'] ) ); ?></td>
							<td class="num"><?php echo $r['money'] ? wp_kses_post( $money( $r['new'] ) ) : esc_html( number_format_i18n( $r['new'] ) ); ?></td>
							<td class="relaunch-right">
								<?php if ( $r['ok'] ) : ?>
									<span class="relaunch-badge is-ok">&#10003;</span>
								<?php else : ?>
									<span class="relaunch-badge is-error">
										<?php
										$d = $r['new'] - $r['old'];
										echo $r['money'] ? wp_kses_post( ( $d > 0 ? '+' : '−' ) . $money( abs( $d ) ) ) : esc_html( ( $d > 0 ? '+' : '−' ) . number_format_i18n( abs( $d ) ) );
										?>
									</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endforeach; ?>

		<?php if ( ! empty( $report['fields'] ) ) : ?>
			<div class="relaunch-card" id="fields">
				<h2><?php esc_html_e( 'Field-level check', 'relaunch' ); ?></h2>
				<p class="relaunch-muted">
					<?php
					if ( 'all' === ( $report['sample'] ?? '' ) ) {
						esc_html_e( 'Every moved product, customer and order was read again from the old store and compared field by field, after the mapping.', 'relaunch' );
					} else {
						/* translators: %d: number per type */
						printf( esc_html__( 'Up to %d random products, customers and orders were read again from the old store and compared field by field, after the mapping: names, prices, stock, mapped custom fields, every billing and shipping field, payment details and every order line. This catches data in the wrong field while the counts still match.', 'relaunch' ), (int) ( $report['sample'] ?? \Relaunch\Check\FieldCheck::SAMPLE ) );
					}
					?>
				</p>
				<?php if ( empty( $report['field_diffs'] ) ) : ?>
					<p><span class="relaunch-badge is-ok">&#10003;</span> <?php esc_html_e( 'Every compared field has the same value on both stores.', 'relaunch' ); ?></p>
				<?php else : ?>
					<table class="widefat relaunch-table">
						<thead><tr>
							<th><?php esc_html_e( 'Item', 'relaunch' ); ?></th>
							<th><?php esc_html_e( 'Field', 'relaunch' ); ?></th>
							<th><?php esc_html_e( 'Old store', 'relaunch' ); ?></th>
							<th><?php esc_html_e( 'This store', 'relaunch' ); ?></th>
						</tr></thead>
						<tbody>
						<?php
						$type_names = array( 'product' => __( 'Product', 'relaunch' ), 'customer' => __( 'Customer', 'relaunch' ), 'order' => __( 'Order', 'relaunch' ) );
						foreach ( $report['field_diffs'] as $d ) :
							$edit = 'customer' === $d['type'] ? get_edit_user_link( $d['new_id'] ) : ( 'order' === $d['type'] && wc_get_order( $d['new_id'] ) ? wc_get_order( $d['new_id'] )->get_edit_order_url() : get_edit_post_link( $d['new_id'] ) );
							?>
							<tr class="is-mismatch">
								<td><?php echo esc_html( $type_names[ $d['type'] ] ?? $d['type'] ); ?>: <a href="<?php echo esc_url( (string) $edit ); ?>"><?php echo esc_html( 'customer' === $d['type'] ? sprintf( /* translators: 1: id on the old store, 2: id on this store */ __( '%1$s on the old store, #%2$d here', 'relaunch' ), $d['ref'], $d['new_id'] ) : $d['ref'] ); ?></a></td>
								<td>
									<?php echo esc_html( $d['label'] ); ?>
									<?php if ( $d['found_label'] ) : ?>
										<br><span class="relaunch-small relaunch-error-text">
										<?php
										/* translators: %s: field name */
										printf( esc_html__( 'This value is in "%s" on this store: data in the wrong field.', 'relaunch' ), esc_html( $d['found_label'] ) );
										?>
										</span>
									<?php endif; ?>
								</td>
								<td><?php echo '' === $d['old'] ? '<span class="relaunch-muted">' . esc_html__( '(empty)', 'relaunch' ) . '</span>' : esc_html( mb_strimwidth( $d['old'], 0, 120, '…' ) ); ?></td>
								<td><?php echo '' === $d['new'] ? '<span class="relaunch-muted">' . esc_html__( '(empty)', 'relaunch' ) . '</span>' : esc_html( mb_strimwidth( $d['new'], 0, 120, '…' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<?php if ( ! empty( $report['field_diffs_more'] ) ) : ?>
						<p class="relaunch-muted relaunch-small"><?php /* translators: %d: number */ printf( esc_html__( 'And %d more. Fix these first, then check again.', 'relaunch' ), (int) $report['field_diffs_more'] ); ?></p>
					<?php endif; ?>
					<p class="relaunch-muted relaunch-small"><?php esc_html_e( 'Values are shown the way they are compared: spaces tidied, numbers without trailing zeros. Fix the mapping and run the migration again (it updates what it moved), or correct the item by hand, then check again.', 'relaunch' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $report['spot'] ) ) : ?>
			<div class="relaunch-card">
				<h2><?php esc_html_e( 'Spot check: 10 random orders side by side', 'relaunch' ); ?></h2>
				<p class="relaunch-muted"><?php esc_html_e( 'Picked at random from the moved orders. Open one to see both versions field by field.', 'relaunch' ); ?></p>
				<?php
				$fields = array(
					'number'   => __( 'Number', 'relaunch' ),
					'date'     => __( 'Date', 'relaunch' ),
					'status'   => __( 'Status', 'relaunch' ),
					'customer' => __( 'Customer', 'relaunch' ),
					'email'    => __( 'Email', 'relaunch' ),
					'items'    => __( 'Lines', 'relaunch' ),
					'shipping' => __( 'Shipping', 'relaunch' ),
					'tax'      => __( 'VAT', 'relaunch' ),
					'total'    => __( 'Total', 'relaunch' ),
					'refunded' => __( 'Refunded', 'relaunch' ),
				);
				foreach ( $report['spot'] as $sp ) :
					$o = $sp['old'];
					?>
					<details class="relaunch-spot">
						<summary>
							<strong>#<?php echo esc_html( $o['number'] ); ?></strong>
							<span class="relaunch-muted"><?php echo esc_html( $o['date'] . ' · ' . $o['customer'] ); ?></span>
							<span class="relaunch-spot-total"><?php echo wp_kses_post( wc_price( $o['total'], array( 'currency' => get_woocommerce_currency() ) ) ); ?></span>
							<?php if ( $sp['diff'] ) : ?>
								<span class="relaunch-badge is-error"><?php echo esc_html( implode( ', ', array_map( function ( $k ) use ( $fields ) {
									return $fields[ $k ] ?? $k;
								}, $sp['diff'] ) ) ); ?></span>
							<?php else : ?>
								<span class="relaunch-badge is-ok"><?php esc_html_e( 'the same', 'relaunch' ); ?></span>
							<?php endif; ?>
						</summary>
						<table class="widefat relaunch-table">
							<thead><tr><th></th><th><?php esc_html_e( 'Old store', 'relaunch' ); ?></th><th><?php esc_html_e( 'This store', 'relaunch' ); ?></th></tr></thead>
							<tbody>
							<?php foreach ( $fields as $k => $label ) : ?>
								<tr class="<?php echo in_array( $k, $sp['diff'], true ) ? 'is-mismatch' : ''; ?>">
									<td class="col-fill"><?php echo esc_html( $label ); ?></td>
									<td><?php echo nl2br( esc_html( $o[ $k ] ?? '' ) ); ?></td>
									<td><?php echo nl2br( esc_html( $sp['new'][ $k ] ?? '—' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
						<?php if ( $sp['new_id'] && wc_get_order( $sp['new_id'] ) ) : ?>
							<p><a href="<?php echo esc_url( wc_get_order( $sp['new_id'] )->get_edit_order_url() ); ?>"><?php esc_html_e( 'Open the order on this store', 'relaunch' ); ?></a></p>
						<?php endif; ?>
					</details>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php
		$redirects = \Relaunch\Redirects\Redirects::get();
		if ( $redirects ) :
			$by = array( 'product' => 0, 'cat' => 0 );
			foreach ( $redirects['rows'] as $r ) {
				$by[ $r['type'] ]++;
			}
			$guessed = array_filter( $redirects['rows'], function ( $r ) {
				return $r['guessed'];
			} );
			?>
			<div class="relaunch-card" id="redirects">
				<h2><?php esc_html_e( 'Redirects', 'relaunch' ); ?></h2>
				<p class="relaunch-muted"><?php esc_html_e( 'Old product and category URLs that changed, each sent to its new page with a 301. Matched through the ID table. Put them live when you switch the domain.', 'relaunch' ); ?></p>
				<div class="relaunch-summary is-3">
					<div class="relaunch-stat"><span><?php esc_html_e( 'Products', 'relaunch' ); ?></span><strong><?php echo (int) $by['product']; ?></strong><small><?php /* translators: %d: number */ printf( esc_html__( '%d URLs stay the same', 'relaunch' ), (int) $redirects['same']['product'] ); ?></small></div>
					<div class="relaunch-stat"><span><?php esc_html_e( 'Categories', 'relaunch' ); ?></span><strong><?php echo (int) $by['cat']; ?></strong><small><?php /* translators: %d: number */ printf( esc_html__( '%d URLs stay the same', 'relaunch' ), (int) $redirects['same']['cat'] ); ?></small></div>
					<div class="relaunch-stat"><span><?php esc_html_e( 'No new page', 'relaunch' ); ?></span><strong><?php echo (int) $redirects['missing']['product']; ?></strong><small><?php esc_html_e( 'Products not on this store', 'relaunch' ); ?></small></div>
				</div>
				<?php if ( $guessed ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'The old store doesn\'t share its category links, so old category URLs were built from WooCommerce\'s default /product-category/ base. Check one before you put them live.', 'relaunch' ); ?></p></div>
				<?php endif; ?>
				<?php if ( $redirects['rows'] ) : ?>
					<table class="widefat relaunch-table relaunch-redirects">
						<thead><tr><th><?php esc_html_e( 'Old URL', 'relaunch' ); ?></th><th><?php esc_html_e( 'New URL', 'relaunch' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( array_slice( $redirects['rows'], 0, 8 ) as $r ) : ?>
							<tr><td><code><?php echo esc_html( rawurldecode( $r['from'] ) ); ?></code></td><td><code><?php echo esc_html( rawurldecode( $r['to'] ) ); ?></code></td></tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<?php if ( count( $redirects['rows'] ) > 8 ) : ?>
						<p class="relaunch-muted relaunch-small"><?php /* translators: %d: number */ printf( esc_html__( 'And %d more in the download.', 'relaunch' ), count( $redirects['rows'] ) - 8 ); ?></p>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="relaunch-actions">
						<?php wp_nonce_field( 'relaunch_redirects' ); ?>
						<input type="hidden" name="action" value="relaunch_redirects">
						<label for="relaunch-redirect-format" class="relaunch-muted"><?php esc_html_e( 'Download as', 'relaunch' ); ?></label>
						<select name="format" id="relaunch-redirect-format">
							<?php foreach ( \Relaunch\Redirects\Redirects::FORMATS as $key => $f ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f[0] ); ?></option>
							<?php endforeach; ?>
						</select>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Download redirects', 'relaunch' ); ?></button>
					</form>
				<?php else : ?>
					<p><?php esc_html_e( 'No URL changed: no redirects needed.', 'relaunch' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<div class="relaunch-side">
		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Report for the client', 'relaunch' ); ?></h2>
			<p class="relaunch-muted"><?php esc_html_e( 'This check as a PDF: the numbers, the spot check, the links and the redirects.', 'relaunch' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'relaunch_report_pdf' ); ?>
				<input type="hidden" name="action" value="relaunch_report_pdf">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Download PDF report', 'relaunch' ); ?></button>
			</form>
		</div>
		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Emails', 'relaunch' ); ?></h2>
			<p>
				<?php
				if ( $report['mail_blocked'] ) {
					/* translators: %d: number of emails */
					printf( esc_html( _n( '%d email was held back during migration runs and sync. None left this store.', '%d emails were held back during migration runs. None left this store.', $report['mail_blocked'], 'relaunch' ) ), (int) $report['mail_blocked'] );
				} else {
					esc_html_e( 'Nothing tried to send an email during the migration runs and sync.', 'relaunch' );
				}
				?>
			</p>
		</div>
		<div class="relaunch-card">
			<h2><?php esc_html_e( 'How this is counted', 'relaunch' ); ?></h2>
			<ul class="relaunch-muted relaunch-small">
				<li><?php esc_html_e( 'Old store: everything the API returns, trash left out.', 'relaunch' ); ?></li>
				<li><?php esc_html_e( 'This store: only what Relaunch moved and is still here.', 'relaunch' ); ?></li>
				<li><?php esc_html_e( 'Years go by order date in the store\'s time zone. Totals are compared to the cent.', 'relaunch' ); ?></li>
				<li><?php esc_html_e( 'Field-level check: a sample per type, picked again at every check. On the command line, wp relaunch check --sample=all compares everything.', 'relaunch' ); ?></li>
			</ul>
			<p><button type="button" class="button" data-relaunch-job-restart="check"><?php esc_html_e( 'Check again', 'relaunch' ); ?></button></p>
		</div>
	</div>
</div>
