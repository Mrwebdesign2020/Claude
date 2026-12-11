import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';
import { App } from './App';
import './settings.scss';

domReady( () => {
	const root = document.getElementById( 'sawc-settings' );
	const data = window.sawcSettings;
	if ( root && data ) {
		createRoot( root ).render( <App initial={ data } /> );
	}
} );
