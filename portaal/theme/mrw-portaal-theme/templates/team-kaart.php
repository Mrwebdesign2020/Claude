<?php
/**
 * T3 — Kaart geopend (Figma 9:514): paneel rechts over het gedimde bord.
 * Met timer (1D), AI-advies (fase 2) en tabs Gesprek, Tijd, Bestanden en Logboek.
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Bestanden;
use MrwPortaal\Services\Bord;
use MrwPortaal\Services\TeamKaart;

$user   = wp_get_current_user();
$nummer = strtoupper( sanitize_text_field( (string) get_query_var( 'mrw_b' ) ) );
$filter = sanitize_key( (string) ( $_GET['filter'] ?? 'alles' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- alleen een weergavefilter.
$k      = TeamKaart::voor( $user, $nummer );
if ( $k && get_query_var( 'mrw_a' ) !== $k['bord'] ) {
	// Juiste bord in de URL: /team/projecten/P-0087, niet /team/support/P-0087.
	wp_safe_redirect( home_url( '/team/' . $k['bord'] . '/' . $k['nummer'] ), 301 );
	exit;
}
if ( ! $k ) {
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	include get_404_template();
	return;
}
$bord    = Bord::voor( $user, $k['bord'], $filter, Bord::verfijning( wp_unslash( $_GET ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- alleen weergavefilters.
$basis   = home_url( '/team/' . $k['bord'] );
$sluiten = add_query_arg( $bord['verfijn'], 'alles' === $bord['filter'] ? $basis : add_query_arg( 'filter', $bord['filter'], $basis ) );
// Geopend vanuit de weergave Afgerond: daar ook naar terug (met de zoekterm).
if ( 'afgerond' === ( $_GET['weergave'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- alleen weergave.
	$sluiten = add_query_arg( array_filter( array( 'weergave' => 'afgerond', 'q' => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ) ) ), $basis ); // phpcs:ignore WordPress.Security.NonceVerification
}
$mag_weg = \MrwPortaal\Services\Verwijderen::mag( $user );
$gevolg  = $mag_weg ? \MrwPortaal\Services\Verwijderen::gevolgen( \MrwPortaal\Services\TeamKaart::kaart( $user, $k['nummer'] ) ) : null;
$soort   = array( 'ticket' => 'ticket', 'project' => 'project', 'lead' => 'lead' )[ $k['type'] ] ?? 'kaart';
$is_t    = 'ticket' === $k['type'];
$p       = $k['project'];
$ld      = $k['lead'];
$wie_ids = array_column( $k['toegewezen'], 'id' );
$config  = array(
	'nummer'     => $k['nummer'],
	'sluiten'    => $sluiten,
	'klant'      => '' !== $k['klant'] && $is_t,
	'toegewezen' => $wie_ids,
	'extensies'  => array_keys( Bestanden::TOEGESTAAN ),
	'maxBytes'   => Bestanden::MAX_BYTES,
	'opslag'     => 'mrw-notitie-' . $k['nummer'],
);
$berichten = count( array_filter( $k['gesprek'], static fn( $g ) => 'melding' !== $g['id'] ) );

get_template_part( 'partials/kop' );
?>
<div class="teamschil">
	<?php get_template_part( 'partials/teamzij', null, array( 'actief' => $k['bord'], 'aantallen' => 'support' === $k['bord'] ? $bord['aantallen'] : null ) ); ?>
	<main class="teamhoofd">
		<?php get_template_part( 'partials/teambord', null, array( 'bord' => $bord, 'open' => $k['nummer'] ) ); ?>
	</main>
</div>

<a class="paneel-achter" href="<?php echo esc_url( $sluiten ); ?>" tabindex="-1" aria-hidden="true"></a>
<section id="inhoud" class="paneel" role="dialog" aria-modal="true" aria-labelledby="kaart-titel" tabindex="-1"
	x-data="mrwKaart(<?php echo esc_attr( wp_json_encode( $config ) ); ?>)" @keydown.escape.window="sluit">
	<header class="paneel__kop">
		<span class="paneel__nr"><?php echo esc_html( $k['nummer'] ); ?></span>
		<label class="pilkeuze pilkeuze--<?php echo esc_attr( $k['status']['sleutel'] ); ?>">
			<span class="sr-only">Status</span>
			<span class="kolom__stip" aria-hidden="true"></span>
			<select @change="status($event.target.value)" :disabled="bezig">
				<?php foreach ( $k['kolommen'] as $c ) : ?>
					<option value="<?php echo esc_attr( $c['sleutel'] ); ?>"<?php selected( $c['sleutel'], $k['status']['sleutel'] ); ?>><?php echo esc_html( $c['naam'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php echo mrw_icoon( 'pijl-omlaag' ); // phpcs:ignore ?>
		</label>
		<?php if ( $is_t ) : ?>
		<label class="pilkeuze pilkeuze--prio prio--<?php echo esc_attr( strtolower( $k['prio']['code'] ?? 'geen' ) ); ?>">
			<span class="sr-only">Prioriteit</span>
			<select @change="wijzig({ prioriteit: $event.target.value })" :disabled="bezig">
				<option value="">Geen prioriteit</option>
				<?php foreach ( Bord::PRIO as $code => $label ) : ?>
					<option value="<?php echo esc_attr( $code ); ?>"<?php selected( $code, $k['prio']['code'] ?? '' ); ?>><?php echo esc_html( $code . ' · ' . $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php echo mrw_icoon( 'pijl-omlaag' ); // phpcs:ignore ?>
		</label>
		<?php endif; ?>
		<?php if ( $mag_weg ) : ?>
		<details class="teamkeuze kaartmenu" @keydown.escape.stop="$el.open = false; $el.querySelector('summary').focus()">
			<summary aria-label="Meer acties"><span aria-hidden="true">⋯</span></summary>
			<div class="teamkeuze__lijst">
				<button type="button" class="kaartmenu__weg" @click="$el.closest('details').open = false; vraagWeg()"><?php echo esc_html( ucfirst( $soort ) ); ?> verwijderen</button>
			</div>
		</details>
		<?php endif; ?>
		<a class="paneel__sluit" href="<?php echo esc_url( $sluiten ); ?>" aria-label="Sluiten"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></a>
	</header>

	<div class="paneel__body">
		<label for="kaart-titel" class="sr-only">Titel</label>
		<input id="kaart-titel" class="paneel__titel" value="<?php echo esc_attr( $k['titel'] ); ?>" maxlength="200" @change="wijzig({ titel: $event.target.value })" @keydown.enter.prevent="$event.target.blur()">

		<dl class="paneel__feiten<?php echo $ld ? ' paneel__feiten--lead' : ''; ?>"<?php if ( $ld ) : ?> x-data="mrwLead(<?php echo esc_attr( wp_json_encode( array( 'nummer' => $k['nummer'] ) ) ); ?>)"<?php endif; ?>>
			<?php if ( $k['klant'] ) : ?>
				<div><dt><?php echo mrw_icoon( 'gebruiker' ); // phpcs:ignore ?> Klant</dt><dd><?php echo esc_html( $k['klant'] ); ?></dd></div>
			<?php endif; ?>
			<?php if ( $k['website'] ) : ?>
				<div><dt><?php echo mrw_icoon( 'wereld' ); // phpcs:ignore ?> Website</dt><dd><a href="<?php echo esc_url( 'https://' . $k['website'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $k['website'] ); ?></a></dd></div>
			<?php endif; ?>
			<div>
				<dt><label for="kaart-deadline"><?php echo mrw_icoon( 'kalender' ); // phpcs:ignore ?> <?php echo $ld ? 'Opvolgen op' : 'Deadline'; ?></label></dt>
				<dd><input type="date" id="kaart-deadline" class="paneel__datum" value="<?php echo esc_attr( $k['deadline']['datum'] ); ?>" @change="wijzig({ deadline: $event.target.value })"></dd>
			</div>
			<?php if ( $k['contract'] ) : ?>
				<div><dt><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?> Contract</dt><dd><?php echo esc_html( $k['contract'] ); ?></dd></div>
			<?php endif; ?>
			<?php if ( $p ) : ?>
				<div>
					<dt><label for="kaart-budget"><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> Budget</label></dt>
					<dd><input id="kaart-budget" class="paneel__datum paneel__uren" inputmode="decimal" value="<?php echo esc_attr( $p['begroot'] ); ?>" placeholder="geen" @change="wijzig({ uren_begroot: $event.target.value })" @keydown.enter.prevent="$event.target.blur()"> u</dd>
				</div>
				<div>
					<dt><label for="kaart-zichtbaar"><?php echo mrw_icoon( 'gebruiker' ); // phpcs:ignore ?> Klant ziet project</label></dt>
					<dd><input type="checkbox" id="kaart-zichtbaar" class="schakelaar"<?php checked( $p['zichtbaar'] ); ?> @change="wijzig({ zichtbaar_voor_klant: $event.target.checked })"></dd>
				</div>
				<div class="feiten__breed">
					<dt><label for="kaart-stap"><?php echo mrw_icoon( 'pijl-rechts' ); // phpcs:ignore ?> Volgende stap</label></dt>
					<dd><input id="kaart-stap" class="paneel__datum paneel__stap" maxlength="200" value="<?php echo esc_attr( $p['volgende_stap'] ); ?>" placeholder="<?php echo $p['zichtbaar'] ? 'De klant ziet dit in het overzicht' : 'Zichtbaar zodra de klant het project ziet'; ?>" @change="wijzig({ volgende_stap: $event.target.value })" @keydown.enter.prevent="$event.target.blur()"></dd>
				</div>
			<?php elseif ( $ld ) : ?>
				<?php
				$lv = array(
					'bedrijf'  => array( 'Bedrijf', 'gebruikers', 'text', $ld['bedrijf'] ),
					'naam'     => array( 'Contactpersoon', 'gebruiker', 'text', $ld['naam'] ),
					'email'    => array( 'E-mail', 'mail', 'email', $ld['email'] ),
					'telefoon' => array( 'Telefoon', 'telefoon', 'tel', $ld['telefoon'] ),
					'website'  => array( 'Website', 'wereld', 'text', $ld['website'] ),
					'score'    => array( 'Scanscore', 'grafiek', 'text', null === $ld['score'] ? '' : (string) $ld['score'] ),
					'waarde'   => array( 'Waarde (€)', 'doel', 'text', $ld['waarde'] ),
				);
				foreach ( $lv as $veld => $def ) :
					?>
					<div>
						<dt><label for="<?php echo esc_attr( 'lead-' . $veld ); ?>"><?php echo mrw_icoon( $def[1] ); // phpcs:ignore ?> <?php echo esc_html( $def[0] ); ?></label></dt>
						<dd>
							<input id="<?php echo esc_attr( 'lead-' . $veld ); ?>" type="<?php echo esc_attr( $def[2] ); ?>" class="paneel__datum paneel__leadveld<?php echo in_array( $veld, array( 'score', 'waarde' ), true ) ? ' paneel__uren' : ''; ?>" value="<?php echo esc_attr( $def[3] ); ?>" placeholder="–"
								<?php echo in_array( $veld, array( 'score', 'waarde' ), true ) ? 'inputmode="decimal"' : ''; ?>
								@change="zet('<?php echo esc_attr( $veld ); ?>', $event.target.value)" @keydown.enter.prevent="$event.target.blur()"
								:aria-invalid="fouten.<?php echo esc_attr( $veld ); ?> ? 'true' : 'false'">
							<?php if ( 'email' === $veld && $def[3] ) : ?><a class="paneel__actie" href="<?php echo esc_url( 'mailto:' . $def[3] ); ?>" aria-label="Mail sturen"><?php echo mrw_icoon( 'versturen' ); // phpcs:ignore ?></a><?php endif; ?>
							<?php if ( 'telefoon' === $veld && $def[3] ) : ?><a class="paneel__actie" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $def[3] ) ); ?>" aria-label="Bellen"><?php echo mrw_icoon( 'bel' ); // phpcs:ignore ?></a><?php endif; ?>
							<?php if ( 'website' === $veld && $def[3] ) : ?><a class="paneel__actie" href="<?php echo esc_url( 'https://' . $def[3] ); ?>" target="_blank" rel="noopener" aria-label="Website openen"><?php echo mrw_icoon( 'pijl-rechts' ); // phpcs:ignore ?></a><?php endif; ?>
							<span class="paneel__bewaard" x-show="bewaard === '<?php echo esc_attr( $veld ); ?>'" x-cloak><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?><span class="sr-only">Opgeslagen</span></span>
							<p class="veld__fout" x-show="fouten.<?php echo esc_attr( $veld ); ?>" x-text="fouten.<?php echo esc_attr( $veld ); ?>" x-cloak></p>
						</dd>
					</div>
				<?php endforeach; ?>
				<div>
					<dt><label for="lead-bron"><?php echo mrw_icoon( 'filter' ); // phpcs:ignore ?> Bron</label></dt>
					<dd>
						<select id="lead-bron" class="paneel__keuze" @change="zet('bron', $event.target.value)">
							<?php foreach ( $ld['bronnen'] as $sleutel => $label ) : ?>
								<option value="<?php echo esc_attr( $sleutel ); ?>"<?php selected( $sleutel, $ld['bron'] ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ( $ld['utm'] ) : ?><span class="tekst-s secundair"><?php echo esc_html( $ld['utm'] ); ?></span><?php endif; ?>
					</dd>
				</div>
			<?php elseif ( $is_t ) : ?>
				<div>
					<dt><label for="kaart-project"><?php echo mrw_icoon( 'map' ); // phpcs:ignore ?> Project</label></dt>
					<dd>
						<select id="kaart-project" class="paneel__keuze" @change="wijzig({ project: $event.target.value })">
							<option value="">Geen project</option>
							<?php foreach ( \MrwPortaal\Services\Project::open_projecten() as $pr ) : ?>
								<option value="<?php echo esc_attr( $pr['nummer'] ); ?>"<?php selected( $pr['nummer'], $k['parent']['nummer'] ?? '' ); ?>><?php echo esc_html( $pr['nummer'] . ' · ' . $pr['titel'] . ( $pr['klant'] ? ' · ' . $pr['klant'] : '' ) ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if ( $k['parent'] ) : ?><a class="tekst-s" href="<?php echo esc_url( $k['parent']['url'] ); ?>">Open</a><?php endif; ?>
					</dd>
				</div>
			<?php endif; ?>
			<div class="paneel__labels" x-data="mrwKaartLabels(<?php echo esc_attr( wp_json_encode( array( 'nummer' => $k['nummer'], 'gekozen' => array_column( $k['labels'], 'id' ), 'alle' => $k['alle_labels'] ) ) ); ?>)">
				<dt><?php echo mrw_icoon( 'filter' ); // phpcs:ignore ?> Labels</dt>
				<dd>
					<template x-for="l in gekozenLabels" :key="l.id"><span class="labelchip" :class="'labelchip--' + l.kleur" x-text="l.naam"></span></template>
					<span class="secundair tekst-s" x-show="!gekozen.length && alle.length">Geen</span>
					<?php if ( $k['alle_labels'] ) : ?>
						<details class="teamkeuze labelkeuze" @click.outside="$el.open = false" @keydown.escape.stop="$el.open = false; $el.querySelector('summary').focus()">
							<summary title="Labels kiezen"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?><span class="sr-only">Labels kiezen</span></summary>
							<fieldset class="teamkeuze__lijst">
								<legend class="tekst-s secundair">Labels</legend>
								<template x-for="l in alle" :key="l.id">
									<label><input type="checkbox" :value="l.id" :checked="gekozen.includes(l.id)" @change="wissel(l.id)"> <span class="labelchip" :class="'labelchip--' + l.kleur" x-text="l.naam"></span></label>
								</template>
							</fieldset>
						</details>
					<?php elseif ( current_user_can( 'mrw_beheer' ) ) : ?>
						<a class="tekst-s" href="<?php echo esc_url( add_query_arg( 'bord', $k['bord'], home_url( '/team/instellingen/borden' ) ) . '#labels' ); ?>">Labels aanmaken</a>
					<?php else : ?>
						<span class="secundair tekst-s">Nog geen labels voor dit bord</span>
					<?php endif; ?>
					<span class="veld__fout" role="alert" x-show="fout" x-text="fout" x-cloak></span>
				</dd>
			</div>
			<div class="paneel__wie">
				<dt class="sr-only">Werkt eraan</dt>
				<dd>
					<?php foreach ( $k['toegewezen'] as $w ) : ?>
						<span class="avatar avatar--team" title="<?php echo esc_attr( $w['naam'] ); ?>"><?php echo esc_html( $w['initialen'] ); ?></span>
					<?php endforeach; ?>
					<details class="teamkeuze" @click.outside="$el.open = false" @keydown.escape.stop="$el.open = false; $el.querySelector('summary').focus()">
						<summary title="Wie werkt eraan?"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?><span class="sr-only">Wie werkt eraan?</span></summary>
						<fieldset class="teamkeuze__lijst">
							<legend class="tekst-s secundair">Wie werkt eraan?</legend>
							<?php foreach ( $k['team'] as $t ) : ?>
								<label><input type="checkbox" value="<?php echo (int) $t['id']; ?>"<?php checked( in_array( $t['id'], $wie_ids, true ) ); ?> @change="wissel(<?php echo (int) $t['id']; ?>)"> <span class="avatar avatar--klein avatar--team" aria-hidden="true"><?php echo esc_html( $t['initialen'] ); ?></span> <?php echo esc_html( $t['naam'] ); ?></label>
							<?php endforeach; ?>
						</fieldset>
					</details>
				</dd>
			</div>
		</dl>

		<?php if ( $ld && $ld['project'] ) : ?>
			<p class="omgezet"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?> Omgezet naar project <a href="<?php echo esc_url( $ld['project']['url'] ); ?>"><?php echo esc_html( $ld['project']['nummer'] . ( $ld['project']['titel'] ? ' · ' . $ld['project']['titel'] : '' ) ); ?></a></p>
		<?php elseif ( $ld && current_user_can( 'mrw_bord_bewerken' ) ) : ?>
			<?php
			$oz = $ld['omzetten'] + array(
				'nummer' => $k['nummer'],
				'ik'     => in_array( $user->ID, array_column( $k['team'], 'id' ), true ) ? $user->ID : 0,
				'auto'   => ! empty( $_GET['omzetten'] ), // phpcs:ignore WordPress.Security.NonceVerification -- opent alleen het venster.
			);
			?>
			<div class="omzetten" x-data="mrwOmzetten(<?php echo esc_attr( wp_json_encode( $oz ) ); ?>)">
				<button type="button" class="knop knop--primair omzetten__knop" @click="open()"><?php echo mrw_icoon( 'pijl-rechts' ); // phpcs:ignore ?> Omzetten naar project</button>
				<?php get_template_part( 'partials/omzetten', null, array( 'k' => $k, 'ld' => $ld ) ); ?>
			</div>
		<?php endif; ?>
		<?php if ( $p && $p['budget']['begroot'] ) : ?>
			<section class="budgetvak budgetvak--<?php echo esc_attr( $p['budget']['soort'] ); ?>" aria-label="Budget">
				<p class="budgetvak__regel"><span>Budget gebruikt<?php echo $p['tickets'] ? ' (incl. tickets)' : ''; ?></span><strong><?php echo esc_html( $p['budget']['label'] ); ?> · <?php echo (int) $p['budget']['procent']; ?>%</strong></p>
				<div class="budgetbalk budgetbalk--<?php echo esc_attr( $p['budget']['soort'] ); ?>" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) min( 100, $p['budget']['procent'] ); ?>"><span style="width:<?php echo (int) min( 100, $p['budget']['procent'] ); ?>%"></span></div>
			</section>
		<?php endif; ?>
		<?php if ( $k['ai'] ) : ?>
			<section class="aiadvies<?php echo $k['ai']['anders'] ? ' aiadvies--anders' : ''; ?>" aria-labelledby="ai-kop">
				<p class="aiadvies__kop" id="ai-kop"><?php echo mrw_icoon( 'zon' ); // phpcs:ignore ?> AI-advies <span class="prio prio--<?php echo esc_attr( strtolower( $k['ai']['prio'] ) ); ?>"><?php echo esc_html( $k['ai']['prio'] . ' · ' . $k['ai']['label'] ); ?></span><?php if ( $k['ai']['op'] ) : ?><span class="tekst-s secundair"><?php echo esc_html( $k['ai']['op'] ); ?></span><?php endif; ?></p>
				<?php if ( '' !== $k['ai']['toelichting'] ) : ?><p class="aiadvies__tekst"><?php echo esc_html( $k['ai']['toelichting'] ); ?></p><?php endif; ?>
				<?php if ( $k['ai']['anders'] && current_user_can( 'mrw_bord_bewerken' ) ) : ?>
					<button type="button" class="knop knop--secundair aiadvies__knop" :disabled="bezig" @click="neemAdviesOver()">Overnemen</button>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php $nr = esc_attr( wp_json_encode( $k['nummer'] ) ); ?>
		<section class="kaarttimer" :class="{ 'kaarttimer--loopt': $store.timer.isOp(<?php echo $nr; // phpcs:ignore ?>) }" aria-label="Timer">
			<div class="kaarttimer__links">
				<p class="kaarttimer__stand">
					<span class="toptimer__stip" aria-hidden="true" x-show="$store.timer.isOp(<?php echo $nr; // phpcs:ignore ?>)"></span>
					<span x-text="$store.timer.isOp(<?php echo $nr; // phpcs:ignore ?>) ? 'Timer loopt · sinds ' + $store.timer.actief.start_uur : 'Geen timer op deze kaart'"></span>
				</p>
				<p class="kaarttimer__klok" role="timer" x-text="$store.timer.isOp(<?php echo $nr; // phpcs:ignore ?>) ? $store.timer.klok : '0:00:00'"></p>
			</div>
			<p class="kaarttimer__totaal"><span>Totaal op kaart</span><strong><?php echo esc_html( $k['totaal'] ); ?> u</strong></p>
			<button type="button" class="kaarttimer__knop" @click="$store.timer.wissel(<?php echo $nr; // phpcs:ignore ?>)">
				<span x-show="!$store.timer.isOp(<?php echo $nr; // phpcs:ignore ?>)"><?php echo mrw_icoon( 'afspelen' ); // phpcs:ignore ?> Start</span>
				<span x-show="$store.timer.isOp(<?php echo $nr; // phpcs:ignore ?>)" x-cloak><?php echo mrw_icoon( 'stop' ); // phpcs:ignore ?> Stop</span>
			</button>
		</section>
		<a class="kaarttimer__hand" href="<?php echo esc_url( add_query_arg( 'nieuw', $k['nummer'], home_url( '/team/uren' ) ) ); ?>"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Tijd handmatig toevoegen</a>

		<div class="tabs" role="tablist" aria-label="Onderdelen">
			<?php
			$tabs = array( 'gesprek' => array( $is_t ? 'Gesprek' : 'Notities', $berichten ) );
			if ( $p ) {
				$tabs['tickets']   = array( 'Tickets', count( $p['tickets'] ) );
				$tabs['checklist'] = array( 'Checklist', count( array_filter( $p['checklist'], static fn( $c ) => $c['gedaan'] ) ) . '/' . count( $p['checklist'] ) );
			}
			$tabs += array(
				'tijd'      => array( 'Tijd', count( $k['tijd'] ) ),
				'bestanden' => array( 'Bestanden', count( $k['bestanden'] ) ),
				'logboek'   => array( 'Logboek', null ),
			);
			foreach ( $tabs as $sleutel => $tab ) :
				?>
				<button type="button" role="tab" id="<?php echo esc_attr( 'tab-' . $sleutel ); ?>" aria-controls="<?php echo esc_attr( 'vak-' . $sleutel ); ?>" :aria-selected="tab === '<?php echo esc_attr( $sleutel ); ?>' ? 'true' : 'false'" @click="tab = '<?php echo esc_attr( $sleutel ); ?>'">
					<?php echo esc_html( $tab[0] ); ?><?php if ( null !== $tab[1] ) : ?> <span class="tabs__aantal"><?php echo esc_html( (string) $tab[1] ); ?></span><?php endif; ?>
				</button>
			<?php endforeach; ?>
		</div>

		<div id="vak-gesprek" role="tabpanel" aria-labelledby="tab-gesprek" x-show="tab === 'gesprek'" class="teamgesprek">
			<?php if ( count( $k['melding'] ) > 1 ) : ?>
				<dl class="melding">
					<?php foreach ( $k['melding'] as $m ) : ?>
						<div><dt><?php echo esc_html( $m['label'] ); ?></dt><dd><?php echo esc_html( $m['waarde'] ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
			<?php foreach ( $k['gesprek'] as $g ) : ?>
				<article class="tbericht<?php echo $g['intern'] ? ' tbericht--intern' : ''; ?>" id="<?php echo esc_attr( 'bericht-' . $g['id'] ); ?>">
					<header class="tbericht__kop">
						<span class="avatar avatar--klein<?php echo $g['team'] ? ' avatar--team' : ''; ?>" aria-hidden="true"><?php echo esc_html( $g['initialen'] ); ?></span>
						<span class="bericht__naam"><?php echo esc_html( $g['volledig'] ?: $g['naam'] ); ?></span>
						<time class="tekst-s secundair"><?php echo esc_html( $g['dag_uur'] ); ?></time>
						<?php if ( $g['intern'] ) : ?><span class="tbericht__label"><?php echo mrw_icoon( 'slot' ); // phpcs:ignore ?> Intern</span><?php endif; ?>
						<?php if ( ! empty( $g['via'] ) ) : ?><span class="tbericht__label tbericht__label--via"><?php echo esc_html( 'via ' . $g['via'] ); ?></span><?php endif; ?>
						<?php if ( 'melding' === $g['id'] ) : ?><span class="tbericht__label tbericht__label--melding">Melding</span><?php endif; ?>
					</header>
					<div class="tbericht__ballon">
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
			<?php endforeach; ?>
			<?php if ( ! $k['gesprek'] ) : ?>
				<p class="secundair">Nog geen berichten.</p>
			<?php endif; ?>
			<?php foreach ( $k['concepten'] as $c ) : ?>
				<section class="concept" id="<?php echo esc_attr( 'concept-' . $c['id'] ); ?>" aria-labelledby="<?php echo esc_attr( 'concept-kop-' . $c['id'] ); ?>"
					x-data="mrwConcept(<?php echo esc_attr( wp_json_encode( array( 'nummer' => $k['nummer'], 'id' => $c['id'], 'tekst' => $c['tekst'], 'kolom' => $c['kolom']['sleutel'] ?? '' ) ) ); ?>)">
					<header class="concept__kop">
						<?php echo mrw_icoon( 'bericht' ); // phpcs:ignore ?>
						<h3 id="<?php echo esc_attr( 'concept-kop-' . $c['id'] ); ?>" class="kop-h3">Concept voor de klant</h3>
						<span class="tekst-s secundair"><?php echo esc_html( 'via ' . $c['bron'] . ' · ' . $c['wie'] . ' · ' . $c['wanneer'] ); ?></span>
					</header>
					<p class="tekst-s concept__uitleg">De klant krijgt pas iets als je op Versturen klikt. Lees het na en pas het aan waar nodig.</p>
					<label class="sr-only" for="<?php echo esc_attr( 'concept-tekst-' . $c['id'] ); ?>">Reactie aan de klant</label>
					<textarea id="<?php echo esc_attr( 'concept-tekst-' . $c['id'] ); ?>" class="veld__invoer concept__tekst" rows="5" x-model="tekst" placeholder="Geen reactie, alleen de status wijzigen"></textarea>
					<div class="concept__balk">
						<label class="tekst-s" for="<?php echo esc_attr( 'concept-kolom-' . $c['id'] ); ?>">Daarna status</label>
						<select id="<?php echo esc_attr( 'concept-kolom-' . $c['id'] ); ?>" class="veld__invoer concept__kolom" x-model="kolom">
							<option value="">Niet wijzigen</option>
							<?php foreach ( $k['kolommen'] as $kol ) : ?>
								<option value="<?php echo esc_attr( $kol['sleutel'] ); ?>"><?php echo esc_html( $kol['naam'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<span class="concept__ruimte"></span>
						<button type="button" class="knop knop--spook" :disabled="bezig" @click="weg()">Weggooien</button>
						<button type="button" class="knop knop--primair" :disabled="bezig || (!tekst.trim() && !kolom)" @click="verstuur()">Versturen naar klant</button>
					</div>
					<p class="veld__fout" role="alert" x-show="fout" x-text="fout" x-cloak></p>
				</section>
			<?php endforeach; ?>
		</div>

		<?php if ( $p ) : ?>
			<div id="vak-tickets" role="tabpanel" aria-labelledby="tab-tickets" x-show="tab === 'tickets'" x-cloak>
				<?php if ( $p['tickets'] ) : ?>
					<ul class="projtickets" role="list">
						<?php foreach ( $p['tickets'] as $t ) : ?>
							<li class="<?php echo $t['klaar'] ? 'projtickets--klaar' : ''; ?>">
								<span class="bordkaart__nr"><?php echo esc_html( $t['nummer'] ); ?></span>
								<a href="<?php echo esc_url( $t['url'] ); ?>"><?php echo esc_html( $t['titel'] ); ?></a>
								<span class="tekst-s secundair"><?php echo esc_html( $t['status'] ); ?></span>
								<span class="kaarttijd__duur"><?php echo esc_html( $t['tijd'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="secundair">Nog geen tickets aan dit project. Koppel een ticket via het veld Project in dat ticket. De tijd op gekoppelde tickets telt mee in het budget.</p>
				<?php endif; ?>
			</div>

			<div id="vak-checklist" role="tabpanel" aria-labelledby="tab-checklist" x-show="tab === 'checklist'" x-cloak
				x-data="mrwChecklist(<?php echo esc_attr( wp_json_encode( array( 'nummer' => $k['nummer'], 'items' => $p['checklist'], 'sjablonen' => array_map( static fn( $s ) => array( 'id' => $s['id'], 'naam' => $s['naam'] ), \MrwPortaal\Services\Sjablonen::alle() ) ) ) ); ?>)">
				<p class="checklist__voortgang" x-show="items.length"><strong x-text="klaar + ' van ' + items.length"></strong> afgevinkt</p>
				<ul class="checklist" role="list" x-ref="lijst">
					<template x-for="c in items" :key="c.id">
						<li class="checklist__item" :data-id="c.id" :class="{ 'checklist__item--af': c.gedaan }">
							<span class="checklist__greep" aria-hidden="true" title="Sleep om te verplaatsen">⋮⋮</span>
							<input type="checkbox" :id="'cl-' + c.id" :checked="c.gedaan" @change="zet(c, { gedaan: $event.target.checked }, $event.target)">
							<label :for="'cl-' + c.id" class="sr-only" x-text="c.tekst"></label>
							<input class="checklist__tekst" :value="c.tekst" maxlength="255" :aria-label="'Tekst van ' + c.tekst" @change="zet(c, { tekst: $event.target.value })" @keydown.enter.prevent="$event.target.blur()">
							<button type="button" class="knop knop--spook checklist__weg" @click="weg(c)" :aria-label="'Verwijder ' + c.tekst"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
						</li>
					</template>
				</ul>
				<form class="checklist__nieuw" @submit.prevent="voegToe()">
					<label for="cl-nieuw" class="sr-only">Nieuw punt</label>
					<input id="cl-nieuw" class="veld__invoer" x-model="nieuw" maxlength="255" placeholder="Nieuw punt…">
					<button type="submit" class="knop knop--secundair" :disabled="bezig || !nieuw.trim()">Toevoegen</button>
				</form>
				<div class="checklist__sjabloon" x-show="sjablonen.length">
					<label for="cl-sjabloon" class="tekst-s secundair">Punten uit een sjabloon toevoegen</label>
					<select id="cl-sjabloon" class="paneel__keuze" @change="sjabloon($event.target)">
						<option value="">Kies een sjabloon…</option>
						<template x-for="s in sjablonen" :key="s.id"><option :value="s.id" x-text="s.naam"></option></template>
					</select>
				</div>
				<p class="veldfout" role="alert" x-show="fout" x-text="fout"></p>
			</div>
		<?php endif; ?>

		<div id="vak-tijd" role="tabpanel" aria-labelledby="tab-tijd" x-show="tab === 'tijd'" x-cloak>
			<?php if ( $k['tijd'] ) : ?>
				<ul class="kaarttijd" role="list">
					<?php foreach ( $k['tijd'] as $r ) : ?>
						<li>
							<span class="avatar avatar--klein avatar--team" title="<?php echo esc_attr( $r['wie'] ); ?>"><?php echo esc_html( $r['initialen'] ); ?></span>
							<span class="kaarttijd__wanneer"><?php echo esc_html( $r['datum'] . ' · ' . $r['van'] . ( $r['tot'] ? ' – ' . $r['tot'] : ' – …' ) ); ?></span>
							<span class="kaarttijd__wat"><?php echo esc_html( $r['loopt'] ? 'Timer loopt nog' : $r['omschrijving'] ); ?></span>
							<span class="kaarttijd__duur"><?php echo esc_html( $r['duur'] ); ?><?php echo $r['factureerbaar'] || $r['loopt'] ? '' : ' <small>contract</small>'; // phpcs:ignore ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="secundair">Nog geen tijd op deze kaart. Start de timer of voeg tijd handmatig toe.</p>
			<?php endif; ?>
		</div>

		<div id="vak-bestanden" role="tabpanel" aria-labelledby="tab-bestanden" x-show="tab === 'bestanden'" x-cloak>
			<?php if ( $k['bestanden'] ) : ?>
				<ul class="bestanden" role="list">
					<?php foreach ( $k['bestanden'] as $b ) : ?>
						<li>
							<?php echo mrw_icoon( 'bestand' ); // phpcs:ignore ?>
							<a href="<?php echo esc_url( $b['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $b['naam'] ); ?></a>
							<a class="bestanden__download" href="<?php echo esc_url( $b['url'] ); ?>" download aria-label="<?php echo esc_attr( 'Download ' . $b['naam'] ); ?>"><?php echo mrw_icoon( 'download' ); // phpcs:ignore ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="secundair">Geen bestanden bij deze kaart.</p>
			<?php endif; ?>
		</div>

		<div id="vak-logboek" role="tabpanel" aria-labelledby="tab-logboek" x-show="tab === 'logboek'" x-cloak>
			<ol class="logboek" role="list">
				<?php foreach ( $k['logboek'] as $l ) : ?>
					<li><strong><?php echo esc_html( $l['wie'] ); ?></strong> <?php echo esc_html( $l['wat'] ); ?> <time class="tekst-s secundair"><?php echo esc_html( $l['wanneer'] ); ?></time></li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>

	<form class="notitie" :class="{ 'notitie--klant': modus === 'klant', 'invoer--slepen': slepen }" @submit.prevent="verstuur" novalidate
		@dragover.prevent="slepen = true" @dragleave.prevent="slepen = false" @drop.prevent="slepen = false; voegToe($event.dataTransfer.files)">
		<label for="notitie-tekst" class="sr-only" x-text="modus === 'klant' ? 'Reactie aan de klant' : 'Interne notitie'"></label>
		<textarea id="notitie-tekst" x-ref="tekst" rows="2" x-model="tekst" @keydown.ctrl.enter="verstuur" @keydown.meta.enter="verstuur"
			:placeholder="modus === 'klant' ? 'Schrijf een reactie aan de klant…' : 'Schrijf een notitie… (alleen zichtbaar voor het team)'"></textarea>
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
		<div class="notitie__balk">
			<div class="schakel" role="radiogroup" aria-label="Voor wie">
				<button type="button" role="radio" class="schakel__intern" :aria-checked="modus === 'intern' ? 'true' : 'false'" @click="modus = 'intern'"><?php echo mrw_icoon( 'slot' ); // phpcs:ignore ?> Intern</button>
				<button type="button" role="radio" :aria-checked="modus === 'klant' ? 'true' : 'false'" @click="modus = 'klant'" :disabled="!cfg.klant" <?php echo $k['klant'] ? '' : 'title="Deze kaart hoort niet bij een klant"'; ?>>Naar klant</button>
			</div>
			<label class="invoer__icoon" title="Bestand toevoegen">
				<input type="file" class="sr-only" multiple accept="<?php echo esc_attr( '.' . implode( ',.', array_keys( Bestanden::TOEGESTAAN ) ) ); ?>" @change="voegToe($event.target.files); $event.target.value = ''">
				<?php echo mrw_icoon( 'paperclip' ); // phpcs:ignore ?><span class="sr-only">Bestand toevoegen</span>
			</label>
			<label class="invoer__icoon" title="Afbeelding toevoegen">
				<input type="file" class="sr-only" multiple accept="image/*" @change="voegToe($event.target.files); $event.target.value = ''">
				<?php echo mrw_icoon( 'afbeelding' ); // phpcs:ignore ?><span class="sr-only">Afbeelding toevoegen</span>
			</label>
			<span class="notitie__hint tekst-s" x-show="modus === 'klant'" x-cloak>De klant krijgt dit ook per mail.</span>
			<button type="submit" class="invoer__verstuur" :aria-busy="bezig" :disabled="bezig" :aria-label="modus === 'klant' ? 'Stuur naar klant' : 'Notitie opslaan'"><?php echo mrw_icoon( 'versturen' ); // phpcs:ignore ?></button>
		</div>
		<p class="veld__fout" role="alert" x-show="fout || bijlageFout" x-text="fout || bijlageFout" x-cloak></p>
	</form>
	<?php if ( $mag_weg && $gevolg ) : ?>
	<dialog class="t10 wegdialoog" x-ref="weg" @cancel.prevent="$refs.weg.close()" aria-labelledby="weg-titel">
		<form class="t10__vorm" @submit.prevent="verwijderKaart()" novalidate>
			<header class="t10__kop">
				<h2 id="weg-titel" class="kop-h2"><?php echo esc_html( $k['nummer'] . ' verwijderen?' ); ?></h2>
				<button type="button" class="paneel__sluit" @click="$refs.weg.close()" aria-label="Annuleren"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
			</header>
				<p><strong><?php echo esc_html( $k['titel'] ); ?></strong> en alles wat erbij hoort worden definitief verwijderd. Dit kan niet ongedaan worden gemaakt.</p>
				<ul class="wegdialoog__lijst">
					<?php if ( $gevolg['berichten'] ) : ?><li><?php echo esc_html( sprintf( 1 === $gevolg['berichten'] ? '%d bericht of notitie' : '%d berichten en notities', $gevolg['berichten'] ) ); ?></li><?php endif; ?>
					<?php if ( $gevolg['bijlagen'] ) : ?><li><?php echo esc_html( sprintf( 1 === $gevolg['bijlagen'] ? '%d bijlage' : '%d bijlagen', $gevolg['bijlagen'] ) ); ?></li><?php endif; ?>
					<?php if ( $gevolg['minuten'] ) : ?><li><?php echo esc_html( \MrwPortaal\Services\Uren::duur( $gevolg['minuten'] ) . ' u geschreven tijd (verdwijnt ook uit de rapportage)' ); ?></li><?php endif; ?>
					<li>het logboek<?php echo 'ticket' === $k['type'] && $k['klant'] ? ', en de klant ziet het ticket niet meer' : ''; ?></li>
					<?php if ( $gevolg['tickets'] ) : ?><li><?php echo esc_html( sprintf( 1 === $gevolg['tickets'] ? '%d gekoppeld ticket blijft bestaan, los van een project' : '%d gekoppelde tickets blijven bestaan, los van een project', $gevolg['tickets'] ) ); ?></li><?php endif; ?>
				</ul>
				<?php if ( $gevolg['gefactureerd'] ) : ?>
					<div class="wegdialoog__let">
						<p><strong>Let op: hier staan gefactureerde uren op.</strong> <?php echo esc_html( \MrwPortaal\Services\Uren::duur( $gevolg['gefactureerd_minuten'] ) ); ?> u is al gefactureerd, bijvoorbeeld als onderdeel van een contract. Haal je die weg, dan klopt je rapportage niet meer met wat je hebt gefactureerd.</p>
						<label class="vinkje">
							<input type="checkbox" x-model="ookGefactureerd" class="wegdialoog__vink">
							<span>Ik begrijp het: de gefactureerde uren mogen ook weg</span>
						</label>
					</div>
				<?php endif; ?>
				<p class="veld__fout" role="alert" x-show="fout" x-text="fout" x-cloak></p>
				<footer class="t10__voet">
					<button type="button" class="knop knop--spook" @click="$refs.weg.close()">Annuleren</button>
					<button type="submit" class="knop knop--primair" :disabled="bezig<?php echo $gevolg['gefactureerd'] ? ' || !ookGefactureerd' : ''; ?>" :aria-busy="bezig">Definitief verwijderen</button>
				</footer>
		</form>
	</dialog>
	<?php endif; ?>
</section>
<?php
get_template_part( 'partials/voet' );
