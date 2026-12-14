<?php
/**
 * Melding aan het team: nieuw ticket.
 *
 * @var object $kaart
 * @var array  $velden
 * @var string $website
 * @var string $klant
 * @var int    $bijlagen
 * @var string $link
 * @var bool   $stil
 */
defined( 'ABSPATH' ) || exit;

$labels = \MrwPortaal\Services\Tickets::VELDEN[ $kaart->subtype ] ?? array();
?>
<?php if ( $stil ) : ?>
<p style="margin:0 0 16px;padding:12px 16px;border-radius:8px;background:#F6E1D9;color:#A93B1E;font-weight:700;">De klant meldt: niemand kan bestellen, alles ligt stil.</p>
<?php endif; ?>
<p style="margin:0 0 4px;font-family:'Geist Mono',Consolas,monospace;font-size:13px;color:#5B6B68;"><?php echo esc_html( $kaart->nummer . ' · ' . ( \MrwPortaal\Services\Tickets::TYPES[ $kaart->subtype ] ?? '' ) ); ?></p>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:22px;font-weight:700;line-height:1.25;"><?php echo esc_html( $kaart->titel ); ?></p>
<p style="margin:0 0 16px;"><?php echo esc_html( $klant . ( $website ? ' · ' . $website : '' ) ); ?></p>
<?php foreach ( $labels as $sleutel => $def ) : ?>
	<?php
	if ( empty( $velden[ $sleutel ] ) ) {
		continue;
	}
	$waarde = (string) $velden[ $sleutel ];
	if ( 'last' === $sleutel ) {
		$waarde = \MrwPortaal\Services\Tickets::LAST[ $waarde ][0] ?? $waarde;
	} elseif ( 'keuze' === $def[2] ) {
		$waarde = \MrwPortaal\Services\Tickets::keuze_label( $sleutel, $waarde );
	}
	?>
<p style="margin:0 0 12px;font-size:14px;"><span style="color:#5B6B68;"><?php echo esc_html( $def[0] ); ?></span><br><?php echo nl2br( esc_html( $waarde ) ); ?></p>
<?php endforeach; ?>
<?php if ( $bijlagen ) : ?>
<p style="margin:0 0 12px;font-size:14px;"><?php echo (int) $bijlagen; ?> bijlage(n)</p>
<?php endif; ?>
<p style="margin:20px 0 0;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#0D3B3B;color:#F5F3EB;text-decoration:none;font-weight:600;padding:12px 20px;border-radius:999px;">Open in het portaal</a></p>
