<?php
/**
 * K1 — Inloggen (Figma 16:1017).
 */
defined( 'ABSPATH' ) || exit;

$fouten = array(
	'mrw_link_gebruikt'  => 'Deze inloglink is al gebruikt. Vraag hieronder een nieuwe aan.',
	'mrw_link_verlopen'  => 'Deze inloglink is verlopen. Vraag hieronder een nieuwe aan.',
	'mrw_link_onbekend'  => 'Deze inloglink werkt niet (meer). Vraag hieronder een nieuwe aan.',
);
$fout      = isset( $_GET['fout'] ) ? sanitize_key( wp_unslash( $_GET['fout'] ) ) : '';
$uitgelogd = isset( $_GET['uitgelogd'] );
$terug     = isset( $_GET['terug'] ) ? sanitize_text_field( wp_unslash( $_GET['terug'] ) ) : '';
$email     = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : ''; // Uitnodigingsmail: adres staat al klaar.

get_template_part( 'partials/kop' );
?>
<div class="inlog">
	<?php get_template_part( 'partials/inlog-merk' ); ?>
	<main class="inlog__formulierkant" x-data="mrwInloggen(<?php echo esc_attr( wp_json_encode( array( 'terug' => $terug, 'email' => $email ) ) ); ?>)">
		<div class="inlog__vak">
			<h1 class="kop-h1">Inloggen</h1>

			<?php if ( isset( $fouten[ $fout ] ) ) : ?>
				<p class="melding melding--fout" role="alert"><?php echo esc_html( $fouten[ $fout ] ); ?></p>
			<?php elseif ( $uitgelogd ) : ?>
				<p class="melding melding--ok" role="status">Je bent uitgelogd.</p>
			<?php endif; ?>

			<p x-show="modus === 'link'">Vul je e-mailadres in. We sturen je een inloglink, een wachtwoord is niet nodig.</p>
			<p x-show="modus === 'wachtwoord'" x-cloak>Log in met je e-mailadres en wachtwoord.</p>

			<form class="inlog__vak" style="gap:16px" @submit.prevent="verstuur" novalidate>
				<p class="melding melding--fout" role="alert" x-show="fout" x-text="fout" x-cloak></p>

				<div class="veld">
					<label for="email">E-mailadres</label>
					<input id="email" type="email" name="email" autocomplete="email" inputmode="email" required x-model.trim="email" x-ref="email" autofocus :aria-invalid="veldfout.email ? 'true' : 'false'" aria-describedby="email-fout">
					<span id="email-fout" class="veld__fout" x-show="veldfout.email" x-text="veldfout.email" x-cloak></span>
				</div>

				<template x-if="modus === 'wachtwoord'">
					<div class="veld">
						<label for="wachtwoord">Wachtwoord</label>
						<input id="wachtwoord" type="password" autocomplete="current-password" required x-model="wachtwoord" x-init="$el.focus()">
					</div>
				</template>

				<template x-if="modus === 'wachtwoord' && tweestaps">
					<div class="veld">
						<label for="authcode">Code uit je authenticator-app</label>
						<input id="authcode" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="8" x-model.trim="authcode" x-init="$el.focus()">
					</div>
				</template>

				<button class="knop knop--primair knop--breed" type="submit" :aria-busy="bezig">
					<?php echo mrw_icoon( 'mail' ); // phpcs:ignore ?>
					<span x-text="modus === 'link' ? 'Stuur mij een inloglink' : 'Inloggen'">Stuur mij een inloglink</span>
				</button>
			</form>

			<p class="scheiding">of</p>

			<button class="knop knop--secundair knop--breed" type="button" @click="wissel">
				<?php echo mrw_icoon( 'slot' ); // phpcs:ignore ?>
				<span x-text="modus === 'link' ? 'Inloggen met wachtwoord' : 'Inloggen met een link per mail'">Inloggen met wachtwoord</span>
			</button>

			<p class="inlog__veilig"><?php echo mrw_icoon( 'slot' ); // phpcs:ignore ?> Beveiligde verbinding · link 15 minuten geldig</p>
		</div>
		<p class="inlog__hulp"><?php echo mrw_icoon( 'bericht' ); // phpcs:ignore ?> Hulp nodig? Bel <a href="tel:<?php echo esc_attr( preg_replace( '/\s/', '', mrw_telefoon() ) ); ?>"><?php echo esc_html( mrw_telefoon() ); ?></a></p>
	</main>
</div>
<?php
get_template_part( 'partials/voet' );
