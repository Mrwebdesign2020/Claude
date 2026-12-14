<?php
/**
 * T2 — Supportbord (Figma 7:2): kop, filters en kolommen met kaarten. Slepen via SortableJS (mrwBord).
 *
 * @var array $args bord (uit Bord::voor), open (nummer van de geopende kaart of '')
 */
defined( 'ABSPATH' ) || exit;

$b      = $args['bord'];
$open   = $args['open'] ?? '';
$lijst  = 'lijst' === ( $args['weergave'] ?? mrw_bord_weergave() );
$filter = $b['filter'];
$chips  = array(
	'alles'    => 'Alles',
	'mijn'     => 'Mijn kaarten',
	'p12'      => 'P1 + P2',
	'deadline' => 'Deadline deze week',
);
$met_filter = static fn( string $url ) => 'alles' === $filter ? $url : add_query_arg( 'filter', $filter, $url );
?>
<div class="teambord<?php echo $lijst ? ' teambord--lijst' : ''; ?>" x-data="mrwBord('<?php echo $lijst ? 'lijst' : 'bord'; ?>')" <?php echo $open ? 'inert' : ''; ?>>
	<header class="teamkop">
		<div>
			<h1 class="kop-h1 teamkop__titel">Supportbord</h1>
			<p class="teamkop__sub"><?php echo esc_html( $b['samenvatting'] ); ?></p>
		</div>
		<?php get_template_part( 'partials/teamtimer' ); ?>
	</header>

	<div class="bordbalk">
		<nav class="chips" aria-label="Filter">
			<?php foreach ( $chips as $sleutel => $label ) : ?>
				<a class="chip" href="<?php echo esc_url( 'alles' === $sleutel ? home_url( '/team/support' ) : add_query_arg( 'filter', $sleutel, home_url( '/team/support' ) ) ); ?>"<?php echo $sleutel === $filter ? ' aria-current="true"' : ''; ?>>
					<?php echo esc_html( $label ); ?> <span class="chip__aantal"><?php echo (int) ( $b['aantallen'][ $sleutel ] ?? 0 ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<p class="bordbalk__tip" x-show="tip" x-cloak>
			<?php echo mrw_icoon( 'bliksem' ); // phpcs:ignore ?> <?php echo $lijst ? 'Tip: klik op een kolomkop om te sorteren' : 'Tip: sleep een kaart naar een andere kolom'; ?>
			<button type="button" @click="verbergTip" aria-label="Tip verbergen"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></button>
		</p>
		<nav class="segment" aria-label="Weergave">
			<a class="segment__optie" href="<?php echo esc_url( add_query_arg( 'weergave', 'bord', $met_filter( home_url( '/team/support' ) ) ) ); ?>"<?php echo $lijst ? '' : ' aria-current="true"'; ?>>Bord</a>
			<a class="segment__optie" href="<?php echo esc_url( add_query_arg( 'weergave', 'lijst', $met_filter( home_url( '/team/support' ) ) ) ); ?>"<?php echo $lijst ? ' aria-current="true"' : ''; ?>>Lijst</a>
		</nav>
	</div>

	<p class="bordmelding" role="alert" x-show="fout" x-text="fout" x-cloak></p>

	<?php if ( $lijst ) : ?>
		<?php get_template_part( 'partials/teamlijst', null, array( 'bord' => $b, 'open' => $open, 'met_filter' => $met_filter ) ); ?>
	<?php else : ?>
	<div class="kolommen" style="--n: <?php echo count( array_filter( $b['kolommen'], static fn( $c ) => ! $c['eind'] ) ); ?>">
		<?php foreach ( $b['kolommen'] as $k ) : ?>
			<?php if ( $k['eind'] ) : ?>
				<section class="kolom kolom--eind" aria-label="<?php echo esc_attr( $k['naam'] ); ?>">
					<?php echo mrw_icoon( 'check' ); // phpcs:ignore ?>
					<h2 class="kolom__naam"><?php echo esc_html( $k['naam'] ); ?></h2>
					<span class="kolom__aantal" data-aantal><?php echo (int) $k['aantal']; ?></span>
					<span class="tekst-s secundair">deze week</span>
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
							<li class="bordkaart<?php echo $c['nummer'] === $open ? ' bordkaart--open' : ''; ?><?php echo $c['prio'] && 'P1' === $c['prio']['code'] ? ' bordkaart--p1' : ''; ?>" data-nummer="<?php echo esc_attr( $c['nummer'] ); ?>">
								<div class="bordkaart__kop">
									<span class="bordkaart__nr"><?php echo esc_html( $c['nummer'] ); ?></span>
									<?php if ( $c['prio'] ) : ?>
										<span class="prio prio--<?php echo esc_attr( strtolower( $c['prio']['code'] ) ); ?>"><?php echo esc_html( $c['prio']['code'] . ' · ' . $c['prio']['label'] ); ?></span>
									<?php endif; ?>
								</div>
								<a class="bordkaart__titel" href="<?php echo esc_url( $met_filter( $c['url'] ) ); ?>"><?php echo esc_html( $c['titel'] ); ?></a>
								<?php if ( $c['klant'] ) : ?>
									<p class="bordkaart__klant"><?php echo mrw_icoon( 'wereld' ); // phpcs:ignore ?> <?php echo esc_html( $c['klant'] ); ?></p>
								<?php endif; ?>
								<p class="bordkaart__meta">
									<?php if ( $c['deadline'] ) : ?>
										<span class="bordkaart__deadline bordkaart__deadline--<?php echo esc_attr( $c['deadline']['soort'] ); ?>"><?php echo mrw_icoon( 'kalender' ); // phpcs:ignore ?> <?php echo esc_html( $c['deadline']['tekst'] ); ?></span>
									<?php endif; ?>
									<span title="Bestanden"><?php echo mrw_icoon( 'paperclip' ); // phpcs:ignore ?> <?php echo (int) $c['bijlagen']; ?><span class="sr-only"> bestanden</span></span>
									<span title="Berichten"><?php echo mrw_icoon( 'bericht' ); // phpcs:ignore ?> <?php echo (int) $c['berichten']; ?><span class="sr-only"> berichten</span></span>
								</p>
								<?php $nr = wp_json_encode( $c['nummer'] ); ?>
								<div class="bordkaart__voet" :class="{ 'bordkaart__voet--loopt': $store.timer.isOp(<?php echo esc_attr( $nr ); ?>) }">
									<span class="avatars">
										<?php foreach ( $c['toegewezen'] as $w ) : ?>
											<span class="avatar avatar--klein avatar--team" title="<?php echo esc_attr( $w['naam'] ); ?>"><?php echo esc_html( $w['initialen'] ); ?></span>
										<?php endforeach; ?>
										<?php if ( ! $c['toegewezen'] ) : ?><span class="avatar avatar--klein avatar--leeg" title="Nog niemand">–</span><?php endif; ?>
									</span>
									<span class="bordkaart__tijd" x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> <?php echo esc_html( $c['tijd'] ); ?><span class="sr-only"> geschreven</span></span>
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
					<button type="button" class="kolom__toevoegen" x-data @click="$store.nieuw.ticket({ kolom: '<?php echo esc_attr( $k['sleutel'] ); ?>' })"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Kaart toevoegen</button>
				</section>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
</div>
