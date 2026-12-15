<?php
/**
 * K4 — Nieuw ticket (Figma 18:97), K6 — mobiel (Figma 20:224). Velden per type uit PLAN.md §7.
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Bestanden;
use MrwPortaal\Services\Rechten;
use MrwPortaal\Services\Tickets;

$user     = wp_get_current_user();
$klant_id = Rechten::klant_id_van( $user );
$websites = $klant_id ? Tickets::websites( $klant_id ) : array();
$voorbeeld_domein = $websites ? $websites[0]->domein : 'jouwsite.nl';
$start    = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$start    = isset( Tickets::TYPES[ $start ] ) ? $start : '';

$types = array(
	'storing'   => array( 'storing', 'Er is iets stuk', 'Iets stuk', 'Vertel zo precies mogelijk wat er gebeurt, dan lossen we het sneller op.', 'bijv. Bestellingen komen niet binnen' ),
	'wijziging' => array( 'potlood', 'Iets aanpassen', 'Aanpassen', 'Vertel wat er anders moet. Nieuwe tekst of foto’s kun je hieronder toevoegen.', 'bijv. Openingstijden feestdagen aanpassen' ),
	'verzoek'   => array( 'bliksem', 'Nieuw idee', 'Nieuw idee', 'Vertel wat je wilt bereiken. We denken mee over de beste aanpak.', 'bijv. Bezorgen toevoegen aan de webshop' ),
	'vraag'     => array( 'bericht', 'Vraag', 'Vraag', 'Stel je vraag, we komen erop terug.', 'bijv. Hoe pas ik zelf een prijs aan?' ),
);

// Rijen per type: twee velden naast elkaar of één over de hele breedte. 'website' alleen bij meer dan één site.
$indeling = array(
	'storing'   => array( array( 'website', 'pagina' ), array( 'titel' ), array( 'wat_gebeurt', 'verwacht' ), array( 'last' ), array( 'sinds', 'apparaat' ) ),
	'wijziging' => array( array( 'website', 'pagina' ), array( 'titel' ), array( 'wat_veranderen' ), array( 'nieuwe_tekst' ), array( 'deadline' ) ),
	'verzoek'   => array( array( 'website' ), array( 'titel' ), array( 'doel' ), array( 'waarom' ), array( 'voorbeelden' ), array( 'deadline', 'budget' ) ),
	'vraag'     => array( array( 'website' ), array( 'titel' ), array( 'vraag' ) ),
);
$placeholders = array(
	'pagina'      => $voorbeeld_domein . '/afrekenen',
	'voorbeelden' => 'Links naar sites of pagina’s die je mooi vindt',
	'nieuwe_tekst' => 'Plak hier de nieuwe tekst, of voeg een bestand toe',
);

// "Sinds wanneer?": de afgelopen week bij naam, zoals in het ontwerp ("Zaterdag 12 december"). De intake gebruikt dezelfde lijst.
$sinds = \MrwPortaal\Services\Intake::sinds_opties();

$config = array(
	'start'     => $start,
	'websites'  => count( $websites ),
	'website'   => 1 === count( $websites ) ? (int) $websites[0]->id : 0,
	'verplicht' => array_map( static fn( $velden ) => array_keys( array_filter( $velden, static fn( $d ) => $d[1] ) ), Tickets::VELDEN ),
	'extensies' => array_keys( Bestanden::TOEGESTAAN ),
	'maxBytes'  => Bestanden::MAX_BYTES,
	'opslag'    => 'mrw-ticket-' . $user->ID,
);

/** Hint onder een veld dat de intake invulde, met een knop om het weer leeg te maken. */
$auto = static function ( string $naam ): string {
	return '<span class="veld__auto" x-show="auto(\'' . $naam . '\')" x-cloak>' . mrw_icoon( 'bliksem' ) . '<span>Ingevuld <span x-text="auto(\'' . $naam . '\')"></span></span><button type="button" class="veld__auto-weg" @click="wisAuto(\'' . $naam . '\')">Wissen</button></span>';
};

