<?php
/**
 * Step 1 (0.9): connect to the old store with read-only WooCommerce REST API keys.
 *
 * @var array|null $connection
 */
defined( 'ABSPATH' ) || exit;

use Relaunch\Admin\Admin;

$form    = get_transient( 'relaunch_connect_form' );
$url     = $form['url'] ?? ( $connection['url'] ?? '' );
$key     = $form['consumer_key'] ?? ( $connection['key'] ?? '' );
$secret  = $connection ? 'cs_' . str_repeat( '•', 30 ) . substr( $connection['secret'], -4 ) : '';
$info    = $connection['info'] ?? array();
$public  = (bool) get_option( 'blog_public' );
$backup  = (bool) get_option( 'relaunch_backup_confirmed' );
?>

<div class="notice notice-info inline relaunch-notice">
	<p><?php esc_html_e( 'Connect with read-only WooCommerce API keys. Relaunch only reads from the old store and never changes it. (Pairing with the small source agent plugin comes in version 1.0 and adds customer passwords and plugin tables.)', 'relaunch' ); ?></p>
</div>

<?php if ( $public ) : ?>
	<div class="notice notice-warning inline relaunch-notice">
		<p><?php esc_html_e( 'This new store is visible to search engines. A store you migrate into should be a staging site: turn on "Discourage search engines" under Settings → Reading.', 'relaunch' ); ?></p>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="relaunch_connect">
	<?php wp_nonce_field( 'relaunch_connect' ); ?>

	<div class="relaunch-columns">
		<div class="relaunch-main">
			<div class="relaunch-card">
				<h2><?php esc_html_e( '1. Create a read-only key on the old store', 'relaunch' ); ?></h2>
				<ol class="relaunch-howto">
					<li><?php esc_html_e( 'In the old store\'s admin, go to WooCommerce → Settings → Advanced → REST API.', 'relaunch' ); ?></li>
					<li><?php esc_html_e( 'Click Add key. Description: "Relaunch". Permissions: Read.', 'relaunch' ); ?></li>
					<li><?php esc_html_e( 'Click Generate API key and copy both values below. You can revoke the key after go-live.', 'relaunch' ); ?></li>
				</ol>
			</div>

			<div class="relaunch-card">
				<h2><?php esc_html_e( '2. Paste the keys', 'relaunch' ); ?></h2>
				<p class="relaunch-field">
					<label for="relaunch-url"><?php esc_html_e( 'Old store URL', 'relaunch' ); ?></label>
					<input id="relaunch-url" name="url" type="url" class="regular-text" required placeholder="https://www.oldstore.nl" value="<?php echo esc_attr( $url ); ?>">
					<span class="description"><?php esc_html_e( 'Must use HTTPS.', 'relaunch' ); ?></span>
				</p>
				<p class="relaunch-field">
					<label for="relaunch-key"><?php esc_html_e( 'Consumer key', 'relaunch' ); ?></label>
					<input id="relaunch-key" name="consumer_key" type="text" class="regular-text code" required autocomplete="off" spellcheck="false" placeholder="ck_…" value="<?php echo esc_attr( $key ); ?>">
				</p>
				<p class="relaunch-field">
					<label for="relaunch-secret"><?php esc_html_e( 'Consumer secret', 'relaunch' ); ?></label>
					<input id="relaunch-secret" name="consumer_secret" type="password" class="regular-text code" <?php echo $connection ? '' : 'required'; ?> autocomplete="new-password" spellcheck="false" placeholder="<?php echo esc_attr( $secret ? $secret : 'cs_…' ); ?>">
					<span class="description"><?php esc_html_e( 'Stored encrypted on the new store and deleted when you disconnect.', 'relaunch' ); ?></span>
				</p>
				<p class="relaunch-inline">
					<button class="button" type="submit" name="intent" value="test"><?php esc_html_e( 'Test connection', 'relaunch' ); ?></button>
					<?php if ( $connection ) : ?>
						<span class="relaunch-badge is-ok"><?php echo $connection['read_only'] ? esc_html__( 'Connected · read-only', 'relaunch' ) : esc_html__( 'Connected', 'relaunch' ); ?></span>
					<?php endif; ?>
				</p>
			</div>
		</div>

		<div class="relaunch-side">
			<div class="relaunch-card">
				<h2><?php esc_html_e( 'Old store', 'relaunch' ); ?></h2>
				<?php if ( $connection ) : ?>
					<dl class="relaunch-kv">
						<dt><?php esc_html_e( 'Name', 'relaunch' ); ?></dt><dd><?php echo esc_html( $info['name'] ?: '—' ); ?></dd>
						<dt>WooCommerce</dt><dd><?php echo esc_html( $info['wc_version'] ?: '—' ); ?></dd>
						<dt>WordPress</dt><dd><?php echo esc_html( $info['wp_version'] ?: '—' ); ?></dd>
						<dt><?php esc_html_e( 'Order storage', 'relaunch' ); ?></dt><dd><?php echo esc_html( $info['storage'] ?: '—' ); ?></dd>
						<dt>PHP</dt><dd><?php echo esc_html( $info['php_version'] ?: '—' ); ?></dd>
						<dt><?php esc_html_e( 'Key permissions', 'relaunch' ); ?></dt><dd><?php echo true === $connection['read_only'] ? esc_html__( 'Read only ✓', 'relaunch' ) : esc_html__( 'Could not check', 'relaunch' ); ?></dd>
					</dl>
				<?php else : ?>
					<p class="relaunch-muted"><?php esc_html_e( 'Shows up here once the connection works.', 'relaunch' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="relaunch-card">
				<h2><?php esc_html_e( 'What you miss with API keys', 'relaunch' ); ?></h2>
				<p class="relaunch-muted"><?php esc_html_e( 'The WooCommerce API doesn\'t give out everything. Compared with the pairing key:', 'relaunch' ); ?></p>
				<ul class="relaunch-checks">
					<li><span class="relaunch-badge is-warn"><?php esc_html_e( 'Missing', 'relaunch' ); ?></span><div><strong><?php esc_html_e( 'Customer passwords', 'relaunch' ); ?></strong><span><?php esc_html_e( 'Customers set a new password at their first login.', 'relaunch' ); ?></span></div></li>
					<li><span class="relaunch-badge is-warn"><?php esc_html_e( 'Missing', 'relaunch' ); ?></span><div><strong><?php esc_html_e( 'Some plugin data', 'relaunch' ); ?></strong><span><?php esc_html_e( 'Custom tables and some hidden fields are not in the API.', 'relaunch' ); ?></span></div></li>
					<li><span class="relaunch-badge"><?php esc_html_e( 'Note', 'relaunch' ); ?></span><div><strong><?php esc_html_e( 'Slower', 'relaunch' ); ?></strong><span><?php esc_html_e( 'Reads 50–100 items per request.', 'relaunch' ); ?></span></div></li>
					<li><span class="relaunch-badge is-ok"><?php esc_html_e( 'Works', 'relaunch' ); ?></span><div><strong><?php esc_html_e( 'Sync until go-live', 'relaunch' ); ?></strong><span><?php esc_html_e( 'Still works, checks every 15 minutes.', 'relaunch' ); ?></span></div></li>
				</ul>
			</div>
		</div>
	</div>

	<p class="relaunch-check">
		<label><input type="checkbox" name="backup_confirmed" value="1" <?php checked( $backup ); ?>> <?php esc_html_e( 'I made a backup of the new store, and it is not publicly visible (staging).', 'relaunch' ); ?></label>
	</p>
	<p class="relaunch-actions">
		<?php if ( $connection ) : ?>
			<a class="relaunch-link-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=relaunch_disconnect' ), 'relaunch_disconnect' ) ); ?>"><?php esc_html_e( 'Disconnect and delete keys', 'relaunch' ); ?></a>
		<?php endif; ?>
		<button class="button button-primary" type="submit" name="intent" value="scan"><?php esc_html_e( 'Start scan', 'relaunch' ); ?></button>
	</p>
</form>
