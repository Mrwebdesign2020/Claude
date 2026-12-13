<?php
/**
 * "Simplified Admin setup" card on the Dashboard: the setup steps and how
 * many are done, until they all are.
 *
 * @package SimplifiedAdmin
 */

namespace SimplifiedAdmin\Setup;

use SimplifiedAdmin\Menu\Preview;
use SimplifiedAdmin\Options;
use SimplifiedAdmin\Settings\SettingsPage;

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard widget with the setup checklist and the feedback-call offer.
 */
final class Checklist {

	public const WIDGET         = 'sawc_setup_checklist';
	private const FEEDBACK_NOPE = 'sawc_checklist_feedback';

	/**
	 * Hooks into WordPress.
	 */
	public function register(): void {
		// Late, so other plugins' widgets exist and ours can go above them.
		add_action( 'wp_dashboard_setup', array( $this, 'add_widget' ), 999 );
		add_action( 'admin_post_' . self::FEEDBACK_NOPE, array( $this, 'dismiss_feedback' ) );
	}

	/**
	 * The steps for the current state of the site.
	 *
	 * @return array<int, array{label: string, done: bool, url: string}>|null Null when there is no checklist to show.
	 */
	public static function steps(): ?array {
		$state = Setup::state();
		$done  = 'done' === $state['state'];

		// Sites set up before the wizard existed, and own-shop setups, have nothing left to do here.
		if ( $done && Plan::CLIENT !== $state['audience'] ) {
			return null;
		}

		$settings = admin_url( 'options-general.php?page=' . SettingsPage::SLUG );
		$preview  = '';
		foreach ( Preview::roles() as $option ) {
			if ( 'administrator' !== $option['role'] ) {
				$preview = $option['url'];
				break;
			}
		}

		$steps = array(
			array(
				'label' => __( 'Pick a preset', 'simplified-admin-for-woocommerce' ),
				'done'  => $done,
				'url'   => Setup::url(),
			),
			array(
				'label' => __( 'Choose which roles get it', 'simplified-admin-for-woocommerce' ),
				'done'  => $done,
				'url'   => Setup::url(),
			),
			array(
				'label' => __( 'Add your branding (optional)', 'simplified-admin-for-woocommerce' ),
				'done'  => (bool) Options::branding()['enabled'],
				'url'   => $done ? $settings . '#branding' : Setup::url(),
			),
			array(
				'label' => __( 'Preview as your client', 'simplified-admin-for-woocommerce' ),
				'done'  => (bool) get_user_meta( get_current_user_id(), Preview::SEEN_META, true ),
				// Nothing to preview before setup has simplified a client role.
				'url'   => $done ? $preview : '',
			),
		);

		// Branding is optional: the card goes once the other steps are done.
		if ( $done && $steps[0]['done'] && $steps[1]['done'] && $steps[3]['done'] ) {
			return null;
		}
		return $steps;
	}

	/**
	 * Adds the card at the top of the first Dashboard column.
	 */
	public function add_widget(): void {
		if ( ! current_user_can( 'manage_options' ) || null !== Preview::role() || null === self::steps() ) {
			return;
		}

		wp_add_dashboard_widget( self::WIDGET, __( 'Simplified Admin setup', 'simplified-admin-for-woocommerce' ), array( $this, 'render' ), null, null, 'normal', 'high' );

		// wp_add_dashboard_widget() appends; move it to the top of its column.
		global $wp_meta_boxes;
		$high = $wp_meta_boxes['dashboard']['normal']['high'] ?? array();
		if ( isset( $high[ self::WIDGET ] ) ) {
			$wp_meta_boxes['dashboard']['normal']['high'] = array( self::WIDGET => $high[ self::WIDGET ] ) + $high; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Ordering our own widget.
		}
	}

