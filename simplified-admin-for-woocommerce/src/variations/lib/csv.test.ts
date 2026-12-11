import { describe, expect, it } from 'vitest';
import { applyCsv, parseCsv, toCsv } from './csv';
import { blankVariation } from './combine';
import type { Attribute } from '../types';

const attributes: Attribute[] = [
	{
		uid: 'pa_color',
		name: 'Color',
		taxonomy: 'pa_color',
		display: 'color',
		values: [
			{ key: 'black', label: 'Black', color: '#000000' },
			{ key: 'sand', label: 'Sand', color: null },
		],
	},
	{
		uid: 'size',
		name: 'Size',
		taxonomy: '',
		display: 'buttons',
		values: [
			{ key: 'S', label: 'S', color: null },
			{ key: 'M', label: 'M', color: null },
		],
	},
];

const variations = [
	{
		...blankVariation( { pa_color: 'black', size: 'S' } ),
		id: 1,
		regular_price: '29.95',
		sku: 'TS-B-S',
		stock: 4,
		description: 'Soft, "organic"',
	},
	{
		...blankVariation( { pa_color: 'sand', size: 'M' } ),
		id: 2,
		regular_price: '29.95',
		sku: 'TS-S-M',
	},
];

describe( 'toCsv', () => {
	it( 'writes a header, labels and quoted cells', () => {
		const csv = toCsv( attributes, variations );
		const lines = csv
			.replace( /^\uFEFF/, '' )
			.trim()
			.split( '\r\n' );
		expect( lines[ 0 ] ).toBe(
			'Color,Size,Enabled,Price,Sale price,SKU,Stock,Weight,Length,Width,Height,Description'
		);
		expect( lines[ 1 ] ).toBe(
			'Black,S,yes,29.95,,TS-B-S,4,,,,,"Soft, ""organic"""'
		);
		expect( csv.startsWith( '\uFEFF' ) ).toBe( true );
	} );

	it( 'round-trips through the parser', () => {
		const rows = parseCsv( toCsv( attributes, variations ) );
		expect( rows ).toHaveLength( 3 );
		expect( rows[ 1 ][ 11 ] ).toBe( 'Soft, "organic"' );
	} );
} );

describe( 'parseCsv', () => {
	it( 'detects semicolons and keeps line breaks inside quotes', () => {
		expect( parseCsv( 'a;b\n"1\n2";"x;y"\n\n' ) ).toEqual( [
			[ 'a', 'b' ],
			[ '1\n2', 'x;y' ],
		] );
	} );
} );

describe( 'applyCsv', () => {
	it( 'matches by attribute values and changes only given columns', () => {
		const rows = parseCsv(
			'color;size;Price;Stock;Enabled\nblack;s;34,95;;no\nSand;M;31;10;\nRed;S;1;1;yes'
		);
		const result = applyCsv( attributes, variations, rows );
		expect( result.updated ).toBe( 2 );
		expect( result.unmatched ).toEqual( [ 4 ] );
		expect( result.variations[ 0 ] ).toMatchObject( {
			regular_price: '34.95',
			stock: null,
			enabled: false,
			sku: 'TS-B-S',
			description: 'Soft, "organic"',
		} );
		expect( result.variations[ 1 ] ).toMatchObject( {
			regular_price: '31',
			stock: 10,
			enabled: true,
		} );
	} );

	it( 'falls back to SKU and reports bad numbers', () => {
		const rows = parseCsv( 'SKU,Price,Weight\nTS-S-M,abc,0.4' );
		const result = applyCsv( attributes, variations, rows );
		expect( result.updated ).toBe( 1 );
		expect( result.variations[ 1 ].regular_price ).toBe( '29.95' );
		expect( result.variations[ 1 ].weight ).toBe( '0.4' );
		expect( result.problems[ 0 ] ).toContain( 'Line 2' );
	} );
} );
