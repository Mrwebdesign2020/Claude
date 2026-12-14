<?php
/**
 * K8 — Gegevens (Figma 27:468): bedrijf en contract, wie mag inloggen, e-mailmeldingen, inloggen.
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Gegevens;

$data = Gegevens::voor( wp_get_current_user() );
if ( ! $data ) {
	wp_safe_redirect( home_url( '/inloggen' ) );
	exit;
}
$b = $data['bedrijf'];

get_template_part( 'partials/kop' );
get_template_part( 'partials/klantkop', null, array( 'actief' => 'gegevens', 'titel_mobiel' => 'Gegevens' ) );
?>
<main id="inhoud" class="pagina gegevenspagina" x-data="mrwGegevens(<?php echo esc_attr( wp_json_encode( $data ) ); ?>)">
	<header class="mijn__kop">
		<h1 class="kop-h1">Gegevens</h1>
		<p class="secundair">Wie er mag inloggen en waar we je over mailen.</p>
	</header>

	<div class="gegevens__raster">
		<div class="gegevens__kolom">
			<section class="kaartvak kaartvak--ruim" aria-labelledby="g-bedrijf">
				<div class="gegevens__kop">
					<h2 id="g-bedrijf" class="kop-h3">Bedrijf</h2>
					<button type="button" class="knop knop--spook" @click="openWijzig()"><?php echo mrw_icoon( 'potlood' ); // phpcs:ignore ?> Wijzigen</button>
				</div>
				<dl class="gegevenslijst">
					<dt>Naam</dt><dd><?php echo esc_html( $b['naam'] ); ?></dd>
					<?php if ( $b['websites'] ) : ?><dt>Website</dt><dd><?php echo esc_html( implode( ', ', $b['websites'] ) ); ?></dd><?php endif; ?>
					<dt>Factuur-e-mail</dt><dd x-text="d.bedrijf.factuur_email || '–'"></dd>
					<dt>KvK-nummer</dt><dd x-text="d.bedrijf.kvk || '–'"></dd>
					<dt>Btw-nummer</dt><dd x-text="d.bedrijf.btw || '–'"></dd>
					<dt>Jouw naam</dt><dd x-text="[d.ik.voornaam, d.ik.achternaam].join(' ').trim() || '–'"></dd>
				</dl>
				<?php if ( $data['contract'] ) : ?>
					<div class="contractblok<?php echo ! empty( $data['contract']['uren']['over'] ) ? ' contractblok--over' : ''; ?>">
						<div class="contractblok__kop">
							<span><strong><?php echo esc_html( $data['contract']['naam'] ); ?></strong>
							<?php if ( $data['contract']['uren'] ) : ?><span class="secundair"><?php echo esc_html( $data['contract']['uren']['per_maand'] ); ?> uur support per maand</span><?php endif; ?></span>
							<?php if ( $data['contract']['uren'] ) : ?><span class="contractblok__getal"><?php echo esc_html( $data['contract']['uren']['gebruikt'] ); ?></span><?php endif; ?>
						</div>
						<?php if ( $data['contract']['uren'] ) : ?>
							<span class="tegoed__balk" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $data['contract']['uren']['procent']; ?>" aria-label="Gebruikt deze maand"><span style="width:<?php echo (int) $data['contract']['uren']['procent']; ?>%"></span></span>
							<p class="tekst-s secundair"><?php echo esc_html( $data['contract']['uren']['tekst'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</section>

			<section class="kaartvak kaartvak--ruim" aria-labelledby="g-personen">
				<div class="gegevens__kop">
					<h2 id="g-personen" class="kop-h3">Wie mag inloggen</h2>
					<span class="tekst-s secundair" x-text="d.personen.length + (d.personen.length === 1 ? ' persoon' : ' personen')"></span>
				</div>
				<ul class="personen" role="list">
					<template x-for="p in d.personen" :key="p.id">
						<li class="persoon">
							<span class="avatar avatar--klein" :class="{ 'avatar--team': !p.jij && p.uitgenodigd }" aria-hidden="true" x-text="p.initialen"></span>
							<span class="persoon__tekst">
								<span class="persoon__naam">
									<strong x-text="p.naam || p.email"></strong>
									<span class="label label--lime" x-show="p.jij">Jij</span>
									<span class="label label--amber" x-show="p.uitgenodigd">Uitnodiging verstuurd</span>
								</span>
								<span class="tekst-s secundair" x-show="p.naam" x-text="p.email"></span>
							</span>
							<span class="tekst-s secundair" x-text="p.rol"></span>
							<details class="persoon__menu" x-show="p.beheren">
								<summary :aria-label="'Opties voor ' + (p.naam || p.email)"><span aria-hidden="true">···</span></summary>
								<div class="klantkop__menu">
									<button type="button" x-show="p.uitgenodigd" @click="opnieuw(p, $event)">Uitnodiging opnieuw sturen</button>
									<button type="button" class="persoon__weg" @click="weg(p, $event)">Geen toegang meer</button>
								</div>
							</details>
						</li>
					</template>
				</ul>
				<?php if ( $data['hoofd'] ) : ?>
					<form class="uitnodigbalk" @submit.prevent="nodigUit()" novalidate>
						<label class="sr-only" for="g-collega">E-mailadres van je collega</label>
						<?php echo mrw_icoon( 'mail' ); // phpcs:ignore ?>
						<input id="g-collega" type="email" x-model.trim="collega" x-ref="collega" placeholder="e-mailadres van je collega" autocomplete="off" :aria-invalid="collegaFout ? 'true' : 'false'" aria-describedby="g-collega-fout g-collega-hulp">
						<button type="submit" class="knop knop--donker" :disabled="bezig">Uitnodigen</button>
					</form>
					<p id="g-collega-fout" class="veld__fout" role="alert" x-show="collegaFout" x-text="collegaFout"></p>
					<p class="tekst-s groen" role="status" x-show="melding" x-text="melding" x-cloak></p>
					<p id="g-collega-hulp" class="tekst-s secundair">Je collega krijgt een uitnodiging per mail en ziet dezelfde tickets als jij.</p>
				<?php else : ?>
					<p class="tekst-s secundair">Wil je een collega toegang geven? Vraag het aan het hoofdcontact of aan ons.</p>
				<?php endif; ?>
			</section>
		</div>

		<div class="gegevens__kolom">
			<section class="kaartvak kaartvak--ruim" aria-labelledby="g-meldingen">
				<h2 id="g-meldingen" class="kop-h3">E-mailmeldingen</h2>
				<ul class="meldingen" role="list">
					<template x-for="m in d.meldingen" :key="m.sleutel">
						<li>
							<label class="melding-regel">
								<span><strong x-text="m.naam"></strong><span class="tekst-s secundair" x-text="m.uitleg"></span></span>
								<input type="checkbox" class="schakelaar" :checked="m.aan" @change="zet(m, $event.target.checked)" :data-melding="m.sleutel">
							</label>
						</li>
					</template>
					<li>
						<label class="melding-regel melding-regel--later">
							<span><strong>Maandoverzicht</strong><span class="tekst-s secundair">Komt later: je verbruikte uren op de 1e van de maand</span></span>
							<input type="checkbox" class="schakelaar" disabled>
						</label>
					</li>
				</ul>
				<p class="tekst-s secundair">De mail met je inloglink krijg je altijd.</p>
			</section>

			<section class="kaartvak kaartvak--ruim" aria-labelledby="g-inloggen">
				<h2 id="g-inloggen" class="kop-h3">Inloggen</h2>
				<p class="inloguitleg"><span class="inloguitleg__icoon"><?php echo mrw_icoon( 'slot' ); // phpcs:ignore ?></span> Geen wachtwoord nodig: je logt in met een link die we naar je mail sturen. De link werkt <?php echo (int) \MrwPortaal\Auth\MagicLink::GELDIG_MINUTEN; ?> minuten.</p>
				<button type="button" class="knop knop--spook gegevens__uit" @click="overalUit()"><?php echo mrw_icoon( 'uitloggen' ); // phpcs:ignore ?> Uitloggen op alle apparaten</button>
			</section>
		</div>
	</div>

	<dialog class="t10 nieuwticket" x-ref="wijzig" @cancel.prevent="$refs.wijzig.close()" aria-labelledby="gw-titel">
		<form class="t10__vorm" @submit.prevent="bewaar()" novalidate>
			<header class="t10__kop">
				<h2 id="gw-titel" class="kop-h2">Gegevens wijzigen</h2>
				<button type="button" class="paneel__sluit" @click="$refs.wijzig.close()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
			</header>
			<div class="nieuwticket__rij">
				<div class="veld">
					<label class="veld__label" for="gw-voornaam">Voornaam</label>
					<input id="gw-voornaam" class="veld__invoer" x-ref="voornaam" x-model="form.voornaam" autocomplete="given-name" :aria-invalid="velden.voornaam ? 'true' : 'false'">
					<p class="veld__fout" x-show="velden.voornaam" x-text="velden.voornaam"></p>
				</div>
				<div class="veld">
					<label class="veld__label" for="gw-achternaam">Achternaam</label>
					<input id="gw-achternaam" class="veld__invoer" x-model="form.achternaam" autocomplete="family-name" :aria-invalid="velden.achternaam ? 'true' : 'false'">
					<p class="veld__fout" x-show="velden.achternaam" x-text="velden.achternaam"></p>
				</div>
			</div>
			<?php if ( $data['hoofd'] ) : ?>
				<div class="veld">
					<label class="veld__label" for="gw-factuur">Factuur-e-mail</label>
					<input id="gw-factuur" type="email" class="veld__invoer" x-model.trim="form.factuur_email" placeholder="administratie@…" :aria-invalid="velden.factuur_email ? 'true' : 'false'">
					<p class="veld__fout" x-show="velden.factuur_email" x-text="velden.factuur_email"></p>
				</div>
				<div class="nieuwticket__rij">
					<div class="veld">
						<label class="veld__label" for="gw-kvk">KvK-nummer</label>
						<input id="gw-kvk" class="veld__invoer veld__invoer--mono" x-model.trim="form.kvk" inputmode="numeric" maxlength="12" :aria-invalid="velden.kvk ? 'true' : 'false'">
						<p class="veld__fout" x-show="velden.kvk" x-text="velden.kvk"></p>
					</div>
					<div class="veld">
						<label class="veld__label" for="gw-btw">Btw-nummer</label>
						<input id="gw-btw" class="veld__invoer veld__invoer--mono" x-model.trim="form.btw" maxlength="20" :aria-invalid="velden.btw ? 'true' : 'false'">
						<p class="veld__fout" x-show="velden.btw" x-text="velden.btw"></p>
					</div>
				</div>
				<p class="tekst-s secundair">De bedrijfsnaam en websites passen wij aan. Stuur ons een ticket als die niet kloppen.</p>
			<?php else : ?>
				<p class="tekst-s secundair">De bedrijfsgegevens kan het hoofdcontact wijzigen.</p>
			<?php endif; ?>
			<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
			<footer class="t10__voet">
				<button type="button" class="knop knop--spook" @click="$refs.wijzig.close()">Annuleren</button>
				<button type="submit" class="knop knop--primair" :disabled="bezig">Opslaan</button>
			</footer>
		</form>
	</dialog>
</main>
<?php
get_template_part( 'partials/voet' );
