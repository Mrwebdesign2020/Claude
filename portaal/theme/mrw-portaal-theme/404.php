<?php
/**
 * Eigen 404 (PLAN.md §16). Ook gebruikt als iemand iets opvraagt waar hij geen toegang toe heeft.
 */
defined( 'ABSPATH' ) || exit;
status_header( 404 );
get_template_part( 'partials/kop' );
?>
<main class="inlog__formulierkant" style="min-height:100vh">
	<div class="inlog__vak" style="text-align:left">
		<h1 class="kop-h1">Deze pagina bestaat niet</h1>
		<p>Misschien is de link oud of verkeerd overgenomen. Ga terug naar je overzicht.</p>
		<p><a class="knop knop--donker" href="<?php echo esc_url( home_url( '/' ) ); ?>">Naar mijn overzicht</a></p>
	</div>
</main>
<?php
get_template_part( 'partials/voet' );
