<?php
/**
 * E4 — Ochtendbriefing (Figma E4). Dezelfde inhoud als /team/briefing; voorstellen overnemen gebeurt in het portaal.
 *
 * @var string $naam
 * @var string $datum
 * @var string $html          Veilige HTML uit Briefing::html().
 * @var array  $samenvatting  Tellers per prioriteit.
 * @var string $link
 */
defined( 'ABSPATH' ) || exit;

$stijl = array(
	'<h2>' => '<h2 style="margin:24px 0 8px;font-family:\'Hanken Grotesk\',Arial,sans-serif;font-size:13px;letter-spacing:.06em;color:#5B6B68;font-weight:700;">',
	'<h3>' => '<h3 style="margin:18px 0 6px;font-family:\'Hanken Grotesk\',Arial,sans-serif;font-size:16px;color:#0D3B3B;">',
	'<h4>' => '<h4 style="margin:14px 0 4px;font-size:15px;color:#0D3B3B;">',
	'<p>'  => '<p style="margin:0 0 10px;">',
	'<ul>' => '<ul style="margin:0 0 12px;padding-left:20px;">',
	'<ol>' => '<ol style="margin:0 0 12px;padding-left:20px;">',
	'<li>' => '<li style="margin:0 0 8px;">',
	'<a '  => '<a style="color:#0D3B3B;font-weight:600;" ',
	'<code>' => '<code style="font-family:\'Geist Mono\',Consolas,monospace;font-size:13px;background:#ECE9DE;padding:1px 4px;border-radius:4px;">',
);
$kleur = array( 'P1' => array( '#F6E1D9', '#A93B1E' ), 'P2' => array( '#FBF0D9', '#8A560B' ), 'P3' => array( '#E4EDE9', '#0D3B3B' ), 'P4' => array( '#ECE9DE', '#5B6B68' ) );
?>
<p style="margin:0 0 4px;font-family:'Hanken Grotesk',Arial,sans-serif;font-size:24px;font-weight:700;line-height:1.25;">Goedemorgen <?php echo esc_html( $naam ); ?></p>
<p style="margin:0 0 20px;color:#5B6B68;">Briefing <?php echo esc_html( \MrwPortaal\Services\Tijd::datum( $datum ) ); ?></p>
<?php if ( array_intersect_key( $samenvatting, $kleur ) ) : ?>
	<p style="margin:0 0 20px;">
		<?php foreach ( $kleur as $p => $k ) : ?>
			<?php if ( ! empty( $samenvatting[ $p ] ) ) : ?>
				<span style="display:inline-block;margin:0 6px 6px 0;padding:4px 10px;border-radius:999px;background:<?php echo esc_attr( $k[0] ); ?>;color:<?php echo esc_attr( $k[1] ); ?>;font-weight:700;font-size:13px;"><?php echo esc_html( $p . ' · ' . (int) $samenvatting[ $p ] ); ?></span>
			<?php endif; ?>
		<?php endforeach; ?>
	</p>
<?php endif; ?>
<?php echo strtr( $html, $stijl ); // phpcs:ignore WordPress.Security.EscapeOutput -- Briefing::html escapet alles. ?>
<p style="margin:24px 0 0;"><a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:#0D3B3B;color:#F5F3EB;text-decoration:none;font-weight:600;padding:14px 24px;border-radius:999px;">Open de briefing en neem voorstellen over</a></p>
