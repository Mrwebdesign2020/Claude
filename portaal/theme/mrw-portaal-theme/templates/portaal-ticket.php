<?php
/**
 * K5 — Ticket bekijken (Figma 19:180), K9 — mobiel (Figma 38:356).
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Bestanden;
use MrwPortaal\Services\TicketWeergave;

$nummer = strtoupper( sanitize_text_field( (string) get_query_var( 'mrw_a' ) ) );
$t      = TicketWeergave::voor( wp_get_current_user(), $nummer );
if ( ! $t ) {
	// Andermans ticket of een onbekend nummer: gewoon niet gevonden.
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	include get_404_template();
	return;
}

$huidig     = array_search( 'nu', array_column( $t['stappen'], 'stand' ), true );
$huidig     = false === $huidig ? count( $t['stappen'] ) - 1 : $huidig;
$stap_tijd  = $t['stappen'][ $huidig ]['tijd'];
$band_icoon = array( 'klaar' => 'check', 'wacht' => 'bericht' )[ $t['band']['soort'] ] ?? 'clock';
$config     = array(
	'nummer'    => $t['nummer'],
	'extensies' => array_keys( Bestanden::TOEGESTAAN ),
	'maxBytes'  => Bestanden::MAX_BYTES,
	'opslag'    => 'mrw-reactie-' . $t['nummer'],
);

get_template_part( 'partials/kop' );
get_template_part( 'partials/klantkop', null, array( 'actief' => 'tickets', 'titel_mobiel' => 'Mijn tickets', 'terug' => home_url( '/portaal/tickets' ) ) );
?>
<main id="inhoud" class="pagina ticket" x-data="mrwTicket(<?php echo esc_attr( wp_json_encode( $config ) ); ?>)">
	<a class="terug ticket__terug" href="<?php echo esc_url( home_url( '/portaal/tickets' ) ); ?>"><?php echo mrw_icoon( 'terug' ); // phpcs:ignore ?> Mijn tickets</a>

	<div class="ticket__raster">
		<section class="kaartvak tkop" aria-labelledby="ticket-titel">
			<div class="tkop__meta">
				<span class="tekst-s secundair"><?php echo esc_html( $t['nummer'] . ' · ' . $t['type'] ); ?></span>
				<?php get_template_part( 'partials/status', null, $t['status'] ); ?>
			</div>
			<h1 id="ticket-titel" class="kop-h1 tkop__titel"><?php echo esc_html( $t['titel'] ); ?></h1>

			<ol class="stappen" role="list" aria-label="Voortgang">
				<?php foreach ( $t['stappen'] as $i => $s ) : ?>
					<li class="stap stap--<?php echo esc_attr( $s['stand'] ); ?>"<?php echo 'nu' === $s['stand'] ? ' aria-current="step"' : ''; ?>>
						<span class="stap__nr"><?php echo 'gedaan' === $s['stand'] ? mrw_icoon( 'check' ) : (int) ( $i + 1 ); // phpcs:ignore ?></span>
						<span class="stap__label"><?php echo esc_html( $s['label'] ); ?></span>
						<span class="stap__tijd"><?php echo esc_html( $s['tijd'] ?: '—' ); ?></span>
					</li>
				<?php endforeach; ?>
			</ol>
			<div class="stappen-mobiel" aria-hidden="true">
				<span class="stappen-mobiel__balken"><?php foreach ( $t['stappen'] as $s ) : ?><span class="balk balk--<?php echo esc_attr( $s['stand'] ); ?>"></span><?php endforeach; ?></span>
				<span class="tekst-s secundair">Stap <?php echo (int) $huidig + 1; ?> van <?php echo count( $t['stappen'] ); ?> · <?php echo esc_html( mb_strtolower( $t['stappen'][ $huidig ]['label'] ) . ( $stap_tijd ? ' sinds ' . $stap_tijd : '' ) ); ?></span>
			</div>

			<?php if ( $t['band']['tekst'] ) : ?>
				<p class="band band--<?php echo esc_attr( $t['band']['soort'] ); ?>"><?php echo mrw_icoon( $band_icoon ); // phpcs:ignore ?> <?php echo esc_html( $t['band']['tekst'] ); ?></p>
			<?php endif; ?>
		</section>

		<aside class="ticket__zij" x-data="{ open: false }">
			<button type="button" class="kaartvak zij__knop" @click="open = !open" :aria-expanded="open ? 'true' : 'false'" aria-controls="ticket-details">
				<?php echo mrw_icoon( 'bestand' ); // phpcs:ignore ?>
				<span>Details<?php echo $t['bestanden'] ? esc_html( ' en ' . count( $t['bestanden'] ) . ( 1 === count( $t['bestanden'] ) ? ' bestand' : ' bestanden' ) ) : ''; ?></span>
				<span class="zij__pijl" :class="{ 'zij__pijl--open': open }"><?php echo mrw_icoon( 'pijl-omlaag' ); // phpcs:ignore ?></span>
			</button>
			<div id="ticket-details" class="zij__inhoud" x-show="open" x-cloak>
				<section class="kaartvak kaartvak--ruim" aria-labelledby="details-kop">
					<h2 id="details-kop" class="kop-h3">Details</h2>
					<dl class="details">
						<?php foreach ( $t['details'] as $d ) : ?>
							<div><dt><?php echo esc_html( $d['label'] ); ?></dt><dd><?php echo esc_html( $d['waarde'] ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				</section>
				<?php if ( $t['bestanden'] ) : ?>
					<section class="kaartvak kaartvak--ruim" aria-labelledby="bestanden-kop">
						<h2 id="bestanden-kop" class="kop-h3">Bestanden</h2>
						<ul class="bestanden" role="list">
							<?php foreach ( $t['bestanden'] as $b ) : ?>
								<li>
									<?php echo mrw_icoon( 'bestand' ); // phpcs:ignore ?>
									<a href="<?php echo esc_url( $b['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $b['naam'] ); ?></a>
									<a class="bestanden__download" href="<?php echo esc_url( $b['url'] ); ?>" download aria-label="<?php echo esc_attr( 'Download ' . $b['naam'] ); ?>"><?php echo mrw_icoon( 'download' ); // phpcs:ignore ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>
			</div>
		</aside>

		<section class="gesprek" aria-label="Gesprek">
			<?php foreach ( $t['gesprek'] as $g ) : ?>
				<?php if ( 'dag' === $g['soort'] ) : ?>
					<p class="gesprek__dag"><span><?php echo esc_html( $g['tekst'] ); ?></span></p>
				<?php else : ?>
					<article class="bericht<?php echo $g['eigen'] ? ' bericht--eigen' : ''; ?>" id="<?php echo esc_attr( 'bericht-' . $g['id'] ); ?>">
						<header class="bericht__kop">
							<?php if ( $g['eigen'] ) : ?>
								<span class="bericht__naam">Jij</span>
								<time class="tekst-s secundair"><?php echo esc_html( $g['tijd'] ); ?></time>
								<span class="avatar avatar--klein" aria-hidden="true"><?php echo esc_html( $g['initialen'] ); ?></span>
							<?php else : ?>
								<span class="avatar avatar--klein<?php echo $g['team'] ? ' avatar--team' : ''; ?>" aria-hidden="true"><?php echo esc_html( $g['initialen'] ); ?></span>
								<span class="bericht__naam" title="<?php echo esc_attr( $g['volledig'] ); ?>"><?php echo esc_html( $g['team'] ? $g['volledig'] : $g['naam'] ); ?></span>
								<?php if ( $g['team'] ) : ?><span class="bericht__label">Mr. Webdesign</span><?php endif; ?>
								<time class="tekst-s secundair"><?php echo esc_html( $g['tijd'] ); ?></time>
							<?php endif; ?>
						</header>
						<div class="bericht__ballon">
							<?php echo $g['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- gefilterd met wp_kses in TicketWeergave. ?>
							<?php if ( $g['bijlagen'] ) : ?>
								<ul class="bericht__bijlagen" role="list">
									<?php foreach ( $g['bijlagen'] as $b ) : ?>
										<li>
											<a href="<?php echo esc_url( $b['url'] ); ?>" target="_blank" rel="noopener" class="<?php echo $b['afbeelding'] ? 'bericht__afbeelding' : 'bericht__bestand'; ?>">
												<?php if ( $b['afbeelding'] ) : ?>
													<img src="<?php echo esc_url( $b['url'] ); ?>" alt="<?php echo esc_attr( $b['naam'] ); ?>" loading="lazy">
												<?php else : ?>
													<?php echo mrw_icoon( 'bestand' ); // phpcs:ignore ?><span><?php echo esc_html( $b['naam'] ); ?></span>
												<?php endif; ?>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>
					</article>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ( ! $t['gesprek'] ) : ?>
				<p class="gesprek__leeg secundair">Nog geen berichten. Heb je nog iets aan te vullen? Schrijf het hieronder.</p>
			<?php endif; ?>
		</section>

		<form id="reageren" class="invoer" @submit.prevent="verstuur" novalidate
			@dragover.prevent="slepen = true" @dragleave.prevent="slepen = false" @drop.prevent="slepen = false; voegToe($event.dataTransfer.files)" :class="{ 'invoer--slepen': slepen }">
			<label for="reactie" class="sr-only">Je reactie</label>
			<div class="invoer__vak">
				<textarea id="reactie" x-ref="tekst" rows="2" x-model="tekst" @keydown.ctrl.enter="verstuur" @keydown.meta.enter="verstuur" @input="groei($el)"
					:placeholder="smal ? 'Schrijf een reactie…' : 'Schrijf een reactie of voeg een screenshot toe…'" :aria-invalid="fout ? 'true' : 'false'"></textarea>
				<ul class="bijlagenlijst bijlagenlijst--klein" role="list" x-show="bestanden.length" x-cloak>
					<template x-for="b in bestanden" :key="b.sleutel">
						<li class="bijlage" :class="{ 'bijlage--fout': b.fout }">
							<span class="bijlage__voorbeeld">
								<template x-if="b.voorbeeld"><img :src="b.voorbeeld" alt=""></template>
								<template x-if="!b.voorbeeld"><?php echo mrw_icoon( 'bestand' ); // phpcs:ignore ?></template>
								<span class="bijlage__balk" x-show="b.bezig"><span :style="'width:' + b.voortgang + '%'"></span></span>
							</span>
							<span class="bijlage__naam" x-text="b.naam"></span>
							<span class="bijlage__fout" x-show="b.fout" x-text="b.fout"></span>
							<button type="button" class="bijlage__weg" @click="verwijder(b)" :aria-label="'Verwijder ' + b.naam"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
						</li>
					</template>
				</ul>
				<div class="invoer__balk">
					<label class="invoer__icoon" title="Bestand toevoegen">
						<input type="file" class="sr-only" multiple accept="<?php echo esc_attr( '.' . implode( ',.', array_keys( Bestanden::TOEGESTAAN ) ) ); ?>" @change="voegToe($event.target.files); $event.target.value = ''">
						<?php echo mrw_icoon( 'paperclip' ); // phpcs:ignore ?><span class="sr-only">Bestand toevoegen</span>
					</label>
					<label class="invoer__icoon" title="Screenshot of foto toevoegen">
						<input type="file" class="sr-only" multiple accept="image/*" @change="voegToe($event.target.files); $event.target.value = ''">
						<?php echo mrw_icoon( 'afbeelding' ); // phpcs:ignore ?><span class="sr-only">Screenshot of foto toevoegen</span>
					</label>
					<?php if ( $t['open'] ) : ?>
						<button type="button" class="invoer__sluit" @click="sluit"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?> Opgelost? Sluit het ticket</button>
					<?php endif; ?>
					<button type="submit" class="invoer__verstuur" :aria-busy="bezig" :disabled="bezig" aria-label="Versturen"><?php echo mrw_icoon( 'versturen' ); // phpcs:ignore ?></button>
				</div>
			</div>
			<p class="veld__fout" role="alert" x-show="fout || bijlageFout" x-text="fout || bijlageFout" x-cloak></p>
			<?php if ( ! $t['open'] ) : ?>
				<p class="tekst-s secundair invoer__hint">Dit ticket is gesloten. Reageer je, dan zetten we het weer open.</p>
			<?php endif; ?>
		</form>
	</div>
</main>
<?php
get_template_part( 'partials/voet' );