	/**
	 * Prints the card.
	 */
	public function render(): void {
		$steps = self::steps();
		if ( null === $steps ) {
			return;
		}
		$state = Setup::state()['state'];
		$count = count( array_filter( array_column( $steps, 'done' ) ) );
		$total = count( $steps );
		$offer = 'done' === $state ? Setup::feedback() : null;
		?>
		<style>
			#sawc_setup_checklist .inside{margin:0;padding:12px 12px 16px}
			.sawc-checklist-card__top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 8px;color:#50575e}
			.sawc-checklist-card__bar{height:6px;margin:0 0 12px;border-radius:3px;background:#f0f0f1;overflow:hidden}
			.sawc-checklist-card__bar span{display:block;height:100%;background:#0b5c63}
			.sawc-checklist-card__steps{margin:0 0 4px;padding:0;list-style:none}
			.sawc-checklist-card__steps li{display:flex;align-items:center;gap:10px;margin:0;padding:6px 0}
			.sawc-checklist-card__mark{flex:none;box-sizing:border-box;width:18px;height:18px;border:1.5px solid #8c8f94;border-radius:50%}
			.is-done .sawc-checklist-card__mark{border-color:#0b5c63;background:#0b5c63 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M4 8.5l2.5 2.5L12 5.5' fill='none' stroke='%23fff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center/14px no-repeat}
			.is-done .sawc-checklist-card__label{color:#50575e;text-decoration:line-through}
			.sawc-checklist-card__later{color:#646970}
			.sawc-checklist-card__actions{margin:12px 0 0}
			.sawc-checklist-card__offer{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;margin:12px 0 0;padding:12px;border-radius:4px;background:#e6f1f2}
			.sawc-checklist-card__offer p{flex:1 1 220px;margin:0}
		</style>
		<p class="sawc-checklist-card__top">
			<span><?php esc_html_e( 'Choose what each role sees in wp-admin.', 'simplified-admin-for-woocommerce' ); ?></span>
			<span>
			<?php
			/* translators: 1: steps done, 2: all steps. */
			echo esc_html( sprintf( __( '%1$d of %2$d done', 'simplified-admin-for-woocommerce' ), $count, $total ) );
			?>
			</span>
		</p>
		<div class="sawc-checklist-card__bar" aria-hidden="true"><span style="width:<?php echo esc_attr( (string) round( 100 * $count / max( 1, $total ) ) ); ?>%"></span></div>
		<ul class="sawc-checklist-card__steps">
			<?php foreach ( $steps as $step ) : ?>
				<li class="<?php echo $step['done'] ? 'is-done' : ''; ?>">
					<span class="sawc-checklist-card__mark" aria-hidden="true"></span>
					<span class="sawc-checklist-card__label">
						<?php if ( ! $step['done'] && '' !== $step['url'] ) : ?>
							<a href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['label'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $step['label'] ); ?>
							<?php if ( ! $step['done'] ) : ?>
								<span class="sawc-checklist-card__later"><?php esc_html_e( '(after setup)', 'simplified-admin-for-woocommerce' ); ?></span>
							<?php endif; ?>
						<?php endif; ?>
						<span class="screen-reader-text"><?php echo $step['done'] ? esc_html__( '(done)', 'simplified-admin-for-woocommerce' ) : esc_html__( '(to do)', 'simplified-admin-for-woocommerce' ); ?></span>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( 'done' !== $state ) : ?>
			<p class="sawc-checklist-card__actions">
				<a class="button button-primary" href="<?php echo esc_url( Setup::url() ); ?>">
					<?php echo 'skipped' === $state ? esc_html__( 'Resume setup', 'simplified-admin-for-woocommerce' ) : esc_html__( 'Start setup', 'simplified-admin-for-woocommerce' ); ?>
				</a>
			</p>
		<?php endif; ?>
		<?php if ( $offer ) : ?>
			<div class="sawc-checklist-card__offer">
				<p><?php echo esc_html( $offer['text'] ); ?></p>
				<a class="button" href="<?php echo esc_url( $offer['url'] ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Book a call', 'simplified-admin-for-woocommerce' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'simplified-admin-for-woocommerce' ); ?></span>
				</a>
				<a class="button-link" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::FEEDBACK_NOPE ), self::FEEDBACK_NOPE ) ); ?>"><?php esc_html_e( 'No thanks', 'simplified-admin-for-woocommerce' ); ?></a>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * "No thanks" on the offer in the card: the same per-user flag as on the
	 * Done screen.
	 */
	public function dismiss_feedback(): void {
		check_admin_referer( self::FEEDBACK_NOPE );
		update_user_meta( get_current_user_id(), Setup::FEEDBACK_META, '1' );
		wp_safe_redirect( admin_url() );
		exit;
	}
}
