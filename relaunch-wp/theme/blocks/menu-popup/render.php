<?php
/**
 * Mobile pop-up menu (house standard): a menu button that opens a native <dialog>.
 * Links come from the wp_navigation post in the "ref" attribute (the same menu as the desktop nav).
 * Behaviour: assets/js/menu.js. Styles: assets/css/mobile.css.
 *
 * @var array $attributes
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rl_nav = ! empty( $attributes['ref'] ) ? get_post( (int) $attributes['ref'] ) : null;
if ( ! $rl_nav || 'wp_navigation' !== $rl_nav->post_type || 'publish' !== $rl_nav->post_status ) {
	return;
}

$rl_items = array();
$rl_walk  = function ( $blocks ) use ( &$rl_walk, &$rl_items ) {
	foreach ( $blocks as $b ) {
		if ( in_array( $b['blockName'], array( 'core/navigation-link', 'core/navigation-submenu' ), true ) && ! empty( $b['attrs']['url'] ) ) {
			$rl_items[] = array(
				'label' => wp_strip_all_tags( $b['attrs']['label'] ?? '' ),
				'url'   => $b['attrs']['url'],
			);
		}
		if ( ! empty( $b['innerBlocks'] ) ) {
			$rl_walk( $b['innerBlocks'] );
		}
	}
};
$rl_walk( parse_blocks( $rl_nav->post_content ) );
if ( ! $rl_items ) {
	return;
}

$rl_img = get_stylesheet_directory_uri() . '/assets/img/';
$rl_id  = wp_unique_id( 'rl-menu-' );
?>
<div class="rl-menu-popup">
	<button class="rl-menu-btn" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="<?php echo esc_attr( $rl_id ); ?>" aria-label="<?php esc_attr_e( 'Open menu', 'relaunch' ); ?>"><img src="<?php echo esc_url( $rl_img . 'menu-icon.svg' ); ?>" width="20" height="20" alt=""></button>
	<dialog class="rl-menu" id="<?php echo esc_attr( $rl_id ); ?>" aria-label="<?php esc_attr_e( 'Menu', 'relaunch' ); ?>">
		<div class="rl-menu__inner">
			<div class="rl-menu__head" style="--i:0">
				<a class="rl-menu__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Relaunch home', 'relaunch' ); ?>"><img src="<?php echo esc_url( $rl_img . 'logo-symbol-reversed.svg' ); ?>" width="44.3972" height="41.3872" alt=""><img src="<?php echo esc_url( $rl_img . 'logo-wordmark-white.svg' ); ?>" width="54.0763" height="10.5135" alt=""></a>
				<button class="rl-menu__close" type="button" data-rl-menu-close aria-label="<?php esc_attr_e( 'Close menu', 'relaunch' ); ?>"><span></span><span></span></button>
			</div>
			<nav class="rl-menu__nav" aria-label="<?php esc_attr_e( 'Main', 'relaunch' ); ?>">
				<ol class="rl-menu__list">
					<?php foreach ( $rl_items as $rl_i => $rl_item ) : ?>
						<li class="rl-menu__item" style="--i:<?php echo (int) $rl_i + 1; ?>"><a href="<?php echo esc_url( $rl_item['url'] ); ?>"><span class="rl-menu__nr"><?php echo esc_html( sprintf( '%02d', $rl_i + 1 ) ); ?></span><span class="rl-menu__label"><?php echo esc_html( $rl_item['label'] ); ?></span></a></li>
					<?php endforeach; ?>
				</ol>
			</nav>
			<div class="rl-menu__foot" style="--i:<?php echo count( $rl_items ) + 1; ?>">
				<a class="btn btn--on-dark rl-menu__cta" href="<?php echo esc_url( $attributes['ctaUrl'] ); ?>"><?php echo esc_html( $attributes['ctaText'] ); ?> <img src="<?php echo esc_url( $rl_img . 'arrow-ink.svg' ); ?>" width="16" height="16" alt=""></a>
				<a class="rl-menu__signin" href="<?php echo esc_url( $attributes['signinUrl'] ); ?>"><?php echo esc_html( $attributes['signinText'] ); ?></a>
			</div>
		</div>
	</dialog>
</div>
