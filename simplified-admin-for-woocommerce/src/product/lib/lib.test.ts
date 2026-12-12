/** @vitest-environment jsdom */
import { describe, expect, it } from 'vitest';
import { activePrice, badSale, profitAndMargin } from './pricing';
import { breadcrumb, plainText, slugify, snippet } from './seo';
import { fromInputValue, isFuture, toInputValue } from './dates';
import { fingerprint } from './dirty';

describe( 'pricing', () => {
	it( 'works out profit and margin', () => {
		expect( profitAndMargin( '29.95', '12.50' ) ).toEqual( {
			profit: '17.45',
			margin: '58.3',
		} );
	} );

	it( 'gives nothing without a price or cost', () => {
		expect( profitAndMargin( '', '12' ) ).toBeNull();
		expect( profitAndMargin( '10', '' ) ).toBeNull();
		expect( profitAndMargin( '0', '5' ) ).toBeNull();
	} );

	it( 'shows a loss as a negative profit', () => {
		expect( profitAndMargin( '10', '15' ) ).toEqual( {
			profit: '-5.00',
			margin: '-50.0',
		} );
	} );

	it( 'uses the sale price only when it is lower', () => {
		expect( activePrice( '39.95', '29.95' ) ).toBe( '29.95' );
		expect( activePrice( '39.95', '' ) ).toBe( '39.95' );
		expect( activePrice( '39.95', '49.95' ) ).toBe( '39.95' );
	} );

	it( 'flags a sale price that is not lower', () => {
		expect( badSale( '20', '20' ) ).toBe( true );
		expect( badSale( '20', '25' ) ).toBe( true );
		expect( badSale( '20', '15' ) ).toBe( false );
		expect( badSale( '', '15' ) ).toBe( false );
	} );
} );

describe( 'search listing', () => {
	it( 'keeps short text as it is', () => {
		expect( snippet( '  Soft   cotton tee ', 160 ) ).toBe(
			'Soft cotton tee'
		);
	} );

	it( 'cuts long text at a word', () => {
		const text = 'Our everyday tee in heavyweight organic cotton, relaxed';
		const out = snippet( text, 30 );
		expect( out.endsWith( '…' ) ).toBe( true );
		expect( out.length ).toBeLessThanOrEqual( 30 );
		expect( out ).toBe( 'Our everyday tee in…' );
	} );

	it( 'strips tags and shortcodes', () => {
		expect(
			plainText(
				'<p>Made in <strong>Portugal</strong></p>[gallery ids="1"]'
			)
		).toBe( 'Made in Portugal' );
	} );

	it( 'makes slugs like WordPress', () => {
		expect( slugify( 'Essential Organic T-Shirt' ) ).toBe(
			'essential-organic-t-shirt'
		);
		expect( slugify( 'Crème brûlée · 3-pack!' ) ).toBe(
			'creme-brulee-3-pack'
		);
	} );

	it( 'builds the breadcrumb', () => {
		expect(
			breadcrumb( 'https://studiobasics.nl/', 'product', 'tee' )
		).toBe( 'studiobasics.nl › product › tee' );
		expect( breadcrumb( 'https://example.com/shop', '', 'tee' ) ).toBe(
			'example.com/shop › tee'
		);
	} );
} );

describe( 'publish date', () => {
	const parts = { aa: '2026', mm: '1', jj: '5', hh: '9', mn: '3' };

	it( 'turns WordPress date fields into an input value', () => {
		expect( toInputValue( parts ) ).toBe( '2026-01-05T09:03' );
		expect( toInputValue( { ...parts, aa: '' } ) ).toBe( '' );
	} );

	it( 'reads an input value back', () => {
		expect( fromInputValue( '2026-11-12T09:30' ) ).toEqual( {
			aa: '2026',
			mm: '11',
			jj: '12',
			hh: '09',
			mn: '30',
		} );
		expect( fromInputValue( 'tomorrow' ) ).toBeNull();
	} );

	it( 'knows a future date', () => {
		const now = new Date( '2026-06-01T12:00' );
		expect( isFuture( parts, now ) ).toBe( false );
		expect(
			isFuture( { aa: '2027', mm: '1', jj: '1', hh: '0', mn: '0' }, now )
		).toBe( true );
	} );
} );

describe( 'unsaved changes', () => {
	it( 'ignores order and fields that change by themselves', () => {
		const a = fingerprint( [
			[ '_regular_price', '10' ],
			[ '_wpnonce', 'abc' ],
			[ 'post_title', 'Tee' ],
		] );
		const b = fingerprint( [
			[ 'post_title', 'Tee' ],
			[ '_wpnonce', 'xyz' ],
			[ '_regular_price', '10' ],
		] );
		expect( a ).toBe( b );
	} );

	it( 'notices a changed value', () => {
		expect( fingerprint( [ [ '_stock', '5' ] ] ) ).not.toBe(
			fingerprint( [ [ '_stock', '6' ] ] )
		);
	} );
} );
