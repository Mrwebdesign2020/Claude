/** Profit and margin from a selling price and the cost of goods. Prices use a dot: "29.95". */
export function profitAndMargin(
	price: string,
	cost: string
): { profit: string; margin: string } | null {
	const p = Number( price );
	const c = Number( cost );
	if (
		price === '' ||
		cost === '' ||
		! Number.isFinite( p ) ||
		! Number.isFinite( c ) ||
		p <= 0
	) {
		return null;
	}
	const profit = Math.round( ( p - c ) * 100 ) / 100;
	const margin = Math.round( ( ( p - c ) / p ) * 1000 ) / 10;
	return { profit: profit.toFixed( 2 ), margin: margin.toFixed( 1 ) };
}

/** What customers pay: the sale price when it is set and lower than the regular price. */
export function activePrice( regular: string, sale: string ): string {
	if (
		sale !== '' &&
		( regular === '' || Number( sale ) < Number( regular ) )
	) {
		return sale;
	}
	return regular;
}

/** True when a sale price is set but not lower than the regular price. */
export const badSale = ( regular: string, sale: string ): boolean =>
	sale !== '' && regular !== '' && Number( sale ) >= Number( regular );
