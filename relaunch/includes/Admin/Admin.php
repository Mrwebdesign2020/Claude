<?php
namespace Relaunch\Admin;

use Relaunch\Connection;
use Relaunch\Plugin;
use Relaunch\Scan\Scanner;
use Relaunch\Source\RestSource;
use Relaunch\Source\SourceException;

defined( 'ABSPATH' ) || exit;

/**
 * The Relaunch screens in wp-admin: one menu item, one page, a step per screen.
 */
class Admin {

	const CAP  = 'manage_woocommerce';
	const SLUG = 'relaunch';

	/** Screens in order. 0.1 builds the first two; the rest show what's coming. */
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
		add_action( 'wp_ajax_relaunch_scan_start', array( $this, 'ajax_scan_start' ) );
		add_action( 'wp_ajax_relaunch_scan_step', array( $this, 'ajax_scan_step' ) );
	}

	public function menu() {
		add_menu_page( 'Relaunch', 'Relaunch', self::CAP, self::SLUG, array( $this, 'render' ), 'dashicons-migrate', 56 );
	}

	public function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'relaunch-admin', RELAUNCH_URL . 'admin/css/admin.css', array(), RELAUNCH_VERSION );
		wp_enqueue_script( 'relaunch-scan', RELAUNCH_URL . 'admin/js/scan.js', array(), RELAUNCH_VERSION, true );
		wp_localize_script(
			'relaunch-scan',
			'relaunchScan',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'relaunch_scan' ),
				'reportUrl' => self::url( 'scan' ),
			)
		);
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
		$states    = array();
		foreach ( self::STEPS as $key => $label ) {
			$done = ( 'connect' === $key && $connected ) || ( 'scan' === $key && $scanned );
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
		if ( 'scan' === $step && ! Connection::get() ) {
			$step = 'connect';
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

	// ---------- Scan ----------

	private function ajax_guard() {
		if ( ! current_user_can( self::CAP ) || ! check_ajax_referer( 'relaunch_scan', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		$source = Plugin::source();
		if ( ! $source ) {
			wp_send_json_error( array( 'message' => __( 'Not connected to an old store.', 'relaunch' ) ), 400 );
		}
		return $source;
	}

	public function ajax_scan_start() {
		$state = ( new Scanner( $this->ajax_guard() ) )->start();
		wp_send_json_success( self::public_state( $state ) );
	}

	public function ajax_scan_step() {
		$source = $this->ajax_guard();
		if ( get_transient( 'relaunch_scan_lock' ) ) {
			wp_send_json_success( self::public_state( Scanner::state() ) );
		}
		set_transient( 'relaunch_scan_lock', 1, 120 );
		$state = ( new Scanner( $source ) )->step();
		delete_transient( 'relaunch_scan_lock' );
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
