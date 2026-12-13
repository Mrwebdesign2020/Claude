<?php
/**
 * Step 2: scan report. Shows progress while the scan runs, then the report.
 */
defined( 'ABSPATH' ) || exit;

use Relaunch\Admin\Admin;
use Relaunch\Scan\Scanner;

$state     = Scanner::state();
$report    = Scanner::report();
$autostart = ! empty( $_GET['autostart'] ); // phpcs:ignore WordPress.Security.NonceVerification
$running   = $state && 'running' === $state['status'];
$show_run  = $autostart || $running || ! $report;
$failed    = $state && 'error' === $state['status'];
if ( $running ) {
	$mode = 'resume';
} elseif ( $autostart || ( ! $report && ! $failed ) ) {
	$mode = 'start';
} else {
	$mode = '';
}

$n   = function ( $v ) {
	return esc_html( number_format_i18n( (int) $v ) );
};
$sum = function ( $rows ) {
	return array_sum( wp_list_pluck( (array) $rows, 'total' ) );
};
?>

<div class="relaunch-card relaunch-scan-run" id="relaunch-scan-run" <?php echo $show_run ? '' : 'hidden'; ?> data-autostart="<?php echo esc_attr( $mode ); ?>">
	<h2><?php esc_html_e( 'Scanning the old store', 'relaunch' ); ?></h2>
	<p class="relaunch-muted"><?php esc_html_e( 'Read-only. Keep this page open; you can come back to it if it stops.', 'relaunch' ); ?></p>
	<div class="relaunch-bar is-large"><span style="width:0%"></span></div>
	<p class="relaunch-scan-label"><?php esc_html_e( 'Starting…', 'relaunch' ); ?></p>
	<?php if ( $failed && ! $autostart ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $state['error'] ); ?></p></div>
	<?php endif; ?>
	<p class="relaunch-scan-error notice notice-error inline" hidden></p>
	<p><button type="button" class="button" id="relaunch-scan-start" <?php echo $failed && ! $autostart ? '' : 'hidden'; ?>><?php esc_html_e( 'Start the scan', 'relaunch' ); ?></button></p>
</div>

<?php
if ( ! $report || $autostart ) {
	return;
}

$t          = $report['totals'];
$types      = $report['product_types'];
$customers  = $sum( $t['customers'] );
$orders     = $sum( $t['orders'] );
$coupons    = $sum( $t['coupons'] );
$reviews    = $sum( $t['reviews'] );
$products   = $report['products_scanned'];
$range      = '';
if ( ! empty( $report['orders_first'] ) ) {
	$range = date_i18n( 'M Y', strtotime( $report['orders_first'] ) ) . ' – ' . date_i18n( 'M Y', strtotime( $report['orders_last'] ) );
}
$type_line = array();
foreach ( $types as $type => $count ) {
	$type_line[] = number_format_i18n( $count ) . ' ' . $type;
}
?>

<div class="relaunch-summary">
	<div class="relaunch-stat"><span><?php esc_html_e( 'Products', 'relaunch' ); ?></span><strong><?php echo $n( $products ); ?></strong><small><?php echo esc_html( implode( ' · ', $type_line ) ); ?></small></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Variations', 'relaunch' ); ?></span><strong><?php echo $n( $report['variations'] ); ?></strong><small><?php printf( esc_html__( 'on %s products', 'relaunch' ), $n( $types['variable'] ?? 0 ) ); ?></small></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Customers', 'relaunch' ); ?></span><strong><?php echo $n( $customers ); ?></strong><small><?php printf( esc_html__( 'plus %s guest orders', 'relaunch' ), $n( $report['guest_orders'] ) ); ?></small></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Orders', 'relaunch' ); ?></span><strong><?php echo $n( $orders ); ?></strong><small><?php echo esc_html( $range ); ?></small></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Images', 'relaunch' ); ?></span><strong><?php echo $n( $report['images'] ); ?></strong><small><?php esc_html_e( 'used by products', 'relaunch' ); ?></small></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Coupons', 'relaunch' ); ?></span><strong><?php echo $n( $coupons ); ?></strong><small><?php printf( esc_html__( '%s reviews', 'relaunch' ), $n( $reviews ) ); ?></small></div>
</div>

