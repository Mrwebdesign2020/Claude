<?php
/**
 * Step 4: trial run. Runs the whole migration in memory and lists what would go wrong. Writes nothing.
 */
defined( 'ABSPATH' ) || exit;

use Relaunch\Admin\Admin;
use Relaunch\Mapping\Mapping;
use Relaunch\Trial\TrialRun;

$state     = TrialRun::state();
$report    = TrialRun::report();
$autostart = ! empty( $_GET['autostart'] ); // phpcs:ignore WordPress.Security.NonceVerification
$running   = $state && 'running' === $state['status'];
$failed    = $state && 'error' === $state['status'];
$show_run  = $autostart || $running || ! $report;
if ( $running ) {
	$mode = 'resume';
} elseif ( $autostart || ( ! $report && ! $failed ) ) {
	$mode = 'start';
} else {
	$mode = '';
}
$n = function ( $v ) {
	return esc_html( number_format_i18n( (int) $v ) );
};
?>

<div class="relaunch-card" data-relaunch-job="trial" <?php echo $show_run ? '' : 'hidden'; ?> data-autostart="<?php echo esc_attr( $mode ); ?>">
	<h2><?php esc_html_e( 'Trial run', 'relaunch' ); ?></h2>
	<p class="relaunch-muted"><?php esc_html_e( 'Runs every product, customer and order through your mapping. Nothing is written to either store.', 'relaunch' ); ?></p>
	<div class="relaunch-bar is-large"><span style="width:0%"></span></div>
	<p class="relaunch-job-label"><?php esc_html_e( 'Starting…', 'relaunch' ); ?></p>
	<?php if ( $failed && ! $autostart ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $state['error'] ); ?></p></div>
	<?php endif; ?>
	<p class="relaunch-job-error notice notice-error inline" hidden></p>
	<p><button type="button" class="button relaunch-job-start" <?php echo $failed && ! $autostart ? '' : 'hidden'; ?>><?php esc_html_e( 'Start the trial', 'relaunch' ); ?></button></p>
</div>

<?php
if ( ! $report || $autostart ) {
	return;
}

$types    = TrialRun::problem_types( $report['settings'] );
$problems = $report['problems'];
$order    = array( 'error' => 0, 'warn' => 1, 'info' => 2 );
uksort( $problems, function ( $a, $b ) use ( $types, $order, $problems ) {
	$d = $order[ $types[ $a ][0] ] - $order[ $types[ $b ][0] ];
	return $d ? $d : $problems[ $b ]['count'] - $problems[ $a ]['count'];
} );
$count_by = array( 'error' => 0, 'warn' => 0, 'info' => 0 );
foreach ( $problems as $type => $p ) {
	$count_by[ $types[ $type ][0] ] += $p['count'];
}
$stale  = Mapping::hash( Mapping::get() ) !== $report['mapping_hash'];
$badges = array(
	'error' => array( 'is-error', __( 'Blocks', 'relaunch' ) ),
	'warn'  => array( 'is-warn', __( 'Warning', 'relaunch' ) ),
	'info'  => array( '', __( 'Info', 'relaunch' ) ),
);
?>

<?php if ( $stale ) : ?>
	<div class="notice notice-warning inline relaunch-notice"><p><?php esc_html_e( 'The mapping changed after this trial. Run it again to see the effect.', 'relaunch' ); ?></p></div>
<?php endif; ?>

<div class="relaunch-summary">
	<div class="relaunch-stat"><span><?php esc_html_e( 'Products', 'relaunch' ); ?></span><strong><?php echo $n( $report['products'] ); ?></strong><small><?php /* translators: %s: number */ printf( esc_html__( '+ %s variations', 'relaunch' ), $n( $report['variations'] ) ); // phpcs:ignore ?></small></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Customers', 'relaunch' ); ?></span><strong><?php echo $n( $report['customers'] ); ?></strong></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Orders', 'relaunch' ); ?></span><strong><?php echo $n( $report['orders'] ); ?></strong><small><?php /* translators: %s: number */ printf( esc_html__( '%s refunds', 'relaunch' ), $n( $report['refunds'] ) ); // phpcs:ignore ?></small></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Images', 'relaunch' ); ?></span><strong><?php echo $n( $report['images'] ); ?></strong></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Blocking', 'relaunch' ); ?></span><strong class="<?php echo $count_by['error'] ? 'is-error' : 'is-ok'; ?>"><?php echo $n( $count_by['error'] ); ?></strong><small><?php esc_html_e( 'must be fixed first', 'relaunch' ); ?></small></div>
	<div class="relaunch-stat"><span><?php esc_html_e( 'Warnings', 'relaunch' ); ?></span><strong><?php echo $n( $count_by['warn'] ); ?></strong><small><?php /* translators: %s: seconds */ printf( esc_html__( 'trial took %ss', 'relaunch' ), $n( $report['seconds'] ) ); // phpcs:ignore ?></small></div>
</div>

