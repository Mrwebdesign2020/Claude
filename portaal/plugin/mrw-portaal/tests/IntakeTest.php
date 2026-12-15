<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Intake;

/** 0.20.0 — Slimme intake: regels die een nieuw ticket vooraf invullen, vóór het versturen. */
final class IntakeTest extends TestCase {

	/** Dinsdag 15 december 2026, 10:00 Amsterdam. */
	private function nu(): \DateTimeImmutable {
		return new \DateTimeImmutable( '2026-12-15 10:00:00', new \DateTimeZone( 'Europe/Amsterdam' ) );
	}

	private function sites(): array {
		return array( (object) array( 'id' => 11, 'domein' => 'bakkerijjansen.nl' ), (object) array( 'id' => 12, 'domein' => 'www.jansen-webshop.nl' ) );
	}

	private function waarden( array $res ): array {
		return array_map( static fn( $v ) => $v['waarde'], $res['voorstellen'] );
	}

	public function test_storing_vult_lege_velden_in(): void {
		$res = Intake::analyseer(
			array(
				'type'   => 'storing',
				'velden' => array( 'wat_gebeurt' => 'Sinds gisteren kunnen klanten niet meer afrekenen op https://www.jansen-webshop.nl/afrekenen?stap=2. Op mijn iPhone krijg ik een foutmelding.' ),
			),
			$this->sites(),
			$this->nu()
		);
		$w = $this->waarden( $res );
		$this->assertSame( 12, $w['website'], 'de link wijst naar de tweede site' );
		$this->assertSame( 'jansen-webshop.nl/afrekenen?stap=2', $w['pagina'] );
		$this->assertSame( 'Gisteren', $w['sinds'] );
		$this->assertSame( 'mobiel', $w['apparaat'] );
		$this->assertSame( 'alles_stil', $w['last'] );
		$this->assertStringStartsWith( 'Sinds gisteren kunnen klanten', $w['titel'] );
		$this->assertNull( $res['type'], 'storing blijft storing' );

		$sleutels = array_column( $res['vragen'], 'sleutel' );
		$this->assertSame( array( 'foutmelding', 'screenshot', 'bestelling' ), $sleutels, 'hooguit drie, in volgorde van belang' );
		$this->assertFalse( $res['vragen'][1]['antwoord'], 'screenshot: naar het veld, geen tekstvak' );
		$this->assertSame( 'bijlagen', $res['vragen'][1]['veld'] );
	}

	public function test_overschrijft_niets_wat_de_klant_invulde(): void {
		$res = Intake::analyseer(
			array(
				'type'       => 'storing',
				'website_id' => 11,
				'titel'      => 'Eigen titel',
				'velden'     => array( 'wat_gebeurt' => 'Vanochtend op de laptop: bakkerijjansen.nl/contact geeft een wit scherm', 'pagina' => 'eigen', 'sinds' => 'Weet ik niet', 'apparaat' => 'alle', 'last' => 'deel' ),
				'bijlagen'   => 2,
			),
			$this->sites(),
			$this->nu()
		);
		$this->assertSame( array(), $res['voorstellen'] );
		$this->assertNotContains( 'screenshot', array_column( $res['vragen'], 'sleutel' ), 'er zit al een bijlage bij' );
	}

	public function test_sinds_dagnaam_en_langer(): void {
		$opties = Intake::sinds_opties( $this->nu() );
		$this->assertSame( 'Zaterdag 12 december', $opties[3] );
		$zat = Intake::analyseer( array( 'type' => 'storing', 'velden' => array( 'wat_gebeurt' => 'Het menu doet het niet sinds zaterdag' ) ), array(), $this->nu() );
		$this->assertSame( 'Zaterdag 12 december', $zat['voorstellen']['sinds']['waarde'] );
		$lang = Intake::analyseer( array( 'type' => 'storing', 'velden' => array( 'wat_gebeurt' => 'Al weken komt het formulier niet aan' ) ), array(), $this->nu() );
		$this->assertSame( 'Langer dan een week', $lang['voorstellen']['sinds']['waarde'] );
		$this->assertContains( 'mail', array_column( $lang['vragen'], 'sleutel' ) );
	}

	public function test_cosmetisch_en_computer(): void {
		$res = Intake::analyseer( array( 'type' => 'storing', 'velden' => array( 'wat_gebeurt' => 'Op mijn laptop staat de knop scheef en de kleur klopt niet' ) ), array(), $this->nu() );
		$this->assertSame( 'cosmetisch', $res['voorstellen']['last']['waarde'] );
		$this->assertSame( 'computer', $res['voorstellen']['apparaat']['waarde'] );
	}

	public function test_type_hint(): void {
		$vraag = Intake::analyseer( array( 'type' => 'vraag', 'velden' => array( 'vraag' => 'Het contactformulier werkt niet meer, ik krijg niks binnen' ) ), array(), $this->nu() );
		$this->assertSame( 'storing', $vraag['type']['naar'] );
		$hoe = Intake::analyseer( array( 'type' => 'vraag', 'velden' => array( 'vraag' => 'Hoe kan ik zelf een foto vervangen als het uploaden niet lukt?' ) ), array(), $this->nu() );
		$this->assertNull( $hoe['type'], 'een hoe-vraag blijft een vraag' );
		$wijz = Intake::analyseer( array( 'type' => 'storing', 'velden' => array( 'wat_gebeurt' => 'Graag de openingstijden aanpassen voor de feestdagen' ) ), array(), $this->nu() );
		$this->assertSame( 'wijziging', $wijz['type']['naar'] );
	}

