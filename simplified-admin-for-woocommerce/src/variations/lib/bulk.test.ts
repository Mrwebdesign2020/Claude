import { describe, expect, it } from 'vitest';
import {
	adjustPrice,
	badSales,
	bulkStock,
	roundTo95,
	salePrice,
	toPrice,
} from './bulk';
import { blankVariation } from './combine';

const v = ( regular: string, sale = '' ) => ( {
	...blankVariation( { size: 'S' } ),
	regular_price: regular,
	sale_price: sale,
} );

describe( 'adjustPrice', () => {
	it( 'increases by a percentage and rounds to .95 like the design', () => {
		const up = {
			mode: 'increase' as const,
			amount: 10,
			unit: 'percent' as const,
			round95: true,
		};
		expect( adjustPrice( '29.95', up, 2 ) ).toBe( '32.95' );
		expect( adjustPrice( '27.95', up, 2 ) ).toBe( '30.95' );
	} );

	it( 'handles fixed amounts, decreases and setting a price', () => {
		const base = { unit: 'fixed' as const, round95: false };
		expect(
			adjustPrice( '29.95', { ...base, mode: 'increase', amount: 5 }, 2 )
		).toBe( '34.95' );
		expect(
			adjustPrice( '10', { ...base, mode: 'decrease', amount: 15 }, 2 )
		).toBe( '0' );
		expect(
			adjustPrice( '', { ...base, mode: 'set', amount: 19.5 }, 2 )
		).toBe( '19.5' );
	} );

	it( 'leaves empty prices alone unless setting one', () => {
		expect(
			adjustPrice(
				'',
				{
					mode: 'increase',
					amount: 10,
					unit: 'percent',
					round95: true,
				},
				2
			)
		).toBe( '' );
	} );

	it( 'avoids floating point noise', () => {
		expect(
			adjustPrice(
				'0.1',
				{
					mode: 'increase',
					amount: 0.2,
					unit: 'fixed',
					round95: false,
				},
				2
			)
		).toBe( '0.3' );
	} );
} );

describe( 'helpers', () => {
	it( 'formats and rounds', () => {
		expect( toPrice( 30, 2 ) ).toBe( '30' );
		expect( toPrice( 29.9, 2 ) ).toBe( '29.9' );
		expect( toPrice( 12.4, 0 ) ).toBe( '12' );
		expect( roundTo95( 32.1 ) ).toBe( 32.95 );
	} );

	it( 'sets sale prices', () => {
		expect( salePrice( v( '40' ), 'percent', 25, 2 ) ).toBe( '30' );
		expect( salePrice( v( '', '5' ), 'percent', 25, 2 ) ).toBe( '5' );
		expect( salePrice( v( '40', '30' ), 'remove', 0, 2 ) ).toBe( '' );
		expect( salePrice( v( '40' ), 'set', 19.95, 2 ) ).toBe( '19.95' );
	} );

	it( 'changes stock', () => {
		expect( bulkStock( 4, 'add', 6 ) ).toBe( 10 );
		expect( bulkStock( null, 'add', 3 ) ).toBe( 3 );
		expect( bulkStock( 4, 'add', -2 ) ).toBe( 2 );
		expect( bulkStock( 4, 'set', 0 ) ).toBe( 0 );
		expect( bulkStock( 4, 'untrack', 0 ) ).toBeNull();
	} );

	it( 'finds sale prices that are not lower', () => {
		expect(
			badSales( [ v( '10', '12' ), v( '10', '9' ), v( '', '5' ) ] )
		).toHaveLength( 1 );
	} );
} );
