<?php
/**
 * T2 Supportbord, T1 Briefing, T6 Mijn werk en T7 Uren. Wat nog niet bestaat toont dat het eraan komt.
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Briefing;
use MrwPortaal\Services\MijnWerk;
use MrwPortaal\Services\Uren;

$scherm = sanitize_key( (string) get_query_var( 'mrw_a' ) );
$filter = sanitize_key( (string) ( $_GET['filter'] ?? 'alles' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- alleen een weergavefilter.
$bord   = Bord::voor( wp_get_current_user(), in_array( $scherm, array( 'projecten', 'leads' ), true ) ? $scherm : 'support', $filter, Bord::verfijning( wp_unslash( $_GET ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- alleen weergavefilters.
$user   = wp_get_current_user();
// phpcs:disable WordPress.Security.NonceVerification -- alleen weergave en export van je eigen uren.
$week = isset( $_GET['week'] ) ? sanitize_text_field( wp_unslash( $_GET['week'] ) ) : null;
$dag  = isset( $_GET['dag'] ) ? sanitize_text_field( wp_unslash( $_GET['dag'] ) ) : null;

if ( 'uren' === $scherm && $user->has_cap( 'mrw_tijd_schrijven' ) && 'csv' === ( $_GET['export'] ?? '' ) ) {
	$ma = Uren::maandag( $week );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="uren-' . $ma->format( 'o' ) . '-week-' . $ma->format( 'W' ) . '.csv"' );
	echo Uren::csv( $user, $week ); // phpcs:ignore WordPress.Security.EscapeOutput -- CSV, geen HTML.
	exit;
}
// phpcs:enable

get_template_part( 'partials/kop' );
?>
<div class="teamschil">
	<?php get_template_part( 'partials/teamzij', null, array( 'actief' => $scherm, 'aantallen' => 'support' === ( $bord['bord']['sleutel'] ?? '' ) ? $bord['aantallen'] : null ) ); ?>
	<main id="inhoud" class="teamhoofd">
		<?php
		if ( in_array( $scherm, array( 'support', 'projecten', 'leads' ), true ) && $bord ) {
			get_template_part( 'partials/teambord', null, array( 'bord' => $bord ) );
		} elseif ( 'briefing' === $scherm && ( $briefing = Briefing::scherm( $user ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			get_template_part( 'partials/teambriefing', null, array( 'b' => $briefing ) );
		} elseif ( 'mijn-werk' === $scherm && $bord ) {
			get_template_part( 'partials/teammijnwerk', null, array( 'werk' => MijnWerk::voor( $user, sanitize_key( (string) ( $_GET['sortering'] ?? 'prioriteit' ) ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- alleen sortering.
		} elseif ( 'uren' === $scherm && $user->has_cap( 'mrw_tijd_schrijven' ) ) {
			get_template_part( 'partials/teamuren', null, array( 'uren' => Uren::week( $user, $week, $dag ), 'nieuw' => strtoupper( sanitize_text_field( wp_unslash( $_GET['nieuw'] ?? '' ) ) ), 'toevoegen' => isset( $_GET['toevoegen'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		} else {
			get_template_part( 'partials/teamleeg', null, array( 'scherm' => $scherm ) );
		}
		?>
	</main>
</div>
<?php
get_template_part( 'partials/voet' );
