<?php
namespace Relaunch\Migrate;

defined( 'ABSPATH' ) || exit;

/**
 * Remembers what became what: old store ID → new store ID, per type, per run.
 *
 * A rerun looks things up here and updates instead of duplicating. Undo deletes the rows
 * a run created (created = 1) and nothing else. Rows a run only matched to something that
 * already existed (created = 0) are forgotten on undo, never deleted.
 *
 * Types: cat, tag, attribute, term, product, variation, image.
 */
class IdMap {

	const DB_VERSION = '1';

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'relaunch_map';
	}

	public static function install() {
		if ( get_option( 'relaunch_db_version' ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE $table (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				run_id varchar(20) NOT NULL,
				type varchar(20) NOT NULL,
				old_key varchar(191) NOT NULL,
				new_id bigint(20) unsigned NOT NULL,
				created tinyint(1) NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				UNIQUE KEY type_old (type, old_key),
				KEY run_type (run_id, type)
			) $charset;"
		);
		update_option( 'relaunch_db_version', self::DB_VERSION, false );
	}

	public static function get( $type, $old_key ) {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT new_id FROM ' . self::table() . ' WHERE type = %s AND old_key = %s', $type, (string) $old_key ) ); // phpcs:ignore
		return $id ? (int) $id : 0;
	}

	/**
	 * Many at once: old key => new id.
	 */
	public static function get_many( $type, array $old_keys ) {
		global $wpdb;
		if ( ! $old_keys ) {
			return array();
		}
		$old_keys = array_map( 'strval', array_values( array_unique( $old_keys ) ) );
		$in       = implode( ',', array_fill( 0, count( $old_keys ), '%s' ) );
		$rows     = $wpdb->get_results( $wpdb->prepare( 'SELECT old_key, new_id FROM ' . self::table() . " WHERE type = %s AND old_key IN ($in)", array_merge( array( $type ), $old_keys ) ), ARRAY_A ); // phpcs:ignore
		return array_map( 'intval', array_column( $rows, 'new_id', 'old_key' ) );
	}

	public static function set( $run_id, $type, $old_key, $new_id, $created ) {
		global $wpdb;
		$wpdb->query( // phpcs:ignore
			$wpdb->prepare(
				'INSERT INTO ' . self::table() . ' (run_id, type, old_key, new_id, created) VALUES (%s, %s, %s, %d, %d)
				ON DUPLICATE KEY UPDATE new_id = VALUES(new_id)', // keeps the run that first made it
				$run_id,
				$type,
				(string) $old_key,
				$new_id,
				$created ? 1 : 0
			)
		);
	}

	public static function forget( $type, $old_key ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'type' => $type, 'old_key' => (string) $old_key ) ); // phpcs:ignore
	}

	/**
	 * Rows of one run, a batch at a time.
	 */
	public static function rows( $run_id, $type, $created_only, $limit ) {
		global $wpdb;
		return $wpdb->get_results( // phpcs:ignore
			$wpdb->prepare(
				'SELECT id, old_key, new_id, created FROM ' . self::table() . ' WHERE run_id = %s AND type = %s' . ( $created_only ? ' AND created = 1' : '' ) . ' ORDER BY id DESC LIMIT %d',
				$run_id,
				$type,
				$limit
			),
			ARRAY_A
		);
	}

	public static function delete_rows( array $ids ) {
		global $wpdb;
		if ( ! $ids ) {
			return;
		}
		$ids = array_map( 'intval', $ids );
		$wpdb->query( 'DELETE FROM ' . self::table() . ' WHERE id IN (' . implode( ',', $ids ) . ')' ); // phpcs:ignore
	}

	/**
	 * type => [created, matched] for one run.
	 */
	public static function counts( $run_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT type, SUM(created) c, COUNT(*) n FROM ' . self::table() . ' WHERE run_id = %s GROUP BY type', $run_id ), ARRAY_A ); // phpcs:ignore
		$out  = array();
		foreach ( $rows as $r ) {
			$out[ $r['type'] ] = array( 'created' => (int) $r['c'], 'matched' => (int) $r['n'] - (int) $r['c'] );
		}
		return $out;
	}

	public static function count_run( $run_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE run_id = %s', $run_id ) ); // phpcs:ignore
	}
}
