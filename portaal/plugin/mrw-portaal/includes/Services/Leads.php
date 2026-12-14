<?php
/**
 * Fase 4 — leads (PLAN.md §6, §7): het leadbord, inkomende scans van de hoofdsite (webhook met HMAC),
 * handmatige leads en het omzetten van een lead naar klant + project (T14).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Mail\Mailer;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class Leads {

	public const OPTIE = 'mrw_scanformulier';

	/** Hoe oud een ondertekend verzoek mag zijn. */
	public const MAX_LEEFTIJD = 300;

	/** Grootste body die we aannemen (64 kB). */
	public const MAX_BODY = 65536;

	public const BRONNEN = array(
		'scanformulier'    => 'Gratis scan',
		'contactformulier' => 'Contactformulier',
		'doorverwijzing'   => 'Doorverwijzing',
		'telefoon'         => 'Telefoon',
		'anders'           => 'Anders',
	);

	/** Velden van een leadkaart die je aan een formulierveld kunt koppelen. */
	public const VELDEN = array(
		'naam'     => 'Naam',
		'bedrijf'  => 'Bedrijf',
		'email'    => 'E-mailadres',
		'telefoon' => 'Telefoon',
		'website'  => 'Website',
		'score'    => 'Scanscore',
		'utm'      => 'Bron / UTM',
	);

	public const STANDAARD_KOPPELING = array(
		'naam'     => 'naam',
		'bedrijf'  => 'bedrijf',
		'email'    => 'email',
		'telefoon' => 'telefoon',
		'website'  => 'url',
		'score'    => 'score',
		'utm'      => 'utm_source',
	);

	private static function verboden(): \WP_Error {
		return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
	}

	/** @param array<string,string> $velden */
	private static function ongeldig( array $velden, string $bericht = 'Controleer de gemarkeerde velden.' ): \WP_Error {
		return new \WP_Error( 'mrw_ongeldig', $bericht, array( 'status' => 400, 'velden' => $velden ) );
	}

	private static function mag( \WP_User $user ): bool {
		return Roles::is_team( $user ) && user_can( $user, 'mrw_bord_bewerken' );
	}

	/** @return array<string,mixed> */
	public static function lees_velden( object $kaart ): array {
		return (array) json_decode( (string) ( $kaart->velden ?? '' ), true );
	}

	/* ------------------------------------------------------------------ Bord */

	/** Extra gegevens voor een leadkaart op het bord. @return array<string,mixed> */
	public static function bordinfo( object $r ): array {
		$velden = self::lees_velden( $r );
		$stil   = $r->gewijzigd_op ? (int) floor( ( time() - strtotime( $r->gewijzigd_op . ' UTC' ) ) / DAY_IN_SECONDS ) : 0;
		$bron   = (string) ( $velden['bron'] ?? '' );
		return array(
			'lead' => array(
				'bron'       => $bron,
				'bron_label' => self::BRONNEN[ $bron ] ?? ( '' === $bron ? '' : ucfirst( $bron ) ),
				'bedrijf'    => (string) ( $velden['bedrijf'] ?? '' ),
				'naam'       => (string) ( $velden['naam'] ?? '' ),
				'email'      => (string) ( $velden['email'] ?? '' ),
				'website'    => (string) ( $velden['website'] ?? ( $velden['url'] ?? '' ) ),
				'score'      => isset( $velden['score'] ) && is_numeric( $velden['score'] ) ? (int) $velden['score'] : null,
				'dagen_stil' => $stil,
				'stil'       => $stil >= 7,
				'nieuw'      => $r->aangemaakt_op >= gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ),
				'binnen'     => self::binnen( (string) $r->aangemaakt_op ),
				'waarde'     => isset( $velden['waarde'] ) && is_numeric( $velden['waarde'] ) ? (float) $velden['waarde'] : null,
				'project'    => (string) ( $velden['project'] ?? '' ),
			),
		);
	}

	/** "2 uur geleden", "Gisteren 16:40", "12 dec". */
	public static function binnen( string $utc ): string {
		if ( '' === $utc ) {
			return '';
		}
		$ts  = strtotime( $utc . ' UTC' );
		$min = (int) floor( ( time() - $ts ) / 60 );
		if ( $min < 60 ) {
			return $min <= 1 ? 'zojuist' : $min . ' min geleden';
		}
		if ( $min < 12 * 60 ) {
			return ( (int) floor( $min / 60 ) ) . ' uur geleden';
		}
		$lokaal  = Tijd::lokaal( $utc );
		$vandaag = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
		$gister  = ( new \DateTimeImmutable( 'yesterday', wp_timezone() ) )->format( 'Y-m-d' );
		if ( $lokaal->format( 'Y-m-d' ) === $vandaag ) {
			return 'Vandaag ' . $lokaal->format( 'H:i' );
		}
		if ( $lokaal->format( 'Y-m-d' ) === $gister ) {
			return 'Gisteren ' . $lokaal->format( 'H:i' );
		}
		return Tijd::datum( $lokaal->format( 'Y-m-d' ) );
	}

	/** @param object[] $open @param object[] $kolommen */
	public static function samenvatting( array $open, array $kolommen ): string {
		$week  = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );
		$scans = count( array_filter( $open, static fn( $r ) => $r->aangemaakt_op >= $week && 'scanformulier' === ( self::lees_velden( $r )['bron'] ?? '' ) ) );
		$id    = 0;
		foreach ( $kolommen as $c ) {
			if ( 'offerte_verstuurd' === $c->sleutel ) {
				$id = (int) $c->id;
			}
		}
		$offerte = count( array_filter( $open, static fn( $r ) => (int) $r->kolom_id === $id ) );
		return sprintf(
			'%d open %s · %d %s deze week · %d %s op reactie',
			count( $open ),
			1 === count( $open ) ? 'lead' : 'leads',
			$scans,
			1 === $scans ? 'nieuwe scan' : 'nieuwe scans',
			$offerte,
			1 === $offerte ? 'offerte wacht' : 'offertes wachten'
		);
	}

	/** Aantal open leads (voor de chip in T16). */
	public static function open_aantal(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'kaarten' ) . ' k JOIN ' . Schema::tabel( 'kolommen' ) . " c ON c.id = k.kolom_id WHERE k.type = 'lead' AND c.is_eindstatus = 0 AND k.gesloten_op IS NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/** Lead-gegevens voor de geopende kaart (T3). @return array<string,mixed> */
	public static function voor_kaart( object $kaart ): array {
		$v = self::lees_velden( $kaart );
		$p = ! empty( $v['project_id'] ) ? KaartRepository::vind( (int) $v['project_id'] ) : null;
		return array(
			'bron'       => (string) ( $v['bron'] ?? '' ),
			'bron_label' => self::BRONNEN[ (string) ( $v['bron'] ?? '' ) ] ?? '',
			'naam'       => (string) ( $v['naam'] ?? '' ),
			'bedrijf'    => (string) ( $v['bedrijf'] ?? '' ),
			'email'      => (string) ( $v['email'] ?? '' ),
			'telefoon'   => (string) ( $v['telefoon'] ?? '' ),
			'website'    => (string) ( $v['website'] ?? ( $v['url'] ?? '' ) ),
			'score'      => isset( $v['score'] ) && is_numeric( $v['score'] ) ? (int) $v['score'] : null,
			'waarde'     => isset( $v['waarde'] ) && is_numeric( $v['waarde'] ) ? str_replace( '.', ',', (string) round( (float) $v['waarde'], 2 ) ) : '',
			'utm'        => (string) ( $v['utm'] ?? '' ),
			'project'    => ! empty( $v['project'] ) ? array( 'nummer' => (string) $v['project'], 'url' => Bord::url( (string) $v['project'] ), 'titel' => $p ? $p->titel : '' ) : null,
			'bronnen'    => self::BRONNEN,
		);
	}

	/* ------------------------------------------------------------------ Scanformulier (T15) */

	/** @return array{geheim:string, koppeling:array<string,string>, sinds:string} */
	public static function instelling(): array {
		$o = (array) get_option( self::OPTIE, array() );
		return array(
			'geheim'    => (string) ( $o['geheim'] ?? '' ),
			'koppeling' => array_merge( self::STANDAARD_KOPPELING, array_intersect_key( (array) ( $o['koppeling'] ?? array() ), self::VELDEN ) ),
			'sinds'     => (string) ( $o['sinds'] ?? '' ),
		);
	}

	private static function bewaar( array $o ): void {
		update_option( self::OPTIE, $o, false );
	}

	public static function endpoint(): string {
		return rest_url( 'mrw/v1/leads/inbound' );
	}

	/** Tab Scanformulier. @return array<string,mixed>|\WP_Error */
	public static function scherm( \WP_User $user ) {
		if ( ! user_can( $user, 'mrw_beheer' ) ) {
			return self::verboden();
		}
		$i = self::instelling();
		return array(
			'endpoint'     => self::endpoint(),
			'heeft_geheim' => '' !== $i['geheim'],
			'geheim_eind'  => '' === $i['geheim'] ? '' : substr( $i['geheim'], -4 ),
			'sinds'        => $i['sinds'] ? Tijd::dag_uur( $i['sinds'] ) : '',
			'koppeling'    => $i['koppeling'],
			'velden'       => self::VELDEN,
			'inzendingen'  => self::inzendingen( 20 ),
			'snippet'      => self::snippet(),
		);
	}

	/** @return array<int, array<string,mixed>> */
	public static function inzendingen( int $aantal ): array {
		global $wpdb;
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT i.id, i.payload, i.status, i.ontvangen_op, k.nummer FROM ' . Schema::tabel( 'lead_inzendingen' ) . ' i LEFT JOIN ' . Schema::tabel( 'kaarten' ) . ' k ON k.id = i.kaart_id ORDER BY i.id DESC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL
				$aantal
			)
		);
		$k   = self::instelling()['koppeling'];
		$uit = array();
		foreach ( $rijen as $r ) {
			$p     = json_decode( (string) $r->payload, true );
			$p     = is_array( $p ) ? $p : array();
			$wie   = '';
			foreach ( array( 'bedrijf', 'website', 'email', 'naam' ) as $s ) {
				if ( '' === $wie && '' !== $k[ $s ] ) {
					$wie = self::waarde( $p, $k[ $s ] );
				}
			}
			$uit[] = array(
				'id'      => (int) $r->id,
				'wanneer' => Tijd::dag_uur( (string) $r->ontvangen_op ),
				'status'  => (string) $r->status,
				'label'   => array( 'verwerkt' => 'Verwerkt', 'dubbel' => 'Dubbel', 'fout' => 'Fout' )[ $r->status ] ?? $r->status,
				'wie'     => '' === $wie ? '(onbekend)' : mb_substr( $wie, 0, 80 ),
				'nummer'  => (string) $r->nummer,
				'url'     => $r->nummer ? Bord::url( (string) $r->nummer ) : '',
			);
		}
		return $uit;
	}

	/** Nieuw geheim: één keer leesbaar. @return array{geheim:string, geheim_eind:string}|\WP_Error */
	public static function nieuw_geheim( \WP_User $user ) {
		if ( ! user_can( $user, 'mrw_beheer' ) ) {
			return self::verboden();
		}
		$o           = (array) get_option( self::OPTIE, array() );
		$o['geheim'] = 'mrwl_' . bin2hex( random_bytes( 24 ) );
		$o['sinds']  = current_time( 'mysql', true );
		self::bewaar( $o );
		return array( 'geheim' => $o['geheim'], 'geheim_eind' => substr( $o['geheim'], -4 ) );
	}

	/** @param array<string,mixed> $koppeling @return array<string,string>|\WP_Error */
	public static function bewaar_koppeling( \WP_User $user, array $koppeling ) {
		if ( ! user_can( $user, 'mrw_beheer' ) ) {
			return self::verboden();
		}
		$fouten = array();
		$schoon = array();
		foreach ( self::VELDEN as $veld => $label ) {
			$w = trim( (string) ( $koppeling[ $veld ] ?? '' ) );
			if ( '' !== $w && ! preg_match( '/^[A-Za-z0-9_\-]+(\.[A-Za-z0-9_\-]+)*$/', $w ) ) {
				$fouten[ $veld ] = 'Gebruik alleen letters, cijfers, _ en - (een punt voor een veld binnen een veld).';
			}
			$schoon[ $veld ] = $w;
		}
		if ( '' === $schoon['email'] && '' === $schoon['website'] ) {
			$fouten['email'] = 'Koppel minstens het e-mailadres of de website.';
		}
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}
		$o              = (array) get_option( self::OPTIE, array() );
		$o['koppeling'] = $schoon;
		self::bewaar( $o );
		return $schoon;
	}

	/** Code voor de hoofdsite. Het geheim staat er niet in: dat komt in wp-config.php. */
	public static function snippet(): string {
		$url = self::endpoint();
		return <<<PHP
<?php
/**
 * Stuurt een ingevuld scanformulier door naar het Mr. Webdesign Portaal.
 * Zet in wp-config.php: define( 'MRW_LEAD_GEHEIM', '...' ); (het geheim uit het portaal).
 * Roep aan na het verwerken van het formulier, bijvoorbeeld:
 * mrw_stuur_lead( array( 'naam' => ..., 'bedrijf' => ..., 'email' => ..., 'url' => ..., 'score' => ... ) );
 */
function mrw_stuur_lead( array \$velden ) {
	if ( ! defined( 'MRW_LEAD_GEHEIM' ) ) {
		return;
	}
	\$body = wp_json_encode( \$velden );
	\$tijd = (string) time();
	wp_remote_post(
		'{$url}',
		array(
			'timeout'  => 10,
			'blocking' => false,
			'headers'  => array(
				'Content-Type'    => 'application/json',
				'X-MRW-Timestamp' => \$tijd,
				'X-MRW-Signature' => 'sha256=' . hash_hmac( 'sha256', \$tijd . '.' . \$body, MRW_LEAD_GEHEIM ),
			),
			'body'     => \$body,
		)
	);
}
PHP;
	}

	/* ------------------------------------------------------------------ Webhook */

	/** Handtekening: sha256=HMAC-SHA256(timestamp + "." + body, geheim). */
	public static function handtekening( string $tijd, string $body, string $geheim ): string {
		return 'sha256=' . hash_hmac( 'sha256', $tijd . '.' . $body, $geheim );
	}

	/**
	 * Een verzoek van de hoofdsite. Een foute of oude handtekening levert niets op: geen opslag, geen kaart.
	 *
	 * @return array{status:string, nummer:string}|\WP_Error
	 */
	public static function ontvang( string $body, string $tijd, string $handtekening ) {
		$geheim = self::instelling()['geheim'];
		$weiger = new \WP_Error( 'mrw_handtekening', 'Ongeldige handtekening.', array( 'status' => 401 ) );
		if ( '' === $geheim || '' === $tijd || '' === $handtekening || ! ctype_digit( $tijd ) ) {
			return $weiger;
		}
		if ( abs( time() - (int) $tijd ) > self::MAX_LEEFTIJD ) {
			return $weiger;
		}
		if ( ! hash_equals( self::handtekening( $tijd, $body, $geheim ), $handtekening ) ) {
			return $weiger;
		}
		if ( strlen( $body ) > self::MAX_BODY ) {
			return new \WP_Error( 'mrw_te_groot', 'Dit verzoek is te groot.', array( 'status' => 413 ) );
		}
		$payload = json_decode( $body, true );
		if ( ! is_array( $payload ) ) {
			self::sla_op( $body, 'fout', null );
			return new \WP_Error( 'mrw_ongeldig', 'De body is geen geldige JSON.', array( 'status' => 400 ) );
		}
		return self::verwerk( $payload, $body );
	}

	/**
	 * Zet een (gecontroleerde) inzending om in een leadkaart.
	 *
	 * @param array<string,mixed> $payload
	 * @return array{status:string, nummer:string}|\WP_Error
	 */
	public static function verwerk( array $payload, ?string $ruw = null ) {
		$ruw    = $ruw ?? (string) wp_json_encode( $payload );
		$velden = self::koppel( $payload );
		if ( '' === $velden['email'] && '' === $velden['website'] ) {
			self::sla_op( $ruw, 'fout', null );
			return new \WP_Error( 'mrw_ongeldig', 'Er zit geen e-mailadres of website in de inzending.', array( 'status' => 422 ) );
		}
		$dubbel = self::dubbel( $velden['email'], $velden['website'] );
		if ( $dubbel ) {
			self::sla_op( $ruw, 'dubbel', (int) $dubbel->id );
			return array( 'status' => 'dubbel', 'nummer' => (string) $dubbel->nummer );
		}
		$plek = self::kolom( 'nieuw_binnen' );
		if ( ! $plek ) {
			return new \WP_Error( 'mrw_opslaan_mislukt', 'Het leadbord ontbreekt.', array( 'status' => 500 ) );
		}
		$velden['bron'] = 'scanformulier';
		$id = KaartRepository::maak(
			array(
				'type'            => 'lead',
				'bord_id'         => (int) $plek->bord_id,
				'kolom_id'        => (int) $plek->id,
				'titel'           => self::titel( $velden ),
				'omschrijving'    => self::rapport( $payload ),
				'velden'          => array_filter( $velden, static fn( $w ) => '' !== $w && null !== $w ),
				'aangemaakt_door' => 0,
			)
		);
		if ( ! $id ) {
			self::sla_op( $ruw, 'fout', null );
			return new \WP_Error( 'mrw_opslaan_mislukt', 'De lead kon niet worden opgeslagen.', array( 'status' => 500 ) );
		}
		Tickets::log( $id, 0, 'aangemaakt', array( 'door' => 'scan' ) );
		self::sla_op( $ruw, 'verwerkt', $id );
		$kaart = KaartRepository::vind( $id );
		self::meld_team( $kaart, $velden );
		return array( 'status' => 'verwerkt', 'nummer' => (string) $kaart->nummer );
	}

	private static function sla_op( string $ruw, string $status, ?int $kaart_id ): void {
		global $wpdb;
		$wpdb->insert(
			Schema::tabel( 'lead_inzendingen' ),
			array(
				'bron'         => 'scanformulier',
				'payload'      => mb_substr( $ruw, 0, self::MAX_BODY ),
				'kaart_id'     => $kaart_id,
				'status'       => $status,
				'ontvangen_op' => current_time( 'mysql', true ),
			)
		);
	}

	/**
	 * Formuliervelden → kaartvelden volgens de koppeling.
	 *
	 * @param array<string,mixed> $payload
	 * @return array<string,mixed>
	 */
	public static function koppel( array $payload ): array {
		$k   = self::instelling()['koppeling'];
		$uit = array();
		foreach ( self::VELDEN as $veld => $label ) {
			$uit[ $veld ] = '' === $k[ $veld ] ? '' : self::waarde( $payload, $k[ $veld ] );
		}
		$uit['email']   = is_email( $uit['email'] ) ? strtolower( (string) sanitize_email( $uit['email'] ) ) : '';
		$uit['website'] = self::schone_url( $uit['website'] );
		$uit['score']   = is_numeric( $uit['score'] ) ? max( 0, min( 100, (int) round( (float) $uit['score'] ) ) ) : '';
		foreach ( array( 'naam', 'bedrijf', 'telefoon', 'utm' ) as $v ) {
			$uit[ $v ] = mb_substr( sanitize_text_field( $uit[ $v ] ), 0, 120 );
		}
		return $uit;
	}

	/** Waarde uit de payload; "scan.score" leest een veld binnen een veld. */
	private static function waarde( array $payload, string $pad ): string {
		$w = $payload;
		foreach ( explode( '.', $pad ) as $deel ) {
			if ( ! is_array( $w ) || ! array_key_exists( $deel, $w ) ) {
				return '';
			}
			$w = $w[ $deel ];
		}
		return is_scalar( $w ) ? trim( (string) $w ) : '';
	}

	/** "https://www.Bakkerij.nl/" → "bakkerij.nl" (voor vergelijken en tonen). */
	public static function schone_url( string $url ): string {
		$url = strtolower( trim( $url ) );
		if ( '' === $url ) {
			return '';
		}
		$url = (string) preg_replace( '#^[a-z]+://#', '', $url );
		$url = (string) preg_replace( '#^www\.#', '', $url );
		$url = rtrim( (string) strtok( $url, '?#' ), '/' );
		return preg_match( '#^[a-z0-9\-\.]+\.[a-z]{2,}(/\S*)?$#', $url ) ? $url : '';
	}

	/** Dezelfde e-mail + website in de afgelopen 24 uur. */
	private static function dubbel( string $email, string $website ): ?object {
		global $wpdb;
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, nummer, velden FROM ' . Schema::tabel( 'kaarten' ) . " WHERE type = 'lead' AND aangemaakt_op >= %s ORDER BY id DESC", // phpcs:ignore WordPress.DB.PreparedSQL
				gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS )
			)
		);
		foreach ( $rijen as $r ) {
			$v = self::lees_velden( $r );
			if ( strtolower( (string) ( $v['email'] ?? '' ) ) === $email && self::schone_url( (string) ( $v['website'] ?? '' ) ) === $website ) {
				return $r;
			}
		}
		return null;
	}

	/** @param array<string,mixed> $v */
	private static function titel( array $v ): string {
		foreach ( array( 'bedrijf', 'website', 'naam', 'email' ) as $s ) {
			if ( '' !== (string) ( $v[ $s ] ?? '' ) ) {
				return mb_substr( (string) $v[ $s ], 0, 120 );
			}
		}
		return 'Nieuwe lead';
	}

	/** De rest van de inzending (het "scanrapport") als leesbare lijst. */
	private static function rapport( array $payload ): string {
		$gebruikt = array_map( static fn( $p ) => explode( '.', $p )[0], array_filter( self::instelling()['koppeling'] ) );
		$regels   = array();
		foreach ( $payload as $sleutel => $w ) {
			if ( in_array( (string) $sleutel, $gebruikt, true ) && is_scalar( $w ) ) {
				continue;
			}
			$tekst    = is_scalar( $w ) ? (string) $w : (string) wp_json_encode( $w, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			$regels[] = '<li><strong>' . esc_html( (string) $sleutel ) . '</strong>: ' . esc_html( mb_substr( $tekst, 0, 500 ) ) . '</li>';
			if ( count( $regels ) >= 40 ) {
				break;
			}
		}
		return $regels ? '<p>Uit het scanformulier:</p><ul>' . implode( '', $regels ) . '</ul>' : '';
	}

	/** @param array<string,mixed> $velden */
	private static function meld_team( object $kaart, array $velden ): void {
		$data = array(
			'kaart'  => $kaart,
			'velden' => $velden,
			'bron'   => self::BRONNEN[ (string) ( $velden['bron'] ?? '' ) ] ?? '',
			'link'   => Bord::url( (string) $kaart->nummer ),
		);
		foreach ( Tickets::team_adressen() as $adres ) {
			Mailer::stuur( $adres, "Nieuwe lead {$kaart->nummer}: {$kaart->titel}", 'team-nieuwe-lead', $data );
		}
	}

	private static function kolom( string $sleutel ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT c.id, c.bord_id, c.is_eindstatus FROM ' . Schema::tabel( 'kolommen' ) . ' c JOIN ' . Schema::tabel( 'borden' ) . " b ON b.id = c.bord_id WHERE b.sleutel = 'leads' AND c.sleutel = %s", $sleutel ) ) ?: null;
	}

	/* ------------------------------------------------------------------ Handmatig (T11) en wijzigen (T3) */

	/**
	 * Controleert de lead-velden uit een formulier.
	 *
	 * @param array<string,mixed>  $d
	 * @param array<string,string> $fouten
	 * @return array<string,mixed>
	 */
	private static function lees_formulier( array $d, array &$fouten ): array {
		$uit = array();
		foreach ( array( 'naam', 'bedrijf', 'telefoon' ) as $v ) {
			if ( array_key_exists( $v, $d ) ) {
				$uit[ $v ] = trim( sanitize_text_field( (string) $d[ $v ] ) );
				if ( mb_strlen( $uit[ $v ] ) > 120 ) {
					$fouten[ $v ] = 'Houd dit korter dan 120 tekens.';
				}
			}
		}
		if ( array_key_exists( 'email', $d ) ) {
			$e = trim( (string) $d['email'] );
			if ( '' !== $e && ! is_email( $e ) ) {
				$fouten['email'] = 'Vul een geldig e-mailadres in.';
			}
			$uit['email'] = strtolower( (string) sanitize_email( $e ) );
		}
		if ( array_key_exists( 'website', $d ) ) {
			$w = trim( (string) $d['website'] );
			$s = self::schone_url( $w );
			if ( '' !== $w && '' === $s ) {
				$fouten['website'] = 'Vul een geldig webadres in, bijvoorbeeld bakkerij.nl.';
			}
			$uit['website'] = $s;
		}
		if ( array_key_exists( 'score', $d ) ) {
			$s = trim( (string) $d['score'] );
			if ( '' !== $s && ( ! ctype_digit( $s ) || (int) $s > 100 ) ) {
				$fouten['score'] = 'Een score is een getal van 0 tot 100.';
			}
			$uit['score'] = '' === $s ? '' : (int) $s;
		}
		if ( array_key_exists( 'waarde', $d ) ) {
			$s = str_replace( array( '€', ' ', '.' ), '', trim( (string) $d['waarde'] ) );
			$s = str_replace( ',', '.', $s );
			if ( '' !== $s && ( ! is_numeric( $s ) || (float) $s < 0 ) ) {
				$fouten['waarde'] = 'Schrijf de waarde als bedrag, bijvoorbeeld 2500.';
			}
			$uit['waarde'] = '' === $s ? '' : round( (float) $s, 2 );
		}
		if ( array_key_exists( 'bron', $d ) ) {
			$b = sanitize_key( (string) $d['bron'] );
			if ( ! isset( self::BRONNEN[ $b ] ) ) {
				$fouten['bron'] = 'Kies een bron.';
			}
			$uit['bron'] = $b;
		}
		return $uit;
	}

	/** T11 — handmatige lead. @return array{nummer:string, url:string}|\WP_Error */
	public static function maak( \WP_User $user, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$fouten = array();
		$invoer = array_intersect_key( $d, array_flip( array( 'naam', 'bedrijf', 'email', 'telefoon', 'website', 'score', 'waarde', 'bron' ) ) );
		$velden = self::lees_formulier( $invoer + array( 'bron' => 'anders' ), $fouten );
		if ( '' === ( $velden['bedrijf'] ?? '' ) && '' === ( $velden['naam'] ?? '' ) && ! isset( $fouten['bedrijf'] ) ) {
			$fouten['bedrijf'] = 'Vul een bedrijf of een naam in.';
		}
		$kolom = sanitize_key( (string) ( $d['kolom'] ?? 'nieuw_binnen' ) ) ?: 'nieuw_binnen';
		$plek  = self::kolom( $kolom );
		if ( ! $plek || (int) $plek->is_eindstatus ) {
			$fouten['kolom'] = 'Kies een kolom.';
		}
		$notitie = trim( sanitize_textarea_field( (string) ( $d['notitie'] ?? '' ) ) );
		if ( mb_strlen( $notitie ) > 5000 ) {
			$fouten['notitie'] = 'Dit is te lang.';
		}
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}
		$id = KaartRepository::maak(
			array(
				'type'            => 'lead',
				'bord_id'         => (int) $plek->bord_id,
				'kolom_id'        => (int) $plek->id,
				'titel'           => self::titel( $velden ),
				'omschrijving'    => '' === $notitie ? '' : wpautop( esc_html( $notitie ) ),
				'velden'          => array_filter( $velden, static fn( $w ) => '' !== $w ),
				'aangemaakt_door' => $user->ID,
			)
		);
		if ( ! $id ) {
			return new \WP_Error( 'mrw_opslaan_mislukt', 'De lead kon niet worden opgeslagen. Probeer het opnieuw.', array( 'status' => 500 ) );
		}
		if ( ! empty( $d['aan_mij'] ) ) {
			global $wpdb;
			$wpdb->insert( Schema::tabel( 'kaart_toewijzingen' ), array( 'kaart_id' => $id, 'user_id' => $user->ID ) );
		}
		Tickets::log( $id, $user->ID, 'aangemaakt', array( 'door' => 'team' ) );
		$kaart = KaartRepository::vind( $id );
		return array( 'nummer' => (string) $kaart->nummer, 'url' => Bord::url( (string) $kaart->nummer ) );
	}

	/** T3 — leadgegevens bijwerken. @return true|\WP_Error */
	public static function wijzig( \WP_User $user, object $kaart, array $d ) {
		if ( ! self::mag( $user ) || 'lead' !== $kaart->type ) {
			return self::verboden();
		}
		$fouten = array();
		$nieuw  = self::lees_formulier( array_intersect_key( $d, array_flip( array( 'naam', 'bedrijf', 'email', 'telefoon', 'website', 'score', 'waarde', 'bron' ) ) ), $fouten );
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}
		if ( ! $nieuw ) {
			return true;
		}
		$velden = array_filter( array_merge( self::lees_velden( $kaart ), $nieuw ), static fn( $w ) => '' !== $w && null !== $w );
		global $wpdb;
		$wpdb->update( Schema::tabel( 'kaarten' ), array( 'velden' => wp_json_encode( $velden ), 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => $kaart->id ) );
		Tickets::log( (int) $kaart->id, $user->ID, 'lead_gewijzigd', array( 'velden' => array_keys( $nieuw ) ) );
		return true;
	}

	/* ------------------------------------------------------------------ Omzetten (T14) */

	/** Gegevens voor het omzetvenster. @return array<string,mixed> */
	public static function omzet_info( object $kaart ): array {
		global $wpdb;
		$v       = self::lees_velden( $kaart );
		$bedrijf = trim( (string) ( $v['bedrijf'] ?? '' ) );
		return array(
			'titel'     => ( '' === $bedrijf ? $kaart->titel : $bedrijf ) . ' — nieuwe website',
			'klantnaam' => '' === $bedrijf ? (string) $kaart->titel : $bedrijf,
			'email'     => (string) ( $v['email'] ?? '' ),
			'klanten'   => array_map(
				static fn( $k ) => array( 'id' => (int) $k->id, 'naam' => $k->naam ),
				$wpdb->get_results( 'SELECT id, naam FROM ' . Schema::tabel( 'klanten' ) . " WHERE status = 'actief' ORDER BY naam" ) // phpcs:ignore WordPress.DB.PreparedSQL
			),
			'sjablonen' => array_map( static fn( $s ) => array( 'id' => (int) $s['id'], 'naam' => $s['naam'] ), Sjablonen::alle() ),
		);
	}

	/**
	 * Lead → (nieuwe of bestaande) klant + project, in één transactie.
	 *
	 * @param array<string,mixed> $d
	 * @return array{nummer:string, url:string}|\WP_Error
	 */
	public static function omzet( \WP_User $user, object $kaart, array $d ) {
		if ( ! self::mag( $user ) || 'lead' !== $kaart->type ) {
			return self::verboden();
		}
		$v = self::lees_velden( $kaart );
		if ( ! empty( $v['project'] ) ) {
			return new \WP_Error( 'mrw_al_omgezet', 'Deze lead is al omgezet naar project ' . $v['project'] . '.', array( 'status' => 409 ) );
		}
		global $wpdb;
		$fouten    = array();
		$soort     = 'bestaand' === ( $d['klant'] ?? '' ) ? 'bestaand' : 'nieuw';
		$klant_id  = 0;
		$email     = '';
		$klantnaam = '';
		if ( 'bestaand' === $soort ) {
			$klant_id = (int) ( $d['klant_id'] ?? 0 );
			if ( ! $klant_id || ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'klanten' ) . " WHERE id = %d AND status = 'actief'", $klant_id ) ) ) {
				$fouten['klant_id'] = 'Kies een klant uit de lijst.';
			}
		} else {
			$klantnaam = trim( sanitize_text_field( (string) ( $d['klantnaam'] ?? '' ) ) );
			if ( '' === $klantnaam ) {
				$fouten['klantnaam'] = 'Geef de klant een naam.';
			} elseif ( mb_strlen( $klantnaam ) > 120 ) {
				$fouten['klantnaam'] = 'Houd de naam korter dan 120 tekens.';
			}
			$email = strtolower( trim( (string) ( $d['email'] ?? '' ) ) );
			if ( '' !== $email && ! is_email( $email ) ) {
				$fouten['email'] = 'Vul een geldig e-mailadres in.';
			} elseif ( '' !== $email ) {
				$bestaand = get_user_by( 'email', $email );
				if ( $bestaand && ( ! Roles::is_klant( $bestaand ) || KlantRepository::voor_gebruiker( $bestaand->ID ) ) ) {
					$fouten['email'] = Roles::is_klant( $bestaand ) ? 'Dit e-mailadres hoort al bij een klant. Kies "Bestaande klant".' : 'Dit e-mailadres hoort bij een teamaccount.';
				}
			} elseif ( ! empty( $d['uitnodigen'] ) ) {
				$fouten['email'] = 'Vul een e-mailadres in om een inloglink te sturen.';
			}
		}
		$titel = trim( sanitize_text_field( (string) ( $d['titel'] ?? '' ) ) );
		if ( '' === $titel ) {
			$fouten['titel'] = 'Geef het project een naam.';
		} elseif ( mb_strlen( $titel ) > 120 ) {
			$fouten['titel'] = 'Houd de naam korter dan 120 tekens.';
		}
		$uren = Project::lees_uren( $d['uren_begroot'] ?? '' );
		if ( false === $uren ) {
			$fouten['uren_begroot'] = 'Schrijf het budget in uren, bijvoorbeeld 24 of 24:30.';
		}
		$deadline = (string) ( $d['deadline'] ?? '' );
		if ( '' !== $deadline && ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) || ! checkdate( (int) substr( $deadline, 5, 2 ), (int) substr( $deadline, 8, 2 ), (int) substr( $deadline, 0, 4 ) ) ) ) {
			$fouten['deadline'] = 'Kies een geldige datum.';
		}
		$leider = (int) ( $d['leider'] ?? 0 );
		if ( $leider && ! in_array( $leider, array_map( static fn( $u ) => (int) $u->ID, Tickets::teamleden() ), true ) ) {
			$fouten['leider'] = 'Kies iemand uit het team.';
		}
		$sjabloon = null;
		if ( ! empty( $d['checklist'] ) && ! empty( $d['sjabloon'] ) ) {
			$sjabloon = Sjablonen::vind( (int) $d['sjabloon'] );
			if ( ! $sjabloon ) {
				$fouten['sjabloon'] = 'Dit sjabloon bestaat niet.';
			}
		}
		$plek = $wpdb->get_row( 'SELECT c.id, c.bord_id FROM ' . Schema::tabel( 'kolommen' ) . ' c JOIN ' . Schema::tabel( 'borden' ) . " b ON b.id = c.bord_id WHERE b.sleutel = 'projecten' AND c.sleutel = 'intake'" ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( ! $plek ) {
			$fouten['titel'] = 'Het projectbord ontbreekt.';
		}
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}

		$contact = null;
		self::begin();
		try {
			$website = (string) ( $v['website'] ?? '' );
			$domein  = '' === $website ? '' : (string) strtok( $website, '/' );
			if ( 'nieuw' === $soort ) {
				if ( '' !== $email ) {
					$naam  = trim( (string) ( $v['naam'] ?? '' ) );
					$delen = array_pad( explode( ' ', $naam, 2 ), 2, '' );
					$res   = KlantRepository::maak_compleet( array( 'naam' => $klantnaam, 'domein' => $domein, 'email' => $email, 'voornaam' => $delen[0], 'achternaam' => $delen[1] ) );
					if ( is_wp_error( $res ) ) {
						throw new \RuntimeException( $res->get_error_message() );
					}
					$klant_id = (int) $res['klant_id'];
					$contact  = get_userdata( (int) $res['user_id'] ) ?: null;
				} else {
					$klant_id = KlantRepository::maak( array( 'naam' => $klantnaam ) );
					if ( $klant_id && '' !== $domein ) {
						$wpdb->insert( Schema::tabel( 'websites' ), array( 'klant_id' => $klant_id, 'domein' => $domein, 'omgeving' => 'productie' ) );
					}
				}
				if ( ! $klant_id ) {
					throw new \RuntimeException( 'De klant kon niet worden opgeslagen.' );
				}
			} elseif ( ! empty( $d['uitnodigen'] ) ) {
				$contact = self::hoofdcontact( $klant_id );
			}
			$website_id = '' === $domein ? 0 : (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'websites' ) . ' WHERE klant_id = %d AND domein = %s LIMIT 1', $klant_id, $domein ) );

			$omschrijving = '';
			if ( ! empty( $d['meenemen'] ) ) {
				$omschrijving = '<p>Overgenomen uit lead ' . esc_html( $kaart->nummer ) . '.</p>' . (string) $kaart->omschrijving;
			}
			$project_id = Project::maak_kaart(
				$user,
				array(
					'bord_id'      => (int) $plek->bord_id,
					'kolom_id'     => (int) $plek->id,
					'klant_id'     => $klant_id,
					'website_id'   => $website_id ?: null,
					'parent_id'    => (int) $kaart->id,
					'titel'        => $titel,
					'omschrijving' => $omschrijving,
					'deadline'     => '' === $deadline ? null : $deadline,
					'uren_begroot' => $uren,
					'velden'       => array( 'lead' => $kaart->nummer ),
				),
				false,
				array( 'door' => 'lead', 'lead' => $kaart->nummer )
			);
			if ( ! $project_id ) {
				throw new \RuntimeException( 'Het project kon niet worden opgeslagen.' );
			}
			$project = KaartRepository::vind( $project_id );
			if ( $leider ) {
				$wpdb->insert( Schema::tabel( 'kaart_toewijzingen' ), array( 'kaart_id' => $project_id, 'user_id' => $leider ) );
			}
			if ( $sjabloon ) {
				Project::voeg_veel_toe( $project, $sjabloon['punten'] );
			}
			if ( ! empty( $d['meenemen'] ) ) {
				foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT user_id, inhoud, aangemaakt_op FROM ' . Schema::tabel( 'berichten' ) . ' WHERE kaart_id = %d ORDER BY id', $kaart->id ) ) as $b ) {
					$wpdb->insert( Schema::tabel( 'berichten' ), array( 'kaart_id' => $project_id, 'user_id' => (int) $b->user_id, 'zichtbaarheid' => 'intern', 'inhoud' => $b->inhoud, 'aangemaakt_op' => $b->aangemaakt_op ) );
				}
			}

			$v['project']    = $project->nummer;
			$v['project_id'] = $project_id;
			$wpdb->update( Schema::tabel( 'kaarten' ), array( 'velden' => wp_json_encode( $v ), 'klant_id' => $klant_id, 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => $kaart->id ) );
			Tickets::log( (int) $kaart->id, $user->ID, 'omgezet', array( 'project' => $project->nummer ) );
			if ( ! empty( $d['winnen'] ) && 'gewonnen' !== Gesprek::kolom_sleutel( $kaart ) ) {
				$res = Bord::verplaats( $user, KaartRepository::vind( (int) $kaart->id ), 'gewonnen' );
				if ( is_wp_error( $res ) ) {
					throw new \RuntimeException( $res->get_error_message() );
				}
			}
			self::klaar();
		} catch ( \Throwable $e ) {
			self::terug();
			return new \WP_Error( 'mrw_opslaan_mislukt', 'Omzetten is niet gelukt: ' . $e->getMessage() . ' Er is niets gewijzigd.', array( 'status' => 500 ) );
		}

		if ( ! empty( $d['uitnodigen'] ) && $contact ) {
			$klant = KlantRepository::vind( $klant_id );
			Klanten::stuur_uitnodiging( $user, $contact, $klant ? (string) $klant->naam : '' );
		}
		return array( 'nummer' => (string) $project->nummer, 'url' => Bord::url( (string) $project->nummer ) );
	}

	private static function hoofdcontact( int $klant_id ): ?\WP_User {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . Schema::tabel( 'klant_contacten' ) . " WHERE klant_id = %d ORDER BY rol = 'hoofdcontact' DESC, user_id LIMIT 1", $klant_id ) );
		return $id ? ( get_userdata( (int) $id ) ?: null ) : null;
	}

	/* Eén transactie; in de tests loopt er al een, dan een savepoint. */
	private static function begin(): void {
		global $wpdb;
		$wpdb->query( defined( 'MRW_PORTAAL_TESTS' ) ? 'SAVEPOINT mrw_omzetten' : 'START TRANSACTION' );
	}

	private static function klaar(): void {
		global $wpdb;
		$wpdb->query( defined( 'MRW_PORTAAL_TESTS' ) ? 'RELEASE SAVEPOINT mrw_omzetten' : 'COMMIT' );
	}

	private static function terug(): void {
		global $wpdb;
		$wpdb->query( defined( 'MRW_PORTAAL_TESTS' ) ? 'ROLLBACK TO SAVEPOINT mrw_omzetten' : 'ROLLBACK' );
		wp_cache_flush();
	}
}
