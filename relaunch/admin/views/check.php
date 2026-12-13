<?php
/**
 * Step 7: check. 0.9 has the counts part: old store next to new store, per type, per order
 * status and per year (orders, order total, refunds). Redirects and the PDF report come in 0.95.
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
	</div>
	<div class="relaunch-side">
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
			</ul>
			<p><button type="button" class="button" data-relaunch-job-restart="check"><?php esc_html_e( 'Check again', 'relaunch' ); ?></button></p>
			<p class="relaunch-muted relaunch-small"><?php esc_html_e( 'Redirects and the PDF report come in the next build.', 'relaunch' ); ?></p>
		</div>
	</div>
</div>
