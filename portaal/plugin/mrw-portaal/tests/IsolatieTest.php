<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Repositories\BerichtRepository;
use MrwPortaal\Repositories\BijlageRepository;
use MrwPortaal\Repositories\KaartRepository;
use MrwPortaal\Services\Rechten;

/**
 * BLOKKEREND (BOUWPLAN.md §11): klant A kan niets van klant B zien,
 * en een klant ziet nooit interne berichten, bijlagen of velden.
 */
final class IsolatieTest extends TestCase {

	public function test_klant_ziet_geen_kaart_van_andere_klant(): void {
		$a = $this->klant( 'Klant A' );
		$b = $this->klant( 'Klant B' );
		$ticket_b = $this->ticket( $b['klant_id'] );

		$this->assertNull( KaartRepository::vind_voor( $a['user'], (int) $ticket_b->id ) );
		$this->assertNull( KaartRepository::vind_nummer_voor( $a['user'], $ticket_b->nummer ) );
		$this->assertNotNull( KaartRepository::vind_voor( $b['user'], (int) $ticket_b->id ) );
	}

	public function test_lijst_bevat_alleen_eigen_kaarten(): void {
		$a = $this->klant( 'Klant A' );
		$b = $this->klant( 'Klant B' );
		$this->ticket( $a['klant_id'], 'Van A' );
		$this->ticket( $b['klant_id'], 'Van B' );

		$titels = wp_list_pluck( KaartRepository::lijst_voor( $a['user'] ), 'titel' );
		$this->assertContains( 'Van A', $titels );
		$this->assertNotContains( 'Van B', $titels );
	}

	public function test_klant_ziet_geen_leads_en_geen_verborgen_projecten(): void {
		$a = $this->klant( 'Klant A' );
		$verborgen = KaartRepository::maak( array_merge( $this->kolom( 'projecten', 'bouw' ), array( 'type' => 'project', 'klant_id' => $a['klant_id'], 'titel' => 'Verborgen' ) ) );
		$zichtbaar = KaartRepository::maak( array_merge( $this->kolom( 'projecten', 'bouw' ), array( 'type' => 'project', 'klant_id' => $a['klant_id'], 'titel' => 'Zichtbaar', 'zichtbaar_voor_klant' => 1 ) ) );
		$lead      = KaartRepository::maak( array_merge( $this->kolom( 'leads', 'nieuw_binnen' ), array( 'type' => 'lead', 'klant_id' => $a['klant_id'], 'titel' => 'Lead' ) ) );

		$this->assertNull( KaartRepository::vind_voor( $a['user'], $verborgen ) );
		$this->assertNotNull( KaartRepository::vind_voor( $a['user'], $zichtbaar ) );
		$this->assertNull( KaartRepository::vind_voor( $a['user'], $lead ) );
	}

	public function test_klant_ziet_geen_interne_berichten_en_geen_berichten_van_ander(): void {
		$a  = $this->klant( 'Klant A' );
		$b  = $this->klant( 'Klant B' );
		$mw = $this->gebruiker( Roles::MEDEWERKER );
		$t  = $this->ticket( $a['klant_id'] );

		$klantbericht  = BerichtRepository::maak( (int) $t->id, $mw->ID, 'Voor de klant', 'klant' );
		$internbericht = BerichtRepository::maak( (int) $t->id, $mw->ID, 'Alleen team', 'intern' );

		$this->assertSame( array( 'Voor de klant' ), wp_list_pluck( BerichtRepository::voor_kaart( $a['user'], (int) $t->id ), 'inhoud' ) );
		$this->assertNull( BerichtRepository::vind_voor( $a['user'], $internbericht ) );
		$this->assertSame( array(), BerichtRepository::voor_kaart( $b['user'], (int) $t->id ) );
		$this->assertNull( BerichtRepository::vind_voor( $b['user'], $klantbericht ) );
		$this->assertCount( 2, BerichtRepository::voor_kaart( $mw, (int) $t->id ) );
	}

	public function test_bijlagen_volgen_kaart_en_zichtbaarheid(): void {
		$a  = $this->klant( 'Klant A' );
		$b  = $this->klant( 'Klant B' );
		$mw = $this->gebruiker( Roles::MEDEWERKER );
		$t  = $this->ticket( $a['klant_id'] );
		$basis = array( 'kaart_id' => $t->id, 'geupload_door' => $mw->ID, 'bestandsnaam_origineel' => 'x.png', 'opslag_pad' => 'x', 'mime' => 'image/png', 'sha256' => str_repeat( '0', 64 ) );

		$open   = BijlageRepository::maak( $basis + array( 'zichtbaarheid' => 'klant' ) );
		$intern = BijlageRepository::maak( $basis + array( 'zichtbaarheid' => 'intern' ) );
		$concept = BijlageRepository::maak( array_merge( $basis, array( 'kaart_id' => null, 'geupload_door' => $b['user']->ID, 'zichtbaarheid' => 'klant' ) ) );

		$this->assertNotNull( BijlageRepository::vind_voor( $a['user'], $open ) );
		$this->assertNull( BijlageRepository::vind_voor( $a['user'], $intern ) );
		$this->assertNull( BijlageRepository::vind_voor( $b['user'], $open ) );
		$this->assertNull( BijlageRepository::vind_voor( $a['user'], $concept ), 'Conceptbijlage van een ander' );
		$this->assertNotNull( BijlageRepository::vind_voor( $b['user'], $concept ) );
		$this->assertCount( 2, BijlageRepository::voor_kaart( $mw, (int) $t->id ) );
		$this->assertCount( 1, BijlageRepository::voor_kaart( $a['user'], (int) $t->id ) );
	}

	public function test_gebruiker_zonder_klant_of_rol_ziet_niets(): void {
		$a        = $this->klant( 'Klant A' );
		$t        = $this->ticket( $a['klant_id'] );
		$losse    = $this->gebruiker( Roles::KLANT ); // Klantrol, maar aan geen klant gekoppeld.
		$abonnee  = $this->gebruiker( 'subscriber' );

		$this->assertNull( KaartRepository::vind_voor( $losse, (int) $t->id ) );
		$this->assertSame( array(), KaartRepository::lijst_voor( $losse ) );
		$this->assertSame( array(), KaartRepository::lijst_voor( $abonnee ) );
		$this->assertSame( '1=0', Rechten::kaart_filter_sql( $abonnee ) );
	}

	public function test_klant_mag_niet_reageren_op_kaart_van_ander(): void {
		$a = $this->klant( 'Klant A' );
		$b = $this->klant( 'Klant B' );
		$t = $this->ticket( $b['klant_id'] );
		$this->assertFalse( Rechten::mag_reageren( $a['user'], $t ) );
		$this->assertTrue( Rechten::mag_reageren( $b['user'], $t ) );
		$this->assertFalse( Rechten::mag_kaart_bewerken( $b['user'], $t ) );
	}
}
