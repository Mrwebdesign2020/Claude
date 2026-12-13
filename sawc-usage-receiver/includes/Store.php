<?php
/**
 * The reports table: one row per received report. No IP addresses are stored.
 * Reports older than a year are deleted every day.
 *
 * @package SawcUsageReceiver
 */

namespace SawcUsageReceiver;

defined( 'ABSPATH' ) || exit;

/**
 * Reading and writing reports.
 */
final class Store {

	/** Schema version of the table. */
	private const DB_VERSION = '1';

	/** Daily cron hook that deletes old reports. */
	public const PURGE = 'sawc_ur_purge';

	/** Days a report is kept. */
	public const KEEP_DAYS = 365;

	/**
	 * Table name.
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sawc_usage_reports';
	}

	/**
	 * Creates or updates the table and schedules the clean-up. Runs on activation.
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				install_id char(36) NOT NULL,
				received datetime NOT NULL,
				plugin_version varchar(20) NOT NULL DEFAULT '',
				payload longtext NOT NULL,
				PRIMARY KEY  (id),
				KEY install_received (install_id, received),
				KEY received (received)
			) {$charset};"
		);
		update_option( 'sawc_ur_db_version', self::DB_VERSION, false );

		if ( ! wp_next_scheduled( self::PURGE ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::PURGE );
		}
	}

	/**
	 * Installs the table when the plugin was updated or copied in without activation.
	 */
	public static function maybe_upgrade(): void {
		if ( self::DB_VERSION !== get_option( 'sawc_ur_db_version' ) ) {
			self::install();
		}
	}

	/**
	 * Stores a cleaned report.
	 *
	 * @param array<string, mixed> $report Report from Clean::report().
	 */
	public static function insert( array $report ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- own table.
		return (bool) $wpdb->insert(
			self::table(),
			array(
				'install_id'     => $report['install_id'],
				'received'       => gmdate( 'Y-m-d H:i:s' ),
				'plugin_version' => $report['env']['plugin'],
				'payload'        => wp_json_encode( $report ),
			),
			array( '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Whether this install already reported in the last few hours.
	 *
	 * @param string $install_id Install ID.
	 * @param int    $hours      Hours.
	 */
	public static function recent( string $install_id, int $hours ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table, must be fresh.
		$found = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE install_id = %s AND received > %s LIMIT 1',
				self::table(),
				$install_id,
				gmdate( 'Y-m-d H:i:s', time() - $hours * HOUR_IN_SECONDS )
			)
		);
		return null !== $found;
	}

	/**
	 * Reports received in the last $days days.
	 *
	 * @param int $days Days.
	 * @return array<int, array<string, mixed>>
	 */
	public static function since( int $days ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT received, payload FROM %i WHERE received >= %s ORDER BY id',
				self::table(),
				gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS )
			),
			ARRAY_A
		);
		return self::decode( (array) $rows );
	}

	/**
	 * The latest report of each install that reported in the last $days days.
	 *
	 * @param int $days Days.
	 * @return array<int, array<string, mixed>>
	 */
	public static function latest( int $days ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT r.received, r.payload FROM %i r
				INNER JOIN ( SELECT MAX(id) AS id FROM %i WHERE received >= %s GROUP BY install_id ) l ON l.id = r.id
				ORDER BY r.received DESC',
				self::table(),
				self::table(),
				gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS )
			),
			ARRAY_A
		);
		return self::decode( (array) $rows );
	}

	/**
	 * Installs that reported, per week, for the last $weeks weeks (oldest first).
	 *
	 * @param int $weeks Weeks.
	 * @return array<string, int> Monday of the week (Y-m-d) => installs.
	 */
	public static function weekly( int $weeks ): array {
		global $wpdb;
		$from = strtotime( 'monday this week', time() ) - ( $weeks - 1 ) * WEEK_IN_SECONDS;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT DATE( DATE_SUB( received, INTERVAL WEEKDAY( received ) DAY ) ) AS week, COUNT( DISTINCT install_id ) AS installs
				FROM %i WHERE received >= %s GROUP BY week',
				self::table(),
				gmdate( 'Y-m-d 00:00:00', $from )
			),
			ARRAY_A
		);
		$out  = array();
		for ( $i = 0; $i < $weeks; $i++ ) {
			$out[ gmdate( 'Y-m-d', $from + $i * WEEK_IN_SECONDS ) ] = 0;
		}
		foreach ( (array) $rows as $row ) {
			if ( isset( $out[ $row['week'] ] ) ) {
				$out[ $row['week'] ] = (int) $row['installs'];
			}
		}
		return $out;
	}

	/**
	 * Number of stored reports.
	 */
	public static function total(): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', self::table() ) );
	}

	/**
	 * Deletes reports older than KEEP_DAYS. Runs daily.
	 */
	public static function purge(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE received < %s',
				self::table(),
				gmdate( 'Y-m-d H:i:s', time() - self::KEEP_DAYS * DAY_IN_SECONDS )
			)
		);
	}

	/**
	 * Decodes stored rows into reports with their received time.
	 *
	 * @param array<int, array<string, string>> $rows Rows.
	 * @return array<int, array<string, mixed>>
	 */
	private static function decode( array $rows ): array {
		$reports = array();
		foreach ( $rows as $row ) {
			$report = json_decode( (string) $row['payload'], true );
			if ( is_array( $report ) ) {
				$report['received'] = (string) $row['received'];
				$reports[]          = $report;
			}
		}
		return $reports;
	}
}
