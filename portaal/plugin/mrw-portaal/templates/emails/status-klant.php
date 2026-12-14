<?php
/**
 * Statuswissel door het team: "Wacht op jou" of "Opgelost" (PLAN.md §14). Zonder termijnen.
 *
 * @var string $naam
 * @var object $kaart
 * @var string $status
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;
$wacht = 'wacht_op_klant' === $status;
?>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:24px;font-weight:700;line-height:1.25;">Hoi <?php echo esc_html( $naam ); ?>,</p>
<?php if ( $wacht ) : ?>
	<p style="margin:0 0 24px;">Voor je ticket “<?php echo esc_html( $kaart->titel ); ?>” (<span style="font-family:'Geist Mono',Consolas,monospace;"><?php echo esc_html( $kaart->nummer ); ?></span>) hebben we iets van je nodig. In het ticket staat wat.</p>
	<p style="margin:0 0 20px;padding:11px 16px;border-radius:8px;background:#F6E1D9;color:#A93B1E;font-weight:700;">Wij wachten op jouw antwoord</p>
	<p style="margin:0;"><a href="<?php echo esc_url( $link ); ?>#reageren" style="display:inline-block;background:#C94A28;color:#FFFFFF;text-decoration:none;font-weight:600;padding:14px 24px;border-radius:999px;">Bekijk en reageer</a></p>
<?php else : ?>
	<p style="margin:0 0 24px;">Je ticket “<?php echo esc_html( $kaart->titel ); ?>” (<span style="font-family:'Geist Mono',Consolas,monospace;"><?php echo esc_html( $kaart->nummer ); ?></span>) is opgelost. Wil je even kijken of alles goed werkt? Klopt er toch iets niet, reageer dan in het ticket: dan pakken we het weer op.</p>
	<p style="margin:0;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#0D3B3B;color:#F5F3EB;text-decoration:none;font-weight:600;padding:14px 24px;border-radius:999px;">Bekijk je ticket</a></p>
<?php endif; ?>
