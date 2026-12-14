<?php
/**
 * E2 — Reactie van het team (Figma 28:118). Geen termijn, geen interne gegevens.
 *
 * @var string   $naam
 * @var object   $kaart
 * @var string   $wie
 * @var string   $volledig
 * @var string   $initialen
 * @var string   $tekst
 * @var string[] $bijlagen
 * @var string   $tijd
 * @var bool     $wacht
 * @var string   $link
 */
defined( 'ABSPATH' ) || exit;
?>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:24px;font-weight:700;line-height:1.25;">Hoi <?php echo esc_html( $naam ); ?>,</p>
<p style="margin:0 0 24px;">Er is een reactie op je ticket “<?php echo esc_html( $kaart->titel ); ?>” (<span style="font-family:'Geist Mono',Consolas,monospace;"><?php echo esc_html( $kaart->nummer ); ?></span>).</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;background:#F5F3EB;border-radius:8px;">
	<tr>
		<td width="44" valign="top" style="padding:18px 0 18px 18px;">
			<div style="width:28px;height:28px;border-radius:14px;background:#0D3B3B;color:#F5F3EB;font-size:11px;font-weight:700;line-height:28px;text-align:center;"><?php echo esc_html( $initialen ); ?></div>
		</td>
		<td valign="top" style="padding:18px 18px 18px 12px;">
			<p style="margin:0 0 6px;font-size:14px;"><strong><?php echo esc_html( $volledig ); ?></strong> <span style="color:#5B6B68;"><?php echo esc_html( $tijd ); ?></span></p>
			<?php if ( '' !== $tekst ) : ?>
				<p style="margin:0;"><?php echo nl2br( esc_html( $tekst ) ); ?></p>
			<?php endif; ?>
			<?php foreach ( $bijlagen as $bestand ) : ?>
				<p style="margin:10px 0 0;display:inline-block;padding:5px 10px;border-radius:6px;background:#FFFFFF;font-size:13px;">📎 <?php echo esc_html( $bestand ); ?></p>
			<?php endforeach; ?>
		</td>
	</tr>
</table>
<?php if ( $wacht ) : ?>
	<p style="margin:0 0 20px;padding:11px 16px;border-radius:8px;background:#F6E1D9;color:#A93B1E;font-weight:700;">Wij wachten op jouw antwoord</p>
<?php endif; ?>
<p style="margin:0 0 20px;"><a href="<?php echo esc_url( $link ); ?>#reageren" style="display:inline-block;background:#C94A28;color:#FFFFFF;text-decoration:none;font-weight:600;padding:14px 24px;border-radius:999px;">Bekijk en reageer</a></p>
<p style="margin:0;font-size:13px;color:#5B6B68;">Reageren gaat via de knop: dan staat alles bij elkaar in je ticket.</p>
