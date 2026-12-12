import { describe, expect, it } from 'vitest';
import { labelIndexes, linePath, niceTicks } from './scale';

describe( 'niceTicks', () => {
	it( 'rounds the top up to a nice step', () => {
		expect( niceTicks( 913 ) ).toEqual( [ 0, 250, 500, 750, 1000 ] );
		expect( niceTicks( 40 ) ).toEqual( [ 0, 10, 20, 30, 40 ] );
	} );
	it( 'handles an empty period', () => {
		expect( niceTicks( 0 ) ).toEqual( [ 0, 1 ] );
	} );
} );

describe( 'labelIndexes', () => {
	it( 'keeps the first and last day', () => {
		expect( labelIndexes( 30 ) ).toEqual( [ 0, 7, 15, 22, 29 ] );
		expect( labelIndexes( 3 ) ).toEqual( [ 0, 1, 2 ] );
	} );
} );

describe( 'linePath', () => {
	it( 'draws an SVG path', () => {
		expect(
			linePath( [
				[ 0, 10 ],
				[ 5, 2.25 ],
			] )
		).toBe( 'M0.0,10.0L5.0,2.3' );
	} );
} );
