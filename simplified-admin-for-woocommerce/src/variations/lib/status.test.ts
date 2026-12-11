import { describe, expect, it } from 'vitest';
import { stockState } from './status';
import { countChanges } from './changes';
import type { VariantsData, Variation } from '../types';

const base: Variation = {
	id: 1,
	attributes: { size: 'S' },
	regular_price: '10',
	sale_price: '',
	sku: '',
	stock: 6,
	image_id: 0,
	image_url: '',
};

describe( 'stockState', () => {
	it( 'uses the stock amount when tracked', () => {
		expect( stockState( base, 3 ) ).toBe( 'instock' );
		expect( stockState( { ...base, stock: 3 }, 3 ) ).toBe( 'low' );
		expect( stockState( { ...base, stock: 0 }, 3 ) ).toBe( 'outofstock' );
	} );

	it( 'uses the saved status when not tracked', () => {
		expect(
			stockState(
				{ ...base, stock: null, stock_status: 'outofstock' },
				3
			)
		).toBe( 'outofstock' );
		expect( stockState( { ...base, stock: null }, 3 ) ).toBe( 'instock' );
	} );
} );

describe( 'countChanges', () => {
	const saved: VariantsData = {
		attributes: [
			{
				uid: 'size',
				name: 'Size',
				taxonomy: '',
				display: 'buttons',
				values: [ { key: 'S', label: 'S', color: null } ],
			},
		],
		variations: [ base, { ...base, id: 2, attributes: { size: 'M' } } ],
	};

	it( 'is zero without changes', () => {
		expect( countChanges( saved, structuredClone( saved ) ) ).toBe( 0 );
	} );

	it( 'counts changed fields, attributes, added and removed rows', () => {
		const current = structuredClone( saved );
		current.variations[ 0 ].regular_price = '12';
		current.variations[ 0 ].stock = 2;
		current.variations.pop();
		current.variations.push( {
			...base,
			id: 0,
			attributes: { size: 'L' },
		} );
		current.attributes[ 0 ].display = 'dropdown';
		expect( countChanges( saved, current ) ).toBe( 5 );
	} );
} );
