<?php
/**
 * One product, old against new. Rendered by Admin::ajax_mapping_preview().
 *
 * @var array $p        Old product from the REST API.
 * @var array $plan     Mapper::product() result.
 * @var int   $index
 * @var array $products
 */
defined( 'ABSPATH' ) || exit;

$problems = array_filter( $plan['problems'], function ( $pr ) {
	return 'unmapped_field' !== $pr[0];
} );
?>
<h3 class="relaunch-preview-name"><?php echo esc_html( wp_specialchars_decode( $p['name'] ) ); ?> <span class="relaunch-muted">#<?php echo (int) $p['id']; ?></span></h3>
<div class="relaunch-compare">
	<div class="relaunch-compare-col is-old">
		<h4><?php esc_html_e( 'Old store', 'relaunch' ); ?></h4>
		<?php
		$shown = array();
		foreach ( $plan['fields'] as $f ) :
			if ( isset( $shown[ $f['old'] ] ) ) {
				continue;
			}
			$shown[ $f['old'] ] = true;
			?>
			<div><small><?php echo esc_html( $f['old'] ); ?></small><span><?php echo esc_html( mb_strimwidth( $f['old_value'], 0, 80, '…' ) ); ?></span></div>
		<?php endforeach; ?>
		<?php foreach ( $plan['attributes'] as $a ) : ?>
			<div><small><?php echo esc_html( $a['old'] ); ?></small><span><?php echo esc_html( implode( ', ', array_keys( $a['values'] ) ) ); ?></span></div>
		<?php endforeach; ?>
		<?php if ( $plan['categories'] ) : ?>
			<div><small><?php esc_html_e( 'Categories', 'relaunch' ); ?></small><span><?php echo esc_html( implode( ', ', wp_list_pluck( $plan['categories'], 'old' ) ) ); ?></span></div>
		<?php endif; ?>
	</div>
	<div class="relaunch-compare-col is-new">
		<h4><?php esc_html_e( 'New store', 'relaunch' ); ?></h4>
		<?php foreach ( $plan['fields'] as $f ) : ?>
			<div><small><?php echo esc_html( $f['label'] ); ?></small><span><?php echo '' === $f['value'] ? '—' : esc_html( mb_strimwidth( $f['value'], 0, 80, '…' ) ); ?></span></div>
		<?php endforeach; ?>
		<?php foreach ( $plan['attributes'] as $a ) : ?>
			<div><small><?php echo esc_html( $a['target'] ); ?></small><span><?php echo esc_html( implode( ', ', array_map( function ( $v ) {
				return '' === $v ? '?' : $v;
			}, $a['values'] ) ) ); ?></span></div>
		<?php endforeach; ?>
		<?php if ( $plan['categories'] ) : ?>
			<div><small><?php esc_html_e( 'Categories', 'relaunch' ); ?></small><span><?php echo esc_html( implode( ', ', wp_list_pluck( $plan['categories'], 'new' ) ) ); ?></span></div>
		<?php endif; ?>
	</div>
</div>
<?php if ( $problems ) : ?>
	<ul class="relaunch-preview-problems">
		<?php foreach ( $problems as $pr ) : ?>
			<li><span class="relaunch-badge is-warn">!</span> <?php echo esc_html( $pr[1] ); ?></li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
