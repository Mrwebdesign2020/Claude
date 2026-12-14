<?php
/**
 * T9 — Klantdossier (Figma 14:2393). Overzicht: contactpersonen, websites, contract, open kaarten, interne notities, uren dit jaar.
 * Overige tabbladen (Kaarten, Uren, Bestanden, Logboek) in partials/teamklant-tab.php.
 *
 * @var array $args dossier (uit Klanten::dossier)
 */
defined( 'ABSPATH' ) || exit;

$d       = $args['dossier'];
$website = $d['websites'][0]['id'] ?? 0;
$tab     = $d['tab'] ?? 'overzicht';
$tabs    = array( 'overzicht' => 'Overzicht', 'kaarten' => 'Kaarten (' . $d['totaal'] . ')', 'uren' => 'Uren', 'bestanden' => 'Bestanden', 'logboek' => 'Logboek' );
$hier    = home_url( '/team/klanten/' . $d['id'] );
?>
<header class="teamkop">
	<div>
		<h1 class="kop-h1 teamkop__titel"><a class="teamkop__terug" href="<?php echo esc_url( home_url( '/team/klanten' ) ); ?>">Klanten</a></h1>
		<p class="teamkop__sub"><?php echo esc_html( $d['naam'] ); ?></p>
	</div>
	<?php get_template_part( 'partials/teamtimer' ); ?>
</header>

