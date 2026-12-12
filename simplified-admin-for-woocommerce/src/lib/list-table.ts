/**
 * Shared pieces of the restyled WordPress list tables (Products, Orders).
 */
import { __ } from '@wordpress/i18n';
import { pageRange } from '../product-list/range';

/** Creates an element with properties and children. */
export const el = < K extends keyof HTMLElementTagNameMap >(
	tag: K,
	props: Partial< HTMLElementTagNameMap[ K ] > = {},
	children: ( Node | string )[] = []
): HTMLElementTagNameMap[ K ] => {
	const node = Object.assign( document.createElement( tag ), props );
	node.append( ...children );
	return node;
};

/** Search and filters in one row above the table; a change applies at once. */
export function arrangeFilters( searchPlaceholder: string ) {
	const top = document.querySelector( '.tablenav.top' );
	const filters = top?.querySelector( '.actions:not(.bulkactions)' );
	if ( ! top || ! filters ) {
		return;
	}
	const search = top.closest( 'form' )?.querySelector( '.search-box' );
	const row = el( 'div', { className: 'sawc-filters' } );
	if ( search ) {
		row.append( search );
		const input = search.querySelector< HTMLInputElement >(
			'input[type="search"]'
		);
		if ( input ) {
			input.placeholder = searchPlaceholder;
		}
	}
	row.append( filters );
	top.prepend( row );

	// Filters without a label; their first option, or the placeholder of a
	// select2 filter, says what they filter.
	row.querySelectorAll( 'select' ).forEach( ( select ) => {
		const labelled =
			select.labels?.length ||
			select.hasAttribute( 'aria-label' ) ||
			select.hasAttribute( 'aria-labelledby' );
		const name = select.closest( '.search-box' )
			? __( 'Search in', 'simplified-admin-for-woocommerce' )
			: select.dataset.placeholder ||
				select.options[ 0 ]?.textContent?.trim();
		if ( ! labelled && name ) {
			select.setAttribute( 'aria-label', name );
		}
	} );
	// select2 draws its own combobox next to the select, maybe after this runs.
	const nameSelect2 = () =>
		row
			.querySelectorAll< HTMLElement >(
				'.select2-selection[role="combobox"]'
			)
			.forEach( ( box ) => {
				const select = box
					.closest( '.select2-container' )
					?.previousElementSibling?.closest( 'select' );
				const name = select?.getAttribute( 'aria-label' );
				if ( ! name ) {
					return;
				}
				// selectWoo names the box after the text inside it, which can be empty.
				box.setAttribute( 'aria-label', name );
				box.querySelector(
					'.select2-selection__rendered'
				)?.setAttribute( 'aria-label', name );
			} );
	nameSelect2();
	new window.MutationObserver( nameSelect2 ).observe( row, {
		childList: true,
		subtree: true,
	} );

	const submit = filters.querySelector< HTMLInputElement >(
		'input[type="submit"][name="filter_action"]'
	);
	filters
		.querySelectorAll( 'select' )
		.forEach( ( select ) =>
			select.addEventListener( 'change', () => submit?.click() )
		);
	// Some filters use select2 (selectWoo), which only fires jQuery events.
	const $ = (
		window as unknown as {
			jQuery?: ( s: Element ) => {
				on: ( e: string, cb: () => void ) => void;
			};
		}
	 ).jQuery;
	filters
		.querySelectorAll( 'select' )
		.forEach( ( select ) =>
			$?.( select ).on( 'select2:select select2:clear', () =>
				submit?.click()
			)
		);
}

/** Marks the page while rows are selected; returns the number selected. */
export function watchSelection( onChange?: ( count: number ) => void ) {
	const table = document.querySelector( '.wp-list-table' );
	const update = () => {
		const count =
			table?.querySelectorAll( 'tbody .check-column input:checked' )
				.length ?? 0;
		document.body.classList.toggle( 'sawc-has-selection', count > 0 );
		onChange?.( count );
	};
	table?.addEventListener( 'change', () => window.setTimeout( update, 0 ) );
	table?.addEventListener( 'click', () => window.setTimeout( update, 0 ) );
	update();
}

type Footer = {
	total: number;
	page: number;
	perPage: number;
	shown: number;
	perPageUrl: string;
	/** "Showing 1–10 of 45 orders". */
	label: ( first: number, last: number, total: number ) => string;
};

/** "Showing 1–8 of 48 …" and "Rows per page" under the table. */
export function footer( data: Footer ) {
	const bottom = document.querySelector( '.tablenav.bottom' );
	if ( ! bottom || ! data.total ) {
		return;
	}
	const [ first, last ] = pageRange( data.page, data.perPage, data.shown );
	bottom.prepend(
		el( 'div', { className: 'sawc-showing' }, [
			data.label( first, last, data.total ),
		] )
	);

	const select = el( 'select', { id: 'sawc-per-page' } );
	[ 10, 20, 50, 100 ].forEach( ( n ) =>
		select.append(
			new Option( String( n ), String( n ), false, n === data.perPage )
		)
	);
	select.addEventListener( 'change', () => {
		window.location.href = `${ data.perPageUrl }&per_page=${ select.value }`;
	} );
	const perPage = el(
		'label',
		{ className: 'sawc-per-page', htmlFor: 'sawc-per-page' },
		[ __( 'Rows per page', 'simplified-admin-for-woocommerce' ), select ]
	);
	bottom.querySelector( '.tablenav-pages' )?.before( perPage );
}

/** Total rows and current page from WordPress's own pagination. */
export function paging(): { total: number; page: number; shown: number } {
	const text =
		document.querySelector( '.tablenav.top .displaying-num' )
			?.textContent ?? '';
	const total = parseInt( text.replace( /[^\d]/g, '' ), 10 ) || 0;
	const page =
		parseInt(
			document.querySelector< HTMLInputElement >( '.current-page' )
				?.value ?? '1',
			10
		) || 1;
	const shown = document.querySelectorAll(
		'.wp-list-table #the-list > tr:not(.no-items)'
	).length;
	return { total, page, shown };
}
