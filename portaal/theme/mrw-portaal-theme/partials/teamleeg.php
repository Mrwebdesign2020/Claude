<?php
/**
 * Teamscherm dat nog niet gebouwd is.
 *
 * @var array $args scherm
 */
defined( 'ABSPATH' ) || exit;

$namen = array(
	'briefing'     => 'Briefing',
	'mijn-werk'    => 'Mijn werk',
	'projecten'    => 'Projecten',
	'leads'        => 'Leads',
	'uren'         => 'Uren',
	'rapportage'   => 'Rapportage',
	'klanten'      => 'Klanten',
	'instellingen' => 'Instellingen',
);
?>
<header class="teamkop"><h1 class="kop-h1 teamkop__titel"><?php echo esc_html( $namen[ $args['scherm'] ] ?? 'Team' ); ?></h1><?php get_template_part( 'partials/teamtimer' ); ?></header>
<section class="kaartvak kaartvak--ruim teamleeg">
	<h2 class="kop-h3">Dit scherm komt eraan</h2>
	<p class="secundair">We bouwen het portaal stap voor stap. Tickets van klanten vind je op het <a href="<?php echo esc_url( home_url( '/team/support' ) ); ?>">supportbord</a>.</p>
</section>
