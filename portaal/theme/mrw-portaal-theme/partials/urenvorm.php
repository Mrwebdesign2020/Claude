<?php
/**
 * Formulier voor één tijdregel in T7 (nieuw of aanpassen). Leeft binnen mrwUren; velden in `form`.
 */
defined( 'ABSPATH' ) || exit;
?>
<form class="urenvorm" @submit.prevent="opslaan" novalidate @keydown.escape.stop="dicht()">
	<div class="urenvorm__raster">
		<div class="veld urenvorm__kaart">
			<label class="veld__label" for="uv-kaart">Kaart</label>
			<input id="uv-kaart" class="veld__invoer" x-model="form.kaart" list="kaartkeuze" placeholder="T-1042" autocomplete="off" :aria-invalid="fouten.kaart ? 'true' : 'false'" x-init="$nextTick(() => (form.kaart ? $refs.uvWat : $el).focus())">
			<p class="veld__fout" x-show="fouten.kaart" x-text="fouten.kaart"></p>
		</div>
		<div class="veld">
			<label class="veld__label" for="uv-datum">Datum</label>
			<input id="uv-datum" type="date" class="veld__invoer" x-model="form.datum" :aria-invalid="fouten.datum ? 'true' : 'false'">
			<p class="veld__fout" x-show="fouten.datum" x-text="fouten.datum"></p>
		</div>
		<div class="veld">
			<label class="veld__label" for="uv-van">Van</label>
			<input id="uv-van" type="time" class="veld__invoer" x-model="form.van" :aria-invalid="fouten.van ? 'true' : 'false'">
			<p class="veld__fout" x-show="fouten.van" x-text="fouten.van"></p>
		</div>
		<div class="veld">
			<label class="veld__label" for="uv-tot">Tot</label>
			<input id="uv-tot" type="time" class="veld__invoer" x-model="form.tot" @input="form.duur = ''" :aria-invalid="fouten.tot ? 'true' : 'false'">
			<p class="veld__fout" x-show="fouten.tot" x-text="fouten.tot"></p>
		</div>
		<div class="veld">
			<label class="veld__label" for="uv-duur">of duur</label>
			<input id="uv-duur" class="veld__invoer" x-model="form.duur" @input="form.tot = ''" placeholder="1:30" inputmode="decimal" :aria-invalid="fouten.duur ? 'true' : 'false'">
			<p class="veld__fout" x-show="fouten.duur" x-text="fouten.duur"></p>
		</div>
	</div>
	<div class="veld">
		<label class="veld__label" for="uv-wat">Wat heb je gedaan?</label>
		<textarea id="uv-wat" x-ref="uvWat" class="veld__invoer" rows="2" maxlength="500" x-model="form.omschrijving" :aria-invalid="fouten.omschrijving ? 'true' : 'false'"></textarea>
		<p class="veld__fout" x-show="fouten.omschrijving" x-text="fouten.omschrijving"></p>
	</div>
	<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
	<div class="urenvorm__voet">
		<label class="urenrij__fact"><input type="checkbox" class="schakelaar" x-model="form.factureerbaar" @change="form.factGeraakt = true"> <span>Factureerbaar <small class="secundair" x-show="bewerk === 'nieuw' && !form.factGeraakt">automatisch volgens contract</small></span></label>
		<button type="button" class="knop knop--spook urenvorm__weg" x-show="bewerk !== 'nieuw'" @click="verwijder()">Verwijderen</button>
		<button type="button" class="knop knop--spook" @click="dicht()">Annuleren</button>
		<button type="submit" class="knop knop--primair" :disabled="bezig" :aria-busy="bezig">Opslaan</button>
	</div>
</form>
