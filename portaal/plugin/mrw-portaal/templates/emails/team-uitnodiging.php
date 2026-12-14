<?php
/**
 * T15 — een nieuw teamlid. De link is de wachtwoordlink van WordPress (eenmalig, verloopt na een dag).
 *
 * @var string $naam
 * @var string $door
 * @var string $rol
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;
?>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:24px;font-weight:700;line-height:1.25;">Hoi <?php echo esc_html( $naam ); ?>, welkom in het team</p>
<p style="margin:0 0 16px;"><?php echo esc_html( $door ); ?> heeft een account voor je gemaakt in het portaal, als <?php echo esc_html( strtolower( $rol ) ); ?>.</p>
<p style="margin:0 0 24px;">Kies eerst een wachtwoord. Daarna log je in op de inlogpagina van het portaal met je e-mailadres en dat wachtwoord.</p>
<p style="margin:0 0 28px;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#C94A28;color:#FFFFFF;text-decoration:none;font-weight:600;padding:14px 24px;border-radius:999px;">Wachtwoord kiezen</a></p>
<p style="margin:0;font-size:13px;color:#5B6B68;">Deze link werkt één keer. Verlopen? Vraag de beheerder om een nieuwe link.</p>
