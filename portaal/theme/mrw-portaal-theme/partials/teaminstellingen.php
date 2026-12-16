<?php
/**
 * T15 — Instellingen (Figma 26:4001). Links de tabs, midden de tab, rechts het team.
 *
 * @var array $args tab, data (de gegevens van de tab), team (Instellingen::team)
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Instellingen;

$tab   = $args['tab'];
$data  = $args['data'];
$team  = $args['team'];
$basis = home_url( '/team/instellingen/' );
$nav   = array(
	'Werkomgeving' => array(
		'borden'     => array( 'Borden & kolommen', 'bord' ),
		'contracten' => array( 'Contracten & uren', 'clock' ),
		'checklists' => array( 'Checklist-sjablonen', 'checklist' ),
		'team'       => array( 'Gebruikers & rollen', 'gebruikers' ),
	),
	'Koppelingen'  => array(
		'scanformulier' => array( 'Scanformulier', 'bliksem' ),
		'briefing'    => array( 'Ochtendbriefing', 'zon' ),
		'claude'      => array( 'Claude Code', 'bericht' ),
		'email'       => array( 'E-mails & meldingen', 'mail' ),
		'beveiliging' => array( 'Beveiliging', 'slot' ),
	),
);
$rollen = Instellingen::ROLLEN;
?>
<header class="teamkop">
	<div>
		<h1 class="kop-h1 teamkop__titel">Instellingen</h1>
		<p class="teamkop__sub">Alleen zichtbaar voor beheerders · via je naam linksonder</p>
	</div>
	<?php get_template_part( 'partials/teamtimer' ); ?>
</header>

<div class="instellingen" x-data="mrwInstellingen(<?php echo esc_attr( wp_json_encode( array( 'team' => $team ) ) ); ?>)">
	<nav class="instellingen__nav" aria-label="Instellingen">
		<?php foreach ( $nav as $groep => $items ) : ?>
			<p class="instellingen__groep"><?php echo esc_html( $groep ); ?></p>
			<ul role="list">
				<?php foreach ( $items as $sleutel => $item ) : ?>
					<li>
						<?php if ( ! empty( $item[2] ) ) : ?>
							<span class="instellingen__link instellingen__link--later" title="Komt in fase 2"><?php echo mrw_icoon( $item[1] ); // phpcs:ignore ?><span><?php echo esc_html( $item[0] ); ?></span><span class="instellingen__later">later</span></span>
						<?php else : ?>
							<a class="instellingen__link" href="<?php echo esc_url( $basis . $sleutel ); ?>"<?php echo $sleutel === $tab ? ' aria-current="page"' : ''; ?>><?php echo mrw_icoon( $item[1] ); // phpcs:ignore ?><span><?php echo esc_html( $item[0] ); ?></span></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endforeach; ?>
	</nav>

	<section class="kaartvak instellingen__hoofd" aria-labelledby="i-titel">
		<?php if ( 'borden' === $tab ) : ?>
			<div x-data="mrwKolommen(<?php echo esc_attr( wp_json_encode( $data ) ); ?>)">
				<h2 id="i-titel" class="kop-h2">Borden &amp; kolommen</h2>
				<p class="instellingen__uitleg">Sleep de kolommen om de volgorde te wijzigen. Klanten zien alleen wat bij “Klant ziet” staat.</p>
				<nav class="segment instellingen__borden" aria-label="Bord">
					<?php foreach ( Instellingen::BORDEN as $sleutel => $naam ) : ?>
						<a class="segment__optie" href="<?php echo esc_url( add_query_arg( 'bord', $sleutel, $basis . 'borden' ) ); ?>" aria-current="<?php echo $sleutel === $data['bord'] ? 'true' : 'false'; ?>"><?php echo esc_html( $naam ); ?></a>
					<?php endforeach; ?>
				</nav>
				<div class="kolomtabel" role="table" aria-label="Kolommen">
					<div class="kolomtabel__kop" role="row">
						<span role="columnheader"><span class="sr-only">Volgorde</span></span>
						<span role="columnheader">Kolom</span>
						<span role="columnheader">Klant ziet</span>
						<span role="columnheader" x-show="mail">Mail klant</span>
						<span role="columnheader"><span class="sr-only">Meer</span></span>
					</div>
					<div class="kolomtabel__rijen" x-ref="rijen" role="rowgroup">
						<template x-for="(k, i) in kolommen" :key="k.id">
							<div class="kolomrij" role="row" :data-id="k.id" :data-naam="k.naam" :class="{ 'kolomrij--eind': k.eind }">
								<span role="cell" class="kolomrij__greep" :class="{ 'kolomrij__greep--vast': k.eind }" :title="k.eind ? 'Eindkolommen staan altijd achteraan' : 'Sleep om te verplaatsen'" aria-hidden="true">⋮⋮</span>
								<span role="cell" class="kolomrij__naam">
									<span class="kolom__stip" :class="'kolom__stip--' + kleur(k)" aria-hidden="true"></span>
									<input class="kolomrij__invoer" :value="k.naam" maxlength="40" :aria-label="'Naam van kolom ' + k.naam" @change="wijzig(k, { naam: $event.target.value })" @keydown.enter.prevent="$event.target.blur()">
								</span>
								<span role="cell">
									<input class="kolomrij__label" list="i-labels" :value="k.klant_label" maxlength="40" placeholder="Niet zichtbaar" :aria-label="'Wat de klant ziet bij ' + k.naam" @change="wijzig(k, { klant_label: $event.target.value })" @keydown.enter.prevent="$event.target.blur()">
								</span>
								<span role="cell" x-show="mail">
									<input type="checkbox" class="schakelaar" :checked="k.mail_klant" :aria-label="'Klant mailen bij ' + k.naam" @change="wijzig(k, { mail_klant: $event.target.checked }, $event.target)">
								</span>
								<span role="cell" class="kolomrij__meer">
									<details class="menu" @keydown.escape="$el.open = false" @click.outside="$el.open = false">
										<summary class="knop knop--spook" :aria-label="'Meer voor ' + k.naam">···</summary>
										<div class="menu__lijst">
											<button type="button" @click="schuif(i, -1); $el.closest('details').open = false" :disabled="k.eind || i === 0">Omhoog</button>
											<button type="button" @click="schuif(i, 1); $el.closest('details').open = false" :disabled="k.eind || !kolommen[i + 1] || kolommen[i + 1].eind">Omlaag</button>
											<button type="button" class="menu__gevaar" x-show="k.eigen" @click="verwijder(k); $el.closest('details').open = false">Verwijderen</button>
											<p class="menu__noot" x-show="!k.eigen">Standaardkolom: hernoemen kan, verwijderen niet.</p>
										</div>
									</details>
								</span>
							</div>
						</template>
					</div>
					<form class="kolomtabel__nieuw" @submit.prevent="voegToe()" x-show="nieuw !== null">
						<input class="veld__invoer" x-ref="nieuw" x-model="nieuw" maxlength="40" placeholder="Naam van de kolom, bijv. Controle" aria-label="Naam van de nieuwe kolom">
						<button type="submit" class="knop knop--donker" :disabled="bezig">Toevoegen</button>
						<button type="button" class="knop knop--spook" @click="nieuw = null">Annuleren</button>
					</form>
					<button type="button" class="kolomtabel__toevoegen" x-show="nieuw === null" @click="nieuw = ''; $nextTick(() => $refs.nieuw.focus())"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Kolom toevoegen</button>
				</div>
				<datalist id="i-labels"><template x-for="l in labels" :key="l"><option :value="l"></option></template></datalist>
				<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
				<p class="instellingen__noot" x-show="mail"><?php echo mrw_icoon( 'bliksem' ); // phpcs:ignore ?> <span>Automatisch: reageert de klant op een kaart in “Wacht op klant”, dan gaat die terug naar “Ingepland”. Staat “Mail klant” aan, dan krijgt de klant een mail als een ticket naar die kolom gaat.</span></p>
			</div>

			<div class="labelbeheer" id="labels" x-data="mrwLabels(<?php echo esc_attr( wp_json_encode( array( 'bord' => $data['bord'], 'labels' => $data['labels_bord'], 'kleuren' => $data['kleuren'] ) ) ); ?>)">
				<h3 class="kop-h3">Labels</h3>
				<p class="instellingen__uitleg">Labels zet je op kaarten om ze te groeperen, bijvoorbeeld “WooCommerce” of “Wacht op hosting”. Alleen het team ziet ze. Op het bord kun je erop filteren.</p>
				<ul class="labellijst" role="list">
					<template x-for="l in labels" :key="l.id">
						<li class="labellijst__rij" :data-label="l.id">
							<span class="labelchip" :class="'labelchip--' + l.kleur" x-text="l.naam"></span>
							<input class="kolomrij__invoer" :value="l.naam" maxlength="30" :aria-label="'Naam van label ' + l.naam" @change="wijzig(l, { naam: $event.target.value }, $event.target)" @keydown.enter.prevent="$event.target.blur()">
							<select class="veld__invoer labellijst__kleur" :aria-label="'Kleur van label ' + l.naam" @change="wijzig(l, { kleur: $event.target.value }, $event.target)">
								<template x-for="(naam, sleutel) in kleuren" :key="sleutel"><option :value="sleutel" :selected="sleutel === l.kleur" x-text="naam"></option></template>
							</select>
							<span class="tekst-s secundair labellijst__aantal" x-text="l.aantal === 1 ? '1 kaart' : l.aantal + ' kaarten'"></span>
							<button type="button" class="knop knop--spook menu__gevaar" @click="verwijder(l)" :aria-label="'Label ' + l.naam + ' verwijderen'">Verwijderen</button>
						</li>
					</template>
				</ul>
				<p class="lijst__leeg" x-show="!labels.length">Nog geen labels voor dit bord.</p>
				<form class="labelbeheer__nieuw" @submit.prevent="voegToe()">
					<input class="veld__invoer" id="label-nieuw" x-model="nieuw.naam" maxlength="30" placeholder="Nieuw label, bijv. WooCommerce" aria-label="Naam van het nieuwe label">
					<select class="veld__invoer labellijst__kleur" x-model="nieuw.kleur" aria-label="Kleur van het nieuwe label">
						<template x-for="(naam, sleutel) in kleuren" :key="sleutel"><option :value="sleutel" x-text="naam"></option></template>
					</select>
					<button type="submit" class="knop knop--donker" :disabled="bezig">Label toevoegen</button>
				</form>
				<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
			</div>

		<?php elseif ( 'contracten' === $tab ) : ?>
			<div x-data="mrwContracten(<?php echo esc_attr( wp_json_encode( $data ) ); ?>)">
				<h2 id="i-titel" class="kop-h2">Contracten &amp; uren</h2>
				<p class="instellingen__uitleg"><span x-text="d.aantal"></span> van de <span x-text="d.klanten.length"></span> actieve klanten hebben een contract. Uren per maand tellen mee in Rapportage.</p>
				<div class="instellingen__tabel">
					<table class="lijst__tabel">
						<thead><tr><th scope="col" class="cel">Klant</th><th scope="col" class="cel">Contract</th><th scope="col" class="cel lijst__getal">Uren/mnd</th><th scope="col" class="cel">Klant ziet uren</th><th scope="col" class="cel"><span class="sr-only">Wijzigen</span></th></tr></thead>
						<tbody>
							<template x-for="k in d.klanten" :key="k.id">
								<tr :data-klant="k.id">
									<td><span class="instellingen__wie"><span class="avatar avatar--klein avatar--klant" aria-hidden="true" x-text="k.initialen"></span><span x-text="k.naam"></span></span></td>
									<td><span x-text="k.contract ? k.contract.naam : 'Geen contract'" :class="{ secundair: !k.contract }"></span><span class="instellingen__klein" x-show="k.contract && k.contract.eind" x-text="k.contract && k.contract.eind ? 't/m ' + datum(k.contract.eind) : ''"></span></td>
									<td class="lijst__getal lijst__tijd" x-text="k.contract ? k.contract.uren : '—'"></td>
									<td><input type="checkbox" class="schakelaar" :checked="k.uren_zichtbaar" :aria-label="'Uren zichtbaar voor ' + k.naam" @change="zichtbaar(k, $event.target)"></td>
									<td class="lijst__getal"><button type="button" class="knop knop--spook" @click="open(k)" x-text="k.contract ? 'Wijzig' : 'Contract toevoegen'"></button></td>
								</tr>
							</template>
						</tbody>
					</table>
				</div>
				<p class="lijst__leeg" x-show="!d.klanten.length">Nog geen actieve klanten.</p>

				<dialog class="t10 nieuwticket" x-ref="dialoog" @cancel.prevent="$refs.dialoog.close()" aria-labelledby="ic-titel">
					<form class="t10__vorm" @submit.prevent="bewaar()" novalidate>
						<header class="t10__kop">
							<h2 id="ic-titel" class="kop-h2" x-text="'Contract · ' + (klant ? klant.naam : '')"></h2>
							<button type="button" class="paneel__sluit" @click="$refs.dialoog.close()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
						</header>
						<div class="veld">
							<label class="veld__label" for="ic-naam">Naam</label>
							<input id="ic-naam" class="veld__invoer" x-ref="naam" x-model="form.naam" maxlength="100" placeholder="Onderhoud Plus" :aria-invalid="velden.naam ? 'true' : 'false'">
							<p class="veld__fout" x-show="velden.naam" x-text="velden.naam"></p>
						</div>
						<div class="nieuwticket__rij">
							<div class="veld">
								<label class="veld__label" for="ic-uren">Uren per maand</label>
								<input id="ic-uren" class="veld__invoer veld__invoer--mono" x-model.trim="form.uren" placeholder="3:00" inputmode="numeric" :aria-invalid="velden.uren ? 'true' : 'false'">
								<p class="veld__fout" x-show="velden.uren" x-text="velden.uren"></p>
							</div>
							<div class="veld">
								<label class="veld__label" for="ic-reactie">Reactietijd (uren, intern)</label>
								<input id="ic-reactie" class="veld__invoer veld__invoer--mono" x-model.trim="form.reactietijd" placeholder="Leeg" inputmode="numeric" :aria-invalid="velden.reactietijd ? 'true' : 'false'">
								<p class="veld__fout" x-show="velden.reactietijd" x-text="velden.reactietijd"></p>
							</div>
						</div>
						<div class="nieuwticket__rij">
							<div class="veld">
								<label class="veld__label" for="ic-start">Start</label>
								<input id="ic-start" type="date" class="veld__invoer" x-model="form.start" :aria-invalid="velden.start ? 'true' : 'false'">
								<p class="veld__fout" x-show="velden.start" x-text="velden.start"></p>
							</div>
							<div class="veld">
								<label class="veld__label" for="ic-eind">Einde (optioneel)</label>
								<input id="ic-eind" type="date" class="veld__invoer" x-model="form.eind" :aria-invalid="velden.eind ? 'true' : 'false'">
								<p class="veld__fout" x-show="velden.eind" x-text="velden.eind"></p>
							</div>
						</div>
						<p class="tekst-s secundair">De reactietijd is alleen voor de prioriteit in de briefing. Klanten zien geen termijnen.</p>
						<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
						<footer class="t10__voet">
							<button type="button" class="knop knop--spook instellingen__stop" x-show="klant && klant.contract" @click="beeindig()">Contract beëindigen</button>
							<button type="button" class="knop knop--spook" @click="$refs.dialoog.close()">Annuleren</button>
							<button type="submit" class="knop knop--primair" :disabled="bezig">Opslaan</button>
						</footer>
					</form>
				</dialog>
			</div>

		<?php elseif ( 'checklists' === $tab ) : ?>
			<div x-data="mrwSjablonen(<?php echo esc_attr( wp_json_encode( $data ) ); ?>)" class="instellingen__vorm">
				<div class="instellingen__kopregel">
					<div>
						<h2 id="i-titel" class="kop-h2">Checklist-sjablonen</h2>
						<p class="instellingen__uitleg">Vaste lijsten die je bij een nieuw project kiest, of later op de checklist van een project zet. Wijzigen raakt bestaande projecten niet.</p>
					</div>
					<button type="button" class="knop knop--secundair" @click="nieuw()" :disabled="open === 0 || d.sjablonen.length >= d.max"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Nieuw sjabloon</button>
				</div>

				<ul class="sjablonen" role="list">
					<template x-for="s in lijst" :key="s.id">
						<li class="sjabloon" :class="{ 'sjabloon--open': open === s.id }">
							<div class="sjabloon__kop" x-show="open !== s.id">
								<span class="sjabloon__icoon" aria-hidden="true"><?php echo mrw_icoon( 'checklist' ); // phpcs:ignore ?></span>
								<span class="sjabloon__naam"><strong x-text="s.naam"></strong><span class="tekst-s secundair" x-text="s.punten.length + (s.punten.length === 1 ? ' punt' : ' punten') + ' · ' + s.punten.slice(0, 3).join(', ') + (s.punten.length > 3 ? ' …' : '')"></span></span>
								<button type="button" class="knop knop--spook" @click="bewerk(s)" :aria-label="'Bewerk ' + s.naam"><?php echo mrw_icoon( 'potlood' ); // phpcs:ignore ?> Bewerken</button>
							</div>
							<form x-show="open === s.id" @submit.prevent="bewaar()" class="sjabloon__vorm" novalidate>
								<div class="veld">
									<label class="veld__label" :for="'sj-naam-' + s.id">Naam</label>
									<input :id="'sj-naam-' + s.id" class="veld__invoer" x-model="form.naam" maxlength="80" :aria-invalid="velden.naam ? 'true' : 'false'" x-effect="if (open === s.id) $nextTick(() => $el.focus())">
									<p class="veld__fout" x-show="velden.naam" x-text="velden.naam"></p>
								</div>
								<div class="veld">
									<label class="veld__label" :for="'sj-punten-' + s.id">Punten, één per regel</label>
									<textarea :id="'sj-punten-' + s.id" class="veld__invoer sjabloon__punten" rows="8" x-model="form.punten" :aria-invalid="velden.punten ? 'true' : 'false'" :aria-describedby="'sj-tel-' + s.id"></textarea>
									<p class="tekst-s secundair" :id="'sj-tel-' + s.id" x-text="telling + ' van maximaal ' + d.max_punten + ' punten'"></p>
									<p class="veld__fout" x-show="velden.punten" x-text="velden.punten"></p>
								</div>
								<div class="sjabloon__knoppen">
									<button type="submit" class="knop knop--primair" :disabled="bezig">Opslaan</button>
									<button type="button" class="knop knop--spook" @click="annuleer()">Annuleren</button>
									<button type="button" class="knop knop--spook knop--gevaar" x-show="s.id" @click="verwijder(s)">Verwijderen</button>
								</div>
							</form>
						</li>
					</template>
				</ul>
				<p class="secundair" x-show="!lijst.length">Nog geen sjablonen. Maak er een met de knop hierboven.</p>
				<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
				<p class="instellingen__ok" role="status" x-text="ok"></p>
			</div>

		<?php elseif ( 'scanformulier' === $tab ) : ?>
			<div x-data="mrwScanformulier(<?php echo esc_attr( wp_json_encode( $data ) ); ?>)" class="instellingen__vorm scanformulier">
				<div class="instellingen__kopregel">
					<div>
						<h2 id="i-titel" class="kop-h2">Scanformulier</h2>
						<p class="instellingen__uitleg">Het gratis-scanformulier op de hoofdsite stuurt elke inzending hierheen. Er komt dan een lead in Nieuw binnen en het team krijgt een mail. Elk verzoek is ondertekend met een geheim; zonder geldige handtekening gebeurt er niets.</p>
					</div>
				</div>

				<section class="scanblok" aria-labelledby="sf-adres">
					<h3 id="sf-adres" class="kop-h3">Adres voor de hoofdsite</h3>
					<div class="scanblok__regel">
						<code class="scanblok__code" x-text="d.endpoint"></code>
						<button type="button" class="knop knop--spook" @click="kopieer(d.endpoint, 'Adres gekopieerd.')">Kopiëren</button>
					</div>
				</section>

				<section class="scanblok" aria-labelledby="sf-geheim">
					<h3 id="sf-geheim" class="kop-h3">Geheim</h3>
					<template x-if="geheim">
						<div class="scanblok__nieuw" role="status">
							<p><strong>Kopieer dit geheim nu.</strong> Je ziet het maar één keer. Zet het op de hoofdsite in wp-config.php als <code>MRW_LEAD_GEHEIM</code>.</p>
							<div class="scanblok__regel">
								<code class="scanblok__code" x-text="geheim"></code>
								<button type="button" class="knop knop--secundair" @click="kopieer(geheim, 'Geheim gekopieerd.')">Kopiëren</button>
							</div>
						</div>
					</template>
					<p class="secundair" x-show="!geheim && d.heeft_geheim">Ingesteld <span x-show="d.sinds" x-text="'op ' + d.sinds"></span> · eindigt op <code x-text="'…' + d.geheim_eind"></code></p>
					<p class="secundair" x-show="!geheim && !d.heeft_geheim">Nog geen geheim. Maak er een aan; daarna kan de hoofdsite leads sturen.</p>
					<button type="button" class="knop" :class="d.heeft_geheim ? 'knop--spook' : 'knop--primair'" @click="nieuwGeheim()" :disabled="bezig" x-text="d.heeft_geheim ? 'Nieuw geheim maken' : 'Geheim aanmaken'"></button>
					<p class="tekst-s secundair" x-show="d.heeft_geheim">Een nieuw geheim maakt het oude meteen ongeldig. Zet het nieuwe daarna direct op de hoofdsite.</p>
				</section>

				<section class="scanblok" aria-labelledby="sf-koppeling">
					<h3 id="sf-koppeling" class="kop-h3">Velden koppelen</h3>
					<p class="tekst-s secundair">Welk veld uit het formulier hoort bij welk gegeven? Gebruik een punt voor een veld binnen een veld, bijvoorbeeld <code>scan.score</code>. Laat leeg om niet over te nemen.</p>
					<form class="koppeling" @submit.prevent="bewaarKoppeling()" novalidate>
						<template x-for="(label, veld) in d.velden" :key="veld">
							<div class="koppeling__rij">
								<label class="koppeling__label" :for="'sf-' + veld" x-text="label"></label>
								<span class="koppeling__pijl" aria-hidden="true">←</span>
								<div>
									<input :id="'sf-' + veld" class="veld__invoer veld__invoer--mono" x-model.trim="koppeling[veld]" @input="delete velden[veld]" :aria-invalid="velden[veld] ? 'true' : 'false'" placeholder="niet overnemen">
									<p class="veld__fout" x-show="velden[veld]" x-text="velden[veld]"></p>
								</div>
							</div>
						</template>
						<button type="submit" class="knop knop--primair" :disabled="bezig">Koppeling opslaan</button>
					</form>
				</section>

				<section class="scanblok" aria-labelledby="sf-laatste">
					<h3 id="sf-laatste" class="kop-h3">Laatste inzendingen</h3>
					<div class="instellingen__tabel" x-show="d.inzendingen.length">
						<table class="lijst__tabel">
							<thead><tr><th scope="col" class="cel">Ontvangen</th><th scope="col" class="cel">Wie</th><th scope="col" class="cel">Status</th><th scope="col" class="cel">Lead</th></tr></thead>
							<tbody>
								<template x-for="i in d.inzendingen" :key="i.id">
									<tr>
										<td class="cel tekst-s" x-text="i.wanneer"></td>
										<td class="cel" x-text="i.wie"></td>
										<td class="cel"><span class="inzendingstatus" :class="'inzendingstatus--' + i.status" x-text="i.label"></span></td>
										<td class="cel"><a x-show="i.url" :href="i.url" x-text="i.nummer"></a></td>
									</tr>
								</template>
							</tbody>
						</table>
					</div>
					<p class="secundair" x-show="!d.inzendingen.length">Nog geen inzendingen ontvangen.</p>
				</section>

				<section class="scanblok" aria-labelledby="sf-code">
					<h3 id="sf-code" class="kop-h3">Code voor de hoofdsite</h3>
					<p class="tekst-s secundair">Zet deze functie in een plugin of in functions.php van de hoofdsite en roep <code>mrw_stuur_lead()</code> aan na het verwerken van het scanformulier. Het geheim staat niet in de code, maar in wp-config.php.</p>
					<pre class="scanblok__pre"><code x-text="d.snippet"></code></pre>
					<button type="button" class="knop knop--spook" @click="kopieer(d.snippet, 'Code gekopieerd.')">Code kopiëren</button>
				</section>

				<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
				<p class="instellingen__ok" role="status" x-text="ok"></p>
			</div>

		<?php elseif ( 'team' === $tab ) : ?>
			<div>
				<div class="instellingen__kopregel">
					<div>
						<h2 id="i-titel" class="kop-h2">Gebruikers &amp; rollen</h2>
						<p class="instellingen__uitleg">Medewerkers werken op de borden en schrijven uren. Beheerders zien ook rapportage, klanten en deze instellingen.</p>
					</div>
					<button type="button" class="knop knop--donker" @click="uitnodigen()"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Uitnodigen</button>
				</div>
				<div class="instellingen__tabel">
					<table class="lijst__tabel">
						<thead><tr><th scope="col" class="cel">Naam</th><th scope="col" class="cel">Rol</th><th scope="col" class="cel">Laatst ingelogd</th><th scope="col" class="cel"><span class="sr-only">Toegang</span></th></tr></thead>
						<tbody>
							<template x-for="u in team" :key="u.id">
								<tr :data-teamlid="u.id">
									<td><span class="instellingen__wie"><span class="avatar avatar--klein" aria-hidden="true" x-text="u.initialen"></span><span><strong x-text="u.naam + (u.ik ? ' (jij)' : '')"></strong><span class="instellingen__klein" x-text="u.email"></span></span></span></td>
									<td>
										<template x-if="!u.vast"><label class="filterkeuze filterkeuze--klein"><span class="sr-only" x-text="'Rol van ' + u.naam"></span><select :value="u.rol" @change="zetRol(u, $event.target)"><?php foreach ( $rollen as $slug => $naam ) : ?><option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $naam ); ?></option><?php endforeach; ?></select></label></template>
										<template x-if="u.vast"><span class="secundair" x-text="u.rolnaam"></span></template>
									</td>
									<td class="lijst__laatst" x-text="u.laatst || 'Nog niet'"></td>
									<td class="lijst__getal"><button type="button" class="knop knop--spook instellingen__stop" x-show="!u.vast" @click="trekIn(u)">Toegang intrekken</button></td>
								</tr>
							</template>
						</tbody>
					</table>
				</div>
				<p class="veld__fout" role="alert" x-show="teamFout" x-text="teamFout"></p>
				<p class="tekst-s secundair">WordPress-beheerders beheer je in WordPress zelf. Intrekken haalt de toegang weg en logt overal uit; geschreven uren blijven bewaard.</p>
			</div>

		<?php elseif ( 'briefing' === $tab ) : ?>
			<div x-data="mrwBriefingKoppeling(<?php echo esc_attr( wp_json_encode( $data ) ); ?>)" class="instellingen__vorm">
				<h2 id="i-titel" class="kop-h2">Ochtendbriefing</h2>
				<p class="instellingen__uitleg">Elke ochtend om 05:00 leest een geplande Claude-taak het portaal, beoordeelt de tickets en zet de briefing klaar op <a href="<?php echo esc_url( home_url( '/team/briefing' ) ); ?>">Briefing</a>. De taak mag alleen lezen, voorstellen doen en de briefing opslaan.</p>

				<div class="briefingstatus" :class="{ 'briefingstatus--let': !d.laatste || d.laatste.te_laat }" role="status">
					<template x-if="d.laatste">
						<p><strong>Laatste briefing:</strong> <span x-text="d.laatste.label"></span><span x-show="d.laatste.gemaild" x-text="' · ' + d.laatste.gemaild + (d.laatste.gemaild === 1 ? ' mail' : ' mails') + ' verstuurd'"></span><span x-show="d.laatste.te_laat">. Dat is meer dan een dag geleden: controleer de geplande taak.</span></p>
					</template>
					<template x-if="!d.laatste"><p><strong>Nog geen briefing ontvangen.</strong> Volg de stappen hieronder.</p></template>
				</div>

				<section class="koppelstap" aria-labelledby="ks-1">
					<h3 id="ks-1" class="kop-h3"><span class="koppelstap__nr">1</span> Account voor de briefing</h3>
					<template x-if="!d.account">
						<div>
							<p class="secundair">Een apart account met de rol Briefing. Het kan niet inloggen met een wachtwoord en niets wijzigen behalve AI-voorstellen en de briefing.</p>
							<button type="button" class="knop knop--secundair" :disabled="bezig" @click="maakAccount()">Account aanmaken</button>
						</div>
					</template>
					<template x-if="d.account"><p>Account <code x-text="d.account.login"></code> staat klaar.</p></template>
				</section>

				<section class="koppelstap" aria-labelledby="ks-2" :class="{ 'koppelstap--uit': !d.account }">
					<h3 id="ks-2" class="kop-h3"><span class="koppelstap__nr">2</span> Sleutel (applicatiewachtwoord)</h3>
					<p class="secundair" x-show="d.account && !d.beschikbaar">Applicatiewachtwoorden werken alleen via https. Op deze site staan ze uit.</p>
					<template x-if="nieuw">
						<div class="sleutelnieuw">
							<p><strong>Kopieer deze sleutel nu.</strong> Je ziet hem maar één keer.</p>
							<div class="sleutelnieuw__regel"><code x-ref="sleutel" x-text="nieuw.wachtwoord"></code><button type="button" class="knop knop--spook" @click="kopieer()" x-text="gekopieerd ? 'Gekopieerd' : 'Kopiëren'"></button></div>
							<p class="tekst-s secundair">Bewaar hem als geheim bij de geplande taak: host <code x-text="host"></code>, gebruikersnaam <code x-text="nieuw.login"></code>, wachtwoord deze sleutel (Basic-authenticatie). Plak hem nergens anders.</p>
						</div>
					</template>
					<div class="instellingen__tabel" x-show="d.sleutels.length">
						<table class="lijst__tabel">
							<thead><tr><th scope="col" class="cel">Sleutel</th><th scope="col" class="cel">Gemaakt</th><th scope="col" class="cel">Laatst gebruikt</th><th scope="col" class="cel"><span class="sr-only">Intrekken</span></th></tr></thead>
							<tbody>
								<template x-for="s in d.sleutels" :key="s.uuid">
									<tr :data-sleutel="s.naam">
										<td x-text="s.naam"></td><td x-text="s.gemaakt"></td><td x-text="s.gebruikt"></td>
										<td class="lijst__getal"><button type="button" class="knop knop--spook" :disabled="bezig" @click="trekIn(s)">Intrekken</button></td>
									</tr>
								</template>
							</tbody>
						</table>
					</div>
					<button type="button" class="knop knop--secundair" x-show="d.account" :disabled="bezig || !d.beschikbaar" @click="nieuweSleutel()">Nieuwe sleutel maken</button>
				</section>

				<section class="koppelstap" aria-labelledby="ks-3">
					<h3 id="ks-3" class="kop-h3"><span class="koppelstap__nr">3</span> Wie krijgt de briefing per mail?</h3>
					<p class="secundair">Niemand aangevinkt: alle beheerders. De mail gaat alleen naar het team, nooit naar klanten.</p>
					<fieldset class="ontvangers">
						<legend class="sr-only">Ontvangers</legend>
						<template x-for="u in d.team" :key="u.id">
							<label class="ontvangers__rij"><input type="checkbox" :value="u.id" :checked="!d.standaard && d.ontvangers.includes(u.id)" @change="wisselOntvanger(u.id, $event.target.checked)"> <span x-text="u.naam"></span> <span class="tekst-s secundair" x-show="u.beheer">beheerder</span></label>
						</template>
					</fieldset>
					<p class="tekst-s secundair" x-text="'Nu: ' + d.team.filter((u) => d.ontvangers.includes(u.id)).map((u) => u.naam).join(', ')"></p>
				</section>

				<section class="koppelstap" aria-labelledby="ks-4">
					<h3 id="ks-4" class="kop-h3"><span class="koppelstap__nr">4</span> De geplande taak</h3>
					<p class="secundair">Maak in Claude Code een geplande taak voor elke dag om 05:00 (Europe/Amsterdam) met de instructies uit <code>portaal/briefing/PROMPT.md</code> in de repository. De taak gebruikt deze API:</p>
					<p><code x-text="d.api"></code></p>
				</section>

				<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
				<p class="instellingen__ok" role="status" x-text="ok"></p>
			</div>

		<?php elseif ( 'claude' === $tab ) : ?>
			<div x-data="mrwClaudeKoppeling(<?php echo esc_attr( wp_json_encode( $data ) ); ?>)" class="instellingen__vorm">
				<h2 id="i-titel" class="kop-h2">Claude Code</h2>
				<p class="instellingen__uitleg">Met deze koppeling leest Claude Code de tickets en projecten uit het portaal, inclusief screenshots en bestanden. Zo kun je in de map van een klantwebsite zeggen: "pak de open tickets van project P-1004 op". Met een sleutel die mag schrijven kan Claude ook de status, prioriteit, interne notities en tijd bijwerken. Reacties aan klanten worden altijd een concept dat jij verstuurt.</p>

				<section class="koppelstap" aria-labelledby="kc-1">
					<h3 id="kc-1" class="kop-h3"><span class="koppelstap__nr">1</span> Persoonlijke sleutel maken</h3>
					<p class="secundair">Eén sleutel per computer. Hij werkt alleen voor deze koppeling (niet om in te loggen) en ziet wat jij als teamlid ziet.</p>
					<div class="claudesleutel__maak">
						<label class="sr-only" for="kc-naam">Naam van de sleutel</label>
						<input id="kc-naam" class="veld__invoer" x-model="naam" maxlength="60" placeholder="Bijvoorbeeld: MacBook Ilias" @keydown.enter.prevent="nieuweSleutel()">
						<button type="button" class="knop knop--secundair" :disabled="bezig || d.sleutels.length >= d.max" @click="nieuweSleutel()">Sleutel maken</button>
					</div>
					<label class="claudesleutel__vink"><input type="checkbox" x-model="schrijven"> <span><strong>Mag ook schrijven</strong><br><span class="tekst-s secundair">Status, prioriteit, toewijzen, interne notities, tijd en checklist direct. Reacties aan klanten en statussen waarbij de klant mail krijgt, worden een concept dat je in het portaal verstuurt.</span></span></label>
					<p class="tekst-s secundair" x-show="d.sleutels.length >= d.max" x-text="'Je hebt al ' + d.max + ' sleutels. Trek eerst een oude in.'"></p>
				</section>

				<section class="koppelstap" aria-labelledby="kc-2" :class="{ 'koppelstap--uit': !nieuw }">
					<h3 id="kc-2" class="kop-h3"><span class="koppelstap__nr">2</span> Toevoegen aan Claude Code</h3>
					<template x-if="nieuw">
						<div class="sleutelnieuw">
							<p><strong>Kopieer deze opdracht nu</strong> en plak hem in je terminal. De sleutel zie je maar één keer.</p>
							<div class="sleutelnieuw__regel"><code x-ref="opdracht" x-text="opdracht"></code><button type="button" class="knop knop--spook" @click="kopieer()" x-text="gekopieerd ? 'Gekopieerd' : 'Kopiëren'"></button></div>
							<p class="tekst-s secundair">Daarna werkt de koppeling "portaal" in al je projecten. Controleer met <code>claude mcp list</code>. Plak de sleutel nergens anders, en niet in een repository.</p>
						</div>
					</template>
					<p class="secundair" x-show="!nieuw">Na stap 1 verschijnt hier de opdracht om te plakken.</p>
				</section>

				<section class="koppelstap" aria-labelledby="kc-3">
					<h3 id="kc-3" class="kop-h3"><span class="koppelstap__nr">3</span> Gebruiken</h3>
					<p class="secundair">Vraag het gewoon in Claude Code, bijvoorbeeld:</p>
					<ul class="claudesleutel__voorbeelden">
						<li>"Welke open tickets heeft project P-1004?"</li>
						<li>"Lees ticket T-1042, bekijk de screenshots en los het op."</li>
						<li>"Welke tickets van bakkerijjansen.nl staan op Ingepland?"</li>
						<li>Met schrijven: "Zet T-1042 op Bezig, schrijf 45 minuten en zet een reactie voor de klant klaar."</li>
					</ul>
					<p class="tekst-s secundair">Tip: zet in de <code>CLAUDE.md</code> van een klantwebsite een regel als "Project in het portaal: P-1004". Dan weet Claude welke tickets erbij horen.</p>
				</section>

				<div class="instellingen__tabel" x-show="d.sleutels.length">
					<table class="lijst__tabel">
						<thead><tr><th scope="col" class="cel">Jouw sleutels</th><th scope="col" class="cel">Mag</th><th scope="col" class="cel">Gemaakt</th><th scope="col" class="cel">Laatst gebruikt</th><th scope="col" class="cel"><span class="sr-only">Intrekken</span></th></tr></thead>
						<tbody>
							<template x-for="s in d.sleutels" :key="s.id">
								<tr :data-sleutel="s.naam">
									<td x-text="s.naam"></td><td x-text="s.schrijven ? 'Lezen en schrijven' : 'Alleen lezen'"></td><td x-text="s.gemaakt"></td><td x-text="s.gebruikt"></td>
									<td class="lijst__getal"><button type="button" class="knop knop--spook" :disabled="bezig" @click="trekIn(s)">Intrekken</button></td>
								</tr>
							</template>
						</tbody>
					</table>
				</div>

				<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
				<p class="instellingen__ok" role="status" x-text="ok"></p>
			</div>

		<?php elseif ( 'email' === $tab ) : ?>
			<form x-data="mrwMailInstellingen(<?php echo esc_attr( wp_json_encode( $data ) ); ?>)" @submit.prevent="bewaar()" novalidate class="instellingen__vorm">
				<h2 id="i-titel" class="kop-h2">E-mails &amp; meldingen</h2>
				<p class="instellingen__uitleg">Leeg laten betekent: de standaard (grijs) gebruiken.</p>
				<div class="nieuwticket__rij">
					<div class="veld">
						<label class="veld__label" for="ie-naam">Naam afzender</label>
						<input id="ie-naam" class="veld__invoer" x-model="form.afzender_naam" maxlength="60" :placeholder="d.standaard.afzender_naam" :aria-invalid="velden.afzender_naam ? 'true' : 'false'">
						<p class="veld__fout" x-show="velden.afzender_naam" x-text="velden.afzender_naam"></p>
					</div>
					<div class="veld">
						<label class="veld__label" for="ie-adres">Adres afzender</label>
						<input id="ie-adres" type="email" class="veld__invoer" x-model.trim="form.afzender" :placeholder="d.standaard.afzender" :aria-invalid="velden.afzender ? 'true' : 'false'">
						<p class="veld__fout" x-show="velden.afzender" x-text="velden.afzender"></p>
					</div>
				</div>
				<p class="tekst-s secundair">Gebruik een adres op een domein met SPF en DKIM voor deze server, anders komen mails in de spam.</p>
				<div class="veld">
					<label class="veld__label" for="ie-team">Meldingen voor het team naar</label>
					<input id="ie-team" type="email" class="veld__invoer" x-model.trim="form.team_melding" placeholder="Iedereen in het team" :aria-invalid="velden.team_melding ? 'true' : 'false'">
					<p class="veld__fout" x-show="velden.team_melding" x-text="velden.team_melding"></p>
					<p class="tekst-s secundair">Nieuwe tickets en reacties van klanten. Bijvoorbeeld support@. Leeg: iedereen in het team krijgt ze.</p>
				</div>
				<div class="veld">
					<label class="veld__label" for="ie-tel">Telefoonnummer in het portaal</label>
					<input id="ie-tel" type="tel" class="veld__invoer" x-model.trim="form.telefoon" :placeholder="d.standaard.telefoon" :aria-invalid="velden.telefoon ? 'true' : 'false'">
					<p class="veld__fout" x-show="velden.telefoon" x-text="velden.telefoon"></p>
				</div>
				<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
				<p class="instellingen__ok" role="status" x-text="ok"></p>
				<div><button type="submit" class="knop knop--primair" :disabled="bezig">Opslaan</button></div>
			</form>

		<?php elseif ( 'beveiliging' === $tab ) : ?>
			<div x-data="mrwBeveiliging(<?php echo esc_attr( wp_json_encode( $data ) ); ?>)">
				<h2 id="i-titel" class="kop-h2">Beveiliging</h2>
				<p class="instellingen__uitleg">Klanten loggen in met een inloglink, zonder wachtwoord. Het team logt in met een wachtwoord.</p>
				<label class="melding-regel instellingen__2fa" :class="{ 'melding-regel--later': !d.plugin || (!d.ik && !d.verplicht) }">
					<span><strong>Tweestapsverificatie verplicht voor het team</strong>
						<span x-show="!d.plugin">Installeer eerst de plugin Two Factor in WordPress. Zonder die plugin zet je dit niet aan, anders kan het team niet meer inloggen.</span>
						<span x-show="d.plugin && !d.ik && !d.verplicht">Stel eerst voor je eigen account tweestapsverificatie in (WordPress → Profiel).</span>
						<span x-show="d.plugin && (d.ik || d.verplicht)">Teamleden zonder tweestapsverificatie kunnen dan niet meer inloggen.</span>
					</span>
					<input type="checkbox" class="schakelaar" :checked="d.verplicht" :disabled="!d.plugin || (!d.ik && !d.verplicht)" @change="zet2fa($event.target)">
				</label>
				<div class="instellingen__tabel">
					<table class="lijst__tabel">
						<thead><tr><th scope="col" class="cel">Teamlid</th><th scope="col" class="cel">Tweestaps</th><th scope="col" class="cel lijst__getal">Sessies</th><th scope="col" class="cel"><span class="sr-only">Uitloggen</span></th></tr></thead>
						<tbody>
							<template x-for="u in d.team" :key="u.id">
								<tr :data-sessie="u.id">
									<td><strong x-text="u.naam + (u.ik ? ' (jij)' : '')"></strong></td>
									<td><span class="statuspil" :class="u.twee_stap ? 'statuspil--actief' : 'statuspil--inactief'"><span class="kolom__stip" aria-hidden="true"></span><span x-text="u.twee_stap ? 'Aan' : 'Uit'"></span></span></td>
									<td class="lijst__getal lijst__tijd" x-text="u.sessies"></td>
									<td class="lijst__getal"><button type="button" class="knop knop--spook" :disabled="u.sessies === 0 || (u.ik && u.sessies < 2)" @click="logUit(u)" x-text="u.ik ? 'Andere apparaten uitloggen' : 'Overal uitloggen'"></button></td>
								</tr>
							</template>
						</tbody>
					</table>
				</div>
				<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
				<p class="instellingen__ok" role="status" x-text="ok"></p>
			</div>
		<?php endif; ?>
	</section>

	<aside class="instellingen__zij">
		<section class="kaartvak kaartvak--ruim teamvak" aria-labelledby="i-team">
			<div class="teamvak__kop">
				<h2 id="i-team" class="dossiervak__titel">Team</h2>
				<button type="button" class="knop knop--spook" @click="uitnodigen()"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Uitnodigen</button>
			</div>
			<ul class="teamvak__lijst" role="list">
				<template x-for="u in team" :key="u.id">
					<li class="teamvak__rij">
						<span class="avatar avatar--klein" aria-hidden="true" x-text="u.initialen"></span>
						<span class="teamvak__naam" x-text="u.naam"></span>
						<template x-if="!u.vast"><label class="filterkeuze filterkeuze--klein"><span class="sr-only" x-text="'Rol van ' + u.naam"></span><select :value="u.rol" @change="zetRol(u, $event.target)"><?php foreach ( $rollen as $slug => $naam ) : ?><option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $naam ); ?></option><?php endforeach; ?></select></label></template>
						<template x-if="u.vast"><span class="teamvak__rol" x-text="u.rolnaam"></span></template>
					</li>
				</template>
			</ul>
		</section>
	</aside>

	<dialog class="t10 nieuwticket" x-ref="uitnodiging" @cancel.prevent="$refs.uitnodiging.close()" aria-labelledby="iu-titel">
		<form class="t10__vorm" @submit.prevent="stuurUitnodiging()" novalidate>
			<header class="t10__kop">
				<h2 id="iu-titel" class="kop-h2">Teamlid uitnodigen</h2>
				<button type="button" class="paneel__sluit" @click="$refs.uitnodiging.close()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
			</header>
			<div class="veld">
				<label class="veld__label" for="iu-naam">Naam</label>
				<input id="iu-naam" class="veld__invoer" x-ref="uitNaam" x-model="uit.naam" autocomplete="off" :aria-invalid="velden.naam ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.naam" x-text="velden.naam"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="iu-email">E-mailadres</label>
				<input id="iu-email" type="email" class="veld__invoer" x-model.trim="uit.email" autocomplete="off" :aria-invalid="velden.email ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.email" x-text="velden.email"></p>
			</div>
			<fieldset class="veld instellingen__rollen">
				<legend class="veld__label">Rol</legend>
				<?php foreach ( $rollen as $slug => $naam ) : ?>
					<label class="keuze"><input type="radio" name="iu-rol" value="<?php echo esc_attr( $slug ); ?>" x-model="uit.rol"> <span><?php echo esc_html( $naam ); ?></span></label>
				<?php endforeach; ?>
			</fieldset>
			<p class="tekst-s secundair">Het nieuwe teamlid krijgt een mail met een link om zelf een wachtwoord te kiezen.</p>
			<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
			<footer class="t10__voet">
				<button type="button" class="knop knop--spook" @click="$refs.uitnodiging.close()">Annuleren</button>
				<button type="submit" class="knop knop--primair" :disabled="bezig">Uitnodiging sturen</button>
			</footer>
		</form>
	</dialog>
</div>
