<?php
/**
 * T8 — Rapportage, basis (Figma 14:2123): filters, vier totalen, uren per klant en contracten deze maand.
 *
 * @var array $args rapport (uit Rapportage::voor), keuzes (uit Rapportage::keuzes)
 */
defined( 'ABSPATH' ) || exit;

$r      = $args['rapport'];
$keuzes = $args['keuzes'];
$f      = $r['filters'];
$csv    = add_query_arg( array_filter( array( 'periode' => $f['periode'], 'medewerker' => $f['medewerker'] ?: null, 'klant' => $f['klant'] ?: null, 'export' => 'csv' ) ), home_url( '/team/rapportage' ) );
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
		<noscript><button type="submit" class="knop knop--secundair">Toon</button></noscript>
		<a class="knop knop--secundair rapport__csv" href="<?php echo esc_url( $csv ); ?>"><?php echo mrw_icoon( 'download' ); // phpcs:ignore ?> Exporteer CSV</a>
	</form>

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
				<h2 id="r-klant" class="dossiervak__titel">Uren per klant</h2>
				<p class="legenda"><span class="legenda__fact">Factureerbaar</span><span class="legenda__niet">Niet factureerbaar</span></p>
			</div>
			<?php if ( ! $r['per_klant'] ) : ?>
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
						</li>
					<?php endforeach; ?>
				</ul>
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
