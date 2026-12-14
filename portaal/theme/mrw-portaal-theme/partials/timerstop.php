<?php
/**
 * T10 — Timer stoppen (Figma 15:2380). Eén keer per teampagina; opent via $store.timer.vraagStop().
 */
defined( 'ABSPATH' ) || exit;
?>
<dialog class="t10" x-data="mrwTimerStop" x-ref="dialog" @mrw-timer-stop.window="open()" @cancel.prevent="sluit()" aria-labelledby="t10-titel">
	<form class="t10__vorm" @submit.prevent="opslaan" novalidate>
		<header class="t10__kop">
			<h2 id="t10-titel" class="kop-h2">Timer stoppen</h2>
			<button type="button" class="paneel__sluit" @click="sluit()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
		</header>

		<div class="t10__kaart">
			<p class="tekst-s secundair" x-text="timer ? timer.nummer + ' · ' + timer.klant : ''"></p>
			<p class="t10__titel" x-text="timer ? timer.titel : ''"></p>
			<div class="t10__tijd">
				<label class="sr-only" for="t10-tijd">Tijd (uren:minuten)</label>
				<input id="t10-tijd" class="t10__klok" x-model="tijd" inputmode="numeric" autocomplete="off" :aria-invalid="velden.minuten ? 'true' : 'false'" aria-describedby="t10-bereik">
				<span id="t10-bereik" class="t10__bereik"><span x-text="bereik"></span><small>vandaag · pas de tijd aan als het nodig is</small></span>
			</div>
			<p class="veld__fout" x-show="velden.minuten" x-text="velden.minuten" x-cloak></p>
		</div>

		<label class="t10__label" for="t10-wat">Wat heb je gedaan? <span aria-hidden="true">*</span></label>
		<textarea id="t10-wat" class="t10__wat" x-ref="omschrijving" autofocus x-model="omschrijving" rows="3" maxlength="500" required
			@keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); opslaan(); }" :aria-invalid="velden.omschrijving ? 'true' : 'false'" aria-describedby="t10-hulp"></textarea>
		<p id="t10-hulp" class="tekst-s secundair" x-show="!velden.omschrijving">Verplicht · komt op de urenregel en in de export</p>
		<p class="veld__fout" x-show="velden.omschrijving" x-text="velden.omschrijving" x-cloak></p>

		<label class="t10__rij t10__schakel">
			<span><strong>Factureerbaar</strong> <span class="secundair" x-text="timer ? timer.voorstel.uitleg : ''"></span></span>
			<input type="checkbox" class="schakelaar" x-model="factureerbaar">
		</label>

		<label class="t10__rij" for="t10-kolom">
			<span class="secundair">Kaart verplaatsen naar</span>
			<span class="pilkeuze" :class="'pilkeuze--' + kolom">
				<span class="kolom__stip" aria-hidden="true"></span>
				<select id="t10-kolom" x-model="kolom">
					<template x-for="k in kolommen" :key="k.sleutel"><option :value="k.sleutel" x-text="k.naam" :selected="k.sleutel === kolom"></option></template>
				</select>
				<?php echo mrw_icoon( 'pijl-omlaag' ); // phpcs:ignore ?>
			</span>
		</label>

		<p class="veld__fout" role="alert" x-show="fout" x-text="fout" x-cloak></p>
		<footer class="t10__voet">
			<span class="tekst-s secundair t10__toetsen">Enter = opslaan · Esc = annuleren</span>
			<button type="button" class="knop knop--spook" @click="sluit()">Annuleren</button>
			<button type="submit" class="knop knop--primair" :disabled="bezig" :aria-busy="bezig"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?> Opslaan</button>
		</footer>
	</form>
</dialog>
