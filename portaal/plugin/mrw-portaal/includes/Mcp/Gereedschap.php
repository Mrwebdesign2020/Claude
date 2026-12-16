<?php
/**
 * De gereedschappen van de Claude-koppeling (0.22.0). Alleen lezen.
 *
 * Elk gereedschap geeft MCP-inhoud terug: tekst (Markdown) en, bij afbeeldingen, het beeld zelf.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Mcp;

use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\BijlageRepository;
use MrwPortaal\Services\Bestanden;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Project;
use MrwPortaal\Services\TeamKaart;
use MrwPortaal\Services\Tickets;
use MrwPortaal\Services\Tijd;
use MrwPortaal\Services\Uren;

defined( 'ABSPATH' ) || exit;

final class Gereedschap {

	/** Afbeeldingen groter dan dit (langste zijde) worden verkleind voordat ze naar Claude gaan. */
	public const MAX_PIXELS = 1568;

	/** Grootste afbeelding die zonder verkleinen meegaat. */
	public const MAX_BEELD_BYTES = 3 * 1024 * 1024;

	/** Tekstbestanden tot deze grootte komen als tekst mee. */
	public const MAX_TEKST_BYTES = 200 * 1024;

	/** Hoe lang een downloadlink geldig is. */
	public const LINK_SECONDEN = 15 * MINUTE_IN_SECONDS;

	public const MAX_LIMIET = 100;

	/** @return array<int, array<string,mixed>> De definities voor tools/list; met schrijven ook de schrijfgereedschappen. */
	public static function lijst( bool $schrijven = false ): array {
		return $schrijven ? array_merge( self::lezen(), Schrijven::lijst() ) : self::lezen();
	}

	/** @return array<int, array<string,mixed>> */
	private static function lezen(): array {
		$lezen = array( 'readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false );
		return array(
			array(
				'name'        => 'projecten',
				'title'       => 'Projecten',
				'description' => 'Projecten in het portaal met klant, fase, budget en het aantal open tickets. Standaard alleen lopende projecten.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'zoek'         => array( 'type' => 'string', 'description' => 'Zoek in nummer, titel of klantnaam.' ),
						'klant'        => array( 'type' => 'string', 'description' => 'Klantnaam (of een deel ervan).' ),
						'ook_afgerond' => array( 'type' => 'boolean', 'description' => 'Ook opgeleverde en gesloten projecten tonen.' ),
					),
				),
				'annotations' => $lezen + array( 'title' => 'Projecten' ),
			),
			array(
				'name'        => 'tickets',
				'title'       => 'Tickets zoeken',
				'description' => 'Tickets zoeken, bijvoorbeeld alle open tickets van één project of klant. Standaard alleen open tickets, belangrijkste eerst. Gebruik daarna "ticket" voor de details.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'project'    => array( 'type' => 'string', 'description' => 'Projectnummer, bijvoorbeeld P-1004: alleen tickets die aan dit project gekoppeld zijn.' ),
						'klant'      => array( 'type' => 'string', 'description' => 'Klantnaam (of een deel ervan).' ),
						'website'    => array( 'type' => 'string', 'description' => 'Domein (of een deel ervan), bijvoorbeeld bakkerijjansen.nl.' ),
						'status'     => array( 'type' => 'string', 'enum' => array( 'open', 'afgerond', 'alles' ), 'description' => 'Standaard open.' ),
						'kolom'      => array( 'type' => 'string', 'description' => 'Kolom op het supportbord, bijvoorbeeld nieuw, ingepland, bezig, wacht_op_klant.' ),
						'prioriteit' => array( 'type' => 'string', 'enum' => array( 'P1', 'P2', 'P3', 'P4' ) ),
						'toegewezen' => array( 'type' => 'string', 'description' => '"ik" voor je eigen tickets, of (een deel van) de naam van een collega.' ),
						'zoek'       => array( 'type' => 'string', 'description' => 'Zoek in nummer, titel en omschrijving.' ),
						'limiet'     => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIET, 'description' => 'Standaard 25.' ),
					),
				),
				'annotations' => $lezen + array( 'title' => 'Tickets zoeken' ),
			),
			array(
				'name'        => 'ticket',
				'title'       => 'Ticket lezen',
				'description' => 'Alles van één ticket of project: melding, gesprek met klant en interne notities, bijlagen (met id), uren, logboek. Bij een project ook de checklist en de gekoppelde tickets.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'nummer' => array( 'type' => 'string', 'description' => 'Bijvoorbeeld T-1042 of P-1004.' ),
					),
					'required'   => array( 'nummer' ),
				),
				'annotations' => $lezen + array( 'title' => 'Ticket lezen' ),
			),
			array(
				'name'        => 'bijlage',
				'title'       => 'Bijlage bekijken',
				'description' => 'Eén bijlage van een ticket. Screenshots en foto\'s komen als afbeelding mee, tekstbestanden als tekst. Voor PDF, Word, Excel en video krijg je een downloadlink die ' . ( self::LINK_SECONDEN / 60 ) . ' minuten werkt (download met curl en open het bestand daarna).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'id' => array( 'type' => 'integer', 'description' => 'Het id uit de lijst met bijlagen van "ticket".' ),
					),
					'required'   => array( 'id' ),
				),
				'annotations' => $lezen + array( 'title' => 'Bijlage bekijken' ),
			),
		);
	}

	/**
	 * Voert een gereedschap uit.
	 *
	 * @param array<string,mixed> $args
	 * @return array{content: array<int, array<string,mixed>>, isError?: bool}
	 */
	public static function voer_uit( \WP_User $user, string $naam, array $args ): array {
		switch ( $naam ) {
			case 'projecten':
				return self::tekst( self::projecten( $args ) );
			case 'tickets':
				return self::tekst( self::tickets( $user, $args ) );
			case 'ticket':
				$t = self::ticket( $user, (string) ( $args['nummer'] ?? '' ) );
				return null === $t ? self::fout( 'Geen ticket of project gevonden met nummer "' . sanitize_text_field( (string) ( $args['nummer'] ?? '' ) ) . '".' ) : self::tekst( $t );
			case 'bijlage':
				return self::bijlage( $user, (int) ( $args['id'] ?? 0 ) );
		}
		if ( in_array( $naam, Schrijven::namen(), true ) ) {
			return Schrijven::voer_uit( $user, $naam, $args );
		}
		return self::fout( 'Onbekend gereedschap: ' . sanitize_key( $naam ) );
	}

	/** @return array{content: array<int, array<string,mixed>>} */
	private static function tekst( string $tekst ): array {
		return array( 'content' => array( array( 'type' => 'text', 'text' => $tekst ) ) );
	}

	/** @return array{content: array<int, array<string,mixed>>, isError: bool} */
	private static function fout( string $tekst ): array {
		return array( 'content' => array( array( 'type' => 'text', 'text' => $tekst ) ), 'isError' => true );
	}

	private static function like( string $s ): string {
		global $wpdb;
		return '%' . $wpdb->esc_like( trim( $s ) ) . '%';
	}

	/* ------------------------------------------------------------------ Projecten */

	/** @param array<string,mixed> $a */
	public static function projecten( array $a ): string {
		global $wpdb;
		$k     = Schema::tabel( 'kaarten' );
		$where = array( "k.type = 'project'" );
		if ( empty( $a['ook_afgerond'] ) ) {
			$where[] = 'k.gesloten_op IS NULL AND kol.is_eindstatus = 0';
		}
		if ( '' !== trim( (string) ( $a['zoek'] ?? '' ) ) ) {
			$l       = self::like( (string) $a['zoek'] );
			$where[] = $wpdb->prepare( '(k.nummer LIKE %s OR k.titel LIKE %s OR kl.naam LIKE %s)', $l, $l, $l );
		}
		if ( '' !== trim( (string) ( $a['klant'] ?? '' ) ) ) {
			$where[] = $wpdb->prepare( 'kl.naam LIKE %s', self::like( (string) $a['klant'] ) );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL -- delen zijn hierboven voorbereid.
		$rijen = $wpdb->get_results(
			"SELECT k.id, k.nummer, k.titel, k.deadline, k.uren_begroot, k.gesloten_op, kol.naam AS fase, kol.is_eindstatus, kl.naam AS klant, w.domein,
				(SELECT COUNT(*) FROM $k t JOIN " . Schema::tabel( 'kolommen' ) . " tk ON tk.id = t.kolom_id WHERE t.parent_id = k.id AND t.gesloten_op IS NULL AND tk.is_eindstatus = 0) AS open_tickets,
				(SELECT COUNT(*) FROM $k t WHERE t.parent_id = k.id) AS alle_tickets
			FROM $k k JOIN " . Schema::tabel( 'kolommen' ) . ' kol ON kol.id = k.kolom_id
			LEFT JOIN ' . Schema::tabel( 'klanten' ) . ' kl ON kl.id = k.klant_id
			LEFT JOIN ' . Schema::tabel( 'websites' ) . ' w ON w.id = k.website_id
			WHERE ' . implode( ' AND ', $where ) . ' ORDER BY k.gesloten_op IS NOT NULL, k.deadline IS NULL, k.deadline, k.id DESC LIMIT 200'
		);
		if ( ! $rijen ) {
			return 'Geen projecten gevonden.';
		}
		$minuten = Project::minuten( array_map( static fn( $r ) => (int) $r->id, $rijen ) );
		$regels  = array( '# Projecten (' . count( $rijen ) . ')', '' );
		foreach ( $rijen as $r ) {
			$budget   = Project::budget( $minuten[ (int) $r->id ] ?? 0, $r->uren_begroot );
			$delen    = array(
				'klant: ' . ( $r->klant ?: 'Mr. Webdesign' ) . ( $r->domein ? ' (' . $r->domein . ')' : '' ),
				'fase: ' . $r->fase,
				'tickets: ' . (int) $r->open_tickets . ' open van ' . (int) $r->alle_tickets,
				'uren: ' . $budget['label'] . ( null !== $budget['procent'] ? ' (' . $budget['procent'] . '%)' : '' ),
			);
			if ( $r->deadline ) {
				$delen[] = 'deadline: ' . $r->deadline;
			}
			$regels[] = '- **' . $r->nummer . '** ' . $r->titel . ' — ' . implode( ' · ', $delen );
		}
		$regels[] = '';
		$regels[] = 'Tickets van een project: gebruik "tickets" met project = het nummer.';
		return implode( "\n", $regels );
	}

	/* ------------------------------------------------------------------ Tickets */

	/** @param array<string,mixed> $a */
	public static function tickets( \WP_User $user, array $a ): string {
		global $wpdb;
		$k      = Schema::tabel( 'kaarten' );
		$where  = array( "k.type = 'ticket'" );
		$status = in_array( $a['status'] ?? 'open', array( 'open', 'afgerond', 'alles' ), true ) ? ( $a['status'] ?? 'open' ) : 'open';
		if ( 'open' === $status ) {
			$where[] = 'k.gesloten_op IS NULL AND kol.is_eindstatus = 0';
		} elseif ( 'afgerond' === $status ) {
			$where[] = '(k.gesloten_op IS NOT NULL OR kol.is_eindstatus = 1)';
		}
		$kop = array();
		if ( '' !== trim( (string) ( $a['project'] ?? '' ) ) ) {
			$nummer  = strtoupper( trim( (string) $a['project'] ) );
			$project = $wpdb->get_row( $wpdb->prepare( "SELECT id, nummer, titel FROM $k WHERE nummer = %s AND type = 'project'", $nummer ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			if ( ! $project ) {
				return 'Geen project gevonden met nummer "' . sanitize_text_field( $nummer ) . '". Gebruik "projecten" om de nummers te zien.';
			}
			$where[] = $wpdb->prepare( 'k.parent_id = %d', $project->id );
			$kop[]   = 'project ' . $project->nummer . ' (' . $project->titel . ')';
		}
		if ( '' !== trim( (string) ( $a['klant'] ?? '' ) ) ) {
			$where[] = $wpdb->prepare( 'kl.naam LIKE %s', self::like( (string) $a['klant'] ) );
			$kop[]   = 'klant "' . sanitize_text_field( (string) $a['klant'] ) . '"';
		}
		if ( '' !== trim( (string) ( $a['website'] ?? '' ) ) ) {
			$where[] = $wpdb->prepare( 'w.domein LIKE %s', self::like( (string) $a['website'] ) );
			$kop[]   = 'website "' . sanitize_text_field( (string) $a['website'] ) . '"';
		}
		if ( '' !== trim( (string) ( $a['kolom'] ?? '' ) ) ) {
			$where[] = $wpdb->prepare( 'kol.sleutel = %s', sanitize_key( (string) $a['kolom'] ) );
		}
		if ( isset( Bord::PRIO[ (string) ( $a['prioriteit'] ?? '' ) ] ) ) {
			$where[] = $wpdb->prepare( 'k.prioriteit = %s', (string) $a['prioriteit'] );
		}
		$wie = trim( (string) ( $a['toegewezen'] ?? '' ) );
		if ( '' !== $wie ) {
			$ids = 'ik' === strtolower( $wie ) ? array( $user->ID ) : array_map(
				static fn( $u ) => $u->ID,
				array_filter( Tickets::teamleden(), static fn( $u ) => false !== mb_stripos( $u->display_name, $wie ) )
			);
			$ids     = $ids ? $ids : array( 0 );
			$where[] = 'EXISTS (SELECT 1 FROM ' . Schema::tabel( 'kaart_toewijzingen' ) . ' tw WHERE tw.kaart_id = k.id AND tw.user_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . '))';
		}
		if ( '' !== trim( (string) ( $a['zoek'] ?? '' ) ) ) {
			$l       = self::like( (string) $a['zoek'] );
			$where[] = $wpdb->prepare( '(k.nummer LIKE %s OR k.titel LIKE %s OR k.omschrijving LIKE %s)', $l, $l, $l );
		}
		$limiet = max( 1, min( self::MAX_LIMIET, (int) ( $a['limiet'] ?? 25 ) ) );
		$from   = "FROM $k k JOIN " . Schema::tabel( 'kolommen' ) . ' kol ON kol.id = k.kolom_id
			LEFT JOIN ' . Schema::tabel( 'klanten' ) . ' kl ON kl.id = k.klant_id
			LEFT JOIN ' . Schema::tabel( 'websites' ) . ' w ON w.id = k.website_id
			LEFT JOIN ' . $k . ' p ON p.id = k.parent_id
			WHERE ' . implode( ' AND ', $where );
		// phpcs:disable WordPress.DB.PreparedSQL -- delen zijn hierboven voorbereid.
		$totaal = (int) $wpdb->get_var( "SELECT COUNT(*) $from" );
		$rijen  = $wpdb->get_results(
			"SELECT k.id, k.nummer, k.titel, k.subtype, k.prioriteit, k.deadline, k.aangemaakt_op, k.gewijzigd_op, k.gesloten_op,
				kol.naam AS kolom, kl.naam AS klant, w.domein, p.nummer AS project,
				(SELECT COUNT(*) FROM " . Schema::tabel( 'bijlagen' ) . " b WHERE b.kaart_id = k.id) AS bijlagen
			$from ORDER BY k.prioriteit IS NULL, k.prioriteit, k.deadline IS NULL, k.deadline, k.id DESC LIMIT $limiet"
		);
		// phpcs:enable
		$titel = '# ' . ( 'open' === $status ? 'Open tickets' : ( 'afgerond' === $status ? 'Afgeronde tickets' : 'Tickets' ) ) . ( $kop ? ' van ' . implode( ', ', $kop ) : '' );
		if ( ! $rijen ) {
			return $titel . "\n\nGeen tickets gevonden.";
		}
		$wie_op = Bord::toegewezen( array_map( static fn( $r ) => (int) $r->id, $rijen ) );
		$regels = array( $titel, '', count( $rijen ) < $totaal ? count( $rijen ) . ' van ' . $totaal . ' (verhoog "limiet" voor meer).' : $totaal . ( 1 === $totaal ? ' ticket.' : ' tickets.' ), '' );
		foreach ( $rijen as $r ) {
			$delen = array_filter(
				array(
					$r->prioriteit ? $r->prioriteit . ' ' . Bord::PRIO[ $r->prioriteit ] : 'geen prioriteit',
					'status: ' . $r->kolom,
					Tickets::TYPES[ $r->subtype ] ?? '',
					'klant: ' . ( $r->klant ?: 'Mr. Webdesign' ) . ( $r->domein ? ' (' . $r->domein . ')' : '' ),
					$r->project ? 'project: ' . $r->project : '',
					! empty( $wie_op[ (int) $r->id ] ) ? 'bij: ' . implode( ', ', array_column( $wie_op[ (int) $r->id ], 'naam' ) ) : 'nog niemand',
					$r->deadline ? 'deadline: ' . $r->deadline : '',
					(int) $r->bijlagen ? (int) $r->bijlagen . ( 1 === (int) $r->bijlagen ? ' bijlage' : ' bijlagen' ) : '',
					'gewijzigd ' . Tijd::relatief( (string) $r->gewijzigd_op ),
				)
			);
			$regels[] = '- **' . $r->nummer . '** ' . $r->titel . ' — ' . implode( ' · ', $delen );
		}
		return implode( "\n", $regels );
	}

	/* ------------------------------------------------------------------ Eén ticket */

	public static function ticket( \WP_User $user, string $nummer ): ?string {
		$nummer = strtoupper( trim( $nummer ) );
		if ( '' === $nummer ) {
			return null;
		}
		$kaart = TeamKaart::kaart( $user, $nummer );
		if ( ! $kaart || 'lead' === $kaart->type ) {
			return null;
		}
		$d = TeamKaart::voor( $user, $nummer );
		if ( ! $d ) {
			return null;
		}
		$r   = array();
		$r[] = '# ' . $d['nummer'] . ' · ' . $d['titel'];
		$r[] = '';
		$r[] = '- Status: ' . $d['status']['naam'] . ( $d['open'] ? '' : ' (gesloten)' );
		$r[] = '- Prioriteit: ' . ( $d['prio'] ? $d['prio']['code'] . ' ' . $d['prio']['label'] : 'nog niet gezet' );
		$r[] = '- Klant: ' . ( $d['klant'] ?: 'Mr. Webdesign' ) . ( $d['website'] ? ' · website ' . $d['website'] : '' );
		if ( $d['contract'] ) {
			$r[] = '- Contract: ' . $d['contract'];
		}
		if ( $d['deadline']['datum'] ) {
			$r[] = '- Deadline: ' . $d['deadline']['datum'];
		}
		$r[] = '- Toegewezen aan: ' . ( $d['toegewezen'] ? implode( ', ', array_column( $d['toegewezen'], 'naam' ) ) : 'nog niemand' );
		if ( $d['labels'] ) {
			$r[] = '- Labels: ' . implode( ', ', array_column( $d['labels'], 'naam' ) );
		}
		if ( $d['parent'] ) {
			$r[] = '- Project: ' . $d['parent']['nummer'] . ' (' . $d['parent']['titel'] . ')';
		}
		$r[] = '- Bestede tijd: ' . $d['totaal'] . ' uur';
		$r[] = '- In het portaal: ' . Bord::url( $d['nummer'] );
		$r[] = '- Mogelijke statussen: ' . implode( ', ', array_map( static fn( $c ) => $c['sleutel'] . ' (' . $c['naam'] . ( \MrwPortaal\Services\Concepten::mailt_klant( $kaart, $c['sleutel'] ) ? ', klant krijgt mail' : '' ) . ')', $d['kolommen'] ) );

		if ( $d['concepten'] ) {
			$r[] = '';
			$r[] = '## Concepten die nog verstuurd moeten worden';
			foreach ( $d['concepten'] as $c ) {
				$r[] = '- Van ' . $c['wie'] . ' via ' . $c['bron'] . ', ' . $c['wanneer'] . ( $c['kolom'] ? ' · daarna status ' . $c['kolom']['naam'] : '' ) . ( '' !== $c['tekst'] ? ":\n  > " . str_replace( "\n", "\n  > ", $c['tekst'] ) : '' );
			}
		}

		if ( 'ticket' === $d['type'] && count( $d['melding'] ) > 0 ) {
			$r[] = '';
			$r[] = '## Melding';
			foreach ( $d['melding'] as $m ) {
				$r[] = '- ' . $m['label'] . ': ' . $m['waarde'];
			}
		}

		if ( $d['project'] ) {
			$p   = $d['project'];
			$r[] = '';
			$r[] = '## Project';
			$r[] = '- Uren: ' . $p['budget']['label'] . ( null !== $p['budget']['procent'] ? ' (' . $p['budget']['procent'] . '%)' : '' );
			if ( $p['volgende_stap'] ) {
				$r[] = '- Volgende stap voor de klant: ' . $p['volgende_stap'];
			}
			if ( $p['checklist'] ) {
				$r[] = '';
				$r[] = '### Checklist';
				foreach ( $p['checklist'] as $c ) {
					$r[] = '- [' . ( $c['gedaan'] ? 'x' : ' ' ) . '] ' . $c['tekst'] . ' (id ' . $c['id'] . ')';
				}
			}
			$r[] = '';
			$r[] = '### Gekoppelde tickets';
			if ( ! $p['tickets'] ) {
				$r[] = 'Nog geen.';
			}
			foreach ( $p['tickets'] as $t ) {
				$r[] = '- **' . $t['nummer'] . '** ' . $t['titel'] . ' — ' . $t['status'] . ( $t['prio'] ? ' · ' . $t['prio'] : '' ) . ( $t['klaar'] ? ' · klaar' : '' );
			}
		}

		$r[] = '';
		$r[] = '## Gesprek';
		if ( ! $d['gesprek'] ) {
			$r[] = 'Nog geen berichten.';
		}
		foreach ( $d['gesprek'] as $b ) {
			$r[] = '';
			$r[] = '### ' . ( $b['volledig'] ?: $b['naam'] ) . ( $b['team'] ? ' (team)' : ' (klant)' ) . ' · ' . $b['dag_uur'] . ( ! empty( $b['via'] ) ? ' · via ' . $b['via'] : '' ) . ( $b['intern'] ? ' · **interne notitie, klant ziet dit niet**' : '' );
			$tekst = self::naar_tekst( (string) $b['html'] );
			$r[]   = '' === $tekst ? '_(geen tekst)_' : $tekst;
			foreach ( $b['bijlagen'] as $f ) {
				$r[] = '- Bijlage ' . self::bijlage_regel( $f );
			}
		}

		if ( $d['bestanden'] ) {
			$r[] = '';
			$r[] = '## Alle bijlagen';
			foreach ( $d['bestanden'] as $f ) {
				$r[] = '- ' . self::bijlage_regel( $f );
			}
			$r[] = '';
			$r[] = 'Bekijk een bijlage met het gereedschap "bijlage" en het id.';
		}

		if ( $d['logboek'] ) {
			$r[] = '';
			$r[] = '## Logboek (laatste 15)';
			foreach ( array_slice( $d['logboek'], 0, 15 ) as $l ) {
				$r[] = '- ' . $l['wanneer'] . ': ' . $l['wie'] . ' ' . $l['wat'];
			}
		}
		return implode( "\n", $r );
	}

	/** @param array<string,mixed> $f */
	private static function bijlage_regel( array $f ): string {
		return 'id ' . (int) $f['id'] . ': ' . $f['naam'] . ' (' . $f['mime'] . ', ' . size_format( (int) $f['bytes'], 1 ) . ')' . ( $f['afbeelding'] ? ' · afbeelding' : '' );
	}

	/** HTML van een bericht naar leesbare tekst. Links blijven zichtbaar. */
	public static function naar_tekst( string $html ): string {
		$html = preg_replace_callback(
			'#<a\s[^>]*href=("|\')([^"\']+)\1[^>]*>(.*?)</a>#is',
			static function ( $m ) {
				$tekst = trim( wp_strip_all_tags( $m[3] ) );
				return $tekst === $m[2] || '' === $tekst ? $m[2] : $tekst . ' (' . $m[2] . ')';
			},
			$html
		);
		$html = preg_replace( '#<li[^>]*>#i', "\n- ", (string) $html );
		$html = preg_replace( '#<br\s*/?>|</p>|</div>|</li>|</h\d>#i', "\n", (string) $html );
		$html = preg_replace( '#<strong>|</strong>|<b>|</b>#i', '**', (string) $html );
		$tekst = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$tekst = preg_replace( "/[ \t]+\n/", "\n", $tekst );
		return trim( (string) preg_replace( "/\n{3,}/", "\n\n", (string) $tekst ) );
	}

	/* ------------------------------------------------------------------ Bijlagen */

	/** @return array{content: array<int, array<string,mixed>>, isError?: bool} */
	public static function bijlage( \WP_User $user, int $id ): array {
		$b   = $id > 0 ? BijlageRepository::vind_voor( $user, $id ) : null;
		$pad = $b ? Bestanden::volledig_pad( $b ) : '';
		if ( ! $b || ! $b->kaart_id || ! $pad || ! is_readable( $pad ) ) {
			return self::fout( 'Geen bijlage gevonden met id ' . $id . '. Gebruik "ticket" om de bijlagen en hun id te zien.' );
		}
		$kaart  = \MrwPortaal\Repositories\KaartRepository::vind( (int) $b->kaart_id );
		$naam   = (string) $b->bestandsnaam_origineel;
		$link   = self::link( $user, (int) $b->id );
		$intro  = $naam . ' · ' . $b->mime . ' · ' . size_format( (int) $b->bytes, 1 ) . ( $kaart ? ' · bij ' . $kaart->nummer : '' ) . ' · ' . ( 'klant' === $b->zichtbaarheid ? 'zichtbaar voor de klant' : 'intern' );
		$mime   = (string) $b->mime;

		if ( preg_match( '#^image/(png|jpeg|webp|gif)$#', $mime ) ) {
			$beeld = self::beeld( $pad, $mime );
			if ( $beeld ) {
				$extra = $beeld['verkleind'] ? ' Verkleind tot ' . $beeld['breedte'] . '×' . $beeld['hoogte'] . ' px; het origineel kun je ' . ( self::LINK_SECONDEN / 60 ) . ' minuten downloaden via ' . $link : '';
				return array(
					'content' => array(
						array( 'type' => 'text', 'text' => $intro . '.' . $extra ),
						array( 'type' => 'image', 'data' => $beeld['data'], 'mimeType' => $beeld['mime'] ),
					),
				);
			}
		}

		if ( str_starts_with( $mime, 'text/' ) && (int) $b->bytes <= self::MAX_TEKST_BYTES ) {
			$inhoud = (string) file_get_contents( $pad ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! mb_check_encoding( $inhoud, 'UTF-8' ) ) {
				$inhoud = mb_convert_encoding( $inhoud, 'UTF-8', 'Windows-1252' );
			}
			return self::tekst( $intro . ".\n\n```\n" . $inhoud . "\n```" );
		}

		$hoe = 'application/pdf' === $mime
			? 'Download het en lees het daarna (PDF\'s kun je direct openen).'
			: ( str_starts_with( $mime, 'video/' ) ? 'Video kun je niet bekijken; download het alleen als het nodig is.' : 'Download het als je de inhoud nodig hebt.' );
		return self::tekst(
			$intro . ".\n\nDownloadlink, " . ( self::LINK_SECONDEN / 60 ) . " minuten geldig:\n" . $link . "\n\n" . $hoe
			. "\nBijvoorbeeld: curl -sSL -o \"" . self::veilige_naam( $naam ) . '" "' . $link . '"'
		);
	}

	/**
	 * Afbeelding klaarmaken voor Claude: verkleinen als hij te groot is.
	 *
	 * @return array{data:string, mime:string, verkleind:bool, breedte:int, hoogte:int}|null
	 */
	private static function beeld( string $pad, string $mime ): ?array {
		$maat = @getimagesize( $pad ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- kapotte afbeelding: dan geen beeld.
		if ( ! $maat ) {
			return null;
		}
		list( $w, $h ) = $maat;
		$groot         = max( $w, $h ) > self::MAX_PIXELS || filesize( $pad ) > self::MAX_BEELD_BYTES;
		if ( ! $groot ) {
			return array( 'data' => base64_encode( (string) file_get_contents( $pad ) ), 'mime' => $mime, 'verkleind' => false, 'breedte' => (int) $w, 'hoogte' => (int) $h ); // phpcs:ignore
		}
		$editor = wp_get_image_editor( $pad );
		if ( is_wp_error( $editor ) ) {
			return null;
		}
		$editor->resize( self::MAX_PIXELS, self::MAX_PIXELS, false );
		$uit  = 'image/png' === $mime ? 'image/png' : 'image/jpeg';
		$tmp  = wp_tempnam( 'mrw-mcp' ) . ( 'image/png' === $uit ? '.png' : '.jpg' );
		if ( 'image/jpeg' === $uit ) {
			$editor->set_quality( 82 );
		}
		$res = $editor->save( $tmp, $uit );
		if ( is_wp_error( $res ) || empty( $res['path'] ) || ! is_readable( $res['path'] ) ) {
			return null;
		}
		$data = base64_encode( (string) file_get_contents( $res['path'] ) ); // phpcs:ignore
		wp_delete_file( $res['path'] );
		if ( $tmp !== $res['path'] ) {
			wp_delete_file( $tmp );
		}
		$tmp_zonder = preg_replace( '/\.(png|jpg)$/', '', $tmp );
		if ( $tmp_zonder && file_exists( $tmp_zonder ) ) {
			wp_delete_file( $tmp_zonder );
		}
		return array( 'data' => $data, 'mime' => $uit, 'verkleind' => true, 'breedte' => (int) $res['width'], 'hoogte' => (int) $res['height'] );
	}

	private static function veilige_naam( string $naam ): string {
		$naam = sanitize_file_name( $naam );
		return '' === $naam ? 'bijlage' : $naam;
	}

	/* ------------------------------------------------------------------ Downloadlinks */

	private static function handtekening( int $id, int $user_id, int $verloopt ): string {
		return hash_hmac( 'sha256', 'mcp-bijlage|' . $id . '|' . $user_id . '|' . $verloopt, wp_salt( 'auth' ) );
	}

	/** Tijdelijke downloadlink voor één bijlage, op naam van deze gebruiker. */
	public static function link( \WP_User $user, int $id, ?int $nu = null ): string {
		$verloopt = ( $nu ?? time() ) + self::LINK_SECONDEN;
		return add_query_arg(
			array(
				'u'        => $user->ID,
				'verloopt' => $verloopt,
				'sig'      => self::handtekening( $id, $user->ID, $verloopt ),
			),
			rest_url( 'mrw/v1/mcp/bestand/' . $id )
		);
	}

	/** De gebruiker achter een geldige, niet verlopen link (die nog in het team zit). */
	public static function controleer_link( int $id, int $user_id, int $verloopt, string $sig, ?int $nu = null ): ?\WP_User {
		if ( $verloopt < ( $nu ?? time() ) || $verloopt > ( $nu ?? time() ) + self::LINK_SECONDEN + 60 ) {
			return null;
		}
		if ( ! hash_equals( self::handtekening( $id, $user_id, $verloopt ), $sig ) ) {
			return null;
		}
		$user = get_userdata( $user_id );
		return $user && \MrwPortaal\Services\ClaudeSleutels::mag( $user ) ? $user : null;
	}
}
