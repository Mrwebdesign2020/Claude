<?php
/**
 * Rapportage, klanten en instellingen (1F): tot dan de teamschil met "komt eraan".
 */
defined( 'ABSPATH' ) || exit;

$scherm = sanitize_key( (string) get_query_var( 'mrw_a' ) );
get_template_part( 'partials/kop' );
?>
<div class="teamschil">
	<?php get_template_part( 'partials/teamzij', null, array( 'actief' => $scherm ) ); ?>
	<main id="inhoud" class="teamhoofd"><?php get_template_part( 'partials/teamleeg', null, array( 'scherm' => $scherm ) ); ?></main>
</div>
<?php
get_template_part( 'partials/voet' );
