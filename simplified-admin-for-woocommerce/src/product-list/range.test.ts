import { describe, expect, it } from 'vitest';
import { pageRange, parseStock } from './range';

describe( 'pageRange', () => {
	it( 'numbers the rows on a page', () => {
		expect( pageRange( 1, 20, 8 ) ).toEqual( [ 1, 8 ] );
		expect( pageRange( 2, 20, 8 ) ).toEqual( [ 21, 28 ] );
		expect( pageRange( 0, 10, 3 ) ).toEqual( [ 1, 3 ] );
	} );

	it( 'is empty without rows', () => {
		expect( pageRange( 3, 20, 0 ) ).toEqual( [ 0, 0 ] );
	} );
} );

describe( 'parseStock', () => {
	it( 'reads whole numbers', () => {
		expect( parseStock( ' 24 ' ) ).toBe( 24 );
		expect( parseStock( '-2' ) ).toBe( -2 );
	} );

	it( 'stops tracking when empty', () => {
		expect( parseStock( '' ) ).toBeNull();
	} );

	it( 'rejects anything else', () => {
		expect( parseStock( '2.5' ) ).toBeUndefined();
		expect( parseStock( 'ten' ) ).toBeUndefined();
	} );
} );
