<?php
/**
 * T8 — Rapportage (Figma 14:2123): filters, vier totalen, uren per klant / project / medewerker en contracten.
 *
 * @var array $args rapport (uit Rapportage::voor), keuzes (uit Rapportage::keuzes)
 */
defined( 'ABSPATH' ) || exit;

$r      = $args['rapport'];
$keuzes = $args['keuzes'];
$f      = $r['filters'];
$w      = $f['weergave'];
$basis  = array_filter( array( 'periode' => $f['periode'], 'medewerker' => $f['medewerker'] ?: null, 'klant' => $f['klant'] ?: null, 'weergave' => 'klant' === $w ? null : $w ) );
$csv    = add_query_arg( $basis + array( 'export' => 'csv' ), home_url( '/team/rapportage' ) );
$titels = array( 'klant' => 'Uren per klant', 'project' => 'Uren per project', 'medewerker' => 'Uren per medewerker' );
$kaart  = array(
	'totaal'   => 'Totaal ' . $r['maand'],
	'fact'     => 'Factureerbaar',
	'contract' => 'Contracturen',
	'buiten'   => 'Buiten contract',
);
?>
<header class="teamkop">
	<div>
		<h1 class="kop-h1 teamkop__titel">Rapportage</h1>
		<p class="teamkop__sub">Uren en contracten</p>
	</div>
	<?php get_template_part( 'partials/teamtimer' ); ?>
</header>

