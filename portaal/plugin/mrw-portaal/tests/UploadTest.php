<?php
namespace MrwPortaal\Tests;

use MrwPortaal\Install\Roles;
use MrwPortaal\Services\Bestanden;

final class UploadTest extends TestCase {

	private function als_klant(): array {
		$a = $this->klant( 'Bakkerij A' );
		wp_set_current_user( $a['user']->ID );
		return $a;
	}

	public function test_png_wordt_privé_opgeslagen_met_willekeurige_naam(): void {
		$this->als_klant();
		$res = $this->upload( 'bestelling.png', $this->png() );
		$this->assertSame( 201, $res->get_status(), wp_json_encode( $res->get_data() ) );
		$data = $res->get_data();
		$this->assertSame( 'bestelling.png', $data['naam'] );
		$this->assertSame( 'image/png', $data['mime'] );

		$lever = $this->rest( 'GET', '/bijlagen/' . $data['id'] )->get_data();
		$this->assertFileExists( $lever['pad'] );
		$this->assertStringNotContainsString( 'bestelling', $lever['pad'] );
		$this->assertTrue( $lever['inline'] );
		unlink( $lever['pad'] );
	}

	public function test_svg_ook_vermomd_als_png_geweigerd(): void {
		$this->als_klant();
		$svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
		$this->assertSame( 400, $this->upload( 'logo.svg', $svg )->get_status() );
		$res = $this->upload( 'logo.png', $svg );
		$this->assertSame( 400, $res->get_status() );
		$this->assertSame( 'mrw_bestand_geweigerd', $res->get_data()['code'] );
	}

	public function test_exe_en_php_geweigerd(): void {
		$this->als_klant();
		$this->assertSame( 400, $this->upload( 'setup.exe', "MZ\x90\x00" . str_repeat( "\0", 64 ) )->get_status() );
		$this->assertSame( 400, $this->upload( 'foto.jpg', '<?php echo 1;' )->get_status() );
		$this->assertSame( 400, $this->upload( 'foto.php.png', '<?php echo 1;' )->get_status() );
	}

	public function test_groter_dan_25_mb_geweigerd(): void {
		$pad = wp_tempnam( 'mrw-groot' );
		$fh  = fopen( $pad, 'w' );
		fwrite( $fh, $this->png() );
		ftruncate( $fh, 26 * 1024 * 1024 );
		fclose( $fh );
		$res = Bestanden::sla_op( $pad, 'groot.png', false );
		unlink( $pad );
		$this->assertWPError( $res );
		$this->assertStringContainsString( '25 MB', $res->get_error_message() );
	}

	public function test_nep_docx_geweigerd(): void {
		$this->als_klant();
		$zip = new \ZipArchive();
		$pad = wp_tempnam( 'mrw-zip' ) . '.zip';
		$zip->open( $pad, \ZipArchive::CREATE );
		$zip->addFromString( 'virus.js', 'x' );
		$zip->close();
		$this->assertSame( 400, $this->upload( 'offerte.docx', (string) file_get_contents( $pad ) )->get_status() );
		unlink( $pad );
	}

	public function test_concept_alleen_voor_uploader(): void {
		$this->als_klant();
		$id = $this->upload( 'a.png', $this->png() )->get_data()['id'];
		$b  = $this->klant( 'Garage B' );
		wp_set_current_user( $b['user']->ID );
		$this->assertSame( 404, $this->rest( 'GET', "/bijlagen/$id" )->get_status() );
		$this->assertSame( 404, $this->rest( 'DELETE', "/bijlagen/$id" )->get_status() );
	}

	public function test_eigen_concept_verwijderen(): void {
		$this->als_klant();
		$id  = $this->upload( 'a.png', $this->png() )->get_data()['id'];
		$pad = $this->rest( 'GET', "/bijlagen/$id" )->get_data()['pad'];
		$this->assertSame( 204, $this->rest( 'DELETE', "/bijlagen/$id" )->get_status() );
		$this->assertFileDoesNotExist( $pad );
	}

	public function test_bezoeker_kan_niet_uploaden(): void {
		$this->assertSame( 401, $this->upload( 'a.png', $this->png() )->get_status() );
		wp_set_current_user( $this->gebruiker( Roles::BRIEFING )->ID );
		$this->assertSame( 403, $this->upload( 'a.png', $this->png() )->get_status() );
	}

	private function assertWPError( $ding ): void {
		$this->assertInstanceOf( \WP_Error::class, $ding );
	}
}