<div class="relaunch-columns">
	<div class="relaunch-main">
		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Custom fields on products', 'relaunch' ); ?></h2>
			<p class="relaunch-muted"><?php esc_html_e( 'Every extra field found on the old products, how often it is filled, and where it probably comes from.', 'relaunch' ); ?></p>
			<?php if ( ! $report['fields'] ) : ?>
				<p><?php esc_html_e( 'No custom fields found.', 'relaunch' ); ?></p>
			<?php else : ?>
				<table class="widefat striped relaunch-table">
					<thead><tr>
						<th><?php esc_html_e( 'Field', 'relaunch' ); ?></th>
						<th class="col-fill"><?php esc_html_e( 'Filled', 'relaunch' ); ?></th>
						<th><?php esc_html_e( 'Sample values', 'relaunch' ); ?></th>
						<th><?php esc_html_e( 'Detected type', 'relaunch' ); ?></th>
						<th><?php esc_html_e( 'Probably from', 'relaunch' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $report['fields'] as $f ) : ?>
						<tr>
							<td><code><?php echo esc_html( $f['key'] ); ?></code></td>
							<td class="col-fill"><span class="relaunch-bar"><span style="width:<?php echo (int) $f['fill_rate']; ?>%"></span></span> <?php echo (int) $f['fill_rate']; ?>%</td>
							<td class="col-samples" title="<?php echo esc_attr( implode( "\n", $f['samples'] ) ); ?>"><?php echo esc_html( implode( ' · ', array_slice( $f['samples'], 0, 3 ) ) ); ?></td>
							<td><?php echo esc_html( $f['type_label'] ); ?></td>
							<td><?php echo $f['source'] ? esc_html( $f['source'] ) : '<span class="relaunch-muted">' . esc_html__( 'Unknown', 'relaunch' ) . '</span>'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<div class="relaunch-card">
			<h2><?php esc_html_e( 'More counts', 'relaunch' ); ?></h2>
			<div class="relaunch-grid3">
				<div>
					<h3><?php esc_html_e( 'Orders by status', 'relaunch' ); ?></h3>
					<dl class="relaunch-kv">
						<?php foreach ( $t['orders'] as $row ) : if ( ! $row['total'] ) { continue; } ?>
							<dt><?php echo esc_html( $row['name'] ); ?></dt><dd><?php echo $n( $row['total'] ); ?></dd>
						<?php endforeach; ?>
					</dl>
				</div>
				<div>
					<h3><?php esc_html_e( 'Orders per year', 'relaunch' ); ?></h3>
					<dl class="relaunch-kv">
						<?php foreach ( $report['orders_per_year'] as $year => $count ) : ?>
							<dt><?php echo (int) $year; ?></dt><dd><?php echo $n( $count ); ?></dd>
						<?php endforeach; ?>
					</dl>
				</div>
				<div>
					<h3><?php esc_html_e( 'Catalogue', 'relaunch' ); ?></h3>
					<dl class="relaunch-kv">
						<dt><?php esc_html_e( 'Categories', 'relaunch' ); ?></dt><dd><?php echo $n( $report['categories'] ); ?></dd>
						<dt><?php esc_html_e( 'Tags', 'relaunch' ); ?></dt><dd><?php echo $n( $report['tags'] ); ?></dd>
						<?php foreach ( $report['product_statuses'] as $status => $count ) : ?>
							<dt><?php echo esc_html( ucfirst( $status ) ); ?></dt><dd><?php echo $n( $count ); ?></dd>
						<?php endforeach; ?>
					</dl>
				</div>
			</div>
		</div>
	</div>

	<div class="relaunch-side">
		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Attributes', 'relaunch' ); ?></h2>
			<p class="relaunch-muted">
				<?php
				/* translators: 1: number of global attributes, 2: number of per-product attributes */
				printf( esc_html__( '%1$d global, %2$d per product.', 'relaunch' ), count( $report['global_attributes'] ), count( $report['local_attributes'] ) );
				?>
			</p>
			<dl class="relaunch-kv">
				<?php foreach ( $report['global_attributes'] as $a ) : ?>
					<dt><?php echo esc_html( $a['name'] ); ?> <span class="relaunch-muted">(<?php esc_html_e( 'global', 'relaunch' ); ?>)</span></dt>
					<dd><?php printf( esc_html__( '%d values', 'relaunch' ), count( $a['terms'] ) ); ?></dd>
				<?php endforeach; ?>
				<?php foreach ( $report['local_attributes'] as $a ) : ?>
					<dt><?php echo esc_html( $a['name'] ); ?> <span class="relaunch-muted">(<?php esc_html_e( 'per product', 'relaunch' ); ?>)</span></dt>
					<dd><?php printf( esc_html__( '%s products', 'relaunch' ), $n( $a['products'] ) ); ?></dd>
				<?php endforeach; ?>
			</dl>
			<?php foreach ( $report['local_attributes'] as $a ) : foreach ( $a['near_duplicates'] as $group ) : ?>
				<div class="notice notice-warning inline relaunch-notice">
					<p>
						<?php
						$quoted = array_map( function ( $v ) {
							return '"' . $v . '"';
						}, $group );
						/* translators: 1: number of spellings, 2: attribute name, 3: the spellings */
						printf( esc_html__( '%1$d spellings of the same %2$s value: %3$s. You can merge them in the mapping step.', 'relaunch' ), count( $group ), esc_html( $a['name'] ), esc_html( implode( ', ', $quoted ) ) );
						?>
					</p>
				</div>
			<?php endforeach; endforeach; ?>
		</div>

		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Found, but not moved in version 1', 'relaunch' ); ?></h2>
			<ul class="relaunch-warnings">
				<?php foreach ( $report['warnings'] as $w ) : ?>
					<li>
						<strong><?php echo esc_html( $w['label'] ); ?></strong>
						<?php if ( true === $w['found'] ) : ?>
							<span class="relaunch-badge is-warn"><?php echo esc_html( $w['detail'] ? $w['detail'] : __( 'Found', 'relaunch' ) ); ?></span>
						<?php elseif ( false === $w['found'] ) : ?>
							<span class="relaunch-badge is-ok"><?php esc_html_e( 'Not found', 'relaunch' ); ?></span>
						<?php else : ?>
							<span class="relaunch-badge"><?php echo esc_html( $w['detail'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</div>

<p class="relaunch-actions">
	<span class="relaunch-muted">
		<?php
		/* translators: %s: time since the scan */
		printf( esc_html__( 'Scanned %s ago.', 'relaunch' ), esc_html( human_time_diff( $report['finished_at'] ) ) );
		?>
	</span>
	<button type="button" class="button" id="relaunch-scan-again"><?php esc_html_e( 'Scan again', 'relaunch' ); ?></button>
	<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=relaunch_scan_download' ), 'relaunch_scan_download' ) ); ?>"><?php esc_html_e( 'Download scan (JSON)', 'relaunch' ); ?></a>
	<a class="button button-primary disabled" aria-disabled="true" title="<?php esc_attr_e( 'Mapping comes in the next build', 'relaunch' ); ?>"><?php esc_html_e( 'Continue to mapping', 'relaunch' ); ?></a>
</p>
