/**
 * Pure rules for the product page swatches: which choices can be bought,
 * what the notes say and how choices go in the URL. No DOM here.
 */

/** One variation: its attributes ("" means any value) and whether it can be bought. */
export type Variant = { a: Record< string, string >; s: boolean };

/** Chosen value per field (attribute_pa_color => "sand"); "" when nothing is chosen. */
export type Selection = Record< string, string >;

/** in: can be bought; out: exists but sold out; none: no such combination. */
export type Status = 'in' | 'out' | 'none';

/**
 * Whether a variation fits the chosen values.
 *
 * @param variant   Variation.
 * @param selection Chosen values; empty values are ignored.
 */
export function matches( variant: Variant, selection: Selection ): boolean {
	return Object.entries( selection ).every( ( [ field, value ] ) => {
		if ( ! value ) {
			return true;
		}
		const own = variant.a[ field ];
		return own === undefined || own === '' || own === value;
	} );
}

/**
 * Status of one value when it would be chosen next to the other chosen values.
 *
 * @param variants  All variations.
 * @param selection Current choices.
 * @param field     Field of the value.
 * @param value     The value.
 */
export function status(
	variants: Variant[],
	selection: Selection,
	field: string,
	value: string
): Status {
	const next = { ...selection, [ field ]: value };
	let found = false;
	for ( const variant of variants ) {
		if ( matches( variant, next ) ) {
			if ( variant.s ) {
				return 'in';
			}
			found = true;
		}
	}
	return found ? 'out' : 'none';
}

/**
 * Values of a field that can be bought with nothing else chosen.
 *
 * @param variants All variations.
 * @param field    Field.
 * @param values   Values of that field.
 */
export function inStockValues(
	variants: Variant[],
	field: string,
	values: string[]
): string[] {
	return values.filter(
		( value ) => status( variants, {}, field, value ) === 'in'
	);
}

/**
 * The value to choose up front: only when exactly one value is in stock.
 *
 * @param variants All variations.
 * @param field    Field.
 * @param values   Values of that field.
 */
export function onlyChoice(
	variants: Variant[],
	field: string,
	values: string[]
): string | null {
	const available = inStockValues( variants, field, values );
	return available.length === 1 ? available[ 0 ] : null;
}

/**
 * Values of another field this value can be bought with ("available in Black, White").
 *
 * @param variants    All variations.
 * @param selection   Current choices.
 * @param field       Field of the value.
 * @param value       The value.
 * @param otherField  Field to list.
 * @param otherValues Values of that field.
 */
export function availableWith(
	variants: Variant[],
	selection: Selection,
	field: string,
	value: string,
	otherField: string,
	otherValues: string[]
): string[] {
	const base = { ...selection, [ field ]: value };
	return otherValues.filter(
		( other ) => status( variants, base, otherField, other ) === 'in'
	);
}

/**
 * Joins words the way people write them: "S", "S and M", "S, M and L".
 *
 * @param items Words.
 * @param and   Translated "and".
 */
export function listJoin( items: string[], and: string ): string {
	if ( items.length < 2 ) {
		return items.join( '' );
	}
	return (
		items.slice( 0, -1 ).join( ', ' ) +
		' ' +
		and +
		' ' +
		items[ items.length - 1 ]
	);
}

/**
 * Fills %s, %d and %1$s placeholders, like sprintf in PHP.
 *
 * @param text Text with placeholders.
 * @param args Values.
 */
export function format(
	text: string,
	...args: Array< string | number >
): string {
	let next = 0;
	return text.replace( /%(?:(\d+)\$)?([sd])/g, ( _match, position ) => {
		const index = position ? Number( position ) - 1 : next++;
		return String( args[ index ] ?? '' );
	} );
}

/**
 * Short URL name for a field: attribute_pa_color => color. Mirrors SwatchModel::short_name().
 *
 * @param field    Field name.
 * @param reserved Query vars WordPress already uses.
 */
export function shortName( field: string, reserved: string[] = [] ): string {
	const short = field.replace( /^attribute_(pa_)?/, '' );
	return short === '' || reserved.includes( short ) ? field : short;
}

/**
 * Choices found in the URL (?color=sand&size=l), for values that exist.
 *
 * @param search   location.search.
 * @param fields   Field => values it offers.
 * @param reserved Query vars WordPress already uses.
 */
export function readUrl(
	search: string,
	fields: Record< string, string[] >,
	reserved: string[] = []
): Selection {
	const params = new URLSearchParams( search );
	const out: Selection = {};
	for ( const [ field, values ] of Object.entries( fields ) ) {
		const raw =
			params.get( shortName( field, reserved ) ) ?? params.get( field );
		if ( raw === null ) {
			continue;
		}
		const wanted = raw.toLowerCase();
		const value = values.find( ( v ) => v.toLowerCase() === wanted );
		if ( value !== undefined ) {
			out[ field ] = value;
		}
	}
	return out;
}

/**
 * The query string with the current choices in it, other parameters kept.
 *
 * @param search    location.search.
 * @param selection Current choices.
 * @param reserved  Query vars WordPress already uses.
 */
export function writeUrl(
	search: string,
	selection: Selection,
	reserved: string[] = []
): string {
	const params = new URLSearchParams( search );
	for ( const [ field, value ] of Object.entries( selection ) ) {
		const name = shortName( field, reserved );
		params.delete( field );
		if ( value ) {
			params.set( name, value );
		} else {
			params.delete( name );
		}
	}
	const query = params.toString();
	return query ? '?' + query : '';
}
