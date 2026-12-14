<?php
/**
 * E-mails in huisstijl (PLAN.md §14). Sjablonen in templates/emails/.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Mail;

defined( 'ABSPATH' ) || exit;

final class Mailer {

	/** @param array<string,mixed> $data */
	public static function stuur( string $aan, string $onderwerp, string $sjabloon, array $data = array() ): bool {
		$inhoud = self::render( $sjabloon, $data );
		$html   = self::render( 'basis', array( 'onderwerp' => $onderwerp, 'inhoud' => $inhoud ) );
		return wp_mail( $aan, $onderwerp, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/** @param array<string,mixed> $data */
	public static function render( string $sjabloon, array $data ): string {
		$bestand = MRW_PORTAAL_PAD . '/templates/emails/' . sanitize_file_name( $sjabloon ) . '.php';
		if ( ! is_readable( $bestand ) ) {
			return '';
		}
		ob_start();
		( static function () use ( $bestand, $data ) {
			extract( $data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
			include $bestand;
		} )();
		return (string) ob_get_clean();
	}
}
