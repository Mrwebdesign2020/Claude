/**
 * Colour maths for branding. Mirrors includes/Palette.php; both are tested
 * with the same expectations (src/lib/palette.test.ts, tests/php/PaletteTest.php).
 */

export const DEFAULT_PRIMARY = '#2271B1';
export const DEFAULT_SIDEBAR = '#1D2327';

const WHITE = '#FFFFFF';
const BLACK = '#000000';
const INK = '#1D2327';
const MENU_TEXT = '#C3C4C7';

export type Tokens = {
	brand: string;
	'brand-dark': string;
	'brand-50': string;
	'brand-100': string;
	'on-brand': string;
	sidebar: string;
	'sidebar-sub': string;
	'sidebar-text': string;
};

const WP_DEFAULTS: Tokens = {
	brand: '#2271B1',
	'brand-dark': '#135E96',
	'brand-50': '#F0F6FC',
	'brand-100': '#C5D9ED',
	'on-brand': '#FFFFFF',
	sidebar: '#1D2327',
	'sidebar-sub': '#2C3338',
	'sidebar-text': '#C3C4C7',
};

export function normalize( input: string ): string | null {
	let hex = input.trim().replace( /^#/, '' );
	if ( /^[0-9a-f]{3}$/i.test( hex ) ) {
		hex = hex
			.split( '' )
			.map( ( c ) => c + c )
			.join( '' );
	}
	if ( ! /^[0-9a-f]{6}$/i.test( hex ) ) {
		return null;
	}
	return '#' + hex.toUpperCase();
}

export function rgb( hex: string ): [ number, number, number ] {
	const h = normalize( hex ) ?? BLACK;
	return [
		parseInt( h.slice( 1, 3 ), 16 ),
		parseInt( h.slice( 3, 5 ), 16 ),
		parseInt( h.slice( 5, 7 ), 16 ),
	];
}

export function toHex( channels: number[] ): string {
	return (
		'#' +
		channels
			.map( ( c ) =>
				Math.max( 0, Math.min( 255, Math.round( c ) ) )
					.toString( 16 )
					.padStart( 2, '0' )
					.toUpperCase()
			)
			.join( '' )
	);
}

/**
 * PHP's round() rounds halves away from zero; Math.round() rounds them up.
 * Channels are never negative, so both agree, but keep the maths identical.
 * @param a
 * @param b
 * @param amount
 */
export function mix( a: string, b: string, amount: number ): string {
	const from = rgb( a );
	const to = rgb( b );
	return toHex( from.map( ( c, i ) => c + ( to[ i ] - c ) * amount ) );
}

export function luminance( hex: string ): number {
	const [ r, g, b ] = rgb( hex ).map( ( channel ) => {
		const c = channel / 255;
		return c <= 0.04045
			? c / 12.92
			: Math.pow( ( c + 0.055 ) / 1.055, 2.4 );
	} );
	return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

export function contrast( a: string, b: string ): number {
	const la = luminance( a );
	const lb = luminance( b );
	return ( Math.max( la, lb ) + 0.05 ) / ( Math.min( la, lb ) + 0.05 );
}

export function accessible( hex: string, ratio = 4.5 ): string {
	let color = normalize( hex ) ?? DEFAULT_PRIMARY;
	let step = 0;
	while ( contrast( color, WHITE ) < ratio && step < 20 ) {
		color = mix( color, BLACK, 0.06 );
		step++;
	}
	return color;
}

export function menuText( sidebar: string ): string {
	for ( const candidate of [ MENU_TEXT, WHITE, INK ] ) {
		if ( contrast( sidebar, candidate ) >= 4.5 ) {
			return candidate;
		}
	}
	return contrast( sidebar, WHITE ) >= contrast( sidebar, INK ) ? WHITE : INK;
}

export function tokens( primaryInput: string, sidebarInput: string ): Tokens {
	const primary = normalize( primaryInput ) ?? DEFAULT_PRIMARY;
	const sidebar = normalize( sidebarInput ) ?? DEFAULT_SIDEBAR;
	const out: Tokens = { ...WP_DEFAULTS };

	if ( primary !== DEFAULT_PRIMARY ) {
		out.brand = primary;
		out[ 'brand-dark' ] = mix( primary, BLACK, 0.2 );
		out[ 'brand-50' ] = mix( primary, WHITE, 0.925 );
		out[ 'brand-100' ] = mix( primary, WHITE, 0.8 );
		out[ 'on-brand' ] = contrast( primary, WHITE ) >= 4.5 ? WHITE : INK;
	}

	if ( sidebar !== DEFAULT_SIDEBAR ) {
		out.sidebar = sidebar;
		out[ 'sidebar-sub' ] =
			luminance( sidebar ) > 0.03
				? mix( sidebar, BLACK, 0.25 )
				: mix( sidebar, WHITE, 0.08 );
		out[ 'sidebar-text' ] = menuText( sidebar );
	}

	return out;
}

/**
 * "7.5:1"
 * @param ratio
 */
export function ratioLabel( ratio: number ): string {
	return `${ ( Math.floor( ratio * 10 ) / 10 ).toFixed( 1 ) }:1`;
}

/** The built-in WordPress admin colour schemes, plus our default. */
export const PRESETS: Record<
	string,
	{ primary: string; sidebar: string } | null
> = {
	brand: null,
	wordpress: { primary: '#2271B1', sidebar: '#1D2327' },
	modern: { primary: '#3858E9', sidebar: '#1E1E1E' },
	midnight: { primary: '#E14D43', sidebar: '#363B3F' },
	ocean: { primary: '#9EBAA0', sidebar: '#738E96' },
	coffee: { primary: '#C7A589', sidebar: '#59524C' },
};
