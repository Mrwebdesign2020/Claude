<?php
/**
 * Basissjabloon voor alle e-mails. Tabellen en inline stijlen voor mailprogramma's.
 *
 * @var string $onderwerp
 * @var string $inhoud
 */
defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html lang="nl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?php echo esc_html( $onderwerp ); ?></title></head>
<body style="margin:0;padding:0;background:#F5F3EB;font-family:Manrope,Arial,sans-serif;color:#0D3B3B;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F3EB;padding:32px 16px;">
<tr><td align="center">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
		<tr><td style="padding:0 0 20px;font-family:'Hanken Grotesk',Arial,sans-serif;font-weight:700;font-size:18px;color:#0D3B3B;">
			<a href="<?php echo esc_url( home_url( '/portaal' ) ); ?>" style="color:#0D3B3B;text-decoration:none;"><img src="<?php echo esc_url( plugins_url( 'assets/email/logo.png', MRW_PORTAAL_BESTAND ) ); ?>" width="193" height="41" alt="Mr. Webdesign" style="display:block;border:0;outline:none;width:193px;height:41px;color:#0D3B3B;font-family:'Hanken Grotesk',Arial,sans-serif;font-weight:700;font-size:18px;"></a>
		</td></tr>
		<tr><td style="background:#FFFFFF;border-radius:12px;padding:32px;font-size:15px;line-height:1.6;">
			<?php echo $inhoud; // phpcs:ignore WordPress.Security.EscapeOutput -- sjablonen escapen zelf. ?>
		</td></tr>
		<tr><td style="padding:20px 4px 0;font-size:12px;line-height:1.5;color:#5B6B68;">
			Je ontvangt deze mail omdat je een account hebt in het portaal van Mr. Webdesign.<br>
			Mr. Webdesign · mrwebdesign.nl
		</td></tr>
	</table>
</td></tr>
</table>
</body>
</html>
