<?php
/**
 * Step 5: migrate. Products, then customers and orders, with an undo per run.
 */
defined( 'ABSPATH' ) || exit;

use Relaunch\Admin\Admin;
use Relaunch\Migrate\IdMap;
use Relaunch\Migrate\Migrator;
use Relaunch\Migrate\Undo;
use Relaunch\Trial\TrialRun;

$state   = Migrator::state();
$runs    = Migrator::runs();
$blocker = Migrator::blocker();
$trial   = TrialRun::report();
$undo    = Undo::state();
$status  = $state['status'] ?? '';
$active  = in_array( $status, array( 'running', 'paused' ), true );
$n       = function ( $v ) {
	return esc_html( number_format_i18n( (int) $v ) );
};
$mode = array( 'running' => 'resume', 'paused' => 'paused' )[ $status ] ?? '';
?>

<?php if ( ! $active && ! empty( $_GET['undone'] ) && $undo && 'done' === $undo['status'] ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
	<div class="notice notice-success inline relaunch-notice"><p>
		<?php
		$parts = array();
		foreach ( $undo['deleted'] as $type => $count ) {
			$parts[] = $count . ' ' . $type;
		}
		/* translators: 1: run id, 2: what was deleted */
		printf( esc_html__( 'Run %1$s undone. Deleted from this store: %2$s. Nothing else was touched.', 'relaunch' ), esc_html( $undo['run_id'] ), esc_html( $parts ? implode( ', ', $parts ) : __( 'nothing', 'relaunch' ) ) );
		?>
	</p></div>
<?php endif; ?>

<?php if ( $active ) : ?>
	<div class="notice notice-warning inline relaunch-notice"><p><strong><?php esc_html_e( 'Emails are off on this store while the run is going.', 'relaunch' ); ?></strong> <?php esc_html_e( 'No order, account or stock emails can go out by accident.', 'relaunch' ); ?></p></div>
<?php endif; ?>

<div class="relaunch-card" data-relaunch-job="migrate" data-autostart="<?php echo esc_attr( $mode ); ?>" <?php echo $active ? '' : 'hidden'; ?>>
	<h2>
		<?php
		/* translators: %s: run id */
		printf( esc_html__( 'Migrating · run %s', 'relaunch' ), '<code>' . esc_html( $state['run_id'] ?? '' ) . '</code>' );
		?>
	</h2>
	<p class="relaunch-muted"><?php esc_html_e( 'The old store is only read. You can pause and come back; closing this page pauses it too.', 'relaunch' ); ?></p>
	<div class="relaunch-bar is-large"><span style="width:<?php echo (int) ( $state['progress'] ?? 0 ); ?>%"></span></div>
	<p class="relaunch-job-label"><?php echo esc_html( $state['label'] ?? '' ); ?></p>
	<p class="relaunch-job-error notice notice-error inline" hidden></p>
	<p>
		<button type="button" class="button relaunch-job-pause" hidden><?php esc_html_e( 'Pause', 'relaunch' ); ?></button>
		<button type="button" class="button button-primary relaunch-job-resume" hidden><?php esc_html_e( 'Resume', 'relaunch' ); ?></button>
		<button type="button" class="button relaunch-job-start" hidden><?php esc_html_e( 'Try again', 'relaunch' ); ?></button>
	</p>
</div>

<div class="relaunch-card" data-relaunch-job="undo" data-autostart="<?php echo $undo && 'running' === $undo['status'] ? 'resume' : ''; ?>" <?php echo $undo && 'running' === $undo['status'] ? '' : 'hidden'; ?>>
	<h2><?php esc_html_e( 'Undoing a run', 'relaunch' ); ?></h2>
	<div class="relaunch-bar is-large"><span style="width:0%"></span></div>
	<p class="relaunch-job-label"></p>
	<p class="relaunch-job-error notice notice-error inline" hidden></p>
	<p><button type="button" class="button relaunch-job-start" hidden><?php esc_html_e( 'Try again', 'relaunch' ); ?></button></p>
</div>

<?php if ( ! $active ) : ?>
	<div class="relaunch-card">
		<h2><?php esc_html_e( 'Start a migration', 'relaunch' ); ?></h2>
		<?php if ( $blocker ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( $blocker ); ?> <a href="<?php echo esc_url( Admin::url( 'trial' ) ); ?>"><?php esc_html_e( 'Go to the trial run', 'relaunch' ); ?></a></p></div>
		<?php else : ?>
			<p><?php esc_html_e( 'Moves the products, customers and orders exactly as the last trial showed. You can run it again later: what was moved before gets updated, not duplicated.', 'relaunch' ); ?></p>
			<ul class="relaunch-plan">
				<li><strong><?php echo $n( $trial['products'] ); ?></strong> <?php esc_html_e( 'products', 'relaunch' ); ?> <span class="relaunch-muted">+ <?php echo $n( $trial['variations'] ); ?> <?php esc_html_e( 'variations', 'relaunch' ); ?></span></li>
				<li><strong><?php echo $n( $trial['images'] ); ?></strong> <?php esc_html_e( 'images, downloaded once each (same file twice = one image)', 'relaunch' ); ?></li>
				<li><strong><?php echo $n( $trial['categories_new'] ); ?></strong> <?php esc_html_e( 'new categories', 'relaunch' ); ?>, <strong><?php echo $n( $trial['terms_new'] ); ?></strong> <?php esc_html_e( 'new attribute terms', 'relaunch' ); ?></li>
				<li><strong><?php echo $n( $trial['customers'] ); ?></strong> <?php esc_html_e( 'customers', 'relaunch' ); ?>, <strong><?php echo $n( $trial['orders'] ); ?></strong> <?php esc_html_e( 'orders with their refunds and notes', 'relaunch' ); ?> <span class="relaunch-muted"><?php esc_html_e( '(totals as they were; no stock or emails)', 'relaunch' ); ?></span></li>
				<li><?php esc_html_e( 'Coupons with how often they were used, and product reviews with their ratings', 'relaunch' ); ?></li>
				<li><?php esc_html_e( 'The order history in WooCommerce Analytics, so the reports start where the old store left off', 'relaunch' ); ?></li>
			</ul>
		<?php endif; ?>
		<p class="relaunch-actions">
			<a class="button" href="<?php echo esc_url( Admin::url( 'trial' ) ); ?>"><?php esc_html_e( 'Back to trial', 'relaunch' ); ?></a>
			<button type="button" class="button button-primary" data-relaunch-job-restart="migrate" <?php disabled( (bool) $blocker ); ?>><?php echo $runs ? esc_html__( 'Run the migration again', 'relaunch' ) : esc_html__( 'Start migration', 'relaunch' ); ?></button>
		</p>
	</div>
<?php endif; ?>

<?php
// Progress per type for the current or last run.
if ( $state && ! in_array( $status, array( 'undone' ), true ) ) :
	$c     = $state['counts'];
	$steps = array( 'categories', 'attributes', 'products', 'variations', 'images', 'links', 'customers', 'orders', 'coupons', 'reviews', 'analytics', 'done' );
	$at    = array_search( $state['step'], $steps, true );
	$st    = function ( $step ) use ( $steps, $at, $status ) {
		$i = array_search( $step, $steps, true );
		if ( false === $at || $i < $at || 'done' === $status ) {
			return array( 'is-ok', __( 'Done', 'relaunch' ) );
		}
		if ( $i === $at ) {
			return 'paused' === $status ? array( 'is-warn', __( 'Paused', 'relaunch' ) ) : array( 'is-warn', __( 'Working', 'relaunch' ) );
		}
		return array( '', __( 'Waiting', 'relaunch' ) );
	};
	$num = function ( $type, $what ) use ( $c ) {
		return (int) ( $c[ $type ][ $what ] ?? 0 );
	};
	$rows = array(
		array( __( 'Categories', 'relaunch' ), 'categories', sprintf( __( '%d new', 'relaunch' ), $num( 'cat', 'created' ) ) ),
		array( __( 'Global attributes and terms', 'relaunch' ), 'attributes', sprintf( __( '%1$d attributes, %2$d terms new', 'relaunch' ), $num( 'attribute', 'created' ), $num( 'term', 'created' ) ) ),
		array( __( 'Products', 'relaunch' ), 'products', sprintf( __( '%1$d of %2$d · %3$d new, %4$d updated', 'relaunch' ), $state['done']['products'], $state['totals']['products'], $num( 'product', 'created' ), $num( 'product', 'updated' ) ) ),
		array( __( 'Variations', 'relaunch' ), 'variations', sprintf( __( '%1$d · %2$d new, %3$d updated', 'relaunch' ), $state['done']['variations'], $num( 'variation', 'created' ), $num( 'variation', 'updated' ) ) ),
		array( __( 'Images', 'relaunch' ), 'images', sprintf( __( '%1$d new, %2$d already there', 'relaunch' ), $num( 'image', 'created' ), $num( 'image', 'reused' ) ) ),
		array( __( 'Upsells, cross-sells, grouped', 'relaunch' ), 'links', __( 'Re-linked to the new IDs', 'relaunch' ) ),
		array( __( 'Customers', 'relaunch' ), 'customers', sprintf( __( '%1$d of %2$d · %3$d new, %4$d matched by email', 'relaunch' ), $state['done']['customers'] ?? 0, $state['totals']['customers'] ?? 0, $num( 'customer', 'created' ), $num( 'customer', 'matched' ) ) ),
		array( __( 'Orders', 'relaunch' ), 'orders', sprintf( __( '%1$d of %2$d · %3$d new, %4$d updated · %5$d refunds, %6$d notes', 'relaunch' ), $state['done']['orders'] ?? 0, $state['totals']['orders'] ?? 0, $num( 'order', 'created' ), $num( 'order', 'updated' ), $num( 'refund', 'created' ), $num( 'note', 'created' ) ) ),
		array( __( 'Coupons', 'relaunch' ), 'coupons', sprintf( __( '%1$d new, %2$d updated, %3$d already here', 'relaunch' ), $num( 'coupon', 'created' ), $num( 'coupon', 'updated' ), $num( 'coupon', 'matched' ) ) ),
		array( __( 'Reviews', 'relaunch' ), 'reviews', sprintf( __( '%1$d new, %2$d updated', 'relaunch' ), $num( 'review', 'created' ), $num( 'review', 'updated' ) ) ),
		/* translators: %d: number of orders */
		array( __( 'Analytics', 'relaunch' ), 'analytics', sprintf( __( '%d orders in the reports', 'relaunch' ), $num( 'analytics', 'imported' ) ) ),
	);
	?>
	<div class="relaunch-columns">
		<div class="relaunch-main">
			<div class="relaunch-card">
				<h2>
					<?php
					/* translators: %s: run id */
					printf( esc_html__( 'Run %s', 'relaunch' ), '<code>' . esc_html( $state['run_id'] ) . '</code>' );
					?>
				</h2>
				<table class="widefat relaunch-table">
					<thead><tr><th><?php esc_html_e( 'What', 'relaunch' ); ?></th><th><?php esc_html_e( 'Result', 'relaunch' ); ?></th><th><?php esc_html_e( 'Status', 'relaunch' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $rows as list( $label, $step, $result ) ) :
						list( $cls, $txt ) = $st( $step );
						?>
						<tr><td><?php echo esc_html( $label ); ?></td><td><?php echo esc_html( $result ); ?></td><td><span class="relaunch-badge <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $txt ); ?></span></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<?php if ( $state['log'] ) :
				$groups = array();
				foreach ( $state['log'] as list( $type, $msg ) ) {
					$groups[ $type ][] = $msg;
				}
				$names = array(
					'image_missing'  => __( 'Image not found on the old store', 'relaunch' ),
					'sku_suffixed'   => __( 'Duplicate SKU got -2', 'relaunch' ),
					'sku_taken'      => __( 'SKU already used on this store', 'relaunch' ),
					'attr_no_match'  => __( 'Attribute value left out', 'relaunch' ),
					'product_failed' => __( 'Product could not be saved', 'relaunch' ),
					'field_failed'   => __( 'Field could not be set', 'relaunch' ),
					'role_changed'   => __( 'Staff account came over as a customer', 'relaunch' ),
					'customer_failed'  => __( 'Customer could not be saved', 'relaunch' ),
					'customer_missing' => __( 'Order kept as a guest order', 'relaunch' ),
					'status_unknown'   => __( 'Order status not on this store, set to on hold', 'relaunch' ),
					'deleted_product'  => __( 'Order line kept as text (product not here)', 'relaunch' ),
					'tax_rate_missing' => __( 'Tax rate not set up on this store', 'relaunch' ),
					'order_failed'     => __( 'Order could not be saved', 'relaunch' ),
					'coupon_exists'    => __( 'Coupon code already on this store, kept as it is', 'relaunch' ),
					'coupon_failed'    => __( 'Coupon could not be saved', 'relaunch' ),
					'coupon_category'  => __( 'Coupon category not on this store', 'relaunch' ),
					'review_skipped'   => __( 'Review left out (product not here)', 'relaunch' ),
					'review_failed'    => __( 'Review could not be saved', 'relaunch' ),
					'image_failed'     => __( 'Image could not be saved', 'relaunch' ),
				);
				?>
				<div class="relaunch-card">
					<h2><?php esc_html_e( 'Notes from this run', 'relaunch' ); ?></h2>
					<table class="widefat relaunch-table">
						<tbody>
						<?php foreach ( $groups as $type => $msgs ) : ?>
							<tr><td><strong><?php echo esc_html( $names[ $type ] ?? $type ); ?></strong></td><td class="num"><?php echo $n( $state['log_counts'][ $type ] ?? count( $msgs ) ); ?></td><td class="col-examples"><?php foreach ( array_slice( $msgs, 0, 3 ) as $m ) : ?><div><?php echo esc_html( $m ); ?></div><?php endforeach; ?></td></tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<div class="relaunch-side">
			<div class="relaunch-card">
				<h2><?php esc_html_e( 'Safety', 'relaunch' ); ?></h2>
				<ul class="relaunch-checks">
					<li><span class="relaunch-badge is-ok">&#10003;</span><div><strong><?php esc_html_e( 'Old store untouched', 'relaunch' ); ?></strong><span><?php esc_html_e( 'Read-only API key.', 'relaunch' ); ?></span></div></li>
					<li><span class="relaunch-badge is-ok">&#10003;</span><div><strong><?php esc_html_e( 'Every new item is tagged with this run', 'relaunch' ); ?></strong><span><?php esc_html_e( 'Undo deletes exactly those and nothing else.', 'relaunch' ); ?></span></div></li>
					<li><span class="relaunch-badge is-ok">&#10003;</span><div><strong><?php esc_html_e( 'Orders keep their history', 'relaunch' ); ?></strong><span><?php esc_html_e( 'Totals, VAT, dates and order numbers as they were. No stock change, no payment call, no email.', 'relaunch' ); ?></span></div></li>
					<li><span class="relaunch-badge is-ok">&#10003;</span><div><strong><?php esc_html_e( 'Safe to run again', 'relaunch' ); ?></strong><span><?php esc_html_e( 'A rerun updates what it moved before.', 'relaunch' ); ?></span></div></li>
				</ul>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php if ( 'done' === $status ) : ?>
	<div class="relaunch-card relaunch-next">
		<h2><?php esc_html_e( 'Next: check the numbers', 'relaunch' ); ?></h2>
		<p class="relaunch-muted"><?php esc_html_e( 'Reads the old store again and puts its counts and order totals per year next to this store\'s.', 'relaunch' ); ?></p>
		<p><a class="button button-primary" href="<?php echo esc_url( Admin::url( 'check', array( 'autostart' => 1 ) ) ); ?>"><?php esc_html_e( 'Run the check', 'relaunch' ); ?></a></p>
	</div>
<?php endif; ?>

<?php if ( $runs ) : ?>
	<div class="relaunch-card">
		<h2><?php esc_html_e( 'Runs', 'relaunch' ); ?></h2>
		<table class="widefat relaunch-table relaunch-runs">
			<thead><tr>
				<th><?php esc_html_e( 'Run', 'relaunch' ); ?></th>
				<th><?php esc_html_e( 'Started', 'relaunch' ); ?></th>
				<th><?php esc_html_e( 'Products', 'relaunch' ); ?></th>
				<th><?php esc_html_e( 'Images', 'relaunch' ); ?></th>
				<th><?php esc_html_e( 'Customers', 'relaunch' ); ?></th>
				<th><?php esc_html_e( 'Orders', 'relaunch' ); ?></th>
				<th><?php esc_html_e( 'Status', 'relaunch' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $runs as $r ) :
				$c       = $r['counts'];
				$in_map  = IdMap::count_run( $r['id'] );
				$badge   = array( 'done' => 'is-ok', 'undone' => '', 'paused' => 'is-warn', 'running' => 'is-warn', 'error' => 'is-error', 'undoing' => 'is-warn' )[ $r['status'] ] ?? '';
				$can_undo = $in_map && 'undoing' !== $r['status'] && ! ( $active && $state['run_id'] === $r['id'] && 'paused' !== $status );
				?>
				<tr>
					<td><code><?php echo esc_html( $r['id'] ); ?></code></td>
					<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' H:i', $r['started_at'] ) ); ?></td>
					<td><?php printf( esc_html__( '%1$d new, %2$d updated', 'relaunch' ), (int) ( $c['product']['created'] ?? 0 ), (int) ( $c['product']['updated'] ?? 0 ) ); ?></td>
					<td><?php printf( esc_html__( '%1$d new, %2$d reused', 'relaunch' ), (int) ( $c['image']['created'] ?? 0 ), (int) ( $c['image']['reused'] ?? 0 ) ); ?></td>
					<td><?php printf( esc_html__( '%1$d new, %2$d matched', 'relaunch' ), (int) ( $c['customer']['created'] ?? 0 ), (int) ( $c['customer']['matched'] ?? 0 ) ); ?></td>
					<td><?php printf( esc_html__( '%1$d new, %2$d updated', 'relaunch' ), (int) ( $c['order']['created'] ?? 0 ), (int) ( $c['order']['updated'] ?? 0 ) ); ?></td>
					<td><span class="relaunch-badge <?php echo esc_attr( $badge ); ?>"><?php echo esc_html( ucfirst( $r['status'] ) ); ?></span></td>
					<td class="relaunch-right">
						<?php if ( $can_undo ) : ?>
							<button type="button" class="button-link relaunch-link-danger" data-relaunch-job-restart="undo" data-params="<?php echo esc_attr( wp_json_encode( array( 'run' => $r['id'] ) ) ); ?>" data-confirm="<?php echo esc_attr( sprintf( /* translators: %s: run id */ __( 'Delete everything run %s created on this store? Things it only updated stay as they are.', 'relaunch' ), $r['id'] ) ); ?>"><?php esc_html_e( 'Undo this run', 'relaunch' ); ?></button>
						<?php elseif ( ! $in_map && 'undone' !== $r['status'] ) : ?>
							<span class="relaunch-muted"><?php esc_html_e( 'Created nothing new', 'relaunch' ); ?></span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
