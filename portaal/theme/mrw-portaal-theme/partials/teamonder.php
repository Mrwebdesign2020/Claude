<?php
/**
 * Onderbalk van de teamkant op mobiel (Figma 20:3641): Briefing, Borden, Mijn werk, Uren.
 *
 * @var array $args actief (scherm-sleutel)
 */
defined( 'ABSPATH' ) || exit;

$actief = $args['actief'] ?? '';
$items  = array(
	'briefing'  => array( 'Briefing', 'zon' ),
	'support'   => array( 'Borden', 'bord' ),
	'mijn-werk' => array( 'Mijn werk', 'mijnwerk' ),
	'uren'      => array( 'Uren', 'clock' ),
);
?>
<nav class="teamonder" aria-label="Teammenu mobiel">
	<?php foreach ( $items as $sleutel => $item ) : ?>
		<a href="<?php echo esc_url( home_url( '/team/' . $sleutel ) ); ?>"<?php echo $sleutel === $actief ? ' aria-current="page"' : ''; ?>>
			<?php echo mrw_icoon( $item[1] ); // phpcs:ignore ?>
			<span><?php echo esc_html( $item[0] ); ?></span>
		</a>
	<?php endforeach; ?>
</nav>
