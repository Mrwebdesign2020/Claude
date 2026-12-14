<?php
/**
 * Kop van het klantportaal (K3–K9). Op mobiel: logo + menu, of terug + titel (K6).
 *
 * @var array $args actief (overzicht|tickets|gegevens|nieuw), titel_mobiel, terug
 */
defined( 'ABSPATH' ) || exit;

$actief  = $args['actief'] ?? '';
$titel_m = $args['titel_mobiel'] ?? '';
$terug   = $args['terug'] ?? home_url( '/portaal' );
$user    = wp_get_current_user();
$klant   = class_exists( '\MrwPortaal\Services\Rechten' ) ? \MrwPortaal\Repositories\KlantRepository::voor_gebruiker( $user->ID ) : null;
$init    = class_exists( '\MrwPortaal\Services\Overzicht' ) ? \MrwPortaal\Services\Overzicht::initialen( $user ) : '';
$menu    = array(
	'overzicht' => array( 'Overzicht', '/portaal' ),
	'tickets'   => array( 'Mijn tickets', '/portaal/tickets' ),
	'gegevens'  => array( 'Gegevens', '/portaal/gegevens' ),
);
?>
<header class="klantkop<?php echo $titel_m ? ' klantkop--met-titel' : ''; ?>">
	<div class="klantkop__binnen">
		<?php if ( $titel_m ) : ?>
			<a class="klantkop__terug" href="<?php echo esc_url( $terug ); ?>" aria-label="Terug"><?php echo mrw_icoon( 'terug' ); // phpcs:ignore ?></a>
			<span class="klantkop__titel"><?php echo esc_html( $titel_m ); ?></span>
		<?php endif; ?>
		<a class="klantkop__logo" href="<?php echo esc_url( home_url( '/portaal' ) ); ?>"><?php get_template_part( 'partials/logo' ); ?></a>

		<nav class="klantkop__nav" aria-label="Hoofdmenu">
			<?php foreach ( $menu as $sleutel => $item ) : ?>
				<a href="<?php echo esc_url( home_url( $item[1] ) ); ?>"<?php echo $sleutel === $actief || ( 'nieuw' === $actief && 'tickets' === $sleutel ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item[0] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php if ( 'nieuw' !== $actief ) : ?>
			<a class="knop knop--primair klantkop__nieuw" href="<?php echo esc_url( home_url( '/portaal/nieuw' ) ); ?>"><?php echo mrw_icoon( 'plus' ); // phpcs:ignore ?><span>Nieuw ticket</span></a>
		<?php endif; ?>

		<details class="klantkop__account">
			<summary>
				<span class="klantkop__wie"><strong><?php echo esc_html( $klant ? $klant->naam : '' ); ?></strong><span><?php echo esc_html( $user->display_name ); ?></span></span>
				<span class="avatar" aria-hidden="true"><?php echo esc_html( $init ); ?></span>
				<span class="sr-only">Accountmenu</span>
			</summary>
			<div class="klantkop__menu">
				<a href="<?php echo esc_url( home_url( '/portaal/gegevens' ) ); ?>"><?php echo mrw_icoon( 'gebruiker' ); // phpcs:ignore ?> Mijn gegevens</a>
				<a href="<?php echo esc_url( wp_logout_url() ); ?>"><?php echo mrw_icoon( 'uitloggen' ); // phpcs:ignore ?> Uitloggen</a>
			</div>
		</details>
	</div>
</header>
