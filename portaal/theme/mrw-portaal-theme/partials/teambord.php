<?php
/**
 * T2 Supportbord (Figma 7:2), T4 Projectbord (Figma 11:1012) en T5 Leadbord (Figma 11:1407): kop, filters en kolommen met kaarten. Slepen via SortableJS (mrwBord).
 *
 * @var array $args bord (uit Bord::voor), open (nummer van de geopende kaart of '')
 */
defined( 'ABSPATH' ) || exit;

$b      = $args['bord'];
$open   = $args['open'] ?? '';
$lijst  = 'lijst' === ( $args['weergave'] ?? mrw_bord_weergave() );
$filter = $b['filter'];
$chips  = $b['filters'];
$sleutel_bord = $b['bord']['sleutel'];
$basis  = home_url( '/team/' . $sleutel_bord );
$is_p   = 'projecten' === $sleutel_bord;
$is_l   = 'leads' === $sleutel_bord;
$lijst  = $lijst && ! $is_p && ! $is_l; // De lijstweergave is er voor tickets.
// Weergave Afgerond: alle kaarten in een eindkolom, op elk bord. Wordt niet als voorkeur onthouden.
$afgerond = 'afgerond' === ( $_GET['weergave'] ?? '' ) ? \MrwPortaal\Services\Bord::afgerond( wp_get_current_user(), $sleutel_bord, (string) wp_unslash( $_GET['q'] ?? '' ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification -- alleen weergave en zoeken.
$lijst  = $lijst && ! $afgerond;
$eind_naam = implode( ' en ', array_column( array_filter( $b['kolommen'], static fn( $c ) => $c['eind'] ), 'naam' ) );
$nieuw  = $is_p ? 'project' : ( $is_l ? 'lead' : 'ticket' );
$verfijn = $b['verfijn'] ?? array();
$met_filter = static fn( string $url ) => add_query_arg( $verfijn, 'alles' === $filter ? $url : add_query_arg( 'filter', $filter, $url ) );
$keuzes  = $b['keuzes'] ?? array();
?>
<div class="teambord<?php echo $lijst ? ' teambord--lijst' : ''; ?>" x-data="mrwBord('<?php echo $lijst ? 'lijst' : 'bord'; ?>')" data-bord="<?php echo esc_attr( $sleutel_bord ); ?>" data-stempel="<?php echo esc_attr( \MrwPortaal\Services\Bord::stempel( $sleutel_bord ) ); ?>" <?php echo $open ? 'inert' : ''; ?>>
	<header class="teamkop">
		<div>
			<h1 class="kop-h1 teamkop__titel"><?php echo esc_html( $b['bord']['titel'] ); ?></h1>
			<p class="teamkop__sub"><?php echo esc_html( $b['samenvatting'] ); ?></p>
		</div>
		<?php get_template_part( 'partials/teamtimer' ); ?>
	</header>

	<div class="bordbalk">
		<?php if ( ! $afgerond ) : ?>
		<nav class="chips" aria-label="Filter">
			<?php foreach ( $chips as $sleutel => $label ) : ?>
				<a class="chip" href="<?php echo esc_url( add_query_arg( $verfijn, 'alles' === $sleutel ? $basis : add_query_arg( 'filter', $sleutel, $basis ) ) ); ?>"<?php echo $sleutel === $filter ? ' aria-current="true"' : ''; ?>>
					<?php echo esc_html( $label ); ?> <span class="chip__aantal"><?php echo (int) ( $b['aantallen'][ $sleutel ] ?? 0 ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<div class="meerfilters" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
			<button type="button" class="knop knop--secundair meerfilters__knop" @click="open = !open" :aria-expanded="open" aria-controls="meerfilters">
				<?php echo mrw_icoon( 'filter' ); // phpcs:ignore ?> Filters<?php echo $verfijn ? ' <span class="chip__aantal">' . count( $verfijn ) . '</span>' : ''; // phpcs:ignore ?>
			</button>
			<form id="meerfilters" class="meerfilters__paneel" method="get" action="<?php echo esc_url( $basis ); ?>" x-show="open" x-cloak @submit="$el.querySelectorAll('select').forEach((s) => { if (!s.value) s.disabled = true; })">
				<?php if ( 'alles' !== $filter ) : ?><input type="hidden" name="filter" value="<?php echo esc_attr( $filter ); ?>"><?php endif; ?>
				<?php if ( ! $is_p && ! $is_l && isset( $_GET['weergave'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?><input type="hidden" name="weergave" value="<?php echo $lijst ? 'lijst' : 'bord'; ?>"><?php endif; ?>
				<label class="veld"><span class="veld__label">Klant</span>
					<select name="klant" class="veld__invoer" id="mf-klant">
						<option value="">Alle klanten</option>
						<?php foreach ( $keuzes['klanten'] ?? array() as $c ) : ?>
							<option value="<?php echo (int) $c['id']; ?>" <?php selected( (string) $c['id'], $verfijn['klant'] ?? '' ); ?>><?php echo esc_html( $c['naam'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="veld"><span class="veld__label">Toegewezen aan</span>
					<select name="wie" class="veld__invoer" id="mf-wie">
						<option value="">Iedereen</option>
						<option value="niemand" <?php selected( 'niemand', $verfijn['wie'] ?? '' ); ?>>Niet toegewezen</option>
						<?php foreach ( $keuzes['team'] ?? array() as $t ) : ?>
							<option value="<?php echo (int) $t['id']; ?>" <?php selected( (string) $t['id'], $verfijn['wie'] ?? '' ); ?>><?php echo esc_html( $t['naam'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<?php if ( ! empty( $keuzes['prio'] ) ) : ?>
				<label class="veld"><span class="veld__label">Prioriteit</span>
					<select name="prio" class="veld__invoer" id="mf-prio">
						<option value="">Alle</option>
						<?php foreach ( $keuzes['prio'] as $code => $naam ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $verfijn['prio'] ?? '' ); ?>><?php echo esc_html( $code . ' · ' . $naam ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<?php endif; ?>
				<?php if ( ! empty( $keuzes['labels'] ) ) : ?>
				<label class="veld"><span class="veld__label">Label</span>
					<select name="label" class="veld__invoer" id="mf-label">
						<option value="">Alle labels</option>
						<?php foreach ( $keuzes['labels'] as $lb ) : ?>
							<option value="<?php echo (int) $lb['id']; ?>" <?php selected( (string) $lb['id'], $verfijn['label'] ?? '' ); ?>><?php echo esc_html( $lb['naam'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<?php endif; ?>
				<label class="veld"><span class="veld__label"><?php echo $is_l ? 'Opvolgen op' : 'Deadline'; ?></span>
					<select name="termijn" class="veld__invoer" id="mf-termijn">
						<option value="">Alle</option>
						<?php foreach ( $keuzes['termijn'] ?? array() as $code => $naam ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $verfijn['termijn'] ?? '' ); ?>><?php echo esc_html( $naam ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<div class="meerfilters__knoppen">
					<a class="knop knop--spook" href="<?php echo esc_url( 'alles' === $filter ? $basis : add_query_arg( 'filter', $filter, $basis ) ); ?>">Wissen</a>
					<button type="submit" class="knop knop--primair">Toepassen</button>
				</div>
			</form>
		</div>
		<?php if ( $verfijn ) : ?>
		<ul class="verfijnd" role="list" aria-label="Actieve filters">
			<?php foreach ( $verfijn as $vs => $vw ) : ?>
				<li><a class="chip chip--wis" href="<?php echo esc_url( remove_query_arg( $vs, $met_filter( $basis ) ) ); ?>" aria-label="<?php echo esc_attr( 'Filter ' . \MrwPortaal\Services\Bord::verfijn_label( $b, $vs, $vw ) . ' weghalen' ); ?>"><?php echo esc_html( \MrwPortaal\Services\Bord::verfijn_label( $b, $vs, $vw ) ); ?> <?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></a></li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
		<p class="bordbalk__tip" x-show="tip" x-cloak>
			<?php echo mrw_icoon( 'bliksem' ); // phpcs:ignore ?> <?php echo $lijst ? 'Tip: klik op een kolomkop om te sorteren' : 'Tip: sleep een kaart naar een andere kolom'; ?>
			<button type="button" @click="verbergTip" aria-label="Tip verbergen"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
		</p>
		<?php endif; ?>
		<nav class="segment" aria-label="Weergave">
			<a class="segment__optie" href="<?php echo esc_url( add_query_arg( 'weergave', 'bord', $met_filter( $basis ) ) ); ?>"<?php echo $lijst || $afgerond ? '' : ' aria-current="true"'; ?>>Bord</a>
			<?php if ( ! $is_p && ! $is_l ) : ?>
			<a class="segment__optie" href="<?php echo esc_url( add_query_arg( 'weergave', 'lijst', $met_filter( $basis ) ) ); ?>"<?php echo $lijst ? ' aria-current="true"' : ''; ?>>Lijst</a>
			<?php endif; ?>
			<a class="segment__optie" href="<?php echo esc_url( add_query_arg( 'weergave', 'afgerond', $basis ) ); ?>"<?php echo $afgerond ? ' aria-current="true"' : ''; ?>>Afgerond</a>
		</nav>
	</div>

	<p class="bordmelding" role="alert" x-show="fout" x-text="fout" x-cloak></p>
	<p class="bordmelding bordmelding--info" role="status" x-show="veranderd && !fout" x-cloak>Er is iets veranderd op het bord. <button type="button" class="knop knop--spook" @click="ververs">Vernieuwen</button></p>

	<?php if ( $afgerond ) : ?>
		<?php get_template_part( 'partials/teamafgerond', null, array( 'a' => $afgerond, 'basis' => $basis, 'open' => $open, 'eind' => $eind_naam ) ); ?>
	<?php elseif ( $lijst ) : ?>
		<?php get_template_part( 'partials/teamlijst', null, array( 'bord' => $b, 'open' => $open, 'met_filter' => $met_filter ) ); ?>
	<?php else : ?>
	<div class="kolommen" style="--n: <?php echo count( array_filter( $b['kolommen'], static fn( $c ) => ! $c['eind'] ) ); ?>">
		<?php foreach ( $b['kolommen'] as $k ) : ?>
			<?php if ( $k['eind'] ) : ?>
				<section class="kolom kolom--eind" aria-label="<?php echo esc_attr( $k['naam'] ); ?>">
					<?php echo mrw_icoon( 'check' ); // phpcs:ignore ?>
					<h2 class="kolom__naam"><?php echo esc_html( $k['naam'] ); ?></h2>
					<span class="kolom__aantal" data-aantal><?php echo (int) $k['aantal']; ?></span>
					<span class="tekst-s secundair"><?php echo $is_l ? 'deze maand' : 'deze week'; ?></span>
					<a class="kolom__alles" href="<?php echo esc_url( add_query_arg( 'weergave', 'afgerond', $basis ) ); ?>">Bekijk alle</a>
					<div class="kolom__kaarten kolom__kaarten--eind" data-kolom="<?php echo esc_attr( $k['sleutel'] ); ?>" data-eind aria-hidden="true"></div>
				</section>
			<?php else : ?>
				<section class="kolom kolom--<?php echo esc_attr( $k['sleutel'] ); ?>" aria-labelledby="<?php echo esc_attr( 'kolom-' . $k['sleutel'] ); ?>">
					<header class="kolom__kop">
						<span class="kolom__stip" aria-hidden="true"></span>
						<h2 class="kolom__naam" id="<?php echo esc_attr( 'kolom-' . $k['sleutel'] ); ?>"><?php echo esc_html( $k['naam'] ); ?></h2>
						<span class="kolom__aantal" data-aantal><?php echo count( $k['kaarten'] ); ?></span>
					</header>
					<ul class="kolom__kaarten" role="list" data-kolom="<?php echo esc_attr( $k['sleutel'] ); ?>">
						<?php foreach ( $k['kaarten'] as $c ) : ?>
							<li class="bordkaart<?php echo $c['nummer'] === $open ? ' bordkaart--open' : ''; ?><?php echo $c['prio'] && 'P1' === $c['prio']['code'] ? ' bordkaart--p1' : ''; ?><?php echo $is_p ? ' bordkaart--project' : ''; ?><?php echo $is_l ? ' bordkaart--lead' . ( $c['lead']['stil'] ? ' bordkaart--stil' : '' ) : ''; ?>" data-nummer="<?php echo esc_attr( $c['nummer'] ); ?>">
								<div class="bordkaart__kop">
									<span class="bordkaart__nr"><?php echo esc_html( $c['nummer'] ); ?></span>
									<?php if ( $is_p && $c['deadline'] ) : ?>
										<span class="bordkaart__deadline bordkaart__deadline--<?php echo esc_attr( $c['deadline']['soort'] ); ?>"><?php echo mrw_icoon( 'kalender' ); // phpcs:ignore ?> <?php echo esc_html( $c['deadline']['tekst'] ); ?></span>
									<?php endif; ?>
									<?php if ( $is_l && $c['lead']['bron_label'] ) : ?>
										<span class="bronchip bronchip--<?php echo esc_attr( $c['lead']['bron'] ); ?>"><?php echo esc_html( $c['lead']['bron_label'] ); ?></span>
									<?php endif; ?>
									<?php if ( $c['prio'] ) : ?>
										<span class="prio prio--<?php echo esc_attr( strtolower( $c['prio']['code'] ) ); ?>"><?php echo esc_html( $c['prio']['code'] . ' · ' . $c['prio']['label'] ); ?></span>
									<?php endif; ?>
								</div>
								<a class="bordkaart__titel" href="<?php echo esc_url( $met_filter( $c['url'] ) ); ?>"><?php echo esc_html( $c['titel'] ); ?></a>
								<?php if ( ! empty( $c['concept'] ) ) : ?>
									<p class="bordkaart__concept"><?php echo mrw_icoon( 'bericht' ); // phpcs:ignore ?> Concept klaar om te versturen</p>
								<?php endif; ?>
								<?php if ( ! empty( $c['labels'] ) ) : ?>
									<ul class="bordkaart__labels" role="list" aria-label="Labels">
										<?php foreach ( $c['labels'] as $lb ) : ?><li class="labelchip labelchip--<?php echo esc_attr( $lb['kleur'] ); ?>"><?php echo esc_html( $lb['naam'] ); ?></li><?php endforeach; ?>
									</ul>
								<?php endif; ?>
								<?php if ( $is_l ) : ?>
									<?php $l = $c['lead']; ?>
									<?php if ( $l['website'] ) : ?>
										<p class="bordkaart__klant"><?php echo mrw_icoon( 'wereld' ); // phpcs:ignore ?> <?php echo esc_html( $l['website'] ); ?></p>
									<?php endif; ?>
									<?php if ( null !== $l['score'] ) : ?>
										<p class="scanscore"><span>Scan-score</span> <strong class="scanscore__getal scanscore__getal--<?php echo $l['score'] < 50 ? 'laag' : ( $l['score'] < 75 ? 'midden' : 'hoog' ); ?>"><?php echo (int) $l['score']; ?><span>/100</span></strong></p>
									<?php endif; ?>
									<?php if ( $l['naam'] || $l['email'] ) : ?>
										<p class="bordkaart__klant"><?php echo mrw_icoon( 'mail' ); // phpcs:ignore ?> <?php echo esc_html( $l['naam'] ?: $l['email'] ); ?></p>
									<?php endif; ?>
									<?php if ( $l['stil'] ) : ?>
										<p class="bordkaart__stil"><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> <?php echo esc_html( $l['dagen_stil'] . ' dagen geen reactie' ); ?></p>
									<?php else : ?>
										<p class="bordkaart__meta"><span><?php echo esc_html( 'Binnen ' . $l['binnen'] ); ?></span></p>
									<?php endif; ?>
								<?php elseif ( $c['klant'] ) : ?>
									<p class="bordkaart__klant"><?php echo mrw_icoon( 'wereld' ); // phpcs:ignore ?> <?php echo esc_html( $c['klant'] ); ?></p>
								<?php endif; ?>
								<?php if ( $is_l ) : ?>
								<?php elseif ( $is_p ) : ?>
									<?php $bu = $c['budget']; ?>
									<?php if ( $bu['begroot'] ) : ?>
										<div class="bordkaart__budget">
											<p class="tekst-s"><span>Budget</span> <strong class="budgettekst--<?php echo esc_attr( $bu['soort'] ); ?>"><?php echo esc_html( $bu['label'] ); ?></strong></p>
											<div class="budgetbalk budgetbalk--<?php echo esc_attr( $bu['soort'] ); ?>" role="img" aria-label="<?php echo esc_attr( (int) $bu['procent'] . '% van het budget gebruikt' ); ?>"><span style="width:<?php echo (int) min( 100, $bu['procent'] ); ?>%"></span></div>
										</div>
									<?php else : ?>
										<p class="bordkaart__meta"><span><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> <?php echo esc_html( $c['tijd'] ); ?> · geen budget</span></p>
									<?php endif; ?>
								<?php else : ?>
								<p class="bordkaart__meta">
									<?php if ( $c['deadline'] ) : ?>
										<span class="bordkaart__deadline bordkaart__deadline--<?php echo esc_attr( $c['deadline']['soort'] ); ?>"><?php echo mrw_icoon( 'kalender' ); // phpcs:ignore ?> <?php echo esc_html( $c['deadline']['tekst'] ); ?></span>
									<?php endif; ?>
									<span title="Bestanden"><?php echo mrw_icoon( 'paperclip' ); // phpcs:ignore ?> <?php echo (int) $c['bijlagen']; ?><span class="sr-only"> bestanden</span></span>
									<span title="Berichten"><?php echo mrw_icoon( 'bericht' ); // phpcs:ignore ?> <?php echo (int) $c['berichten']; ?><span class="sr-only"> berichten</span></span>
								</p>
								<?php endif; ?>
								<?php $nr = wp_json_encode( $c['nummer'] ); ?>
								<div class="bordkaart__voet" :class="{ 'bordkaart__voet--loopt': $store.timer.isOp(<?php echo esc_attr( $nr ); ?>) }">
									<span class="avatars">
										<?php foreach ( $c['toegewezen'] as $w ) : ?>
											<span class="avatar avatar--klein avatar--team" title="<?php echo esc_attr( $w['naam'] ); ?>"><?php echo esc_html( $w['initialen'] ); ?></span>
										<?php endforeach; ?>
										<?php if ( ! $c['toegewezen'] ) : ?><span class="avatar avatar--klein avatar--leeg" title="Nog niemand">–</span><?php endif; ?>
									</span>
									<?php if ( $is_l ) : ?>
										<span class="bordkaart__tijd" x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"<?php echo $c['minuten'] ? '' : ' hidden'; ?>><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> <?php echo esc_html( $c['tijd'] ); ?></span>
									<?php elseif ( $is_p ) : ?>
										<span class="bordkaart__tijd" x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"<?php echo $c['checklist']['totaal'] ? '' : ' hidden'; ?>><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?> <?php echo (int) $c['checklist']['klaar'] . '/' . (int) $c['checklist']['totaal']; ?><span class="sr-only"> checklistpunten af</span></span>
									<?php else : ?>
									<span class="bordkaart__tijd" x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> <?php echo esc_html( $c['tijd'] ); ?><span class="sr-only"> geschreven</span></span>
									<?php endif; ?>
									<span class="bordkaart__klok" x-show="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)" x-text="$store.timer.klok" x-cloak></span>
									<button type="button" class="speelknop" :class="{ 'speelknop--stop': $store.timer.isOp(<?php echo esc_attr( $nr ); ?>) }"
										@click.prevent.stop="$store.timer.wissel(<?php echo esc_attr( $nr ); ?>)"
										:aria-label="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>) ? 'Timer stoppen' : 'Timer starten op <?php echo esc_attr( $c['nummer'] ); ?>'">
										<span x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"><?php echo mrw_icoon( 'afspelen' ); // phpcs:ignore ?></span>
										<span x-show="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)" x-cloak><?php echo mrw_icoon( 'stop' ); // phpcs:ignore ?></span>
									</button>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
					<button type="button" class="kolom__toevoegen" x-data @click="$store.nieuw.<?php echo esc_attr( $nieuw ); ?>({ kolom: '<?php echo esc_attr( $k['sleutel'] ); ?>' })"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Kaart toevoegen</button>
				</section>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
</div>
