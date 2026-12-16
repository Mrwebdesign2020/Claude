<?php
/**
 * Thema: alleen presentatie. Schermen praten via /api/mrw/v1 met de plugin.
 *
 * @package MrwPortaalTheme
 */

defined( 'ABSPATH' ) || exit;

const MRW_THEMA_VERSIE = '0.20.1';

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'html5', array( 'script', 'style' ) );
	}
);

add_filter( 'document_title_separator', static fn() => '·' );
add_filter( 'document_title_parts', static function ( array $delen ) {
	$titels = array(
		'inloggen'           => 'Inloggen',
		'inloggen-verstuurd' => 'Check je inbox',
		'portaal'            => 'Overzicht',
		'portaal-nieuw'      => 'Nieuw ticket',
		'portaal-tickets'    => 'Mijn tickets',
		'team-scherm'        => 'Supportbord',
	);
	$route = class_exists( '\MrwPortaal\Plugin' ) ? \MrwPortaal\Plugin::huidige_route() : null;
	if ( 'portaal-ticket' === $route ) {
		$titels[ $route ] = strtoupper( sanitize_text_field( (string) get_query_var( 'mrw_a' ) ) );
	}
	if ( 'team-kaart' === $route ) {
		$titels[ $route ] = strtoupper( sanitize_text_field( (string) get_query_var( 'mrw_b' ) ) );
	}
	if ( in_array( $route, array( 'team-scherm', 'team-beheer' ), true ) && 'support' !== get_query_var( 'mrw_a' ) ) {
		$titels[ $route ] = ucfirst( str_replace( '-', ' ', sanitize_key( (string) get_query_var( 'mrw_a' ) ) ) );
	}
	if ( $route && isset( $titels[ $route ] ) ) {
		$delen['title'] = $titels[ $route ];
	}
	$delen['site'] = 'Mr. Webdesign Portaal';
	unset( $delen['tagline'] );
	return $delen;
} );

add_action(
	'wp_enqueue_scripts',
	static function () {
		$uri  = untrailingslashit( mrw_asset( '' ) );
		$pad  = get_template_directory() . '/assets';
		$hash = static fn( string $bestand ) => substr( (string) md5_file( "$pad/$bestand" ), 0, 8 ); // Bestandshash i.p.v. versienummer (PLAN.md §16).

		wp_enqueue_style( 'mrw-tokens', "$uri/css/tokens.css?h=" . $hash( 'css/tokens.css' ), array(), null );
		wp_enqueue_style( 'mrw-portaal', "$uri/css/portaal.css?h=" . $hash( 'css/portaal.css' ), array( 'mrw-tokens' ), null );

		wp_enqueue_script( 'mrw-app', "$uri/js/app.js?h=" . $hash( 'js/app.js' ), array(), null, array( 'strategy' => 'defer', 'in_footer' => true ) );
		$afh = array( 'mrw-app' );
		if ( mrw_is_team_scherm() ) {
			// Alleen op de teamkant: slepen op het bord (SortableJS 1.15.6, MIT).
			wp_enqueue_script( 'sortable', "$uri/js/sortable.min.js", array(), '1.15.6', array( 'strategy' => 'defer', 'in_footer' => true ) );
			$afh[] = 'sortable';
		}
		wp_enqueue_script( 'alpine', "$uri/js/alpine.min.js", $afh, null, array( 'strategy' => 'defer', 'in_footer' => true ) );
		$mrw = array(
			'api'   => esc_url_raw( rest_url( 'mrw/v1/' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'thuis' => trailingslashit( home_url( '/' ) ),
		);
		if ( mrw_is_team_scherm() && class_exists( '\MrwPortaal\Services\Timer' ) ) {
			// De timer loopt lokaal verder vanaf de servertijd (1D); de kolommen zijn voor "Kaart verplaatsen naar" in T10.
			$mrw['timer']    = \MrwPortaal\Services\Timer::weergave( \MrwPortaal\Services\Timer::loopt( get_current_user_id() ) );
			$mrw['kolommen'] = \MrwPortaal\Services\Bord::kolommen( 'support' );
			// T11: klanten met websites voor "Nieuw ticket".
			$mrw['klanten'] = class_exists( '\MrwPortaal\Services\TeamTicket' ) ? \MrwPortaal\Services\TeamTicket::klanten() : array();
		}
		wp_localize_script( 'mrw-app', 'MRW', $mrw );
	}
);

/** Zit de bezoeker op een teamscherm (bord, kaart, of een scherm dat nog komt)? */
function mrw_is_team_scherm(): bool {
	$route = class_exists( '\MrwPortaal\Plugin' ) ? \MrwPortaal\Plugin::huidige_route() : null;
	return in_array( $route, array( 'team-scherm', 'team-kaart', 'team-beheer' ), true );
}

add_filter(
	'body_class',
	static function ( array $klassen ): array {
		if ( mrw_is_team_scherm() ) {
			$klassen[] = 'teamkant';
		}
		return $klassen;
	}
);

/**
 * T13 — bord of lijst. Een keuze via ?weergave= wordt per gebruiker onthouden.
 */
function mrw_bord_weergave(): string {
	$user = get_current_user_id();
	$keus = isset( $_GET['weergave'] ) ? sanitize_key( wp_unslash( $_GET['weergave'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- alleen een weergavevoorkeur.
	if ( $user && in_array( $keus, array( 'bord', 'lijst' ), true ) ) {
		update_user_meta( $user, 'mrw_bord_weergave', $keus );
		return $keus;
	}
	return 'lijst' === get_user_meta( $user, 'mrw_bord_weergave', true ) ? 'lijst' : 'bord';
}

/** Icoon uit de sprite (assets/icons.svg, export uit Figma). */
function mrw_icoon( string $naam, string $klasse = '' ): string {
	return sprintf(
		'<svg class="icoon %s" aria-hidden="true" focusable="false"><use href="%s#%s"></use></svg>',
		esc_attr( $klasse ),
		esc_url( mrw_asset( 'icons.svg' ) ),
		esc_attr( $naam )
	);
}

/** Contactgegevens voor de hulpregel; aanpasbaar via de optie mrw_portaal_telefoon. */
function mrw_telefoon(): string {
	return (string) get_option( 'mrw_portaal_telefoon', '085 004 3397' );
}

/** URL van een bestand in assets/; via de plugin onder /assets/ als dat kan. */
function mrw_asset( string $pad ): string {
	if ( class_exists( 'MrwPortaal\WhiteLabel\WhiteLabel' ) ) {
		return \MrwPortaal\WhiteLabel\WhiteLabel::asset_url( $pad );
	}
	return get_template_directory_uri() . '/assets/' . ltrim( $pad, '/' );
}
