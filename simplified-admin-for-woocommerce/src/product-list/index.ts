import apiFetch from '@wordpress/api-fetch';
import domReady from '@wordpress/dom-ready';
import { __, _n, sprintf } from '@wordpress/i18n';
import { formatAmount, parseAmount } from '../variations/lib/money';
import type { Currency } from '../variations/types';
import { parseStock } from './range';
import { arrangeFilters, el, footer, watchSelection } from '../lib/list-table';
import './product-list.scss';

type Data = {
	perPage: number;
	total: number;
	shown: number;
	page: number;
	perPageUrl: string;
	saveViewUrl: string;
	saveViewNonce: string;
	saveViewAction: string;
	currency: Currency;
};

declare global {
	interface Window {
		sawcProductList?: Data;
	}
}

/** A star after featured product names. */
function featuredStars() {
	document
		.querySelectorAll< HTMLElement >( '.sawc-row-data[data-featured="1"]' )
		.forEach( ( data ) => {
			const title = data.closest( 'td' )?.querySelector( '.row-title' );
			if (
				title &&
				! title.parentElement?.querySelector( '.sawc-star' )
			) {
				title.after(
					el(
						'span',
						{
							className: 'sawc-star',
							title: __(
								'Featured',
								'simplified-admin-for-woocommerce'
							),
						},
						[ '★' ]
					)
				);
			}
		} );
}

/** Double-click a price or stock value of a simple product to change it in place. */
function inlineEditing( data: Data ) {
	const table = document.querySelector( '.wp-list-table' );
	if ( ! table ) {
		return;
	}

	const start = ( cell: HTMLTableCellElement ) => {
		const row = cell.closest( 'tr' );
		const info = row?.querySelector< HTMLElement >( '.sawc-row-data' );
		const id = Number( row?.id.replace( 'post-', '' ) );
		if ( ! row || ! info || ! id || cell.querySelector( '.sawc-inline' ) ) {
			return;
		}
		if ( info.dataset.type !== 'simple' ) {
			cell.classList.add( 'sawc-inline-hint' );
			cell.setAttribute(
				'data-hint',
				__(
					'Edit variations in the product editor',
					'simplified-admin-for-woocommerce'
				)
			);
			window.setTimeout(
				() => cell.classList.remove( 'sawc-inline-hint' ),
				2000
			);
			return;
		}
		const isPrice = cell.classList.contains( 'column-price' );
		const original = cell.innerHTML;
		const input = el( 'input', {
			className: 'sawc-inline',
			value: isPrice
				? formatAmount( info.dataset.price ?? '', data.currency )
				: ( info.dataset.stock ?? '' ),
			inputMode: isPrice ? 'decimal' : 'numeric',
		} );
		input.setAttribute(
			'aria-label',
			isPrice
				? __( 'Regular price', 'simplified-admin-for-woocommerce' )
				: __(
						'Stock quantity (empty: not tracked)',
						'simplified-admin-for-woocommerce'
					)
		);
		const message = el( 'span', {
			className: 'sawc-inline-message',
			role: 'alert',
		} );
		cell.innerHTML = '';
		cell.append( input, message );
		input.focus();
		input.select();

		let done = false;
		const cancel = () => {
			done = true;
			cell.innerHTML = original;
			cell.focus();
		};
		const save = async () => {
			if ( done ) {
				return;
			}
			const body: Record< string, unknown > = {};
			if ( isPrice ) {
				const price = parseAmount( input.value, data.currency );
				if ( price === null ) {
					message.textContent = __(
						'Enter a valid price.',
						'simplified-admin-for-woocommerce'
					);
					input.focus();
					return;
				}
				if ( price === ( info.dataset.price ?? '' ) ) {
					return cancel();
				}
				body.regular_price = price;
			} else {
				const stock = parseStock( input.value );
				if ( stock === undefined ) {
					message.textContent = __(
						'Enter a whole number.',
						'simplified-admin-for-woocommerce'
					);
					input.focus();
					return;
				}
				if ( String( stock ?? '' ) === ( info.dataset.stock ?? '' ) ) {
					return cancel();
				}
				body.stock = stock;
			}
			done = true;
			input.disabled = true;
			try {
				const result = await apiFetch< {
					price_html: string;
					stock_html: string;
					price: string;
					stock: number | null;
				} >( {
					path: `/sawc/v1/products/${ id }/quick`,
					method: 'POST',
					data: body,
				} );
				info.dataset.price = result.price;
				info.dataset.stock =
					result.stock === null ? '' : String( result.stock );
				const priceCell = row.querySelector( 'td.column-price' );
				const stockCell = row.querySelector( 'td.column-sawc_stock' );
				if ( priceCell ) {
					priceCell.innerHTML = result.price_html;
				}
				if ( stockCell ) {
					stockCell.innerHTML = `<div class="sawc-stock-cell">${ result.stock_html }</div>`;
				}
				row.classList.add( 'sawc-saved' );
				window.setTimeout(
					() => row.classList.remove( 'sawc-saved' ),
					1200
				);
			} catch ( e ) {
				done = false;
				input.disabled = false;
				message.textContent =
					( e as { message?: string } ).message ??
					__( 'Could not save.', 'simplified-admin-for-woocommerce' );
				input.focus();
			}
		};
		input.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				save();
			} else if ( e.key === 'Escape' ) {
				e.preventDefault();
				cancel();
			}
		} );
		input.addEventListener( 'blur', () => window.setTimeout( save, 0 ) );
	};

	table
		.querySelectorAll< HTMLTableCellElement >(
			'tbody td.column-price, tbody td.column-sawc_stock'
		)
		.forEach( ( cell ) => {
			cell.tabIndex = 0;
			cell.title = __(
				'Double-click to edit',
				'simplified-admin-for-woocommerce'
			);
		} );
	table.addEventListener( 'dblclick', ( e ) => {
		const cell = ( e.target as Element ).closest< HTMLTableCellElement >(
			'td.column-price, td.column-sawc_stock'
		);
		if ( cell ) {
			start( cell );
		}
	} );
	table.addEventListener( 'keydown', ( e ) => {
		const target = e.target as HTMLElement;
		if (
			( e as KeyboardEvent ).key === 'Enter' &&
			target.matches( 'td.column-price, td.column-sawc_stock' )
		) {
			e.preventDefault();
			start( target as HTMLTableCellElement );
		}
	} );
}

