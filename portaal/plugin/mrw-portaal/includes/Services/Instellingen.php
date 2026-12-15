<?php
/**
 * T15 — Instellingen, fase 1 (BOUWPLAN.md §5): borden en kolommen, contracten en uren, team en rollen,
 * e-mail en meldingen, beveiliging. Alleen voor beheerders (mrw_beheer).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Services;

use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Mail\Mailer;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class Instellingen {

	public const TABS = array(
		'borden'      => 'Borden & kolommen',
		'contracten'  => 'Contracten & uren',
		'checklists'  => 'Checklist-sjablonen',
		'team'        => 'Gebruikers & rollen',
		'scanformulier' => 'Scanformulier',
		'briefing'    => 'Ochtendbriefing',
		'email'       => 'E-mails & meldingen',
		'beveiliging' => 'Beveiliging',
	);

	public const BORDEN = array( 'support' => 'Support', 'projecten' => 'Projecten', 'leads' => 'Leads' );

	/** Rollen die je hier kunt kiezen. De WordPress-beheerder blijft buiten schot. */
	public const ROLLEN = array( Roles::MEDEWERKER => 'Medewerker', Roles::BEHEERDER => 'Beheerder' );

	public const EIGEN = 'eigen_';

	public static function mag( \WP_User $user ): bool {
		return Roles::is_team( $user ) && $user->has_cap( 'mrw_beheer' );
	}

	private static function verboden(): \WP_Error {
		return new \WP_Error( 'mrw_verboden', 'Dit mag je niet doen.', array( 'status' => 403 ) );
	}

	private static function ongeldig( array $velden ): \WP_Error {
		return new \WP_Error( 'mrw_ongeldig', 'Controleer de gemarkeerde velden.', array( 'status' => 400, 'velden' => $velden ) );
	}

	private static function niet_gevonden( string $wat ): \WP_Error {
		return new \WP_Error( 'mrw_niet_gevonden', $wat . ' bestaat niet.', array( 'status' => 404 ) );
	}

	private static function weiger( string $code, string $bericht, int $status = 409 ): \WP_Error {
		return new \WP_Error( $code, $bericht, array( 'status' => $status ) );
	}

	/* ------------------------------------------------------------------ Borden & kolommen */

	/** @return array<string,mixed>|null */
	public static function borden( \WP_User $user, string $bord = 'support' ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		$bord = isset( self::BORDEN[ $bord ] ) ? $bord : 'support';
		return array(
			'bord'     => $bord,
			'borden'   => self::BORDEN,
			'mail'     => 'support' === $bord, // Klantmail bestaat alleen voor tickets.
			'kolommen' => self::kolommen( $bord ),
			'labels_bord' => Labels::voor_bord( $bord ),
			'kleuren'  => Labels::KLEUREN,
		);
	}

	/** @return array<int, array<string,mixed>> */
	public static function kolommen( string $bord ): array {
		global $wpdb;
		$kol = Schema::tabel( 'kolommen' );
		$rijen = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.*, (SELECT COUNT(*) FROM " . Schema::tabel( 'kaarten' ) . " k WHERE k.kolom_id = c.id) AS kaarten
				FROM $kol c JOIN " . Schema::tabel( 'borden' ) . ' b ON b.id = c.bord_id WHERE b.sleutel = %s ORDER BY c.volgorde, c.id', // phpcs:ignore WordPress.DB.PreparedSQL -- vaste tabellen.
				$bord
			)
		);
		return array_map(
			static fn( $c ) => array(
				'id'          => (int) $c->id,
				'sleutel'     => $c->sleutel,
				'naam'        => $c->naam,
				'klant_label' => (string) $c->klant_label,
				'mail_klant'  => (bool) (int) $c->mail_klant,
				'eind'        => (bool) (int) $c->is_eindstatus,
				'eigen'       => str_starts_with( (string) $c->sleutel, self::EIGEN ),
				'kaarten'     => (int) $c->kaarten,
			),
			$rijen
		);
	}

	private static function bord_id( string $bord ): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::tabel( 'borden' ) . ' WHERE sleutel = %s', $bord ) );
	}

	private static function bord_sleutel( int $bord_id ): string {
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT sleutel FROM ' . Schema::tabel( 'borden' ) . ' WHERE id = %d', $bord_id ) );
	}

	private static function kolom( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::tabel( 'kolommen' ) . ' WHERE id = %d', $id ) ) ?: null;
	}

	/** @param array<string,mixed> $d @return array<string,string>|\WP_Error */
	private static function kolomvelden( array $d, bool $nieuw ) {
		$fouten = array();
		$uit    = array();
		if ( $nieuw || array_key_exists( 'naam', $d ) ) {
			$naam = trim( sanitize_text_field( (string) ( $d['naam'] ?? '' ) ) );
			if ( '' === $naam ) {
				$fouten['naam'] = 'Geef de kolom een naam.';
			} elseif ( mb_strlen( $naam ) > 40 ) {
				$fouten['naam'] = 'Maximaal 40 tekens.';
			}
			$uit['naam'] = $naam;
		}
		if ( array_key_exists( 'klant_label', $d ) ) {
			$label = trim( sanitize_text_field( (string) $d['klant_label'] ) );
			if ( mb_strlen( $label ) > 40 ) {
				$fouten['klant_label'] = 'Maximaal 40 tekens.';
			}
			$uit['klant_label'] = $label;
		}
		return $fouten ? self::ongeldig( $fouten ) : $uit;
	}

	/** Naam, wat de klant ziet en of de klant mail krijgt. @return true|\WP_Error */
	public static function wijzig_kolom( \WP_User $user, int $id, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$kolom = self::kolom( $id );
		if ( ! $kolom ) {
			return self::niet_gevonden( 'Deze kolom' );
		}
		$velden = self::kolomvelden( $d, false );
		if ( is_wp_error( $velden ) ) {
			return $velden;
		}
		$set = array();
		if ( isset( $velden['naam'] ) ) {
			$set['naam'] = $velden['naam'];
		}
		if ( isset( $velden['klant_label'] ) ) {
			$set['klant_label'] = '' === $velden['klant_label'] ? null : $velden['klant_label'];
		}
		if ( array_key_exists( 'mail_klant', $d ) ) {
			$set['mail_klant'] = rest_sanitize_boolean( $d['mail_klant'] ) ? 1 : 0;
		}
		$label = array_key_exists( 'klant_label', $set ) ? $set['klant_label'] : $kolom->klant_label;
		$mail  = $set['mail_klant'] ?? (int) $kolom->mail_klant;
		if ( $mail && 'support' === self::bord_sleutel( (int) $kolom->bord_id ) && ! $label ) {
			return self::ongeldig( array( 'klant_label' => 'Mail je de klant, geef dan ook aan wat de klant ziet.' ) );
		}
		if ( $set ) {
			global $wpdb;
			$wpdb->update( Schema::tabel( 'kolommen' ), $set, array( 'id' => $id ) );
		}
		return true;
	}

	/** Een eigen kolom, vóór de eindkolommen. @return array{id:int}|\WP_Error */
	public static function nieuwe_kolom( \WP_User $user, string $bord, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$bord_id = isset( self::BORDEN[ $bord ] ) ? self::bord_id( $bord ) : 0;
		if ( ! $bord_id ) {
			return self::niet_gevonden( 'Dit bord' );
		}
		$velden = self::kolomvelden( $d, true );
		if ( is_wp_error( $velden ) ) {
			return $velden;
		}
		global $wpdb;
		$tabel = Schema::tabel( 'kolommen' );
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $tabel WHERE bord_id = %d", $bord_id ) ) >= 12 ) { // phpcs:ignore WordPress.DB.PreparedSQL
			return self::weiger( 'mrw_te_veel', 'Een bord heeft maximaal 12 kolommen.' );
		}
		$basis   = self::EIGEN . substr( (string) preg_replace( '/[^a-z0-9]+/', '_', strtolower( remove_accents( $velden['naam'] ) ) ), 0, 24 );
		$basis   = rtrim( $basis, '_' );
		$sleutel = $basis;
		for ( $i = 2; $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $tabel WHERE bord_id = %d AND sleutel = %s", $bord_id, $sleutel ) ); $i++ ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$sleutel = $basis . '_' . $i;
		}
		$wpdb->insert(
			$tabel,
			array(
				'bord_id'       => $bord_id,
				'sleutel'       => $sleutel,
				'naam'          => $velden['naam'],
				'klant_label'   => ( $velden['klant_label'] ?? '' ) ?: null,
				'volgorde'      => 0,
				'is_eindstatus' => 0,
				'mail_klant'    => 0,
			)
		);
		$id   = (int) $wpdb->insert_id;
		$ids  = array_map( static fn( $c ) => $c['id'], self::kolommen( $bord ) );
		$rest = array_values( array_diff( $ids, array( $id ) ) );
		self::zet_volgorde( $bord, array_merge( $rest, array( $id ) ) ); // Eindkolommen schuiven vanzelf naar achteren.
		return array( 'id' => $id );
	}

	/** Alleen eigen kolommen zonder kaarten. @return true|\WP_Error */
	public static function verwijder_kolom( \WP_User $user, int $id ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$kolom = self::kolom( $id );
		if ( ! $kolom ) {
			return self::niet_gevonden( 'Deze kolom' );
		}
		if ( ! str_starts_with( (string) $kolom->sleutel, self::EIGEN ) ) {
			return self::weiger( 'mrw_systeemkolom', 'Deze kolom hoort bij het portaal en blijft staan. Je kunt hem wel een andere naam geven.' );
		}
		global $wpdb;
		$kaarten = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'kaarten' ) . ' WHERE kolom_id = %d', $id ) );
		if ( $kaarten ) {
			return self::weiger( 'mrw_kolom_niet_leeg', sprintf( 'Er staan nog %d %s in deze kolom. Verplaats ze eerst.', $kaarten, 1 === $kaarten ? 'kaart' : 'kaarten' ) );
		}
		$wpdb->delete( Schema::tabel( 'kolommen' ), array( 'id' => $id ) );
		return true;
	}

	/** @param int[] $ids Alle kolommen van het bord in de nieuwe volgorde. @return true|\WP_Error */
	public static function volgorde( \WP_User $user, string $bord, array $ids ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		if ( ! isset( self::BORDEN[ $bord ] ) ) {
			return self::niet_gevonden( 'Dit bord' );
		}
		$ids    = array_map( 'intval', $ids );
		$huidig = array_map( static fn( $c ) => $c['id'], self::kolommen( $bord ) );
		$a      = $ids;
		$b      = $huidig;
		sort( $a );
		sort( $b );
		if ( $a !== $b ) {
			return self::weiger( 'mrw_volgorde', 'De kolommen zijn intussen gewijzigd. Herlaad de pagina.' );
		}
		self::zet_volgorde( $bord, $ids );
		return true;
	}

	/** Eindkolommen (Opgelost, Live, Gewonnen…) blijven altijd achteraan. */
	private static function zet_volgorde( string $bord, array $ids ): void {
		global $wpdb;
		$eind = array();
		foreach ( self::kolommen( $bord ) as $c ) {
			$eind[ $c['id'] ] = $c['eind'];
		}
		$voor = array_values( array_filter( $ids, static fn( $id ) => empty( $eind[ $id ] ) ) );
		$na   = array_values( array_filter( $ids, static fn( $id ) => ! empty( $eind[ $id ] ) ) );
		foreach ( array_merge( $voor, $na ) as $i => $id ) {
			$wpdb->update( Schema::tabel( 'kolommen' ), array( 'volgorde' => ( $i + 1 ) * 10 ), array( 'id' => (int) $id ) );
		}
	}

	/* ------------------------------------------------------------------ Contracten & uren */

	/** @return array<string,mixed>|null */
	public static function contracten( \WP_User $user ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		global $wpdb;
		$klanten = $wpdb->get_results( 'SELECT id, naam, uren_zichtbaar FROM ' . Schema::tabel( 'klanten' ) . " WHERE status = 'actief' ORDER BY naam" ); // phpcs:ignore WordPress.DB.PreparedSQL
		$uit     = array();
		foreach ( $klanten as $k ) {
			$c     = Klanten::contract( (int) $k->id );
			$uit[] = array(
				'id'             => (int) $k->id,
				'naam'           => $k->naam,
				'initialen'      => Klanten::initialen( $k->naam ),
				'uren_zichtbaar' => (bool) (int) $k->uren_zichtbaar,
				'contract'       => $c ? array(
					'id'          => (int) $c->id,
					'naam'        => $c->naam,
					'uren'        => Uren::duur( (int) round( (float) $c->uren_per_maand * 60 ) ),
					'reactietijd' => null === $c->reactietijd_uren ? '' : (string) (int) $c->reactietijd_uren,
					'start'       => (string) $c->start_op,
					'eind'        => (string) $c->eind_op,
				) : null,
			);
		}
		return array(
			'klanten'  => $uit,
			'aantal'   => count( array_filter( $uit, static fn( $k ) => null !== $k['contract'] ) ),
		);
	}

	/**
	 * Lopend contract bijwerken of een nieuw contract vastleggen.
	 *
	 * @param array<string,mixed> $d naam, uren (h:mm), reactietijd (uren, leeg mag), start, eind (Y-m-d, leeg mag)
	 * @return true|\WP_Error
	 */
	public static function bewaar_contract( \WP_User $user, int $klant_id, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		if ( ! KlantRepository::vind( $klant_id ) ) {
			return self::niet_gevonden( 'Deze klant' );
		}
		$fouten = array();
		$naam   = trim( sanitize_text_field( (string) ( $d['naam'] ?? '' ) ) );
		if ( '' === $naam ) {
			$fouten['naam'] = 'Geef het contract een naam, bijv. Onderhoud Plus.';
		} elseif ( mb_strlen( $naam ) > 100 ) {
			$fouten['naam'] = 'Maximaal 100 tekens.';
		}
		$uren = '' === trim( (string) ( $d['uren'] ?? '' ) ) ? 0 : Uren::lees_duur( (string) $d['uren'] );
		if ( null === $uren || $uren < 0 || $uren > 200 * 60 ) {
			$fouten['uren'] = 'Vul uren per maand in zoals 3:00.';
		}
		$reactie = trim( (string) ( $d['reactietijd'] ?? '' ) );
		if ( '' !== $reactie && ( ! ctype_digit( $reactie ) || (int) $reactie < 1 || (int) $reactie > 720 ) ) {
			$fouten['reactietijd'] = 'Vul een aantal uren in, of laat het leeg.';
		}
		$datum = static function ( string $veld ) use ( $d, &$fouten ): ?string {
			$w = trim( (string) ( $d[ $veld ] ?? '' ) );
			if ( '' === $w ) {
				return null;
			}
			$dt = \DateTimeImmutable::createFromFormat( '!Y-m-d', $w );
			if ( ! $dt || $dt->format( 'Y-m-d' ) !== $w ) {
				$fouten[ $veld ] = 'Kies een geldige datum.';
				return null;
			}
			return $w;
		};
		$start = $datum( 'start' ) ?? current_time( 'Y-m-d' );
		$eind  = $datum( 'eind' );
		if ( $eind && $eind < $start ) {
			$fouten['eind'] = 'De einddatum ligt vóór de start.';
		}
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}
		global $wpdb;
		$rij = array(
			'naam'             => $naam,
			'uren_per_maand'   => round( $uren / 60, 2 ),
			'reactietijd_uren' => '' === $reactie ? null : (int) $reactie,
			'start_op'         => $start,
			'eind_op'          => $eind,
		);
		$lopend = Klanten::contract( $klant_id );
		if ( $lopend ) {
			$wpdb->update( Schema::tabel( 'contracten' ), $rij, array( 'id' => (int) $lopend->id ) );
		} else {
			$wpdb->insert( Schema::tabel( 'contracten' ), $rij + array( 'klant_id' => $klant_id ) );
		}
		return true;
	}

	/** Het lopende contract stopt vandaag. @return true|\WP_Error */
	public static function beeindig_contract( \WP_User $user, int $klant_id ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$lopend = Klanten::contract( $klant_id );
		if ( ! $lopend ) {
			return self::niet_gevonden( 'Een lopend contract' );
		}
		global $wpdb;
		$gisteren = ( new \DateTimeImmutable( 'yesterday', wp_timezone() ) )->format( 'Y-m-d' );
		$wpdb->update( Schema::tabel( 'contracten' ), array( 'eind_op' => max( $gisteren, (string) $lopend->start_op ) ), array( 'id' => (int) $lopend->id ) );
		if ( Klanten::contract( $klant_id ) ) {
			// Gestart vandaag: dan is er niets om te bewaren.
			$wpdb->delete( Schema::tabel( 'contracten' ), array( 'id' => (int) $lopend->id ) );
		}
		return true;
	}

	/** Ziet de klant zijn uren in het portaal (K8)? @return true|\WP_Error */
	public static function uren_zichtbaar( \WP_User $user, int $klant_id, bool $aan ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		if ( ! KlantRepository::vind( $klant_id ) ) {
			return self::niet_gevonden( 'Deze klant' );
		}
		global $wpdb;
		$wpdb->update( Schema::tabel( 'klanten' ), array( 'uren_zichtbaar' => $aan ? 1 : 0, 'gewijzigd_op' => current_time( 'mysql', true ) ), array( 'id' => $klant_id ) );
		return true;
	}

	/* ------------------------------------------------------------------ Gebruikers & rollen */

	/** @return \WP_User[] */
	private static function teamleden(): array {
		$users = get_users( array( 'role__in' => array( Roles::MEDEWERKER, Roles::BEHEERDER, 'administrator' ), 'orderby' => 'display_name' ) );
		return array_values( array_filter( $users, array( Roles::class, 'is_team' ) ) );
	}

	private static function rol_van( \WP_User $u ): string {
		if ( in_array( 'administrator', $u->roles, true ) ) {
			return 'administrator';
		}
		return in_array( Roles::BEHEERDER, $u->roles, true ) ? Roles::BEHEERDER : Roles::MEDEWERKER;
	}

	private static function twee_stap( int $user_id ): bool {
		return class_exists( '\Two_Factor_Core' ) && \Two_Factor_Core::is_user_using_two_factor( $user_id );
	}

	/** @return array<int, array<string,mixed>> */
	public static function team( \WP_User $user ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		return array_map(
			static function ( \WP_User $u ) use ( $user ) {
				$rol = self::rol_van( $u );
				return array(
					'id'        => $u->ID,
					'naam'      => $u->display_name,
					'email'     => $u->user_email,
					'initialen' => Klanten::initialen( $u->display_name ),
					'rol'       => $rol,
					'rolnaam'   => self::ROLLEN[ $rol ] ?? 'WP-beheerder',
					'ik'        => $u->ID === $user->ID,
					'vast'      => 'administrator' === $rol || $u->ID === $user->ID,
					'twee_stap' => self::twee_stap( $u->ID ),
					'sessies'   => count( \WP_Session_Tokens::get_instance( $u->ID )->get_all() ),
					'laatst'    => Klanten::dag( (string) get_user_meta( $u->ID, 'mrw_laatst_ingelogd', true ) ?: null ),
				);
			},
			self::teamleden()
		);
	}

	/** Blijft er na deze wijziging iemand over die instellingen kan beheren? */
	private static function nog_beheer_zonder( int $user_id ): bool {
		foreach ( self::teamleden() as $u ) {
			if ( $u->ID !== $user_id && $u->has_cap( 'mrw_beheer' ) ) {
				return true;
			}
		}
		return false;
	}

	/** @return \WP_User|\WP_Error */
	private static function ander_teamlid( \WP_User $user, int $id ) {
		$doel = get_userdata( $id );
		if ( ! $doel || ! Roles::is_team( $doel ) ) {
			return self::niet_gevonden( 'Dit teamlid' );
		}
		if ( $doel->ID === $user->ID ) {
			return self::weiger( 'mrw_eigen_account', 'Je eigen rol of toegang wijzig je niet zelf. Vraag een andere beheerder.', 400 );
		}
		if ( 'administrator' === self::rol_van( $doel ) ) {
			return self::weiger( 'mrw_wp_beheerder', 'Dit is een WordPress-beheerder. Dat account beheer je in WordPress zelf.', 400 );
		}
		return $doel;
	}

	/** @return true|\WP_Error */
	public static function zet_rol( \WP_User $user, int $id, string $rol ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		if ( ! isset( self::ROLLEN[ $rol ] ) ) {
			return self::ongeldig( array( 'rol' => 'Kies Medewerker of Beheerder.' ) );
		}
		$doel = self::ander_teamlid( $user, $id );
		if ( is_wp_error( $doel ) ) {
			return $doel;
		}
		if ( Roles::MEDEWERKER === $rol && ! self::nog_beheer_zonder( $doel->ID ) ) {
			return self::weiger( 'mrw_laatste_beheerder', 'Er moet minstens één beheerder overblijven.' );
		}
		$doel->set_role( $rol );
		return true;
	}

	/**
	 * Nieuw teamlid. Het wachtwoord kiest die persoon zelf via de herstel-link van WordPress.
	 *
	 * @param array<string,mixed> $d naam, email, rol
	 * @return array{id:int}|\WP_Error
	 */
	public static function nodig_teamlid_uit( \WP_User $user, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$fouten = array();
		$naam   = trim( sanitize_text_field( (string) ( $d['naam'] ?? '' ) ) );
		if ( '' === $naam ) {
			$fouten['naam'] = 'Vul een naam in.';
		} elseif ( mb_strlen( $naam ) > 80 ) {
			$fouten['naam'] = 'Maximaal 80 tekens.';
		}
		$email = strtolower( trim( sanitize_email( (string) ( $d['email'] ?? '' ) ) ) );
		if ( ! is_email( $email ) ) {
			$fouten['email'] = 'Vul een geldig e-mailadres in.';
		} elseif ( email_exists( $email ) ) {
			$fouten['email'] = 'Dit e-mailadres hoort al bij een account.';
		}
		$rol = (string) ( $d['rol'] ?? Roles::MEDEWERKER );
		if ( ! isset( self::ROLLEN[ $rol ] ) ) {
			$fouten['rol'] = 'Kies Medewerker of Beheerder.';
		}
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}
		$delen = explode( ' ', $naam, 2 );
		$id    = wp_insert_user(
			array(
				'user_login'   => sanitize_user( strstr( $email, '@', true ) . '-' . wp_generate_password( 4, false ), true ),
				'user_email'   => $email,
				'user_pass'    => wp_generate_password( 32 ),
				'display_name' => $naam,
				'first_name'   => $delen[0],
				'last_name'    => $delen[1] ?? '',
				'role'         => $rol,
			)
		);
		if ( is_wp_error( $id ) ) {
			return self::ongeldig( array( 'email' => $id->get_error_message() ) );
		}
		$nieuw = get_userdata( $id );
		$sleutel = get_password_reset_key( $nieuw );
		if ( ! is_wp_error( $sleutel ) ) {
			Mailer::stuur(
				$email,
				'Je account voor het portaal',
				'team-uitnodiging',
				array(
					'naam' => $delen[0],
					'door' => $user->first_name ?: $user->display_name,
					'rol'  => self::ROLLEN[ $rol ],
					'link' => network_site_url( 'wp-login.php?action=rp&key=' . rawurlencode( $sleutel ) . '&login=' . rawurlencode( $nieuw->user_login ), 'login' ),
				)
			);
		}
		update_user_meta( $id, 'mrw_uitgenodigd_op', current_time( 'mysql', true ) );
		return array( 'id' => (int) $id );
	}

	/** Toegang intrekken: geen portaalrol meer en overal uitgelogd. Het account (en zijn uren) blijft bestaan. @return true|\WP_Error */
	public static function trek_in( \WP_User $user, int $id ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$doel = self::ander_teamlid( $user, $id );
		if ( is_wp_error( $doel ) ) {
			return $doel;
		}
		if ( $doel->has_cap( 'mrw_beheer' ) && ! self::nog_beheer_zonder( $doel->ID ) ) {
			return self::weiger( 'mrw_laatste_beheerder', 'Er moet minstens één beheerder overblijven.' );
		}
		$doel->remove_role( Roles::MEDEWERKER );
		$doel->remove_role( Roles::BEHEERDER );
		\WP_Session_Tokens::get_instance( $doel->ID )->destroy_all();
		return true;
	}

	/* ------------------------------------------------------------------ E-mails & meldingen */

	/** @return array<string,string> */
	public static function email_waarden(): array {
		return array(
			'afzender'      => (string) get_option( 'mrw_portaal_afzender', '' ),
			'afzender_naam' => (string) get_option( 'mrw_portaal_afzender_naam', '' ),
			'team_melding'  => (string) get_option( 'mrw_portaal_team_melding', '' ),
			'telefoon'      => (string) get_option( 'mrw_portaal_telefoon', '' ),
		);
	}

	/** @return array<string,mixed>|null */
	public static function email( \WP_User $user ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		return array(
			'waarden'     => self::email_waarden(),
			'standaard'   => array(
				'afzender'      => \MrwPortaal\WhiteLabel\WhiteLabel::afzender( 'wordpress@' . wp_parse_url( home_url(), PHP_URL_HOST ) ),
				'afzender_naam' => \MrwPortaal\WhiteLabel\WhiteLabel::AFZENDER_NAAM,
				'telefoon'      => '085 004 3397',
			),
		);
	}

	/** @return true|\WP_Error */
	public static function bewaar_email( \WP_User $user, array $d ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$fouten = array();
		$set    = array();
		foreach ( array( 'afzender', 'team_melding' ) as $veld ) {
			if ( array_key_exists( $veld, $d ) ) {
				$w = strtolower( trim( sanitize_email( (string) $d[ $veld ] ) ) );
				if ( '' !== trim( (string) $d[ $veld ] ) && ! is_email( $w ) ) {
					$fouten[ $veld ] = 'Vul een geldig e-mailadres in, of laat het leeg.';
				}
				$set[ $veld ] = $w;
			}
		}
		if ( array_key_exists( 'afzender_naam', $d ) ) {
			$w = trim( sanitize_text_field( (string) $d['afzender_naam'] ) );
			if ( mb_strlen( $w ) > 60 ) {
				$fouten['afzender_naam'] = 'Maximaal 60 tekens.';
			}
			$set['afzender_naam'] = $w;
		}
		if ( array_key_exists( 'telefoon', $d ) ) {
			$w = trim( sanitize_text_field( (string) $d['telefoon'] ) );
			if ( '' !== $w && ! preg_match( '/^\+?[0-9 ()-]{6,20}$/', $w ) ) {
				$fouten['telefoon'] = 'Vul een telefoonnummer in zoals 085 004 3397.';
			}
			$set['telefoon'] = $w;
		}
		if ( $fouten ) {
			return self::ongeldig( $fouten );
		}
		foreach ( $set as $veld => $w ) {
			if ( '' === $w ) {
				delete_option( 'mrw_portaal_' . $veld );
			} else {
				update_option( 'mrw_portaal_' . $veld, $w, false );
			}
		}
		return true;
	}

	/* ------------------------------------------------------------------ Beveiliging */

	/** @return array<string,mixed>|null */
	public static function beveiliging( \WP_User $user ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		return array(
			'plugin'    => class_exists( '\Two_Factor_Core' ),
			'verplicht' => (bool) get_option( 'mrw_2fa_verplicht' ),
			'ik'        => self::twee_stap( $user->ID ),
			'team'      => self::team( $user ),
		);
	}

	/** 2FA verplicht voor het team. Alleen aan als de plugin draait en jij het zelf al gebruikt. @return true|\WP_Error */
	public static function zet_2fa_verplicht( \WP_User $user, bool $aan ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		if ( $aan && ! class_exists( '\Two_Factor_Core' ) ) {
			return self::weiger( 'mrw_2fa_plugin', 'Installeer en activeer eerst de plugin Two Factor. Anders kan niemand van het team meer inloggen.', 400 );
		}
		if ( $aan && ! self::twee_stap( $user->ID ) ) {
			return self::weiger( 'mrw_2fa_zelf', 'Stel eerst voor je eigen account tweestapsverificatie in (WordPress → Profiel).', 400 );
		}
		if ( $aan ) {
			update_option( 'mrw_2fa_verplicht', 1, false );
		} else {
			delete_option( 'mrw_2fa_verplicht' );
		}
		return true;
	}

	/** Een teamlid overal uitloggen. Bij jezelf blijft deze sessie open. @return true|\WP_Error */
	public static function log_uit( \WP_User $user, int $id ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$doel = get_userdata( $id );
		if ( ! $doel || ! Roles::is_team( $doel ) ) {
			return self::niet_gevonden( 'Dit teamlid' );
		}
		$tokens = \WP_Session_Tokens::get_instance( $doel->ID );
		if ( $doel->ID === $user->ID ) {
			$tokens->destroy_others( wp_get_session_token() );
		} else {
			$tokens->destroy_all();
		}
		return true;
	}

	/* ------------------------------------------------------------------ Koppelingen → Ochtendbriefing */

	public const BRIEFING_LOGIN = 'ochtendbriefing';

	/** Het briefing-account (rol mrw_briefing), als het er is. */
	/* ------------------------------------------------------------------ Checklist-sjablonen */

	/** @return array{sjablonen:array, max:int, max_punten:int}|null */
	public static function checklists( \WP_User $user ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		return array( 'sjablonen' => Sjablonen::alle(), 'max' => Sjablonen::MAX, 'max_punten' => Sjablonen::MAX_PUNTEN );
	}

	/** @return array|\WP_Error */
	public static function bewaar_sjabloon( \WP_User $user, int $id, array $d ) {
		return self::mag( $user ) ? Sjablonen::bewaar( $id, $d ) : self::verboden();
	}

	/** @return array|\WP_Error */
	public static function verwijder_sjabloon( \WP_User $user, int $id ) {
		return self::mag( $user ) ? Sjablonen::verwijder( $id ) : self::verboden();
	}

	public static function briefing_account(): ?\WP_User {
		$users = get_users( array( 'role' => Roles::BRIEFING, 'number' => 1, 'orderby' => 'ID' ) );
		return $users[0] ?? null;
	}

	/** @return array<string,mixed>|null */
	public static function briefing( \WP_User $user ): ?array {
		if ( ! self::mag( $user ) ) {
			return null;
		}
		$account   = self::briefing_account();
		$sleutels  = array();
		if ( $account ) {
			foreach ( \WP_Application_Passwords::get_user_application_passwords( $account->ID ) as $item ) {
				$sleutels[] = array(
					'uuid'       => $item['uuid'],
					'naam'       => $item['name'],
					'gemaakt'    => $item['created'] ? Tijd::datum( wp_date( 'Y-m-d', (int) $item['created'] ) ) : '',
					'gebruikt'   => $item['last_used'] ? Tijd::relatief( gmdate( 'Y-m-d H:i:s', (int) $item['last_used'] ) ) : 'nog niet',
				);
			}
		}
		$laatste   = Briefing::laatste_status();
		$gekozen   = array_map( 'intval', (array) get_option( Briefing::OPTIE_ONTVANGERS, array() ) );
		$ontvangers = array_map( static fn( $u ) => $u->ID, Briefing::ontvangers() );
		return array(
			'account'    => $account ? array( 'id' => $account->ID, 'login' => $account->user_login ) : null,
			'beschikbaar' => $account ? wp_is_application_passwords_available_for_user( $account ) : wp_is_application_passwords_available(),
			'sleutels'   => $sleutels,
			'site'       => home_url( '/' ),
			'api'        => rest_url( 'mrw/v1/' ),
			'laatste'    => $laatste ? array(
				'label'   => Tijd::datum( Tijd::lokaal( $laatste['tijd'] ) ) . ' om ' . Tijd::uur( $laatste['tijd'] ),
				'datum'   => $laatste['datum'],
				'gemaild' => (int) $laatste['gemaild'],
				'te_laat' => ( time() - strtotime( $laatste['tijd'] . ' UTC' ) ) > Briefing::UREN_TE_LAAT * HOUR_IN_SECONDS,
			) : null,
			'standaard'  => ! $gekozen,
			'ontvangers' => $ontvangers,
			'team'       => array_map( static fn( \WP_User $u ) => array( 'id' => $u->ID, 'naam' => $u->display_name, 'beheer' => $u->has_cap( 'mrw_beheer' ) ), self::teamleden() ),
		);
	}

	/** Maakt het briefing-account aan (zonder bruikbaar wachtwoord: inloggen kan alleen met een applicatiewachtwoord). @return true|\WP_Error */
	public static function maak_briefing_account( \WP_User $user ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		if ( self::briefing_account() ) {
			return true;
		}
		if ( username_exists( self::BRIEFING_LOGIN ) ) {
			return self::weiger( 'mrw_briefing_bestaat', 'Er bestaat al een gebruiker "' . self::BRIEFING_LOGIN . '" zonder briefing-rol. Pas die in WordPress aan of verwijder hem.' );
		}
		$host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$email = 'briefing@' . ( str_contains( $host, '.' ) ? $host : $host . '.local' );
		if ( email_exists( $email ) ) {
			$email = 'briefing+' . wp_generate_password( 6, false, false ) . '@' . ( str_contains( $host, '.' ) ? $host : $host . '.local' );
		}
		$id = wp_insert_user(
			array(
				'user_login'   => self::BRIEFING_LOGIN,
				'user_pass'    => wp_generate_password( 64, true, true ),
				'user_email'   => $email,
				'display_name' => 'Ochtendbriefing',
				'first_name'   => 'Ochtendbriefing',
				'role'         => Roles::BRIEFING,
			)
		);
		if ( is_wp_error( $id ) ) {
			return self::weiger( 'mrw_briefing_account', 'Het account kon niet worden aangemaakt: ' . $id->get_error_message(), 500 );
		}
		update_user_meta( $id, 'show_admin_bar_front', 'false' );
		return true;
	}

	/**
	 * Nieuw applicatiewachtwoord voor het briefing-account. Het wachtwoord komt één keer terug en wordt niet bewaard.
	 *
	 * @return array{wachtwoord:string, login:string}|\WP_Error
	 */
	public static function nieuwe_briefing_sleutel( \WP_User $user ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$account = self::briefing_account();
		if ( ! $account ) {
			return self::weiger( 'mrw_geen_account', 'Maak eerst het briefing-account aan.' );
		}
		if ( ! wp_is_application_passwords_available_for_user( $account ) ) {
			return self::weiger( 'mrw_geen_app_wachtwoorden', 'Applicatiewachtwoorden staan uit op deze site (ze werken alleen via https). Zet ze aan of gebruik https.', 400 );
		}
		if ( count( \WP_Application_Passwords::get_user_application_passwords( $account->ID ) ) >= 5 ) {
			return self::weiger( 'mrw_te_veel_sleutels', 'Er zijn al 5 sleutels. Trek eerst een oude in.' );
		}
		$res = \WP_Application_Passwords::create_new_application_password( $account->ID, array( 'name' => 'Ochtendbriefing ' . current_time( 'Y-m-d H:i' ) ) );
		if ( is_wp_error( $res ) ) {
			return self::weiger( 'mrw_sleutel', $res->get_error_message(), 500 );
		}
		return array( 'wachtwoord' => \WP_Application_Passwords::chunk_password( $res[0] ), 'login' => $account->user_login );
	}

	/** @return true|\WP_Error */
	public static function trek_briefing_sleutel_in( \WP_User $user, string $uuid ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$account = self::briefing_account();
		if ( ! $account || ! \WP_Application_Passwords::get_user_application_password( $account->ID, $uuid ) ) {
			return self::niet_gevonden( 'Deze sleutel' );
		}
		\WP_Application_Passwords::delete_application_password( $account->ID, $uuid );
		return true;
	}

	/**
	 * Wie krijgt de briefing per mail (E4)? Leeg = alle beheerders.
	 *
	 * @param int[] $ids
	 * @return true|\WP_Error
	 */
	public static function bewaar_ontvangers( \WP_User $user, array $ids ) {
		if ( ! self::mag( $user ) ) {
			return self::verboden();
		}
		$team = array_map( static fn( $u ) => $u->ID, self::teamleden() );
		$ids  = array_values( array_unique( array_map( 'intval', $ids ) ) );
		if ( array_diff( $ids, $team ) ) {
			return self::ongeldig( array( 'ontvangers' => 'Kies alleen mensen uit het team.' ) );
		}
		if ( $ids ) {
			update_option( Briefing::OPTIE_ONTVANGERS, $ids, false );
		} else {
			delete_option( Briefing::OPTIE_ONTVANGERS );
		}
		return true;
	}
}
