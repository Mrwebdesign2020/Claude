<?php
/**
 * Plugin Name: Simplified Admin demo
 * Description: Only for the Simplified Admin sandbox in WordPress Playground: a demo panel with a view switch and a short checklist. Never install this on a real store.
 * Version:     1.0.0
 * Requires PHP: 8.1
 * License:     GPL-2.0-or-later
 *
 * @package SimplifiedAdminDemo
 */

defined( 'ABSPATH' ) || exit;

const SA_DEMO_SITE = 'https://simplified-admin.com/';

/**
 * Playground stores WordPress in SQLite, which has no FIND_IN_SET(). The
 * plugin's dashboard figures use it (as MySQL does), so add it here.
 */
add_action(
	'plugins_loaded',
	static function () {
		$pdo = $GLOBALS['@pdo'] ?? null;
		if ( $pdo instanceof PDO && 'sqlite' === $pdo->getAttribute( PDO::ATTR_DRIVER_NAME ) ) {
			$pdo->sqliteCreateFunction(
				'find_in_set',
				static function ( $needle, $list ) {
					$pos = array_search( (string) $needle, explode( ',', (string) $list ), true );
					return false === $pos ? 0 : $pos + 1;
				},
				2
			);
		}
	},
	0
);

/**
 * The demo users: the simple view is the shop manager, the standard view the admin.
 */
function sa_demo_user( string $view ): ?WP_User {
	$user = get_user_by( 'login', 'simple' === $view ? 'shopmanager' : 'admin' );
	return $user ?: null;
}

function sa_demo_current_view(): string {
	return 'shopmanager' === wp_get_current_user()->user_login ? 'simple' : 'standard';
}

/**
 * Start link (the blueprint's landing page) and the view switch.
 */
