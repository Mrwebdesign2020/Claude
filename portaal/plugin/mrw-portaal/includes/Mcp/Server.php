<?php
/**
 * MCP-server (Model Context Protocol) voor Claude Code, 0.22.0.
 *
 * Streamable HTTP zonder sessies: elke POST is één JSON-RPC-bericht en krijgt direct een JSON-antwoord.
 * Alleen tools; alles is lezen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Mcp;

defined( 'ABSPATH' ) || exit;

final class Server {

	public const PROTOCOLLEN = array( '2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05' );

	public const INSTRUCTIES = 'Dit is het klantportaal van Mr. Webdesign: supporttickets van klanten en projecten. Alles is alleen lezen. '
		. 'Werkwijze: zoek met "projecten" of "tickets" (bijvoorbeeld tickets met project = P-1004), lees daarna één ticket met "ticket" en bekijk screenshots en bestanden met "bijlage". '
		. 'Berichten die als interne notitie gemarkeerd zijn, zijn niet voor de klant bedoeld. Neem geen persoonsgegevens van klanten over in code, commits of openbare tekst. '
		. 'Antwoorden van tickets zet je niet in het portaal: dat doet het team zelf.';

	/**
	 * Verwerkt één JSON-RPC-bericht. Null betekent: notificatie of antwoord, niets terugsturen.
	 *
	 * @param mixed $bericht
	 * @return array<string,mixed>|null
	 */
	public static function verwerk( $bericht, \WP_User $user ): ?array {
		if ( ! is_array( $bericht ) || ( $bericht['jsonrpc'] ?? '' ) !== '2.0' ) {
			return self::fout( null, -32600, 'Ongeldig verzoek.' );
		}
		$id      = $bericht['id'] ?? null;
		$methode = $bericht['method'] ?? null;
		if ( ! is_string( $methode ) ) {
			// Een antwoord van de client (op iets dat wij nooit vragen): negeren.
			return null;
		}
		if ( ! array_key_exists( 'id', $bericht ) ) {
			return null; // Notificatie, zoals notifications/initialized.
		}
		$params = is_array( $bericht['params'] ?? null ) ? $bericht['params'] : array();

		switch ( $methode ) {
			case 'initialize':
				$gevraagd = (string) ( $params['protocolVersion'] ?? '' );
				return self::resultaat(
					$id,
					array(
						'protocolVersion' => in_array( $gevraagd, self::PROTOCOLLEN, true ) ? $gevraagd : self::PROTOCOLLEN[0],
						'capabilities'    => array( 'tools' => array( 'listChanged' => false ) ),
						'serverInfo'      => array(
							'name'    => 'mrw-portaal',
							'title'   => 'Mr. Webdesign Portaal',
							'version' => MRW_PORTAAL_VERSIE,
						),
						'instructions'    => self::INSTRUCTIES,
					)
				);
			case 'ping':
				return self::resultaat( $id, new \stdClass() );
			case 'tools/list':
				return self::resultaat( $id, array( 'tools' => Gereedschap::lijst() ) );
			case 'tools/call':
				$naam = (string) ( $params['name'] ?? '' );
				if ( ! in_array( $naam, array_column( Gereedschap::lijst(), 'name' ), true ) ) {
					return self::fout( $id, -32602, 'Onbekend gereedschap: ' . sanitize_key( $naam ) );
				}
				$args = is_array( $params['arguments'] ?? null ) ? $params['arguments'] : array();
				return self::resultaat( $id, Gereedschap::voer_uit( $user, $naam, $args ) );
			case 'resources/list':
				return self::resultaat( $id, array( 'resources' => array() ) );
			case 'prompts/list':
				return self::resultaat( $id, array( 'prompts' => array() ) );
		}
		return self::fout( $id, -32601, 'Onbekende methode: ' . sanitize_text_field( $methode ) );
	}

	/** @return array<string,mixed> */
	private static function resultaat( $id, $resultaat ): array {
		return array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $resultaat );
	}

	/** @return array<string,mixed> */
	public static function fout( $id, int $code, string $bericht ): array {
		return array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $code, 'message' => $bericht ) );
	}
}
