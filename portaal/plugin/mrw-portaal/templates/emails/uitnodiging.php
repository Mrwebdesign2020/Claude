<?php
/**
 * Uitnodiging voor een nieuwe contactpersoon (T9 / T11). Bevat geen inlogtoken.
 *
 * @var string $naam
 * @var string $door
 * @var string $klant
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;
?>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:24px;font-weight:700;line-height:1.25;"><?php echo $naam ? 'Hoi ' . esc_html( $naam ) . ', welkom' : 'Welkom'; ?> bij het portaal</p>
<p style="margin:0 0 16px;"><?php echo esc_html( $door ); ?> van Mr. Webdesign heeft je toegang gegeven tot het portaal van <?php echo esc_html( $klant ); ?>.</p>
<p style="margin:0 0 24px;">Hier geef je wijzigingen en problemen door, met screenshots erbij, en volg je wat we ermee doen. Je hebt geen wachtwoord nodig: je vraagt steeds een inloglink aan met je e-mailadres.</p>
<p style="margin:0 0 28px;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#C94A28;color:#FFFFFF;text-decoration:none;font-weight:600;padding:14px 24px;border-radius:999px;">Naar het portaal</a></p>
<p style="margin:0;font-size:13px;color:#5B6B68;">Klik je op de knop, dan staat je e-mailadres al ingevuld. Je krijgt daarna een inloglink in je mailbox.</p>