add_action(
	'admin_init',
	static function () {
		if ( isset( $_GET['sa_demo_start'] ) ) {
			$shirt = (int) get_option( 'sa_demo_shirt' );
			wp_safe_redirect( $shirt ? admin_url( 'post.php?post=' . $shirt . '&action=edit' ) : admin_url( 'edit.php?post_type=product' ) );
			exit;
		}
		if ( ! isset( $_GET['sa_demo_view'] ) ) {
			return;
		}
		check_admin_referer( 'sa_demo_view' );
		$view = 'standard' === $_GET['sa_demo_view'] ? 'standard' : 'simple';
		$user = sa_demo_user( $view );
		if ( $user ) {
			if ( 'standard' === $view ) {
				update_option( 'sa_demo_switched', 1, false );
			}
			wp_clear_auth_cookie();
			wp_set_current_user( $user->ID );
			wp_set_auth_cookie( $user->ID, true );
		}
		$back = remove_query_arg( array( 'sa_demo_view', '_wpnonce' ), wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
		wp_safe_redirect( $back ?: admin_url() );
		exit;
	}
);

/**
 * Checklist state, read from the store itself so it never drifts.
 *
 * @return array<string, array{label: string, done: bool}>
 */
function sa_demo_steps(): array {
	$shirt  = wc_get_product( (int) get_option( 'sa_demo_shirt' ) );
	$start  = (array) get_option( 'sa_demo_start_stock', array() );
	$stock  = false;
	$ink    = $shirt ? 0 : -1;
	$ink_ok = 0;
	if ( $shirt ) {
		foreach ( $shirt->get_children() as $id ) {
			$v = wc_get_product( $id );
			if ( ! $v ) {
				continue;
			}
			if ( isset( $start[ $id ] ) && (int) $v->get_stock_quantity() !== (int) $start[ $id ] ) {
				$stock = true;
			}
			if ( 'ink' === $v->get_attribute( 'pa_color' ) || 'Ink' === $v->get_attribute( 'pa_color' ) ) {
				++$ink;
				if ( (float) $v->get_price() > 0 && (float) $v->get_price() < 49 ) {
					++$ink_ok;
				}
			}
		}
	}
	$order = wc_get_order( (int) get_option( 'sa_demo_order' ) );

	return array(
		'stock'  => array(
			'label' => __( 'Open a colour in the Variations card, change the stock of one size, then Update.', 'sa-demo' ),
			'done'  => $stock,
		),
		'bulk'   => array(
			'label' => __( 'Select all Ink variations and lower their price together (€49 → €39).', 'sa-demo' ),
			'done'  => $ink > 0 && $ink === $ink_ok,
		),
		'order'  => array(
			'label' => __( 'Open the newest order and mark it completed.', 'sa-demo' ),
			'done'  => $order && 'completed' === $order->get_status(),
		),
		'switch' => array(
			'label' => __( 'Switch to the standard view below and compare.', 'sa-demo' ),
			'done'  => (bool) get_option( 'sa_demo_switched' ),
		),
	);
}

/**
 * Both demo users edit the same products, so switching views must not trip
 * WordPress's "someone else is editing this" lock.
 */
add_filter( 'show_post_locked_dialog', '__return_false' );
add_filter( 'wp_check_post_lock_window', static fn() => 1 );

/**
 * The demo panel, bottom right on every admin screen.
 */
add_action(
	'admin_footer',
	static function () {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}
		$steps = sa_demo_steps();
		$done  = count( array_filter( wp_list_pluck( $steps, 'done' ) ) );
		$all   = count( $steps ) === $done;
		$view  = sa_demo_current_view();
		$link  = static fn( string $v ) => wp_nonce_url( add_query_arg( 'sa_demo_view', $v ), 'sa_demo_view' );
		?>
		<aside class="sa-demo" id="sa-demo" aria-label="<?php esc_attr_e( 'Demo store', 'sa-demo' ); ?>">
			<button type="button" class="sa-demo__toggle" aria-expanded="true" aria-controls="sa-demo-body">
				<span class="sa-demo__dot" aria-hidden="true"></span>
				<?php esc_html_e( 'Demo store', 'sa-demo' ); ?>
				<span class="sa-demo__count"><?php echo esc_html( $done . '/' . count( $steps ) ); ?></span>
			</button>
			<div class="sa-demo__body" id="sa-demo-body">
				<p class="sa-demo__note"><?php esc_html_e( 'This store runs in your browser. Changes disappear when you close the tab.', 'sa-demo' ); ?></p>
				<div class="sa-demo__views" role="group" aria-label="<?php esc_attr_e( 'View', 'sa-demo' ); ?>">
					<a href="<?php echo esc_url( $link( 'simple' ) ); ?>" <?php echo 'simple' === $view ? 'aria-current="true"' : ''; ?>>
						<strong><?php esc_html_e( 'Simple view', 'sa-demo' ); ?></strong>
						<span><?php esc_html_e( 'Shop manager', 'sa-demo' ); ?></span>
					</a>
					<a href="<?php echo esc_url( $link( 'standard' ) ); ?>" <?php echo 'standard' === $view ? 'aria-current="true"' : ''; ?>>
						<strong><?php esc_html_e( 'Standard view', 'sa-demo' ); ?></strong>
						<span><?php esc_html_e( 'Admin', 'sa-demo' ); ?></span>
					</a>
				</div>
				<p class="sa-demo__same"><?php esc_html_e( 'Same store, same data. Only the screens change.', 'sa-demo' ); ?></p>
				<ol class="sa-demo__steps">
					<?php foreach ( $steps as $key => $step ) : ?>
						<li class="<?php echo $step['done'] ? 'is-done' : ''; ?>">
							<span class="sa-demo__check" aria-hidden="true"></span>
							<span><?php echo esc_html( $step['label'] ); ?><?php echo $step['done'] ? '<span class="screen-reader-text"> ' . esc_html__( '(done)', 'sa-demo' ) . '</span>' : ''; ?></span>
						</li>
					<?php endforeach; ?>
				</ol>
				<?php if ( $all ) : ?>
					<p class="sa-demo__win"><?php esc_html_e( 'That is the whole idea: fewer fields, the same data, and a way back.', 'sa-demo' ); ?></p>
				<?php endif; ?>
				<a class="sa-demo__cta" href="<?php echo esc_url( SA_DEMO_SITE . '#waitlist' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get it free', 'sa-demo' ); ?></a>
				<a class="sa-demo__back" href="<?php echo esc_url( SA_DEMO_SITE ); ?>" target="_top"><?php esc_html_e( 'Back to simplified-admin.com', 'sa-demo' ); ?></a>
			</div>
		</aside>
		<style>
			.sa-demo { position: fixed; right: 20px; bottom: 20px; z-index: 99999; width: 340px; max-width: calc(100vw - 40px); font: 14px/1.45 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #16181d; background: #fff; border-radius: 16px; box-shadow: 0 12px 40px rgba(22, 24, 29, .18); overflow: hidden; }
			.sa-demo__toggle { display: flex; align-items: center; gap: 8px; width: 100%; padding: 14px 18px; border: 0; background: #16181d; color: #fff; font: inherit; font-weight: 600; cursor: pointer; text-align: left; }
			.sa-demo__dot { width: 8px; height: 8px; border-radius: 50%; background: #3fd3c6; }
			.sa-demo__count { margin-left: auto; font-weight: 500; opacity: .75; }
			.sa-demo__body { padding: 16px 18px 18px; }
			.sa-demo.is-collapsed { width: auto; }
			.sa-demo.is-collapsed .sa-demo__body { display: none; }
			.sa-demo__note, .sa-demo__same { margin: 0 0 12px; color: #50575e; }
			.sa-demo__same { margin: 8px 0 14px; font-size: 13px; }
			.sa-demo__views { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; padding: 4px; background: #f0efec; border-radius: 12px; }
			.sa-demo__views a { display: block; padding: 8px 10px; border-radius: 9px; color: #16181d; text-decoration: none; }
			.sa-demo__views a span { display: block; font-size: 12px; color: #646970; }
			.sa-demo__views a[aria-current] { background: #fff; box-shadow: 0 1px 3px rgba(22, 24, 29, .12); }
			.sa-demo__views a:focus-visible, .sa-demo a:focus-visible, .sa-demo__toggle:focus-visible { outline: 2px solid #0e5f5c; outline-offset: 2px; }
			.sa-demo__steps { margin: 0 0 14px; padding: 0; list-style: none; display: grid; gap: 10px; }
			.sa-demo__steps li { display: flex; gap: 10px; margin: 0; }
			.sa-demo__check { flex: 0 0 18px; height: 18px; margin-top: 1px; border-radius: 50%; border: 2px solid #c3c4c7; box-sizing: border-box; }
			.sa-demo__steps li.is-done { color: #646970; }
			.sa-demo__steps li.is-done .sa-demo__check { border-color: #0e5f5c; background: #0e5f5c url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M4 8.5l2.5 2.5L12 5.5' fill='none' stroke='%23fff' stroke-width='2'/%3E%3C/svg%3E") center / 14px no-repeat; }
			.sa-demo__win { margin: 0 0 12px; padding: 10px 12px; border-radius: 10px; background: #e3f0ee; color: #0e5f5c; font-weight: 500; }
			.sa-demo__cta { display: block; padding: 12px; border-radius: 999px; background: #16181d; color: #fff !important; text-align: center; font-weight: 600; text-decoration: none; }
			.sa-demo__cta:hover { background: #2c3038; }
			.sa-demo__back { display: block; margin-top: 10px; text-align: center; font-size: 13px; color: #50575e; }
			@media (max-width: 782px) { #wpwrap { overflow-x: clip; } .sa-demo { left: 10px; right: 10px; bottom: 10px; width: auto; max-width: none; max-height: calc(100dvh - 20px); overflow-y: auto; } .sa-demo.is-collapsed { left: auto; } #wpbody-content { padding-bottom: 96px; } body:has(.sawc-popover) .sa-demo { display: none; } }
		</style>
		<script>
			( function () {
				var box = document.getElementById( 'sa-demo' );
				if ( ! box ) { return; }
				var btn = box.querySelector( '.sa-demo__toggle' );
				var set = function ( closed ) {
					box.classList.toggle( 'is-collapsed', closed );
					btn.setAttribute( 'aria-expanded', closed ? 'false' : 'true' );
				};
				var saved = null;
				try { saved = localStorage.getItem( 'saDemoClosed' ); } catch ( e ) {}
				set( saved === '1' || ( saved === null && window.innerWidth < 783 ) );
				btn.addEventListener( 'click', function () {
					var closed = ! box.classList.contains( 'is-collapsed' );
					set( closed );
					try { localStorage.setItem( 'saDemoClosed', closed ? '1' : '0' ); } catch ( e ) {}
				} );
			}() );
		</script>
		<?php
	}
);
