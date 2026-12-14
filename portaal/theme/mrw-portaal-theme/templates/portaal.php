<?php
/**
 * K3 — Overzicht (Figma 17:36).
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Overzicht;
use MrwPortaal\Services\Tijd;

$data = Overzicht::voor( wp_get_current_user() );
if ( ! $data ) {
	wp_safe_redirect( home_url( '/inloggen' ) );
	exit;
}

$tegels = array(
	'storing'   => array( 'storing', 'Er is iets stuk', 'Storing of foutmelding op je site' ),
	'wijziging' => array( 'potlood', 'Iets aanpassen', 'Tekst, foto of pagina wijzigen' ),
	'verzoek'   => array( 'bliksem', 'Nieuw idee', 'Nieuwe functie of pagina' ),
	'vraag'     => array( 'bericht', 'Vraag stellen', 'Even iets navragen' ),
);
$heeft_zijkant = $data['projecten'] || $data['contract'] || $data['websites'];

get_template_part( 'partials/kop' );
get_template_part( 'partials/klantkop', null, array( 'actief' => 'overzicht' ) );
?>
<main id="inhoud">
	<section class="held">
		<div class="pagina">
			<h1 class="display-xl held__kop">Hoi <?php echo esc_html( $data['contact']['voornaam'] ); ?>,<br><em class="accent-serif">waar kunnen we mee helpen?</em></h1>
			<ul class="tegels" role="list">
				<?php foreach ( $tegels as $type => $t ) : ?>
					<li>
						<a class="tegel" href="<?php echo esc_url( add_query_arg( 'type', $type, home_url( '/portaal/nieuw' ) ) ); ?>">
							<span class="tegel__icoon"><?php echo mrw_icoon( $t[0] ); // phpcs:ignore ?></span>
							<span class="tegel__titel"><?php echo esc_html( $t[1] ); ?></span>
							<span class="tegel__tekst"><?php echo esc_html( $t[2] ); ?></span>
							<span class="tegel__start">Start <?php echo mrw_icoon( 'pijl-rechts' ); // phpcs:ignore ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<div class="pagina overzicht<?php echo $heeft_zijkant ? '' : ' overzicht--smal'; ?>">
		<div class="overzicht__hoofd">
			<?php if ( $data['wacht_op_jou'] ) : ?>
				<section class="kaartvak kaartvak--wacht" aria-labelledby="wacht-kop">
					<h2 id="wacht-kop" class="kaartvak__balk"><?php echo mrw_icoon( 'bericht' ); // phpcs:ignore ?><span class="tekst-s-vet">Wacht op jou</span><span class="tekst-s">We hebben je antwoord nodig om verder te kunnen</span></h2>
					<ul class="ticketlijst" role="list">
						<?php foreach ( $data['wacht_op_jou'] as $t ) : ?>
							<li class="ticketrij">
								<div class="ticketrij__tekst">
									<span class="tekst-s secundair"><?php echo esc_html( $t['nummer'] . ( $t['website'] ? ' · ' . $t['website'] : '' ) ); ?></span>
									<a class="ticketrij__titel" href="<?php echo esc_url( $t['url'] ); ?>"><?php echo esc_html( $t['titel'] ); ?></a>
								</div>
								<span class="tekst-s secundair ticketrij__tijd"><?php echo esc_html( Tijd::relatief( $t['sinds'] ) ); ?></span>
								<a class="knop knop--secundair" href="<?php echo esc_url( $t['url'] ); ?>#reageren">Antwoorden</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<section class="kaartvak" aria-labelledby="lopend-kop">
				<div class="kaartvak__kop">
					<h2 id="lopend-kop" class="kop-h3">Lopende tickets</h2>
					<a class="tekst-s-vet" href="<?php echo esc_url( home_url( '/portaal/tickets' ) ); ?>">Alle tickets</a>
				</div>
				<?php if ( $data['open'] ) : ?>
					<ul class="ticketlijst" role="list">
						<?php foreach ( $data['open'] as $t ) : ?>
							<li class="ticketrij ticketrij--klikbaar">
								<div class="ticketrij__tekst">
									<span class="tekst-s secundair"><?php echo esc_html( $t['nummer'] . ( $t['website'] ? ' · ' . $t['website'] : '' ) ); ?></span>
									<a class="ticketrij__titel" href="<?php echo esc_url( $t['url'] ); ?>"><?php echo esc_html( $t['titel'] ); ?></a>
								</div>
								<span class="tekst-s secundair ticketrij__tijd"><?php echo esc_html( Tijd::relatief( $t['bijgewerkt'] ) ); ?></span>
								<?php get_template_part( 'partials/status', null, $t['status'] ); ?>
								<span class="ticketrij__pijl" aria-hidden="true"><?php echo mrw_icoon( 'pijl-rechts' ); // phpcs:ignore ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="kaartvak__leeg">Er lopen nu geen tickets. Is er iets? Kies hierboven wat er aan de hand is.</p>
				<?php endif; ?>
			</section>
		</div>

		<?php if ( $heeft_zijkant ) : ?>
			<aside class="overzicht__zij">
				<?php foreach ( $data['projecten'] as $p ) : ?>
					<section class="kaartvak kaartvak--ruim" aria-label="Jouw project">
						<p class="tekst-s secundair">Jouw project</p>
						<h2 class="kop-h3 project__titel"><?php echo esc_html( $p['titel'] ); ?></h2>
						<ol class="fasen" role="list">
							<?php foreach ( $p['fasen'] as $i => $f ) : ?>
								<li class="fase fase--<?php echo esc_attr( $f['stand'] ); ?>"<?php echo 'nu' === $f['stand'] ? ' aria-current="step"' : ''; ?>>
									<span class="fase__nr"><?php echo 'gedaan' === $f['stand'] ? mrw_icoon( 'check' ) : (int) ( $i + 1 ); // phpcs:ignore ?></span>
									<span class="fase__label"><?php echo esc_html( $f['label'] ); ?></span>
								</li>
							<?php endforeach; ?>
						</ol>
						<?php if ( $p['uren'] ) : ?>
							<p class="project__uren tekst-s"><span class="secundair">Uren aan dit project</span> <strong><?php echo esc_html( $p['uren']['gebruikt'] . ( $p['uren']['begroot'] ? ' van ' . $p['uren']['begroot'] : '' ) ); ?> u</strong></p>
							<?php if ( null !== $p['uren']['procent'] ) : ?>
								<div class="budgetbalk" role="img" aria-label="<?php echo esc_attr( (int) $p['uren']['procent'] . '% van de begrote uren' ); ?>"><span style="width:<?php echo (int) min( 100, $p['uren']['procent'] ); ?>%"></span></div>
							<?php endif; ?>
						<?php endif; ?>
						<?php if ( $p['volgende_stap'] ) : ?>
							<p class="infoband"><?php echo mrw_icoon( 'clock' ); // phpcs:ignore ?> Volgende stap: <?php echo esc_html( $p['volgende_stap'] ); ?></p>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>

				<section class="kaartvak kaartvak--ruim" aria-label="Jouw website">
					<?php if ( $data['contract'] ) : ?>
						<p class="tekst-s secundair"><?php echo esc_html( $data['contract']['naam'] ); ?></p>
					<?php endif; ?>
					<ul class="feitenlijst" role="list">
						<?php if ( $data['contract'] ) : ?>
							<li><?php echo mrw_icoon( 'check', 'icoon--succes' ); // phpcs:ignore ?> Je site valt onder je onderhoudscontract</li>
						<?php endif; ?>
						<?php foreach ( $data['websites'] as $domein ) : ?>
							<li class="secundair"><?php echo mrw_icoon( 'wereld' ); // phpcs:ignore ?> <?php echo esc_html( $domein ); ?></li>
						<?php endforeach; ?>
						<li class="secundair"><?php echo mrw_icoon( 'bel' ); // phpcs:ignore ?> Spoed? Bel <a href="tel:<?php echo esc_attr( preg_replace( '/\s/', '', mrw_telefoon() ) ); ?>"><?php echo esc_html( mrw_telefoon() ); ?></a></li>
					</ul>
				</section>
			</aside>
		<?php endif; ?>
	</div>
</main>
<?php
get_template_part( 'partials/voet' );
