<?php
/**
 * T11 — Snelmenu Nieuw (Figma 15:2992): knop Nieuw, toets N, daarna één letter. Plus het formulier "Nieuw ticket".
 * Eén keer per teampagina; bediend via $store.nieuw.
 */
defined( 'ABSPATH' ) || exit;

$keuzes = array(
	'ticket'  => array( 'Ticket', 'Namens een klant of intern', 'bord', 'T', true ),
	'project' => array( 'Project', 'Met budget en checklist', 'map', 'P', true ),
	'lead'    => array( 'Lead', 'Contact uit telefoon of mail', 'doel', 'L', true ),
	'tijd'    => array( 'Tijd', 'Achteraf uren invoeren', 'clock', 'U', true ),
	'klant'   => array( 'Klant', 'Nieuwe klant met uitnodiging', 'gebruikers', 'K', current_user_can( 'mrw_beheer' ) ),
);
if ( ! current_user_can( 'mrw_beheer' ) ) {
	$keuzes['klant'][1] = 'Alleen voor beheerders';
}
?>
<div class="snelmenu" x-data x-show="$store.nieuw.menu" x-cloak @keydown.escape.window="$store.nieuw.sluitMenu()" @click.outside="if (!$event.target.closest('.teamacties__nieuw, .teamonder__plus')) $store.nieuw.sluitMenu()">
	<ul class="snelmenu__lijst" role="menu" aria-label="Nieuw">
		<?php foreach ( $keuzes as $sleutel => $k ) : ?>
			<li role="none">
				<button type="button" role="menuitem" class="snelmenu__optie" data-keuze="<?php echo esc_attr( $sleutel ); ?>"
					<?php echo $k[4] ? '' : 'aria-disabled="true"'; ?>
					@click="$store.nieuw.kies('<?php echo esc_attr( $sleutel ); ?>')">
					<span class="snelmenu__icoon"><?php echo mrw_icoon( $k[2] ); // phpcs:ignore ?></span>
					<span class="snelmenu__tekst"><strong><?php echo esc_html( $k[0] ); ?></strong><span><?php echo esc_html( $k[1] ); ?></span></span>
					<kbd class="snelmenu__toets"><?php echo esc_html( $k[3] ); ?></kbd>
				</button>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
<p class="sneltoets" x-data x-show="$store.nieuw.menu" x-cloak><strong>Sneltoets</strong> N opent dit menu overal · daarna één letter</p>

