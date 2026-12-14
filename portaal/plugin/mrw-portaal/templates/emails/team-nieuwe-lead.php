<?php
/**
 * Melding aan het team: nieuwe lead via het scanformulier.
 *
 * @var object $kaart
 * @var array  $velden
 * @var string $bron
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;

$regels = array(
	'Naam'      => $velden['naam'] ?? '',
	'Bedrijf'   => $velden['bedrijf'] ?? '',
	'E-mail'    => $velden['email'] ?? '',
	'Telefoon'  => $velden['telefoon'] ?? '',
	'Website'   => $velden['website'] ?? '',
	'Scanscore' => '' === (string) ( $velden['score'] ?? '' ) ? '' : $velden['score'] . '/100',
	'Bron'      => trim( $bron . ( ! empty( $velden['utm'] ) ? ' · ' . $velden['utm'] : '' ), ' ·' ),
);
?>
<p style="margin:0 0 4px;font-family:'Geist Mono',Consolas,monospace;font-size:13px;color:#5B6B68;"><?php echo esc_html( $kaart->nummer . ' · Nieuwe lead' ); ?></p>
<p style="margin:0 0 16px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:22px;font-weight:700;line-height:1.25;"><?php echo esc_html( $kaart->titel ); ?></p>
<?php foreach ( $regels as $label => $waarde ) : ?>
	<?php
	if ( '' === (string) $waarde ) {
		continue;
	}
	?>
<p style="margin:0 0 12px;font-size:14px;"><span style="color:#5B6B68;"><?php echo esc_html( $label ); ?></span><br><?php echo esc_html( (string) $waarde ); ?></p>
<?php endforeach; ?>
<p style="margin:20px 0 0;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#0D3B3B;color:#F5F3EB;text-decoration:none;font-weight:600;padding:12px 20px;border-radius:999px;">Open in het portaal</a></p>
