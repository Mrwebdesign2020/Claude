<?php
/**
 * K8 — Maandoverzicht voor de klant: verbruikte uren van de vorige maand tegen het tegoed.
 *
 * @var string $naam
 * @var string $klant
 * @var string $maand
 * @var string $contract
 * @var string $gebruikt
 * @var string $tegoed
 * @var int    $procent
 * @var string $rest
 * @var bool   $over
 * @var string $apart
 * @var int    $opgelost
 * @var array  $tickets
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;
?>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:24px;font-weight:700;line-height:1.25;">Hoi<?php echo $naam ? ' ' . esc_html( $naam ) : ''; ?>,</p>
<p style="margin:0 0 20px;">Zo zag <?php echo esc_html( $maand ); ?> eruit voor <?php echo esc_html( $klant ); ?> (<?php echo esc_html( $contract ); ?>).</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 8px;border-collapse:collapse;">
	<tr>
		<td style="font-weight:700;">Gebruikt van je tegoed</td>
		<td align="right" style="font-family:'Geist Mono',Consolas,monospace;font-weight:700;"><?php echo esc_html( $gebruikt . ' / ' . $tegoed ); ?></td>
	</tr>
</table>
<div style="margin:0 0 8px;height:10px;border-radius:5px;background:#E8E3D6;overflow:hidden;"><div style="height:10px;width:<?php echo (int) $procent; ?>%;background:<?php echo $over ? '#C94A28' : '#2F7D6D'; ?>;"></div></div>
<p style="margin:0 0 20px;color:<?php echo $over ? '#A93B1E' : '#5B6B68'; ?>;"><?php echo esc_html( ucfirst( $rest ) ); ?><?php echo $apart ? esc_html( ' · daarnaast ' . $apart . ' apart gefactureerd' ) : ''; ?></p>
<?php if ( $tickets ) : ?>
	<p style="margin:0 0 8px;font-weight:700;">Waar we aan werkten</p>
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border-collapse:collapse;">
		<?php foreach ( $tickets as $t ) : ?>
			<tr>
				<td style="padding:6px 0;border-top:1px solid #E8E3D6;"><a href="<?php echo esc_url( $t['link'] ); ?>" style="color:#0D3B3B;"><?php echo esc_html( $t['titel'] ); ?></a> <span style="font-family:'Geist Mono',Consolas,monospace;color:#5B6B68;"><?php echo esc_html( $t['nummer'] ); ?></span></td>
				<td align="right" style="padding:6px 0;border-top:1px solid #E8E3D6;font-family:'Geist Mono',Consolas,monospace;"><?php echo esc_html( $t['tijd'] ); ?></td>
			</tr>
		<?php endforeach; ?>
	</table>
<?php endif; ?>
<?php if ( $opgelost ) : ?>
	<p style="margin:0 0 24px;"><?php echo (int) $opgelost; ?> <?php echo 1 === $opgelost ? 'ticket' : 'tickets'; ?> opgelost.</p>
<?php endif; ?>
<p style="margin:0 0 16px;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#0D3B3B;color:#F5F3EB;text-decoration:none;font-weight:600;padding:14px 24px;border-radius:999px;">Naar je portaal</a></p>
<p style="margin:0;font-size:13px;color:#5B6B68;">Liever geen maandoverzicht? Zet het uit bij Meldingen in je portaal.</p>
