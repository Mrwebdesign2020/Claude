/**
 * Simplified menu: store header at the top and the "Site" section label.
 */
import './admin.scss';

interface SawcAdmin {
	storeName: string;
	storeUrl: string;
	logoUrl: string;
	iconUrl: string;
	sectionLabel: string;
	visitLabel: string;
}

declare global {
	interface Window {
		sawcAdmin?: SawcAdmin;
	}
}

function el< K extends keyof HTMLElementTagNameMap >(
	tag: K,
	className: string,
	text?: string
): HTMLElementTagNameMap[ K ] {
	const node = document.createElement( tag );
	node.className = className;
	if ( text ) {
		node.textContent = text;
	}
	return node;
}

export function storeHeader( data: SawcAdmin ): HTMLElement {
	const header = el( 'div', 'sawc-store' );
	const link = el( 'a', 'sawc-store__link' );
	link.href = data.storeUrl;
	link.target = '_blank';
	link.rel = 'noopener';
	link.title = data.visitLabel;

	if ( data.logoUrl ) {
		const img = el( 'img', 'sawc-store__logo' );
		img.src = data.logoUrl;
		img.alt = data.storeName;
		link.append( img );
		// The icon shows only when the menu is folded.
		const mark = el(
			'span',
			'sawc-store__mark sawc-store__mark--folded',
			data.storeName.charAt( 0 )
		);
		mark.setAttribute( 'aria-hidden', 'true' );
		link.append( mark );
	} else {
		if ( data.iconUrl ) {
			const icon = el( 'img', 'sawc-store__icon' );
			icon.src = data.iconUrl;
			icon.alt = '';
			link.append( icon );
		} else {
			const mark = el(
				'span',
				'sawc-store__mark',
				data.storeName.charAt( 0 )
			);
			mark.setAttribute( 'aria-hidden', 'true' );
			link.append( mark );
		}
		link.append( el( 'span', 'sawc-store__name', data.storeName ) );
	}

	header.append( link );
	return header;
}

export function init( doc: Document, data: SawcAdmin ): void {
	const wrap = doc.getElementById( 'adminmenuwrap' );
	if ( wrap && ! wrap.querySelector( '.sawc-store' ) ) {
		wrap.prepend( storeHeader( data ) );
	}

	const site = doc.querySelector( '#adminmenu li.sawc-section-site' );
	if ( site && ! site.querySelector( '.sawc-section-label' ) ) {
		site.append( el( 'span', 'sawc-section-label', data.sectionLabel ) );
	}
}

if ( typeof window !== 'undefined' && window.sawcAdmin ) {
	const data = window.sawcAdmin;
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', () =>
			init( document, data )
		);
	} else {
		init( document, data );
	}
}
