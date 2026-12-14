<?php
/**
 * T7 — Uren (Figma 13:2121): week, dagen, regels; handmatig toevoegen en corrigeren.
 *
 * @var array $args uren (uit Uren::week), nieuw (kaartnummer om meteen tijd op te schrijven)
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Uren;

$u      = $args['uren'];
$t      = $u['totalen'];
$basis  = home_url( '/team/uren' );
$url    = static fn( array $q ) => add_query_arg( $q, $basis );
$vorige = end( $u['regels'] );
$config = array(
	'dag'    => $u['dag'],
	'van'    => $vorige && $vorige['tot'] ? $vorige['tot'] : '09:00',
	'nieuw'  => $args['nieuw'] ?? '',
	'toevoegen' => ! empty( $args['toevoegen'] ),
	'regels' => array_column(
		array_map(
			static fn( $r ) => array(
				'id'            => $r['id'],
				'kaart'         => $r['nummer'],
				'datum'         => $r['dag'],
				'van'           => $r['van'],
				'tot'           => (string) $r['tot'],
				'duur'          => '',
				'omschrijving'  => $r['omschrijving'],
				'factureerbaar' => $r['factureerbaar'],
			),
			$u['regels']
		),
		null,
		'id'
	),
);
$dagdoel = (int) round( $t['doel'] * 60 / 5 );
?>
<header class="teamkop">
	<div>
		<h1 class="kop-h1 teamkop__titel">Uren</h1>
		<p class="teamkop__sub"><?php echo esc_html( $u['sub'] ); ?></p>
	</div>
	<?php get_template_part( 'partials/teamtimer' ); ?>
</header>

<div class="uren" x-data="mrwUren(<?php echo esc_attr( wp_json_encode( $config ) ); ?>)">
	<div class="uren__balk">
		<nav class="weeknav" aria-label="Week">
			<a class="rondknop" href="<?php echo esc_url( $url( array( 'week' => $u['vorige'] ) ) ); ?>" aria-label="Vorige week"><?php echo mrw_icoon( 'terug' ); // phpcs:ignore ?></a>
			<h2 class="kop-h3 weeknav__titel"><?php echo esc_html( $u['kop'] ); ?></h2>
			<a class="rondknop" href="<?php echo esc_url( $url( array( 'week' => $u['volgende'] ) ) ); ?>" aria-label="Volgende week"><?php echo mrw_icoon( 'pijl-rechts' ); // phpcs:ignore ?></a>
		</nav>
		<a class="knop knop--secundair" href="<?php echo esc_url( $url( array( 'week' => $u['week'], 'export' => 'csv' ) ) ); ?>"><?php echo mrw_icoon( 'download' ); // phpcs:ignore ?> Exporteer CSV</a>
	</div>

	<dl class="urenstats">
		<div class="kaartvak"><dt>Deze week</dt><dd><?php echo esc_html( $t['week'] ); ?></dd><dd class="secundair">van <?php echo (int) $t['doel']; ?> uur</dd></div>
		<div class="kaartvak"><dt>Factureerbaar</dt><dd class="urenstats--groen"><?php echo esc_html( $t['factureerbaar'] ); ?></dd><dd class="secundair"><?php echo (int) $t['procent']; ?>% van je tijd</dd></div>
		<div class="kaartvak"><dt>Contracturen</dt><dd><?php echo esc_html( $t['contract'] ); ?></dd><dd class="secundair">binnen tegoed</dd></div>
		<div class="kaartvak"><dt>Vandaag</dt><dd><?php echo esc_html( $t['vandaag'] ); ?></dd><dd class="secundair">van <?php echo esc_html( Uren::duur( $dagdoel ) ); ?></dd></div>
	</dl>

	<nav class="dagtabs" aria-label="Dag">
		<?php foreach ( $u['dagen'] as $d ) : ?>
			<a href="<?php echo esc_url( $url( array( 'week' => $u['week'], 'dag' => $d['datum'] ) ) ); ?>"<?php echo $d['datum'] === $u['dag'] ? ' aria-current="date"' : ''; ?>>
				<span><?php echo esc_html( $d['label'] ); ?></span><strong><?php echo esc_html( $d['duur'] ); ?></strong>
			</a>
		<?php endforeach; ?>
	</nav>

	<p class="bordmelding" role="alert" x-show="fout && !bewerk" x-text="fout" x-cloak></p>

	<section class="kaartvak urenlijst" aria-label="Tijdregels">
		<?php foreach ( $u['regels'] as $r ) : ?>
			<div class="urenrij" x-show="bewerk !== <?php echo (int) $r['id']; ?>">
				<p class="urenrij__tijd">
					<span><?php echo esc_html( $r['van'] . ' – ' . ( $r['tot'] ?? '…' ) ); ?></span>
					<strong><?php echo esc_html( $r['duur'] . ( $r['loopt'] ? ' loopt' : '' ) ); ?></strong>
				</p>
				<div class="urenrij__wat">
					<p class="tekst-s secundair"><?php echo esc_html( $r['nummer'] . ' · ' . $r['klant'] ); ?></p>
					<a class="urenrij__titel" href="<?php echo esc_url( $r['url'] ); ?>"><?php echo esc_html( $r['titel'] ); ?></a>
					<p class="urenrij__omschrijving secundair"><?php echo esc_html( $r['loopt'] ? '(timer loopt nog)' : $r['omschrijving'] ); ?></p>
				</div>
				<label class="urenrij__fact">
					<span>Factureerbaar</span>
					<input type="checkbox" class="schakelaar" <?php checked( $r['factureerbaar'] ); ?> <?php disabled( $r['loopt'] || $r['op_slot'] ); ?> @change="wissel(<?php echo (int) $r['id']; ?>, $event.target.checked)">
				</label>
				<?php if ( $r['op_slot'] ) : ?>
					<span class="urenrij__slot" title="Gefactureerd: alleen een beheerder kan dit aanpassen"><?php echo mrw_icoon( 'slot' ); // phpcs:ignore ?></span>
				<?php elseif ( $r['loopt'] ) : ?>
					<button type="button" class="rondknop rondknop--klein" @click="$store.timer.vraagStop()" aria-label="Timer stoppen"><?php echo mrw_icoon( 'stop' ); // phpcs:ignore ?></button>
				<?php else : ?>
					<button type="button" class="rondknop rondknop--klein rondknop--plat" @click="open(<?php echo (int) $r['id']; ?>)" aria-label="<?php echo esc_attr( 'Aanpassen: ' . $r['titel'] ); ?>"><?php echo mrw_icoon( 'potlood' ); // phpcs:ignore ?></button>
				<?php endif; ?>
			</div>
			<template x-if="bewerk === <?php echo (int) $r['id']; ?>"><div><?php get_template_part( 'partials/urenvorm' ); ?></div></template>
		<?php endforeach; ?>

		<?php if ( ! $u['regels'] ) : ?>
			<p class="urenlijst__leeg secundair" x-show="bewerk !== 'nieuw'">Nog geen uren op deze dag.</p>
		<?php endif; ?>

		<template x-if="bewerk === 'nieuw'"><div><?php get_template_part( 'partials/urenvorm' ); ?></div></template>
		<div class="urenlijst__voet" x-show="bewerk !== 'nieuw'">
			<button type="button" class="knop knop--spook" @click="open('nieuw')"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Tijd toevoegen</button>
			<span class="tekst-s secundair">of start een timer op een kaart</span>
		</div>
	</section>

	<datalist id="kaartkeuze">
		<?php foreach ( Uren::kaartkeuze() as $c ) : ?>
			<option value="<?php echo esc_attr( $c['nummer'] ); ?>"><?php echo esc_html( $c['label'] ); ?></option>
		<?php endforeach; ?>
	</datalist>
</div>
