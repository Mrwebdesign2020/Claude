/**
 * The Home dashboard (Figma screen 14): a store overview above WordPress's
 * own dashboard widgets, which stay and keep working.
 */
import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';
import { __ } from '@wordpress/i18n';
import { App } from './App';
import type { BootData } from './types';
import '../components/components.scss';
import './home.scss';

declare global {
	interface Window {
		sawcHome?: BootData;
	}
}

domReady( () => {
	const widgets = document.getElementById( 'dashboard-widgets-wrap' );
	if ( ! widgets || ! window.sawcHome ) {
		return;
	}
	const root = document.createElement( 'div' );
	root.id = 'sawc-home';
	root.className = 'sawc-home-root';
	// Above WordPress's welcome panel too, which can be dismissed.
	( document.getElementById( 'welcome-panel' ) ?? widgets ).before( root );

	// "WordPress & plugin widgets" above the widgets, with Screen Options.
	const heading = document.createElement( 'div' );
	heading.className = 'sawc-widgets-heading';
	const title = document.createElement( 'h2' );
	title.textContent = __(
		'WordPress & plugin widgets',
		'simplified-admin-for-woocommerce'
	);
	const note = document.createElement( 'span' );
	note.textContent = __(
		'Your dashboard widgets keep working here',
		'simplified-admin-for-woocommerce'
	);
	heading.append( title, note );
	const screenOptions = document.getElementById( 'show-settings-link' );
	if ( screenOptions ) {
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'sawc-widgets-heading__options';
		button.textContent = __(
			'Screen Options',
			'simplified-admin-for-woocommerce'
		);
		button.addEventListener( 'click', () => {
			screenOptions.click();
			window.scrollTo( { top: 0, behavior: 'smooth' } );
		} );
		heading.append( button );
	}
	widgets.before( heading );

	createRoot( root ).render( <App boot={ window.sawcHome } /> );
} );
