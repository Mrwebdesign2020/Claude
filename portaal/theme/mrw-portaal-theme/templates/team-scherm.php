<?php
/**
 * T2 — Supportbord. De andere teamschermen tonen in de teamschil dat ze nog komen.
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Bord;

$scherm = sanitize_key( (string) get_query_var( 'mrw_a' ) );
$filter = sanitize_key( (string) ( $_GET['filter'] ?? 'alles' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- alleen een weergavefilter.
$bord   = Bord::voor( wp_get_current_user(), 'support', $filter );

get_template_part( 'partials/kop' );
?>
<div class="teamschil">
	<?php get_template_part( 'partials/teamzij', null, array( 'actief' => $scherm, 'aantallen' => $bord['aantallen'] ?? array() ) ); ?>
	<main id="inhoud" class="teamhoofd">
		<?php
		if ( 'support' === $scherm && $bord ) {
			get_template_part( 'partials/teambord', null, array( 'bord' => $bord ) );
		} else {
			get_template_part( 'partials/teamleeg', null, array( 'scherm' => $scherm ) );
		}
		?>
	</main>
</div>
<?php
get_template_part( 'partials/voet' );