/** "+ Save view": keeps the current filters as a named view. */
function saveView( data: Data ) {
	const views = document.querySelector( '.subsubsub' );
	if ( ! views ) {
		return;
	}
	const hasFilters =
		/[?&](product_cat|product_type|stock_status|s|sawc_stock|post_status|orderby)=[^&]/.test(
			window.location.search
		);
	const button = el(
		'button',
		{ type: 'button', className: 'sawc-save-view' },
		[ __( '+ Save view', 'simplified-admin-for-woocommerce' ) ]
	);
	button.title = hasFilters
		? __(
				'Save the current filters as a view',
				'simplified-admin-for-woocommerce'
			)
		: __(
				'Choose filters first, then save them as a view',
				'simplified-admin-for-woocommerce'
			);
	const item = el( 'li', { className: 'sawc-save-view-item' }, [ button ] );
	views.append( item );

	button.addEventListener( 'click', () => {
		const form = el( 'form', {
			method: 'post',
			action: data.saveViewUrl,
			className: 'sawc-save-view-form',
		} );
		const name = el( 'input', {
			name: 'name',
			required: true,
			maxLength: 40,
			className: 'sawc-save-view-name',
		} );
		name.setAttribute(
			'aria-label',
			__( 'View name', 'simplified-admin-for-woocommerce' )
		);
		name.placeholder = __(
			'View name',
			'simplified-admin-for-woocommerce'
		);
		form.append(
			el( 'input', {
				type: 'hidden',
				name: 'action',
				value: data.saveViewAction,
			} ),
			el( 'input', {
				type: 'hidden',
				name: '_wpnonce',
				value: data.saveViewNonce,
			} ),
			el( 'input', {
				type: 'hidden',
				name: 'query',
				value: window.location.search.replace( /^\?/, '' ),
			} ),
			name,
			el(
				'button',
				{ type: 'submit', className: 'button button-primary' },
				[ __( 'Save', 'simplified-admin-for-woocommerce' ) ]
			),
			el(
				'button',
				{
					type: 'button',
					className: 'button-link sawc-save-view-cancel',
				},
				[ __( 'Cancel', 'simplified-admin-for-woocommerce' ) ]
			)
		);
		form.querySelector( '.sawc-save-view-cancel' )?.addEventListener(
			'click',
			() => {
				form.remove();
				item.hidden = false;
				button.focus();
			}
		);
		item.hidden = true;
		views.after( form );
		name.focus();
	} );
}

function tip() {
	const form = document.getElementById( 'posts-filter' );
	if ( ! form || document.querySelector( '.sawc-list-tip' ) ) {
		return;
	}
	form.after(
		el( 'p', { className: 'sawc-list-tip' }, [
			__(
				'Tip: double-click a price or stock value to edit it right in the list. Bulk edit keeps working as in WordPress (select rows → Bulk actions).',
				'simplified-admin-for-woocommerce'
			),
		] )
	);
}

domReady( () => {
	const data = window.sawcProductList;
	if ( ! data ) {
		return;
	}
	arrangeFilters(
		__( 'Search products', 'simplified-admin-for-woocommerce' )
	);
	watchSelection();
	featuredStars();
	inlineEditing( data );
	footer( {
		...data,
		label: ( first, last, total ) =>
			sprintf(
				/* translators: 1: first row, 2: last row, 3: number of products. */
				_n(
					'Showing %1$d–%2$d of %3$d product',
					'Showing %1$d–%2$d of %3$d products',
					total,
					'simplified-admin-for-woocommerce'
				),
				first,
				last,
				total
			),
	} );
	saveView( data );
	tip();
} );
