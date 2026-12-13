<?php
/**
 * Page frame shared by every step: header, stepper, notices, then the step's body.
 *
 * @var string     $step
 * @var array|null $connection
 */
defined( 'ABSPATH' ) || exit;

use Relaunch\Admin\Admin;

$states  = Admin::step_states( $step );
$scanned = (bool) \Relaunch\Scan\Scanner::report();
$titles = array(
	'connect' => __( 'Connect with API keys', 'relaunch' ),
	'scan'    => __( 'Scan report', 'relaunch' ),
	'mapping' => __( 'Map old fields to the new store', 'relaunch' ),
	'trial'   => __( 'Trial run', 'relaunch' ),
	'migrate' => __( 'Migrate', 'relaunch' ),
	'sync'    => __( 'Sync until go-live', 'relaunch' ),
	'check'   => __( 'Check', 'relaunch' ),
);
$notice = get_transient( 'relaunch_notice' );
delete_transient( 'relaunch_notice' );
$host     = function ( $url ) {
	$port = wp_parse_url( $url, PHP_URL_PORT );
	return wp_parse_url( $url, PHP_URL_HOST ) . ( $port ? ':' . $port : '' );
};
$old_host = $connection ? $host( $connection['url'] ) : '—';
$new_host = $host( home_url() );
?>
<div class="wrap relaunch">
	<p class="relaunch-eyebrow">Relaunch</p>
	<h1 class="relaunch-title"><?php echo esc_html( $titles[ $step ] ); ?></h1>
	<p class="relaunch-route">
		<?php
		/* translators: 1: old store host, 2: new store host */
		printf( esc_html__( 'Old store: %1$s → New store: %2$s', 'relaunch' ), '<strong>' . esc_html( $old_host ) . '</strong>', '<strong>' . esc_html( $new_host ) . '</strong>' );
		?>
	</p>

	<ol class="relaunch-stepper">
		<?php
		$n = 0;
		foreach ( Admin::STEPS as $key => $label ) :
			$n++;
			$state     = $states[ $key ];
			$available = 'connect' === $key
				|| ( 'scan' === $key && $connection )
				|| ( in_array( $key, array( 'mapping', 'trial' ), true ) && $connection && $scanned )
				|| ( 'migrate' === $key && $connection && $scanned && ( \Relaunch\Trial\TrialRun::report() || \Relaunch\Migrate\Migrator::runs() ) )
				|| ( 'sync' === $key && $connection && \Relaunch\Migrate\Migrator::report() )
				|| ( 'check' === $key && $connection && \Relaunch\Migrate\Migrator::runs() );
			?>
			<li class="relaunch-step is-<?php echo esc_attr( $state ); ?>">
				<?php if ( $available && 'current' !== $state ) : ?>
					<a href="<?php echo esc_url( Admin::url( $key ) ); ?>">
				<?php endif; ?>
				<span class="relaunch-step-dot"><?php echo 'done' === $state ? '&#10003;' : (int) $n; ?></span>
				<span class="relaunch-step-label"><?php echo esc_html( $label ); ?></span>
				<?php if ( $available && 'current' !== $state ) : ?>
					</a>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>

	<?php if ( $notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( $notice[0] ); ?> inline relaunch-notice"><p><?php echo esc_html( $notice[1] ); ?></p></div>
	<?php endif; ?>

	<div class="relaunch-body">
		<?php
		$view = RELAUNCH_DIR . 'admin/views/' . $step . '.php';
		if ( is_readable( $view ) ) {
			include $view;
		} else {
			include RELAUNCH_DIR . 'admin/views/coming.php';
		}
		?>
	</div>
</div>
