<?php
/**
 * Linkerkant van K1/K2.
 */
defined( 'ABSPATH' ) || exit;
?>
<aside class="inlog__merk">
	<?php get_template_part( 'partials/logo' ); ?>
	<div>
		<p class="display-xl">Alles voor je <em class="accent-serif">website</em><br>op één plek</p>
		<ul class="inlog__punten">
			<li><span class="inlog__vink"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?></span>Meld storingen en wensen met screenshots erbij</li>
			<li><span class="inlog__vink"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?></span>Zie direct waar je ticket staat</li>
			<li><span class="inlog__vink"><?php echo mrw_icoon( 'check' ); // phpcs:ignore ?></span>Alle afspraken en bestanden terug te vinden</li>
		</ul>
	</div>
	<p class="inlog__voet-merk">Mr. Webdesign · Websites die aanvragen opleveren</p>
</aside>
