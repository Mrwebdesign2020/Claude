import { describe, expect, it } from 'vitest';
import { hiddenCount, toggle, visible } from './menu';
import type { CatalogItem } from './types';

const items: CatalogItem[] = [
	{ id: 'dashboard', label: 'Dashboard', group: 'always' },
	{ id: 'posts', label: 'Posts', group: 'content' },
	{ id: 'pages', label: 'Pages', group: 'content' },
	{ id: 'products', label: 'Products', group: 'shop' },
	{ id: 'plugin:wpseo_dashboard', label: 'Yoast SEO', group: 'plugins' },
	{ id: 'orders', label: 'Orders', group: 'shop' },
];
const order = [
	'dashboard',
	'orders',
	'products',
	'customers',
	'posts',
	'pages',
];
const top = items.filter( ( item ) => item.id !== 'orders' );

describe( 'setup menu helpers', () => {
	it( 'lists chosen items in menu order and skips what this site lacks', () => {
		const shown = visible(
			[ 'pages', 'plugin:wpseo_dashboard', 'customers', 'orders' ],
			items,
			order
		);
		expect( shown.map( ( item ) => item.label ) ).toEqual( [
			'Dashboard',
			'Orders',
			'Pages',
			'Yoast SEO',
		] );
	} );

	it( 'counts the top-level entries that disappear', () => {
		const shown = visible( [ 'orders', 'pages' ], items, order );
		// Posts, Products and Yoast SEO go; Orders was not top-level before.
		expect( hiddenCount( top, shown ) ).toBe( 3 );
	} );

	it( 'never removes Dashboard', () => {
		expect(
			toggle( [ 'dashboard', 'pages' ], 'dashboard', false )
		).toEqual( [ 'dashboard', 'pages' ] );
		expect( toggle( [ 'pages' ], 'posts', true ) ).toEqual( [
			'pages',
			'posts',
		] );
		expect( toggle( [ 'pages', 'posts' ], 'pages', false ) ).toEqual( [
			'posts',
		] );
	} );
} );