<dialog class="t10 nieuwticket" x-data="mrwTeamTicket" x-ref="dialog" @mrw-nieuw-ticket.window="open($event.detail)" @cancel.prevent="sluit()" aria-labelledby="nt-titel">
	<form class="t10__vorm" @submit.prevent="opslaan" novalidate>
		<header class="t10__kop">
			<h2 id="nt-titel" class="kop-h2">Nieuw ticket</h2>
			<button type="button" class="paneel__sluit" @click="sluit()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
		</header>

		<div class="nieuwticket__rij">
			<div class="veld">
				<label class="veld__label" for="nt-klant">Klant</label>
				<select id="nt-klant" class="veld__invoer" x-model.number="form.klant_id" x-ref="klant" @change="form.website_id = websites.length === 1 ? websites[0].id : 0" :aria-invalid="velden.klant_id ? 'true' : 'false'">
					<option value="0">Intern · Mr. Webdesign</option>
					<template x-for="k in klanten" :key="k.id"><option :value="k.id" x-text="k.naam" :selected="k.id === form.klant_id"></option></template>
				</select>
				<p class="veld__fout" x-show="velden.klant_id" x-text="velden.klant_id"></p>
			</div>
			<div class="veld" x-show="websites.length">
				<label class="veld__label" for="nt-website">Website</label>
				<select id="nt-website" class="veld__invoer" x-model.number="form.website_id" :aria-invalid="velden.website_id ? 'true' : 'false'">
					<option value="0">Geen bepaalde website</option>
					<template x-for="w in websites" :key="w.id"><option :value="w.id" x-text="w.domein" :selected="w.id === form.website_id"></option></template>
				</select>
				<p class="veld__fout" x-show="velden.website_id" x-text="velden.website_id"></p>
			</div>
		</div>

		<div class="veld">
			<label class="veld__label" for="nt-titel-veld">Titel <span aria-hidden="true">*</span></label>
			<input id="nt-titel-veld" class="veld__invoer" x-ref="titel" x-model="form.titel" @input="delete velden.titel" maxlength="120" required autocomplete="off" placeholder="Bijv. Menu klapt niet open op iPhone" :aria-invalid="velden.titel ? 'true' : 'false'">
			<p class="veld__fout" x-show="velden.titel" x-text="velden.titel"></p>
		</div>

		<div class="veld">
			<label class="veld__label" for="nt-wat">Omschrijving</label>
			<textarea id="nt-wat" class="veld__invoer" rows="3" maxlength="5000" x-model="form.omschrijving" :aria-invalid="velden.omschrijving ? 'true' : 'false'" aria-describedby="nt-wat-hulp"></textarea>
			<p id="nt-wat-hulp" class="tekst-s secundair" x-text="form.klant_id ? 'De klant ziet deze omschrijving als eerste bericht in het eigen portaal.' : 'Alleen zichtbaar voor het team.'"></p>
			<p class="veld__fout" x-show="velden.omschrijving" x-text="velden.omschrijving"></p>
		</div>

		<div class="nieuwticket__rij nieuwticket__rij--drie">
			<div class="veld">
				<label class="veld__label" for="nt-prio">Prioriteit</label>
				<select id="nt-prio" class="veld__invoer" x-model="form.prioriteit" :aria-invalid="velden.prioriteit ? 'true' : 'false'">
					<option value="">Nog niet bepaald</option>
					<option value="P1">P1 · Nu</option>
					<option value="P2">P2 · Vandaag</option>
					<option value="P3">P3 · Week</option>
					<option value="P4">P4 · Later</option>
				</select>
				<p class="veld__fout" x-show="velden.prioriteit" x-text="velden.prioriteit"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="nt-deadline">Deadline</label>
				<input id="nt-deadline" type="date" class="veld__invoer" x-model="form.deadline" :aria-invalid="velden.deadline ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.deadline" x-text="velden.deadline"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="nt-kolom">Kolom</label>
				<select id="nt-kolom" class="veld__invoer" x-model="form.kolom" :aria-invalid="velden.kolom ? 'true' : 'false'">
					<template x-for="c in kolommen" :key="c.sleutel"><option :value="c.sleutel" x-text="c.naam" :selected="c.sleutel === form.kolom"></option></template>
				</select>
				<p class="veld__fout" x-show="velden.kolom" x-text="velden.kolom"></p>
			</div>
		</div>

		<label class="vinkje"><input type="checkbox" x-model="form.aan_mij"> Wijs aan mij toe</label>

		<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
		<footer class="t10__voet">
			<span class="tekst-s secundair t10__toetsen">Er gaat geen mail naar de klant</span>
			<button type="button" class="knop knop--spook" @click="sluit()">Annuleren</button>
			<button type="submit" class="knop knop--primair" :disabled="bezig"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Ticket aanmaken</button>
		</footer>
	</form>
</dialog>

