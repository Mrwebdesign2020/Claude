/** The fields WordPress uses for the publish date: aa (year), mm, jj (day), hh, mn. */
export type DateParts = {
	aa: string;
	mm: string;
	jj: string;
	hh: string;
	mn: string;
};

const pad = ( value: string | number ) => String( value ).padStart( 2, '0' );

/** "2026-11-12T09:30" for a datetime-local input. */
export function toInputValue( parts: DateParts ): string {
	if ( ! parts.aa || ! parts.mm || ! parts.jj ) {
		return '';
	}
	return `${ parts.aa }-${ pad( parts.mm ) }-${ pad( parts.jj ) }T${ pad( parts.hh || 0 ) }:${ pad( parts.mn || 0 ) }`;
}

/** The date fields from a datetime-local value, or null when it is not a date. */
export function fromInputValue( value: string ): DateParts | null {
	const match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec( value );
	if ( ! match ) {
		return null;
	}
	return {
		aa: match[ 1 ],
		mm: match[ 2 ],
		jj: match[ 3 ],
		hh: match[ 4 ],
		mn: match[ 5 ],
	};
}

/** Whether the date is later than now (publishing then means scheduling). */
export function isFuture( parts: DateParts, now: Date = new Date() ): boolean {
	const value = toInputValue( parts );
	if ( ! value ) {
		return false;
	}
	return new Date( value ).getTime() > now.getTime() + 60000;
}
