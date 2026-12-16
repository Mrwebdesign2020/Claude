<?php
/**
 * T3 — Kaart geopend (zijpaneel) voor het team: alles, ook intern (BOUWPLAN.md §5, 1C).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\BijlageRepository;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class TeamKaart {

	/** Wat het logboek in gewone taal toont. */
	private const ACTIES = array(
		'aangemaakt'           => 'heeft het ticket ingediend',
		'labels_gewijzigd'     => 'zette de labels op %s',
		'status_gewijzigd'     => 'zette de status op %s',
		'concept_gemaakt'      => 'zette een concept voor de klant klaar',
		'concept_verstuurd'    => 'verstuurde het concept naar de klant',
		'concept_weggegooid'   => 'gooide het concept weg',
		'bericht_klant'        => 'reageerde',
		'bericht_naar_klant'   => 'stuurde een bericht naar de klant',
		'notitie_intern'       => 'schreef een interne notitie',
		'titel_gewijzigd'      => 'wijzigde de titel',
		'prioriteit_gewijzigd' => 'zette de prioriteit op %s',
		'deadline_gewijzigd'   => 'zette de deadline op %s',
		'toegewezen'           => 'wijzigde wie eraan werkt',
		'tijd_geschreven'      => 'schreef %s tijd',
		'tijd_gewijzigd'       => 'paste een tijdregel aan (%s)',
		'tijd_verwijderd'      => 'verwijderde een tijdregel (%s)',
		'ai_voorstel'          => 'stelde prioriteit %s voor',
		'prioriteit_gezet'     => 'nam de voorgestelde prioriteit %s over',
		'checklist_af'         => 'vinkte "%s" af',
		'checklist_open'       => 'zette "%s" weer open',
		'budget_melding'       => 'meldde: %s van het budget gebruikt',
		'project_gekoppeld'    => 'koppelde het ticket aan project %s',
		'ticket_gekoppeld'     => 'koppelde ticket %s aan dit project',
		'budget_gewijzigd'     => 'zette het budget op %s',
		'zichtbaar_gewijzigd'  => 'wijzigde of de klant het project ziet',
		'omgezet'              => 'zette de lead om naar project %s',
		'volgende_stap'        => 'zette de volgende stap voor de klant op "%s"',
		'lead_gewijzigd'       => 'wijzigde de leadgegevens',
	);

	public static function kaart( \WP_User $user, string $nummer ): ?object {
		if ( ! Roles::is_team( $user ) ) {
			return null;
		}
		$kaart = KaartRepository::vind_nummer_voor( $user, strtoupper( $nummer ) );
		return $kaart && in_array( $kaart->type, array( 'ticket', 'project', 'lead' ), true ) ? $kaart : null;
	}

	/** @return array<string,mixed>|null */
	public static function voor( \WP_User $user, string $nummer ): ?array {
		$kaart = self::kaart( $user, $nummer );
		if ( ! $kaart ) {
			return null;
		}
		global $wpdb;
		$kolommen = $wpdb->get_results( $wpdb->prepare( 'SELECT sleutel, naam FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE bord_id = %d ORDER BY volgorde', $kaart->bord_id ) );
		$status   = Gesprek::kolom_sleutel( $kaart );
		$klant    = $kaart->klant_id ? KlantRepository::vind( (int) $kaart->klant_id ) : null;
		$contract = $kaart->klant_id ? $wpdb->get_row(
			$wpdb->prepare( 'SELECT naam, uren_per_maand FROM ' . Schema::tabel( 'contracten' ) . ' WHERE klant_id = %d AND (eind_op IS NULL OR eind_op >= %s) ORDER BY start_op DESC LIMIT 1', $kaart->klant_id, current_time( 'Y-m-d' ) )
		) : null;
		$website  = $kaart->website_id ? (string) $wpdb->get_var( $wpdb->prepare( 'SELECT domein FROM ' . Schema::tabel( 'websites' ) . ' WHERE id = %d', $kaart->website_id ) ) : '';
		$bijlagen = array_map( array( TicketWeergave::class, 'bijlage' ), BijlageRepository::voor_kaart( $user, (int) $kaart->id ) );
		$wie      = Bord::toegewezen( array( (int) $kaart->id ) )[ (int) $kaart->id ] ?? array();

		return array(
			'nummer'     => $kaart->nummer,
			'titel'      => $kaart->titel,
			'status'     => array( 'sleutel' => $status, 'naam' => self::naam_van( $kolommen, $status ) ),
			'kolommen'   => array_map( static fn( $c ) => array( 'sleutel' => $c->sleutel, 'naam' => $c->naam ), $kolommen ),
			'prio'       => $kaart->prioriteit ? array( 'code' => $kaart->prioriteit, 'label' => Bord::PRIO[ $kaart->prioriteit ] ?? '' ) : null,
			'klant'      => $klant ? $klant->naam : '',
			'website'    => $website,
			'deadline'   => array( 'datum' => (string) $kaart->deadline, 'label' => Bord::deadline( $kaart->deadline ) ),
			'contract'   => $contract ? $contract->naam . ( (float) $contract->uren_per_maand > 0 ? ' · ' . rtrim( rtrim( number_format( (float) $contract->uren_per_maand, 2, ',', '' ), '0' ), ',' ) . ' u/mnd' : '' ) : '',
			'toegewezen' => $wie,
			'team'       => array_map( static fn( $u ) => array( 'id' => $u->ID, 'naam' => $u->display_name, 'initialen' => Overzicht::initialen( $u ) ), Tickets::teamleden() ),
			'melding'    => self::melding( $kaart ),
			'gesprek'    => self::gesprek( $user, $kaart, $bijlagen ),
			'bestanden'  => $bijlagen,
			'logboek'    => self::logboek( (int) $kaart->id, $kolommen ),
			'tijd'       => Uren::op_kaart( $user, (int) $kaart->id ),
			'totaal'     => Uren::duur( Uren::totaal_op_kaart( (int) $kaart->id ) ),
			'timer'      => ( static function () use ( $user, $kaart ) {
				$t = Timer::loopt( $user->ID );
				return $t && (int) $t->kaart_id === (int) $kaart->id ? Timer::weergave( $t ) : null;
			} )(),
			'open'       => ! $kaart->gesloten_op,
			'concepten'  => Concepten::voor_kaart( $kaart ),
			'labels'     => Labels::van_kaarten( array( (int) $kaart->id ) )[ (int) $kaart->id ] ?? array(),
			'alle_labels' => Labels::voor_bord( array( 'ticket' => 'support', 'project' => 'projecten', 'lead' => 'leads' )[ $kaart->type ] ),
			'type'       => $kaart->type,
			'bord'       => array( 'ticket' => 'support', 'project' => 'projecten', 'lead' => 'leads' )[ $kaart->type ],
			'project'    => 'project' === $kaart->type ? array(
				'budget'    => Project::budget( Project::minuten( array( (int) $kaart->id ) )[ (int) $kaart->id ] ?? 0, $kaart->uren_begroot ),
				'begroot'   => null === $kaart->uren_begroot ? '' : str_replace( '.', ',', (string) round( (float) $kaart->uren_begroot, 2 ) ),
				'checklist' => Project::checklist( (int) $kaart->id ),
				'tickets'   => Project::tickets( (int) $kaart->id ),
				'zichtbaar' => (bool) (int) $kaart->zichtbaar_voor_klant,
				'volgende_stap' => (string) ( ( (array) json_decode( (string) $kaart->velden, true ) )['volgende_stap'] ?? '' ),
			) : null,
			'lead'       => 'lead' === $kaart->type ? Leads::voor_kaart( $kaart ) + array( 'omzetten' => Leads::omzet_info( $kaart ) ) : null,
			'parent'     => 'ticket' === $kaart->type && $kaart->parent_id ? ( static function () use ( $kaart ) {
				$p = KaartRepository::vind( (int) $kaart->parent_id );
				return $p ? array( 'nummer' => $p->nummer, 'titel' => $p->titel, 'url' => Bord::url( $p->nummer ) ) : null;
			} )() : null,
			'ai'         => in_array( (string) $kaart->ai_prioriteit, Briefing::PRIOS, true ) ? array(
				'prio'        => $kaart->ai_prioriteit,
				'label'       => Bord::PRIO[ $kaart->ai_prioriteit ],
				'toelichting' => (string) $kaart->ai_toelichting,
				'op'          => $kaart->ai_beoordeeld_op ? Tijd::kort( $kaart->ai_beoordeeld_op ) : '',
				'anders'      => $kaart->ai_prioriteit !== $kaart->prioriteit,
			) : null,
		);
	}

	/** De ingevulde velden van het formulier, voor het team in één blok. @return array<int, array{label:string, waarde:string}> */
	private static function melding( object $kaart ): array {
		$velden = (array) json_decode( (string) $kaart->velden, true );
		$uit    = array( array( 'label' => 'Soort', 'waarde' => Tickets::TYPES[ $kaart->subtype ] ?? 'Ticket' ) );
		foreach ( Tickets::VELDEN[ $kaart->subtype ] ?? array() as $naam => $def ) {
			if ( empty( $velden[ $naam ] ) || 'tekstvak' === $def[2] ) {
				continue;
			}
			$waarde = (string) $velden[ $naam ];
			if ( 'last' === $naam ) {
				$waarde = Tickets::LAST[ $waarde ][0] ?? $waarde;
			} elseif ( 'keuze' === $def[2] ) {
				$waarde = Tickets::keuze_label( $naam, $waarde );
			}
			$uit[] = array( 'label' => rtrim( $def[0], '?' ), 'waarde' => $waarde );
		}
		$context = (array) ( $velden['context'] ?? array() );
		if ( ! empty( $context['browser'] ) ) {
			$uit[] = array( 'label' => 'Browser', 'waarde' => wp_trim_words( (string) $context['browser'], 12 ) . ( ! empty( $context['venster'] ) ? ' · venster ' . $context['venster'] : '' ) );
		}
		return $uit;
	}

	/**
	 * @param array<int, array<string,mixed>> $bijlagen
	 * @return array<int, array<string,mixed>>
	 */
	private static function gesprek( \WP_User $user, object $kaart, array $bijlagen ): array {
		$per = array();
		foreach ( $bijlagen as $b ) {
			$per[ (int) $b['bericht_id'] ][] = $b;
		}
		$uit = array();
		if ( '' !== trim( wp_strip_all_tags( (string) $kaart->omschrijving ) ) || ! empty( $per[0] ) ) {
			$melding = array_merge( TicketWeergave::bericht( $user, (int) $kaart->aangemaakt_door, (string) $kaart->aangemaakt_op, (string) $kaart->omschrijving, $per[0] ?? array(), 'melding' ), array( 'intern' => false, 'dag_uur' => Tijd::dag_uur( (string) $kaart->aangemaakt_op ) ) );
			if ( ! (int) $kaart->aangemaakt_door && 'lead' === $kaart->type ) {
				// Binnengekomen via het scanformulier: geen persoon als afzender.
				$melding = array_merge( $melding, array( 'naam' => 'Scanformulier', 'volledig' => 'Scanformulier', 'initialen' => 'SF', 'team' => true ) );
			}
			$uit[] = $melding;
		}
		foreach ( BerichtRepository::voor_kaart( $user, (int) $kaart->id ) as $b ) {
			$uit[] = array_merge(
				TicketWeergave::bericht( $user, (int) $b->user_id, (string) $b->aangemaakt_op, (string) $b->inhoud, $per[ (int) $b->id ] ?? array(), 'b' . $b->id ),
				array( 'intern' => 'klant' !== $b->zichtbaarheid, 'dag_uur' => Tijd::dag_uur( (string) $b->aangemaakt_op ), 'via' => (string) ( $b->bron ?? '' ) )
			);
		}
		return $uit;
	}

	/** @param object[] $kolommen @return array<int, array{wie:string, wat:string, wanneer:string}> */
	private static function logboek( int $kaart_id, array $kolommen ): array {
		global $wpdb;
		return self::lees_log( $wpdb->get_results( $wpdb->prepare( 'SELECT user_id, actie, data, aangemaakt_op FROM ' . Schema::tabel( 'activiteit' ) . ' WHERE kaart_id = %d ORDER BY aangemaakt_op DESC, id DESC LIMIT 100', $kaart_id ) ), $kolommen );
	}

	/**
	 * Logregels leesbaar maken (ook voor het klantdossier).
	 *
	 * @param object[] $rijen user_id, actie, data, aangemaakt_op
	 * @param object[] $kolommen
	 * @return array<int, array{wie:string, wat:string, wanneer:string}>
	 */
	public static function lees_log( array $rijen, array $kolommen ): array {
		$uit   = array();
		foreach ( $rijen as $r ) {
			$data  = (array) json_decode( (string) $r->data, true );
			$tekst = self::ACTIES[ $r->actie ] ?? $r->actie;
			if ( 'aangemaakt' === $r->actie && 'team' === ( $data['door'] ?? '' ) ) {
				$tekst = empty( $data['namens_klant'] ) ? 'maakte de kaart aan' : 'maakte het ticket aan namens de klant';
			} elseif ( 'aangemaakt' === $r->actie && 'lead' === ( $data['door'] ?? '' ) ) {
				$tekst = 'maakte het project aan vanuit lead ' . ( $data['lead'] ?? '' );
			} elseif ( 'aangemaakt' === $r->actie && 'scan' === ( $data['door'] ?? '' ) ) {
				$tekst = 'kwam binnen via het scanformulier';
			}
			$arg   = match ( $r->actie ) {
				'status_gewijzigd'     => self::naam_van( $kolommen, (string) ( $data['naar'] ?? '' ) ),
				'prioriteit_gewijzigd' => (string) ( $data['naar'] ?: 'geen' ),
				'deadline_gewijzigd'   => $data['naar'] ? Tijd::datum( (string) $data['naar'] ) : 'geen',
				'tijd_geschreven', 'tijd_gewijzigd', 'tijd_verwijderd' => Uren::duur( (int) ( $data['minuten'] ?? 0 ) ),
				'ai_voorstel'          => (string) ( $data['voorstel'] ?? '' ),
				'prioriteit_gezet'     => (string) ( $data['naar'] ?? '' ),
				'checklist_af', 'checklist_open' => (string) ( $data['tekst'] ?? '' ),
				'budget_melding'       => ( (int) ( $data['drempel'] ?? 0 ) ) . '%',
				'project_gekoppeld'    => (string) ( $data['project'] ?? '' ) ?: '(los)',
				'ticket_gekoppeld'     => (string) ( $data['ticket'] ?? '' ),
				'budget_gewijzigd'     => null === ( $data['naar'] ?? null ) ? 'geen' : str_replace( '.', ',', (string) $data['naar'] ) . ' u',
				'omgezet'              => (string) ( $data['project'] ?? '' ),
				'volgende_stap'        => (string) ( $data['naar'] ?? '' ),
				'labels_gewijzigd'     => $data['labels'] ?? array() ? implode( ', ', (array) $data['labels'] ) : 'geen',
				default                => '',
			};
			$u     = $r->user_id ? get_userdata( (int) $r->user_id ) : null;
			$uit[] = array(
				'wie'     => $u ? $u->display_name : 'Systeem',
				'wat'     => sprintf( $tekst, $arg ) . ( ! empty( $data['via'] ) ? ' (via ' . $data['via'] . ')' : '' ),
				'wanneer' => Tijd::dag_uur( (string) $r->aangemaakt_op ),
			);
		}
		return $uit;
	}

	/**
	 * Titel, prioriteit, deadline en toegewezen aanpassen. Alleen meegegeven velden veranderen.
	 *
	 * @param array<string,mixed> $data
	 * @return true|\WP_Error
	 */
	public static function wijzig( \WP_User $user, object $kaart, array $data ) {
		if ( ! Rechten::mag_kaart_bewerken( $user, $kaart ) ) {
			return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
		}
		global $wpdb;
		$update = array();
		$log    = array();
		$fouten = array();

		if ( array_key_exists( 'titel', $data ) ) {
			$titel = trim( sanitize_text_field( (string) $data['titel'] ) );
			if ( '' === $titel || mb_strlen( $titel ) > 200 ) {
				$fouten['titel'] = 'Geef een titel van maximaal 200 tekens.';
			} elseif ( $titel !== $kaart->titel ) {
				$update['titel'] = $titel;
				$log[]           = array( 'titel_gewijzigd', array( 'van' => $kaart->titel, 'naar' => $titel ) );
			}
		}
		if ( array_key_exists( 'prioriteit', $data ) ) {
			$prio = strtoupper( (string) $data['prioriteit'] );
			if ( '' !== $prio && ! isset( Bord::PRIO[ $prio ] ) ) {
				$fouten['prioriteit'] = 'Kies P1, P2, P3 of P4.';
			} elseif ( ( $prio ?: null ) !== $kaart->prioriteit ) {
				$update['prioriteit'] = $prio ?: null;
				$log[]                = array( 'prioriteit_gewijzigd', array( 'van' => $kaart->prioriteit, 'naar' => $prio ) );
			}
		}
		if ( array_key_exists( 'deadline', $data ) ) {
			$datum = (string) $data['deadline'];
			$ok    = '' === $datum || ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $datum ) && checkdate( (int) substr( $datum, 5, 2 ), (int) substr( $datum, 8, 2 ), (int) substr( $datum, 0, 4 ) ) );
			if ( ! $ok ) {
				$fouten['deadline'] = 'Geen geldige datum.';
			} elseif ( ( $datum ?: null ) !== $kaart->deadline ) {
				$update['deadline'] = $datum ?: null;
				$log[]              = array( 'deadline_gewijzigd', array( 'van' => $kaart->deadline, 'naar' => $datum ) );
			}
		}
		if ( array_key_exists( 'uren_begroot', $data ) && 'project' === $kaart->type ) {
			$uren = Project::lees_uren( $data['uren_begroot'] );
			if ( false === $uren ) {
				$fouten['uren_begroot'] = 'Schrijf het budget in uren, bijvoorbeeld 24 of 24:30.';
			} elseif ( (float) $uren !== (float) $kaart->uren_begroot || ( null === $uren ) !== ( null === $kaart->uren_begroot ) ) {
				$update['uren_begroot'] = $uren;
				$log[]                  = array( 'budget_gewijzigd', array( 'van' => $kaart->uren_begroot, 'naar' => $uren ) );
			}
		}
		if ( array_key_exists( 'volgende_stap', $data ) && 'project' === $kaart->type ) {
			$stap   = trim( sanitize_text_field( (string) $data['volgende_stap'] ) );
			$velden = (array) json_decode( (string) $kaart->velden, true );
			if ( mb_strlen( $stap ) > 200 ) {
				$fouten['volgende_stap'] = 'Houd de volgende stap korter dan 200 tekens.';
			} elseif ( $stap !== (string) ( $velden['volgende_stap'] ?? '' ) ) {
				$velden['volgende_stap'] = $stap;
				$update['velden']        = wp_json_encode( $velden );
				$log[]                   = array( 'volgende_stap', array( 'naar' => $stap ) );
			}
		}
		if ( array_key_exists( 'zichtbaar_voor_klant', $data ) && 'project' === $kaart->type ) {
			$aan = (bool) $data['zichtbaar_voor_klant'];
			if ( $aan !== (bool) (int) $kaart->zichtbaar_voor_klant ) {
				$update['zichtbaar_voor_klant'] = $aan ? 1 : 0;
				$log[]                          = array( 'zichtbaar_gewijzigd', array( 'naar' => $aan ) );
			}
		}
		$nieuw_team = null;
		if ( array_key_exists( 'toegewezen', $data ) ) {
			$team_ids   = array_map( static fn( $u ) => $u->ID, Tickets::teamleden() );
			$nieuw_team = array_values( array_unique( array_map( 'intval', (array) $data['toegewezen'] ) ) );
			if ( array_diff( $nieuw_team, $team_ids ) ) {
				$fouten['toegewezen'] = 'Alleen teamleden kunnen eraan werken.';
			}
		}
		if ( $fouten ) {
			return new \WP_Error( 'mrw_ongeldig', 'Controleer de gemarkeerde velden.', array( 'status' => 400, 'velden' => $fouten ) );
		}

		if ( null !== $nieuw_team ) {
			$t     = Schema::tabel( 'kaart_toewijzingen' );
			$nu    = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $t WHERE kaart_id = %d", $kaart->id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			sort( $nu );
			$gesorteerd = $nieuw_team;
			sort( $gesorteerd );
			if ( $nu !== $gesorteerd ) {
				$wpdb->delete( $t, array( 'kaart_id' => (int) $kaart->id ) );
				foreach ( $nieuw_team as $id ) {
					$wpdb->insert( $t, array( 'kaart_id' => (int) $kaart->id, 'user_id' => $id ) );
				}
				$log[] = array( 'toegewezen', array( 'van' => $nu, 'naar' => $gesorteerd ) );
			}
		}
		if ( $update ) {
			$update['gewijzigd_op'] = current_time( 'mysql', true );
			$wpdb->update( Schema::tabel( 'kaarten' ), $update, array( 'id' => (int) $kaart->id ) );
		}
		foreach ( $log as $regel ) {
			Tickets::log( (int) $kaart->id, $user->ID, $regel[0], $regel[1] );
		}
		if ( array_key_exists( 'uren_begroot', $update ) ) {
			// Nieuw budget: meldingen opnieuw toestaan onder de nieuwe grens, dan direct controleren.
			$velden = (array) json_decode( (string) KaartRepository::vind( (int) $kaart->id )->velden, true );
			unset( $velden['budget_gemeld'] );
			$wpdb->update( Schema::tabel( 'kaarten' ), array( 'velden' => wp_json_encode( $velden ) ), array( 'id' => (int) $kaart->id ) );
			Project::controleer_budget( (int) $kaart->id );
		}
		return true;
	}

	/** @param object[] $kolommen */
	private static function naam_van( array $kolommen, string $sleutel ): string {
		foreach ( $kolommen as $c ) {
			if ( $c->sleutel === $sleutel ) {
				return (string) $c->naam;
			}
		}
		return $sleutel;
	}
}
