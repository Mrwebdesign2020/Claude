<?php
/**
 * Voorbeelddata die exact het Figma-ontwerp nabootst (BOUWPLAN.md §1).
 * Supportbord: 10 open kaarten; chips Alles 10 · Mijn kaarten 2 (Daan) · P1+P2 5.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Cli;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class Seeder {

	public const WACHTWOORD_TEAM = 'lokaal-dev-123'; // Alleen lokaal/staging.

	/** @return array{klanten:int, gebruikers:int, kaarten:int} */
	public function ontwerp(): array {
		$team = array(
			'dv' => $this->gebruiker( 'daan', 'Daan', 'Verhoef', Roles::BEHEERDER ),
			'sb' => $this->gebruiker( 'sanne', 'Sanne', 'Bakker', Roles::MEDEWERKER ),
			'tk' => $this->gebruiker( 'tim', 'Tim', 'Kok', Roles::MEDEWERKER ),
		);

		$klanten = array(
			'jansen' => array( 'Bakkerij Jansen', 'bakkerijjansen.nl', 'Marieke', 'Jansen', 'Onderhoud Plus', 4, 1 ),
			'vandijk' => array( 'Van Dijk Installatie', 'vandijkinstallatie.nl', 'Erik', 'van Dijk', 'Onderhoud Plus', 4, 1 ),
			'noor' => array( 'Kapsalon Noor', 'kapsalonnoor.nl', 'Noor', 'El Amrani', 'Onderhoud Basis', 2, 0 ),
			'fysio' => array( 'Fysio Oost', 'fysio-oost.nl', 'Lotte', 'Smeets', 'Onderhoud Basis', 2, 0 ),
			'smit' => array( 'Advocatenkantoor Smit', 'smitadvocaten.nl', 'Jeroen', 'Smit', 'Onderhoud Plus', 4, 1 ),
		);
		$k = array();
		global $wpdb;
		foreach ( $klanten as $sleutel => $d ) {
			$id = KlantRepository::maak( array( 'naam' => $d[0], 'factuur_email' => 'administratie@' . $d[1] ) );
			$wpdb->insert( Schema::tabel( 'websites' ), array( 'klant_id' => $id, 'domein' => $d[1], 'omgeving' => 'productie', 'hosting' => 'EU-hosting' ) );
			$wpdb->insert(
				Schema::tabel( 'contracten' ),
				array( 'klant_id' => $id, 'naam' => $d[4], 'uren_per_maand' => $d[5], 'prioriteitsgewicht' => $d[6], 'start_op' => '2026-01-01' )
			);
			$contact = $this->gebruiker( $sleutel, $d[2], $d[3], Roles::KLANT, $sleutel . '@klant.example.test' );
			KlantRepository::koppel_contact( $id, $contact, 'hoofdcontact' );
			$k[ $sleutel ] = array( 'id' => $id, 'website' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'websites' ) . ' WHERE klant_id = %d', $id ) ), 'contact' => $contact );
		}

		$kolom = $this->kolommen();
		$vandaag = current_time( 'Y-m-d' );
		$dag     = static fn( int $n ) => gmdate( 'Y-m-d', strtotime( "$vandaag +$n day" ) );
		$zaterdag = gmdate( 'Y-m-d 09:12:00', strtotime( "$vandaag last saturday" ) );

		// [nummer, kolom, prio, titel, klant, subtype, deadline, toegewezen, minuten (of 'loopt'), aangemaakt]
		$tickets = array(
			array( 1051, 'nieuw', 'P2', 'Mobiel menu klapt niet open', 'noor', 'storing', null, array(), 0, null ),
			array( 1050, 'nieuw', 'P4', 'Kleur knop ‘Afspraak maken’ aanpassen', 'fysio', 'wijziging', null, array(), 0, null ),
			array( 1052, 'nieuw', 'P1', 'Contactformulier stuurt niets meer door', 'vandijk', 'storing', $dag( 0 ), array(), 0, null ),
			array( 1046, 'ingepland', 'P2', 'Contactformulier mailt naar oud adres', 'smit', 'storing', $dag( 1 ), array( 'sb' ), 15, null ),
			array( 1044, 'ingepland', 'P3', 'Openingstijden feestdagen op de site', 'jansen', 'wijziging', $dag( 3 ), array( 'dv' ), 0, $zaterdag ),
			array( 1043, 'ingepland', 'P3', 'Nieuwe foto’s kerstassortiment', 'jansen', 'wijziging', null, array( 'sb' ), 30, $zaterdag ),
			array( 1042, 'bezig', 'P1', 'Bestellingen komen niet binnen', 'jansen', 'storing', $dag( 0 ), array( 'dv' ), 'loopt', $zaterdag ),
			array( 1040, 'bezig', 'P2', 'SSL-waarschuwing op subdomein', 'vandijk', 'storing', null, array( 'tk' ), 65, null ),
			array( 1036, 'wacht_op_klant', 'P3', 'Teksten nieuwe dienstenpagina aanleveren', 'smit', 'verzoek', null, array( 'sb' ), 130, null ),
			array( 1031, 'wacht_op_klant', 'P4', 'Logo in hogere resolutie', 'fysio', 'vraag', null, array( 'tk' ), 20, null ),
		);

		$support = $this->bord_id( 'support' );
		$aantal  = 0;
		foreach ( $tickets as $i => $t ) {
			$aangemaakt = $t[9] ?? gmdate( 'Y-m-d H:i:s', strtotime( '-' . ( 12 - $i ) . ' hours' ) );
			$kaart_id   = KaartRepository::maak(
				array(
					'nummer'               => 'T-' . $t[0],
					'type'                 => 'ticket',
					'bord_id'              => $support,
					'kolom_id'             => $kolom['support'][ $t[1] ],
					'volgorde'             => ( $i + 1 ) * 1024,
					'klant_id'             => $k[ $t[4] ]['id'],
					'website_id'           => $k[ $t[4] ]['website'],
					'titel'                => $t[3],
					'subtype'              => $t[5],
					'prioriteit'           => $t[2],
					'deadline'             => $t[6],
					'velden'               => 1042 === $t[0] ? array( 'pagina' => '/afrekenen', 'wat_gebeurt' => 'Klanten krijgen geen bevestiging.', 'verwacht' => 'Een bevestigingsmail.', 'last' => 'alles_stil', 'sinds' => 'Zaterdag 12 december', 'apparaat' => 'alle' ) : array( 'bron' => 'seed' ),
					'omschrijving'         => 1042 === $t[0] ? '<p>Sinds vanochtend krijgen klanten geen bevestiging meer en wij zien de bestellingen niet binnenkomen. Wel bij de betaalprovider. Screenshot hierbij.</p>' : null,
					'aangemaakt_door'      => $k[ $t[4] ]['contact'],
					'aangemaakt_op'        => $aangemaakt,
					'gewijzigd_op'         => $aangemaakt,
					'wacht_op_klant_sinds' => 'wacht_op_klant' === $t[1] ? gmdate( 'Y-m-d H:i:s', strtotime( 1031 === $t[0] ? '-14 days' : '-3 days' ) ) : null,
				)
			);
			// Statusgeschiedenis voor de stappen op K5 (ontvangen → ingepland → bezig/wacht).
			$route = array( 'nieuw' => array(), 'ingepland' => array( 'ingepland' ), 'bezig' => array( 'ingepland', 'bezig' ), 'wacht_op_klant' => array( 'ingepland', 'bezig', 'wacht_op_klant' ) )[ $t[1] ];
			$moment = strtotime( $aangemaakt . ' UTC' );
			$van    = 'nieuw';
			foreach ( $route as $n => $naar ) {
				$moment = 1042 === $t[0] ? strtotime( current_time( 'Y-m-d' ) . ( 0 === $n ? ' 08:30' : ' 08:55' ) . ' ' . wp_timezone_string() ) : $moment + HOUR_IN_SECONDS;
				$wpdb->insert(
					Schema::tabel( 'activiteit' ),
					array( 'kaart_id' => $kaart_id, 'user_id' => $team['dv'], 'actie' => 'status_gewijzigd', 'data' => wp_json_encode( array( 'van' => $van, 'naar' => $naar ) ), 'aangemaakt_op' => gmdate( 'Y-m-d H:i:s', $moment ) )
				);
				$van = $naar;
			}
			foreach ( $t[7] as $wie ) {
				$wpdb->insert( Schema::tabel( 'kaart_toewijzingen' ), array( 'kaart_id' => $kaart_id, 'user_id' => $team[ $wie ] ) );
			}
			$eigenaar = $t[7] ? $team[ $t[7][0] ] : $team['dv'];
			if ( 'loopt' === $t[8] ) {
				$wpdb->insert(
					Schema::tabel( 'tijdregels' ),
					array( 'kaart_id' => $kaart_id, 'user_id' => $eigenaar, 'loopt_user_id' => $eigenaar, 'start_op' => gmdate( 'Y-m-d H:i:s', time() - 42 * 60 - 10 ), 'bron' => 'timer' )
				);
			} elseif ( $t[8] > 0 ) {
				$start = time() - DAY_IN_SECONDS;
				$wpdb->insert(
					Schema::tabel( 'tijdregels' ),
					array(
						'kaart_id' => $kaart_id, 'user_id' => $eigenaar, 'start_op' => gmdate( 'Y-m-d H:i:s', $start ),
						'eind_op' => gmdate( 'Y-m-d H:i:s', $start + $t[8] * 60 ), 'minuten' => $t[8], 'omschrijving' => 'Uitzoeken en eerste aanpassing', 'bron' => 'timer',
					)
				);
			}
			++$aantal;
		}

		// Gesprek op T-1042: één bericht van de klant, één intern, één naar de klant.
		$t1042 = (int) $wpdb->get_var( "SELECT id FROM " . Schema::tabel( 'kaarten' ) . " WHERE nummer = 'T-1042'" );
		BerichtRepository::maak( $t1042, $k['jansen']['contact'], '<p>Sinds zaterdag krijgen we geen orderbevestigingen meer. In Mollie zien we de betalingen wel binnenkomen.</p>', 'klant' );
		BerichtRepository::maak( $t1042, $team['dv'], '<p>Mail-log checken, vermoedelijk SMTP na de hostingverhuizing.</p>', 'intern' );
		BerichtRepository::maak( $t1042, $team['dv'], '<p>Dank voor de melding, we zijn ermee bezig. Bestellingen gaan niet verloren.</p>', 'klant' );

		// Project en lead uit de briefing (P-0087, L-0311).
		KaartRepository::maak(
			array(
				'nummer' => 'P-0087', 'type' => 'project', 'bord_id' => $this->bord_id( 'projecten' ), 'kolom_id' => $kolom['projecten']['bouw'],
				'klant_id' => $k['noor']['id'], 'titel' => 'Nieuwe website Kapsalon Noor', 'uren_begroot' => 40, 'deadline' => $dag( 4 ), 'zichtbaar_voor_klant' => 1,
			)
		);
		KaartRepository::maak(
			array(
				'nummer' => 'L-0311', 'type' => 'lead', 'bord_id' => $this->bord_id( 'leads' ), 'kolom_id' => $kolom['leads']['offerte_verstuurd'],
				'titel' => 'Garage De Wit — gratis scan', 'velden' => array( 'url' => 'garagedewit.example', 'bron' => 'scanformulier' ),
				'aangemaakt_op' => gmdate( 'Y-m-d H:i:s', strtotime( '-9 days' ) ),
			)
		);
		$aantal += 2;

		return array( 'klanten' => count( $klanten ), 'gebruikers' => count( $team ) + count( $klanten ), 'kaarten' => $aantal );
	}

	private function gebruiker( string $login, string $voornaam, string $achternaam, string $rol, ?string $email = null ): int {
		$bestaand = get_user_by( 'login', $login );
		if ( $bestaand ) {
			return $bestaand->ID;
		}
		return (int) wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email ?? $login . '@team.example.test',
				'user_pass'    => Roles::KLANT === $rol ? wp_generate_password( 32 ) : self::WACHTWOORD_TEAM,
				'first_name'   => $voornaam,
				'last_name'    => $achternaam,
				'display_name' => "$voornaam $achternaam",
				'role'         => $rol,
			)
		);
	}

	/** @return array<string, array<string,int>> bord => kolomsleutel => id */
	private function kolommen(): array {
		global $wpdb;
		$rijen = $wpdb->get_results( 'SELECT b.sleutel AS bord, k.sleutel, k.id FROM ' . Schema::tabel( 'kolommen' ) . ' k JOIN ' . Schema::tabel( 'borden' ) . ' b ON b.id = k.bord_id' );
		$uit   = array();
		foreach ( $rijen as $r ) {
			$uit[ $r->bord ][ $r->sleutel ] = (int) $r->id;
		}
		return $uit;
	}

	private function bord_id( string $sleutel ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'borden' ) . ' WHERE sleutel = %s', $sleutel ) );
	}
}
