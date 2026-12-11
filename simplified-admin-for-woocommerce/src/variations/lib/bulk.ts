import type { Variation } from '../types';

export type AdjustMode = 'set' | 'increase' | 'decrease';
export type AdjustUnit = 'percent' | 'fixed';

export type Adjustment = {
	mode: AdjustMode;
	amount: number;
	unit: AdjustUnit;
	/** End every price in .95 (29.95, 32.95), the usual retail ending. */
	round95: boolean;
};

/** A number as WooCommerce stores prices: "29.95", "30", never "30.00000001". */
export function toPrice( value: number, decimals: number ): string {
	const fixed = Math.max( 0, value ).toFixed( decimals );
	return decimals > 0 ? fixed.replace( /\.?0+$/, '' ) : fixed;
}

/** 30.745 => 30.95, 32.10 => 32.95. Whole number below, plus .95. */
export function roundTo95( value: number ): number {
	return Math.floor( value ) + 0.95;
}

/**
 * The new price after an adjustment. Empty prices stay empty unless the
 * adjustment sets a price.
 * @param price
 * @param adjustment
 * @param decimals
 */
export function adjustPrice(
	price: string,
	adjustment: Adjustment,
	decimals: number
): string {
	const { mode, amount, unit, round95 } = adjustment;
	if ( mode !== 'set' && price === '' ) {
		return '';
	}
	const current = Number( price );
	let next: number;
	if ( mode === 'set' ) {
		next = amount;
	} else {
		const delta = unit === 'percent' ? ( current * amount ) / 100 : amount;
		next = mode === 'increase' ? current + delta : current - delta;
	}
	if ( round95 && next > 0 ) {
		next = roundTo95( next );
	}
	// Floating point: 27.95 * 1.1 is 30.745000000000005.
	next = Math.round( next * 10 ** decimals ) / 10 ** decimals;
	return toPrice( next, decimals );
}

export type SaleMode = 'set' | 'percent' | 'remove';

/**
 * The sale price after a bulk change: a fixed price, a percentage off the
 * regular price, or no sale.
 * @param variation
 * @param mode
 * @param amount
 * @param decimals
 */
export function salePrice(
	variation: Variation,
	mode: SaleMode,
	amount: number,
	decimals: number
): string {
	if ( mode === 'remove' ) {
		return '';
	}
	if ( mode === 'set' ) {
		return toPrice( amount, decimals );
	}
	if ( variation.regular_price === '' ) {
		return variation.sale_price;
	}
	const off = ( Number( variation.regular_price ) * amount ) / 100;
	const next =
		Math.round(
			( Number( variation.regular_price ) - off ) * 10 ** decimals
		) /
		10 ** decimals;
	return toPrice( next, decimals );
}

export type StockMode = 'set' | 'add' | 'untrack';

/**
 * Stock after a bulk change. "add" takes a negative amount to remove stock
 * and starts from 0 when stock was not tracked.
 * @param stock
 * @param mode
 * @param amount
 */
export function bulkStock(
	stock: number | null,
	mode: StockMode,
	amount: number
): number | null {
	if ( mode === 'untrack' ) {
		return null;
	}
	if ( mode === 'set' ) {
		return Math.round( amount );
	}
	return ( stock ?? 0 ) + Math.round( amount );
}

/** Variations whose sale price would not be below the price. */
export function badSales( variations: Variation[] ): Variation[] {
	return variations.filter(
		( v ) =>
			v.sale_price !== '' &&
			v.regular_price !== '' &&
			Number( v.sale_price ) >= Number( v.regular_price )
	);
}