<?php
$p_kolommen = array();
$p_bord     = \MrwPortaal\Services\Bord::voor( wp_get_current_user(), 'projecten' );
foreach ( $p_bord['kolommen'] ?? array() as $c ) {
	if ( ! $c['eind'] ) {
		$p_kolommen[] = array( 'sleutel' => $c['sleutel'], 'naam' => $c['naam'] );
	}
}
$p_sjablonen = array_map( static fn( $s ) => array( 'id' => $s['id'], 'naam' => $s['naam'], 'aantal' => count( $s['punten'] ) ), \MrwPortaal\Services\Sjablonen::alle() );
?>
<dialog class="t10 nieuwticket nieuwproject" x-data="mrwNieuwProject(<?php echo esc_attr( wp_json_encode( array( 'kolommen' => $p_kolommen, 'sjablonen' => $p_sjablonen ) ) ); ?>)" x-ref="dialog" @mrw-nieuw-project.window="open($event.detail)" @cancel.prevent="sluit()" aria-labelledby="np-titel">
	<form class="t10__vorm" @submit.prevent="opslaan" novalidate>
		<header class="t10__kop">
			<h2 id="np-titel" class="kop-h2">Nieuw project</h2>
			<button type="button" class="paneel__sluit" @click="sluit()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
		</header>

		<div class="nieuwticket__rij">
			<div class="veld">
				<label class="veld__label" for="np-klant">Klant <span aria-hidden="true">*</span></label>
				<select id="np-klant" class="veld__invoer" x-model.number="form.klant_id" x-ref="klant" @change="delete velden.klant_id; form.website_id = websites.length === 1 ? websites[0].id : 0" :aria-invalid="velden.klant_id ? 'true' : 'false'">
					<option value="0">Kies een klant…</option>
					<template x-for="k in klanten" :key="k.id"><option :value="k.id" x-text="k.naam" :selected="k.id === form.klant_id"></option></template>
				</select>
				<p class="veld__fout" x-show="velden.klant_id" x-text="velden.klant_id"></p>
			</div>
			<div class="veld" x-show="websites.length">
				<label class="veld__label" for="np-website">Website</label>
				<select id="np-website" class="veld__invoer" x-model.number="form.website_id">
					<option value="0">Nieuwe of andere website</option>
					<template x-for="w in websites" :key="w.id"><option :value="w.id" x-text="w.domein" :selected="w.id === form.website_id"></option></template>
				</select>
				<p class="veld__fout" x-show="velden.website_id" x-text="velden.website_id"></p>
			</div>
		</div>

		<div class="veld">
			<label class="veld__label" for="np-titel-veld">Naam van het project <span aria-hidden="true">*</span></label>
			<input id="np-titel-veld" class="veld__invoer" x-ref="titel" x-model="form.titel" @input="delete velden.titel" maxlength="120" autocomplete="off" placeholder="Bijv. Nieuwe website" :aria-invalid="velden.titel ? 'true' : 'false'">
			<p class="veld__fout" x-show="velden.titel" x-text="velden.titel"></p>
		</div>

		<div class="veld">
			<label class="veld__label" for="np-wat">Omschrijving</label>
			<textarea id="np-wat" class="veld__invoer" rows="3" maxlength="5000" x-model="form.omschrijving"></textarea>
			<p class="veld__fout" x-show="velden.omschrijving" x-text="velden.omschrijving"></p>
		</div>

		<div class="nieuwticket__rij nieuwticket__rij--drie">
			<div class="veld">
				<label class="veld__label" for="np-uren">Budget in uren</label>
				<input id="np-uren" class="veld__invoer veld__invoer--mono" x-model.trim="form.uren_begroot" @input="delete velden.uren_begroot" inputmode="decimal" placeholder="24" :aria-invalid="velden.uren_begroot ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.uren_begroot" x-text="velden.uren_begroot"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="np-deadline">Deadline</label>
				<input id="np-deadline" type="date" class="veld__invoer" x-model="form.deadline" :aria-invalid="velden.deadline ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.deadline" x-text="velden.deadline"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="np-kolom">Kolom</label>
				<select id="np-kolom" class="veld__invoer" x-model="form.kolom">
					<template x-for="c in kolommen" :key="c.sleutel"><option :value="c.sleutel" x-text="c.naam" :selected="c.sleutel === form.kolom"></option></template>
				</select>
				<p class="veld__fout" x-show="velden.kolom" x-text="velden.kolom"></p>
			</div>
		</div>

		<div class="veld" x-show="sjablonen.length">
			<label class="veld__label" for="np-sjabloon">Checklist</label>
			<select id="np-sjabloon" class="veld__invoer" x-model.number="form.sjabloon">
				<option value="0">Lege checklist</option>
				<template x-for="s in sjablonen" :key="s.id"><option :value="s.id" x-text="s.naam + ' (' + s.aantal + ' punten)'"></option></template>
			</select>
			<p class="veld__fout" x-show="velden.sjabloon" x-text="velden.sjabloon"></p>
		</div>

		<label class="vinkje"><input type="checkbox" x-model="form.aan_mij"> Wijs aan mij toe</label>
		<label class="vinkje"><input type="checkbox" x-model="form.zichtbaar_voor_klant"> De klant ziet de fase van dit project in het eigen portaal</label>

		<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
		<footer class="t10__voet">
			<span class="tekst-s secundair t10__toetsen">Er gaat geen mail naar de klant</span>
			<button type="button" class="knop knop--spook" @click="sluit()">Annuleren</button>
			<button type="submit" class="knop knop--primair" :disabled="bezig"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Project aanmaken</button>
		</footer>
	</form>
