<?php
/**
 * T13 — Lijstweergave van het supportbord (Figma 23:3371): dezelfde open kaarten als tabel, sorteren op de kolomkop.
 *
 * @var array $args bord (uit Bord::voor), open (nummer), met_filter (callable)
 */
defined( 'ABSPATH' ) || exit;

$b          = $args['bord'];
$open       = $args['open'] ?? '';
$met_filter = $args['met_filter'];
$volgorde   = array_flip( array_column( $b['kolommen'], 'sleutel' ) );
$koppen     = array(
	'prio'     => array( 'Prio', '' ),
	'nr'       => array( 'Nr', '' ),
	'titel'    => array( 'Titel · klant', '' ),
	'status'   => array( 'Status', '' ),
	'wie'      => array( 'Wie', '' ),
	'deadline' => array( 'Deadline', '' ),
	'tijd'     => array( 'Tijd', 'lijst__getal' ),
	'laatst'   => array( 'Laatste activiteit', '' ),
);
?>
<div class="lijst" x-data="mrwLijst">
	<?php if ( ! $b['lijst'] ) : ?>
		<p class="lijst__leeg">Geen open kaarten<?php echo 'alles' === $b['filter'] ? '' : ' met dit filter'; ?>.</p>
	<?php else : ?>
	<table class="lijst__tabel">
		<thead>
			<tr>
				<?php foreach ( $koppen as $sleutel => $kop ) : ?>
					<th scope="col" class="<?php echo esc_attr( $kop[1] ); ?>" :aria-sort="sleutel === '<?php echo esc_attr( $sleutel ); ?>' ? (op ? 'ascending' : 'descending') : 'none'">
						<button type="button" class="lijst__kop" @click="sorteer('<?php echo esc_attr( $sleutel ); ?>')">
							<?php echo esc_html( $kop[0] ); ?>
							<span class="lijst__pijl" x-show="sleutel === '<?php echo esc_attr( $sleutel ); ?>'" :class="{ 'lijst__pijl--op': !op }" aria-hidden="true"><?php echo mrw_icoon( 'pijl-omlaag' ); // phpcs:ignore ?></span>
						</button>
					</th>
				<?php endforeach; ?>
				<th scope="col"><span class="sr-only">Timer</span></th>
			</tr>
		</thead>
		<tbody x-ref="rijen">
			<?php foreach ( $b['lijst'] as $c ) : ?>
				<?php
				$nr  = wp_json_encode( $c['nummer'] );
				$wie = $c['toegewezen'] ? $c['toegewezen'][0]['naam'] : '';
				?>
				<tr class="lijstrij<?php echo $c['nummer'] === $open ? ' lijstrij--open' : ''; ?>"
					:class="{ 'lijstrij--loopt': $store.timer.isOp(<?php echo esc_attr( $nr ); ?>) }"
					data-nummer="<?php echo esc_attr( $c['nummer'] ); ?>"
					data-prio="<?php echo (int) $c['prio_rang']; ?>"
					data-nr="<?php echo (int) preg_replace( '/\D/', '', $c['nummer'] ); ?>"
					data-titel="<?php echo esc_attr( $c['titel'] ); ?>"
					data-status="<?php echo (int) ( $volgorde[ $c['status']['sleutel'] ?? '' ] ?? 99 ); ?>"
					data-wie="<?php echo esc_attr( $wie ); ?>"
					data-deadline="<?php echo esc_attr( $c['deadline_datum'] ); ?>"
					data-tijd="<?php echo (int) $c['minuten']; ?>"
					data-laatst="<?php echo $c['laatst'] ? (int) -strtotime( $c['laatst']['op'] . ' UTC' ) : ''; ?>"
					@click="open($event, '<?php echo esc_url( $met_filter( $c['url'] ) ); ?>')">
					<td>
						<?php if ( $c['prio'] ) : ?>
							<span class="prio prio--<?php echo esc_attr( strtolower( $c['prio']['code'] ) ); ?>"><?php echo esc_html( $c['prio']['code'] . ' · ' . $c['prio']['label'] ); ?></span>
						<?php else : ?>
							<span class="secundair">–</span>
						<?php endif; ?>
					</td>
					<td class="lijst__nr"><?php echo esc_html( $c['nummer'] ); ?></td>
					<td class="lijst__titel">
						<a href="<?php echo esc_url( $met_filter( $c['url'] ) ); ?>"><?php echo esc_html( $c['titel'] ); ?></a>
						<?php if ( $c['klant'] ) : ?><span><?php echo esc_html( $c['klant'] ); ?></span><?php endif; ?>
					</td>
					<td>
						<?php if ( $c['status'] ) : ?>
							<span class="statuspil statuspil--<?php echo esc_attr( $c['status']['sleutel'] ); ?>"><span class="kolom__stip" aria-hidden="true"></span><?php echo esc_html( $c['status']['naam'] ); ?></span>
						<?php endif; ?>
					</td>
					<td>
						<span class="avatars">
							<?php foreach ( $c['toegewezen'] as $w ) : ?>
								<span class="avatar avatar--klein avatar--team" title="<?php echo esc_attr( $w['naam'] ); ?>"><?php echo esc_html( $w['initialen'] ); ?></span>
							<?php endforeach; ?>
							<?php if ( ! $c['toegewezen'] ) : ?><span class="avatar avatar--klein avatar--leeg" title="Nog niemand">–</span><?php endif; ?>
						</span>
					</td>
					<td class="lijst__deadline<?php echo $c['deadline'] && 'later' !== $c['deadline']['soort'] ? ' lijst__deadline--dringend' : ''; ?>"><?php echo esc_html( $c['deadline']['tekst'] ?? '–' ); ?></td>
					<td class="lijst__getal lijst__tijd">
						<span x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"><?php echo esc_html( $c['tijd'] ); ?></span>
						<span class="lijst__klok" x-show="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)" x-text="$store.timer.klok" x-cloak></span>
					</td>
					<td class="lijst__laatst"><?php echo $c['laatst'] ? esc_html( $c['laatst']['wie'] . ' · ' . $c['laatst']['wanneer'] ) : '–'; ?></td>
					<td class="lijst__knop">
						<button type="button" class="speelknop" :class="{ 'speelknop--stop': $store.timer.isOp(<?php echo esc_attr( $nr ); ?>) }"
							@click.stop="$store.timer.wissel(<?php echo esc_attr( $nr ); ?>)"
							:aria-label="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>) ? 'Timer stoppen' : 'Timer starten op <?php echo esc_attr( $c['nummer'] ); ?>'">
							<span x-show="!$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)"><?php echo mrw_icoon( 'afspelen' ); // phpcs:ignore ?></span>
							<span x-show="$store.timer.isOp(<?php echo esc_attr( $nr ); ?>)" x-cloak><?php echo mrw_icoon( 'stop' ); // phpcs:ignore ?></span>
						</button>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
