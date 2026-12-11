import { describe, expect, it } from 'vitest';
/**
 * Same expectations as tests/php/PaletteTest.php, from the shared fixture.
 */
import fixture from '../../tests/fixtures/palette.json';
import { accessible, contrast, normalize, ratioLabel, tokens } from './palette';

describe( 'palette', () => {
	it.each( fixture.tokens )(
		'tokens for $primary on $sidebar match PHP',
		( c ) => {
			expect( tokens( c.primary, c.sidebar ) ).toEqual( c.expected );
		}
	);

	it.each( fixture.contrast )( 'contrast $a / $b matches PHP', ( c ) => {
		expect( contrast( c.a, c.b ) ).toBeCloseTo( c.expected, 2 );
	} );

	it.each( fixture.accessible )( 'accessible($input) matches PHP', ( c ) => {
		expect( accessible( c.input ) ).toBe( c.expected );
	} );

	it.each( fixture.normalize )( 'normalize("$input") matches PHP', ( c ) => {
		expect( normalize( c.input ) ).toBe( c.expected );
	} );

	it( 'formats ratios like the design, rounded down', () => {
		expect( ratioLabel( 7.49 ) ).toBe( '7.4:1' );
		expect( ratioLabel( 4.5 ) ).toBe( '4.5:1' );
		expect( ratioLabel( 21 ) ).toBe( '21.0:1' );
	} );
} );
