<?php
/**
 * Zijbalk van de teamkant (T2 e.v., Figma 7:2). Donker petrol, vaste breedte; op smalle schermen een balk bovenaan.
 *
 * @var array $args actief (scherm-sleutel), aantallen (uit Bord::voor, optioneel)
 */
defined( 'ABSPATH' ) || exit;

use MrwPortaal\Services\Bord;
use MrwPortaal\Services\Overzicht;

$user      = wp_get_current_user();
$actief    = $args['actief'] ?? '';
$aantallen = $args['aantallen'] ?? ( Bord::voor( $user, 'support' )['aantallen'] ?? array() );
$rol       = $user->has_cap( 'mrw_beheer' ) ? 'Beheerder' : 'Team';
$groepen   = array(
	'Vandaag' => array(
		'briefing'  => array( 'Briefing', 'zon', null ),
		'mijn-werk' => array( 'Mijn werk', 'mijnwerk', $aantallen['mijn'] ?? null ),
	),
	'Borden'  => array(
		'support'   => array( 'Support', 'bord', $aantallen['alles'] ?? null ),
		'projecten' => array( 'Projecten', 'map', null ),
		'leads'     => array( 'Leads', 'doel', null ),
	),
	'Inzicht' => array(
		'uren'       => array( 'Uren', 'clock', null ),
		'rapportage' => array( 'Rapportage', 'grafiek', null ),
		'klanten'    => array( 'Klanten', 'gebruikers', null ),
	),
);
if ( ! $user->has_cap( 'mrw_beheer' ) ) {
	unset( $groepen['Inzicht']['rapportage'], $groepen['Inzicht']['klanten'] ); // Alleen beheer (BOUWPLAN §5, 1F).
}
?>
<a class="sr-only sr-only--focus" href="#inhoud">Naar de inhoud</a>
<aside class="teamzij" aria-label="Teammenu">
	<a class="teamzij__logo" href="<?php echo esc_url( home_url( '/team/support' ) ); ?>"><?php get_template_part( 'partials/logo' ); ?></a>
	<nav class="teamzij__nav">
		<?php foreach ( $groepen as $groep => $items ) : ?>
			<p class="teamzij__groep"><?php echo esc_html( $groep ); ?></p>
			<ul role="list">
				<?php foreach ( $items as $sleutel => $item ) : ?>
					<li>
						<a href="<?php echo esc_url( home_url( '/team/' . $sleutel ) ); ?>"<?php echo $sleutel === $actief ? ' aria-current="page"' : ''; ?>>
							<?php echo mrw_icoon( $item[1] ); // phpcs:ignore ?>
							<span><?php echo esc_html( $item[0] ); ?></span>
							<?php if ( $item[2] ) : ?><span class="teamzij__teller"><?php echo (int) $item[2]; ?></span><?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endforeach; ?>
	</nav>
	<div class="teamzij__wie">
		<span class="avatar avatar--lime" aria-hidden="true"><?php echo esc_html( Overzicht::initialen( $user ) ); ?></span>
		<?php if ( $user->has_cap( 'mrw_beheer' ) ) : ?>
			<a class="teamzij__naam teamzij__naam--link" href="<?php echo esc_url( home_url( '/team/instellingen' ) ); ?>" title="Instellingen"<?php echo 'instellingen' === $actief ? ' aria-current="page"' : ''; ?>><strong><?php echo esc_html( $user->display_name ); ?></strong><span><?php echo esc_html( $rol ); ?></span></a>
		<?php else : ?>
			<span class="teamzij__naam"><strong><?php echo esc_html( $user->display_name ); ?></strong><span><?php echo esc_html( $rol ); ?></span></span>
		<?php endif; ?>
		<a class="teamzij__uit" href="<?php echo esc_url( wp_logout_url() ); ?>" title="Uitloggen"><?php echo mrw_icoon( 'uitloggen' ); // phpcs:ignore ?><span class="sr-only">Uitloggen</span></a>
	</div>
</aside>
<?php get_template_part( 'partials/teamonder', null, array( 'actief' => $actief ) ); ?>
<?php get_template_part( 'partials/timerstop' ); ?>
<?php get_template_part( 'partials/snelmenu' ); ?>
