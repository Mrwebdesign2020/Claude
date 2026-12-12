/**
 * The order screen (Figma screen 13): a summary of the order on top of
 * WooCommerce's own order form, which stays on the page for saving.
 */
import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';
import { App } from './App';
import type { BootData } from './types';
import '../components/components.scss';
import './order.scss';

declare global {
	interface Window {
		sawcOrder?: BootData;
	}
}

domReady( () => {
	const form = document.querySelector( '#poststuff' )?.closest( 'form' );
	if ( ! form || ! window.sawcOrder ) {
		return;
	}
	const root = document.createElement( 'div' );
	root.id = 'sawc-order';
	root.className = 'sawc-order';
	form.before( root );
	createRoot( root ).render( <App boot={ window.sawcOrder } /> );
} );
