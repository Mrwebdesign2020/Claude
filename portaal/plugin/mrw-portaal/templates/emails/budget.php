<?php
/**
 * Melding aan beheerders en wie op het project staat: 80% of 100% van het begrote budget is gebruikt.
 *
 * @var string $naam
 * @var string $nummer
 * @var string $titel
 * @var string $klant
 * @var int    $drempel
 * @var array  $budget  minuten, begroot, procent, label, soort
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;

$over  = (int) $drempel >= 100;
$kleur = $over ? '#B42318' : '#B54708';
$breed = (int) min( 100, (int) $budget['procent'] );
?>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:22px;font-weight:700;line-height:1.25;">Hoi <?php echo esc_html( $naam ); ?>,</p>
<p style="margin:0 0 16px;">
	Op <strong><?php echo esc_html( $nummer . ' · ' . $titel ); ?></strong><?php echo $klant ? ' (' . esc_html( $klant ) . ')' : ''; ?>
	is <?php echo $over ? 'het begrote budget op of voorbij' : 'nu ' . (int) $drempel . '% van het begrote budget gebruikt'; ?>.
</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 8px;">
	<tr>
		<td style="font-size:13px;color:#5B6B68;">Budget gebruikt</td>
		<td align="right" style="font-size:13px;font-weight:700;color:<?php echo esc_attr( $kleur ); ?>;"><?php echo esc_html( $budget['label'] . ' · ' . (int) $budget['procent'] . '%' ); ?></td>
	</tr>
</table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;background:#ECE9DF;border-radius:999px;">
	<tr><td style="height:8px;line-height:8px;font-size:0;">
		<table role="presentation" width="<?php echo esc_attr( $breed ); ?>%" cellpadding="0" cellspacing="0"><tr><td style="height:8px;line-height:8px;font-size:0;background:<?php echo esc_attr( $kleur ); ?>;border-radius:999px;">&nbsp;</td></tr></table>
	</td></tr>
</table>
<p style="margin:0 0 24px;color:#5B6B68;">Bespreek met de klant of er meerwerk nodig is, of verhoog het budget op de kaart als dat is afgesproken. Je krijgt deze melding één keer per drempel.</p>
<p style="margin:0;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;padding:14px 24px;border-radius:999px;background:#0D3B3B;color:#F5F3EB;font-weight:700;text-decoration:none;">Naar het project</a></p>
