/**
 * The Orders list (Figma screen 12): summary strip, selection bar, row
 * links and footer on top of WooCommerce's own list table.
 */
import domReady from '@wordpress/dom-ready';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	arrangeFilters,
	el,
	footer,
	paging,
	watchSelection,
} from '../lib/list-table';
import './order-list.scss';

type Summary = {
	period: 'today' | '7' | '30';
	toShip: number;
	onHold: number;
	sales: string | null;
	orders: number | null;
	salesWas: number | null;
	ordersWas: number | null;
};

type Data = {
	perPage: number;
	perPageUrl: string;
	summary: Summary;
};

declare global {
	interface Window {
		sawcOrderList?: Data;
	}
}

/** WooCommerce's own list URL with one view, for both storage modes. */
function viewUrl( status: string ): string {
	const url = new URL( window.location.href );
	[ 'paged', 's', 'm', '_customer_user', '_created_via' ].forEach( ( k ) =>
		url.searchParams.delete( k )
	);
	if ( url.searchParams.get( 'page' ) === 'wc-orders' ) {
		url.searchParams.set( 'status', status );
	} else {
		url.searchParams.set( 'post_status', status );
	}
	return url.toString();
}

function change( value: number | null, period: Summary[ 'period' ] ) {
	if ( value === null ) {
		return null;
	}
	const text =
		period === 'today'
			? /* translators: %s: change in percent, for example +50%. */
				__( '%s vs yesterday', 'simplified-admin-for-woocommerce' )
			: /* translators: %s: change in percent, for example +50%. */
				__(
					'%s vs previous period',
					'simplified-admin-for-woocommerce'
				);
	const percent = `${ value > 0 ? '+' : '' }${ value }%`;
	return el(
		'span',
		{
			className: `sawc-summary__change ${
				value >= 0 ? 'is-up' : 'is-down'
			}`,
		},
		[ sprintf( text, percent ) ]
	);
}

function stat(
	label: string,
	value: Node | string,
	extra: Node | string | null,
	href?: string
) {
	const body = [
		el( 'span', { className: 'sawc-summary__label' }, [ label ] ),
		el( 'span', { className: 'sawc-summary__line' }, [
			el( 'span', { className: 'sawc-summary__value' }, [ value ] ),
			...( extra ? [ extra ] : [] ),
		] ),
	];
	return href
		? el( 'a', { className: 'sawc-summary__stat', href }, body )
		: el( 'div', { className: 'sawc-summary__stat' }, body );
}

/** Today / 7 / 30 days: orders and sales, plus orders to ship and on hold. */
function summary( data: Summary ) {
	const end = document.querySelector( '.wrap > .wp-header-end' );
	if ( ! end ) {
		return;
	}
	const select = el( 'select', { id: 'sawc-period' } );
	(
		[
			[ 'today', __( 'Today', 'simplified-admin-for-woocommerce' ) ],
			[ '7', __( 'Last 7 days', 'simplified-admin-for-woocommerce' ) ],
			[ '30', __( 'Last 30 days', 'simplified-admin-for-woocommerce' ) ],
		] as const
	 ).forEach( ( [ value, label ] ) =>
		select.append(
			new Option( label, value, false, value === data.period )
		)
	);
	select.setAttribute(
		'aria-label',
		__( 'Period', 'simplified-admin-for-woocommerce' )
	);
	select.addEventListener( 'change', () => {
		const url = new URL( window.location.href );
		url.searchParams.set( 'sawc_period', select.value );
		window.location.href = url.toString();
	} );

	const strip = el( 'section', { className: 'sawc-summary' }, [
		el( 'div', { className: 'sawc-summary__period' }, [ select ] ),
	] );
	strip.setAttribute(
		'aria-label',
		__( 'Order summary', 'simplified-admin-for-woocommerce' )
	);
	if ( data.orders !== null ) {
		strip.append(
			stat(
				__( 'Orders', 'simplified-admin-for-woocommerce' ),
				String( data.orders ),
				change( data.ordersWas, data.period )
			)
		);
	}
	if ( data.sales !== null ) {
		const value = el( 'span' );
		value.innerHTML = data.sales; // wc_price() markup from the server.
		strip.append(
			stat(
				__( 'Sales', 'simplified-admin-for-woocommerce' ),
				value,
				change( data.salesWas, data.period )
			)
		);
	}
	strip.append(
		stat(
			__( 'To ship', 'simplified-admin-for-woocommerce' ),
			String( data.toShip ),
			el( 'span', { className: 'sawc-summary__note' }, [
				__( 'Processing', 'simplified-admin-for-woocommerce' ),
			] ),
			viewUrl( 'wc-processing' )
		),
		stat(
			__( 'On hold', 'simplified-admin-for-woocommerce' ),
			String( data.onHold ),
			el( 'span', { className: 'sawc-summary__note' }, [
				__( 'Waiting for payment', 'simplified-admin-for-woocommerce' ),
			] ),
			viewUrl( 'wc-on-hold' )
		)
	);
	end.after( strip );
}

