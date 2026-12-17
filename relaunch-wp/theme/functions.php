<?php
/**
 * Relaunch theme: assets per page, prototype behaviour hooks.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RL_VER', '1.0.0' );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/site.css', 'assets/css/wp.css' ) );
} );

/** Which page config applies: front page, 404 or the page slug. */
function rl_page_key() {
	if ( is_404() ) {
		return '404';
	}
	if ( is_front_page() ) {
		return 'home';
	}
	$o = get_queried_object();
	return ( $o instanceof WP_Post ) ? $o->post_name : '';
}

function rl_page_config() {
	static $map = null;
	if ( null === $map ) {
		$map = require __DIR__ . '/inc/page-assets.php';
	}
	return $map[ rl_page_key() ] ?? array( 'css' => array(), 'js' => array(), 'data' => array(), 'class' => array() );
}

add_action( 'wp_enqueue_scripts', function () {
	$u   = get_stylesheet_directory_uri() . '/assets/';
	$cfg = rl_page_config();

	wp_enqueue_style( 'rl-site', $u . 'css/site.css', array(), RL_VER );
	wp_enqueue_style( 'rl-wp', $u . 'css/wp.css', array( 'rl-site' ), RL_VER );
	wp_enqueue_style( 'rl-motion', $u . 'css/motion.css', array( 'rl-wp' ), RL_VER );
	$prev = 'rl-motion';
	foreach ( $cfg['css'] as $file ) {
		$h = 'rl-css-' . basename( $file, '.css' );
		wp_enqueue_style( $h, $u . 'css/pages/' . $file, array( $prev ), RL_VER );
		$prev = $h;
	}

	wp_enqueue_script( 'rl-app', $u . 'js/app.js', array(), RL_VER, true );
	$data         = $cfg['data'];
	$data['slug'] = rl_page_key();
	wp_add_inline_script(
		'rl-app',
		'window.RL_ASSETS=' . wp_json_encode( $u . 'img/' ) . ';(function(d){for(var k in d)document.body.dataset[k]=d[k];})(' . wp_json_encode( $data ) . ');',
		'before'
	);
	wp_enqueue_script( 'rl-motion', $u . 'js/motion.js', array( 'rl-app' ), RL_VER, true );
	$prev = 'rl-motion';
	foreach ( $cfg['js'] as $file ) {
		$h = 'rl-js-' . basename( $file, '.js' );
		wp_enqueue_script( $h, $u . 'js/pages/' . $file, array( $prev ), RL_VER, true );
		$prev = $h;
	}
} );

add_filter( 'body_class', function ( $classes ) {
	return array_merge( $classes, rl_page_config()['class'] );
} );

/** Toast element used by the prototype scripts for feedback messages. */
add_action( 'wp_footer', function () {
	echo '<div class="toast" id="toast"></div>';
}, 5 );

/**
 * Content and template parts refer to images under /wp-content/themes/relaunch/.
 * While the theme runs under another folder name (the WPVibe draft preview), point them there.
 */
add_filter( 'render_block', function ( $html ) {
	$real = wp_make_link_relative( get_stylesheet_directory_uri() );
	if ( '/wp-content/themes/relaunch' !== $real && false !== strpos( $html, '/wp-content/themes/relaunch/' ) ) {
		$html = str_replace( '/wp-content/themes/relaunch/', $real . '/', $html );
	}
	return $html;
} );
