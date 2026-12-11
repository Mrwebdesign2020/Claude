import { describe, expect, it } from 'vitest';
import { formatAmount, formatMoney, parseAmount, priceRange } from './money';
import type { Currency } from '../types';

const eur: Currency = {
	symbol: '€',
	position: 'left_space',
	decimal: ',',
	thousand: '.',
	decimals: 2,
};
const usd: Currency = {
	symbol: '$',
	position: 'left',
	decimal: '.',
	thousand: ',',
	decimals: 2,
};

describe( 'money', () => {
	it( 'formats amounts with the store separators', () => {
		expect( formatAmount( '29.95', eur ) ).toBe( '29,95' );
		expect( formatAmount( '1234.5', eur ) ).toBe( '1.234,50' );
		expect( formatAmount( '1234.5', usd ) ).toBe( '1,234.50' );
		expect( formatAmount( '', eur ) ).toBe( '' );
	} );

	it( 'parses what people type', () => {
		expect( parseAmount( '29,95', eur ) ).toBe( '29.95' );
		expect( parseAmount( '€ 1.234,50', eur ) ).toBe( '1234.50' );
		expect( parseAmount( '29.95', usd ) ).toBe( '29.95' );
		expect( parseAmount( '  ', eur ) ).toBe( '' );
		expect( parseAmount( 'abc', eur ) ).toBeNull();
		expect( parseAmount( '10,', eur ) ).toBeNull();
	} );

	it( 'formats money and ranges', () => {
		expect( formatMoney( '29.95', eur ) ).toBe( '€ 29,95' );
		expect( formatMoney( '29.95', usd ) ).toBe( '$29.95' );
		expect( priceRange( [ '29.95', '34.95', '', '29.95' ], eur ) ).toBe(
			'€ 29,95 – € 34,95'
		);
		expect( priceRange( [ '29.95' ], eur ) ).toBe( '€ 29,95' );
		expect( priceRange( [], eur ) ).toBe( '' );
	} );
} );
