<?php
/**
 * Verbergt WordPress-sporen (PLAN.md §16).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\WhiteLabel;

use MrwPortaal\Install\Roles;

defined( 'ABSPATH' ) || exit;

final class WhiteLabel {

	public const AFZENDER_NAAM  = 'Mr. Webdesign';

	public static function registreer(): void {
		// REST-pad /wp-json → /api. /wp-json blijft intern bereikbaar voor koppelingen (zoals WPVibe),
		// maar niet-ingelogde bezoekers krijgen daar niets te zien (zie beperk_rest).
		add_filter( 'rest_url_prefix', static fn() => 'api' );
		add_action( 'init', array( self::class, 'oude_rest_route' ) );
		add_filter( 'rest_pre_dispatch', array( self::class, 'beperk_rest' ), 10, 3 );
		add_filter( 'rest_index', array( self::class, 'lege_rest_index' ) );

		// Sporen die de webserver zelf serveert: weghalen, ook na een core-update.
		add_action( '_core_updated_successfully', array( self::class, 'verwijder_core_bestanden' ) );
		add_action( 'mrw_portaal_opruimen', array( self::class, 'herstel_assets_alias' ) );

		// HTML-head.
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'rest_output_link_wp_head' );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'feed_links', 2 );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		add_filter( 'the_generator', '__return_empty_string' );
		add_filter( 'style_loader_src', array( self::class, 'zonder_versie' ), 99 );
		add_filter( 'script_loader_src', array( self::class, 'zonder_versie' ), 99 );

		// Emoji en embeds.
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		add_filter( 'emoji_svg_url', '__return_false' );
		add_action( 'wp_enqueue_scripts', array( self::class, 'verwijder_standaard_assets' ), 100 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
		remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles' );
		remove_action( 'wp_head', 'wp_enqueue_img_auto_sizes_contain_css_fix', 0 );
		remove_action( 'wp_head', 'wp_print_auto_sizes_contain_css_fix', 1 );

		// Geen WordPress-klassen op <body> en de juiste taal.
		add_filter( 'body_class', array( self::class, 'body_klassen' ), 99 );
		add_filter( 'language_attributes', static fn() => 'lang="nl"' );

		// XML-RPC en feeds uit.
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', '__return_empty_array' );
		add_filter( 'wp_headers', array( self::class, 'zonder_pingback_header' ) );

		// Speculation rules van WordPress noemen wp-content-paden in de HTML.
		add_filter( 'wp_speculation_rules_configuration', '__return_null' );

		// Thema-bestanden onder /assets/ in plaats van /wp-content/themes/... (alleen als de regel in .htaccess staat).
		add_filter( 'mod_rewrite_rules', array( self::class, 'assets_regel' ) );

		// Admin-balk alleen voor beheerders, en nooit op de portaalschermen zelf (die hebben een eigen menu).
		add_filter( 'show_admin_bar', static fn( $toon ) => $toon && current_user_can( 'manage_options' ) && ! \MrwPortaal\Plugin::huidige_route() );

		// Zoekmachines: niets indexeren.
		add_filter( 'wp_robots', array( self::class, 'robots' ) );
		add_filter( 'robots_txt', static fn() => "User-agent: *\nDisallow: /\n", 99 );

		// E-mail: eigen afzender, geen standaardmails van WordPress.
		add_filter( 'wp_mail_from_name', static fn() => (string) get_option( 'mrw_portaal_afzender_naam', '' ) ?: self::AFZENDER_NAAM ); // T15.
		add_filter( 'wp_mail_from', array( self::class, 'afzender' ) );
		add_filter( 'send_password_change_email', '__return_false' );
		add_filter( 'send_email_change_email', '__return_false' );
		add_filter( 'wp_new_user_notification_email', array( self::class, 'geen_mail' ) );
		add_filter( 'wp_new_user_notification_email_admin', array( self::class, 'geen_mail' ) );
		add_filter( 'auto_core_update_send_email', static fn( $stuur, $type ) => 'fail' === $type, 10, 2 );
		add_filter( 'auto_plugin_update_send_email', '__return_false' );
		add_filter( 'auto_theme_update_send_email', '__return_false' );

		// wp-admin alleen voor beheerders.
		add_action( 'admin_init', array( self::class, 'bewaak_wp_admin' ), 1 );
	}

	public const HTACCESS_MARKER = '# MRW portaal-regels';

	/**
	 * Apache-regels: /assets/ → assets-map van het thema, en bestanden die de WordPress-versie
	 * verraden geven 404.
	 */
	public static function assets_regel( string $regels ): string {
		$thema = wp_make_link_relative( get_template_directory_uri() );
		$thema = ltrim( (string) preg_replace( '#^' . preg_quote( wp_make_link_relative( home_url() ), '#' ) . '#', '', $thema ), '/' );
		$extra = self::HTACCESS_MARKER . "\n<IfModule mod_rewrite.c>\nRewriteEngine On\n"
			. "RewriteRule ^(readme\\.html|license\\.txt|wp-config-sample\\.php)$ - [R=404,L]\n"
			. "RewriteRule ^assets/(.*)$ {$thema}/assets/$1 [L]\n</IfModule>\n# Einde MRW portaal-regels\n";
		return $extra . $regels;
	}

	/**
	 * Schrijft de rewrite-regels naar .htaccess en zet /assets/ pas aan als de regel er echt staat.
	 * Draait bij activeren en na elke update van de plugin.
	 */
	public static function schrijf_htaccess(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		flush_rewrite_rules( true );
		self::controleer_assets_alias();
	}

	/**
	 * Werkt /assets/ echt? Gecontroleerd met een verzoek naar de site zelf, niet door .htaccess te lezen:
	 * op SiteGround gaf het bestand lezen een vals "nee" terwijl de regel werkte (controle 0.1.1).
	 */
	public static function controleer_assets_alias(): bool {
		$antwoord = wp_remote_head(
			home_url( '/assets/css/tokens.css' ),
			array( 'timeout' => 5, 'redirection' => 0, 'sslverify' => false )
		);
		$type = (string) wp_remote_retrieve_header( $antwoord, 'content-type' );
		$werkt = 200 === (int) wp_remote_retrieve_response_code( $antwoord ) && str_contains( $type, 'css' );
		update_option( 'mrw_assets_alias', $werkt ? 1 : 0, true );
		set_transient( 'mrw_assets_gecontroleerd', 1, DAY_IN_SECONDS );
		return $werkt;
	}

	/** Staat de alias uit, probeer het eens per dag opnieuw (bijv. na een hostingwijziging). */
	public static function herstel_assets_alias(): void {
		if ( get_option( 'mrw_assets_alias' ) || get_transient( 'mrw_assets_gecontroleerd' ) ) {
			return;
		}
		self::controleer_assets_alias();
	}

	/**
	 * readme.html en license.txt verraden WordPress. Op SiteGround serveert nginx ze vóór .htaccess,
	 * dus een rewrite-regel helpt niet: weghalen. Een core-update zet ze terug, daarom ook na elke update.
	 */
	public static function verwijder_core_bestanden(): void {
		foreach ( array( 'readme.html', 'license.txt', 'wp-config-sample.php' ) as $bestand ) {
			$pad = ABSPATH . $bestand;
			if ( is_file( $pad ) && is_writable( $pad ) ) {
				wp_delete_file( $pad );
			}
		}
	}

	/** @param string[] $klassen */
	public static function body_klassen( array $klassen ): array {
		$route = \MrwPortaal\Plugin::huidige_route();
		return array_values( array_filter( array( 'mrw', $route ? 'scherm-' . $route : 'scherm-404' ) ) );
	}

	/** URL van een thema-asset: /assets/... zodra de rewrite-regel er staat. */
	public static function asset_url( string $pad ): string {
		if ( get_option( 'mrw_assets_alias' ) ) {
			return home_url( '/assets/' . ltrim( $pad, '/' ) );
		}
		return get_template_directory_uri() . '/assets/' . ltrim( $pad, '/' );
	}

	public static function oude_rest_route(): void {
		add_rewrite_rule( '^wp-json/?$', 'index.php?rest_route=/', 'top' );
		add_rewrite_rule( '^wp-json/(.*)?', 'index.php?rest_route=/$matches[1]', 'top' );
	}

	/**
	 * Niet-ingelogd: alleen onze eigen publieke endpoints (inloggen, webhook). De rest geeft 404,
	 * zodat /api/wp/v2/users en de index niets prijsgeven.
	 *
	 * @param mixed            $resultaat
	 * @param \WP_REST_Server  $server
	 * @param \WP_REST_Request $request
	 */
	public static function beperk_rest( $resultaat, $server, $request ) {
		if ( null !== $resultaat || is_user_logged_in() ) {
			return $resultaat;
		}
		$route = $request->get_route();
		/**
		 * Namespaces die zonder login bereikbaar blijven. Eigen endpoints regelen hun rechten per route;
		 * wpvibe/v1 is de beheerkoppeling (alleen een versie-ping is daar publiek).
		 */
		$publiek = (array) apply_filters( 'mrw_portaal_publieke_rest_namespaces', array( '/mrw/v1/', '/wpvibe/v1/' ) );
		foreach ( $publiek as $prefix ) {
			if ( str_starts_with( $route, $prefix ) ) {
				return $resultaat;
			}
		}
		return new \WP_Error( 'rest_no_route', 'Niet gevonden.', array( 'status' => 404 ) );
	}

	public static function lege_rest_index( \WP_REST_Response $antwoord ): \WP_REST_Response {
		if ( ! current_user_can( 'manage_options' ) ) {
			$antwoord->set_data( array( 'naam' => 'Mr. Webdesign Portaal' ) );
		}
		return $antwoord;
	}

	public static function zonder_versie( string $src ): string {
		return remove_query_arg( 'ver', $src );
	}

	public static function verwijder_standaard_assets(): void {
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles', 'core-block-supports' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
		wp_dequeue_script( 'wp-embed' );
	}

	/** @param array<string,string> $headers */
	public static function zonder_pingback_header( array $headers ): array {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/** @param array<string,bool> $robots */
	public static function robots( array $robots ): array {
		$route = \MrwPortaal\Plugin::huidige_route();
		if ( 'inloggen' === $route ) {
			return array( 'noindex' => true, 'follow' => true );
		}
		return array( 'noindex' => true, 'nofollow' => true );
	}

	public static function afzender( string $adres ): string {
		$ingesteld = get_option( 'mrw_portaal_afzender' );
		return is_email( $ingesteld ) ? $ingesteld : 'support@mrwebdesign.nl';
	}

	/** @param array<string,mixed> $mail */
	public static function geen_mail( array $mail ): array {
		$mail['to'] = '';
		return $mail;
	}

	public static function bewaak_wp_admin(): void {
		if ( wp_doing_ajax() || current_user_can( 'manage_options' ) ) {
			return;
		}
		$user = wp_get_current_user();
		wp_safe_redirect( home_url( \MrwPortaal\Plugin::startpagina( $user ) ) );
		exit;
	}

	/** Voor het team zichtbaar; gebruikt in tests en in de white-label-controle. */
	public static function is_klant_of_team(): bool {
		$user = wp_get_current_user();
		return Roles::is_klant( $user ) || Roles::is_team( $user );
	}
}
