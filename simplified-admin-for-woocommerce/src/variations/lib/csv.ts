import { __, sprintf } from '@wordpress/i18n';
import type { Attribute, Variation } from '../types';
import { activeAttributes, valueLabel } from './combine';

/** Columns after the attribute columns, in export order. */
export const COLUMNS = [
	'Enabled',
	'Price',
	'Sale price',
	'SKU',
	'Stock',
	'Weight',
	'Length',
	'Width',
	'Height',
	'Description',
] as const;

type Column = ( typeof COLUMNS )[ number ];

const quote = ( cell: string ) =>
	/[",;\n\r]/.test( cell ) ? `"${ cell.replace( /"/g, '""' ) }"` : cell;

const cells = ( v: Variation ): Record< Column, string > => ( {
	Enabled: v.enabled ? 'yes' : 'no',
	Price: v.regular_price,
	'Sale price': v.sale_price,
	SKU: v.sku,
	Stock: v.stock === null ? '' : String( v.stock ),
	Weight: v.weight,
	Length: v.length,
	Width: v.width,
	Height: v.height,
	Description: v.description,
} );

/**
 * The variations as CSV: one column per attribute, then the fields. Starts
 * with a byte order mark so Excel reads accented characters correctly.
 * @param attributes
 * @param variations
 */
export function toCsv(
	attributes: Attribute[],
	variations: Variation[]
): string {
	const active = activeAttributes( attributes );
	const lines = [
		[ ...active.map( ( a ) => a.name ), ...COLUMNS ]
			.map( quote )
			.join( ',' ),
		...variations.map( ( v ) => {
			const fields = cells( v );
			return [
				...active.map( ( a ) =>
					valueLabel( a, v.attributes[ a.uid ] )
				),
				...COLUMNS.map( ( c ) => fields[ c ] ),
			]
				.map( quote )
				.join( ',' );
		} ),
	];
	return '\uFEFF' + lines.join( '\r\n' ) + '\r\n';
}

/**
 * Parses CSV text into rows of cells. Handles quotes, escaped quotes, line
 * breaks inside quotes, and both comma and semicolon separators (Excel uses
 * a semicolon in many European locales).
 * @param text
 */
export function parseCsv( text: string ): string[][] {
	const source = text.replace( /^\uFEFF/, '' );
	const firstLine = source.split( /\r?\n/, 1 )[ 0 ] ?? '';
	const outside = firstLine.replace( /"[^"]*"/g, '' );
	const separator =
		( outside.match( /;/g )?.length ?? 0 ) >
		( outside.match( /,/g )?.length ?? 0 )
			? ';'
			: ',';

	const rows: string[][] = [];
	let row: string[] = [];
	let cell = '';
	let quoted = false;
	for ( let i = 0; i < source.length; i++ ) {
		const char = source[ i ];
		if ( quoted ) {
			if ( char === '"' && source[ i + 1 ] === '"' ) {
				cell += '"';
				i++;
			} else if ( char === '"' ) {
				quoted = false;
			} else {
				cell += char;
			}
		} else if ( char === '"' ) {
			quoted = true;
		} else if ( char === separator ) {
			row.push( cell );
			cell = '';
		} else if ( char === '\n' || char === '\r' ) {
			if ( char === '\r' && source[ i + 1 ] === '\n' ) {
				i++;
			}
			row.push( cell );
			rows.push( row );
			row = [];
			cell = '';
		} else {
			cell += char;
		}
	}
	if ( cell !== '' || row.length ) {
		row.push( cell );
		rows.push( row );
	}
	return rows.filter( ( r ) => r.some( ( c ) => c.trim() !== '' ) );
}

export type ImportResult = {
	variations: Variation[];
	updated: number;
	/** 1-based line numbers (header is line 1) that matched no variation. */
	unmatched: number[];
	/** Messages about cells that were skipped. */
	problems: string[];
};

/** "29,95" or "29.95" => "29.95"; null when not a number. */
const decimal = ( raw: string ): string | null => {
	const text = raw.trim().replace( /\s/g, '' );
	if ( text === '' ) {
		return '';
	}
	const normalized = /^\d+,\d+$/.test( text )
		? text.replace( ',', '.' )
		: text;
	return /^\d+(\.\d+)?$/.test( normalized ) ? normalized : null;
};

const fold = ( s: string ) => s.trim().toLowerCase();

/**
 * Applies imported rows to the variations. Rows are matched by their
 * attribute values (all attribute columns present) or else by SKU. Only
 * columns in the file change; an empty cell clears the field. Nothing is
 * added or removed: unmatched rows are reported.
 * @param attributes
 * @param variations
 * @param rows
 */
export function applyCsv(
	attributes: Attribute[],
	variations: Variation[],
	rows: string[][]
): ImportResult {
	const [ header = [], ...body ] = rows;
	const index = new Map( header.map( ( h, i ) => [ fold( h ), i ] ) );
	const active = activeAttributes( attributes );
	const byAttributes =
		active.length > 0 &&
		active.every( ( a ) => index.has( fold( a.name ) ) );
	const skuColumn = index.get( 'sku' );
	const problems: string[] = [];
	const unmatched: number[] = [];
	const next = [ ...variations ];
	const touched = new Set< number >();

	body.forEach( ( row, i ) => {
		const line = i + 2;
		const cell = ( column: string ) => {
			const at = index.get( fold( column ) );
			return at === undefined ? undefined : ( row[ at ] ?? '' ).trim();
		};

		let target = -1;
		if ( byAttributes ) {
			target = next.findIndex( ( v ) =>
				active.every(
					( a ) =>
						fold( valueLabel( a, v.attributes[ a.uid ] ) ) ===
						fold( cell( a.name ) ?? '' )
				)
			);
		} else if ( skuColumn !== undefined && cell( 'SKU' ) ) {
			target = next.findIndex(
				( v ) => v.sku !== '' && v.sku === cell( 'SKU' )
			);
		}
		if ( target === -1 ) {
			unmatched.push( line );
			return;
		}

		const patch: Partial< Variation > = {};
		const invalid = ( raw: string, column: string ) =>
			problems.push(
				sprintf(
					/* translators: 1: line number, 2: cell text, 3: column name. */
					__(
						'Line %1$d: “%2$s” in the %3$s column is not a number, so it was skipped.',
						'simplified-admin-for-woocommerce'
					),
					line,
					raw,
					column
				)
			);
		const number = ( column: Column, field: keyof Variation ) => {
			const raw = cell( column );
			if ( raw === undefined ) {
				return;
			}
			const value = decimal( raw );
			if ( value === null ) {
				invalid( raw, column );
			} else {
				( patch as Record< string, unknown > )[ field ] = value;
			}
		};
		number( 'Price', 'regular_price' );
		number( 'Sale price', 'sale_price' );
		number( 'Weight', 'weight' );
		number( 'Length', 'length' );
		number( 'Width', 'width' );
		number( 'Height', 'height' );

		const stock = cell( 'Stock' );
		if ( stock !== undefined ) {
			if ( stock === '' ) {
				patch.stock = null;
			} else if ( /^-?\d+$/.test( stock ) ) {
				patch.stock = parseInt( stock, 10 );
			} else {
				invalid( stock, 'Stock' );
			}
		}
		const enabled = cell( 'Enabled' );
		if ( enabled !== undefined && enabled !== '' ) {
			patch.enabled = ! /^(no|n|0|false|off)$/i.test( enabled );
		}
		const sku = cell( 'SKU' );
		if ( byAttributes && sku !== undefined ) {
			patch.sku = sku;
		}
		const description = cell( 'Description' );
		if ( description !== undefined ) {
			patch.description = description;
		}

		next[ target ] = { ...next[ target ], ...patch };
		touched.add( target );
	} );

	return {
		variations: next,
		updated: touched.size,
		unmatched,
		problems,
	};
}
