<?php
/**
 * Een klant dient een ticket in (K4/K6, PLAN.md §7).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Schema;
use MrwPortaal\Mail\Mailer;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class Tickets {

	public const TYPES = array(
		'storing'   => 'Er is iets stuk',
		'wijziging' => 'Iets aanpassen',
		'verzoek'   => 'Nieuw idee',
		'vraag'     => 'Vraag',
	);

	/** Velden per type: naam => [label, verplicht, soort, keuzes]. Het eerste tekstvak wordt de omschrijving. */
	public const VELDEN = array(
		'storing'   => array(
			'pagina'      => array( 'Op welke pagina?', true, 'tekst' ),
			'wat_gebeurt' => array( 'Wat gebeurt er?', true, 'tekstvak' ),
			'verwacht'    => array( 'Wat had je verwacht?', true, 'tekstvak' ),
			'last'        => array( 'Hoeveel last heb je ervan?', true, 'keuze', array( 'alles_stil', 'deel', 'cosmetisch' ) ),
			'sinds'       => array( 'Sinds wanneer?', false, 'tekst' ),
			'apparaat'    => array( 'Op welk apparaat?', false, 'keuze', array( 'alle', 'mobiel', 'computer', 'weet_niet' ) ),
		),
		'wijziging' => array(
			'pagina'         => array( 'Welke pagina?', true, 'tekst' ),
			'wat_veranderen' => array( 'Wat moet er veranderen?', true, 'tekstvak' ),
			'nieuwe_tekst'   => array( 'Nieuwe tekst', false, 'tekstvak' ),
			'deadline'       => array( 'Gewenste deadline', false, 'datum' ),
		),
		'verzoek'   => array(
			'doel'        => array( 'Wat wil je bereiken?', true, 'tekstvak' ),
			'waarom'      => array( 'Waarom is dit belangrijk?', false, 'tekstvak' ),
			'deadline'    => array( 'Gewenste deadline', false, 'datum' ),
			'voorbeelden' => array( 'Voorbeelden of inspiratie', false, 'tekstvak' ),
			'budget'      => array( 'Budgetindicatie', false, 'keuze', array( 'weet_niet', 'tot_500', '500_1500', '1500_5000', 'boven_5000' ) ),
		),
		'vraag'     => array(
			'vraag' => array( 'Je vraag', true, 'tekstvak' ),
		),
	);

	public const LAST = array(
		'alles_stil' => array( 'Niemand kan bestellen', 'Alles ligt stil', 'hoog' ),
		'deel'       => array( 'Een deel werkt niet', 'Vervelend, maar het loopt', 'middel' ),
		'cosmetisch' => array( 'Het is cosmetisch', 'Ziet er niet goed uit', 'laag' ),
	);

	public const KEUZES = array(
		'apparaat' => array( 'alle' => 'Alle apparaten', 'mobiel' => 'Alleen op mobiel', 'computer' => 'Alleen op de computer', 'weet_niet' => 'Weet ik niet' ),
		'budget'   => array( 'weet_niet' => 'Weet ik nog niet', 'tot_500' => 'Tot € 500', '500_1500' => '€ 500 – € 1.500', '1500_5000' => '€ 1.500 – € 5.000', 'boven_5000' => 'Meer dan € 5.000' ),
	);

	public const MAX_PER_UUR = 20;

	public static function keuze_label( string $veld, string $waarde ): string {
		return self::KEUZES[ $veld ][ $waarde ] ?? $waarde;
	}

	/**
	 * @param array<string,mixed> $invoer type, website_id, titel, velden{}, bijlagen[], context{}
	 * @return array{id:int, nummer:string}|\WP_Error
	 */
	public static function dien_in( \WP_User $user, array $invoer ) {
		$klant_id = Rechten::klant_id_van( $user );
		if ( ! $klant_id || ! $user->has_cap( 'mrw_ticket_indienen' ) ) {
			return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
		}

		$sleutel = 'mrw_limiet_ticket_' . $user->ID;
		$teller  = (int) get_transient( $sleutel );
		if ( $teller >= self::MAX_PER_UUR ) {
			return new \WP_Error( 'mrw_te_vaak', 'Je hebt het afgelopen uur veel tickets ingediend. Bel ons als het dringend is.', array( 'status' => 429 ) );
		}

		$type   = (string) ( $invoer['type'] ?? '' );
		$fouten = array();
		if ( ! isset( self::TYPES[ $type ] ) ) {
			return self::ongeldig( array( 'type' => 'Kies wat er aan de hand is.' ) );
		}

		// Website: altijd een van de eigen websites. Eén website? Dan hoeft de klant niet te kiezen.
		$websites   = self::websites( $klant_id );
		$website_id = (int) ( $invoer['website_id'] ?? 0 );
		if ( ! $website_id && 1 === count( $websites ) ) {
			$website_id = (int) $websites[0]->id;
		}
		if ( $websites && ! in_array( $website_id, array_map( static fn( $w ) => (int) $w->id, $websites ), true ) ) {
			$fouten['website_id'] = 'Kies om welke website het gaat.';
		}

		// Titel mag leeg (op mobiel vraagt K6 er niet om): dan maken we hem uit de omschrijving.
		$titel = trim( sanitize_text_field( (string) ( $invoer['titel'] ?? '' ) ) );
		if ( mb_strlen( $titel ) > 120 ) {
			$fouten['titel'] = 'Houd de titel korter dan 120 tekens.';
		}

		$ruw    = is_array( $invoer['velden'] ?? null ) ? $invoer['velden'] : array();
		$velden = array();
		foreach ( self::VELDEN[ $type ] as $naam => $def ) {
			$waarde = $ruw[ $naam ] ?? '';
			$waarde = is_scalar( $waarde ) ? (string) $waarde : '';
			$waarde = 'tekstvak' === $def[2] ? trim( sanitize_textarea_field( $waarde ) ) : trim( sanitize_text_field( $waarde ) );
			if ( mb_strlen( $waarde ) > 5000 ) {
				$fouten[ $naam ] = 'Dit is te lang. Zet de rest in een bijlage.';
				continue;
			}
			if ( '' === $waarde ) {
				if ( $def[1] ) {
					$fouten[ $naam ] = 'keuze' === $def[2] ? 'Maak een keuze.' : 'Vul dit in.';
				}
				continue;
			}
			if ( 'keuze' === $def[2] && ! in_array( $waarde, $def[3], true ) ) {
				$fouten[ $naam ] = 'Maak een keuze.';
				continue;
			}
			if ( 'datum' === $def[2] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $waarde ) ) {
				$fouten[ $naam ] = 'Kies een datum.';
				continue;
			}
			$velden[ $naam ] = $waarde;
		}

		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}

		$hoofdveld = array_key_first( array_filter( self::VELDEN[ $type ], static fn( $d ) => 'tekstvak' === $d[2] ) );
		if ( '' === $titel ) {
			$titel = self::titel_uit( (string) ( $velden[ $hoofdveld ] ?? '' ) );
		}

		$aanvullingen = self::aanvullingen( $invoer['aanvullingen'] ?? array() );
		if ( $aanvullingen ) {
			$velden['aanvullingen'] = $aanvullingen;
		}
		$velden['context'] = self::context( is_array( $invoer['context'] ?? null ) ? $invoer['context'] : array() );

		$kolom     = self::kolom( 'support', 'nieuw' );
		$kaart_id  = KaartRepository::maak(
			array(
				'type'           => 'ticket',
				'bord_id'        => $kolom['bord_id'],
				'kolom_id'       => $kolom['kolom_id'],
				'klant_id'       => $klant_id,
				'website_id'     => $website_id ?: null,
				'titel'          => $titel,
				'omschrijving'   => wpautop( esc_html( $velden[ $hoofdveld ] ?? '' ) ) . self::aanvullingen_html( $aanvullingen ),
				'subtype'        => $type,
				'velden'         => $velden,
				'klant_urgentie' => isset( $velden['last'] ) ? self::LAST[ $velden['last'] ][2] : null,
				'aangemaakt_door' => $user->ID,
			)
		);
		if ( ! $kaart_id ) {
			return new \WP_Error( 'mrw_opslaan_mislukt', 'Je ticket kon niet worden opgeslagen. Probeer het opnieuw of bel ons.', array( 'status' => 500 ) );
		}

		$gekoppeld = self::koppel_bijlagen( $user, $kaart_id, (array) ( $invoer['bijlagen'] ?? array() ) );
		self::log( $kaart_id, $user->ID, 'aangemaakt', array( 'bijlagen' => $gekoppeld ) );
		set_transient( $sleutel, $teller + 1, HOUR_IN_SECONDS );

		$kaart = KaartRepository::vind( $kaart_id );
		self::mail( $user, $kaart, $gekoppeld );

		return array( 'id' => $kaart_id, 'nummer' => (string) $kaart->nummer );
	}

	public const MAX_AANVULLINGEN = 5;

	/**
	 * Antwoorden op de vervolgvragen van de intake: hooguit vijf, elk met vraag en antwoord.
	 *
	 * @param mixed $ruw
	 * @return array<int, array{vraag:string, antwoord:string}>
	 */
	public static function aanvullingen( $ruw ): array {
		$uit = array();
		foreach ( is_array( $ruw ) ? $ruw : array() as $a ) {
			if ( ! is_array( $a ) ) {
				continue;
			}
			$vraag    = trim( sanitize_text_field( mb_substr( is_scalar( $a['vraag'] ?? null ) ? (string) $a['vraag'] : '', 0, 300 ) ) );
			$antwoord = trim( sanitize_textarea_field( mb_substr( is_scalar( $a['antwoord'] ?? null ) ? (string) $a['antwoord'] : '', 0, 1000 ) ) );
			if ( '' === $vraag || '' === $antwoord ) {
				continue;
			}
			$uit[] = array( 'vraag' => $vraag, 'antwoord' => $antwoord );
			if ( count( $uit ) >= self::MAX_AANVULLINGEN ) {
				break;
			}
		}
		return $uit;
	}

	/** De antwoorden onder de beschrijving, zodat team en klant ze in het eerste bericht lezen. */
	public static function aanvullingen_html( array $aanvullingen ): string {
		$html = '';
		foreach ( $aanvullingen as $a ) {
			$html .= '<p><strong>' . esc_html( $a['vraag'] ) . '</strong><br>' . nl2br( esc_html( $a['antwoord'] ) ) . '</p>';
		}
		return $html;
	}

	/** Eerste zin, hooguit 80 tekens. */
	public static function titel_uit( string $tekst ): string {
		$tekst = trim( (string) preg_replace( '/\s+/', ' ', $tekst ) );
		$zin   = (string) preg_split( '/(?<=[.!?])\s/', $tekst )[0];
		$zin   = rtrim( $zin, '.' );
		return mb_strlen( $zin ) > 80 ? rtrim( mb_substr( $zin, 0, 77 ) ) . '…' : $zin;
	}

	/** @return object[] */
	public static function websites( int $klant_id ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT id, domein FROM ' . Schema::tabel( 'websites' ) . " WHERE klant_id = %d AND omgeving = 'productie' ORDER BY domein", $klant_id ) );
	}

	/**
	 * Alleen eigen concept-bijlagen (nog zonder kaart) worden gekoppeld; andere id's worden genegeerd.
	 *
	 * @param mixed[] $ids
	 */
	private static function koppel_bijlagen( \WP_User $user, int $kaart_id, array $ids ): int {
		$ids = array_slice( array_unique( array_filter( array_map( 'intval', $ids ) ) ), 0, 20 );
		if ( ! $ids ) {
			return 0;
		}
		global $wpdb;
		$plek = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		return (int) $wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . Schema::tabel( 'bijlagen' ) . " SET kaart_id = %d WHERE kaart_id IS NULL AND geupload_door = %d AND id IN ($plek)", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders
				array_merge( array( $kaart_id, $user->ID ), $ids )
			)
		);
	}

	/** @param array<string,mixed> $ruw */
	private static function context( array $ruw ): array {
		$schoon = static fn( $v, int $max ) => mb_substr( sanitize_text_field( is_scalar( $v ) ? (string) $v : '' ), 0, $max );
		$browser = $schoon( $ruw['browser'] ?? ( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 300 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return array_filter(
			array(
				'browser'   => $browser,
				'scherm'    => $schoon( $ruw['scherm'] ?? '', 20 ),
				'venster'   => $schoon( $ruw['venster'] ?? '', 20 ),
				'verwijzer' => esc_url_raw( $schoon( $ruw['verwijzer'] ?? '', 500 ) ),
				'taal'      => $schoon( $ruw['taal'] ?? '', 20 ),
			)
		);
	}

	/** @return array{bord_id:int, kolom_id:int} */
	public static function kolom( string $bord, string $kolom ): array {
		global $wpdb;
		$rij = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT k.id, k.bord_id FROM ' . Schema::tabel( 'kolommen' ) . ' k JOIN ' . Schema::tabel( 'borden' ) . ' b ON b.id = k.bord_id WHERE b.sleutel = %s AND k.sleutel = %s',
				$bord,
				$kolom
			)
		);
		return array( 'bord_id' => (int) ( $rij->bord_id ?? 0 ), 'kolom_id' => (int) ( $rij->id ?? 0 ) );
	}

	/** @param array<string,mixed> $data */
	/** Wordt gezet tijdens een schrijfactie via de Claude-koppeling: komt in het logboek en bij berichten. */
	public static ?string $via = null;

	public static function log( int $kaart_id, ?int $user_id, string $actie, array $data = array() ): void {
		global $wpdb;
		if ( null !== self::$via ) {
			$data['via'] = self::$via;
		}
		$wpdb->insert(
			Schema::tabel( 'activiteit' ),
			array( 'kaart_id' => $kaart_id, 'user_id' => $user_id, 'actie' => $actie, 'data' => wp_json_encode( $data ), 'aangemaakt_op' => current_time( 'mysql', true ) )
		);
	}

	/** E1 naar de klant, melding naar het team. Een P1-achtige storing krijgt een opvallend onderwerp. */
	private static function mail( \WP_User $user, object $kaart, int $bijlagen ): void {
		$klant   = KlantRepository::vind( (int) $kaart->klant_id );
		$velden  = (array) json_decode( (string) $kaart->velden, true );
		$website = $kaart->website_id ? self::domein( (int) $kaart->website_id ) : '';
		$data    = array(
			'naam'     => $user->first_name ?: $user->display_name,
			'kaart'    => $kaart,
			'velden'   => $velden,
			'website'  => $website,
			'bijlagen' => $bijlagen,
			'klant'    => $klant ? $klant->naam : '',
		);

		if ( self::ontvangt_mail( $user->ID ) && Gegevens::wil( $user->ID, 'ontvangen' ) ) {
			$data['link'] = home_url( '/portaal/tickets/' . $kaart->nummer );
			Mailer::stuur( $user->user_email, "We hebben je melding ontvangen ({$kaart->nummer})", 'ticket-ontvangen', $data );
		}

		$stil      = 'storing' === $kaart->subtype && 'alles_stil' === ( $velden['last'] ?? '' );
		$onderwerp = $stil
			? "STORING – alles ligt stil – {$data['klant']} – {$kaart->nummer}"
			: "Nieuw ticket {$kaart->nummer} – {$data['klant']}: {$kaart->titel}";
		$data['link'] = Bord::url( $kaart->nummer );
		$data['stil'] = $stil;
		foreach ( self::team_adressen() as $adres ) {
			Mailer::stuur( $adres, $onderwerp, 'team-nieuw-ticket', $data );
		}
	}

	private static function domein( int $website_id ): string {
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT domein FROM ' . Schema::tabel( 'websites' ) . ' WHERE id = %d', $website_id ) );
	}

	private static function ontvangt_mail( int $user_id ): bool {
		global $wpdb;
		$waarde = $wpdb->get_var( $wpdb->prepare( 'SELECT ontvangt_mail FROM ' . Schema::tabel( 'klant_contacten' ) . ' WHERE user_id = %d', $user_id ) );
		return null === $waarde || (bool) $waarde;
	}

	/** Optie mrw_portaal_team_melding (één adres, bijv. support@) of anders iedereen in het team. @return string[] */
	public static function team_adressen(): array {
		$vast = (string) get_option( 'mrw_portaal_team_melding', '' );
		if ( is_email( $vast ) ) {
			return array( $vast );
		}
		// Op capability, zodat ook een WordPress-beheerder met portaalrechten meldingen krijgt.
		return array_values( array_filter( array_map( static fn( $u ) => $u->user_email, self::teamleden() ) ) );
	}

	/** @return \WP_User[] Iedereen die het bord mag lezen en bewerken (geen briefing-account). */
	public static function teamleden(): array {
		return array_values( array_filter( get_users( array( 'capability' => 'mrw_bord_bewerken', 'orderby' => 'display_name' ) ), array( \MrwPortaal\Install\Roles::class, 'is_team' ) ) );
	}

	/** @param array<string,string> $velden */
	private static function ongeldig( array $velden ): \WP_Error {
		return new \WP_Error( 'mrw_ongeldig', 'Controleer de gemarkeerde velden.', array( 'status' => 400, 'velden' => $velden ) );
	}
}