/** Eén veld uit de indeling. */
$veld = static function ( string $type, string $naam ) use ( $websites, $placeholders, $sinds, $types, $auto ): void {
	$id = "veld-$type-$naam";
	$fout = "<span class=\"veld__fout\" id=\"$id-fout\" x-show=\"fouten.$naam\" x-text=\"fouten.$naam\" x-cloak></span>";
	$aria = ":aria-invalid=\"fouten.$naam ? 'true' : 'false'\" aria-describedby=\"$id-fout\"";

	if ( 'website' === $naam ) {
		if ( count( $websites ) < 2 ) {
			return;
		}
		echo '<div class="veld"><label for="' . esc_attr( $id ) . '">Om welke website gaat het? *</label><div class="keuzelijst"><select id="' . esc_attr( $id ) . '" x-model.number="website" ' . $aria . ' required><option value="0">Kies een website</option>'; // phpcs:ignore
		foreach ( $websites as $w ) {
			echo '<option value="' . (int) $w->id . '">' . esc_html( $w->domein ) . '</option>';
		}
		echo '</select>' . mrw_icoon( 'pijl-omlaag' ) . '</div>' . $auto( 'website' ) . $fout . '</div>'; // phpcs:ignore
		return;
	}
	if ( 'titel' === $naam ) {
		echo '<div class="veld veld--titel"><label for="' . esc_attr( $id ) . '">Korte titel *</label><input id="' . esc_attr( $id ) . '" type="text" maxlength="120" x-model="titel" placeholder="' . esc_attr( $types[ $type ][4] ) . '" ' . $aria . ' required>' . $auto( 'titel' ) . $fout . '</div>'; // phpcs:ignore
		return;
	}

	$def    = Tickets::VELDEN[ $type ][ $naam ];
	$label  = esc_html( $def[0] ) . ( $def[1] ? ' *' : '' );
	$model  = "velden.$type.$naam";
	$ph     = isset( $placeholders[ $naam ] ) ? ' placeholder="' . esc_attr( $placeholders[ $naam ] ) . '"' : '';
	$vereist = $def[1] ? ' required' : '';

	if ( 'last' === $naam ) {
		echo '<fieldset class="veld keuzekaarten" ' . $aria . '><legend>' . $label . '</legend><div class="keuzekaarten__rij">'; // phpcs:ignore
		foreach ( Tickets::LAST as $waarde => $tekst ) {
			echo '<label class="keuzekaart keuzekaart--' . esc_attr( $waarde ) . '"><input type="radio" name="' . esc_attr( "$type-last" ) . '" value="' . esc_attr( $waarde ) . '" x-model="' . esc_attr( $model ) . '"><span class="keuzekaart__stip" aria-hidden="true"></span><span><strong>' . esc_html( $tekst[0] ) . '</strong><span>' . esc_html( $tekst[1] ) . '</span></span></label>';
		}
		echo '</div>' . $auto( 'last' ) . $fout . '</fieldset>'; // phpcs:ignore
		return;
	}

	echo '<div class="veld"><label for="' . esc_attr( $id ) . '">' . $label . '</label>'; // phpcs:ignore
	if ( 'tekstvak' === $def[2] ) {
		echo '<textarea id="' . esc_attr( $id ) . '" rows="4" x-model="' . esc_attr( $model ) . '"' . $ph . ' ' . $aria . $vereist . '></textarea>'; // phpcs:ignore
	} elseif ( 'datum' === $def[2] ) {
		echo '<input id="' . esc_attr( $id ) . '" type="date" min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" x-model="' . esc_attr( $model ) . '" ' . $aria . '>'; // phpcs:ignore
	} elseif ( 'keuze' === $def[2] || 'sinds' === $naam ) {
		$opties = 'sinds' === $naam ? array_combine( $sinds, $sinds ) : Tickets::KEUZES[ $naam ];
		echo '<div class="keuzelijst"><select id="' . esc_attr( $id ) . '" x-model="' . esc_attr( $model ) . '" ' . $aria . '><option value="">Kies…</option>'; // phpcs:ignore
		foreach ( $opties as $waarde => $tekst ) {
			echo '<option value="' . esc_attr( $waarde ) . '">' . esc_html( $tekst ) . '</option>';
		}
		echo '</select>' . mrw_icoon( 'pijl-omlaag' ) . '</div>'; // phpcs:ignore
	} else {
		echo '<input id="' . esc_attr( $id ) . '" type="' . ( 'pagina' === $naam ? 'text' : 'text' ) . '" inputmode="' . ( 'pagina' === $naam ? 'url' : 'text' ) . '" x-model="' . esc_attr( $model ) . '"' . $ph . ' ' . $aria . $vereist . '>'; // phpcs:ignore
	}
	if ( 'pagina' === $naam ) {
		echo '<span class="veld__hulp" x-show="!auto(\'pagina\')">Kopieer de link uit je browser</span>';
	}
	if ( 'tekstvak' !== $def[2] ) {
		echo $auto( $naam ); // phpcs:ignore
	}
	echo $fout . '</div>'; // phpcs:ignore
};

