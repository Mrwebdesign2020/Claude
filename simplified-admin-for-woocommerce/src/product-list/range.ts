/** First and last row number on this page: page 2 of 20 per page with 8 rows => [21, 28]. */
export function pageRange(
	page: number,
	perPage: number,
	shown: number
): [ number, number ] {
	if ( shown <= 0 ) {
		return [ 0, 0 ];
	}
	const first = ( Math.max( 1, page ) - 1 ) * perPage + 1;
	return [ first, first + shown - 1 ];
}

/** A stock number typed in the list: "" stops tracking, otherwise a whole number. */
export function parseStock( text: string ): number | null | undefined {
	const value = text.trim();
	if ( value === '' ) {
		return null;
	}
	return /^-?\d+$/.test( value ) ? parseInt( value, 10 ) : undefined;
}