<div class="dossier" x-data="mrwDossier(<?php echo esc_attr( wp_json_encode( array( 'id' => $d['id'], 'notities' => $d['notities'] ) ) ); ?>)">
	<div class="dossier__kop">
		<span class="avatar avatar--klant avatar--groot" aria-hidden="true"><?php echo esc_html( $d['initialen'] ); ?></span>
		<div class="dossier__wie">
			<h2 class="kop-h1 dossier__naam"><?php echo esc_html( $d['naam'] ); ?></h2>
			<p class="dossier__sub">
				<span class="statuspil <?php echo $d['actief'] ? 'statuspil--actief' : 'statuspil--inactief'; ?>"><span class="kolom__stip" aria-hidden="true"></span><?php echo $d['actief'] ? 'Actief' : 'Inactief'; ?></span>
				<span><?php echo esc_html( $d['sub'] ); ?></span>
			</p>
		</div>
		<div class="dossier__acties">
			<button type="button" class="knop knop--secundair" @click="uitnodigen()"><?php echo mrw_icoon( 'mail' ); // phpcs:ignore ?> Nodig contact uit</button>
			<?php if ( $d['actief'] ) : ?>
				<button type="button" class="knop knop--primair" @click="$store.nieuw.ticket({ klant_id: <?php echo (int) $d['id']; ?>, website_id: <?php echo (int) $website; ?> })"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Nieuw ticket</button>
			<?php endif; ?>
		</div>
	</div>

	<nav class="dossier__tabs" aria-label="Dossier">
		<?php foreach ( $tabs as $sleutel => $label ) : ?>
			<a class="dossier__tab" href="<?php echo esc_url( 'overzicht' === $sleutel ? $hier : add_query_arg( 'tab', $sleutel, $hier ) ); ?>"<?php echo $sleutel === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<?php if ( 'overzicht' !== $tab ) : ?>
		<?php get_template_part( 'partials/teamklant-tab', null, array( 'tab' => $tab, 't' => $d['tab_data'], 'dossier' => $d ) ); ?>
	<?php else : ?>
	<div class="dossier__raster">
		<div class="dossier__kolom">
			<section class="dossiervak" aria-labelledby="d-contacten">
				<h3 id="d-contacten" class="dossiervak__titel">Contactpersonen</h3>
				<?php if ( ! $d['contacten'] ) : ?>
					<p class="secundair">Nog geen contactpersonen. Nodig er een uit.</p>
				<?php endif; ?>
				<ul class="contacten" role="list">
					<?php foreach ( $d['contacten'] as $c ) : ?>
						<li class="contact">
							<span class="avatar avatar--klein avatar--klant" aria-hidden="true"><?php echo esc_html( $c['initialen'] ); ?></span>
							<span class="contact__tekst">
								<strong><?php echo esc_html( $c['naam'] . ( $c['hoofd'] ? ' · hoofdcontact' : '' ) ); ?></strong>
								<a href="mailto:<?php echo esc_attr( $c['email'] ); ?>"><?php echo esc_html( $c['email'] ); ?></a>
								<span class="contact__status"><?php echo esc_html( $c['ingelogd'] ); ?></span>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<section class="dossiervak" aria-labelledby="d-websites">
				<h3 id="d-websites" class="dossiervak__titel">Websites</h3>
				<?php if ( ! $d['websites'] ) : ?>
					<p class="secundair">Nog geen website gekoppeld.</p>
				<?php endif; ?>
				<?php foreach ( $d['websites'] as $w ) : ?>
					<dl class="gegevens">
						<dt>Domein</dt><dd><?php echo esc_html( $w['domein'] ); ?></dd>
						<dt>Omgeving</dt><dd><?php echo esc_html( $w['omgeving'] ); ?></dd>
						<?php if ( $w['hosting'] ) : ?><dt>Hosting</dt><dd><?php echo esc_html( $w['hosting'] ); ?></dd><?php endif; ?>
						<?php if ( $w['cms'] ) : ?><dt>WordPress</dt><dd><?php echo esc_html( $w['cms'] ); ?></dd><?php endif; ?>
					</dl>
					<?php if ( $w['kluis'] ) : ?>
						<p class="kluis"><?php echo mrw_icoon( 'slot' ); // phpcs:ignore ?> Inloggegevens staan in de wachtwoordmanager <a href="<?php echo esc_url( $w['kluis'] ); ?>" target="_blank" rel="noopener">Open</a></p>
					<?php endif; ?>
				<?php endforeach; ?>
			</section>

			<section class="dossiervak" aria-labelledby="d-contract">
				<div class="dossiervak__kop">
					<h3 id="d-contract" class="dossiervak__titel">Contract</h3>
					<?php if ( $d['contract'] ) : ?><span class="dossiervak__extra"><?php echo esc_html( $d['contract']['naam'] ); ?></span><?php endif; ?>
				</div>
				<?php if ( ! $d['contract'] ) : ?>
					<p class="secundair">Geen lopend onderhoudscontract.</p>
				<?php else : ?>
					<dl class="gegevens">
						<dt>Uren per maand</dt><dd><?php echo esc_html( $d['contract']['uren'] ); ?></dd>
						<dt>Reactietijd</dt><dd><?php echo esc_html( $d['contract']['reactie'] ); ?></dd>
					</dl>
					<div class="tegoed<?php echo $d['contract']['over'] ? ' tegoed--over' : ''; ?>">
						<span><?php echo esc_html( $d['contract']['maand'] ); ?></span>
						<strong><?php echo esc_html( $d['contract']['gebruikt'] ); ?></strong>
						<span class="tegoed__balk" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $d['contract']['procent']; ?>" aria-label="Gebruikt deze maand"><span style="width:<?php echo (int) $d['contract']['procent']; ?>%"></span></span>
					</div>
				<?php endif; ?>
			</section>
		</div>

		<div class="dossier__kolom">
			<section class="dossiervak" aria-labelledby="d-open">
				<div class="dossiervak__kop">
					<h3 id="d-open" class="dossiervak__titel">Open kaarten</h3>
				</div>
				<?php if ( ! $d['open'] ) : ?>
					<p class="secundair">Geen open kaarten.</p>
				<?php endif; ?>
				<ul class="dossierkaarten" role="list">
					<?php foreach ( $d['open'] as $k ) : ?>
						<li>
							<?php if ( $k['prio'] ) : ?><span class="prio prio--<?php echo esc_attr( strtolower( $k['prio']['code'] ) ); ?>"><?php echo esc_html( $k['prio']['code'] . ' · ' . $k['prio']['label'] ); ?></span><?php endif; ?>
							<span class="dossierkaarten__nr"><?php echo esc_html( $k['nummer'] ); ?></span>
							<?php if ( $k['url'] ) : ?>
								<a class="dossierkaarten__titel" href="<?php echo esc_url( $k['url'] ); ?>"><?php echo esc_html( $k['titel'] ); ?></a>
							<?php else : ?>
								<span class="dossierkaarten__titel"><?php echo esc_html( $k['titel'] ); ?></span>
							<?php endif; ?>
							<?php if ( $k['status'] ) : ?><span class="statuspil statuspil--<?php echo esc_attr( $k['status']['sleutel'] ); ?>"><span class="kolom__stip" aria-hidden="true"></span><?php echo esc_html( $k['status']['naam'] ); ?></span><?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<section class="dossiervak notities" aria-labelledby="d-notities">
				<div class="dossiervak__kop">
					<h3 id="d-notities" class="dossiervak__titel"><?php echo mrw_icoon( 'slot' ); // phpcs:ignore ?> Interne notities</h3>
					<button type="button" class="knop knop--spook notities__potlood" x-show="!bewerken" @click="bewerk()" aria-label="Notities bewerken"><?php echo mrw_icoon( 'potlood' ); // phpcs:ignore ?></button>
				</div>
				<p class="notities__tekst" x-show="!bewerken" x-text="notities || 'Nog geen notities. Alleen het team ziet wat je hier schrijft.'" :class="{ secundair: !notities }"></p>
				<form x-show="bewerken" x-cloak @submit.prevent="bewaar()" class="notities__vorm">
					<label class="sr-only" for="d-notities-veld">Interne notities</label>
					<textarea id="d-notities-veld" class="veld__invoer" rows="5" maxlength="5000" x-model="concept" x-ref="notities" @keydown.escape.stop="bewerken = false"></textarea>
					<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
					<div class="notities__knoppen">
						<button type="button" class="knop knop--spook" @click="bewerken = false">Annuleren</button>
						<button type="submit" class="knop knop--donker" :disabled="bezig">Opslaan</button>
					</div>
				</form>
			</section>

			<section class="dossiervak" aria-labelledby="d-jaar">
				<div class="dossiervak__kop">
					<h3 id="d-jaar" class="dossiervak__titel">Uren dit jaar</h3>
					<span class="dossiervak__getal"><?php echo esc_html( $d['jaar']['totaal'] ); ?> u</span>
				</div>
				<ol class="jaarstaven" role="list">
					<?php foreach ( $d['jaar']['staven'] as $s ) : ?>
						<li class="<?php echo $s['nu'] ? 'jaarstaven--nu' : ''; ?><?php echo $s['toekomst'] ? ' jaarstaven--later' : ''; ?>" title="<?php echo esc_attr( $s['duur'] . ' u' ); ?>">
							<span class="jaarstaven__staaf" style="height:<?php echo (int) max( $s['minuten'] ? 4 : 0, $s['hoogte'] ); ?>%"></span>
							<span class="jaarstaven__maand" aria-hidden="true"><?php echo esc_html( $s['maand'] ); ?></span>
							<span class="sr-only"><?php echo esc_html( $s['duur'] ); ?> uur</span>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
		</div>
	</div>
	<?php endif; ?>

	<dialog class="t10 nieuwticket" x-ref="uitnodiging" @cancel.prevent="$refs.uitnodiging.close()" aria-labelledby="nu-titel">
		<form class="t10__vorm" @submit.prevent="stuurUitnodiging()" novalidate>
			<header class="t10__kop">
				<h2 id="nu-titel" class="kop-h2">Nodig contact uit</h2>
				<button type="button" class="paneel__sluit" @click="$refs.uitnodiging.close()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
			</header>
			<p class="secundair">De contactpersoon krijgt een mail om in te loggen op het portaal van <?php echo esc_html( $d['naam'] ); ?>. Een wachtwoord is niet nodig.</p>
			<div class="veld">
				<label class="veld__label" for="nu-naam">Naam</label>
				<input id="nu-naam" class="veld__invoer" x-ref="uitNaam" x-model="uit.contact" autocomplete="off" :aria-invalid="velden.contact ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.contact" x-text="velden.contact"></p>
			</div>
			<div class="veld">
				<label class="veld__label" for="nu-email">E-mailadres</label>
				<input id="nu-email" type="email" class="veld__invoer" x-model.trim="uit.email" autocomplete="off" :aria-invalid="velden.email ? 'true' : 'false'">
				<p class="veld__fout" x-show="velden.email" x-text="velden.email"></p>
			</div>
			<label class="vinkje"><input type="checkbox" x-model="uit.hoofdcontact"> Hoofdcontact</label>
			<p class="veld__fout" role="alert" x-show="fout" x-text="fout"></p>
			<footer class="t10__voet">
				<button type="button" class="knop knop--spook" @click="$refs.uitnodiging.close()">Annuleren</button>
				<button type="submit" class="knop knop--primair" :disabled="bezig"><?php echo mrw_icoon( 'versturen' ); // phpcs:ignore ?> Uitnodiging sturen</button>
			</footer>
		</form>
	</dialog>
</div>