get_template_part( 'partials/kop' );
get_template_part( 'partials/klantkop', null, array( 'actief' => 'nieuw', 'titel_mobiel' => 'Nieuw ticket' ) );
?>
<main id="inhoud" class="pagina nieuw" x-data="mrwNieuwTicket(<?php echo esc_attr( wp_json_encode( $config ) ); ?>)">

	<template x-if="klaar">
		<section class="bevestiging" aria-live="polite" x-init="$nextTick(() => $el.querySelector('h1').focus())">
			<span class="bevestiging__icoon"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?></span>
			<h1 class="kop-h1" tabindex="-1">Ticket <span class="timer" x-text="klaar.nummer"></span> is binnen</h1>
			<p class="secundair">Je krijgt een bevestiging per mail. Je hoort van ons zodra we ermee aan de slag gaan, en in het portaal zie je steeds waar het staat.</p>
			<div class="bevestiging__knoppen">
				<a class="knop knop--donker" :href="klaar.url">Bekijk je ticket</a>
				<a class="knop knop--spook" href="<?php echo esc_url( home_url( '/portaal' ) ); ?>">Terug naar overzicht</a>
			</div>
		</section>
	</template>

	<div x-show="!klaar">
		<a class="terug nieuw__terug" href="<?php echo esc_url( home_url( '/portaal' ) ); ?>"><?php echo mrw_icoon( 'terug' ); // phpcs:ignore ?> Terug naar overzicht</a>
		<h1 class="kop-h1 nieuw__kop">Nieuw ticket</h1>
		<p class="secundair nieuw__sub">Kies wat er aan de hand is</p>
		<p class="label-s nieuw__vraag-mobiel">Wat is er aan de hand?</p>

		<div class="typekeuze" role="radiogroup" aria-label="Wat is er aan de hand?">
			<?php foreach ( $types as $sleutel => $t ) : ?>
				<button type="button" role="radio" class="typeknop" :aria-checked="type === '<?php echo esc_attr( $sleutel ); ?>' ? 'true' : 'false'" @click="kies('<?php echo esc_attr( $sleutel ); ?>')">
					<span class="typeknop__icoon"><?php echo mrw_icoon( $t[0] ); // phpcs:ignore ?></span>
					<span class="typeknop__lang"><?php echo esc_html( $t[1] ); ?></span><span class="typeknop__kort"><?php echo esc_html( $t[2] ); ?></span>
					<span class="typeknop__vink" aria-hidden="true"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?></span>
				</button>
			<?php endforeach; ?>
		</div>

		<div class="nieuw__raster">
			<form class="formvak" @submit.prevent="verstuur" novalidate x-ref="formulier">
				<p class="formvak__leeg" x-show="!type">Kies hierboven wat er aan de hand is. Daarna vragen we alleen wat we nodig hebben.</p>

				<?php foreach ( $types as $sleutel => $t ) : ?>
					<template x-if="type === '<?php echo esc_attr( $sleutel ); ?>'">
						<div class="formvak__velden">
							<div class="formvak__kop">
								<span class="formvak__icoon"><?php echo mrw_icoon( $t[0] ); // phpcs:ignore ?></span>
								<div>
									<h2 class="kop-h2"><?php echo esc_html( $t[1] ); ?></h2>
									<p class="tekst-s secundair"><?php echo esc_html( $t[3] ); ?></p>
								</div>
							</div>
							<div class="intake-type" role="status" x-show="intake.type && !typeNee['<?php echo esc_attr( $sleutel ); ?>']" x-cloak>
								<p class="tekst-s"><span x-text="intake.type && intake.type.waarom"></span></p>
								<div class="intake-type__knoppen">
									<?php foreach ( $types as $naar => $n ) : ?>
										<?php if ( $naar !== $sleutel ) : ?>
											<button type="button" class="knop knop--secundair knop--klein" x-show="intake.type && intake.type.naar === '<?php echo esc_attr( $naar ); ?>'" @click="wissel('<?php echo esc_attr( $naar ); ?>')">Maak er "<?php echo esc_html( $n[1] ); ?>" van</button>
										<?php endif; ?>
									<?php endforeach; ?>
									<button type="button" class="knop knop--spook knop--klein" @click="typeNee['<?php echo esc_attr( $sleutel ); ?>'] = true">Nee, klopt zo</button>
								</div>
							</div>
							<?php
							foreach ( $indeling[ $sleutel ] as $rij ) {
								$zichtbaar = array_values( array_filter( $rij, static fn( $n ) => 'website' !== $n || count( $websites ) > 1 ) );
								if ( ! $zichtbaar ) {
									continue;
								}
								echo '<div class="formvak__rij' . ( count( $zichtbaar ) > 1 ? ' formvak__rij--twee' : '' ) . '">';
								foreach ( $zichtbaar as $naam ) {
									$veld( $sleutel, $naam );
								}
								echo '</div>';
							}
							?>
						</div>
					</template>
				<?php endforeach; ?>

				<section class="intake" x-ref="intake" tabindex="-1" aria-labelledby="intake-kop" x-show="type && intake.vragen.length" :class="{ 'intake--let': intakeGezien && openVragen.length }" x-cloak>
					<h2 id="intake-kop" class="tekst-s-vet"><?php echo mrw_icoon( 'bliksem' ); // phpcs:ignore ?> Nog een paar dingen die ons helpen</h2>
					<p class="tekst-s secundair">Niet verplicht. Hoe meer we nu weten, hoe minder we straks hoeven na te vragen.</p>
					<ul class="intake__lijst" role="list">
						<template x-for="q in intake.vragen" :key="q.sleutel">
							<li class="intake__vraag" :class="{ 'intake__vraag--klaar': q.antwoord ? (antwoorden[q.sleutel] || '').trim() : false }">
								<label :for="'intake-' + q.sleutel" x-text="q.tekst"></label>
								<template x-if="q.antwoord">
									<textarea :id="'intake-' + q.sleutel" rows="2" maxlength="1000" x-model="antwoorden[q.sleutel]" placeholder="Je antwoord (mag kort)"></textarea>
								</template>
								<template x-if="!q.antwoord && q.veld">
									<button type="button" class="knop knop--secundair knop--klein intake__naar" @click="naarVeld(q)" x-text="q.veld === 'bijlagen' ? 'Bestand toevoegen' : 'Naar het veld'"></button>
								</template>
							</li>
						</template>
					</ul>
					<p class="tekst-s intake__nogmaals" role="status" x-show="intakeGezien && openVragen.length">Wil je dit nog aanvullen? Het hoeft niet: klik nogmaals op versturen en je ticket gaat zo naar ons toe.</p>
				</section>

				<div class="bijlagen" x-show="type" x-cloak>
					<p class="bijlagen__label"><span x-text="type === 'storing' ? 'Screenshots' : 'Bijlagen'"></span> <span class="bijlagen__hint" x-text="type === 'storing' ? 'helpt ons enorm' : 'optioneel'"></span></p>
					<label class="sleepvak" :class="{ 'sleepvak--actief': slepen }" @dragover.prevent="slepen = true" @dragleave.prevent="slepen = false" @drop.prevent="slepen = false; voegToe($event.dataTransfer.files)">
						<input type="file" class="sr-only" multiple accept="<?php echo esc_attr( '.' . implode( ',.', array_keys( Bestanden::TOEGESTAAN ) ) ); ?>" @change="voegToe($event.target.files); $event.target.value = ''">
						<span class="sleepvak__icoon"><?php echo mrw_icoon( 'afbeelding' ); // phpcs:ignore ?></span>
						<span class="sleepvak__titel">Sleep screenshots hierheen of plak met Ctrl+V</span>
						<span class="sleepvak__tekst">of <u>kies bestanden</u> · png, jpg, pdf, video tot 25 MB</span>
					</label>
					<label class="knop knop--secundair knop--breed sleepvak__camera">
						<input type="file" class="sr-only" accept="image/*" capture="environment" @change="voegToe($event.target.files); $event.target.value = ''">
						<?php echo mrw_icoon( 'camera' ); // phpcs:ignore ?> Maak een foto
					</label>
					<p class="veld__fout" role="alert" x-show="bijlageFout" x-text="bijlageFout" x-cloak></p>
					<ul class="bijlagenlijst" role="list" x-show="bestanden.length" x-cloak>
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
				</div>

				<div class="formvak__voet" x-show="type" x-cloak>
					<p class="tekst-s secundair formvak__mee"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?> We sturen automatisch je browser en schermgrootte mee</p>
					<p class="melding melding--fout" role="alert" x-show="fout" x-text="fout" x-cloak></p>
					<a class="knop knop--spook formvak__annuleer" href="<?php echo esc_url( home_url( '/portaal' ) ); ?>">Annuleren</a>
					<button class="knop knop--primair formvak__verstuur" type="submit" :aria-busy="bezig" :disabled="bezig">
						<?php echo mrw_icoon( 'versturen' ); // phpcs:ignore ?>
						<span x-text="uploadsBezig ? 'Bezig met uploaden…' : (bezig ? 'Versturen…' : (intakeGezien && openVragen.length ? 'Toch versturen' : 'Ticket versturen'))">Ticket versturen</span>
					</button>
				</div>
			</form>

			<aside class="nieuw__zij">
				<section class="hierna">
					<h2 class="kop-h3">Wat gebeurt er hierna?</h2>
					<ol role="list">
						<li><span class="hierna__nr hierna__nr--eerste">1</span><span><strong>Direct bevestiging</strong>Je ontvangt een mail met je ticketnummer</span></li>
						<li><span class="hierna__nr">2</span><span><strong>We pakken het op</strong>Je hoort van ons zodra we ermee aan de slag gaan</span></li>
						<li><span class="hierna__nr">3</span><span><strong>Volg alles hier</strong>Status, vragen en oplossing op één plek</span></li>
					</ol>
				</section>
				<section class="plat">
					<h2 class="tekst-s-vet">Ligt je hele site plat?</h2>
					<p class="tekst-s">Bel ons direct op <a href="tel:<?php echo esc_attr( preg_replace( '/\s/', '', mrw_telefoon() ) ); ?>"><?php echo esc_html( mrw_telefoon() ); ?></a>. We pakken het meteen op.</p>
				</section>
			</aside>
		</div>
	</div>
</main>
<?php
get_template_part( 'partials/voet' );
