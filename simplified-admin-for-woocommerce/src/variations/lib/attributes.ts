import type { Attribute, Display, GlobalAttribute, Value } from '../types';

let counter = 0;

/** A uid for an attribute added in the editor. */
export function newUid(): string {
	counter++;
	return `new-${ Date.now().toString( 36 ) }-${ counter }`;
}

/** The global attribute with this name, ignoring case. */
export function findGlobal(
	name: string,
	globals: GlobalAttribute[]
): GlobalAttribute | undefined {
	const wanted = name.trim().toLowerCase();
	return wanted
		? globals.find( ( g ) => g.label.trim().toLowerCase() === wanted )
		: undefined;
}

/**
 * A value for a label: the existing global value when there is one (so its
 * slug and swatch colour are reused), otherwise a new value keyed by its label.
 * @param label
 * @param global
 * @param color
 */
export function makeValue(
	label: string,
	global?: GlobalAttribute,
	color: string | null = null
): Value {
	const existing = global?.values.find(
		( v ) => v.label.toLowerCase() === label.trim().toLowerCase()
	);
	if ( existing ) {
		return { ...existing, color: existing.color ?? color };
	}
	return { key: label.trim(), label: label.trim(), color };
}

/**
 * Renames an attribute. A name that matches a global attribute (Products ›
 * Attributes) uses it, so values are shared with other products; any other
 * name makes an attribute for this product only.
 * @param attribute
 * @param name
 * @param globals
 */
export function renameAttribute(
	attribute: Attribute,
	name: string,
	globals: GlobalAttribute[]
): Attribute {
	const global = findGlobal( name, globals );
	const taxonomy = global?.taxonomy ?? '';
	if ( taxonomy === attribute.taxonomy ) {
		return { ...attribute, name };
	}
	return {
		...attribute,
		name,
		taxonomy,
		values: attribute.values.map( ( v ) =>
			makeValue( v.label, global, v.color )
		),
	};
}

/** Whether a label is already one of the attribute's values. */
export function hasValue( attribute: Attribute, label: string ): boolean {
	const wanted = label.trim().toLowerCase();
	return attribute.values.some( ( v ) => v.label.toLowerCase() === wanted );
}

/** A guess at how an attribute shows on the product page. */
export function defaultDisplay( name: string ): Display {
	return /colou?r|kleur/i.test( name ) ? 'color' : 'buttons';
}

/** Colours for common colour names, so new colour values start with a swatch. */
const NAMED: Record< string, string > = {
	black: '#1D2327',
	white: '#FFFFFF',
	grey: '#8C8F94',
	gray: '#8C8F94',
	red: '#D63638',
	blue: '#2271B1',
	navy: '#1F2A44',
	green: '#2F5D50',
	yellow: '#F2C94C',
	sand: '#D8C3A5',
	beige: '#E8DCC8',
	brown: '#7A5537',
	pink: '#F3B3C2',
	orange: '#E07B39',
	purple: '#6B4E9B',
};

export function guessColor( label: string ): string | null {
	return NAMED[ label.trim().toLowerCase() ] ?? null;
}

type Preset = {
	name: string;
	display: Display;
	values: string[];
};

export const PRESETS: Record< 'size' | 'color' | 'material', Preset > = {
	size: { name: 'Size', display: 'buttons', values: [ 'S', 'M', 'L', 'XL' ] },
	color: { name: 'Color', display: 'color', values: [ 'Black', 'White' ] },
	material: {
		name: 'Material',
		display: 'buttons',
		values: [ 'Cotton', 'Linen' ],
	},
};

export const TEMPLATES: Record< 'clothing' | 'shoes' | 'rings', Preset[] > = {
	clothing: [ PRESETS.size, PRESETS.color ],
	shoes: [
		{
			name: 'Size',
			display: 'buttons',
			values: [ '38', '39', '40', '41', '42', '43', '44', '45', '46' ],
		},
	],
	rings: [
		{
			name: 'Ring size',
			display: 'buttons',
			values: [ '48', '50', '52', '54', '56', '58', '60' ],
		},
	],
};

/** An attribute from a preset, using the matching global attribute if there is one. */
export function fromPreset(
	preset: Preset,
	globals: GlobalAttribute[]
): Attribute {
	const global = findGlobal( preset.name, globals );
	return {
		uid: newUid(),
		name: global?.label ?? preset.name,
		taxonomy: global?.taxonomy ?? '',
		display: preset.display,
		values: preset.values.map( ( label ) =>
			makeValue(
				label,
				global,
				preset.display === 'color' ? guessColor( label ) : null
			)
		),
	};
}
