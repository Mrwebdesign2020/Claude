<?php
/**
 * T14 — Lead omzetten naar project (Figma 25:3637). Binnen x-data="mrwOmzetten".
 *
 * @var array $args k (TeamKaart::voor), ld (lead-gegevens)
 */
defined( 'ABSPATH' ) || exit;

$k  = $args['k'];
$ld = $args['ld'];
$samen = array_filter( array( $ld['website'], $ld['naam'] ?: $ld['email'], null === $ld['score'] ? '' : 'scan ' . $ld['score'] . '/100' ) );
?>
<dialog class="t10 nieuwticket omzetdialoog" x-ref="dialog" @cancel.prevent="sluit()" aria-labelledby="oz-titel">
	<form class="t10__vorm" @submit.prevent="opslaan" novalidate>
		<header class="t10__kop">
			<div>
				<p class="omzetdialoog__nr"><?php echo esc_html( $k['nummer'] ); ?> → project</p>
				<h2 id="oz-titel" class="kop-h2">Lead omzetten naar project</h2>
			</div>
			<button type="button" class="paneel__sluit" @click="sluit()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
		</header>

		<div class="omzetdialoog__lead">
			<p><strong><?php echo esc_html( $ld['bedrijf'] ?: $k['titel'] ); ?></strong></p>
			<?php if ( $samen ) : ?><p class="tekst-s secundair"><?php echo esc_html( implode( ' · ', $samen ) ); ?></p><?php endif; ?>
			<?php if ( $ld['bron_label'] ) : ?><span class="bronchip bronchip--<?php echo esc_attr( $ld['bron'] ); ?>"><?php echo esc_html( 'Bron: ' . $ld['bron_label'] ); ?></span><?php endif; ?>
		</div>

		<fieldset class="omzetdialoog__klant">
			<legend class="veld__label">Klant</legend>
			<div class="segment segment--knoppen" role="radiogroup">
				<label class="segment__optie"><input type="radio" class="sr-only" value="nieuw" x-model="form.klant"><span>Nieuwe klant</span></label>
				<label class="segment__optie"><input type="radio" class="sr-only" value="bestaand" x-model="form.klant"><span>Bestaande klant</span></label>
			</div>
			<div class="nieuwticket__rij" x-show="form.klant === 'nieuw'">
				<div class="veld">
					<label class="veld__label" for="oz-klantnaam">Naam van de klant <span aria-hidden="true">*</span></label>
					<input id="oz-klantnaam" class="veld__invoer" x-model="form.klantnaam" @input="delete velden.klantnaam" maxlength="120" :aria-invalid="velden.klantnaam ? 'true' : 'false'">
					<p class="veld__fout" x-show="velden.klantnaam" x-text="velden.klantnaam"></p>
				</div>
				<div class="veld">
					<label class="veld__label" for="oz-email">E-mailadres contactpersoon</label>
					<input id="oz-email" type="email" class="veld__invoer" x-model.trim="form.email" @input="delete velden.email" :aria-invalid="velden.email ? 'true' : 'false'">
					<p class="veld__fout" x-show="velden.email" x-text="velden.email"></p>
				</div>
			</div>
			<div class="veld" x-show="form.klant === 'bestaand'" x-cloak>
				<label class="veld__label" for="oz-klant">Bestaande klant <span aria-hidden="true">*</span></label>
				<select id="oz-klant" class="veld__invoer" x-model.number="form.klant_id" @change="delete velden.klant_id" :aria-invalid="velden.klant_id ? 'true' : 'false'">
					<option value="0">Kies een klant…</option>
					<template x-for="c in cfg.klanten" :key="c.id"><option :value="c.id" x-text="c.naam"></option></template>
				</select>
				<p class="veld__fout" x-show="velden.klant_id" x-text="velden.klant_id"></p>
			</div>
		</fieldset>

		<div class="veld">
			<label class="veld__label" for="oz-titel-veld">Projectnaam <span aria-hidden="true">*</span></label>
			<input id="oz-titel-veld" class="veld__invoer" x-ref="titel" x-model="form.titel" @input="delete velden.titel" maxlength="120" autocomplete="off" :aria-invalid="velden.titel ? 'true' : 'false'">
			<p class="veld__fout" x-show="velden.titel" x-text="velden.titel"></p>
		</div>

		<div class="nieuwticket__rij">
			<div class="veld">
				<label class="veld__label" for="oz-sjabloon">Soort project</label>
				<select id="oz-sjabloon" class="veld__invoer" x-model.number="form.sjabloon" :disabled="!form.checklist">
					<template x-for="s in cfg.sjablonen" :key="s.id"><option :value="s.id" x-text="s.naam"></option></template>
				</select>
				<p class="veld__fout" x-show="velden.sjabloon" x-text="velden.sjabloon"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="oz-uren">Urenbudget</label>
				<input id="oz-uren" class="veld__invoer veld__invoer--mono" x-model.trim="form.uren_begroot" @input="delete velden.uren_begroot" inputmode="decimal" placeholder="40" :aria-invalid="velden.uren_begroot ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.uren_begroot" x-text="velden.uren_begroot"></p>
			</div>
		</div>
		<div class="nieuwticket__rij">
			<div class="veld">
				<label class="veld__label" for="oz-deadline">Gewenste oplevering</label>
				<input id="oz-deadline" type="date" class="veld__invoer" x-model="form.deadline" :aria-invalid="velden.deadline ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.deadline" x-text="velden.deadline"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="oz-leider">Projectleider</label>
				<select id="oz-leider" class="veld__invoer" x-model.number="form.leider">
					<option value="0">Nog niemand</option>
					<?php foreach ( $k['team'] as $t ) : ?>
						<option value="<?php echo (int) $t['id']; ?>"><?php echo esc_html( $t['naam'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="veld__fout" x-show="velden.leider" x-text="velden.leider"></p>
			</div>
		</div>

		<div class="omzetdialoog__opties">
			<label class="vinkje"><input type="checkbox" x-model="form.checklist"> Startchecklist toevoegen</label>
			<label class="vinkje"><input type="checkbox" x-model="form.meenemen"> Scanrapport en notities meenemen</label>
			<label class="vinkje"><input type="checkbox" x-model="form.uitnodigen"> <span x-text="form.klant === 'nieuw' ? 'Klantaccount aanmaken en inloglink sturen' : 'Inloglink sturen naar het hoofdcontact'"></span></label>
			<label class="vinkje"><input type="checkbox" x-model="form.winnen"> Lead archiveren als Gewonnen</label>
		</div>

		<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
		<footer class="t10__voet">
			<span class="tekst-s secundair t10__toetsen">Je komt direct in het nieuwe project.</span>
			<button type="button" class="knop knop--spook" @click="sluit()">Annuleren</button>
			<button type="submit" class="knop knop--primair" :disabled="bezig"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Project aanmaken</button>
		</footer>
	</form>
</dialog>
