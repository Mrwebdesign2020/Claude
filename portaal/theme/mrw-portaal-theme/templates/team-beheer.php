<?php
/**
 * Beheer (1F): T16 Klanten en T9 Klantdossier. Rapportage en instellingen tonen nog "komt eraan".
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Klanten;

$scherm  = sanitize_key( (string) get_query_var( 'mrw_a' ) );
$sub     = sanitize_key( (string) get_query_var( 'mrw_b' ) );
$user    = wp_get_current_user();
$dossier = null;
if ( 'klanten' === $scherm && '' !== $sub ) {
	$dossier = ctype_digit( $sub ) ? Klanten::dossier( $user, (int) $sub ) : null;
	if ( ! $dossier ) {
		status_header( 404 );
	}
}
get_template_part( 'partials/kop' );
?>
<div class="teamschil">
	<?php get_template_part( 'partials/teamzij', null, array( 'actief' => $scherm ) ); ?>
	<main id="inhoud" class="teamhoofd">
		<?php
		if ( 'klanten' === $scherm && $dossier ) {
			get_template_part( 'partials/teamklant', null, array( 'dossier' => $dossier ) );
		} elseif ( 'klanten' === $scherm && '' === $sub ) {
			get_template_part( 'partials/teamklanten', null, array( 'lijst' => Klanten::lijst( $user, sanitize_key( (string) ( $_GET['filter'] ?? 'actief' ) ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- alleen een weergavefilter.
		} elseif ( 'klanten' === $scherm ) {
			?>
			<header class="teamkop"><h1 class="kop-h1 teamkop__titel">Klant niet gevonden</h1><?php get_template_part( 'partials/teamtimer' ); ?></header>
			<section class="kaartvak kaartvak--ruim teamleeg"><p class="secundair">Deze klant bestaat niet (meer). <a href="<?php echo esc_url( home_url( '/team/klanten' ) ); ?>">Terug naar alle klanten</a></p></section>
			<?php
		} else {
			get_template_part( 'partials/teamleeg', null, array( 'scherm' => $scherm ) );
		}
		?>
	</main>
</div>
<?php
get_template_part( 'partials/voet' );
