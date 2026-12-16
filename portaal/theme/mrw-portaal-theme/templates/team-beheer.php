<?php
/**
 * Beheer (1F): T16 Klanten, T9 Klantdossier, T8 Rapportage en T15 Instellingen.
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Instellingen;
use MrwPortaal\Services\Klanten;
use MrwPortaal\Services\Rapportage;

$scherm  = sanitize_key( (string) get_query_var( 'mrw_a' ) );
$sub     = sanitize_key( (string) get_query_var( 'mrw_b' ) );
$user    = wp_get_current_user();
$dossier = null;
if ( 'klanten' === $scherm && '' !== $sub ) {
	$dossier = ctype_digit( $sub ) ? Klanten::dossier( $user, (int) $sub ) : null;
	if ( ! $dossier ) {
		status_header( 404 );
	} else {
		$dtab = sanitize_key( (string) ( $_GET['tab'] ?? 'overzicht' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- alleen een weergave.
		$dtab = in_array( $dtab, Klanten::DOSSIER_TABS, true ) ? $dtab : 'overzicht';
		$dossier['tab']      = $dtab;
		$dossier['tab_data'] = 'overzicht' === $dtab ? array() : Klanten::tab( $user, (int) $sub, $dtab );
	}
}
$instelling = null;
if ( 'instellingen' === $scherm && Instellingen::mag( $user ) ) {
	$tab = '' === $sub ? 'borden' : $sub;
	// phpcs:ignore WordPress.Security.NonceVerification -- alleen een weergavekeuze.
	$data = match ( $tab ) {
		'borden'      => Instellingen::borden( $user, sanitize_key( (string) ( $_GET['bord'] ?? 'support' ) ) ),
		'contracten'  => Instellingen::contracten( $user ),
		'team'        => array(),
		'email'       => Instellingen::email( $user ),
		'beveiliging' => Instellingen::beveiliging( $user ),
		'briefing'    => Instellingen::briefing( $user ),
		'claude'      => \MrwPortaal\Services\ClaudeSleutels::scherm( $user ),
		'checklists'  => Instellingen::checklists( $user ),
		'scanformulier' => \MrwPortaal\Services\Leads::scherm( $user ),
		default       => null,
	};
	if ( null === $data || is_wp_error( $data ) ) {
		status_header( 404 );
	} else {
		$instelling = array( 'tab' => $tab, 'data' => $data, 'team' => Instellingen::team( $user ) );
	}
}
// phpcs:disable WordPress.Security.NonceVerification -- alleen filters en een export voor beheer.
$filters = array(
	'periode'    => sanitize_text_field( wp_unslash( $_GET['periode'] ?? '' ) ),
	'medewerker' => absint( $_GET['medewerker'] ?? 0 ),
	'klant'      => absint( $_GET['klant'] ?? 0 ),
	'weergave'   => sanitize_key( (string) ( $_GET['weergave'] ?? 'klant' ) ),
);
if ( 'rapportage' === $scherm && 'csv' === ( $_GET['export'] ?? '' ) ) {
	$csv = Rapportage::csv( $user, $filters );
	if ( null !== $csv ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="uren-per-' . Rapportage::voor( $user, $filters )['filters']['weergave'] . '-' . Rapportage::voor( $user, $filters )['filters']['periode'] . '.csv"' );
		echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput -- CSV, geen HTML.
		exit;
	}
}
// phpcs:enable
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
		} elseif ( 'rapportage' === $scherm && '' === $sub && ( $rapport = Rapportage::voor( $user, $filters ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			get_template_part( 'partials/teamrapportage', null, array( 'rapport' => $rapport, 'keuzes' => Rapportage::keuzes() ) );
		} elseif ( $instelling ) {
			get_template_part( 'partials/teaminstellingen', null, $instelling );
		} elseif ( 'instellingen' === $scherm && Instellingen::mag( $user ) ) {
			?>
			<header class="teamkop"><h1 class="kop-h1 teamkop__titel">Instellingen</h1><?php get_template_part( 'partials/teamtimer' ); ?></header>
			<section class="kaartvak kaartvak--ruim teamleeg"><p class="secundair">Deze instelling bestaat niet. <a href="<?php echo esc_url( home_url( '/team/instellingen' ) ); ?>">Naar de instellingen</a></p></section>
			<?php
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
