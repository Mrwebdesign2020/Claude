<?php
/**
 * Palette tests. The expectations live in tests/fixtures/palette.json, which
 * src/lib/palette.test.ts also uses, so PHP and the live preview agree.
 *
 * @package SimplifiedAdmin
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SimplifiedAdmin\Palette;

final class PaletteTest extends TestCase {

	private static function fixture(): array {
		return json_decode( (string) file_get_contents( __DIR__ . '/../fixtures/palette.json' ), true );
	}

	public static function token_cases(): array {
		$cases = array();
		foreach ( self::fixture()['tokens'] as $case ) {
			$cases[ $case['primary'] . ' on ' . $case['sidebar'] ] = array( $case['primary'], $case['sidebar'], $case['expected'] );
		}
		return $cases;
	}

	#[DataProvider( 'token_cases' )]
	public function test_tokens( string $primary, string $sidebar, array $expected ): void {
		$this->assertSame( $expected, Palette::tokens( $primary, $sidebar ) );
	}

	public function test_contrast_matches_fixture(): void {
		foreach ( self::fixture()['contrast'] as $case ) {
			$this->assertEqualsWithDelta( $case['expected'], Palette::contrast( $case['a'], $case['b'] ), 0.005 );
		}
	}

	public function test_accessible_matches_fixture(): void {
		foreach ( self::fixture()['accessible'] as $case ) {
			$this->assertSame( $case['expected'], Palette::accessible( $case['input'] ) );
		}
	}

	public function test_normalize_matches_fixture(): void {
		foreach ( self::fixture()['normalize'] as $case ) {
			$this->assertSame( $case['expected'], Palette::normalize( $case['input'] ) );
		}
	}

	public function test_wordpress_defaults_are_unchanged(): void {
		$tokens = Palette::tokens( Palette::DEFAULT_PRIMARY, Palette::DEFAULT_SIDEBAR );
		$this->assertSame( '#135E96', $tokens['brand-dark'] );
		$this->assertSame( '#2C3338', $tokens['sidebar-sub'] );
	}

	public function test_accessible_colours_pass_aa_on_white(): void {
		foreach ( array( '#9EBAA0', '#C7A589', '#FFFF00', '#EEEEEE' ) as $color ) {
			$this->assertGreaterThanOrEqual( 4.5, Palette::contrast( Palette::accessible( $color ), '#FFFFFF' ), $color );
		}
	}

	public function test_light_primary_gets_dark_text(): void {
		$this->assertSame( '#1D2327', Palette::tokens( '#9EBAA0', '#1D2327' )['on-brand'] );
	}

	public function test_menu_text_is_readable_when_possible(): void {
		foreach ( array( '#000000', '#1E2522', '#738E96', '#F5F5F5', '#FFFFFF' ) as $sidebar ) {
			$text = Palette::menu_text( $sidebar );
			$this->assertGreaterThanOrEqual( 4.5, Palette::contrast( $sidebar, $text ), $sidebar );
		}
	}

	public function test_mid_tone_menu_gets_the_best_text_and_a_darker_suggestion(): void {
		// No text colour reaches 4.5:1 on this red: pick the best one, and the
		// settings screen suggests a darker menu background.
		$text = Palette::menu_text( '#E14D43' );
		$this->assertSame( '#1D2327', $text );
		$this->assertGreaterThan( Palette::contrast( '#E14D43', '#FFFFFF' ), Palette::contrast( '#E14D43', $text ) );
		$this->assertGreaterThanOrEqual( 4.5, Palette::contrast( Palette::accessible( '#E14D43' ), '#FFFFFF' ) );
	}

	public function test_invalid_input_falls_back_to_defaults(): void {
		$this->assertSame(
			Palette::tokens( Palette::DEFAULT_PRIMARY, Palette::DEFAULT_SIDEBAR ),
			Palette::tokens( 'not-a-colour', 'javascript:alert(1)' )
		);
	}
}
