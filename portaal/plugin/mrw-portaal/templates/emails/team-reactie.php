<?php
/**
 * Melding aan het team: de klant reageerde of sloot het ticket.
 *
 * @var object $kaart
 * @var string $wie
 * @var string $tekst
 * @var int    $bijlagen
 * @var bool   $heropend
 * @var bool   $was_wachten
 * @var bool   $gesloten
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;
?>
<p style="margin:0 0 4px;font-family:'Geist Mono',Consolas,monospace;font-size:13px;color:#5B6B68;"><?php echo esc_html( $kaart->nummer ); ?></p>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:22px;font-weight:700;line-height:1.25;"><?php echo esc_html( $kaart->titel ); ?></p>
<?php if ( ! empty( $gesloten ) ) : ?>
<p style="margin:0 0 16px;"><?php echo esc_html( $wie ); ?> heeft het ticket als opgelost gesloten.</p>
<?php else : ?>
	<?php if ( ! empty( $heropend ) ) : ?>
<p style="margin:0 0 16px;padding:12px 16px;border-radius:8px;background:#F6E1D9;color:#A93B1E;font-weight:700;">Het ticket was opgelost en staat nu weer op Ingepland.</p>
	<?php elseif ( ! empty( $was_wachten ) ) : ?>
<p style="margin:0 0 16px;">Het ticket wachtte op de klant en staat nu weer op Ingepland.</p>
	<?php endif; ?>
<p style="margin:0 0 8px;color:#5B6B68;"><?php echo esc_html( $wie ); ?> schreef:</p>
<p style="margin:0 0 16px;padding:12px 16px;border-left:3px solid #DDD9CB;"><?php echo nl2br( esc_html( $tekst ?: '(alleen een bijlage)' ) ); ?></p>
	<?php if ( ! empty( $bijlagen ) ) : ?>
<p style="margin:0 0 12px;font-size:14px;"><?php echo (int) $bijlagen; ?> bijlage(n)</p>
	<?php endif; ?>
<?php endif; ?>
<p style="margin:20px 0 0;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#0D3B3B;color:#F5F3EB;text-decoration:none;font-weight:600;padding:12px 20px;border-radius:999px;">Open in het portaal</a></p>
