<?php
/**
 * K5/K9 — één ticket zoals de klant het ziet. Alleen klantveilige velden: geen prioriteit, ai_*,
 * reactietermijn, uren, interne berichten of interne bijlagen.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Api\Router;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\BijlageRepository;
use MrwPortaal\Repositories\KaartRepository;

defined( 'ABSPATH' ) || exit;

final class TicketWeergave {

	/** Stappen voor de klant; "Wacht op klant" telt als stap 3 (in behandeling). */
	private const STAPPEN = array(
		array( 'Ontvangen', array( 'nieuw' ) ),
		array( 'Ingepland', array( 'ingepland' ) ),
		array( 'In behandeling', array( 'bezig', 'wacht_op_klant' ) ),
		array( 'Opgelost', array( 'opgelost' ) ),
	);

	public static function kaart( \WP_User $user, string $nummer ): ?object {
		$kaart = KaartRepository::vind_nummer_voor( $user, $nummer );
		return $kaart && 'ticket' === $kaart->type ? $kaart : null;
	}

	/** @return array<string,mixed>|null */
	public static function voor( \WP_User $user, string $nummer ): ?array {
		$kaart = self::kaart( $user, $nummer );
		if ( ! $kaart ) {
			return null;
		}
		global $wpdb;
		$kolom  = $wpdb->get_row( $wpdb->prepare( 'SELECT sleutel, klant_label FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE id = %d', $kaart->kolom_id ) );
		$status = (string) ( $kolom->sleutel ?? 'nieuw' );
		$velden = (array) json_decode( (string) $kaart->velden, true );

		$bijlagen = array_map( array( self::class, 'bijlage' ), BijlageRepository::voor_kaart( $user, (int) $kaart->id ) );
		if ( Rechten::klant_id_van( $user ) ) {
			MijnTickets::markeer_gelezen( $user, (int) $kaart->id ); // "Nieuwe reactie" in K7 verdwijnt.
		}

		return array(
			'nummer'       => $kaart->nummer,
			'titel'        => $kaart->titel,
			'type'         => Tickets::TYPES[ $kaart->subtype ] ?? 'Ticket',
			'status'       => array( 'sleutel' => $status, 'label' => $kolom->klant_label ?? $status ),
			'stappen'      => self::stappen( $kaart, $status ),
			'band'         => self::band( $kaart, $status ),
			'details'      => self::details( $kaart, $velden ),
			'bestanden'    => $bijlagen,
			'gesprek'      => self::gesprek( $user, $kaart, $bijlagen ),
			'open'         => ! $kaart->gesloten_op,
			'wacht_op_jou' => 'wacht_op_klant' === $status,
		);
	}

	/** @return array<int, array{label:string, stand:string, tijd:string}> */
	private static function stappen( object $kaart, string $status ): array {
		global $wpdb;
		$wissels = $wpdb->get_results(
			$wpdb->prepare( 'SELECT data, aangemaakt_op FROM ' . Schema::tabel( 'activiteit' ) . " WHERE kaart_id = %d AND actie = 'status_gewijzigd' ORDER BY aangemaakt_op, id", $kaart->id )
		);
		$sinds = array( 0 => (string) $kaart->aangemaakt_op );
		foreach ( $wissels as $w ) {
			$naar = (string) ( json_decode( (string) $w->data, true )['naar'] ?? '' );
			foreach ( self::STAPPEN as $i => $stap ) {
				if ( self::stap_van( $naar ) === $i ) {
					// Terug naar een eerdere stap? Dan tellen latere momenten niet meer.
					$sinds = array_filter( $sinds, static fn( $k ) => $k < $i, ARRAY_FILTER_USE_KEY );
					$sinds[ $i ] = $sinds[ $i ] ?? (string) $w->aangemaakt_op;
				}
			}
		}
		$huidig = max( 0, self::stap_van( $status ) );
		$uit = array();
		foreach ( self::STAPPEN as $i => $stap ) {
			$stand = $i < $huidig ? 'gedaan' : ( $i === $huidig ? ( 3 === $i ? 'gedaan' : 'nu' ) : 'later' );
			$uit[] = array(
				'label' => $stap[0],
				'stand' => $stand,
				'tijd'  => 'later' !== $stand && isset( $sinds[ $i ] ) ? Tijd::dag_uur( $sinds[ $i ] ) : '',
			);
		}
		return $uit;
	}

	/** T15: een eigen kolom (uit Instellingen) telt als "In behandeling". */
	private static function stap_van( string $sleutel ): int {
		foreach ( self::STAPPEN as $i => $stap ) {
			if ( in_array( $sleutel, $stap[1], true ) ) {
				return $i;
			}
		}
		return '' === $sleutel ? -1 : 2;
	}

	/** De regel onder de stappen: wat er nu gebeurt, zonder termijn. @return array{soort:string, tekst:string} */
	private static function band( object $kaart, string $status ): array {
		global $wpdb;
		$wie = (string) $wpdb->get_var(
			$wpdb->prepare( "SELECT m.meta_value FROM {$wpdb->usermeta} m JOIN " . Schema::tabel( 'kaart_toewijzingen' ) . " t ON t.user_id = m.user_id WHERE t.kaart_id = %d AND m.meta_key = 'first_name' ORDER BY t.user_id LIMIT 1", $kaart->id )
		);
		return match ( $status ) {
			'nieuw'          => array( 'soort' => 'neutraal', 'tekst' => 'We hebben je melding ontvangen. Je hoort van ons zodra we ermee aan de slag gaan.' ),
			'ingepland'      => array( 'soort' => 'neutraal', 'tekst' => $wie ? "Ingepland. $wie pakt het op." : 'Ingepland. We pakken het op.' ),
			'bezig'          => array( 'soort' => 'actief', 'tekst' => $wie ? "$wie werkt er nu aan." : 'We werken er nu aan.' ),
			'wacht_op_klant' => array( 'soort' => 'wacht', 'tekst' => 'We wachten op jouw antwoord. Reageer hieronder, dan gaan we verder.' ),
			'opgelost'       => array( 'soort' => 'klaar', 'tekst' => 'Opgelost. Klopt er toch iets niet? Reageer hieronder, dan pakken we het weer op.' ),
			default          => array( 'soort' => 'neutraal', 'tekst' => '' ),
		};
	}

	/** @return array<int, array{label:string, waarde:string}> */
	private static function details( object $kaart, array $velden ): array {
		global $wpdb;
		$uit = array();
		if ( $kaart->website_id ) {
			$uit[] = array( 'label' => 'Website', 'waarde' => (string) $wpdb->get_var( $wpdb->prepare( 'SELECT domein FROM ' . Schema::tabel( 'websites' ) . ' WHERE id = %d', $kaart->website_id ) ) );
		}
		// Korte velden als detail; lange teksten staan al in het eerste bericht.
		foreach ( Tickets::VELDEN[ $kaart->subtype ] ?? array() as $naam => $def ) {
			if ( empty( $velden[ $naam ] ) || 'tekstvak' === $def[2] ) {
				continue;
			}
			$waarde = (string) $velden[ $naam ];
			if ( 'last' === $naam ) {
				$waarde = Tickets::LAST[ $waarde ][0] ?? $waarde;
			} elseif ( 'keuze' === $def[2] ) {
				$waarde = Tickets::keuze_label( $naam, $waarde );
			} elseif ( 'datum' === $def[2] ) {
				$waarde = Tijd::datum( $waarde );
			}
			$label = match ( $naam ) {
				'pagina' => 'Pagina',
				'last'   => 'Hoeveel last',
				'sinds'  => 'Sinds',
				default  => rtrim( $def[0], '?' ),
			};
			$uit[] = array( 'label' => $label, 'waarde' => $waarde );
		}
		$door = $kaart->aangemaakt_door ? get_userdata( (int) $kaart->aangemaakt_door ) : null;
		if ( $door ) {
			$uit[] = array( 'label' => 'Ingediend door', 'waarde' => $door->display_name );
		}
		return $uit;
	}

	/**
	 * Het gesprek: eerst de melding zelf (omschrijving + bijlagen bij het indienen), daarna de
	 * zichtbare berichten, met een kopje per dag.
	 *
	 * @param array<int, array<string,mixed>> $bijlagen
	 * @return array<int, array<string,mixed>>
	 */
	private static function gesprek( \WP_User $user, object $kaart, array $bijlagen ): array {
		$per_bericht = array();
		foreach ( $bijlagen as $b ) {
			$per_bericht[ (int) $b['bericht_id'] ][] = $b;
		}
		$items = array();
		$eerste_tekst = trim( wp_strip_all_tags( (string) $kaart->omschrijving ) );
		if ( '' !== $eerste_tekst || ! empty( $per_bericht[0] ) ) {
			$items[] = self::bericht( $user, (int) $kaart->aangemaakt_door, (string) $kaart->aangemaakt_op, (string) $kaart->omschrijving, $per_bericht[0] ?? array(), 'melding' );
		}
		foreach ( BerichtRepository::voor_kaart( $user, (int) $kaart->id ) as $b ) {
			if ( 'klant' !== $b->zichtbaarheid ) {
				continue; // Dubbele zekerheid: ook als een teamlid dit scherm opent, nooit intern tonen.
			}
			$items[] = self::bericht( $user, (int) $b->user_id, (string) $b->aangemaakt_op, (string) $b->inhoud, $per_bericht[ (int) $b->id ] ?? array(), 'b' . $b->id );
		}

		$uit = array();
		$dag = '';
		foreach ( $items as $item ) {
			if ( $item['dag'] !== $dag ) {
				$dag   = $item['dag'];
				$uit[] = array( 'soort' => 'dag', 'tekst' => Tijd::dag_kop( $item['utc'] ) );
			}
			unset( $item['utc'] );
			$uit[] = $item;
		}
		return $uit;
	}

	/** @param array<int, array<string,mixed>> $bijlagen */
	public static function bericht( \WP_User $kijker, int $auteur_id, string $utc, string $html, array $bijlagen, string $sleutel ): array {
		$auteur = $auteur_id ? get_userdata( $auteur_id ) : null;
		$team   = $auteur && \MrwPortaal\Install\Roles::is_team( $auteur );
		return array(
			'soort'     => 'bericht',
			'id'        => $sleutel,
			'eigen'     => $auteur_id === $kijker->ID,
			'team'      => $team,
			'naam'      => $auteur ? ( $team ? ( $auteur->first_name ?: $auteur->display_name ) : $auteur->display_name ) : 'Onbekend',
			'volledig'  => $auteur ? $auteur->display_name : '',
			'initialen' => $auteur ? Overzicht::initialen( $auteur ) : '?',
			'tijd'      => Tijd::uur( $utc ),
			'dag'       => Tijd::dag_sleutel( $utc ),
			'utc'       => $utc,
			'html'      => wp_kses( $html, BerichtRepository::toegestane_html() ),
			'bijlagen'  => array_values( $bijlagen ),
		);
	}

	/** @return array<string,mixed> */
	public static function bijlage( object $b ): array {
		return array(
			'id'         => (int) $b->id,
			'bericht_id' => (int) $b->bericht_id,
			'naam'       => $b->bestandsnaam_origineel,
			'mime'       => $b->mime,
			'bytes'      => (int) $b->bytes,
			'afbeelding' => (bool) preg_match( '#^image/(png|jpeg|webp|gif)$#', (string) $b->mime ),
			'url'        => add_query_arg( '_wpnonce', wp_create_nonce( 'wp_rest' ), rest_url( Router::NS . '/bijlagen/' . (int) $b->id ) ),
		);
	}
}