<div class="relaunch-columns">
	<div class="relaunch-main">
		<div class="relaunch-card">
			<h2><?php esc_html_e( 'What would go wrong', 'relaunch' ); ?></h2>
			<?php if ( ! $problems ) : ?>
				<p><?php esc_html_e( 'Nothing. Every product, customer and order goes through cleanly.', 'relaunch' ); ?></p>
			<?php else : ?>
				<table class="widefat relaunch-table relaunch-problems">
					<thead><tr>
						<th><?php esc_html_e( 'Problem', 'relaunch' ); ?></th>
						<th class="num"><?php esc_html_e( 'Count', 'relaunch' ); ?></th>
						<th><?php esc_html_e( 'Examples', 'relaunch' ); ?></th>
						<th><?php esc_html_e( 'What happens', 'relaunch' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $problems as $type => $p ) :
						$t = $types[ $type ];
						?>
						<tr class="is-<?php echo esc_attr( $t[0] ); ?>">
							<td><span class="relaunch-badge <?php echo esc_attr( $badges[ $t[0] ][0] ); ?>"><?php echo esc_html( $badges[ $t[0] ][1] ); ?></span> <strong><?php echo esc_html( $t[1] ); ?></strong></td>
							<td class="num"><?php echo $n( $p['count'] ); ?></td>
							<td class="col-examples">
								<?php foreach ( $p['examples'] as $ex ) : ?>
									<div><?php echo esc_html( $ex ); ?></div>
								<?php endforeach; ?>
							</td>
							<td><?php echo esc_html( $t[2] ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>

	<div class="relaunch-side">
		<div class="relaunch-card">
			<h2><?php esc_html_e( 'Safety checks', 'relaunch' ); ?></h2>
			<ul class="relaunch-checks">
				<li><span class="relaunch-badge is-ok">&#10003;</span><div><strong><?php esc_html_e( 'Nothing written', 'relaunch' ); ?></strong><span><?php esc_html_e( 'The trial only reads. Both stores are unchanged.', 'relaunch' ); ?></span></div></li>
				<li><span class="relaunch-badge is-ok">&#10003;</span><div><strong><?php esc_html_e( 'Old store read-only', 'relaunch' ); ?></strong><span><?php esc_html_e( 'The API key cannot change anything there.', 'relaunch' ); ?></span></div></li>
				<li><span class="relaunch-badge <?php echo $count_by['error'] ? 'is-error' : 'is-ok'; ?>"><?php echo $count_by['error'] ? '!' : '&#10003;'; ?></span><div><strong><?php echo $count_by['error'] ? esc_html__( 'Blocking problems found', 'relaunch' ) : esc_html__( 'No blocking problems', 'relaunch' ); ?></strong><span><?php echo $count_by['error'] ? esc_html__( 'Fix the rows marked "Blocks" on the old store or in the mapping, then run the trial again.', 'relaunch' ) : esc_html__( 'Ready for the migration.', 'relaunch' ); ?></span></div></li>
				<li><span class="relaunch-badge <?php echo $stale ? 'is-warn' : 'is-ok'; ?>"><?php echo $stale ? '!' : '&#10003;'; ?></span><div><strong><?php esc_html_e( 'Trial matches the mapping', 'relaunch' ); ?></strong><span><?php echo $stale ? esc_html__( 'The mapping changed since.', 'relaunch' ) : esc_html__( 'Run with the saved mapping.', 'relaunch' ); ?></span></div></li>
			</ul>
		</div>
		<div class="relaunch-card">
			<h2><?php esc_html_e( 'New on the store', 'relaunch' ); ?></h2>
			<dl class="relaunch-kv">
				<dt><?php esc_html_e( 'Categories to create', 'relaunch' ); ?></dt><dd><?php echo $n( $report['categories_new'] ); ?></dd>
				<dt><?php esc_html_e( 'Attribute terms to create', 'relaunch' ); ?></dt><dd><?php echo $n( $report['terms_new'] ); ?></dd>
			</dl>
		</div>
	</div>
</div>

<p class="relaunch-actions">
	<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=relaunch_trial_csv' ), 'relaunch_trial_csv' ) ); ?>"><?php esc_html_e( 'Download problems (CSV)', 'relaunch' ); ?></a>
	<button type="button" class="button" data-relaunch-job-restart="trial"><?php esc_html_e( 'Run the trial again', 'relaunch' ); ?></button>
	<a class="button" href="<?php echo esc_url( Admin::url( 'mapping' ) ); ?>"><?php esc_html_e( 'Back to mapping', 'relaunch' ); ?></a>
	<?php if ( $count_by['error'] || $stale ) : ?>
		<button type="button" class="button button-primary" disabled title="<?php esc_attr_e( 'Fix the blocking problems and run the trial again first', 'relaunch' ); ?>"><?php esc_html_e( 'Continue to migration', 'relaunch' ); ?></button>
	<?php else : ?>
		<a class="button button-primary" href="<?php echo esc_url( Admin::url( 'migrate' ) ); ?>"><?php esc_html_e( 'Continue to migration', 'relaunch' ); ?></a>
	<?php endif; ?>
</p>
