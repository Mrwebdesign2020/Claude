<?php
/**
 * Mails aan de klant over een lopend ticket: E2 (reactie van het team) en statuswissels (PLAN.md §14).
 * Nooit interne berichten, prioriteit of termijnen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Schema;
use MrwPortaal\Mail\Mailer;

defined( 'ABSPATH' ) || exit;

final class KlantMail {

	/** Zo lang na een E2 sturen we bij "Wacht op jou" geen tweede mail: de vraag staat al in de E2. */
	public const STILTE = 10 * MINUTE_IN_SECONDS;

	/** E2 — het team stuurde een bericht naar de klant. */
	public static function reactie( object $kaart, \WP_User $auteur, string $tekst, int $bericht_id ): void {
		global $wpdb;
		$namen = $wpdb->get_col( $wpdb->prepare( 'SELECT bestandsnaam_origineel FROM ' . Schema::tabel( 'bijlagen' ) . ' WHERE bericht_id = %d ORDER BY id', $bericht_id ) );
		$wie   = $auteur->first_name ?: $auteur->display_name;
		set_transient( 'mrw_e2_' . (int) $kaart->id, time(), self::STILTE );
		self::stuur(
			'reactie',
			$kaart,
			"$wie heeft gereageerd op je ticket {$kaart->nummer}",
			'reactie-team',
			array(
				'wie'       => $wie,
				'volledig'  => $auteur->display_name,
				'initialen' => Overzicht::initialen( $auteur ),
				'tekst'     => $tekst,
				'bijlagen'  => $namen,
				'tijd'      => Tijd::relatief( current_time( 'mysql', true ) ),
				'wacht'     => 'wacht_op_klant' === Gesprek::kolom_sleutel( $kaart ),
			)
		);
	}

	/** Het team zette het ticket op "Wacht op jou" of "Opgelost". */
	public static function status( object $kaart, string $status ): void {
		global $wpdb;
		if ( 'wacht_op_klant' === $status && get_transient( 'mrw_e2_' . (int) $kaart->id ) ) {
			return; // De klant kreeg net de vraag al in een E2.
		}
		// T15: of de klant mail krijgt, staat per kolom in Instellingen.
		$kolom = $wpdb->get_row( $wpdb->prepare( 'SELECT sleutel, naam, klant_label, mail_klant FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE id = %d', $kaart->kolom_id ) );
		if ( ! $kolom || ! (int) $kolom->mail_klant ) {
			return;
		}
		$label     = (string) ( $kolom->klant_label ?: $kolom->naam );
		$onderwerp = match ( $status ) {
			'wacht_op_klant' => "We hebben je antwoord nodig ({$kaart->nummer})",
			'opgelost'       => "Je ticket {$kaart->nummer} is opgelost",
			default          => "Je ticket {$kaart->nummer} staat op: {$label}",
		};
		self::stuur( 'status', $kaart, $onderwerp, 'status-klant', array( 'status' => $status, 'label' => $label ) );
	}

	/** @param array<string,mixed> $data */
	private static function stuur( string $soort, object $kaart, string $onderwerp, string $sjabloon, array $data ): void {
		foreach ( self::ontvangers( (int) $kaart->klant_id ) as $contact ) {
			if ( ! Gegevens::wil( $contact->ID, $soort ) ) {
				continue; // K8: deze melding staat uit.
			}
			Mailer::stuur(
				$contact->user_email,
				$onderwerp,
				$sjabloon,
				array_merge(
					$data,
					array(
						'naam'  => $contact->first_name ?: $contact->display_name,
						'kaart' => $kaart,
						'link'  => home_url( '/portaal/tickets/' . $kaart->nummer ),
					)
				)
			);
		}
	}

	/** @return \WP_User[] Contactpersonen van de klant die mail willen. */
	public static function ontvangers( int $klant_id ): array {
		global $wpdb;
		if ( ! $klant_id ) {
			return array();
		}
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM ' . Schema::tabel( 'klant_contacten' ) . ' WHERE klant_id = %d AND ontvangt_mail = 1', $klant_id ) );
		return array_values( array_filter( array_map( static fn( $id ) => get_userdata( (int) $id ) ?: null, $ids ) ) );
	}
}
