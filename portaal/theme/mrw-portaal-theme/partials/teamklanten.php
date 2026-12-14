<?php
/**
 * T16 — Klanten (Figma 23:3857): zoeken, filteren en per klant contract, open kaarten, uren en laatste contact.
 *
 * @var array $args lijst (uit Klanten::lijst)
 */
defined( 'ABSPATH' ) || exit;

$l     = $args['lijst'];
$chips = array(
	'actief'   => 'Actief',
	'contract' => 'Met contract',
	'inactief' => 'Inactief',
);
?>
<header class="teamkop">
	<div>
		<h1 class="kop-h1 teamkop__titel">Klanten</h1>
		<p class="teamkop__sub"><?php echo esc_html( $l['sub'] ); ?></p>
	</div>
	<?php get_template_part( 'partials/teamtimer' ); ?>
</header>

<?php $zoekbaar = array_map( static fn( $k ) => mb_strtolower( $k['naam'] . ' ' . $k['domein'] . ' ' . $k['contact'] . ' ' . $k['email'] ), $l['klanten'] ); ?>
<div class="klanten" x-data="{ zoek: '', items: <?php echo esc_attr( wp_json_encode( $zoekbaar ) ); ?>, past(z) { return !this.zoek || z.includes(this.zoek.toLowerCase()); } }">
	<div class="bordbalk klanten__balk">
		<label class="zoekveld">
			<?php echo mrw_icoon( 'zoek' ); // phpcs:ignore ?>
			<span class="sr-only">Zoeken</span>
			<input type="search" x-model.trim="zoek" placeholder="Zoek op naam, domein of contactpersoon…" autocomplete="off">
		</label>
		<nav class="chips" aria-label="Filter">
			<?php foreach ( $chips as $sleutel => $label ) : ?>
				<a class="chip" href="<?php echo esc_url( 'actief' === $sleutel ? home_url( '/team/klanten' ) : add_query_arg( 'filter', $sleutel, home_url( '/team/klanten' ) ) ); ?>"<?php echo $sleutel === $l['filter'] ? ' aria-current="true"' : ''; ?>>
					<?php echo esc_html( $label ); ?> <span class="chip__aantal"><?php echo (int) $l['aantallen'][ $sleutel ]; ?></span>
				</a>
			<?php endforeach; ?>
			<a class="chip" href="<?php echo esc_url( home_url( '/team/leads' ) ); ?>">Leads <span class="chip__aantal"><?php echo (int) \MrwPortaal\Services\Leads::open_aantal(); ?></span></a>
		</nav>
		<button type="button" class="knop knop--primair klanten__toevoegen" @click="$store.nieuw.klant()"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Klant toevoegen</button>
	</div>

	<div class="lijst">
		<?php if ( ! $l['klanten'] ) : ?>
			<p class="lijst__leeg"><?php echo 'actief' === $l['filter'] ? 'Nog geen klanten. Voeg je eerste klant toe.' : 'Geen klanten met dit filter.'; ?></p>
		<?php else : ?>
		<table class="lijst__tabel klanten__tabel">
			<thead>
				<tr>
					<th scope="col"><span class="lijst__kop">Klant</span></th>
					<th scope="col"><span class="lijst__kop">Website</span></th>
					<th scope="col"><span class="lijst__kop">Contract</span></th>
					<th scope="col"><span class="lijst__kop">Open kaarten</span></th>
					<th scope="col" class="lijst__getal"><span class="lijst__kop">Uren deze mnd</span></th>
					<th scope="col"><span class="lijst__kop">Laatste contact</span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $l['klanten'] as $i => $k ) : ?>
					<tr class="lijstrij" x-show="past(items[<?php echo (int) $i; ?>])"
						@click="if (!$event.target.closest('a')) window.location.href = '<?php echo esc_url( $k['url'] ); ?>'">
						<td>
							<span class="klantcel">
								<span class="avatar avatar--klant" aria-hidden="true"><?php echo esc_html( $k['initialen'] ); ?></span>
								<span class="lijst__titel">
									<a href="<?php echo esc_url( $k['url'] ); ?>"><?php echo esc_html( $k['naam'] ); ?></a>
									<?php if ( $k['contact'] ) : ?><span><?php echo esc_html( $k['contact'] ); ?></span><?php endif; ?>
								</span>
							</span>
						</td>
						<td class="klanten__domein">
							<?php if ( $k['domein'] ) : ?><span class="klanten__web"><?php echo mrw_icoon( 'wereld' ); // phpcs:ignore ?> <?php echo esc_html( $k['domein'] ); ?></span><?php else : ?><span class="secundair">–</span><?php endif; ?>
						</td>
						<td><?php echo $k['contract'] ? '<span class="label">' . esc_html( $k['contract'] ) . '</span>' : '<span class="secundair">–</span>'; ?></td>
						<td class="<?php echo $k['p1'] ? 'klanten__p1' : ''; ?>">
							<?php
							if ( ! $k['open'] ) {
								echo '<span class="secundair">–</span>';
							} else {
								echo esc_html( $k['open'] . ( $k['p1'] ? ' · ' . $k['p1'] . ' P1' : '' ) );
							}
							?>
						</td>
						<td class="lijst__getal lijst__tijd<?php echo $k['over'] ? ' klanten__over' : ''; ?>"><?php echo $k['minuten'] || $k['tegoed'] ? esc_html( $k['uren'] ) : '–'; ?></td>
						<td class="secundair"><?php echo esc_html( $k['laatst'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				<tr class="klanten__geen" x-show="!items.some((z) => past(z))" x-cloak><td colspan="6" class="secundair">Geen klant gevonden voor deze zoekterm.</td></tr>
			</tbody>
		</table>
		<?php endif; ?>
	</div>
</div>
