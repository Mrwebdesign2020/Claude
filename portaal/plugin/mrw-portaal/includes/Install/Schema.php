<?php
/**
 * Databaseschema en migraties (PLAN.md §5).
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Install;

defined( 'ABSPATH' ) || exit;

final class Schema {

	public const OPTIE_VERSIE = 'mrw_portaal_db_versie';

	/** Naam van een eigen tabel, inclusief WordPress-prefix. */
	public static function tabel( string $naam ): string {
		global $wpdb;
		return $wpdb->prefix . 'mrw_' . $naam;
	}

	/** Voert dbDelta uit als de opgeslagen versie achterloopt. */
	public static function migreer(): void {
		$huidig = (int) get_option( self::OPTIE_VERSIE, 0 );
		if ( $huidig >= MRW_PORTAAL_DB_VERSIE ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		foreach ( self::tabellen() as $sql ) {
			dbDelta( $sql );
		}
		if ( $huidig > 0 && $huidig < 2 ) {
			// v2 (T15): de klantmail per kolom. Tot nu toe kregen klanten mail bij "Wacht op klant" en "Opgelost".
			global $wpdb;
			$wpdb->query( 'UPDATE ' . self::tabel( 'kolommen' ) . " SET mail_klant = 1 WHERE sleutel IN ('wacht_op_klant', 'opgelost')" ); // phpcs:ignore WordPress.DB.PreparedSQL -- vaste query.
		}
		update_option( self::OPTIE_VERSIE, MRW_PORTAAL_DB_VERSIE, false );
	}

	/** @return string[] CREATE TABLE-statements in dbDelta-formaat. */
	public static function tabellen(): array {
		global $wpdb;
		$c = $wpdb->get_charset_collate();
		$t = array( self::class, 'tabel' );

		return array(
			"CREATE TABLE {$t('klanten')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  naam varchar(190) NOT NULL,
  kvk varchar(20) DEFAULT NULL,
  btw varchar(30) DEFAULT NULL,
  factuur_email varchar(190) DEFAULT NULL,
  status varchar(10) NOT NULL DEFAULT 'actief',
  uren_zichtbaar tinyint(1) NOT NULL DEFAULT 0,
  notities_intern longtext,
  aangemaakt_op datetime NOT NULL,
  gewijzigd_op datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status)
) $c;",
			"CREATE TABLE {$t('klant_contacten')} (
  user_id bigint(20) unsigned NOT NULL,
  klant_id bigint(20) unsigned NOT NULL,
  rol varchar(20) NOT NULL DEFAULT 'contact',
  ontvangt_mail tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY  (user_id),
  KEY klant_id (klant_id)
) $c;",
			"CREATE TABLE {$t('websites')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  klant_id bigint(20) unsigned NOT NULL,
  domein varchar(190) NOT NULL,
  omgeving varchar(20) NOT NULL DEFAULT 'productie',
  hosting varchar(100) DEFAULT NULL,
  cms_versie varchar(30) DEFAULT NULL,
  notities_intern longtext,
  wachtwoord_link varchar(255) DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY klant_id (klant_id)
) $c;",
			"CREATE TABLE {$t('contracten')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  klant_id bigint(20) unsigned NOT NULL,
  naam varchar(100) NOT NULL,
  uren_per_maand decimal(5,2) NOT NULL DEFAULT 0.00,
  reactietijd_uren int(11) DEFAULT NULL,
  prioriteitsgewicht tinyint(4) NOT NULL DEFAULT 0,
  start_op date DEFAULT NULL,
  eind_op date DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY klant_id (klant_id)
) $c;",
			"CREATE TABLE {$t('borden')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  sleutel varchar(20) NOT NULL,
  naam varchar(100) NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY sleutel (sleutel)
) $c;",
			"CREATE TABLE {$t('kolommen')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  bord_id bigint(20) unsigned NOT NULL,
  sleutel varchar(40) NOT NULL,
  naam varchar(100) NOT NULL,
  klant_label varchar(100) DEFAULT NULL,
  volgorde int(11) NOT NULL DEFAULT 0,
  is_eindstatus tinyint(1) NOT NULL DEFAULT 0,
  mail_klant tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY bord_id (bord_id)
) $c;",
			"CREATE TABLE {$t('kaarten')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  nummer varchar(20) NOT NULL,
  type varchar(10) NOT NULL,
  bord_id bigint(20) unsigned NOT NULL,
  kolom_id bigint(20) unsigned NOT NULL,
  volgorde double NOT NULL DEFAULT 0,
  klant_id bigint(20) unsigned DEFAULT NULL,
  website_id bigint(20) unsigned DEFAULT NULL,
  parent_id bigint(20) unsigned DEFAULT NULL,
  titel varchar(255) NOT NULL,
  omschrijving longtext,
  subtype varchar(40) DEFAULT NULL,
  velden longtext,
  klant_urgentie varchar(10) DEFAULT NULL,
  prioriteit varchar(2) DEFAULT NULL,
  ai_prioriteit varchar(2) DEFAULT NULL,
  ai_toelichting text,
  ai_beoordeeld_op datetime DEFAULT NULL,
  deadline date DEFAULT NULL,
  uren_begroot decimal(7,2) DEFAULT NULL,
  zichtbaar_voor_klant tinyint(1) NOT NULL DEFAULT 0,
  wacht_op_klant_sinds datetime DEFAULT NULL,
  aangemaakt_door bigint(20) unsigned NOT NULL DEFAULT 0,
  aangemaakt_op datetime NOT NULL,
  gewijzigd_op datetime NOT NULL,
  gesloten_op datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY nummer (nummer),
  KEY bord_kolom (bord_id,kolom_id,volgorde),
  KEY klant_type (klant_id,type),
  KEY type_gesloten (type,gesloten_op)
) $c;",
			"CREATE TABLE {$t('kaart_toewijzingen')} (
  kaart_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  PRIMARY KEY  (kaart_id,user_id),
  KEY user_id (user_id)
) $c;",
			"CREATE TABLE {$t('labels')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  bord_id bigint(20) unsigned NOT NULL,
  naam varchar(60) NOT NULL,
  kleur varchar(20) NOT NULL DEFAULT 'neutraal',
  PRIMARY KEY  (id),
  KEY bord_id (bord_id)
) $c;",
			"CREATE TABLE {$t('kaart_labels')} (
  kaart_id bigint(20) unsigned NOT NULL,
  label_id bigint(20) unsigned NOT NULL,
  PRIMARY KEY  (kaart_id,label_id)
) $c;",
			"CREATE TABLE {$t('checklist_items')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kaart_id bigint(20) unsigned NOT NULL,
  tekst varchar(255) NOT NULL,
  gedaan tinyint(1) NOT NULL DEFAULT 0,
  volgorde int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY kaart_id (kaart_id)
) $c;",
			"CREATE TABLE {$t('berichten')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kaart_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  zichtbaarheid varchar(10) NOT NULL DEFAULT 'intern',
  inhoud longtext NOT NULL,
  aangemaakt_op datetime NOT NULL,
  bewerkt_op datetime DEFAULT NULL,
  bron varchar(20) DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY kaart_id (kaart_id)
) $c;",
			"CREATE TABLE {$t('concepten')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kaart_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  tekst longtext,
  kolom varchar(40) DEFAULT NULL,
  bron varchar(20) NOT NULL DEFAULT 'claude',
  aangemaakt_op datetime NOT NULL,
  gewijzigd_op datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY kaart_id (kaart_id)
) $c;",
			"CREATE TABLE {$t('bijlagen')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kaart_id bigint(20) unsigned DEFAULT NULL,
  bericht_id bigint(20) unsigned DEFAULT NULL,
  geupload_door bigint(20) unsigned NOT NULL,
  bestandsnaam_origineel varchar(255) NOT NULL,
  opslag_pad varchar(255) NOT NULL,
  mime varchar(100) NOT NULL,
  bytes bigint(20) unsigned NOT NULL DEFAULT 0,
  sha256 char(64) NOT NULL,
  zichtbaarheid varchar(10) NOT NULL DEFAULT 'klant',
  aangemaakt_op datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY kaart_id (kaart_id)
) $c;",
			"CREATE TABLE {$t('tijdregels')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kaart_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  start_op datetime NOT NULL,
  eind_op datetime DEFAULT NULL,
  minuten int(11) DEFAULT NULL,
  omschrijving varchar(500) NOT NULL DEFAULT '',
  factureerbaar tinyint(1) NOT NULL DEFAULT 1,
  bron varchar(10) NOT NULL DEFAULT 'timer',
  gefactureerd_op datetime DEFAULT NULL,
  loopt_user_id bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY een_timer_per_persoon (loopt_user_id),
  KEY kaart_id (kaart_id),
  KEY user_start (user_id,start_op)
) $c;",
			"CREATE TABLE {$t('activiteit')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kaart_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned DEFAULT NULL,
  actie varchar(40) NOT NULL,
  data longtext,
  aangemaakt_op datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY kaart_id (kaart_id)
) $c;",
			"CREATE TABLE {$t('briefings')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  datum date NOT NULL,
  inhoud_md longtext NOT NULL,
  samenvatting longtext,
  dagplan longtext,
  aangemaakt_op datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY datum (datum)
) $c;",
			"CREATE TABLE {$t('lead_inzendingen')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  bron varchar(60) NOT NULL,
  payload longtext NOT NULL,
  kaart_id bigint(20) unsigned DEFAULT NULL,
  status varchar(10) NOT NULL DEFAULT 'verwerkt',
  ontvangen_op datetime NOT NULL,
  PRIMARY KEY  (id)
) $c;",
			"CREATE TABLE {$t('inlogtokens')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  token_hash char(64) NOT NULL,
  code_hash char(64) NOT NULL,
  pogingen tinyint(4) NOT NULL DEFAULT 0,
  verloopt_op datetime NOT NULL,
  gebruikt_op datetime DEFAULT NULL,
  ip varchar(45) DEFAULT NULL,
  aangemaakt_op datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token_hash (token_hash),
  KEY user_id (user_id)
) $c;",
		);
	}
}
