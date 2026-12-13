import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';
import { App } from './App';
import './setup.scss';

domReady( () => {
	const root = document.getElementById( 'sawc-setup' );
	const data = window.sawcSetup;
	if ( root && data ) {
		createRoot( root ).render( <App boot={ data } /> );
	}
} );
