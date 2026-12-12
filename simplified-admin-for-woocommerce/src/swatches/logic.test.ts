import { describe, expect, it } from 'vitest';
import {
	availableWith,
	format,
	inStockValues,
	listJoin,
	matches,
	onlyChoice,
	readUrl,
	shortName,
	status,
	writeUrl,
	type Variant,
} from './logic';

const C = 'attribute_pa_color';
const S = 'attribute_pa_size';

const v = ( color: string, size: string, s = true ): Variant => ( {
	a: { [ C ]: color, [ S ]: size },
	s,
} );

// Sand is sold out in M and XL; there is no White / XL.
const variants: Variant[] = [
	v( 'black', 's' ),
	v( 'black', 'm' ),
	v( 'black', 'l' ),
	v( 'black', 'xl' ),
	v( 'white', 's' ),
	v( 'white', 'm' ),
	v( 'white', 'l' ),
	v( 'sand', 's' ),
	v( 'sand', 'm', false ),
	v( 'sand', 'l' ),
	v( 'sand', 'xl', false ),
];

describe( 'matches', () => {
	it( 'ignores empty choices and "any" values', () => {
		expect(
			matches( v( 'black', 's' ), { [ C ]: 'black', [ S ]: '' } )
		).toBe( true );
		expect(
			matches( { a: { [ C ]: '' }, s: true }, { [ C ]: 'sand' } )
		).toBe( true );
		expect( matches( v( 'black', 's' ), { [ C ]: 'white' } ) ).toBe(
			false
		);
	} );
} );

describe( 'status', () => {
	it( 'tells in stock, sold out and not offered apart', () => {
		expect( status( variants, { [ C ]: 'sand' }, S, 'l' ) ).toBe( 'in' );
		expect( status( variants, { [ C ]: 'sand' }, S, 'm' ) ).toBe( 'out' );
		expect( status( variants, { [ C ]: 'white' }, S, 'xl' ) ).toBe(
			'none'
		);
	} );

	it( 'replaces the value of the same field', () => {
		expect(
			status( variants, { [ C ]: 'white', [ S ]: 'xl' }, C, 'black' )
		).toBe( 'in' );
	} );

	it( 'counts a colour as sold out only when every size is', () => {
		const allOut = [ v( 'olive', 's', false ), v( 'olive', 'm', false ) ];
		expect( status( allOut, {}, C, 'olive' ) ).toBe( 'out' );
		expect( status( variants, {}, C, 'sand' ) ).toBe( 'in' );
	} );
} );

describe( 'pre-selection', () => {
	it( 'chooses a colour only when it is the only one in stock', () => {
		expect(
			inStockValues( variants, C, [ 'black', 'white', 'sand' ] )
		).toEqual( [ 'black', 'white', 'sand' ] );
		expect( onlyChoice( variants, C, [ 'black', 'white', 'sand' ] ) ).toBe(
			null
		);
		const one = [ v( 'black', 's', false ), v( 'sand', 's' ) ];
		expect( onlyChoice( one, C, [ 'black', 'sand' ] ) ).toBe( 'sand' );
	} );
} );

describe( 'availableWith', () => {
	it( 'lists the colours a sold-out size comes in', () => {
		expect(
			availableWith( variants, {}, S, 'm', C, [
				'black',
				'white',
				'sand',
			] )
		).toEqual( [ 'black', 'white' ] );
		expect(
			availableWith( variants, {}, S, 'xl', C, [
				'black',
				'white',
				'sand',
			] )
		).toEqual( [ 'black' ] );
	} );
} );

describe( 'text helpers', () => {
	it( 'joins lists the way people write them', () => {
		expect( listJoin( [], 'and' ) ).toBe( '' );
		expect( listJoin( [ 'M' ], 'and' ) ).toBe( 'M' );
		expect( listJoin( [ 'M', 'XL' ], 'and' ) ).toBe( 'M and XL' );
		expect( listJoin( [ 'S', 'M', 'XL' ], 'en' ) ).toBe( 'S, M en XL' );
	} );

	it( 'fills placeholders like sprintf', () => {
		expect( format( '%s · in stock', 'White' ) ).toBe( 'White · in stock' );
		expect( format( 'Only %1$d left in %2$s', 3, 'Sand / L' ) ).toBe(
			'Only 3 left in Sand / L'
		);
		expect( format( '%2$s, %1$s', 'a', 'b' ) ).toBe( 'b, a' );
	} );
} );

describe( 'URLs', () => {
	const fields = { [ C ]: [ 'black', 'sand' ], [ S ]: [ 's', 'l' ] };

	it( 'uses short names unless WordPress uses the name', () => {
		expect( shortName( C ) ).toBe( 'color' );
		expect( shortName( 'attribute_material' ) ).toBe( 'material' );
		expect( shortName( 'attribute_pa_name', [ 'name' ] ) ).toBe(
			'attribute_pa_name'
		);
	} );

	it( 'reads choices from the URL, ignoring unknown values and case', () => {
		expect(
			readUrl( '?color=Sand&size=xxl&utm_source=ad', fields )
		).toEqual( { [ C ]: 'sand' } );
		expect( readUrl( `?${ S }=l`, fields ) ).toEqual( { [ S ]: 'l' } );
	} );

	it( 'writes choices and keeps other parameters', () => {
		expect(
			writeUrl( '?utm_source=ad', { [ C ]: 'sand', [ S ]: 'l' } )
		).toBe( '?utm_source=ad&color=sand&size=l' );
		expect(
			writeUrl( '?color=sand&size=l', { [ C ]: 'sand', [ S ]: '' } )
		).toBe( '?color=sand' );
		expect( writeUrl( '?color=sand', { [ C ]: '' } ) ).toBe( '' );
	} );
} );
