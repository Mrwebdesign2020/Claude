<?php
namespace Relaunch\Admin;

use Relaunch\Check\Check;
use Relaunch\Connection;
use Relaunch\Mapping\Mapper;
use Relaunch\Mapping\Mapping;
use Relaunch\Mapping\Targets;
use Relaunch\Migrate\Migrator;
use Relaunch\Migrate\Undo;
use Relaunch\Plugin;
use Relaunch\Scan\Scanner;
use Relaunch\Sync\Sync;
use Relaunch\Trial\TrialRun;
use Relaunch\Source\RestSource;
use Relaunch\Source\SourceException;

defined( 'ABSPATH' ) || exit;

/**
 * The Relaunch screens in wp-admin: one menu item, one page, a step per screen.
 */
class Admin {

	const CAP  = 'manage_woocommerce';
	const SLUG = 'relaunch';

	/** Screens in order. 0.2 builds the first four; the rest show what's coming. */
	const STEPS = array(
		'connect'  => 'Connect',
		'scan'     => 'Scan report',
		'mapping'  => 'Mapping',
		'trial'    => 'Trial run',
		'migrate'  => 'Migrate',
		'sync'     => 'Sync until go-live',
		'check'    => 'Check & redirects',
	);

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_relaunch_connect', array( $this, 'handle_connect' ) );
		add_action( 'admin_post_relaunch_disconnect', array( $this, 'handle_disconnect' ) );
		add_action( 'admin_post_relaunch_scan_download', array( $this, 'handle_scan_download' ) );
		add_action( 'wp_ajax_relaunch_job_start', array( $this, 'ajax_job_start' ) );
		add_action( 'wp_ajax_relaunch_job_step', array( $this, 'ajax_job_step' ) );
		add_action( 'wp_ajax_relaunch_job_pause', array( $this, 'ajax_job_pause' ) );
		add_action( 'wp_ajax_relaunch_job_resume', array( $this, 'ajax_job_resume' ) );
		add_action( 'wp_ajax_relaunch_mapping_preview', array( $this, 'ajax_mapping_preview' ) );
		add_action( 'admin_post_relaunch_mapping_save', array( $this, 'handle_mapping_save' ) );
		add_action( 'admin_post_relaunch_mapping_download', array( $this, 'handle_mapping_download' ) );
		add_action( 'admin_post_relaunch_mapping_upload', array( $this, 'handle_mapping_upload' ) );
		add_action( 'admin_post_relaunch_mapping_reset', array( $this, 'handle_mapping_reset' ) );
		add_action( 'admin_post_relaunch_trial_csv', array( $this, 'handle_trial_csv' ) );
		add_action( 'admin_post_relaunch_sync_switch', array( $this, 'handle_sync_switch' ) );
		add_action( 'admin_post_relaunch_sync_check', array( $this, 'handle_sync_check' ) );
		add_action( 'admin_post_relaunch_sync_take_old', array( $this, 'handle_sync_take_old' ) );
		add_action( 'admin_post_relaunch_redirects', array( $this, 'handle_redirects' ) );
		add_action( 'admin_post_relaunch_report_pdf', array( $this, 'handle_report_pdf' ) );
	}

	public function menu() {
		add_menu_page( 'Relaunch', 'Relaunch', self::CAP, self::SLUG, array( $this, 'render' ), 'dashicons-migrate', 56 );
	}

	public function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'relaunch-admin', RELAUNCH_URL . 'admin/css/admin.css', array(), RELAUNCH_VERSION );
		wp_enqueue_script( 'relaunch-job', RELAUNCH_URL . 'admin/js/job.js', array(), RELAUNCH_VERSION, true );
		wp_localize_script(
			'relaunch-job',
			'relaunchAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'relaunch_ajax' ),
				'urls'    => array( 'scan' => self::url( 'scan' ), 'trial' => self::url( 'trial' ), 'migrate' => self::url( 'migrate' ), 'check' => self::url( 'check' ), 'sync' => self::url( 'sync' ), 'undo' => self::url( 'migrate', array( 'undone' => 1 ) ) ),
			)
		);
		if ( 'mapping' === ( $_GET['step'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_enqueue_script( 'relaunch-mapping', RELAUNCH_URL . 'admin/js/mapping.js', array( 'relaunch-job' ), RELAUNCH_VERSION, true );
		}
	}

	public static function url( $step, array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG, 'step' => $step ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Where each step stands: done, current, todo or locked.
	 */
	public static function step_states( $current ) {
		$connected = (bool) Connection::get();
		$scanned   = (bool) Scanner::report();
		$mapped    = $scanned && is_array( get_option( Mapping::OPTION ) );
		$trial     = TrialRun::report();
		$tried     = $mapped && $trial && ! $trial['errors'];
		$migrated  = (bool) Migrator::report();
		$check     = Check::report();
		$checked   = $check && ! $check['mismatches'];
		$synced    = $migrated && Sync::report() && ! array_filter( Sync::checklist(), function ( $i ) {
			return ! $i[2];
		} );
		$states    = array();
		foreach ( self::STEPS as $key => $label ) {
			$done = ( 'connect' === $key && $connected ) || ( 'scan' === $key && $scanned ) || ( 'mapping' === $key && $mapped ) || ( 'trial' === $key && $tried ) || ( 'migrate' === $key && $migrated ) || ( 'sync' === $key && $synced ) || ( 'check' === $key && $checked );
			if ( $key === $current ) {
				$states[ $key ] = 'current';
			} elseif ( $done ) {
				$states[ $key ] = 'done';
			} else {
				$states[ $key ] = 'todo';
			}
		}
		return $states;
	}

	public function render() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to use Relaunch.', 'relaunch' ) );
		}
		$step = isset( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( self::STEPS[ $step ] ) ) {
			$step = Connection::get() ? 'scan' : 'connect';
		}
		if ( in_array( $step, array( 'scan', 'mapping', 'trial', 'migrate', 'sync', 'check' ), true ) && ! Connection::get() ) {
			$step = 'connect';
		}
		if ( in_array( $step, array( 'mapping', 'trial', 'migrate' ), true ) && ! Scanner::report() ) {
			$step = 'scan';
		}
		$connection = Connection::get();
		include RELAUNCH_DIR . 'admin/views/layout.php';
	}

	// ---------- Connect ----------

	public function handle_connect() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'forbidden' );
		}
		check_admin_referer( 'relaunch_connect' );

		$url    = esc_url_raw( trim( wp_unslash( $_POST['url'] ?? '' ) ) );
		$key    = sanitize_text_field( wp_unslash( $_POST['consumer_key'] ?? '' ) );
		$secret = sanitize_text_field( wp_unslash( $_POST['consumer_secret'] ?? '' ) );
		$intent = sanitize_key( $_POST['intent'] ?? 'test' );
		$old    = Connection::get();

		// Keep the stored secret when the field was left as the masked placeholder.
		if ( $old && ( '' === $secret || false !== strpos( $secret, '•' ) ) && $old['url'] === untrailingslashit( $url ) && $old['key'] === $key ) {
			$secret = $old['secret'];
		}

		set_transient( 'relaunch_connect_form', array( 'url' => $url, 'consumer_key' => $key ), 600 );

		try {
			if ( ! preg_match( '/^ck_[a-f0-9]{40}$/', $key ) || ! preg_match( '/^cs_[a-f0-9]{40}$/', $secret ) ) {
				throw new SourceException( __( 'The keys don\'t look right. A consumer key starts with ck_ and a secret with cs_, each followed by 40 characters.', 'relaunch' ), 'bad_keys' );
			}
			RestSource::check_url( $url );
			$source = new RestSource( $url, $key, $secret );
			$style  = $source->detect_rest_style();
			$index  = $source->index();
			$sys    = $source->get( 'wc/v3/system_status' )['body'];
			$ro     = $source->is_read_only();
			if ( false === $ro ) {
				throw new SourceException( __( 'These keys can write to the old store. Make a new key with Permissions: Read, so Relaunch can never change the old store.', 'relaunch' ), 'can_write' );
			}
			Connection::save(
				array(
					'url'          => untrailingslashit( $url ),
					'key'          => $key,
					'secret'       => $secret,
					'method'       => 'rest',
					'rest_style'   => $style,
					'read_only'    => $ro,
					'connected_at' => time(),
					'info'         => array(
						'name'        => isset( $index['name'] ) ? wp_strip_all_tags( $index['name'] ) : '',
						'wc_version'  => $sys['environment']['version'] ?? '',
						'wp_version'  => $sys['environment']['wp_version'] ?? '',
						'php_version' => $sys['environment']['php_version'] ?? '',
						'storage'     => self::storage_label( $sys ),
					),
				)
			);
			delete_transient( 'relaunch_connect_form' );
		} catch ( SourceException $e ) {
			set_transient( 'relaunch_notice', array( 'error', $e->getMessage() ), 60 );
			wp_safe_redirect( self::url( 'connect' ) );
			exit;
		}

		if ( 'scan' === $intent ) {
			if ( empty( $_POST['backup_confirmed'] ) ) {
				set_transient( 'relaunch_notice', array( 'warning', __( 'Connected. Tick the backup box before you start the scan.', 'relaunch' ) ), 60 );
				wp_safe_redirect( self::url( 'connect' ) );
				exit;
			}
			update_option( 'relaunch_backup_confirmed', time(), false );
			wp_safe_redirect( self::url( 'scan', array( 'autostart' => 1 ) ) );
			exit;
		}
		set_transient( 'relaunch_notice', array( 'success', __( 'Connected to the old store. Read-only.', 'relaunch' ) ), 60 );
		wp_safe_redirect( self::url( 'connect' ) );
		exit;
	}

	public function handle_disconnect() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'forbidden' );
		}
		check_admin_referer( 'relaunch_disconnect' );
		Connection::forget();
		delete_option( Scanner::OPTION );
		set_transient( 'relaunch_notice', array( 'success', __( 'Disconnected. The stored keys are deleted.', 'relaunch' ) ), 60 );
		wp_safe_redirect( self::url( 'connect' ) );
		exit;
	}

	private static function storage_label( array $sys ) {
		$labels = array( 'hpos' => 'HPOS (order tables)', 'posts' => 'Posts table (legacy)', 'unknown' => 'Unknown' );
		return $labels[ Scanner::order_storage( $sys ) ];
	}

	// ---------- Background jobs (scan, trial), one step per request ----------

	/**
	 * @return Scanner|TrialRun
	 */
	private function job_from_request() {
		if ( ! current_user_can( self::CAP ) || ! check_ajax_referer( 'relaunch_ajax', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		$source = Plugin::source();
		if ( ! $source ) {
			wp_send_json_error( array( 'message' => __( 'Not connected to an old store.', 'relaunch' ) ), 400 );
		}
		$job = sanitize_key( $_POST['job'] ?? '' );
		if ( 'scan' === $job ) {
			return new Scanner( $source );
		}
		if ( 'trial' === $job && Scanner::report() ) {
			return new TrialRun( $source );
		}
		if ( 'migrate' === $job ) {
			return new Migrator( $source );
		}
		if ( 'undo' === $job ) {
			return new Undo();
		}
		if ( 'check' === $job ) {
			return new Check( $source );
		}
		if ( 'sync' === $job ) {
			return new Sync( $source );
		}
		wp_send_json_error( array( 'message' => 'unknown job' ), 400 );
	}

	public function ajax_job_start() {
		$job = $this->job_from_request();
		try {
			$state = $job instanceof Undo ? $job->start( sanitize_text_field( wp_unslash( $_POST['run'] ?? '' ) ) ) : $job->start(); // phpcs:ignore WordPress.Security.NonceVerification -- checked in job_from_request
		} catch ( \RuntimeException $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 400 );
		}
		wp_send_json_success( self::public_state( $state ) );
	}

	public function ajax_job_pause() {
		$job = $this->job_from_request();
		if ( ! $job instanceof Migrator ) {
			wp_send_json_error( array( 'message' => 'only a migration can pause' ), 400 );
		}
		wp_send_json_success( self::public_state( $job->pause() ) );
	}

	public function ajax_job_resume() {
		$job = $this->job_from_request();
		if ( ! $job instanceof Migrator ) {
			wp_send_json_error( array( 'message' => 'only a migration can resume' ), 400 );
		}
		wp_send_json_success( self::public_state( $job->resume() ) );
	}

	public function ajax_job_step() {
		$job  = $this->job_from_request();
		$lock = 'relaunch_lock_' . sanitize_key( $_POST['job'] ?? '' );
		if ( get_transient( $lock ) ) {
			wp_send_json_success( self::public_state( $job::state() ) );
		}
		set_transient( $lock, 1, 120 );
		$state = $job->step();
		delete_transient( $lock );
		wp_send_json_success( self::public_state( $state ) );
	}

	private static function public_state( $state ) {
		return array(
			'status'   => $state['status'] ?? 'none',
			'label'    => $state['label'] ?? '',
			'progress' => $state['progress'] ?? 0,
			'error'    => $state['error'] ?? '',
		);
	}

	// ---------- Sync ----------

	public function handle_sync_switch() {
		$this->guard( 'relaunch_sync_switch' );
		if ( ! empty( $_POST['on'] ) ) {
			try {
				Sync::enable();
			} catch ( \RuntimeException $e ) {
				set_transient( 'relaunch_notice', array( 'error', $e->getMessage() ), 60 );
				wp_safe_redirect( self::url( 'sync' ) );
				exit;
			}
			// First sync right away, on the screen; cron takes over from there.
			wp_safe_redirect( self::url( 'sync', array( 'autostart' => 1 ) ) );
			exit;
		}
		Sync::disable();
		set_transient( 'relaunch_notice', array( 'success', __( 'Sync is off. Emails are back on for this store.', 'relaunch' ) ), 60 );
		wp_safe_redirect( self::url( 'sync' ) );
		exit;
	}

	public function handle_sync_check() {
		$this->guard( 'relaunch_sync_check' );
		$item = sanitize_key( $_POST['item'] ?? '' );
		$list = Sync::checklist();
		if ( isset( $list[ $item ] ) && $list[ $item ][3] ) {
			Sync::set_check( $item, ! empty( $_POST['done'] ) );
		}
		wp_safe_redirect( self::url( 'sync' ) . '#golive' );
		exit;
	}

	public function handle_sync_take_old() {
		$this->guard( 'relaunch_sync_take_old' );
		$source = Plugin::source();
		try {
			if ( ! $source ) {
				throw new SourceException( __( 'Not connected to an old store.', 'relaunch' ) );
			}
			( new Sync( $source ) )->take_old( (int) ( $_POST['order'] ?? 0 ) );
			set_transient( 'relaunch_notice', array( 'success', __( 'The old store\'s version of the order is copied over.', 'relaunch' ) ), 60 );
		} catch ( SourceException $e ) {
			set_transient( 'relaunch_notice', array( 'error', $e->getMessage() ), 60 );
		}
		wp_safe_redirect( self::url( 'sync' ) );
		exit;
	}

	// ---------- Check: redirects and report ----------

	public function handle_redirects() {
		$this->guard( 'relaunch_redirects' );
		$format = sanitize_key( $_POST['format'] ?? 'csv' );
		$data   = \Relaunch\Redirects\Redirects::get();
		if ( ! $data || ! isset( \Relaunch\Redirects\Redirects::FORMATS[ $format ] ) ) {
			wp_safe_redirect( self::url( 'check' ) );
			exit;
		}
		$f = \Relaunch\Redirects\Redirects::FORMATS[ $format ];
		nocache_headers();
		header( 'Content-Type: ' . $f[2] . '; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $f[1] . '"' );
		echo \Relaunch\Redirects\Redirects::export( $format, $data['rows'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- a download, not HTML
		exit;
	}

	public function handle_report_pdf() {
		$this->guard( 'relaunch_report_pdf' );
		$pdf = \Relaunch\Report\Report::pdf();
		if ( ! $pdf ) {
			wp_safe_redirect( self::url( 'check' ) );
			exit;
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="relaunch-report-' . gmdate( 'Y-m-d' ) . '.pdf"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	// ---------- Mapping ----------

	private function guard( $nonce_action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'forbidden' );
		}
		check_admin_referer( $nonce_action );
	}

	public function handle_mapping_save() {
		$this->guard( 'relaunch_mapping' );
		$current = Mapping::get();
		$in      = json_decode( wp_unslash( $_POST['mapping_json'] ?? '' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $current || ! is_array( $in ) ) {
			set_transient( 'relaunch_notice', array( 'error', __( 'The mapping could not be read. Try again.', 'relaunch' ) ), 60 );
			wp_safe_redirect( self::url( 'mapping' ) );
			exit;
		}
		Mapping::save( Mapping::sanitize( $in, $current ) );
		if ( 'trial' === ( $_POST['intent'] ?? '' ) ) {
			wp_safe_redirect( self::url( 'trial', array( 'autostart' => 1 ) ) );
			exit;
		}
		set_transient( 'relaunch_notice', array( 'success', __( 'Mapping saved.', 'relaunch' ) ), 60 );
		wp_safe_redirect( self::url( 'mapping' ) );
		exit;
	}

	public function handle_mapping_download() {
		$this->guard( 'relaunch_mapping_download' );
		$m = Mapping::get();
		unset( $m['saved_at'] );
		$m = array( 'relaunch_mapping' => Mapping::VERSION, 'exported_at' => gmdate( 'c' ) ) + $m;
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="relaunch-mapping-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $m, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	public function handle_mapping_upload() {
		$this->guard( 'relaunch_mapping_upload' );
		$file = $_FILES['template'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$in   = $file && empty( $file['error'] ) && $file['size'] < 2 * MB_IN_BYTES ? json_decode( (string) file_get_contents( $file['tmp_name'] ), true ) : null;
		if ( ! is_array( $in ) || empty( $in['relaunch_mapping'] ) ) {
			set_transient( 'relaunch_notice', array( 'error', __( 'That file is not a Relaunch mapping.', 'relaunch' ) ), 60 );
		} else {
			$current = Mapping::get();
			$clean   = Mapping::sanitize( $in, $current );
			Mapping::save( $clean );
			/* translators: %d: number of fields */
			set_transient( 'relaunch_notice', array( 'success', sprintf( __( 'Template loaded: %d fields matched this store. Check the rows before you run the trial.', 'relaunch' ), count( $clean['fields'] ) ) ), 60 );
		}
		wp_safe_redirect( self::url( 'mapping' ) );
		exit;
	}

	public function handle_mapping_reset() {
		$this->guard( 'relaunch_mapping_reset' );
		Mapping::reset();
		set_transient( 'relaunch_notice', array( 'success', __( 'Mapping reset to the suggestions.', 'relaunch' ) ), 60 );
		wp_safe_redirect( self::url( 'mapping' ) );
		exit;
	}

	/**
	 * Five real products from the old store for the preview, cached for an hour.
	 */
	public static function preview_products() {
		$cached = get_transient( 'relaunch_preview_products' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$source = Plugin::source();
		if ( ! $source ) {
			return array();
		}
		try {
			$list = (array) $source->get( 'wc/v3/products', array( 'per_page' => 40, 'status' => 'publish' ) )['body'];
		} catch ( SourceException $e ) {
			return array();
		}
		usort( $list, function ( $a, $b ) {
			return count( $b['meta_data'] ) + count( $b['attributes'] ) - count( $a['meta_data'] ) - count( $a['attributes'] );
		} );
		$keep = array_slice( $list, 0, 5 );
		set_transient( 'relaunch_preview_products', $keep, HOUR_IN_SECONDS );
		return $keep;
	}

	public function ajax_mapping_preview() {
		if ( ! current_user_can( self::CAP ) || ! check_ajax_referer( 'relaunch_ajax', 'nonce', false ) ) {
			wp_send_json_error( null, 403 );
		}
		$current = Mapping::get();
		$in      = json_decode( wp_unslash( $_POST['mapping_json'] ?? '' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$mapping = is_array( $in ) ? array_replace( $current, array_filter( Mapping::sanitize( $in, $current ) ) ) : $current;
		foreach ( array( 'fields', 'attributes' ) as $part ) { // keep names and counts the browser doesn't send back
			foreach ( $mapping[ $part ] as $k => $row ) {
				$mapping[ $part ][ $k ] = array_merge( $current[ $part ][ $k ] ?? array(), $row );
			}
		}
		$products = self::preview_products();
		$index    = min( max( 0, (int) ( $_POST['index'] ?? 0 ) ), max( 0, count( $products ) - 1 ) );
		if ( ! $products ) {
			wp_send_json_success( array( 'html' => '<p class="relaunch-muted">' . esc_html__( 'No products to preview.', 'relaunch' ) . '</p>' ) );
		}
		$report = Scanner::report();
		$mapper = new Mapper( $mapping, Targets::attributes(), Targets::categories(), $report['category_list'] ?? array() );
		$p      = $products[ $index ];
		$plan   = $mapper->product( $p );
		ob_start();
		include RELAUNCH_DIR . 'admin/views/preview.php';
		wp_send_json_success( array( 'html' => ob_get_clean(), 'index' => $index, 'count' => count( $products ) ) );
	}

	public function handle_trial_csv() {
		$this->guard( 'relaunch_trial_csv' );
		$report = TrialRun::report();
		$types  = TrialRun::problem_types( $report['settings'] ?? array() );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="relaunch-problems-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // so Excel reads UTF-8
		fputcsv( $out, array( 'severity', 'problem', 'what happens', 'item' ), ',', '"', '' );
		foreach ( (array) ( $report['problems'] ?? array() ) as $type => $p ) {
			foreach ( $p['items'] as $item ) {
				fputcsv( $out, array( $types[ $type ][0], $types[ $type ][1], $types[ $type ][2], self::csv_safe( $item ) ), ',', '"', '' );
			}
		}
		fclose( $out );
		exit;
	}

	/**
	 * Stops spreadsheet apps from running a cell as a formula.
	 */
	private static function csv_safe( $v ) {
		$v = (string) $v;
		return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v;
	}

	public function handle_scan_download() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'forbidden' );
		}
		check_admin_referer( 'relaunch_scan_download' );
		$report = Scanner::report();
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="relaunch-scan-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}
}
