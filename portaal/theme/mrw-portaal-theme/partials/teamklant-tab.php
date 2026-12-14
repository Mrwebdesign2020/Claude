<?php
/**
 * T9 — Klantdossier: tabbladen Kaarten, Uren, Bestanden en Logboek.
 *
 * @var array $args tab, t (uit Klanten::tab), dossier
 */
defined( 'ABSPATH' ) || exit;

$tab = $args['tab'];
$t   = $args['t'] ?? array();
$d   = $args['dossier'];
?>
<div class="dossiertab">
<?php if ( 'kaarten' === $tab ) : ?>
	<?php
	$groepen = array(
		'Open'      => $t['open'] ?? array(),
		'Afgerond'  => $t['dicht'] ?? array(),
	);
	?>
	<?php if ( ! $t['open'] && ! $t['dicht'] ) : ?>
		<section class="dossiervak"><p class="secundair">Nog geen kaarten voor deze klant.</p></section>
	<?php endif; ?>
	<?php foreach ( $groepen as $naam => $rijen ) : ?>
		<?php if ( ! $rijen ) { continue; } ?>
		<section class="dossiervak" aria-labelledby="dt-<?php echo esc_attr( sanitize_title( $naam ) ); ?>">
			<div class="dossiervak__kop">
				<h3 id="dt-<?php echo esc_attr( sanitize_title( $naam ) ); ?>" class="dossiervak__titel"><?php echo esc_html( $naam ); ?></h3>
				<span class="dossiervak__getal"><?php echo count( $rijen ); ?></span>
			</div>
			<div class="tabelrol">
				<table class="dossiertabel">
					<thead><tr><th scope="col">Kaart</th><th scope="col">Soort</th><th scope="col">Status</th><th scope="col">Aangemaakt</th><th scope="col" class="getal">Tijd</th></tr></thead>
					<tbody>
						<?php foreach ( $rijen as $k ) : ?>
							<tr>
								<td>
									<span class="bordkaart__nr"><?php echo esc_html( $k['nummer'] ); ?></span>
									<?php if ( $k['url'] ) : ?><a href="<?php echo esc_url( $k['url'] ); ?>"><?php echo esc_html( $k['titel'] ); ?></a><?php else : ?><?php echo esc_html( $k['titel'] ); ?><?php endif; ?>
									<?php if ( $k['prio'] && ! $k['klaar'] ) : ?><span class="prio prio--<?php echo esc_attr( strtolower( $k['prio']['code'] ) ); ?>"><?php echo esc_html( $k['prio']['code'] ); ?></span><?php endif; ?>
								</td>
								<td><?php echo esc_html( $k['soort'] ); ?></td>
								<td><?php echo esc_html( $k['status'] ); ?></td>
								<td><?php echo esc_html( $k['gemaakt'] ); ?></td>
								<td class="getal"><?php echo esc_html( $k['tijd'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>
	<?php endforeach; ?>

<?php elseif ( 'uren' === $tab ) : ?>
	<div class="dossier__raster">
		<div class="dossier__kolom">
			<section class="dossiervak" aria-labelledby="du-maanden">
				<div class="dossiervak__kop">
					<h3 id="du-maanden" class="dossiervak__titel">Per maand</h3>
					<?php if ( $t['tegoed'] ) : ?><span class="tekst-s secundair">Contract: <?php echo esc_html( $t['tegoed'] ); ?> u per maand</span><?php endif; ?>
				</div>
				<div class="tabelrol">
					<table class="dossiertabel">
						<thead><tr><th scope="col">Maand</th><th scope="col" class="getal">Factureerbaar</th><th scope="col" class="getal">Niet</th><th scope="col" class="getal">Totaal</th><th scope="col"><span class="sr-only">Verhouding</span></th></tr></thead>
						<tbody>
							<?php foreach ( $t['maanden'] as $m ) : ?>
								<tr>
									<td><?php echo esc_html( $m['maand'] ); ?></td>
									<td class="getal"><?php echo esc_html( $m['fact'] ); ?><?php if ( $m['over'] ) : ?> <span class="urenover" title="Boven het contracttegoed">+<?php echo esc_html( $m['over'] ); ?></span><?php endif; ?></td>
									<td class="getal secundair"><?php echo esc_html( $m['niet'] ); ?></td>
									<td class="getal"><strong><?php echo esc_html( $m['totaal'] ); ?></strong></td>
									<td class="dossiertabel__balk"><span class="budgetbalk" aria-hidden="true"><span style="width:<?php echo (int) $m['breedte']; ?>%"></span></span></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p class="tekst-s secundair">Exporteren per klant kan in <a href="<?php echo esc_url( add_query_arg( 'klant', $d['id'], home_url( '/team/rapportage' ) ) ); ?>">Rapportage</a>.</p>
			</section>
		</div>
		<div class="dossier__kolom">
			<section class="dossiervak" aria-labelledby="du-kaarten">
				<div class="dossiervak__kop">
					<h3 id="du-kaarten" class="dossiervak__titel">Meeste tijd dit jaar</h3>
					<span class="dossiervak__getal"><?php echo esc_html( $t['jaar'] ); ?> u</span>
				</div>
				<?php if ( $t['kaarten'] ) : ?>
					<ul class="projtickets" role="list">
						<?php foreach ( $t['kaarten'] as $k ) : ?>
							<li><span class="bordkaart__nr"><?php echo esc_html( $k['nummer'] ); ?></span><a href="<?php echo esc_url( $k['url'] ); ?>"><?php echo esc_html( $k['titel'] ); ?></a><span></span><span class="kaarttijd__duur"><?php echo esc_html( $k['tijd'] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="secundair">Nog geen uren dit jaar.</p>
				<?php endif; ?>
			</section>
			<?php if ( $t['mensen'] ) : ?>
				<section class="dossiervak" aria-labelledby="du-mensen">
					<h3 id="du-mensen" class="dossiervak__titel">Per medewerker dit jaar</h3>
					<ul class="projtickets" role="list">
						<?php foreach ( $t['mensen'] as $m ) : ?>
							<li><span></span><span><?php echo esc_html( $m['naam'] ); ?></span><span></span><span class="kaarttijd__duur"><?php echo esc_html( $m['tijd'] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
		</div>
	</div>

<?php elseif ( 'bestanden' === $tab ) : ?>
	<section class="dossiervak" aria-labelledby="db-titel">
		<div class="dossiervak__kop">
			<h3 id="db-titel" class="dossiervak__titel">Bestanden</h3>
			<span class="dossiervak__getal"><?php echo count( $t['bestanden'] ); ?></span>
		</div>
		<?php if ( $t['bestanden'] ) : ?>
			<div class="tabelrol">
				<table class="dossiertabel">
					<thead><tr><th scope="col">Bestand</th><th scope="col">Kaart</th><th scope="col">Door</th><th scope="col">Datum</th><th scope="col" class="getal">Grootte</th></tr></thead>
					<tbody>
						<?php foreach ( $t['bestanden'] as $b ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( $b['url'] ); ?>" target="_blank" rel="noopener"><?php echo mrw_icoon( 'bestand' ); // phpcs:ignore ?> <?php echo esc_html( $b['naam'] ); ?></a><?php if ( $b['intern'] ) : ?> <span class="label-intern"><?php echo mrw_icoon( 'slot' ); // phpcs:ignore ?> intern</span><?php endif; ?></td>
								<td><a href="<?php echo esc_url( $b['kaart_url'] ); ?>" title="<?php echo esc_attr( $b['kaart_titel'] ); ?>"><?php echo esc_html( $b['kaart'] ); ?></a></td>
								<td><?php echo esc_html( $b['door'] ); ?></td>
								<td><?php echo esc_html( $b['wanneer'] ); ?></td>
								<td class="getal"><?php echo esc_html( $b['grootte'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else : ?>
			<p class="secundair">Nog geen bestanden bij deze klant.</p>
		<?php endif; ?>
	</section>

<?php elseif ( 'logboek' === $tab ) : ?>
	<section class="dossiervak" aria-labelledby="dl-titel">
		<h3 id="dl-titel" class="dossiervak__titel">Logboek</h3>
		<?php if ( $t['log'] ) : ?>
			<ol class="dossierlog" role="list">
				<?php foreach ( $t['log'] as $r ) : ?>
					<li>
						<a class="bordkaart__nr" href="<?php echo esc_url( $r['kaart_url'] ); ?>"><?php echo esc_html( $r['kaart'] ); ?></a>
						<span><strong><?php echo esc_html( $r['wie'] ); ?></strong> <?php echo esc_html( $r['wat'] ); ?></span>
						<time class="tekst-s secundair"><?php echo esc_html( $r['wanneer'] ); ?></time>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php else : ?>
			<p class="secundair">Nog niets gebeurd.</p>
		<?php endif; ?>
	</section>
<?php endif; ?>
</div>