<div class="rapport">
	<form class="rapport__balk" method="get" action="<?php echo esc_url( home_url( '/team/rapportage' ) ); ?>" x-data @change="$el.requestSubmit()">
		<label class="filterkeuze"><span>Periode</span>
			<select name="periode">
				<?php foreach ( $keuzes['maanden'] as $m ) : ?>
					<option value="<?php echo esc_attr( $m['waarde'] ); ?>" <?php selected( $m['waarde'], $f['periode'] ); ?>><?php echo esc_html( $m['naam'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="filterkeuze"><span>Medewerker</span>
			<select name="medewerker">
				<option value="0">Iedereen</option>
				<?php foreach ( $keuzes['medewerkers'] as $m ) : ?>
					<option value="<?php echo (int) $m['id']; ?>" <?php selected( $m['id'], $f['medewerker'] ); ?>><?php echo esc_html( $m['naam'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="filterkeuze"><span>Klant</span>
			<select name="klant">
				<option value="0">Alle klanten</option>
				<?php foreach ( $keuzes['klanten'] as $k ) : ?>
					<option value="<?php echo (int) $k['id']; ?>" <?php selected( $k['id'], $f['klant'] ); ?>><?php echo esc_html( $k['naam'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<input type="hidden" name="weergave" value="<?php echo esc_attr( $w ); ?>">
		<noscript><button type="submit" class="knop knop--secundair">Toon</button></noscript>
		<a class="knop knop--secundair rapport__csv" href="<?php echo esc_url( $csv ); ?>"><?php echo mrw_icoon( 'download' ); // phpcs:ignore ?> Exporteer CSV</a>
	</form>

	<nav class="segment rapport__weergave" aria-label="Weergave">
		<?php foreach ( \MrwPortaal\Services\Rapportage::WEERGAVEN as $sleutel => $label ) : ?>
			<a class="segment__optie" href="<?php echo esc_url( add_query_arg( array_merge( $basis, array( 'weergave' => 'klant' === $sleutel ? null : $sleutel ) ), home_url( '/team/rapportage' ) ) ); ?>"<?php echo $sleutel === $w ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<div class="rapport__kaarten">
		<?php foreach ( $kaart as $sleutel => $titel ) : ?>
			<?php $k = $r['kaarten'][ $sleutel ]; ?>
			<section class="cijfer cijfer--<?php echo esc_attr( $sleutel ); ?><?php echo ! empty( $k['let_op'] ) ? ' cijfer--let-op' : ''; ?>">
				<h2 class="cijfer__titel"><?php echo esc_html( $titel ); ?></h2>
				<p class="cijfer__waarde"><?php echo esc_html( $k['waarde'] ); ?></p>
				<p class="cijfer__sub"><?php echo esc_html( $k['sub'] ); ?></p>
			</section>
		<?php endforeach; ?>
	</div>

	<div class="rapport__raster">
		<section class="dossiervak" aria-labelledby="r-klant">
			<div class="dossiervak__kop">
				<h2 id="r-klant" class="dossiervak__titel"><?php echo esc_html( $titels[ $w ] ); ?></h2>
				<?php if ( 'project' !== $w ) : ?><p class="legenda"><span class="legenda__fact">Factureerbaar</span><span class="legenda__niet">Niet factureerbaar</span></p><?php endif; ?>
			</div>
			<?php if ( 'project' === $w ) : ?>
				<?php if ( ! $r['per_project'] ) : ?>
					<p class="secundair">Geen uren op projecten in deze periode.</p>
				<?php else : ?>
					<div class="tabelrol">
						<table class="dossiertabel">
							<thead><tr><th scope="col">Project</th><th scope="col" class="getal">Deze periode</th><th scope="col">Begroot tegenover besteed</th></tr></thead>
							<tbody>
								<?php foreach ( $r['per_project'] as $p ) : ?>
									<tr>
										<td><span class="bordkaart__nr"><?php echo esc_html( $p['nummer'] ); ?></span><a href="<?php echo esc_url( $p['url'] ); ?>"><?php echo esc_html( $p['titel'] ); ?></a><?php if ( $p['klant'] ) : ?><br><span class="tekst-s secundair"><?php echo esc_html( $p['klant'] ); ?></span><?php endif; ?></td>
										<td class="getal"><?php echo esc_html( $p['uren'] ); ?></td>
										<td class="rapport__budget">
											<span class="tekst-s budgettekst--<?php echo esc_attr( $p['budget']['soort'] ); ?>"><?php echo esc_html( $p['budget']['label'] . ( null !== $p['budget']['procent'] ? ' · ' . $p['budget']['procent'] . '%' : ' · geen budget' ) ); ?></span>
											<?php if ( null !== $p['budget']['procent'] ) : ?><span class="budgetbalk budgetbalk--<?php echo esc_attr( $p['budget']['soort'] ); ?>" aria-hidden="true"><span style="width:<?php echo (int) min( 100, $p['budget']['procent'] ); ?>%"></span></span><?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<p class="tekst-s secundair">Deze periode telt de tijd op het project en op gekoppelde tickets. Begroot tegenover besteed geldt voor de hele looptijd.</p>
				<?php endif; ?>
			<?php elseif ( 'medewerker' === $w ) : ?>
				<?php if ( ! $r['per_medewerker'] ) : ?>
					<p class="secundair">Nog geen uren in deze periode.</p>
				<?php else : ?>
					<ul class="staven" role="list">
						<?php foreach ( $r['per_medewerker'] as $m ) : ?>
							<li class="staaf">
								<span class="staaf__naam"><?php echo esc_html( $m['naam'] ); ?><span class="tekst-s secundair"> · <?php echo (int) $m['procent']; ?>% factureerbaar</span></span>
								<span class="staaf__balk" title="<?php echo esc_attr( 'Factureerbaar ' . \MrwPortaal\Services\Uren::duur( $m['fact'] ) . ' · niet factureerbaar ' . \MrwPortaal\Services\Uren::duur( $m['niet'] ) ); ?>">
									<span class="staaf__fact" style="width:<?php echo esc_attr( $m['breedte_fact'] ); ?>%"></span><span class="staaf__niet" style="width:<?php echo esc_attr( $m['breedte_niet'] ); ?>%"></span>
								</span>
								<span class="staaf__uren"><?php echo esc_html( $m['uren'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php elseif ( ! $r['per_klant'] ) : ?>
				<p class="secundair">Nog geen uren in deze periode.</p>
			<?php else : ?>
				<ul class="staven" role="list">
					<?php foreach ( $r['per_klant'] as $p ) : ?>
						<li class="staaf">
							<span class="staaf__naam"><?php echo esc_html( $p['naam'] ); ?></span>
							<span class="staaf__balk" title="<?php echo esc_attr( 'Factureerbaar ' . \MrwPortaal\Services\Uren::duur( $p['fact'] ) . ' · niet factureerbaar ' . \MrwPortaal\Services\Uren::duur( $p['niet'] ) ); ?>">
								<span class="staaf__fact" style="width:<?php echo esc_attr( $p['breedte_fact'] ); ?>%"></span><span class="staaf__niet" style="width:<?php echo esc_attr( $p['breedte_niet'] ); ?>%"></span>
							</span>
							<span class="staaf__uren"><?php echo esc_html( $p['uren'] ); ?></span>
							<?php if ( ! empty( $r['markeren'] ) && $p['id'] && $p['fact'] ) : ?>
								<span class="staaf__factuur" x-data="mrwFactureer(<?php echo esc_attr( wp_json_encode( array( 'klant' => $p['id'], 'periode' => $r['filters']['periode'], 'open' => $p['open'] ) ) ); ?>)">
									<?php if ( $p['open'] ) : ?>
										<button type="button" class="knop knop--spook staaf__markeer" @click="zet(true)" :disabled="bezig"><?php echo esc_html( 'Markeer ' . \MrwPortaal\Services\Uren::duur( $p['open'] ) . ' als gefactureerd' ); ?></button>
									<?php else : ?>
										<span class="staaf__gefactureerd"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?> Gefactureerd</span>
										<button type="button" class="knop knop--spook staaf__terug" @click="zet(false)" :disabled="bezig">Ongedaan maken</button>
									<?php endif; ?>
									<span class="veld__fout" role="alert" x-show="fout" x-text="fout" x-cloak></span>
								</span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php if ( ! empty( $r['markeren'] ) ) : ?>
					<p class="tekst-s secundair">Gefactureerde uren zitten op slot: alleen beheer kan ze nog aanpassen.</p>
				<?php endif; ?>
			<?php endif; ?>
		</section>

		<section class="dossiervak" aria-labelledby="r-contract">
			<h2 id="r-contract" class="dossiervak__titel">Contracten in <?php echo esc_html( $r['maand'] ); ?></h2>
			<?php if ( ! $r['contracten'] ) : ?>
				<p class="secundair">Geen lopende contracten met uren.</p>
			<?php else : ?>
				<ul class="contractlijst" role="list">
					<?php foreach ( $r['contracten'] as $c ) : ?>
						<li>
							<a href="<?php echo esc_url( $c['url'] ); ?>"><?php echo esc_html( $c['klant'] . ' · ' . $c['contract'] ); ?></a>
							<span class="contractlijst__uren<?php echo $c['over'] ? ' contractlijst__uren--over' : ''; ?>"><?php echo esc_html( $c['tekst'] ); ?></span>
							<?php if ( $c['over'] ) : ?><span class="label label--roest"><?php echo esc_html( $c['over'] ); ?></span><?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="tekst-s secundair">Telt alle medewerkers: uren die niet apart gefactureerd worden, tegen het tegoed van die maand.</p>
			<?php endif; ?>
		</section>
	</div>
</div>
