<?php
/**
 * Relaunch theme: assets per page, prototype behaviour hooks.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RL_VER', '1.2.1' );

// The copy is typeset already: keep -- in commands and code as written.
add_filter( 'run_wptexturize', '__return_false' );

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

/** Fluent Forms form ids per form element id, only where the plugin is active. */
function rl_form_ids() {
	if ( ! defined( 'FLUENTFORM' ) ) {
		return array();
	}
	$map = array(
		'contact' => array( 'contactForm' => 3 ),
		'pilot'   => array( 'pilotForm' => 4 ),
	);
	return $map[ rl_page_key() ] ?? array();
}

add_action( 'wp_enqueue_scripts', function () {
	$u   = get_stylesheet_directory_uri() . '/assets/';
	$cfg = rl_page_config();

	wp_enqueue_style( 'rl-site', $u . 'css/site.css', array(), RL_VER );
	wp_enqueue_style( 'rl-wp', $u . 'css/wp.css', array( 'rl-site' ), RL_VER );
	wp_enqueue_style( 'rl-motion', $u . 'css/motion.css', array( 'rl-wp' ), RL_VER );
	wp_enqueue_style( 'rl-mobile', $u . 'css/mobile.css', array( 'rl-motion' ), RL_VER );
	$prev = 'rl-mobile';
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
	// Bridge: the designed contact and pilot forms post to Fluent Forms, which
	// validates, stores the entry and sends the notifications.
	$forms = rl_form_ids();
	if ( $forms ) {
		wp_add_inline_script(
			'rl-app',
			'(function(ajax,ids,post){window.RL=window.RL||{};RL.submit=function(form){var id=ids[form.id];if(!id)return Promise.resolve({ok:true});'
			. 'var d=new URLSearchParams();Array.prototype.forEach.call(form.elements,function(el){if(!el.name||el.disabled)return;'
			. 'if(el.type==="checkbox"){if(el.checked)d.append(el.name+"[]","yes");return;}d.append(el.name,el.value);});'
			. 'd.append("__fluent_form_embded_post_id",String(post));var b=new URLSearchParams({action:"fluentform_submit",form_id:String(id),data:d.toString()});'
			. 'return fetch(ajax,{method:"POST",body:b,credentials:"same-origin"}).then(function(r){return r.json().then(function(j){'
			. 'if(r.ok&&j&&j.success)return{ok:true};var e={};var src=(j&&j.errors)||{};for(var k in src){var v=src[k];e[k]=typeof v==="string"?v:v[Object.keys(v)[0]];}'
			. 'return{ok:false,errors:e,message:(j&&j.message)||""};});}).catch(function(){return{ok:false,errors:{},message:"Something went wrong. Please try again, or email us."};});};})('
			. wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',' . wp_json_encode( $forms ) . ',' . (int) get_queried_object_id() . ');',
			'after'
		);
	}
	wp_enqueue_script( 'rl-motion', $u . 'js/motion.js', array( 'rl-app' ), RL_VER, true );
	wp_enqueue_script( 'rl-menu', $u . 'js/menu.js', array(), RL_VER, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$prev = 'rl-motion';
	foreach ( $cfg['js'] as $file ) {
		$h = 'rl-js-' . basename( $file, '.js' );
		wp_enqueue_script( $h, $u . 'js/pages/' . $file, array( $prev ), RL_VER, true );
		$prev = $h;
	}
} );

/** Blocks that ship with the theme (mobile pop-up menu). */
add_action( 'init', function () {
	register_block_type( __DIR__ . '/blocks/menu-popup' );
} );

/**
 * Set the desktop scale factor before first paint (between 1024px and 1439px the 1440px layout is zoomed;
 * app.js keeps it updated on resize).
 */
add_action( 'wp_head', function () {
	echo "<script>(function(){var w=document.documentElement.clientWidth;document.documentElement.style.setProperty('--rl-zoom',w>=1024&&w<1440?(w/1440).toFixed(4):'1');})();</script>\n";
}, 1 );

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

/** SEO: page titles, meta description, Open Graph tags and the favicon. */
function rl_seo() {
	static $map = null;
	if ( null === $map ) {
		$map = require __DIR__ . '/inc/seo.php';
	}
	return $map[ rl_page_key() ] ?? null;
}

add_filter( 'pre_get_document_title', function ( $title ) {
	$seo = rl_seo();
	return $seo ? $seo[0] : $title;
} );

add_action( 'wp_head', function () {
	$seo = rl_seo();
	echo '<link rel="icon" href="' . esc_url( get_stylesheet_directory_uri() . '/assets/img/favicon.svg' ) . '" type="image/svg+xml">' . "\n";
	if ( ! $seo || is_404() ) {
		return;
	}
	$url = is_front_page() ? home_url( '/' ) : get_permalink();
	if ( $seo[1] ) {
		echo '<meta name="description" content="' . esc_attr( $seo[1] ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $seo[1] ) . '">' . "\n";
	}
	echo '<meta property="og:title" content="' . esc_attr( $seo[0] ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:site_name" content="Relaunch">' . "\n";
	echo '<meta name="twitter:card" content="summary">' . "\n";
	if ( in_array( rl_page_key(), array( 'check' ), true ) ) {
		echo '<meta name="robots" content="noindex">' . "\n";
	}
}, 2 );
