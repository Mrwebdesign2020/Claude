<?php
/**
 * E3 — Inloglink.
 *
 * @var string $naam
 * @var string $link
 * @var string $code
 * @var int    $minuten
 */
defined( 'ABSPATH' ) || exit;
?>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:24px;font-weight:700;line-height:1.25;">Hoi <?php echo esc_html( $naam ); ?>, hier is je inloglink</p>
<p style="margin:0 0 24px;">Klik op de knop om in te loggen. De link werkt <?php echo (int) $minuten; ?> minuten en één keer.</p>
<p style="margin:0 0 28px;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#C94A28;color:#FFFFFF;text-decoration:none;font-weight:600;padding:14px 24px;border-radius:999px;">Inloggen</a></p>
<p style="margin:0 0 8px;color:#5B6B68;">Lees je deze mail op een ander apparaat? Vul dan deze code in:</p>
<p style="margin:0 0 24px;font-family:'Geist Mono',Consolas,monospace;font-size:28px;letter-spacing:6px;font-weight:600;"><?php echo esc_html( substr( $code, 0, 3 ) . ' ' . substr( $code, 3 ) ); ?></p>
<p style="margin:0;font-size:13px;color:#5B6B68;">Heb je niet om deze link gevraagd? Dan kun je deze mail negeren. Er gebeurt niets met je account.</p>
