<?php
/**
 * K8 — Gegevens voor de klant: bedrijf, contract, wie mag inloggen, e-mailmeldingen, overal uitloggen.
 * Klantveilig: geen reactietermijn, geen interne notities; uren alleen als de klant ze mag zien (uren_zichtbaar).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class Gegevens {

	/** Soorten klantmail die je kunt uitzetten. De inloglink en uitnodigingen gaan altijd. */
	public const MELDINGEN = array(
		'ontvangen' => array( 'Ticket ontvangen', 'Bevestiging met je ticketnummer' ),
		'reactie'   => array( 'Reactie van ons', 'Direct als we iets vragen of melden' ),
		'status'    => array( 'Status gewijzigd', 'Als we op je antwoord wachten of iets hebben opgelost' ),
		// Standaard uit; alleen te zien als de klant zijn uren mag zien en een contract met uren heeft.
		'maand'     => array( 'Maandoverzicht', 'Je verbruikte uren op de 1e van de maand', false ),
	);

	/** Zoveel collega's mag een hoofdcontact per dag uitnodigen. */
	public const UITNODIGINGEN_PER_DAG = 10;

	private static function ongeldig( array $velden ): \WP_Error {
		return new \WP_Error( 'mrw_ongeldig', 'Controleer de gemarkeerde velden.', array( 'status' => 400, 'velden' => $velden ) );
	}

	private static function verboden( string $bericht = 'Dit mag je niet doen.' ): \WP_Error {
		return new \WP_Error( 'mrw_verboden', $bericht, array( 'status' => 403 ) );
	}

	/** @return array{0:object,1:string}|null klant en rol van deze gebruiker */
	private static function klant_van( \WP_User $user ): ?array {
		if ( ! Roles::is_klant( $user ) ) {
			return null;
		}
		global $wpdb;
		$rij = $wpdb->get_row( $wpdb->prepare( 'SELECT klant_id, rol FROM ' . Schema::tabel( 'klant_contacten' ) . ' WHERE user_id = %d', $user->ID ) );
		$klant = $rij ? KlantRepository::vind( (int) $rij->klant_id ) : null;
		return $klant ? array( $klant, (string) $rij->rol ) : null;
	}

	/** Wil deze gebruiker deze soort mail? Standaard ja. */
	public static function wil( int $user_id, string $soort ): bool {
		$voorkeur = get_user_meta( $user_id, 'mrw_meldingen', true );
		if ( is_array( $voorkeur ) && array_key_exists( $soort, $voorkeur ) ) {
			return (bool) $voorkeur[ $soort ];
		}
		return self::MELDINGEN[ $soort ][2] ?? true;
	}

	/** @return array<string,mixed>|null */
	public static function voor( \WP_User $user ): ?array {
		$van = self::klant_van( $user );
		if ( ! $van ) {
			return null;
		}
		list( $klant, $rol ) = $van;
		global $wpdb;
		$hoofd    = 'hoofdcontact' === $rol;
		$websites = $wpdb->get_col( $wpdb->prepare( 'SELECT domein FROM ' . Schema::tabel( 'websites' ) . " WHERE klant_id = %d AND omgeving = 'productie' ORDER BY domein", $klant->id ) );

		$personen = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT user_id, rol FROM ' . Schema::tabel( 'klant_contacten' ) . " WHERE klant_id = %d ORDER BY rol = 'hoofdcontact' DESC, user_id", $klant->id ) ) as $c ) {
			$u = get_userdata( (int) $c->user_id );
			if ( ! $u ) {
				continue;
			}
			$ingelogd   = (bool) get_user_meta( $u->ID, 'mrw_laatst_ingelogd', true );
			$personen[] = array(
				'id'          => $u->ID,
				'naam'        => is_email( $u->display_name ) ? '' : $u->display_name,
				'email'       => $u->user_email,
				'initialen'   => Overzicht::initialen( $u ),
				'jij'         => $u->ID === $user->ID,
				'rol'         => 'hoofdcontact' === $c->rol ? 'Hoofdcontact' : 'Collega',
				'uitgenodigd' => ! $ingelogd && get_user_meta( $u->ID, 'mrw_uitgenodigd_op', true ),
				'beheren'     => $hoofd && $u->ID !== $user->ID && 'hoofdcontact' !== $c->rol,
			);
		}

		$meldingen = array();
		foreach ( self::MELDINGEN as $sleutel => $m ) {
			if ( 'maand' === $sleutel && ! Maandoverzicht::kan( $klant ) ) {
				continue;
			}
			$meldingen[] = array( 'sleutel' => $sleutel, 'naam' => $m[0], 'uitleg' => $m[1], 'aan' => self::wil( $user->ID, $sleutel ) );
		}

		return array(
			'bedrijf'   => array(
				'naam'          => $klant->naam,
				'websites'      => $websites,
				'factuur_email' => (string) $klant->factuur_email,
				'kvk'           => (string) $klant->kvk,
				'btw'           => (string) $klant->btw,
			),
			'ik'        => array( 'voornaam' => $user->first_name, 'achternaam' => $user->last_name, 'email' => $user->user_email ),
			'hoofd'     => $hoofd,
			'contract'  => self::contract( $klant ),
			'personen'  => $personen,
			'meldingen' => $meldingen,
		);
	}

	/** Naam van het contract; verbruik alleen als de klant uren mag zien. */
	private static function contract( object $klant ): ?array {
		$c = Klanten::contract( (int) $klant->id );
		if ( ! $c ) {
			return null;
		}
		$uit = array( 'naam' => $c->naam, 'uren' => null );
		$tegoed = (int) round( (float) $c->uren_per_maand * 60 );
		if ( (int) $klant->uren_zichtbaar && $tegoed ) {
			$gebruikt = Timer::contract_gebruikt( (int) $klant->id );
			$rest     = $tegoed - $gebruikt;
			$volgende = ( new \DateTimeImmutable( 'first day of next month', wp_timezone() ) );
			$maanden  = array( 1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' );
			$uit['uren'] = array(
				'per_maand' => Uren::duur( $tegoed ),
				'gebruikt'  => Uren::duur( $gebruikt ) . ' / ' . Uren::duur( $tegoed ),
				'procent'   => min( 100, (int) round( $gebruikt / $tegoed * 100 ) ),
				'over'      => $rest < 0,
				'tekst'     => ( $rest >= 0 ? 'Nog ' . self::minuten_tekst( $rest ) . ' deze maand' : self::minuten_tekst( -$rest ) . ' boven je tegoed' ) . ' · vernieuwt op 1 ' . $maanden[ (int) $volgende->format( 'n' ) ],
			);
		}
		return $uit;
	}

	private static function minuten_tekst( int $minuten ): string {
		if ( $minuten < 60 ) {
			return $minuten . ' ' . ( 1 === $minuten ? 'minuut' : 'minuten' );
		}
		return Uren::duur( $minuten ) . ' uur';
	}

	/** Eigen naam (iedereen) en factuurgegevens (alleen hoofdcontact). @return true|\WP_Error */
	public static function wijzig( \WP_User $user, array $d ) {
		$van = self::klant_van( $user );
		if ( ! $van ) {
			return self::verboden();
		}
		list( $klant, $rol ) = $van;
		$fouten = array();
		$naam   = array();
		foreach ( array( 'voornaam', 'achternaam' ) as $veld ) {
			if ( array_key_exists( $veld, $d ) ) {
				$naam[ $veld ] = trim( sanitize_text_field( (string) $d[ $veld ] ) );
				if ( mb_strlen( $naam[ $veld ] ) > 60 ) {
					$fouten[ $veld ] = 'Maximaal 60 tekens.';
				}
			}
		}
		if ( isset( $naam['voornaam'] ) && '' === $naam['voornaam'] ) {
			$fouten['voornaam'] = 'Vul je voornaam in.';
		}

		$bedrijf = array();
		$velden  = array_intersect_key( $d, array_flip( array( 'factuur_email', 'kvk', 'btw' ) ) );
		if ( $velden && 'hoofdcontact' !== $rol ) {
			return self::verboden( 'Alleen het hoofdcontact kan de bedrijfsgegevens wijzigen.' );
		}
		if ( array_key_exists( 'factuur_email', $velden ) ) {
			$email = strtolower( trim( sanitize_email( (string) $velden['factuur_email'] ) ) );
			if ( '' !== trim( (string) $velden['factuur_email'] ) && ! is_email( $email ) ) {
				$fouten['factuur_email'] = 'Vul een geldig e-mailadres in.';
			}
			$bedrijf['factuur_email'] = $email;
		}
		if ( array_key_exists( 'kvk', $velden ) ) {
			$kvk = preg_replace( '/\s+/', '', (string) $velden['kvk'] );
			if ( '' !== $kvk && ! preg_match( '/^\d{8}$/', $kvk ) ) {
				$fouten['kvk'] = 'Een KvK-nummer heeft 8 cijfers.';
			}
			$bedrijf['kvk'] = $kvk;
		}
		if ( array_key_exists( 'btw', $velden ) ) {
			$btw = strtoupper( (string) preg_replace( '/[\s.]+/', '', (string) $velden['btw'] ) );
			if ( '' !== $btw && ! preg_match( '/^[A-Z]{2}[0-9A-Z]{8,12}$/', $btw ) ) {
				$fouten['btw'] = 'Vul een btw-nummer in zoals NL123456789B01.';
			}
			$bedrijf['btw'] = $btw;
		}
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}

		if ( $naam ) {
			$voor = $naam['voornaam'] ?? $user->first_name;
			$acht = $naam['achternaam'] ?? $user->last_name;
			wp_update_user( array( 'ID' => $user->ID, 'first_name' => $voor, 'last_name' => $acht, 'display_name' => trim( "$voor $acht" ) ?: $user->user_email ) );
		}
		if ( $bedrijf ) {
			global $wpdb;
			$wpdb->update( Schema::tabel( 'klanten' ), $bedrijf + array( 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => $klant->id ) );
		}
		return true;
	}

	/** @param array<string,mixed> $d sleutel => bool  @return true|\WP_Error */
	public static function meldingen( \WP_User $user, array $d ) {
		if ( ! self::klant_van( $user ) ) {
			return self::verboden();
		}
		$huidig = get_user_meta( $user->ID, 'mrw_meldingen', true );
		$huidig = is_array( $huidig ) ? $huidig : array();
		foreach ( array_keys( self::MELDINGEN ) as $sleutel ) {
			if ( array_key_exists( $sleutel, $d ) ) {
				$huidig[ $sleutel ] = (bool) $d[ $sleutel ];
			}
		}
		update_user_meta( $user->ID, 'mrw_meldingen', $huidig );
		return true;
	}

	/** Het hoofdcontact nodigt een collega uit (alleen e-mail nodig). @return array{email:string}|\WP_Error */
	public static function nodig_collega_uit( \WP_User $user, array $d ) {
		$van = self::klant_van( $user );
		if ( ! $van || 'hoofdcontact' !== $van[1] ) {
			return self::verboden( 'Alleen het hoofdcontact kan collega’s uitnodigen.' );
		}
		$sleutel = 'mrw_collegas_' . $user->ID;
		$aantal  = (int) get_transient( $sleutel );
		if ( $aantal >= self::UITNODIGINGEN_PER_DAG ) {
			return new \WP_Error( 'mrw_te_veel', 'Je hebt vandaag al veel collega’s uitgenodigd. Probeer het morgen opnieuw of neem contact met ons op.', array( 'status' => 429 ) );
		}
		$res = Klanten::contact_toevoegen( $user, $van[0], array( 'email' => $d['email'] ?? '', 'contact' => $d['naam'] ?? '' ), false );
		if ( ! is_wp_error( $res ) ) {
			set_transient( $sleutel, $aantal + 1, DAY_IN_SECONDS );
		}
		return $res;
	}

	/** Het hoofdcontact haalt een collega weg: die kan daarna niet meer inloggen. @return true|\WP_Error */
	public static function verwijder_collega( \WP_User $user, int $collega_id ) {
		$van = self::klant_van( $user );
		if ( ! $van || 'hoofdcontact' !== $van[1] ) {
			return self::verboden( 'Alleen het hoofdcontact kan collega’s weghalen.' );
		}
		global $wpdb;
		$rij = $wpdb->get_row( $wpdb->prepare( 'SELECT klant_id, rol FROM ' . Schema::tabel( 'klant_contacten' ) . ' WHERE user_id = %d', $collega_id ) );
		if ( ! $rij || (int) $rij->klant_id !== (int) $van[0]->id || $collega_id === $user->ID || 'hoofdcontact' === $rij->rol ) {
			return new \WP_Error( 'mrw_niet_gevonden', 'Deze collega staat niet (meer) in je lijst.', array( 'status' => 404 ) );
		}
		$wpdb->delete( Schema::tabel( 'klant_contacten' ), array( 'user_id' => $collega_id ) );
		$collega = get_userdata( $collega_id );
		if ( $collega ) {
			$collega->remove_role( Roles::KLANT ); // Zonder rol geen inloglink en geen toegang; tickets en berichten blijven bestaan.
			\WP_Session_Tokens::get_instance( $collega_id )->destroy_all();
		}
		return true;
	}

	/** Uitloggen op alle apparaten, ook dit. */
	public static function overal_uitloggen( \WP_User $user ): void {
		\WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
		wp_clear_auth_cookie();
	}
}
