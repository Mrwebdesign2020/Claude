import { describe, expect, it } from 'vitest';
import {
	combinations,
	countCombinations,
	rebuild,
	score,
	sortByCombination,
	variationDetails,
	variationTitle,
} from './combine';
import type { Attribute, Variation } from '../types';

const color: Attribute = {
	uid: 'pa_color',
	name: 'Color',
	taxonomy: 'pa_color',
	display: 'color',
	values: [
		{ key: 'black', label: 'Black', color: '#1D2327' },
		{ key: 'white', label: 'White', color: '#FFFFFF' },
	],
};
const size: Attribute = {
	uid: 'size',
	name: 'Size',
	taxonomy: '',
	display: 'buttons',
	values: [
		{ key: 'S', label: 'S', color: null },
		{ key: 'M', label: 'M', color: null },
	],
};

const row = (
	id: number,
	attributes: Record< string, string >,
	price = '29.95',
	extra: Partial< Variation > = {}
): Variation => ( {
	id,
	attributes,
	regular_price: price,
	sale_price: '',
	sku: `SKU-${ id }`,
	stock: 5,
	image_id: 0,
	image_url: '',
	...extra,
} );

const existing = [
	row( 1, { pa_color: 'black', size: 'S' }, '29.95', {
		image_id: 7,
		image_url: 'black.jpg',
	} ),
	row( 2, { pa_color: 'black', size: 'M' }, '27.95' ),
	row( 3, { pa_color: 'white', size: 'S' } ),
	row( 4, { pa_color: 'white', size: 'M' }, '34.95' ),
];

describe( 'combinations', () => {
	it( 'makes every combination, first attribute outermost', () => {
		expect( combinations( [ color, size ] ) ).toEqual( [
			{ pa_color: 'black', size: 'S' },
			{ pa_color: 'black', size: 'M' },
			{ pa_color: 'white', size: 'S' },
			{ pa_color: 'white', size: 'M' },
		] );
		expect( countCombinations( [ color, size ] ) ).toBe( 4 );
	} );

	it( 'ignores attributes without a name or values', () => {
		const empty = { ...size, uid: 'x', name: 'Material', values: [] };
		expect( combinations( [ color, empty ] ) ).toHaveLength( 2 );
		expect( combinations( [] ) ).toEqual( [] );
		expect( countCombinations( [ empty ] ) ).toBe( 0 );
	} );
} );

describe( 'score', () => {
	it( 'counts equal values, treats missing as a fit and conflicts as -1', () => {
		expect( score( { pa_color: 'black', size: 'S' }, existing[ 0 ] ) ).toBe(
			2
		);
		expect( score( { pa_color: 'black', size: 'M' }, existing[ 0 ] ) ).toBe(
			-1
		);
		expect(
			score(
				{ pa_color: 'black', size: 'S', material: 'cotton' },
				existing[ 0 ]
			)
		).toBe( 2 );
	} );
} );

describe( 'rebuild', () => {
	it( 'keeps every variation when nothing changed', () => {
		expect( rebuild( [ color, size ], existing ) ).toEqual( existing );
	} );

	it( 'adds rows for a new value, priced like their closest relative', () => {
		const withL = {
			...size,
			values: [ ...size.values, { key: 'L', label: 'L', color: null } ],
		};
		const rows = rebuild( [ color, withL ], existing );
		expect( rows ).toHaveLength( 6 );
		expect( rows.filter( ( r ) => r.id ).map( ( r ) => r.id ) ).toEqual( [
			1, 2, 3, 4,
		] );
		const blackL = rows.find(
			( r ) =>
				r.attributes.pa_color === 'black' && r.attributes.size === 'L'
		)!;
		expect( blackL ).toMatchObject( {
			id: 0,
			regular_price: '29.95',
			sku: '',
			stock: null,
			image_id: 7,
		} );
	} );

	it( 'drops rows of a removed value', () => {
		const onlyBlack = { ...color, values: [ color.values[ 0 ] ] };
		expect(
			rebuild( [ onlyBlack, size ], existing ).map( ( r ) => r.id )
		).toEqual( [ 1, 2 ] );
	} );

	it( 'keeps existing variations when an attribute is added', () => {
		const material: Attribute = {
			uid: 'material',
			name: 'Material',
			taxonomy: '',
			display: 'dropdown',
			values: [
				{ key: 'Cotton', label: 'Cotton', color: null },
				{ key: 'Linen', label: 'Linen', color: null },
			],
		};
		const rows = rebuild( [ color, size, material ], existing );
		expect( rows ).toHaveLength( 8 );
		const cotton = rows.filter(
			( r ) => r.attributes.material === 'Cotton'
		);
		expect( cotton.map( ( r ) => r.id ) ).toEqual( [ 1, 2, 3, 4 ] );
		expect( cotton[ 1 ].regular_price ).toBe( '27.95' );
		const linen = rows.filter( ( r ) => r.attributes.material === 'Linen' );
		expect( linen.map( ( r ) => [ r.id, r.regular_price ] ) ).toEqual( [
			[ 0, '29.95' ],
			[ 0, '27.95' ],
			[ 0, '29.95' ],
			[ 0, '34.95' ],
		] );
	} );

	it( 'keeps one variation per remaining combination when an attribute is removed', () => {
		const rows = rebuild( [ color ], existing );
		expect( rows.map( ( r ) => [ r.id, r.attributes ] ) ).toEqual( [
			[ 1, { pa_color: 'black' } ],
			[ 3, { pa_color: 'white' } ],
		] );
	} );

	it( 'makes no rows without attributes', () => {
		expect( rebuild( [], existing ) ).toEqual( [] );
	} );
} );

describe( 'labels', () => {
	it( 'builds the title and details line', () => {
		expect( variationTitle( [ color, size ], existing[ 1 ] ) ).toBe(
			'Black / M'
		);
		expect( variationDetails( [ color, size ], existing[ 1 ] ) ).toBe(
			'Color: Black · Size: M'
		);
	} );
} );

describe( 'sortByCombination', () => {
	it( 'orders rows like the attribute values, unknown rows last', () => {
		const shuffled = [
			existing[ 3 ],
			row( 9, { pa_color: 'red', size: 'S' } ),
			existing[ 1 ],
			existing[ 0 ],
			existing[ 2 ],
		];
		expect(
			sortByCombination( [ color, size ], shuffled ).map( ( r ) => r.id )
		).toEqual( [ 1, 2, 3, 4, 9 ] );
	} );
} );
