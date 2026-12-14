<?php
/**
 * T6 Mijn werk (Figma 13:1846) en T12 op mobiel (Figma 20:3641): alle open kaarten die aan jou hangen, in groepen.
 * Op mobiel staat de lopende timer groot bovenaan.
 *
 * @var array $args werk (uit MijnWerk::voor)
 */
defined( 'ABSPATH' ) || exit;

$w = $args['werk'];
?>
<div class="mijnwerk">
	<header class="teamkop">
		<div>
			<h1 class="kop-h1 teamkop__titel">Mijn werk</h1>
			<p class="teamkop__sub"><?php echo esc_html( $w['sub'] ); ?></p>
		</div>
		<?php get_template_part( 'partials/teamtimer' ); ?>
	</header>

	<section class="mijnhero" x-data aria-label="Timer">
		<template x-if="$store.timer.actief">
			<div>
				<p class="mijnhero__label"><span class="toptimer__stip" aria-hidden="true"></span> Timer loopt · <span x-text="$store.timer.actief.nummer + ' · ' + $store.timer.actief.klant"></span></p>
				<a class="mijnhero__titel" :href="$store.timer.actief.url" x-text="$store.timer.actief.titel"></a>
				<p class="mijnhero__klok" role="timer" x-text="$store.timer.klok"></p>
				<button type="button" class="knop knop--primair mijnhero__stop" @click="$store.timer.vraagStop()"><?php echo mrw_icoon( 'stop' ); // phpcs:ignore ?> Stop &amp; beschrijf</button>
			</div>
		</template>
		<template x-if="!$store.timer.actief">
			<div>
				<p class="mijnhero__label">Geen timer actief</p>
				<p class="mijnhero__uitleg">Start een timer met de knop naast een kaart.</p>
			</div>
		</template>
	</section>

	<div class="bordbalk">
		<nav class="segment" aria-label="Sorteren">
			<?php foreach ( \MrwPortaal\Services\MijnWerk::SORTERINGEN as $sleutel => $label ) : ?>
				<a class="segment__optie" href="<?php echo esc_url( 'prioriteit' === $sleutel ? home_url( '/team/mijn-werk' ) : add_query_arg( 'sortering', $sleutel, home_url( '/team/mijn-werk' ) ) ); ?>"<?php echo $sleutel === $w['sortering'] ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<p class="bordbalk__tip">Tip: alles wat aan jou hangt, op één plek</p>
	</div>

	<?php if ( ! $w['groepen'] ) : ?>
		<div class="mijnleeg">
			<p>Niets aan jou toegewezen. Kijk op het <a href="<?php echo esc_url( home_url( '/team/support' ) ); ?>">supportbord</a>.</p>
		</div>
	<?php endif; ?>

	<?php foreach ( $w['groepen'] as $g ) : ?>
		<section class="mijngroep mijngroep--<?php echo esc_attr( $g['sleutel'] ); ?>" aria-labelledby="<?php echo esc_attr( 'groep-' . $g['sleutel'] ); ?>">
			<h2 class="mijngroep__kop" id="<?php echo esc_attr( 'groep-' . $g['sleutel'] ); ?>"><?php echo esc_html( $g['naam'] ); ?> <span class="kolom__aantal"><?php echo count( $g['kaarten'] ); ?></span></h2>
			<ul class="mijngroep__lijst" role="list">
				<?php foreach ( $g['kaarten'] as $c ) : ?>
					<?php $nr = wp_json_encode( $c['nummer'] ); ?>
					<li class="mijnrij" :class="{ 'mijnrij--loopt': $store.timer.isOp(<?php echo esc_attr( $nr ); ?>) }">
						<span class="mijnrij__prio">
							<?php if ( $c['prio'] ) : ?>
								<span class="prio prio--<?php echo esc_attr( strtolower( $c['prio']['code'] ) ); ?>"><?php echo esc_html( $c['prio']['code'] . ' · ' . $c['prio']['label'] ); ?></span>
							<?php else : ?>
								<span class="prio prio--geen">Geen prio</span>
							<?php endif; ?>
							<span class="mijnrij__nr"><?php echo esc_html( $c['nummer'] ); ?></span>
						</span>
						<span class="mijnrij__wat">
							<?php if ( $c['url'] ) : ?>
								<a class="mijnrij__titel" href="<?php echo esc_url( $c['url'] ); ?>"><?php echo esc_html( $c['titel'] ); ?></a>
							<?php else : ?>
								<span class="mijnrij__titel"><?php echo esc_html( $c['titel'] ); ?></span>
							<?php endif; ?>
							<span class="mijnrij__sub">
								<span class="mijnrij__subnr"><?php echo esc_html( $c['nummer'] ); ?> · </span><?php echo esc_html( $c['klant'] ?: 'Mr. Webdesign' ); ?><?php echo $c['begroot'] ? '<span class="mijnrij__begroot"> · ' . esc_html( $c['begroot'] ) . '</span>' : ''; ?>
							</span>
						</span>
						<span class="mijnrij__type"><?php echo mrw_icoon( $c['type']['icoon'] ); // phpcs:ignore ?> <?php echo esc_html( $c['type']['naam'] ); ?></span>
						<span class="statuspil statuspil--<?php echo esc_attr( $c['status']['sleutel'] ); ?> mijnrij__status"><span class="kolom__stip" aria-hidden="true"></span><?php echo esc_html( $c['status']['naam'] ); ?></span>
						<span class="mijnrij__deadline<?php echo $c['deadline'] && 'later' !== $c['deadline']['soort'] ? ' lijst__deadline--dringend' : ''; ?>"><?php echo esc_html( $c['deadline']['tekst'] ?? '–' ); ?></span>
						<span class="mijnrij__tijd">
							<span x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"><?php echo esc_html( $c['tijd'] ); ?></span>
							<span class="lijst__klok" x-show="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)" x-text="$store.timer.klok" x-cloak></span>
						</span>
						<button type="button" class="speelknop mijnrij__knop" :class="{ 'speelknop--stop': $store.timer.isOp(<?php echo esc_attr( $nr ); ?>) }"
							@click="$store.timer.wissel(<?php echo esc_attr( $nr ); ?>)"
							:aria-label="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>) ? 'Timer stoppen' : 'Timer starten op <?php echo esc_attr( $c['nummer'] ); ?>'">
							<span x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"><?php echo mrw_icoon( 'afspelen' ); // phpcs:ignore ?></span>
							<span x-show="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)" x-cloak><?php echo mrw_icoon( 'stop' ); // phpcs:ignore ?></span>
						</button>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endforeach; ?>
</div>