/** "3 orders selected" with the common bulk actions as buttons. */
function selectionBar() {
	const top = document.querySelector( '.tablenav.top' );
	const select = document.querySelector< HTMLSelectElement >(
		'#bulk-action-selector-top'
	);
	const apply = document.querySelector< HTMLInputElement >( '#doaction' );
	if ( ! top || ! select || ! apply ) {
		return;
	}
	const run = ( value: string ) => {
		select.value = value;
		apply.click();
	};
	const count = el( 'strong', { className: 'sawc-selbar__count' } );
	const bar = el( 'div', { className: 'sawc-selbar' }, [ count ] );
	const options = [ ...select.options ].filter( ( o ) => o.value !== '-1' );
	const rank = ( o: HTMLOptionElement ) =>
		[ 'mark_completed', 'mark_on-hold' ].indexOf( o.value ) + 1 || 3;
	const main = options
		.filter( ( o ) =>
			/^(mark_completed|mark_on-hold)$|packing|invoice/.test( o.value )
		)
		.sort( ( a, b ) => rank( a ) - rank( b ) );
	const trash = options.find( ( o ) => o.value === 'trash' );
	const rest = options.filter( ( o ) => ! main.includes( o ) && o !== trash );
	main.forEach( ( o ) => {
		const button = el(
			'button',
			{ type: 'button', className: 'sawc-selbar__action' },
			[ o.text.trim() ]
		);
		button.addEventListener( 'click', () => run( o.value ) );
		bar.append( button );
	} );
	if ( rest.length ) {
		const more = el( 'select', { className: 'sawc-selbar__more' } );
		more.append(
			new Option(
				__( 'More actions', 'simplified-admin-for-woocommerce' ),
				''
			)
		);
		rest.forEach( ( o ) =>
			more.append( new Option( o.text.trim(), o.value ) )
		);
		more.setAttribute(
			'aria-label',
			__( 'More actions', 'simplified-admin-for-woocommerce' )
		);
		more.addEventListener(
			'change',
			() => more.value && run( more.value )
		);
		bar.append( more );
	}
	if ( trash ) {
		const button = el(
			'button',
			{ type: 'button', className: 'sawc-selbar__trash' },
			[ trash.text.trim() ]
		);
		button.addEventListener( 'click', () => run( 'trash' ) );
		bar.append( button );
	}
	top.prepend( bar );
	watchSelection( ( n ) => {
		count.textContent = sprintf(
			/* translators: %d: number of selected orders. */
			_n(
				'%d order selected',
				'%d orders selected',
				n,
				'simplified-admin-for-woocommerce'
			),
			n
		);
	} );
}

/** HPOS rows have checkboxes without a label. */
function labelCheckboxes() {
	document
		.querySelectorAll< HTMLInputElement >( '#the-list .check-column input' )
		.forEach( ( box ) => {
			if ( box.labels?.length || box.hasAttribute( 'aria-label' ) ) {
				return;
			}
			const number = box
				.closest( 'tr' )
				?.querySelector( '.sawc-order-link' )
				?.textContent?.trim();
			if ( number ) {
				box.setAttribute(
					'aria-label',
					sprintf(
						/* translators: %s: order number, for example #1284. */
						__(
							'Select order %s',
							'simplified-admin-for-woocommerce'
						),
						number
					)
				);
			}
		} );
}

/** A click anywhere on a row opens the order, as in WooCommerce. */
function rowLinks() {
	document
		.querySelector( '.wp-list-table #the-list' )
		?.addEventListener( 'click', ( e ) => {
			const target = e.target as HTMLElement;
			if (
				target.closest(
					'a, button, input, label, select, .check-column, .row-actions'
				)
			) {
				return;
			}
			const link = target
				.closest( 'tr' )
				?.querySelector< HTMLAnchorElement >( '.sawc-order-link' );
			if ( link ) {
				window.location.href = link.href;
			}
		} );
}

domReady( () => {
	const data = window.sawcOrderList;
	if ( ! data ) {
		return;
	}
	summary( data.summary );
	arrangeFilters( __( 'Search orders', 'simplified-admin-for-woocommerce' ) );
	selectionBar();
	rowLinks();
	labelCheckboxes();
	footer( {
		...paging(),
		perPage: data.perPage,
		perPageUrl: data.perPageUrl,
		label: ( first, last, total ) =>
			sprintf(
				/* translators: 1: first row, 2: last row, 3: number of orders. */
				_n(
					'Showing %1$d–%2$d of %3$d order',
					'Showing %1$d–%2$d of %3$d orders',
					total,
					'simplified-admin-for-woocommerce'
				),
				first,
				last,
				total
			),
	} );
} );
