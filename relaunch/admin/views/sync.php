<?php
/**
 * Step 6: sync until go-live. On/off, last synced and what came across, conflicts, and the
 * go-live checklist from the spec.
 */
defined( 'ABSPATH' ) || exit;

use Relaunch\Admin\Admin;
use Relaunch\Sync\Sync;

$s         = Sync::state();
$blocker   = Sync::blocker();
$autostart = ! empty( $_GET['autostart'] ); // phpcs:ignore WordPress.Security.NonceVerification
$running   = 'running' === $s['status'];
$failed    = 'error' === $s['status'];
$mode      = $running ? 'resume' : ( $autostart && $s['enabled'] ? 'start' : '' );
$when      = function ( $t ) {
	return $t ? wp_date( get_option( 'date_format' ) . ' H:i', $t ) : '—';
};
$next      = wp_next_scheduled( Sync::HOOK );
$labels    = array(
	'customer' => __( 'customers', 'relaunch' ),
	'order'    => __( 'orders', 'relaunch' ),
	'refund'   => __( 'refunds', 'relaunch' ),
	'note'     => __( 'order notes', 'relaunch' ),
	'stock'    => __( 'stock levels', 'relaunch' ),
);
$came      = function ( array $counts ) use ( $labels ) {
	$out = array();
	foreach ( $labels as $type => $label ) {
		$c = $counts[ $type ] ?? array();
		$n = ( $c['created'] ?? 0 ) + ( $c['updated'] ?? 0 );
		if ( $n ) {
			$parts = array();
			if ( ! empty( $c['created'] ) ) {
				/* translators: %d: number */
				$parts[] = sprintf( __( '%d new', 'relaunch' ), $c['created'] );
			}
			if ( ! empty( $c['updated'] ) ) {
				/* translators: %d: number */
				$parts[] = sprintf( __( '%d updated', 'relaunch' ), $c['updated'] );
			}
			$out[] = '<strong>' . esc_html( $label ) . '</strong> ' . esc_html( implode( ', ', $parts ) );
		}
	}
	return $out ? implode( ' · ', $out ) : esc_html__( 'Nothing new', 'relaunch' );
};
$checklist = Sync::checklist();
$order_url = function ( $id ) {
	$order = wc_get_order( $id );
	return $order ? $order->get_edit_order_url() : '#';
};
?>

<?php if ( $s['enabled'] ) : ?>
	<div class="notice notice-warning inline relaunch-notice"><p><strong><?php esc_html_e( 'Emails are off on this store while sync is on.', 'relaunch' ); ?></strong> <?php esc_html_e( 'Synced orders and customers never get an email from the new store. They come back on when you switch sync off.', 'relaunch' ); ?></p></div>
<?php endif; ?>