</dialog>

<?php
$l_kolommen = array();
foreach ( \MrwPortaal\Services\Bord::kolommen( 'leads' ) as $c ) {
	if ( ! $c['eind'] ) {
		$l_kolommen[] = array( 'sleutel' => $c['sleutel'], 'naam' => $c['naam'] );
	}
}
?>
<dialog class="t10 nieuwticket nieuwelead" x-data="mrwNieuweLead(<?php echo esc_attr( wp_json_encode( array( 'kolommen' => $l_kolommen ) ) ); ?>)" x-ref="dialog" @mrw-nieuwe-lead.window="open($event.detail)" @cancel.prevent="sluit()" aria-labelledby="nl-titel">
	<form class="t10__vorm" @submit.prevent="opslaan" novalidate>
		<header class="t10__kop">
			<h2 id="nl-titel" class="kop-h2">Nieuwe lead</h2>
			<button type="button" class="paneel__sluit" @click="sluit()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
		</header>
		<div class="nieuwticket__rij">
			<div class="veld">
				<label class="veld__label" for="nl-bedrijf">Bedrijf</label>
				<input id="nl-bedrijf" class="veld__invoer" x-ref="eerste" x-model="form.bedrijf" @input="delete velden.bedrijf" maxlength="120" autocomplete="off" :aria-invalid="velden.bedrijf ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.bedrijf" x-text="velden.bedrijf"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="nl-naam">Contactpersoon</label>
				<input id="nl-naam" class="veld__invoer" x-model="form.naam" maxlength="120" autocomplete="off">
				<p class="veld__fout" x-show="velden.naam" x-text="velden.naam"></p>
			</div>
		</div>
		<div class="nieuwticket__rij">
			<div class="veld">
				<label class="veld__label" for="nl-email">E-mailadres</label>
				<input id="nl-email" type="email" class="veld__invoer" x-model.trim="form.email" @input="delete velden.email" autocomplete="off" :aria-invalid="velden.email ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.email" x-text="velden.email"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="nl-telefoon">Telefoon</label>
				<input id="nl-telefoon" type="tel" class="veld__invoer" x-model.trim="form.telefoon" autocomplete="off">
				<p class="veld__fout" x-show="velden.telefoon" x-text="velden.telefoon"></p>
			</div>
		</div>
		<div class="nieuwticket__rij nieuwticket__rij--drie">
			<div class="veld">
				<label class="veld__label" for="nl-website">Website</label>
				<input id="nl-website" class="veld__invoer" x-model.trim="form.website" @input="delete velden.website" placeholder="bakkerij.nl" autocomplete="off" :aria-invalid="velden.website ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.website" x-text="velden.website"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="nl-bron">Bron</label>
				<select id="nl-bron" class="veld__invoer" x-model="form.bron">
					<?php foreach ( \MrwPortaal\Services\Leads::BRONNEN as $sleutel => $label ) : ?>
						<option value="<?php echo esc_attr( $sleutel ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="veld__fout" x-show="velden.bron" x-text="velden.bron"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="nl-waarde">Verwachte waarde (€)</label>
				<input id="nl-waarde" class="veld__invoer veld__invoer--mono" x-model.trim="form.waarde" @input="delete velden.waarde" inputmode="decimal" placeholder="2500" :aria-invalid="velden.waarde ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.waarde" x-text="velden.waarde"></p>
			</div>
		</div>
		<div class="veld">
			<label class="veld__label" for="nl-notitie">Notitie</label>
			<textarea id="nl-notitie" class="veld__invoer" rows="3" maxlength="5000" x-model="form.notitie" placeholder="Waar gaat het over? Hoe kwam het contact binnen?"></textarea>
			<p class="veld__fout" x-show="velden.notitie" x-text="velden.notitie"></p>
		</div>
		<div class="veld">
			<label class="veld__label" for="nl-kolom">Kolom</label>
			<select id="nl-kolom" class="veld__invoer" x-model="form.kolom">
				<template x-for="c in kolommen" :key="c.sleutel"><option :value="c.sleutel" x-text="c.naam" :selected="c.sleutel === form.kolom"></option></template>
			</select>
			<p class="veld__fout" x-show="velden.kolom" x-text="velden.kolom"></p>
		</div>
		<label class="vinkje"><input type="checkbox" x-model="form.aan_mij"> Wijs aan mij toe</label>
		<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
		<footer class="t10__voet">
			<span class="tekst-s secundair t10__toetsen">De lead komt op het leadbord</span>
			<button type="button" class="knop knop--spook" @click="sluit()">Annuleren</button>
			<button type="submit" class="knop knop--primair" :disabled="bezig"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Lead aanmaken</button>
		</footer>
	</form>
