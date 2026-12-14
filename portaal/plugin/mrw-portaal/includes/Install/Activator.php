<?php
/**
 * Activeren en deactiveren.
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Install;

use MrwPortaal\Services\Bestanden;

defined( 'ABSPATH' ) || exit;

final class Activator {

	/** Standaardborden en -kolommen (PLAN.md §6): [sleutel, naam, klantlabel, eindstatus]. */
	public const BORDEN = array(
		'support'   => array(
			'naam'     => 'Support',
			'kolommen' => array(
				array( 'nieuw', 'Nieuw', 'Ontvangen', 0 ),
				array( 'ingepland', 'Ingepland', 'Ingepland', 0 ),
				array( 'bezig', 'Bezig', 'In behandeling', 0 ),
				array( 'wacht_op_klant', 'Wacht op klant', 'Wacht op jou', 0 ),
				array( 'opgelost', 'Opgelost', 'Opgelost', 1 ),
			),
		),
		'projecten' => array(
			'naam'     => 'Projecten',
			'kolommen' => array(
				array( 'intake', 'Intake', 'Intake', 0 ),
				array( 'design', 'Design', 'Design', 0 ),
				array( 'bouw', 'Bouw', 'Bouw', 0 ),
				array( 'feedback_klant', 'Feedback klant', 'Jouw feedback', 0 ),
				array( 'live', 'Live', 'Live', 0 ),
				array( 'nazorg', 'Nazorg', 'Nazorg', 0 ),
				array( 'afgerond', 'Afgerond', 'Afgerond', 1 ),
			),
		),
		'leads'     => array(
			'naam'     => 'Leads',
			'kolommen' => array(
				array( 'nieuw_binnen', 'Nieuw binnen', null, 0 ),
				array( 'contact_gelegd', 'Contact gelegd', null, 0 ),
				array( 'offerte_verstuurd', 'Offerte verstuurd', null, 0 ),
				array( 'gewonnen', 'Gewonnen', null, 1 ),
				array( 'verloren', 'Verloren', null, 1 ),
			),
		),
	);

	public static function activeer(): void {
		Schema::migreer();
		Roles::installeer();
		self::standaard_borden();
		Bestanden::bereid_opslag_voor();
		\MrwPortaal\Plugin::registreer_routes();
		\MrwPortaal\WhiteLabel\WhiteLabel::oude_rest_route();
		\MrwPortaal\WhiteLabel\WhiteLabel::schrijf_htaccess();
		\MrwPortaal\WhiteLabel\WhiteLabel::verwijder_core_bestanden();
		update_option( 'mrw_portaal_code_versie', MRW_PORTAAL_VERSIE, true );
	}

	public static function deactiveer(): void {
		flush_rewrite_rules();
	}

	/** Maakt ontbrekende borden en kolommen aan; bestaande blijven ongemoeid. */
	public static function standaard_borden(): void {
		global $wpdb;
		$borden   = Schema::tabel( 'borden' );
		$kolommen = Schema::tabel( 'kolommen' );

		foreach ( self::BORDEN as $sleutel => $bord ) {
			$bord_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $borden WHERE sleutel = %s", $sleutel ) );
			if ( $bord_id ) {
				continue;
			}
			$wpdb->insert( $borden, array( 'sleutel' => $sleutel, 'naam' => $bord['naam'] ) );
			$bord_id = (int) $wpdb->insert_id;
			foreach ( $bord['kolommen'] as $i => $k ) {
				$wpdb->insert(
					$kolommen,
					array(
						'bord_id'       => $bord_id,
						'sleutel'       => $k[0],
						'naam'          => $k[1],
						'klant_label'   => $k[2],
						'volgorde'      => $i,
						'is_eindstatus' => $k[3],
						'mail_klant'    => in_array( $k[0], array( 'wacht_op_klant', 'opgelost' ), true ) ? 1 : 0,
					)
				);
			}
		}
	}
}
