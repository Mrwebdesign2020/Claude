<?php
/**
 * K2 — Check je inbox (Figma 16:1076), met code-invoer voor wie de mail op een ander apparaat leest.
 */
defined( 'ABSPATH' ) || exit;

$email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : '';

get_template_part( 'partials/kop' );
?>
<div class="inlog">
	<?php get_template_part( 'partials/inlog-merk' ); ?>
	<main class="inlog__formulierkant" x-data="mrwVerstuurd(<?php echo esc_attr( wp_json_encode( array( 'email' => $email ) ) ); ?>)">
		<div class="inlog__vak">
			<span class="inlog__icoonrond"><?php echo mrw_icoon( 'mail' ); // phpcs:ignore ?></span>
			<h1 class="kop-h1">Check je inbox</h1>
			<p>
				<?php if ( $email ) : ?>
					We hebben een inloglink gestuurd naar <strong><?php echo esc_html( $email ); ?></strong>. Klik op de knop in de mail en je bent binnen.
				<?php else : ?>
					We hebben je een inloglink gestuurd. Klik op de knop in de mail en je bent binnen.
				<?php endif; ?>
			</p>

			<div class="infokaart">
				<div><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> De link is 15 minuten geldig en werkt één keer</div>
				<div><?php echo mrw_icoon( 'mail' ); // phpcs:ignore ?> Niets ontvangen? Kijk ook in je spam</div>
			</div>

			<?php if ( $email ) : ?>
			<form @submit.prevent="controleer" novalidate class="veld">
				<label for="code">Mail op een ander apparaat? Vul de code in</label>
				<div style="display:flex;gap:8px">
					<input id="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="123 456" x-model.trim="code" style="font-family:var(--font-mono);letter-spacing:.2em" :aria-invalid="fout ? 'true' : 'false'" aria-describedby="code-fout">
					<button class="knop knop--donker" type="submit" :aria-busy="bezig">Inloggen</button>
				</div>
				<span id="code-fout" class="veld__fout" role="alert" x-show="fout" x-text="fout" x-cloak></span>
			</form>

			<div>
				<button class="knop knop--secundair" type="button" @click="opnieuw" :disabled="wacht > 0" x-text="wacht > 0 ? 'Stuur opnieuw (over ' + tijd + ')' : (opnieuwVerstuurd ? 'Opnieuw verstuurd' : 'Stuur opnieuw')">Stuur opnieuw</button>
			</div>
			<?php endif; ?>

			<a class="terug" href="<?php echo esc_url( home_url( '/inloggen' ) ); ?>"><?php echo mrw_icoon( 'terug' ); // phpcs:ignore ?> Ander e-mailadres gebruiken</a>
		</div>
		<p class="inlog__hulp"><?php echo mrw_icoon( 'bericht' ); // phpcs:ignore ?> Hulp nodig? Bel <a href="tel:<?php echo esc_attr( preg_replace( '/\s/', '', mrw_telefoon() ) ); ?>"><?php echo esc_html( mrw_telefoon() ); ?></a></p>
	</main>
</div>
<?php
get_template_part( 'partials/voet' );
