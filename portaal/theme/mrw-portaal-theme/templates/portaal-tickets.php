<?php
/**
 * K7 — Mijn tickets (Figma 27:270).
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\MijnTickets;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- alleen lezen en filteren.
$filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'lopend';
$zoek   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
$pagina = isset( $_GET['pagina'] ) ? absint( $_GET['pagina'] ) : 1;
// phpcs:enable

$data = MijnTickets::voor( wp_get_current_user(), $filter, $zoek, $pagina );
if ( ! $data ) {
	wp_safe_redirect( home_url( '/inloggen' ) );
	exit;
}

$basis   = home_url( '/portaal/tickets' );
$url     = static fn( array $extra = array() ) => add_query_arg( array_filter( array_merge( array( 'status' => $data['filter'], 'q' => $data['q'] ), $extra ), static fn( $v ) => '' !== $v && 'lopend' !== $v && 1 !== $v ), $basis );
$filters = array(
	'lopend'   => 'Lopend',
	'wacht'    => 'Wacht op jou',
	'afgerond' => 'Afgerond',
);
$stappen = array( 'Je dient een ticket in', 'Wij plannen het in', 'We werken eraan', 'Opgelost: jij checkt' );
$totaal  = array_sum( array( $data['aantallen']['lopend'], $data['aantallen']['afgerond'] ) );

get_template_part( 'partials/kop' );
get_template_part( 'partials/klantkop', null, array( 'actief' => 'tickets' ) );
?>
<main id="inhoud" class="pagina mijn">
	<header class="mijn__kop">
		<h1 class="kop-h1">Mijn tickets</h1>
		<p class="secundair">Alles wat je bij ons hebt aangevraagd, op één plek.</p>
	</header>

	<div class="mijn__balk">
		<nav class="filters" aria-label="Tickets filteren">
			<?php foreach ( $filters as $sleutel => $label ) : ?>
				<a class="filter<?php echo 'wacht' === $sleutel && $data['aantallen']['wacht'] ? ' filter--let-op' : ''; ?>" href="<?php echo esc_url( $url( array( 'status' => $sleutel, 'pagina' => 1 ) ) ); ?>"<?php echo $sleutel === $data['filter'] ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $label ); ?>
					<span class="filter__aantal"><?php echo (int) $data['aantallen'][ $sleutel ]; ?></span>
				</a>
			<?php endforeach; ?>
		</nav>

		<form class="zoek" role="search" method="get" action="<?php echo esc_url( $basis ); ?>">
			<?php if ( 'lopend' !== $data['filter'] ) : ?>
				<input type="hidden" name="status" value="<?php echo esc_attr( $data['filter'] ); ?>">
			<?php endif; ?>
			<label for="zoek-tickets" class="sr-only">Zoek in je tickets</label>
			<?php echo mrw_icoon( 'zoek' ); // phpcs:ignore ?>
			<input id="zoek-tickets" type="search" name="q" value="<?php echo esc_attr( $data['q'] ); ?>" placeholder="Zoek in je tickets…" maxlength="100" autocomplete="off">
			<?php if ( '' !== $data['q'] ) : ?>
				<a class="zoek__wis" href="<?php echo esc_url( $url( array( 'q' => '' ) ) ); ?>" aria-label="Zoekopdracht wissen"><?php echo mrw_icoon( 'kruis' ); // phpcs:ignore ?></a>
			<?php endif; ?>
		</form>
	</div>

	<?php if ( $data['tickets'] ) : ?>
		<ul class="kaartvak mijnlijst" role="list" aria-label="<?php echo esc_attr( $filters[ $data['filter'] ] ); ?>">
			<?php foreach ( $data['tickets'] as $t ) : ?>
				<li class="mijnrij<?php echo $t['wacht_op_jou'] ? ' mijnrij--wacht' : ''; ?>">
					<span class="mijnrij__icoon" aria-hidden="true"><?php echo mrw_icoon( $t['icoon'] ); // phpcs:ignore ?></span>
					<div class="mijnrij__tekst">
						<p class="mijnrij__kop">
							<a class="mijnrij__titel" href="<?php echo esc_url( $t['url'] . ( $t['wacht_op_jou'] ? '#reageren' : '' ) ); ?>"><?php echo esc_html( $t['titel'] ); ?></a>
							<?php if ( $t['nieuwe_reactie'] ) : ?><span class="nieuw-label">Nieuwe reactie</span><?php endif; ?>
						</p>
						<span class="tekst-s secundair"><?php echo esc_html( $t['nummer'] . ' · ' . $t['type'] . ' · ingediend ' . $t['ingediend'] ); ?></span>
					</div>
					<div class="mijnrij__stand">
						<span class="mijnrij__regel"><?php echo esc_html( $t['regel'] ); ?></span>
						<?php if ( 'afgerond' !== $data['filter'] ) : ?>
							<span class="tekst-s secundair">Laatste update: <?php echo esc_html( $t['bijgewerkt'] ); ?></span>
						<?php endif; ?>
					</div>
					<?php get_template_part( 'partials/status', null, $t['status'] ); ?>
					<span class="mijnrij__pijl" aria-hidden="true"><?php echo mrw_icoon( 'chevron' ); // phpcs:ignore ?></span>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php if ( $data['paginas'] > 1 ) : ?>
			<nav class="paginering" aria-label="Pagina's">
				<?php if ( $data['pagina'] > 1 ) : ?>
					<a class="knop knop--spook" href="<?php echo esc_url( $url( array( 'pagina' => $data['pagina'] - 1 ) ) ); ?>" rel="prev"><?php echo mrw_icoon( 'terug' ); // phpcs:ignore ?> Vorige</a>
				<?php endif; ?>
				<span class="tekst-s secundair">Pagina <?php echo (int) $data['pagina']; ?> van <?php echo (int) $data['paginas']; ?></span>
				<?php if ( $data['pagina'] < $data['paginas'] ) : ?>
					<a class="knop knop--spook" href="<?php echo esc_url( $url( array( 'pagina' => $data['pagina'] + 1 ) ) ); ?>" rel="next">Volgende <?php echo mrw_icoon( 'pijl-rechts' ); // phpcs:ignore ?></a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="kaartvak mijn__leeg">
			<?php if ( '' !== $data['q'] ) : ?>
				<p>Geen tickets gevonden met “<?php echo esc_html( $data['q'] ); ?>”<?php echo 'lopend' === $data['filter'] ? '' : ' bij ' . esc_html( mb_strtolower( $filters[ $data['filter'] ] ) ); ?>.</p>
				<a class="knop knop--secundair" href="<?php echo esc_url( $url( array( 'q' => '' ) ) ); ?>">Wis zoekopdracht</a>
			<?php elseif ( 0 === $totaal ) : ?>
				<p>Nog geen tickets. Iets aan de hand met je website? Meld het hier.</p>
				<a class="knop knop--primair" href="<?php echo esc_url( home_url( '/portaal/nieuw' ) ); ?>"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?> Nieuw ticket</a>
			<?php elseif ( 'wacht' === $data['filter'] ) : ?>
				<p>Er wacht niets op jou. We laten het weten als we iets nodig hebben.</p>
			<?php elseif ( 'afgerond' === $data['filter'] ) : ?>
				<p>Nog niets afgerond.</p>
			<?php else : ?>
				<p>Er loopt nu niets. Is er iets? Meld het via Nieuw ticket.</p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<section class="uitleg" aria-labelledby="uitleg-kop">
		<h2 id="uitleg-kop" class="uitleg__kop">Zo werkt het</h2>
		<ol class="uitleg__stappen" role="list">
			<?php foreach ( $stappen as $i => $s ) : ?>
				<li><span class="uitleg__nr"><?php echo (int) $i + 1; ?></span><?php echo esc_html( $s ); ?></li>
			<?php endforeach; ?>
		</ol>
		<p class="uitleg__spoed"><?php echo mrw_icoon( 'bel' ); // phpcs:ignore ?> <span>Spoed? Bel <a href="tel:<?php echo esc_attr( preg_replace( '/\s/', '', mrw_telefoon() ) ); ?>"><?php echo esc_html( mrw_telefoon() ); ?></a></span></p>
	</section>
</main>
<?php
get_template_part( 'partials/voet' );
