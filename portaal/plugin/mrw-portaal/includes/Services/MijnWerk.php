<?php
/**
 * T6 / T12 — Mijn werk: alle open kaarten die aan jou hangen, van alle borden, in groepen (BOUWPLAN.md §5, 1C).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;

defined( 'ABSPATH' ) || exit;

final class MijnWerk {

	public const SORTERINGEN = array(
		'prioriteit' => 'Op prioriteit',
		'deadline'   => 'Op deadline',
		'klant'      => 'Per klant',
	);

	private const TYPES = array(
		'ticket'  => array( 'Ticket', 'bord' ),
		'project' => array( 'Project', 'map' ),
		'lead'    => array( 'Lead', 'doel' ),
	);

	/** @return array<string,mixed>|null */
	public static function voor( \WP_User $user, string $sortering = 'prioriteit' ): ?array {
		if ( ! Roles::is_team( $user ) ) {
			return null;
		}
		$sortering = isset( self::SORTERINGEN[ $sortering ] ) ? $sortering : 'prioriteit';
		$timer     = Timer::loopt( $user->ID );
		$kaarten   = self::kaarten( $user, $timer ? (int) $timer->kaart_id : 0 );

		$bezig = array();
		$rest  = array();
		foreach ( $kaarten as $k ) {
			if ( $timer && (int) $timer->kaart_id === $k['id'] ) {
				$bezig[] = $k;
			} elseif ( $k['van_mij'] ) {
				$rest[] = $k;
			}
		}
		$groepen = array();
		if ( $bezig ) {
			$groepen[] = array( 'sleutel' => 'bezig', 'naam' => 'Nu bezig', 'kaarten' => $bezig );
		}
		foreach ( self::groepeer( $rest, $sortering ) as $g ) {
			$groepen[] = $g;
		}
		$aantal = count( array_filter( $kaarten, static fn( $k ) => $k['van_mij'] ) );
		return array(
			'sortering' => $sortering,
			'aantal'    => $aantal,
			'sub'       => sprintf( '%d %s toegewezen aan jou · %s', $aantal, 1 === $aantal ? 'kaart' : 'kaarten', mb_strtolower( 'klant' === $sortering ? 'gegroepeerd per klant' : 'gesorteerd ' . self::SORTERINGEN[ $sortering ] ) ),
			'groepen'   => $groepen,
			// T12: wat daarna komt, in de volgorde van prioriteit.
			'daarna'    => array_slice( Bord::sorteer( $rest ), 0, 5 ),
		);
	}

	/**
	 * Open kaarten die aan mij zijn toegewezen, plus de kaart waar mijn timer op loopt.
	 *
	 * @return array<int, array<string,mixed>>
	 */
	private static function kaarten( \WP_User $user, int $timer_kaart ): array {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL -- tabellen zijn vast, waarden voorbereid.
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT k.id, k.nummer, k.type, k.titel, k.prioriteit, k.deadline, k.uren_begroot, kl.naam AS klant, c.sleutel, c.naam AS kolom,
					EXISTS (SELECT 1 FROM ' . Schema::tabel( 'kaart_toewijzingen' ) . ' w WHERE w.kaart_id = k.id AND w.user_id = %d) AS van_mij,
					(SELECT COALESCE(SUM(t.minuten), 0) FROM ' . Schema::tabel( 'tijdregels' ) . ' t WHERE t.kaart_id = k.id AND t.eind_op IS NOT NULL) AS minuten
				FROM ' . Schema::tabel( 'kaarten' ) . ' k
				JOIN ' . Schema::tabel( 'kolommen' ) . ' c ON c.id = k.kolom_id
				LEFT JOIN ' . Schema::tabel( 'klanten' ) . ' kl ON kl.id = k.klant_id
				WHERE k.gesloten_op IS NULL AND c.is_eindstatus = 0
					AND (k.id = %d OR EXISTS (SELECT 1 FROM ' . Schema::tabel( 'kaart_toewijzingen' ) . ' w2 WHERE w2.kaart_id = k.id AND w2.user_id = %d))',
				$user->ID,
				$timer_kaart,
				$user->ID
			)
		);
		// phpcs:enable
		return array_map( array( self::class, 'kaart' ), $rijen );
	}

	/** @return array<string,mixed> */
	private static function kaart( object $r ): array {
		$type    = self::TYPES[ $r->type ] ?? array( ucfirst( (string) $r->type ), 'bord' );
		$begroot = $r->uren_begroot ? (int) round( (float) $r->uren_begroot * 60 ) : 0;
		return array(
			'id'             => (int) $r->id,
			'nummer'         => $r->nummer,
			'titel'          => $r->titel,
			'klant'          => $r->klant ?: '',
			'type'           => array( 'sleutel' => $r->type, 'naam' => $type[0], 'icoon' => $type[1] ),
			'status'         => array( 'sleutel' => $r->sleutel, 'naam' => $r->kolom ),
			'prio'           => $r->prioriteit ? array( 'code' => $r->prioriteit, 'label' => Bord::PRIO[ $r->prioriteit ] ?? '' ) : null,
			'prio_rang'      => Bord::prio_rang( $r->prioriteit ),
			'deadline'       => Bord::deadline( $r->deadline ),
			'deadline_datum' => (string) $r->deadline,
			'minuten'        => (int) $r->minuten,
			'tijd'           => Uren::duur( (int) $r->minuten ),
			'begroot'        => $begroot ? ( $begroot < 60 ? '± ' . $begroot . ' min' : '± ' . Uren::duur( $begroot ) . ' u' ) : '',
			'van_mij'        => (bool) (int) $r->van_mij,
			// Alleen tickets hebben al een eigen kaartscherm; projecten en leads volgen.
			'url'            => 'ticket' === $r->type ? home_url( '/team/support/' . $r->nummer ) : '',
		);
	}

	/**
	 * @param array<int, array<string,mixed>> $kaarten
	 * @return array<int, array{sleutel:string, naam:string, kaarten:array}>
	 */
	public static function groepeer( array $kaarten, string $sortering ): array {
		$vandaag = wp_date( 'Y-m-d' );
		$zondag  = ( new \DateTimeImmutable( 'sunday this week', wp_timezone() ) )->format( 'Y-m-d' );

		if ( 'klant' === $sortering ) {
			$per = array();
			foreach ( Bord::sorteer( $kaarten ) as $k ) {
				$per[ $k['klant'] ?: 'Intern' ][] = $k;
			}
			uksort( $per, static fn( $a, $b ) => ( 'Intern' === $a ) <=> ( 'Intern' === $b ) ?: strcasecmp( $a, $b ) );
			$uit = array();
			foreach ( $per as $naam => $lijst ) {
				$uit[] = array( 'sleutel' => 'klant-' . sanitize_title( $naam ), 'naam' => $naam, 'kaarten' => $lijst );
			}
			return $uit;
		}

		if ( 'deadline' === $sortering ) {
			$namen = array( 'verlopen' => 'Te laat', 'vandaag' => 'Vandaag', 'week' => 'Deze week', 'later' => 'Later', 'geen' => 'Zonder deadline' );
			$bak   = static function ( array $k ) use ( $vandaag, $zondag ): string {
				$d = $k['deadline_datum'];
				if ( ! $d ) {
					return 'geen';
				}
				return $d < $vandaag ? 'verlopen' : ( $d === $vandaag ? 'vandaag' : ( $d <= $zondag ? 'week' : 'later' ) );
			};
			usort( $kaarten, static fn( $a, $b ) => array( $a['deadline_datum'] ?: '9999', $a['prio_rang'], $a['nummer'] ) <=> array( $b['deadline_datum'] ?: '9999', $b['prio_rang'], $b['nummer'] ) );
		} else {
			// Op prioriteit: P1/P2 of een deadline die vandaag of eerder valt → Vandaag; P3 of deadline deze week → Deze week.
			$namen = array( 'vandaag' => 'Vandaag', 'week' => 'Deze week', 'later' => 'Later' );
			$bak   = static function ( array $k ) use ( $vandaag, $zondag ): string {
				$d = $k['deadline_datum'];
				if ( $k['prio_rang'] <= 2 || ( $d && $d <= $vandaag ) ) {
					return 'vandaag';
				}
				return ( 3 === $k['prio_rang'] || ( $d && $d <= $zondag ) ) ? 'week' : 'later';
			};
			$kaarten = Bord::sorteer( $kaarten );
		}

		$per = array_fill_keys( array_keys( $namen ), array() );
		foreach ( $kaarten as $k ) {
			$per[ $bak( $k ) ][] = $k;
		}
		$uit = array();
		foreach ( $per as $sleutel => $lijst ) {
			if ( $lijst ) {
				$uit[] = array( 'sleutel' => $sleutel, 'naam' => $namen[ $sleutel ], 'kaarten' => $lijst );
			}
		}
		return $uit;
	}
}
