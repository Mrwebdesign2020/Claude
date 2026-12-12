import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';
import { __ } from '@wordpress/i18n';
import { App } from './App';
import type { BootData } from './types';
import './product.scss';

declare global {
	interface Window {
		sawcProduct?: BootData;
	}
}

domReady( () => {
	const main = document.getElementById( 'sawc-product-main' );
	const header = document.getElementById( 'sawc-product-header' );
	const side = document.getElementById( 'sawc-product-side' );
	if ( ! main || ! header || ! side || ! window.sawcProduct ) {
		return;
	}
	const sideColumn = document.getElementById( 'postbox-container-1' );
	// The side cards go above WordPress's side boxes.
	sideColumn?.prepend( side );

	// Visible labels for WordPress's own title and description fields.
	const label = (
		text: string,
		before: Element | null,
		htmlFor?: string
	) => {
		if ( ! before ) {
			return;
		}
		const element = document.createElement( htmlFor ? 'label' : 'span' );
		element.className = 'sawc-plabel';
		element.textContent = text;
		if ( htmlFor ) {
			( element as HTMLLabelElement ).htmlFor = htmlFor;
		}
		before.parentElement?.insertBefore( element, before );
	};
	label(
		__( 'Title', 'simplified-admin-for-woocommerce' ),
		document.getElementById( 'titlewrap' ),
		'title'
	);
	label(
		__( 'Description', 'simplified-admin-for-woocommerce' ),
		document.getElementById( 'wp-content-wrap' )
	);
	createRoot( main ).render(
		<App boot={ window.sawcProduct } header={ header } side={ side } />
	);
} );
