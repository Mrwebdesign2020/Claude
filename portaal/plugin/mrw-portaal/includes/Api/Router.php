<?php
/**
 * REST-namespace mrw/v1 onder /api (PLAN.md §13).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Api;

defined( 'ABSPATH' ) || exit;

final class Router {

	public const NS = 'mrw/v1';

	/** @var class-string<Controller>[] */
	public const CONTROLLERS = array(
		AuthController::class,
		IkController::class,
		PortaalController::class,
		TicketController::class,
		BijlageController::class,
		KaartController::class,
		TijdController::class,
		KlantController::class,
		RapportageController::class,
		InstellingenController::class,
		BriefingController::class,
		LeadController::class,
		LabelController::class,
		McpController::class,
	);

	public static function registreer(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		add_filter( 'rest_request_after_callbacks', array( self::class, 'foutformaat' ), 10, 3 );
		McpController::registreer();
		add_action( 'mrw_portaal_opruimen', array( BijlageController::class, 'ruim_concepten_op' ) );
		add_action( 'mrw_portaal_opruimen', array( \MrwPortaal\Services\Timer::class, 'controleer_lange' ) );
		add_action( 'mrw_portaal_opruimen', array( \MrwPortaal\Services\Maandoverzicht::class, 'controleer' ) );
	}

	public static function routes(): void {
		foreach ( self::CONTROLLERS as $klasse ) {
			( new $klasse() )->routes();
		}
	}

	/**
	 * Eén foutformaat voor alle eigen endpoints: { code, bericht, velden }.
	 * Draait na de callbacks, dus ook voor rechten- en invoerfouten en bij interne aanroepen.
	 *
	 * @param mixed            $antwoord
	 * @param array            $handler
	 * @param \WP_REST_Request $request
	 */
	public static function foutformaat( $antwoord, $handler, $request ) {
		if ( ! is_wp_error( $antwoord ) || ! str_starts_with( $request->get_route(), '/' . self::NS . '/' ) ) {
			return $antwoord;
		}
		$code   = (string) $antwoord->get_error_code();
		$data   = (array) $antwoord->get_error_data();
		$status = (int) ( $data['status'] ?? 500 );
		$velden = is_array( $data['velden'] ?? null ) ? $data['velden'] : array();
		if ( in_array( $code, array( 'rest_invalid_param', 'rest_missing_callback_param' ), true ) ) {
			foreach ( (array) ( $data['params'] ?? array() ) as $veld => $melding ) {
				if ( is_int( $veld ) ) {
					$velden[ $melding ] = 'Dit veld is verplicht.';
				} else {
					$velden[ $veld ] = 'email' === $veld ? 'Vul een geldig e-mailadres in.' : 'Controleer dit veld.';
				}
			}
		}
		$standaard = array(
			400 => 'Controleer de gemarkeerde velden.',
			401 => 'Je bent niet (meer) ingelogd.',
			403 => 'Dit mag je niet doen.',
			404 => 'Niet gevonden.',
			413 => 'Dit bestand is groter dan 25 MB. Maak het kleiner of stuur een link.',
			429 => 'Even rustig aan. Probeer het over een paar minuten opnieuw.',
			500 => 'Er ging iets mis. Probeer het opnieuw.',
		);
		$bericht = str_starts_with( $code, 'rest_' ) ? ( $standaard[ $status ] ?? $standaard[500] ) : $antwoord->get_error_message();
		$uit = array(
			'code'    => $code,
			'bericht' => $bericht,
			'velden'  => (object) $velden,
		);
		if ( isset( $data['timer'] ) ) {
			$uit['timer'] = $data['timer']; // 409 bij starten: de timer die nog loopt (T10 opent ermee).
		}
		return new \WP_REST_Response( $uit, $status );
	}
}
