import type { Currency } from '../types';

/** "29.95" (as WooCommerce stores it) => "29,95" for the store's separators. */
export function formatAmount( value: string, currency: Currency ): string {
	if ( value === '' || Number.isNaN( Number( value ) ) ) {
		return value;
	}
	const [ whole, fraction = '' ] = Number( value )
		.toFixed( currency.decimals )
		.split( '.' );
	const grouped = whole.replace( /\B(?=(\d{3})+(?!\d))/g, currency.thousand );
	return fraction
		? `${ grouped }${ currency.decimal }${ fraction }`
		: grouped;
}

/**
 * What someone typed => "29.95", "" for empty, or null when it is not a price.
 * Accepts the store's separators and a plain dot.
 * @param input
 * @param currency
 */
export function parseAmount(
	input: string,
	currency: Currency
): string | null {
	let text = input.trim().replace( currency.symbol, '' ).replace( /\s/g, '' );
	if ( text === '' ) {
		return '';
	}
	if ( currency.thousand && currency.thousand !== currency.decimal ) {
		text = text.split( currency.thousand ).join( '' );
	}
	if ( currency.decimal !== '.' ) {
		text = text.replace( currency.decimal, '.' );
	}
	if ( ! /^\d+(\.\d+)?$/.test( text ) ) {
		return null;
	}
	return text;
}

/** "€ 29,95" or "29,95 €", following the WooCommerce currency position. */
export function formatMoney( value: string, currency: Currency ): string {
	const amount = formatAmount( value, currency );
	switch ( currency.position ) {
		case 'right':
			return `${ amount }${ currency.symbol }`;
		case 'right_space':
			return `${ amount } ${ currency.symbol }`;
		case 'left':
			return `${ currency.symbol }${ amount }`;
		default:
			return `${ currency.symbol } ${ amount }`;
	}
}

/** "€ 29,95" or "€ 29,95 – € 34,95" for a list of prices. */
export function priceRange( values: string[], currency: Currency ): string {
	const numbers = values.filter( ( v ) => v !== '' ).map( Number );
	if ( ! numbers.length ) {
		return '';
	}
	const min = Math.min( ...numbers );
	const max = Math.max( ...numbers );
	const low = formatMoney( String( min ), currency );
	return min === max
		? low
		: `${ low } – ${ formatMoney( String( max ), currency ) }`;
}
