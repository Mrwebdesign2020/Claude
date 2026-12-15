<?php
/**
 * Weergave Afgerond (T2/T4/T5): kaarten in een eindkolom, nieuwste eerst, met zoeken.
 * Een kaart openen kan gewoon; terugzetten gaat via de status in het paneel.
 *
 * @var array $args a (uit Bord::afgerond), basis (url van het bord), open (nummer), eind (namen van de eindkolommen)
 */
defined( 'ABSPATH' ) || exit;

$a     = $args['a'];
$basis = $args['basis'];
$open  = $args['open'] ?? '';
$q     = $a['q'];
$naar  = static fn( string $url ) => add_query_arg( array_filter( array( 'weergave' => 'afgerond', 'q' => $q ) ), $url );
$aantal = count( $a['kaarten'] );
?>
<section class="afgerond" aria-labelledby="afgerond-titel">
	<div class="afgerond__kop">
		<div>
			<h2 id="afgerond-titel" class="kop-h3">Afgerond</h2>
			<p class="tekst-s secundair">
				<?php
				if ( '' !== $q ) {
					echo esc_html( sprintf( 1 === $aantal ? '%d kaart gevonden voor "%s".' : '%d kaarten gevonden voor "%s".', $aantal, $q ) );
				} else {
					echo esc_html( sprintf( 'Alle kaarten met de status %s, de nieuwste bovenaan.', $args['eind'] ?: 'afgerond' ) );
				}
				if ( $a['meer'] ) {
					echo ' ' . esc_html( sprintf( 'Je ziet de laatste %d. Zoek om oudere te vinden.', \MrwPortaal\Services\Bord::AFGEROND_MAX ) );
				}
				?>
			</p>
		</div>
		<form class="afgerond__zoek" method="get" action="<?php echo esc_url( $basis ); ?>" role="search">
			<input type="hidden" name="weergave" value="afgerond">
			<label class="sr-only" for="afgerond-q">Zoek in afgerond</label>
			<span class="afgerond__veld">
				<?php echo mrw_icoon( 'zoek' ); // phpcs:ignore ?>
				<input id="afgerond-q" type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="Nummer, titel of klant" maxlength="80">
			</span>
			<button type="submit" class="knop knop--secundair">Zoeken</button>
			<?php if ( '' !== $q ) : ?><a class="knop knop--spook" href="<?php echo esc_url( add_query_arg( 'weergave', 'afgerond', $basis ) ); ?>">Wissen</a><?php endif; ?>
		</form>
	</div>

	<?php if ( ! $a['kaarten'] ) : ?>
		<p class="lijst__leeg"><?php echo '' !== $q ? 'Niets gevonden. Probeer een ander woord of een kaartnummer.' : 'Nog niets afgerond.'; ?></p>
	<?php else : ?>
	<div class="lijst">
		<table class="lijst__tabel">
			<thead>
				<tr>
					<th scope="col">Nr</th>
					<th scope="col">Titel · klant</th>
					<th scope="col">Status</th>
					<th scope="col">Wie</th>
					<th scope="col">Afgerond</th>
					<th scope="col" class="lijst__getal">Tijd</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $a['kaarten'] as $c ) : ?>
					<tr class="lijstrij<?php echo $c['nummer'] === $open ? ' lijstrij--open' : ''; ?>" data-nummer="<?php echo esc_attr( $c['nummer'] ); ?>">
						<td class="lijst__nr"><?php echo esc_html( $c['nummer'] ); ?></td>
						<td class="lijst__titel">
							<a href="<?php echo esc_url( $naar( $c['url'] ) ); ?>"><?php echo esc_html( $c['titel'] ); ?></a>
							<?php if ( $c['klant'] ) : ?><span><?php echo esc_html( $c['klant'] ); ?></span><?php endif; ?>
						</td>
						<td><span class="statuspil statuspil--<?php echo esc_attr( $c['status']['sleutel'] ); ?>"><span class="kolom__stip" aria-hidden="true"></span><?php echo esc_html( $c['status']['naam'] ); ?></span></td>
						<td>
							<span class="avatars">
								<?php foreach ( $c['toegewezen'] as $w ) : ?>
									<span class="avatar avatar--klein avatar--team" title="<?php echo esc_attr( $w['naam'] ); ?>"><?php echo esc_html( $w['initialen'] ); ?></span>
								<?php endforeach; ?>
								<?php if ( ! $c['toegewezen'] ) : ?><span class="avatar avatar--klein avatar--leeg" title="Niemand">–</span><?php endif; ?>
							</span>
						</td>
						<td class="lijst__deadline"><?php echo esc_html( $c['afgerond'] ); ?></td>
						<td class="lijst__getal lijst__tijd"><?php echo esc_html( $c['tijd'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>
</section>
