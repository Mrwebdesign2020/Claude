<?php
/**
 * Melding aan een teamlid: de timer loopt al meer dan 4 uur (PLAN.md §9).
 *
 * @var string $naam
 * @var array  $timer
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;
?>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:22px;font-weight:700;line-height:1.25;">Hoi <?php echo esc_html( $naam ); ?>,</p>
<p style="margin:0 0 16px;">Je timer loopt sinds <?php echo esc_html( $timer['start_uur'] ); ?> op <strong><?php echo esc_html( $timer['nummer'] . ' · ' . $timer['titel'] ); ?></strong>. Loopt hij nog terecht?</p>
<p style="margin:0 0 24px;color:#5B6B68;">Vergeten te stoppen? Stop hem en pas de tijd aan voordat je opslaat.</p>
<p style="margin:0;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;padding:14px 24px;border-radius:999px;background:#0D3B3B;color:#F5F3EB;font-weight:700;text-decoration:none;">Naar de kaart</a></p>
