<?php
/**
 * The Usage page in wp-admin: the figures from the received reports, and a CSV export.
 *
 * @package SawcUsageReceiver
 */

namespace SawcUsageReceiver;

defined( 'ABSPATH' ) || exit;

/**
 * The reports page.
 */
final class Reports {

	private const SLUG   = 'sawc-usage';
	private const EXPORT = 'sawc_ur_export';

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_' . self::EXPORT, array( $this, 'export' ) );
	}

	/**
	 * Adds the Usage page.
	 */
	public function menu(): void {
		$hook = add_menu_page(
			__( 'Simplified Admin usage', 'sawc-usage-receiver' ),
			__( 'Usage', 'sawc-usage-receiver' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-chart-bar',
			3
		);
		if ( $hook ) {
			add_action( 'admin_head-' . $hook, array( $this, 'styles' ) );
		}
	}

	/**
	 * Period in days from the URL: 7, 30 or 90.
	 */
	private static function days(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the period shown.
		$days = absint( wp_unslash( $_GET['days'] ?? 30 ) );
		return in_array( $days, array( 7, 30, 90 ), true ) ? $days : 30;
	}

	/**
	 * Screen names.
	 *
	 * @return array<string, string>
	 */
	private static function screens(): array {
		return array(
			'home'       => __( 'Dashboard', 'sawc-usage-receiver' ),
			'orders'     => __( 'Orders list', 'sawc-usage-receiver' ),
			'order'      => __( 'Order screen', 'sawc-usage-receiver' ),
			'products'   => __( 'Products list', 'sawc-usage-receiver' ),
			'product'    => __( 'Product screen', 'sawc-usage-receiver' ),
			'variations' => __( 'Variations editor', 'sawc-usage-receiver' ),
			'settings'   => __( 'Settings', 'sawc-usage-receiver' ),
		);
	}

	/**
	 * Classic switch names.
	 *
	 * @return array<string, string>
	 */
	private static function switches(): array {
		return array(
			'full_menu'  => __( 'Full WordPress menu', 'sawc-usage-receiver' ),
			'product'    => __( 'Classic product screen', 'sawc-usage-receiver' ),
			'variations' => __( 'Classic variations', 'sawc-usage-receiver' ),
			'orders'     => __( 'Classic order screens', 'sawc-usage-receiver' ),
		);
	}

	/**
	 * Page styles.
	 */
	public function styles(): void {
		?>
		<style>
			.sawc-ur { max-width: 1200px; }
			.sawc-ur__top { display: flex; flex-wrap: wrap; gap: 12px 24px; align-items: center; margin: 12px 0 20px; }
			.sawc-ur__endpoint code { user-select: all; }
			.sawc-ur__tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 20px; }
			.sawc-ur__tile, .sawc-ur__card { background: #fff; border: 1px solid #dcdcde; border-radius: 8px; padding: 16px; }
			.sawc-ur__tile-label { color: #50575e; margin: 0 0 4px; }
			.sawc-ur__tile-value { font-size: 28px; font-weight: 600; line-height: 1.2; margin: 0; }
			.sawc-ur__tile-note { color: #50575e; margin: 4px 0 0; }
			.sawc-ur__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 16px; }
			.sawc-ur__card h2 { font-size: 14px; margin: 0 0 4px; }
			.sawc-ur__card p.description { margin: 0 0 12px; }
			.sawc-ur__table { width: 100%; border-collapse: collapse; }
			.sawc-ur__env .sawc-ur__table tbody th { white-space: nowrap; }
			.sawc-ur__table th, .sawc-ur__table td { text-align: start; padding: 6px 4px; border-top: 1px solid #f0f0f1; vertical-align: middle; }
			.sawc-ur__table thead th { border-top: 0; color: #50575e; font-weight: 400; }
			.sawc-ur__table .num { text-align: end; white-space: nowrap; font-variant-numeric: tabular-nums; }
			.sawc-ur__bar { display: block; height: 8px; min-width: 2px; border-radius: 0 4px 4px 0; background: #2271b1; }
			.sawc-ur__barcell { width: 35%; }
			.sawc-ur__empty { color: #50575e; }
			.sawc-ur__env { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; }
			.sawc-ur__env h3 { font-size: 13px; margin: 0 0 4px; }
		</style>
		<?php
	}

	/**
	 * A table of counts with bars.
	 *
	 * @param array<string, int>    $counts Counts, largest first.
	 * @param array<string, string> $labels Display names by key.
	 * @param int|null              $of     Total for a percentage, or null.
	 * @param string                $head   Name of the value column.
	 */
	private static function table( array $counts, array $labels = array(), ?int $of = null, string $head = '' ): void {
		if ( ! $counts ) {
			echo '<p class="sawc-ur__empty">' . esc_html__( 'Nothing yet.', 'sawc-usage-receiver' ) . '</p>';
			return;
		}
		$max = max( 1, max( $counts ) );
		echo '<table class="sawc-ur__table">';
		if ( '' !== $head ) {
			echo '<thead><tr><th scope="col"></th><th scope="col"><span class="screen-reader-text">' . esc_html__( 'Bar', 'sawc-usage-receiver' ) . '</span></th><th scope="col" class="num">' . esc_html( $head ) . '</th></tr></thead>';
		}
		echo '<tbody>';
		foreach ( $counts as $key => $count ) {
			$label = $labels[ $key ] ?? (string) $key;
			$value = number_format_i18n( $count );
			if ( $of ) {
				$value .= ' (' . number_format_i18n( 100 * $count / $of ) . '%)';
			}
			printf(
				'<tr><th scope="row">%1$s</th><td class="sawc-ur__barcell" aria-hidden="true">%2$s</td><td class="num">%3$s</td></tr>',
				esc_html( $label ),
				$count > 0 ? '<span class="sawc-ur__bar" style="width:' . esc_attr( (string) round( 100 * $count / $max, 1 ) ) . '%"></span>' : '',
				esc_html( $value )
			);
		}
		echo '</tbody></table>';
	}

	/**
	 * Page markup.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$days     = self::days();
		$latest   = Store::latest( $days );
		$period   = Store::since( $days );
		$installs = count( $latest );
		$setup    = Aggregate::setup( $period );
		$errors   = Aggregate::sums( $period, 'errors' );
		$screens  = Aggregate::reach( $period, 'screens' );
		$opens    = Aggregate::sums( $period, 'screens' );
		$switches = Aggregate::sums( $period, 'switches' );
		$classic  = Aggregate::classic( $latest );
		$weekly   = Store::weekly( 8 );
		?>
		<div class="wrap sawc-ur">
			<h1><?php esc_html_e( 'Simplified Admin usage', 'sawc-usage-receiver' ); ?></h1>

			<div class="sawc-ur__top">
				<form method="get">
					<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
					<label for="sawc-ur-days"><?php esc_html_e( 'Period', 'sawc-usage-receiver' ); ?></label>
					<select id="sawc-ur-days" name="days" onchange="this.form.submit()">
						<?php foreach ( array( 7, 30, 90 ) as $option ) : ?>
							<option value="<?php echo esc_attr( (string) $option ); ?>" <?php selected( $days, $option ); ?>>
								<?php
								/* translators: %d: number of days. */
								echo esc_html( sprintf( _n( 'Last %d day', 'Last %d days', $option, 'sawc-usage-receiver' ), $option ) );
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<noscript><button class="button"><?php esc_html_e( 'Show', 'sawc-usage-receiver' ); ?></button></noscript>
				</form>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::EXPORT . '&days=' . $days ), self::EXPORT ) ); ?>"><?php esc_html_e( 'Export CSV', 'sawc-usage-receiver' ); ?></a>
				<p class="sawc-ur__endpoint">
					<?php esc_html_e( 'Endpoint for SAWC_USAGE_ENDPOINT:', 'sawc-usage-receiver' ); ?>
					<code><?php echo esc_html( Endpoint::url() ); ?></code>
				</p>
			</div>

			<div class="sawc-ur__tiles">
				<div class="sawc-ur__tile">
					<p class="sawc-ur__tile-label"><?php esc_html_e( 'Stores reporting', 'sawc-usage-receiver' ); ?></p>
					<p class="sawc-ur__tile-value"><?php echo esc_html( number_format_i18n( $installs ) ); ?></p>
				</div>
				<div class="sawc-ur__tile">
					<p class="sawc-ur__tile-label"><?php esc_html_e( 'Time to set up a variable product', 'sawc-usage-receiver' ); ?></p>
					<p class="sawc-ur__tile-value">
						<?php
						echo null === $setup['median'] ? '–' : esc_html(
							/* translators: %d: minutes. */
							sprintf( _n( '%d min', '%d min', $setup['median'], 'sawc-usage-receiver' ), $setup['median'] )
						);
						?>
					</p>
					<p class="sawc-ur__tile-note">
						<?php
						/* translators: %d: number of products. */
						echo esc_html( sprintf( _n( 'median of %d new product', 'median of %d new products', $setup['count'], 'sawc-usage-receiver' ), $setup['count'] ) );
						?>
					</p>
				</div>
				<div class="sawc-ur__tile">
					<p class="sawc-ur__tile-label"><?php esc_html_e( 'Failed saves', 'sawc-usage-receiver' ); ?></p>
					<p class="sawc-ur__tile-value"><?php echo esc_html( number_format_i18n( array_sum( $errors ) ) ); ?></p>
				</div>
				<div class="sawc-ur__tile">
					<p class="sawc-ur__tile-label"><?php esc_html_e( 'Reports stored', 'sawc-usage-receiver' ); ?></p>
					<p class="sawc-ur__tile-value"><?php echo esc_html( number_format_i18n( Store::total() ) ); ?></p>
					<p class="sawc-ur__tile-note">
						<?php
						/* translators: %d: number of days. */
						echo esc_html( sprintf( __( 'kept for %d days', 'sawc-usage-receiver' ), Store::KEEP_DAYS ) );
						?>
					</p>
				</div>
			</div>

			<div class="sawc-ur__grid">
				<section class="sawc-ur__card">
					<h2><?php esc_html_e( 'Screens', 'sawc-usage-receiver' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Stores that opened each screen at least once in the period.', 'sawc-usage-receiver' ); ?></p>
					<?php self::table( $screens, self::screens(), $installs, __( 'Stores', 'sawc-usage-receiver' ) ); ?>
				</section>

				<section class="sawc-ur__card">
					<h2><?php esc_html_e( 'Screen opens', 'sawc-usage-receiver' ); ?></h2>
					<p class="description"><?php esc_html_e( 'How often each screen was opened, all stores together.', 'sawc-usage-receiver' ); ?></p>
					<?php self::table( $opens, self::screens(), null, __( 'Opens', 'sawc-usage-receiver' ) ); ?>
				</section>

				<section class="sawc-ur__card">
					<h2><?php esc_html_e( 'Back to classic', 'sawc-usage-receiver' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Users on a classic screen or the full menu now, and switches in the period. High numbers point at what gets in the way.', 'sawc-usage-receiver' ); ?></p>
					<table class="sawc-ur__table">
						<thead>
							<tr>
								<th scope="col"></th>
								<th scope="col" class="num"><?php esc_html_e( 'Stores', 'sawc-usage-receiver' ); ?></th>
								<th scope="col" class="num"><?php esc_html_e( 'Users now', 'sawc-usage-receiver' ); ?></th>
								<th scope="col" class="num"><?php esc_html_e( 'Switched', 'sawc-usage-receiver' ); ?></th>
								<th scope="col" class="num"><?php esc_html_e( 'Back', 'sawc-usage-receiver' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( self::switches() as $key => $label ) : ?>
								<tr>
									<th scope="row"><?php echo esc_html( $label ); ?></th>
									<td class="num"><?php echo esc_html( number_format_i18n( $classic[ $key ]['installs'] ) ); ?></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $classic[ $key ]['users'] ) ); ?></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $switches[ 'to_classic.' . $key ] ?? 0 ) ); ?></td>
									<td class="num"><?php echo esc_html( number_format_i18n( $switches[ 'to_simplified.' . $key ] ?? 0 ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</section>

				<section class="sawc-ur__card">
					<h2><?php esc_html_e( 'Failed saves', 'sawc-usage-receiver' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Endpoint and HTTP status, all stores together.', 'sawc-usage-receiver' ); ?></p>
					<?php self::table( $errors, array(), null, __( 'Count', 'sawc-usage-receiver' ) ); ?>
				</section>

				<section class="sawc-ur__card">
					<h2><?php esc_html_e( 'Stores per week', 'sawc-usage-receiver' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Stores that sent a report, by week (starting Monday).', 'sawc-usage-receiver' ); ?></p>
					<?php
					$weeks = array();
					foreach ( $weekly as $monday => $count ) {
						$weeks[ wp_date( 'j M', (int) strtotime( $monday . ' 12:00:00 UTC' ) ) ] = $count;
					}
					self::table( $weeks );
					?>
				</section>

				<section class="sawc-ur__card">
					<h2><?php esc_html_e( 'Other plugins', 'sawc-usage-receiver' ); ?></h2>
					<p class="description"><?php esc_html_e( 'The 30 most common, to decide what to test compatibility with first.', 'sawc-usage-receiver' ); ?></p>
					<?php self::table( Aggregate::plugins( $latest ), array(), $installs, __( 'Stores', 'sawc-usage-receiver' ) ); ?>
				</section>
			</div>

			<h2><?php esc_html_e( 'Stores', 'sawc-usage-receiver' ); ?></h2>
			<div class="sawc-ur__card">
				<div class="sawc-ur__env">
					<?php
					$fields = array(
						'plugin'                  => __( 'Plugin version', 'sawc-usage-receiver' ),
						'wp'                      => __( 'WordPress', 'sawc-usage-receiver' ),
						'wc'                      => __( 'WooCommerce', 'sawc-usage-receiver' ),
						'php'                     => __( 'PHP', 'sawc-usage-receiver' ),
						'locale'                  => __( 'Language', 'sawc-usage-receiver' ),
						'hpos'                    => __( 'HPOS', 'sawc-usage-receiver' ),
						'block_theme'             => __( 'Block theme', 'sawc-usage-receiver' ),
						'products'                => __( 'Products', 'sawc-usage-receiver' ),
						'variable'                => __( 'Variable products', 'sawc-usage-receiver' ),
						'orders_30d'              => __( 'Orders in 30 days', 'sawc-usage-receiver' ),
						'settings.menu'           => __( 'Simplified menu on', 'sawc-usage-receiver' ),
						'settings.branding'       => __( 'Branding on', 'sawc-usage-receiver' ),
						'settings.swatches'       => __( 'Swatches on', 'sawc-usage-receiver' ),
						'settings.other_swatches' => __( 'Other swatch plugin', 'sawc-usage-receiver' ),
					);
					foreach ( $fields as $path => $label ) {
						echo '<div><h3>' . esc_html( $label ) . '</h3>';
						self::table( Aggregate::distribution( $latest, $path ), array(), $installs );
						echo '</div>';
					}
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Downloads the latest report of each store as CSV.
	 */
	public function export(): void {
		check_admin_referer( self::EXPORT );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'sawc-usage-receiver' ), 403 );
		}
		$days   = self::days();
		$latest = Store::latest( $days );
		$period = Store::since( $days );

		$opens = array();
		foreach ( $period as $report ) {
			foreach ( (array) ( $report['usage']['screens'] ?? array() ) as $screen => $count ) {
				$opens[ $report['install_id'] ][ $screen ] = ( $opens[ $report['install_id'] ][ $screen ] ?? 0 ) + (int) $count;
			}
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="simplified-admin-usage-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out     = fopen( 'php://output', 'w' );
		$screens = array_keys( self::screens() );
		$head    = array( 'install_id', 'last_report', 'plugin', 'wp', 'wc', 'php', 'locale', 'hpos', 'block_theme', 'products', 'variable', 'orders_30d', 'menu', 'branding', 'swatches' );
		foreach ( $screens as $screen ) {
			$head[] = 'opens_' . $screen;
		}
		$head[] = 'plugins';
		fputcsv( $out, $head, ',', '"', '' );

		foreach ( $latest as $report ) {
			$env = $report['env'];
			$row = array(
				$report['install_id'],
				$report['received'],
				$env['plugin'],
				$env['wp'],
				$env['wc'],
				$env['php'],
				$env['locale'],
				$env['hpos'] ? 1 : 0,
				$env['block_theme'] ? 1 : 0,
				$env['products'],
				$env['variable'],
				$env['orders_30d'],
				$env['settings']['menu'] ? 1 : 0,
				$env['settings']['branding'] ? 1 : 0,
				$env['settings']['swatches'] ? 1 : 0,
			);
			foreach ( $screens as $screen ) {
				$row[] = $opens[ $report['install_id'] ][ $screen ] ?? 0;
			}
			$row[] = implode( ' ', (array) $report['plugins'] );
			fputcsv( $out, $row, ',', '"', '' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://output.
		exit;
	}
}