</dialog>

<?php if ( current_user_can( 'mrw_beheer' ) ) : ?>
<dialog class="t10 nieuwticket nieuweklant" x-data="mrwNieuweKlant" x-ref="dialog" @mrw-nieuwe-klant.window="open()" @cancel.prevent="sluit()" aria-labelledby="nk-titel">
	<form class="t10__vorm" @submit.prevent="opslaan" novalidate>
		<header class="t10__kop">
			<h2 id="nk-titel" class="kop-h2">Nieuwe klant</h2>
			<button type="button" class="paneel__sluit" @click="sluit()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
		</header>

		<div class="veld">
			<label class="veld__label" for="nk-naam">Bedrijfsnaam <span aria-hidden="true">*</span></label>
			<input id="nk-naam" class="veld__invoer" x-ref="naam" x-model="form.naam" @input="delete velden.naam" maxlength="190" autocomplete="off" placeholder="Bijv. Bakkerij Jansen" :aria-invalid="velden.naam ? 'true' : 'false'">
			<p class="veld__fout" x-show="velden.naam" x-text="velden.naam"></p>
		</div>
		<div class="nieuwticket__rij">
			<div class="veld">
				<label class="veld__label" for="nk-contact">Contactpersoon <span aria-hidden="true">*</span></label>
				<input id="nk-contact" class="veld__invoer" x-model="form.contact" @input="delete velden.contact" autocomplete="off" placeholder="Voor- en achternaam" :aria-invalid="velden.contact ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.contact" x-text="velden.contact"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="nk-email">E-mailadres <span aria-hidden="true">*</span></label>
				<input id="nk-email" type="email" class="veld__invoer" x-model.trim="form.email" @input="delete velden.email" autocomplete="off" :aria-invalid="velden.email ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.email" x-text="velden.email"></p>
			</div>
		</div>
		<div class="veld">
			<label class="veld__label" for="nk-domein">Website</label>
			<input id="nk-domein" class="veld__invoer" x-model.trim="form.domein" @input="delete velden.domein" autocomplete="off" placeholder="bakkerijjansen.nl" :aria-invalid="velden.domein ? 'true' : 'false'">
			<p class="veld__fout" x-show="velden.domein" x-text="velden.domein"></p>
		</div>
		<div class="nieuwticket__rij">
			<div class="veld">
				<label class="veld__label" for="nk-contract">Onderhoudscontract</label>
				<input id="nk-contract" class="veld__invoer" x-model="form.contract" list="nk-contracten" autocomplete="off" placeholder="Geen">
				<datalist id="nk-contracten"><option value="Onderhoud Basis"></option><option value="Onderhoud Plus"></option></datalist>
			</div>
			<div class="veld" x-show="form.contract.trim()">
				<label class="veld__label" for="nk-uren">Uren per maand</label>
				<input id="nk-uren" class="veld__invoer veld__invoer--mono" x-model.trim="form.uren" @input="delete velden.uren" inputmode="decimal" placeholder="3:00" :aria-invalid="velden.uren ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.uren" x-text="velden.uren"></p>
			</div>
		</div>
		<label class="vinkje"><input type="checkbox" x-model="form.uitnodigen"> Stuur de contactpersoon meteen een uitnodiging</label>

		<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
		<footer class="t10__voet">
			<span class="tekst-s secundair t10__toetsen" x-text="form.uitnodigen ? 'De uitnodiging bevat geen wachtwoord' : 'Je kunt later nog uitnodigen'"></span>
			<button type="button" class="knop knop--spook" @click="sluit()">Annuleren</button>
			<button type="submit" class="knop knop--primair" :disabled="bezig"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Klant aanmaken</button>
		</footer>
	</form>
</dialog>
<?php endif; ?>
