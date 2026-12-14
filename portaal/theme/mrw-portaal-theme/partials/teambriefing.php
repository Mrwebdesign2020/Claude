<?php
/**
 * T1 — Ochtendbriefing (Figma 12:1703): dagplan met AI-voorstellen links, projecten/leads/wacht op klant/uren rechts.
 *
 * @var array $args b (uit Briefing::scherm)
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Bord;

$b       = $args['b'];
$uur     = static fn( int $min ) => str_replace( '.', ',', rtrim( rtrim( number_format( $min / 60, 1, '.', '' ), '0' ), '.' ) );
$schat   = static fn( int $min ) => $min >= 60 ? '± ' . $uur( $min ) . ' u' : '± ' . $min . ' min';
$eerste  = $b['plan'][0] ?? null;
$config  = array(
	'prio'    => (object) array_column( $b['plan'], 'prio', 'nummer' ),
	'magPrio' => $b['mag_prio'],
);
$kleur   = static fn( ?string $p ) => $p ? strtolower( $p ) : 'geen';
?>
<div class="briefing" x-data="mrwBriefing(<?php echo esc_attr( wp_json_encode( $config ) ); ?>)">
	<header class="briefingkop">
		<div class="briefingkop__tekst">
			<p class="briefingkop__meta"><?php echo mrw_icoon( 'zon' ); // phpcs:ignore ?> Briefing · <?php echo esc_html( $b['dag'] ); ?><?php echo $b['briefing'] ? ' · opgesteld om ' . esc_html( $b['briefing']['opgesteld'] ) : ''; ?></p>
			<h1 class="briefingkop__titel"><?php echo esc_html( $b['groet'] . ', ' . $b['naam'] ); ?></h1>
			<?php if ( $b['minuten'] ) : ?>
				<p class="briefingkop__sub"><?php echo esc_html( $uur( $b['minuten'] ) ); ?> uur ingepland voor vandaag</p>
			<?php elseif ( ! $b['briefing'] ) : ?>
				<p class="briefingkop__sub">De briefing van vandaag is nog niet klaar</p>
			<?php endif; ?>
			<ul class="briefingkop__chips" role="list">
				<li><strong><?php echo (int) $b['tellers']['P1']; ?></strong> × P1 vandaag eerst</li>
				<li><strong><?php echo (int) $b['tellers']['P2']; ?></strong> × P2 vandaag</li>
				<li><strong><?php echo (int) $b['tellers']['nieuw']; ?></strong> nieuwe <?php echo 1 === $b['tellers']['nieuw'] ? 'ticket' : 'tickets'; ?> sinds gisteren</li>
				<?php if ( $b['tellers']['vannacht'] ) : ?>
					<li class="briefingkop__chip--let"><strong><?php echo (int) $b['tellers']['vannacht']; ?></strong> timer liep door 's nachts</li>
				<?php endif; ?>
			</ul>
		</div>
		<div class="briefingkop__acties">
			<?php get_template_part( 'partials/teamtimer' ); ?>
			<?php if ( $eerste && $eerste['timer'] ) : ?>
				<button type="button" class="knop knop--primair" @click="$store.timer.start(<?php echo esc_attr( wp_json_encode( $eerste['nummer'] ) ); ?>)"><?php echo mrw_icoon( 'afspelen' ); // phpcs:ignore ?> Start met #1</button>
			<?php endif; ?>
		</div>
	</header>

	<div class="briefing__raster">
		<section class="briefing__plan" aria-labelledby="plan-kop">
			<div class="briefing__plankop">
				<h2 class="kop-h2" id="plan-kop">Vandaag in deze volgorde</h2>
				<?php if ( count( $b['plan'] ) > 1 ) : ?><p class="secundair tekst-s">Sleep om de volgorde te wijzigen</p><?php endif; ?>
			</div>

			<?php if ( ! $b['briefing'] ) : ?>
				<div class="briefingmelding<?php echo $b['te_laat'] ? ' briefingmelding--let' : ''; ?>" role="status">
					<p><strong>De briefing van vandaag is nog niet klaar.</strong>
					<?php if ( $b['laatste'] ) : ?>
						De laatste run was <?php echo esc_html( $b['laatste']['label'] ); ?>.
					<?php else : ?>
						Er is nog nooit een briefing opgesteld.
					<?php endif; ?>
					<?php if ( $b['te_laat'] ) : ?>
						Controleer de geplande taak<?php echo current_user_can( 'mrw_beheer' ) ? ' en de <a href="' . esc_url( home_url( '/team/instellingen/koppelingen' ) ) . '">koppeling</a>' : ''; ?>.
					<?php endif; ?>
					</p>
					<?php if ( $b['plan'] ) : ?><p class="secundair">Hieronder staan de kaarten met een voorstel P1 of P2.</p><?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! $b['plan'] ) : ?>
				<div class="mijnleeg"><p>Geen kaarten met P1 of P2. Kijk op het <a href="<?php echo esc_url( home_url( '/team/support' ) ); ?>">supportbord</a> wat er ligt.</p></div>
			<?php endif; ?>

			<ol class="dagplan" role="list" x-ref="plan">
				<?php foreach ( $b['plan'] as $i => $p ) : ?>
					<?php
					$nr    = wp_json_encode( $p['nummer'] );
					$prio  = $p['prio'];
					$label = $p['klant'] ? $p['nummer'] . ' · ' . $p['klant'] : $p['nummer'];
					?>
					<li class="plankaart plankaart--<?php echo esc_attr( $kleur( $p['voorstel'] ?: $prio ) ); ?>" data-nummer="<?php echo esc_attr( $p['nummer'] ); ?>" :class="{ 'plankaart--loopt': $store.timer.isOp(<?php echo esc_attr( $nr ); ?>) }">
						<span class="plankaart__nr" aria-hidden="true" title="Sleep om te verplaatsen"><?php echo (int) $i + 1; ?></span>
						<div class="plankaart__body">
							<p class="plankaart__meta">
								<span class="prio prio--<?php echo esc_attr( $kleur( $prio ) ); ?>" :class="'prio--' + (prio[<?php echo esc_attr( $nr ); ?>] || 'geen').toLowerCase()">
									<span x-text="label(prio[<?php echo esc_attr( $nr ); ?>])"><?php echo esc_html( $prio ? $prio . ' · ' . Bord::PRIO[ $prio ] : 'Geen prioriteit' ); ?></span>
								</span>
								<span class="secundair"><?php echo esc_html( $label ); ?></span>
								<?php if ( $p['wacht'] ) : ?><span class="plankaart__wacht"><?php echo esc_html( $p['kolomnaam'] ); ?></span><?php endif; ?>
								<?php if ( $p['minuten'] ) : ?><span class="plankaart__schat"><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> <?php echo esc_html( $schat( $p['minuten'] ) ); ?></span><?php endif; ?>
							</p>
							<h3 class="plankaart__titel"><a href="<?php echo esc_url( $p['link'] ); ?>"><?php echo esc_html( $p['titel'] ); ?></a></h3>
							<?php if ( $p['waarom'] || $p['toelichting'] ) : ?>
								<p class="plankaart__waarom"><?php echo esc_html( $p['waarom'] ?: $p['toelichting'] ); ?></p>
							<?php endif; ?>
							<?php if ( $p['aanpak'] ) : ?>
								<div class="plankaart__aanpak"><strong>Aanpak</strong>
									<?php if ( 1 === count( $p['aanpak'] ) ) : ?>
										<span><?php echo esc_html( $p['aanpak'][0] ); ?></span>
									<?php else : ?>
										<ol class="plankaart__stappen"><?php foreach ( $p['aanpak'] as $a ) : ?><li><?php echo esc_html( $a ); ?></li><?php endforeach; ?></ol>
									<?php endif; ?>
								</div>
							<?php endif; ?>
							<?php if ( $p['voorstel'] && $p['voorstel'] !== $prio && $b['mag_prio'] ) : ?>
								<p class="plankaart__voorstel" x-show="prio[<?php echo esc_attr( $nr ); ?>] !== <?php echo esc_attr( wp_json_encode( $p['voorstel'] ) ); ?>">
									<span>AI stelt <strong><?php echo esc_html( $p['voorstel'] . ' · ' . Bord::PRIO[ $p['voorstel'] ] ); ?></strong> voor<?php echo $prio ? ' (nu ' . esc_html( $prio ) . ')' : ''; ?>.</span>
									<button type="button" class="knop knop--spook" :disabled="bezig" @click="neemOver(<?php echo esc_attr( $nr ); ?>, <?php echo esc_attr( wp_json_encode( $p['voorstel'] ) ); ?>)">Prioriteit overnemen</button>
								</p>
							<?php endif; ?>
							<div class="plankaart__acties">
								<?php if ( $p['timer'] ) : ?>
									<button type="button" class="knop knop--secundair" @click="$store.timer.wissel(<?php echo esc_attr( $nr ); ?>)">
										<span x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"><?php echo mrw_icoon( 'afspelen' ); // phpcs:ignore ?> Start timer</span>
										<span x-show="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)" x-cloak><?php echo mrw_icoon( 'stop' ); // phpcs:ignore ?> Stop timer</span>
									</button>
								<?php endif; ?>
								<a class="knop knop--spook" href="<?php echo esc_url( $p['link'] ); ?>">Open kaart <?php echo mrw_icoon( 'chevron' ); // phpcs:ignore ?></a>
							</div>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="veldfout" role="alert" x-show="fout" x-text="fout" x-cloak></p>

			<?php if ( $b['briefing'] ) : ?>
				<details class="briefingtekst">
					<summary>Volledige briefing lezen</summary>
					<div class="briefingtekst__inhoud"><?php echo $b['briefing']['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- Briefing::html escapet alles. ?></div>
				</details>
			<?php endif; ?>
		</section>

		<aside class="briefing__zij" aria-label="Overzicht">
			<?php if ( $b['minuten'] ) : ?>
				<section class="zijblok zijblok--donker">
					<p class="zijblok__regel"><span>Ingepland vandaag</span><strong class="timer"><?php echo esc_html( $uur( $b['minuten'] ) ); ?> / 8 u</strong></p>
					<div class="planbalk" aria-hidden="true">
						<?php foreach ( $b['plan'] as $p ) : ?>
							<?php if ( $p['minuten'] ) : ?><span class="planbalk__deel planbalk__deel--<?php echo esc_attr( $kleur( $p['voorstel'] ?: $p['prio'] ) ); ?>" style="flex-grow:<?php echo (int) $p['minuten']; ?>" title="<?php echo esc_attr( $p['nummer'] . ' · ' . $schat( $p['minuten'] ) ); ?>"></span><?php endif; ?>
						<?php endforeach; ?>
						<?php if ( $b['minuten'] < 480 ) : ?><span class="planbalk__deel planbalk__deel--vrij" style="flex-grow:<?php echo (int) ( 480 - $b['minuten'] ); ?>"></span><?php endif; ?>
					</div>
				</section>
			<?php endif; ?>

			<section class="zijblok">
				<h2 class="zijblok__kop"><?php echo mrw_icoon( 'map' ); // phpcs:ignore ?> Projecten</h2>
				<?php if ( $b['projecten'] ) : ?>
					<ul class="zijlijst" role="list">
						<?php foreach ( $b['projecten'] as $p ) : ?>
							<li><a href="<?php echo esc_url( home_url( '/team/projecten/' . $p['nummer'] ) ); ?>"><?php echo esc_html( $p['tekst'] ); ?></a><span class="<?php echo $p['ernst'] ? 'zijlijst__let' : 'secundair'; ?>"><?php echo esc_html( $p['signaal'] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="secundair tekst-s">Geen projecten die aandacht vragen.</p>
				<?php endif; ?>
			</section>

			<section class="zijblok">
				<h2 class="zijblok__kop"><?php echo mrw_icoon( 'doel' ); // phpcs:ignore ?> Leads</h2>
				<ul class="zijlijst" role="list">
					<li><span><?php echo (int) $b['leads']['nieuw']; ?> <?php echo 1 === $b['leads']['nieuw'] ? 'nieuwe lead' : 'nieuwe leads'; ?> sinds gisteren<?php echo ! empty( $b['leads']['scans'] ) ? esc_html( ' (' . (int) $b['leads']['scans'] . ' via de scan)' ) : ''; ?></span><a class="secundair" href="<?php echo esc_url( home_url( '/team/leads?filter=nieuw' ) ); ?>">bekijk</a></li>
					<?php if ( ! empty( $b['leads']['offertes'] ) ) : ?>
						<li><span><?php echo (int) $b['leads']['offertes']; ?> <?php echo 1 === $b['leads']['offertes'] ? 'offerte wacht' : 'offertes wachten'; ?> op reactie</span><a class="secundair" href="<?php echo esc_url( home_url( '/team/leads' ) ); ?>">bekijk</a></li>
					<?php endif; ?>
					<?php foreach ( $b['leads']['stil'] as $l ) : ?>
						<li><a href="<?php echo esc_url( home_url( '/team/leads/' . $l['nummer'] ) ); ?>"><?php echo esc_html( $l['tekst'] ); ?></a><span class="zijlijst__let">bel vandaag</span></li>
					<?php endforeach; ?>
				</ul>
			</section>

			<section class="zijblok">
				<h2 class="zijblok__kop"><?php echo mrw_icoon( 'bericht' ); // phpcs:ignore ?> Wacht op klant</h2>
				<?php if ( $b['wacht'] ) : ?>
					<ul class="zijlijst" role="list">
						<?php foreach ( $b['wacht'] as $w ) : ?>
							<li><a href="<?php echo esc_url( home_url( '/team/support/' . $w['nummer'] ) ); ?>"><?php echo esc_html( $w['tekst'] ); ?></a><span class="secundair"><?php echo $w['sluiten'] ? 'sluiten?' : 'herinner'; ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="secundair tekst-s">Niets dat langer dan een week op een klant wacht.</p>
				<?php endif; ?>
			</section>

			<section class="zijblok">
				<h2 class="zijblok__kop"><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> Uren gisteren</h2>
				<ul class="zijlijst" role="list">
					<?php foreach ( $b['uren'] as $u ) : ?>
						<li><span><?php echo esc_html( $u['wie'] ); ?></span><span class="timer"><?php echo esc_html( $u['uren'] ); ?></span></li>
					<?php endforeach; ?>
					<?php foreach ( $b['timers'] as $t ) : ?>
						<li><span><?php echo esc_html( $t['wie'] . ' — timer liep door op ' . $t['kaart'] ); ?></span><a class="zijlijst__let" href="<?php echo esc_url( home_url( '/team/uren' ) ); ?>">corrigeer</a></li>
					<?php endforeach; ?>
					<?php if ( ! $b['uren'] && ! $b['timers'] ) : ?>
						<li><span class="secundair">Gisteren geen uren geschreven.</span></li>
					<?php endif; ?>
				</ul>
			</section>
		</aside>
	</div>
</div>
