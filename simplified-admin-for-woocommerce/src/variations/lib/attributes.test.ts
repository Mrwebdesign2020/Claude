import { describe, expect, it } from 'vitest';
import {
	findGlobal,
	fromPreset,
	makeValue,
	PRESETS,
	renameAttribute,
} from './attributes';
import type { Attribute, GlobalAttribute } from '../types';

const globals: GlobalAttribute[] = [
	{
		taxonomy: 'pa_color',
		label: 'Color',
		values: [
			{ key: 'black', label: 'Black', color: '#111111' },
			{ key: 'sand', label: 'Sand', color: null },
		],
	},
];

describe( 'attributes', () => {
	it( 'finds global attributes by name, ignoring case', () => {
		expect( findGlobal( ' color ', globals )?.taxonomy ).toBe( 'pa_color' );
		expect( findGlobal( 'Size', globals ) ).toBeUndefined();
	} );

	it( 'reuses existing global values', () => {
		expect( makeValue( 'black', globals[ 0 ] ) ).toEqual( {
			key: 'black',
			label: 'Black',
			color: '#111111',
		} );
		expect( makeValue( 'Sand', globals[ 0 ], '#D8C3A5' ) ).toEqual( {
			key: 'sand',
			label: 'Sand',
			color: '#D8C3A5',
		} );
		expect( makeValue( 'Olive', globals[ 0 ] ) ).toEqual( {
			key: 'Olive',
			label: 'Olive',
			color: null,
		} );
	} );

	it( 'switches between global and product attributes on rename', () => {
		const local: Attribute = {
			uid: 'u1',
			name: 'Colour',
			taxonomy: '',
			display: 'color',
			values: [ { key: 'Black', label: 'Black', color: null } ],
		};
		const global = renameAttribute( local, 'Color', globals );
		expect( global.taxonomy ).toBe( 'pa_color' );
		expect( global.values[ 0 ].key ).toBe( 'black' );
		expect( global.uid ).toBe( 'u1' );

		const back = renameAttribute( global, 'Shade', globals );
		expect( back.taxonomy ).toBe( '' );
		expect( back.values[ 0 ].key ).toBe( 'Black' );
	} );

	it( 'builds presets with global values and colour guesses', () => {
		const color = fromPreset( PRESETS.color, globals );
		expect( color.taxonomy ).toBe( 'pa_color' );
		expect( color.values.map( ( v ) => [ v.key, v.color ] ) ).toEqual( [
			[ 'black', '#111111' ],
			[ 'White', '#FFFFFF' ],
		] );
		expect( fromPreset( PRESETS.size, globals ).taxonomy ).toBe( '' );
	} );
} );
