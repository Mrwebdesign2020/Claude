import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';
import { App } from './App';
import type { BootData } from './types';
import './variations.scss';

declare global {
	interface Window {
		sawcVariations?: BootData;
	}
}

domReady( () => {
	const root = document.getElementById( 'sawc-variations' );
	if ( root && window.sawcVariations ) {
		createRoot( root ).render(
			<App boot={ window.sawcVariations } root={ root } />
		);
	}
} );