	public function test_deadline_en_vragen_bij_wijziging_en_verzoek(): void {
		$w = Intake::analyseer( array( 'type' => 'wijziging', 'velden' => array( 'wat_veranderen' => 'Nieuwe openingstijden en een nieuwe foto op de homepage, graag voor 24 december' ) ), array(), $this->nu() );
		$this->assertSame( '2026-12-24', $w['voorstellen']['deadline']['waarde'] );
		$this->assertSame( 'nieuwe_inhoud', $w['vragen'][0]['sleutel'] );

		$morgen = Intake::analyseer( array( 'type' => 'verzoek', 'velden' => array( 'doel' => 'Een nieuwsbrief-aanmelding, uiterlijk vrijdag' ) ), array(), $this->nu() );
		$this->assertSame( '2026-12-18', $morgen['voorstellen']['deadline']['waarde'] );
		$this->assertSame( array( 'waarom', 'voorbeelden' ), array_column( $morgen['vragen'], 'sleutel' ), 'deadline staat er al' );

		$voorbij = Intake::analyseer( array( 'type' => 'verzoek', 'velden' => array( 'doel' => 'Een blog toevoegen aan de site voor 3-1' ) ), array(), $this->nu() );
		$this->assertSame( '2027-01-03', $voorbij['voorstellen']['deadline']['waarde'], 'een datum die dit jaar al voorbij is, valt volgend jaar' );
	}

	public function test_te_kort_of_onbekend_type_geeft_niets(): void {
		$this->assertSame( array(), Intake::analyseer( array( 'type' => 'storing', 'velden' => array( 'wat_gebeurt' => 'kapot' ) ) )['vragen'] );
		$this->assertSame( array(), Intake::analyseer( array( 'type' => 'onzin', 'velden' => array() ) )['voorstellen'] );
		$this->assertSame( array(), Intake::links( 'Zie logo.png en versie 1.2' ) );
	}

	public function test_rest_en_aanvullingen_bij_indienen(): void {
		$a = $this->klant( 'Bakkerij Intake' );
		$this->website( $a['klant_id'], 'bakkerij-intake.nl' );
		$this->vang_mail();

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'POST', '/tickets/intake', array( 'type' => 'storing' ) )->get_status() );
		wp_set_current_user( $this->gebruiker( Roles::MEDEWERKER )->ID );
		$this->assertSame( 403, $this->rest( 'POST', '/tickets/intake', array( 'type' => 'storing' ) )->get_status() );

		wp_set_current_user( $a['user']->ID );
		$res = $this->rest( 'POST', '/tickets/intake', array( 'type' => 'storing', 'velden' => array( 'wat_gebeurt' => 'Vandaag geeft bakkerij-intake.nl/winkel een foutmelding' ) ) );
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( 'bakkerij-intake.nl/winkel', $res->get_data()['voorstellen']['pagina']['waarde'] );
		$this->assertArrayNotHasKey( 'website', $res->get_data()['voorstellen'], 'één site: niets te kiezen' );

		$res = $this->rest(
			'POST',
			'/tickets',
			array(
				'type'         => 'storing',
				'titel'        => 'Winkel geeft foutmelding',
				'velden'       => array( 'pagina' => 'bakkerij-intake.nl/winkel', 'wat_gebeurt' => 'Foutmelding', 'verwacht' => 'De winkel', 'last' => 'deel' ),
				'aanvullingen' => array(
					array( 'vraag' => 'Welke foutmelding zie je precies?', 'antwoord' => "Error 500\n<script>x</script>" ),
					array( 'vraag' => 'Leeg', 'antwoord' => '  ' ),
					'onzin',
					array( 'vraag' => 'V3', 'antwoord' => 'a' ),
					array( 'vraag' => 'V4', 'antwoord' => 'b' ),
					array( 'vraag' => 'V5', 'antwoord' => 'c' ),
					array( 'vraag' => 'V6', 'antwoord' => 'd' ),
					array( 'vraag' => 'V7', 'antwoord' => 'e' ),
				),
			)
		);
		$this->assertSame( 201, $res->get_status() );
		$kaart = KaartRepository::vind_nummer_voor( $a['user'], $res->get_data()['nummer'] );
		$velden = json_decode( $kaart->velden, true );
		$this->assertCount( 5, $velden['aanvullingen'], 'lege en ongeldige overgeslagen, hooguit vijf' );
		$this->assertSame( 'Error 500', $velden['aanvullingen'][0]['antwoord'] );
		$this->assertStringContainsString( '<strong>Welke foutmelding zie je precies?</strong><br>Error 500', $kaart->omschrijving );
		$this->assertStringNotContainsString( '<script', $kaart->omschrijving );
	}
}
