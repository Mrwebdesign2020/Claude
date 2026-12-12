/**
 * Boxes the cards do not replace (other plugins, Short description, Custom
 * fields) stay below the cards under "More settings". WooCommerce's Product
 * data box only stays when it still has a tab the cards do not cover.
 */

import { __ } from '@wordpress/i18n';

const COVERED = [
	'general_options',
	'inventory_options',
	'shipping_options',
	'linked_product_options',
	'advanced_options',
	'attribute_options',
	'variations_options',
	'sawc_variants_options',
];

const isShown = ( element: Element ) =>
	getComputedStyle( element ).display !== 'none';

export function arrangeMoreSettings( type: string ): void {
	const container = document.getElementById( 'postbox-container-2' );
	if ( ! container ) {
		return;
	}

	let heading = document.getElementById( 'sawc-more-settings' );
	if ( ! heading ) {
		heading = document.createElement( 'div' );
		heading.id = 'sawc-more-settings';
		heading.className = 'sawc-more';
		const title = document.createElement( 'h2' );
		title.textContent = __(
			'More settings',
			'simplified-admin-for-woocommerce'
		);
		const note = document.createElement( 'p' );
		note.textContent = __(
			'Boxes from WordPress and other plugins.',
			'simplified-admin-for-woocommerce'
		);
		heading.append( title, note );
		container.prepend( heading );
	}

	const box = document.getElementById( 'woocommerce-product-data' );
	if ( box ) {
		const downloadable = (
			document.getElementById(
				'_downloadable'
			) as HTMLInputElement | null
		 )?.checked;
		const classicVariations =
			type === 'variable' &&
			! document.getElementById( 'sawc-variations' );
		let anyLeft = false;
		box.querySelectorAll( '.product_data_tabs > li' ).forEach( ( item ) => {
			const key =
				Array.from( item.classList ).find( ( c ) =>
					c.endsWith( '_options' )
				) ?? '';
			let covered = COVERED.includes( key );
			if (
				key === 'general_options' &&
				downloadable &&
				type === 'simple'
			) {
				covered = false;
			}
			if (
				( key === 'attribute_options' ||
					key === 'variations_options' ) &&
				classicVariations
			) {
				covered = false;
			}
			item.classList.toggle( 'sawc-covered-tab', covered );
			if ( ! covered && isShown( item ) ) {
				anyLeft = true;
			}
		} );
		box.classList.toggle( 'sawc-covered-box', ! anyLeft );
		if ( anyLeft ) {
			const active = box.querySelector(
				'.product_data_tabs > li.active'
			);
			if (
				! active ||
				active.classList.contains( 'sawc-covered-tab' ) ||
				! isShown( active )
			) {
				const first = Array.from(
					box.querySelectorAll( '.product_data_tabs > li' )
				).find(
					( li ) =>
						! li.classList.contains( 'sawc-covered-tab' ) &&
						isShown( li )
				);
				first?.querySelector< HTMLAnchorElement >( 'a' )?.click();
			}
		}
	}

	const visible = Array.from( container.querySelectorAll( '.postbox' ) ).some(
		isShown
	);
	heading.hidden = ! visible;
}
