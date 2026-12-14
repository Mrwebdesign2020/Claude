<?php
/**
 * WP-CLI: wp mrw migrate | wp mrw seed --scenario=ontwerp
 *
 * @package MrwPortaal
 */

namespace MrwPortaal\Cli;

use MrwPortaal\Install\Activator;
use MrwPortaal\Install\Roles;
use MrwPortaal\Install\Schema;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Repositories\KlantRepository;

defined( 'ABSPATH' ) || exit;

final class Commands {

	/**
	 * Voert databasemigraties uit en zet rollen en standaardborden klaar.
	 *
	 * @subcommand migrate
	 */
	public function migrate(): void {
		delete_option( Schema::OPTIE_VERSIE );
		Activator::activeer();
		\WP_CLI::success( 'Database op versie ' . MRW_PORTAAL_DB_VERSIE . ', rollen en borden bijgewerkt.' );
	}

	/**
	 * Vult de database met de voorbeelddata uit het Figma-ontwerp (alle namen verzonnen).
	 *
	 * ## OPTIONS
	 *
	 * [--scenario=<scenario>]
	 * : Alleen 'ontwerp' bestaat.
	 * ---
	 * default: ontwerp
	 * ---
	 *
	 * [--forceer]
	 * : Ook draaien als de omgeving 'production' is.
	 *
	 * @param string[]             $args
	 * @param array<string,string> $opties
	 */
	public function seed( array $args, array $opties ): void {
		if ( 'production' === wp_get_environment_type() && ! isset( $opties['forceer'] ) ) {
			\WP_CLI::error( 'Dit is productie. Seeden alleen op lokaal of staging (of gebruik --forceer).' );
		}
		global $wpdb;
		if ( (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Schema::tabel( 'kaarten' ) ) > 0 ) {
			\WP_CLI::error( 'Er staan al kaarten in de database. Seed alleen op een lege installatie.' );
		}
		$telling = ( new Seeder() )->ontwerp();
		\WP_CLI::success( sprintf( 'Seed klaar: %d klanten, %d gebruikers, %d kaarten.', $telling['klanten'], $telling['gebruikers'], $telling['kaarten'] ) );
	}
}
