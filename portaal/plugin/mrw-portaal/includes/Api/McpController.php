<?php
/**
 * Claude-koppeling (0.22.0): de MCP-route voor Claude Code, tijdelijke downloadlinks en het sleutelbeheer.
 *
 * POST /mcp                 JSON-RPC, met "Authorization: Bearer mrwc_…" (of X-Mrw-Sleutel)
 * GET  /mcp/bestand/{id}    downloadlink met handtekening, 15 minuten geldig
 * GET|POST|DELETE /instellingen/claude…  eigen sleutels beheren (ingelogd teamlid)
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

use MrwPortaal\Mcp\Gereedschap;
use MrwPortaal\Mcp\Server;
use MrwPortaal\Repositories\BijlageRepository;
use MrwPortaal\Services\Bestanden;
use MrwPortaal\Services\ClaudeSleutels;

defined( 'ABSPATH' ) || exit;

final class McpController extends Controller {

	/** Aanroepen per sleutel per 5 minuten. */
	public const LIMIET = 300;

	/** Foute sleutels per IP per 15 minuten. */
	public const LIMIET_FOUT = 20;

	/** Mag de sleutel van dit verzoek schrijven? */
	private static bool $schrijven = false;

	public function routes(): void {
		$this->route( '/mcp', 'POST', array( $this, 'post' ), array( $this, 'sleutel' ) );
		$this->route( '/mcp', 'GET, DELETE', array( $this, 'geen_stroom' ), '__return_true' );
		$this->route(
			'/mcp/bestand/(?P<id>\d+)',
			'GET',
			array( $this, 'bestand' ),
			'__return_true',
			array(
				'u'        => array( 'type' => 'integer', 'required' => true ),
				'verloopt' => array( 'type' => 'integer', 'required' => true ),
				'sig'      => array( 'type' => 'string', 'required' => true ),
			)
		);
		$this->route( '/instellingen/claude', 'GET', array( $this, 'scherm' ), array( $this, 'team' ) );
		$this->route(
			'/instellingen/claude/sleutels',
			'POST',
			array( $this, 'maak' ),
			array( $this, 'team' ),
			array(
				'naam'      => array( 'type' => 'string', 'default' => '' ),
				'schrijven' => array( 'type' => 'boolean', 'default' => false ),
			)
		);
		$this->route( '/instellingen/claude/sleutels/(?P<id>[a-f0-9]{12})', 'DELETE', array( $this, 'trek_in' ), array( $this, 'team' ) );
	}

	public static function registreer(): void {
		add_filter( 'rest_pre_serve_request', array( self::class, 'leeg_antwoord' ), 10, 4 );
		add_action( 'delete_user', array( ClaudeSleutels::class, 'trek_alles_in' ) );
	}

	/** De sleutel uit de headers. */
	private static function lees_sleutel( \WP_REST_Request $request ): string {
		$auth = (string) $request->get_header( 'authorization' );
		if ( '' === $auth && isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			$auth = sanitize_text_field( wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) );
		}
		if ( preg_match( '/^Bearer\s+(\S+)$/i', trim( $auth ), $m ) ) {
			return $m[1];
		}
		return trim( (string) $request->get_header( 'x_mrw_sleutel' ) );
	}

	/** Toegang tot /mcp: een geldige persoonlijke sleutel. Werkt alleen voor dit verzoek. */
	public function sleutel( \WP_REST_Request $request ) {
		$ip_sleutel = 'mrw_limiet_mcp_fout_' . md5( $this->ip() );
		if ( (int) get_transient( $ip_sleutel ) >= self::LIMIET_FOUT ) {
			return new \WP_Error( 'mrw_te_vaak', 'Te veel pogingen met een foute sleutel. Probeer het over een kwartier opnieuw.', array( 'status' => 429 ) );
		}
		$ruw    = self::lees_sleutel( $request );
		$gevond = '' === $ruw ? null : ClaudeSleutels::sleutel( $ruw );
		$user   = $gevond ? $gevond['user'] : null;
		if ( ! $user ) {
			set_transient( $ip_sleutel, (int) get_transient( $ip_sleutel ) + 1, 15 * MINUTE_IN_SECONDS );
			return new \WP_Error( 'mrw_sleutel_ongeldig', '' === $ruw ? 'Geen sleutel meegestuurd. Gebruik de header "Authorization: Bearer <sleutel>".' : 'Deze sleutel werkt niet (meer). Maak een nieuwe in het portaal: Instellingen → Claude Code.', array( 'status' => 401 ) );
		}
		$teller = 'mrw_limiet_mcp_' . $user->ID;
		$aantal = (int) get_transient( $teller );
		if ( $aantal >= self::LIMIET ) {
			return new \WP_Error( 'mrw_te_vaak', 'Even rustig aan: te veel aanroepen. Probeer het over een paar minuten opnieuw.', array( 'status' => 429 ) );
		}
		set_transient( $teller, $aantal + 1, 5 * MINUTE_IN_SECONDS );
		self::$schrijven = $gevond['schrijven'];
		wp_set_current_user( $user->ID );
		return true;
	}

	public function post( \WP_REST_Request $request ): \WP_REST_Response {
		$bericht = json_decode( (string) $request->get_body(), true );
		if ( null === $bericht && JSON_ERROR_NONE !== json_last_error() ) {
			return new \WP_REST_Response( Server::fout( null, -32700, 'Dit is geen geldige JSON.' ), 400 );
		}
		$user = wp_get_current_user();
		if ( is_array( $bericht ) && array_is_list( $bericht ) && $bericht ) {
			$uit = array_values( array_filter( array_map( static fn( $b ) => Server::verwerk( $b, $user, self::$schrijven ), $bericht ) ) );
		} else {
			$uit = Server::verwerk( $bericht, $user, self::$schrijven );
		}
		if ( null === $uit || array() === $uit ) {
			return new \WP_REST_Response( null, 202 );
		}
		$antwoord = new \WP_REST_Response( $uit, 200 );
		$antwoord->header( 'Cache-Control', 'no-store' );
		return $antwoord;
	}

	/** Geen SSE-stroom en geen sessies: 405, zoals de MCP-specificatie vraagt. */
	public function geen_stroom(): \WP_REST_Response {
		$antwoord = new \WP_REST_Response( array( 'code' => 'mrw_alleen_post', 'bericht' => 'Deze koppeling werkt alleen met POST.', 'velden' => new \stdClass() ), 405 );
		$antwoord->header( 'Allow', 'POST' );
		return $antwoord;
	}

	/** 202 zonder inhoud (notificaties): WordPress zou anders "null" sturen. */
	public static function leeg_antwoord( $verstuurd, $resultaat, $request, $server ) {
		if ( $resultaat instanceof \WP_REST_Response && 202 === $resultaat->get_status() && null === $resultaat->get_data() && '/' . Router::NS . '/mcp' === $request->get_route() ) {
			return true;
		}
		return $verstuurd;
	}

	public function bestand( \WP_REST_Request $request ) {
		$id   = (int) $request['id'];
		$user = Gereedschap::controleer_link( $id, (int) $request['u'], (int) $request['verloopt'], (string) $request['sig'] );
		if ( ! $user ) {
			return new \WP_Error( 'mrw_link_verlopen', 'Deze downloadlink is verlopen of klopt niet. Vraag de bijlage opnieuw op.', array( 'status' => 403 ) );
		}
		$bijlage = BijlageRepository::vind_voor( $user, $id );
		$pad     = $bijlage ? Bestanden::volledig_pad( $bijlage ) : '';
		if ( ! $bijlage || ! $pad || ! is_readable( $pad ) ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Niet gevonden.', array( 'status' => 404 ) );
		}
		return BijlageController::stuur( $bijlage, $pad, true );
	}

	/* ------------------------------------------------------------------ Sleutelbeheer */

	public function scherm() {
		return ClaudeSleutels::scherm( wp_get_current_user() );
	}

	public function maak( \WP_REST_Request $request ) {
		$user = wp_get_current_user();
		$res  = ClaudeSleutels::maak( $user, (string) $request['naam'], (bool) $request['schrijven'] );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return new \WP_REST_Response( ClaudeSleutels::scherm( $user ) + array( 'nieuw' => $res ), 201 );
	}

	public function trek_in( \WP_REST_Request $request ) {
		$user = wp_get_current_user();
		$res  = ClaudeSleutels::trek_in( $user, (string) $request['id'] );
		return is_wp_error( $res ) ? $res : ClaudeSleutels::scherm( $user );
	}
}
