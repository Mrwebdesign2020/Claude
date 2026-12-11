import type { Variation } from '../types';

export type StockState = 'instock' | 'low' | 'outofstock' | 'onbackorder';

/** Stock badge for a variation. Untracked stock uses the saved stock status. */
export function stockState(
	variation: Variation,
	lowStock: number
): StockState {
	if ( variation.stock === null ) {
		if (
			variation.stock_status === 'outofstock' ||
			variation.stock_status === 'onbackorder'
		) {
			return variation.stock_status;
		}
		return 'instock';
	}
	if ( variation.stock <= 0 ) {
		return 'outofstock';
	}
	return variation.stock <= lowStock ? 'low' : 'instock';
}
