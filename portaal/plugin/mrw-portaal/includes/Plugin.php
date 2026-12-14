<?php
/**
 * Bootstrap: koppelt alle onderdelen aan WordPress.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	/**
	 * Schermroutes: sleutel => [regex, groep]. Groep bepaalt wie erbij mag:
	 * 'publiek' (iedereen), 'klant', 'team', 'beheer'. Schermcodes uit BOUWPLAN.md §2.
	 */
	public const ROUTES = array(
		'inloggen'           => array( '^inloggen/?$', 'publiek' ),            // K1
		'inloggen-verstuurd' => array( '^inloggen/verstuurd/?$', 'publiek' ),  // K2
		'inloggen-link'      => array( '^inloggen/link/([A-Za-z0-9_-]{20,})/?$', 'publiek' ),
		'uitloggen'          => array( '^uitloggen/?$', 'publiek' ),
		'portaal'            => array( '^portaal/?$', 'klant' ),               // K3
		'portaal-nieuw'      => array( '^portaal/nieuw/?$', 'klant' ),         // K4, K6
		'portaal-tickets'    => array( '^portaal/tickets/?$', 'klant' ),       // K7
		'portaal-ticket'     => array( '^portaal/tickets/([A-Z]-[0-9]{4,})/?$', 'klant' ), // K5, K9
		'portaal-gegevens'   => array( '^portaal/gegevens/?$', 'klant' ),      // K8
		'team'               => array( '^team/?$', 'team' ),
		'team-scherm'        => array( '^team/(briefing|support|projecten|leads|mijn-werk|uren)/?$', 'team' ),
		'team-kaart'         => array( '^team/(support|projecten|leads)/([A-Z]-[0-9]{4,})/?$', 'team' ),
		'team-beheer'        => array( '^team/(rapportage|klanten|instellingen)(?:/([a-z0-9-]+))?/?$', 'beheer' ),
	);

	public static function start(): void {
		Schema::migreer();

		add_action( 'init', array( self::class, 'registreer_routes' ) );
		add_action( 'init', array( self::class, 'na_update' ), 99 );
		add_filter( 'query_vars', array( self::class, 'query_vars' ) );
		add_action( 'template_redirect', array( self::class, 'bewaak_route' ), 5 );
		add_filter( 'template_include', array( self::class, 'kies_template' ), 99 );

		WhiteLabel\WhiteLabel::registreer();
		Auth\Inloggen::registreer();
		Api\Router::registreer();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'mrw', Cli\Commands::class );
		}
	}

	/** Na een upload van een nieuwe versie: rollen, borden en rewrite-regels bijwerken. Eén keer per versie. */
	public static function na_update(): void {
		if ( get_option( 'mrw_portaal_code_versie' ) === MRW_PORTAAL_VERSIE ) {
			return;
		}
		Install\Roles::installeer();
		Install\Activator::standaard_borden();
		WhiteLabel\WhiteLabel::schrijf_htaccess();
		WhiteLabel\WhiteLabel::verwijder_core_bestanden();
		Services\Bestanden::bereid_opslag_voor();
		update_option( 'mrw_portaal_code_versie', MRW_PORTAAL_VERSIE, true );
	}

	public static function registreer_routes(): void {
		foreach ( self::ROUTES as $sleutel => $route ) {
			add_rewrite_rule( $route[0], 'index.php?mrw_route=' . $sleutel . '&mrw_a=$matches[1]&mrw_b=$matches[2]', 'top' );
		}
	}

	/** @param string[] $vars */
	public static function query_vars( array $vars ): array {
		return array_merge( $vars, array( 'mrw_route', 'mrw_a', 'mrw_b' ) );
	}

	public static function huidige_route(): ?string {
		$route = get_query_var( 'mrw_route' );
		return isset( self::ROUTES[ $route ] ) ? $route : null;
	}

	/** Toegang per routegroep. Niet ingelogd → inloggen; verkeerde rol → 404 (verraadt niets). */
	public static function bewaak_route(): void {
		$route = self::huidige_route();

		// De voorpagina en alle andere WordPress-pagina's bestaan niet in het portaal.
		if ( ! $route ) {
			if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
				return;
			}
			if ( is_front_page() || is_home() ) {
				wp_safe_redirect( home_url( self::startpagina( wp_get_current_user() ) ) );
				exit;
			}
			self::niet_gevonden();
			return;
		}

		$groep = self::ROUTES[ $route ][1];
		if ( 'publiek' === $groep ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			$terug = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			wp_safe_redirect( add_query_arg( 'terug', rawurlencode( $terug ), home_url( '/inloggen' ) ) );
			exit;
		}

		$mag = match ( $groep ) {
			'klant'  => Roles::is_klant( $user ),
			'team'   => Roles::is_team( $user ),
			'beheer' => Roles::is_team( $user ) && $user->has_cap( 'mrw_beheer' ),
			default  => false,
		};

		if ( ! $mag ) {
			self::niet_gevonden();
		}
	}

	public static function startpagina( \WP_User $user ): string {
		if ( Roles::is_team( $user ) ) {
			return '/team/support';
		}
		if ( Roles::is_klant( $user ) ) {
			return '/portaal';
		}
		return '/inloggen';
	}

	private static function niet_gevonden(): void {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}

	/** Thema-template templates/{route}.php, anders een nette fallback uit de plugin. */
	public static function kies_template( string $template ): string {
		$route = self::huidige_route();
		if ( ! $route || is_404() ) {
			return $template;
		}
		nocache_headers();
		$gevonden = locate_template( array( "templates/$route.php" ) );
		return $gevonden ? $gevonden : MRW_PORTAAL_PAD . '/templates/binnenkort.php';
	}
}
