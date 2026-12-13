<?php
/**
 * Placeholder for steps that are not built yet.
 *
 * @var string $step
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="relaunch-card">
	<h2><?php esc_html_e( 'Coming in the next build', 'relaunch' ); ?></h2>
	<p class="relaunch-muted"><?php esc_html_e( 'This step is designed but not built yet. Start with Connect and the Scan report.', 'relaunch' ); ?></p>
	<p><a class="button" href="<?php echo esc_url( \Relaunch\Admin\Admin::url( 'scan' ) ); ?>"><?php esc_html_e( 'Back to the scan report', 'relaunch' ); ?></a></p>
</div>
