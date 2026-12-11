/** @vitest-environment jsdom */
import { beforeEach, describe, expect, it } from 'vitest';
import { init } from './index';

const data = {
	storeName: 'Studio Basics',
	storeUrl: 'https://example.test/',
	logoUrl: '',
	iconUrl: '',
	sectionLabel: 'Site',
	visitLabel: 'Visit store',
};

function setup() {
	document.body.innerHTML = `
		<div id="adminmenuwrap"><ul id="adminmenu">
			<li class="wp-menu-separator sawc-section sawc-section-site"><div class="separator"></div></li>
		</ul></div>`;
}

describe( 'simplified menu header', () => {
	beforeEach( setup );

	it( 'adds the store name with a letter mark when there is no logo or icon', () => {
		init( document, data );
		const header = document.querySelector( '.sawc-store' );
		expect( header?.textContent ).toBe( 'SStudio Basics' );
		expect( header?.querySelector( 'a' )?.getAttribute( 'href' ) ).toBe(
			'https://example.test/'
		);
	} );

	it( 'shows only the logo when one is set', () => {
		init( document, { ...data, logoUrl: 'https://example.test/logo.svg' } );
		const img =
			document.querySelector< HTMLImageElement >( '.sawc-store__logo' );
		expect( img?.src ).toBe( 'https://example.test/logo.svg' );
		expect( img?.alt ).toBe( 'Studio Basics' );
		expect( document.querySelector( '.sawc-store__name' ) ).toBeNull();
	} );

	it( 'labels the Site section once, even when called twice', () => {
		init( document, data );
		init( document, data );
		expect(
			document.querySelectorAll( '.sawc-section-label' )
		).toHaveLength( 1 );
		expect( document.querySelectorAll( '.sawc-store' ) ).toHaveLength( 1 );
	} );

	it( 'escapes the store name', () => {
		init( document, {
			...data,
			storeName: '<img src=x onerror=alert(1)>',
		} );
		expect( document.querySelector( '.sawc-store img' ) ).toBeNull();
	} );
} );