<div class="relaunch-columns">
	<div class="relaunch-main">

		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Keep the new store up to date', 'relaunch' ); ?></h2>
			<p class="relaunch-muted"><?php esc_html_e( 'Every 15 minutes Relaunch copies what is new or changed on the old store: orders with their notes and refunds, new customers, and stock. The old store stays read-only.', 'relaunch' ); ?></p>
			<?php if ( $blocker && ! $s['enabled'] ) : ?>
				<div class="notice notice-info inline"><p><?php echo esc_html( $blocker ); ?></p></div>
			<?php else : ?>
				<div class="relaunch-summary is-3">
					<div class="relaunch-stat">
						<span><?php esc_html_e( 'Sync', 'relaunch' ); ?></span>
						<strong class="<?php echo $s['enabled'] ? 'is-ok' : ''; ?>"><?php echo $s['enabled'] ? esc_html__( 'On', 'relaunch' ) : esc_html__( 'Off', 'relaunch' ); ?></strong>
						<small><?php echo $s['enabled'] && $next ? esc_html( sprintf( /* translators: %s: time */ __( 'Next run at %s', 'relaunch' ), wp_date( 'H:i', $next ) ) ) : '&nbsp;'; ?></small>
					</div>
					<div class="relaunch-stat">
						<span><?php esc_html_e( 'Last synced', 'relaunch' ); ?></span>
						<strong><?php echo esc_html( $s['last_at'] ? wp_date( 'H:i', $s['last_at'] ) : '—' ); ?></strong>
						<small><?php echo esc_html( $s['last_at'] ? wp_date( get_option( 'date_format' ), $s['last_at'] ) : __( 'Not yet', 'relaunch' ) ); ?></small>
					</div>
					<div class="relaunch-stat">
						<span><?php esc_html_e( 'Conflicts', 'relaunch' ); ?></span>
						<strong class="<?php echo $s['conflicts'] ? 'is-error' : ''; ?>"><?php echo (int) count( $s['conflicts'] ); ?></strong>
						<small><?php esc_html_e( 'Orders changed on both stores', 'relaunch' ); ?></small>
					</div>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="relaunch-actions">
					<?php wp_nonce_field( 'relaunch_sync_switch' ); ?>
					<input type="hidden" name="action" value="relaunch_sync_switch">
					<?php if ( $s['enabled'] ) : ?>
						<span class="relaunch-muted"><?php esc_html_e( 'Runs through WP-Cron, so it needs visits to this site or a server cron job.', 'relaunch' ); ?></span>
						<button type="submit" class="button" name="on" value=""><?php esc_html_e( 'Switch sync off', 'relaunch' ); ?></button>
						<button type="button" class="button button-primary" data-relaunch-job-restart="sync" <?php disabled( $running ); ?>><?php esc_html_e( 'Sync now', 'relaunch' ); ?></button>
					<?php else : ?>
						<span class="relaunch-muted"><?php esc_html_e( 'The first sync starts right away.', 'relaunch' ); ?></span>
						<button type="submit" class="button button-primary" name="on" value="1"><?php esc_html_e( 'Switch sync on', 'relaunch' ); ?></button>
					<?php endif; ?>
				</form>
			<?php endif; ?>
		</div>

		<div class="relaunch-card" data-relaunch-job="sync" <?php echo $mode || $failed ? '' : 'hidden'; ?> data-autostart="<?php echo esc_attr( $mode ); ?>">
			<h2><?php esc_html_e( 'Syncing', 'relaunch' ); ?></h2>
			<div class="relaunch-bar is-large"><span style="width:<?php echo (int) ( $running ? $s['progress'] : 0 ); ?>%"></span></div>
			<p class="relaunch-job-label"><?php echo esc_html( $running ? $s['label'] : __( 'Starting…', 'relaunch' ) ); ?></p>
			<?php if ( $failed ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $s['error'] ); ?></p></div>
			<?php endif; ?>
			<p class="relaunch-job-error notice notice-error inline" hidden></p>
			<p><button type="button" class="button relaunch-job-start" <?php echo $failed ? '' : 'hidden'; ?>><?php esc_html_e( 'Try again', 'relaunch' ); ?></button></p>
		</div>

		<?php if ( $s['conflicts'] ) : ?>
			<div class="relaunch-card">
				<h2><?php esc_html_e( 'Conflicts', 'relaunch' ); ?></h2>
				<p class="relaunch-muted"><?php esc_html_e( 'Changed on this store after they were synced, and changed again on the old store. Relaunch left them alone. Per order: make the old store\'s change here by hand, or take the old store\'s version, which overwrites the change made here.', 'relaunch' ); ?></p>
				<table class="widefat relaunch-table">
					<thead><tr><th><?php esc_html_e( 'Order', 'relaunch' ); ?></th><th><?php esc_html_e( 'Seen', 'relaunch' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $s['conflicts'] as $old_id => $c ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( $order_url( $c['new_id'] ) ); ?>">#<?php echo esc_html( $c['number'] ); ?></a></td>
							<td><?php echo esc_html( $when( $c['at'] ) ); ?></td>
							<td class="relaunch-right">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'relaunch_sync_take_old' ); ?>
									<input type="hidden" name="action" value="relaunch_sync_take_old">
									<input type="hidden" name="order" value="<?php echo (int) $old_id; ?>">
									<button type="submit" class="button"><?php esc_html_e( 'Take the old store\'s version', 'relaunch' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<?php if ( $s['history'] ) : ?>
			<div class="relaunch-card">
				<h2><?php esc_html_e( 'What came across', 'relaunch' ); ?></h2>
				<table class="widefat relaunch-table">
					<thead><tr><th><?php esc_html_e( 'When', 'relaunch' ); ?></th><th></th><th class="num"><?php esc_html_e( 'Took', 'relaunch' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $s['history'] as $h ) : ?>
						<tr>
							<td class="col-fill"><?php echo esc_html( $when( $h['at'] ) ); ?></td>
							<td>
								<?php echo wp_kses( $came( $h['counts'] ), array( 'strong' => array() ) ); ?>
								<?php foreach ( array_slice( $h['log'], 0, 5 ) as $l ) : ?>
									<br><span class="relaunch-muted relaunch-small"><?php echo esc_html( $l[1] ); ?></span>
								<?php endforeach; ?>
							</td>
							<td class="num"><?php echo esc_html( sprintf( /* translators: %d: seconds */ __( '%ds', 'relaunch' ), $h['seconds'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>

	<div class="relaunch-side">
		<div class="relaunch-card" id="golive">
			<h2><?php esc_html_e( 'Go-live checklist', 'relaunch' ); ?></h2>
			<p class="relaunch-muted relaunch-small"><?php esc_html_e( 'The short version of the go-live runbook. Plan the day with the full runbook: who does what, the timings, and how to go back if something is wrong.', 'relaunch' ); ?></p>
			<ol class="relaunch-checks relaunch-golive">
				<?php
				$n = 0;
				foreach ( $checklist as $key => $item ) :
					$n++;
					list( $label, $help, $done, $manual ) = $item;
					?>
					<li>
						<span class="relaunch-badge <?php echo $done ? 'is-ok' : ''; ?>"><?php echo $done ? '&#10003;' : (int) $n; ?></span>
						<div>
							<strong><?php echo esc_html( $label ); ?></strong>
							<span><?php echo esc_html( $done ? sprintf( /* translators: %s: date and time */ __( 'Done %s', 'relaunch' ), $when( $done ) ) : $help ); ?></span>
							<?php if ( $manual && $s['last_at'] ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'relaunch_sync_check' ); ?>
									<input type="hidden" name="action" value="relaunch_sync_check">
									<input type="hidden" name="item" value="<?php echo esc_attr( $key ); ?>">
									<input type="hidden" name="done" value="<?php echo $done ? '' : '1'; ?>">
									<button type="submit" class="button-link"><?php echo $done ? esc_html__( 'Not done yet', 'relaunch' ) : esc_html__( 'Mark as done', 'relaunch' ); ?></button>
								</form>
							<?php endif; ?>
							<?php if ( 'redirects' === $key && ! $done ) : ?>
								<a href="<?php echo esc_url( Admin::url( 'check' ) . '#redirects' ); ?>"><?php esc_html_e( 'Download the redirects', 'relaunch' ); ?></a>
							<?php endif; ?>
							<?php if ( 'indexing' === $key && ! $done && $checklist['domain'][2] ) : ?>
								<a href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php esc_html_e( 'Open Settings → Reading', 'relaunch' ); ?></a>
							<?php endif; ?>
							<?php if ( 'check' === $key && ! $done && $checklist['final_sync'][2] ) : ?>
								<a href="<?php echo esc_url( Admin::url( 'check', array( 'autostart' => 1 ) ) ); ?>"><?php esc_html_e( 'Run the check', 'relaunch' ); ?></a>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<div class="relaunch-card">
			<h2><?php esc_html_e( 'How sync decides', 'relaunch' ); ?></h2>
			<ul class="relaunch-muted relaunch-small">
				<li><?php esc_html_e( 'The old store is the live shop, so its version wins: orders, customers and stock are copied over what is here.', 'relaunch' ); ?></li>
				<li><?php esc_html_e( 'Except an order somebody changed on this store after it was synced. That one is left alone and listed as a conflict.', 'relaunch' ); ?></li>
				<li><?php esc_html_e( 'Everything sync writes belongs to the last migration run. Undo that run and the synced items go too.', 'relaunch' ); ?></li>
			</ul>
		</div>
	</div>
</div>
