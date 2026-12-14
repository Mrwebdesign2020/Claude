<?php
/**
 * E1 — Ticket ontvangen. Samenvatting van wat de klant invulde, zonder termijn (BOUWPLAN.md §4).
 *
 * @var string $naam
 * @var object $kaart
 * @var array  $velden
 * @var string $website
 * @var int    $bijlagen
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;

$labels = \MrwPortaal\Services\Tickets::VELDEN[ $kaart->subtype ] ?? array();
$rijen  = array();
if ( $website ) {
	$rijen['Website'] = $website;
}
foreach ( $labels as $sleutel => $def ) {
	if ( empty( $velden[ $sleutel ] ) ) {
		continue;
	}
	$waarde = (string) $velden[ $sleutel ];
	if ( 'last' === $sleutel ) {
		$waarde = \MrwPortaal\Services\Tickets::LAST[ $waarde ][0] ?? $waarde;
	} elseif ( 'keuze' === $def[2] ) {
		$waarde = \MrwPortaal\Services\Tickets::keuze_label( $sleutel, $waarde );
	}
	$rijen[ rtrim( $def[0], '?' ) ] = $waarde;
}
if ( $bijlagen ) {
	$rijen['Bijlagen'] = $bijlagen . ( 1 === $bijlagen ? ' bestand' : ' bestanden' );
}
?>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:24px;font-weight:700;line-height:1.25;">Hoi <?php echo esc_html( $naam ); ?>, je melding is binnen</p>
<p style="margin:0 0 24px;">We hebben je ticket <strong style="font-family:'Geist Mono',Consolas,monospace;"><?php echo esc_html( $kaart->nummer ); ?></strong> ontvangen. Je hoort van ons zodra we ermee aan de slag gaan. In het portaal zie je steeds waar het staat.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 28px;background:#F5F3EB;border-radius:8px;">
	<tr><td style="padding:16px 18px 4px;font-weight:700;"><?php echo esc_html( $kaart->titel ); ?></td></tr>
	<?php foreach ( $rijen as $label => $waarde ) : ?>
	<tr><td style="padding:6px 18px;font-size:14px;line-height:1.5;"><span style="color:#5B6B68;"><?php echo esc_html( $label ); ?>:</span> <?php echo nl2br( esc_html( wp_trim_words( $waarde, 60 ) ) ); ?></td></tr>
	<?php endforeach; ?>
	<tr><td style="padding:0 0 12px;"></td></tr>
</table>
<p style="margin:0 0 28px;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#C94A28;color:#FFFFFF;text-decoration:none;font-weight:600;padding:14px 24px;border-radius:999px;">Bekijk je ticket</a></p>
<p style="margin:0;font-size:13px;color:#5B6B68;">Ligt je hele site plat? Bel ons dan direct op <?php echo esc_html( (string) get_option( 'mrw_portaal_telefoon', '085 004 3397' ) ); ?>.</p>
