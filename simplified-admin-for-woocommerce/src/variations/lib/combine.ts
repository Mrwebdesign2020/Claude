import type { Attribute, Variation } from '../types';

export type Combo = Record< string, string >;

/** Attributes that take part in variations: named and with at least one value. */
export function activeAttributes( attributes: Attribute[] ): Attribute[] {
	return attributes.filter(
		( attribute ) =>
			attribute.name.trim() !== '' && attribute.values.length > 0
	);
}

/** Every combination of values, first attribute outermost. */
export function combinations( attributes: Attribute[] ): Combo[] {
	const active = activeAttributes( attributes );
	if ( ! active.length ) {
		return [];
	}
	return active.reduce< Combo[] >(
		( combos, attribute ) =>
			combos.flatMap( ( combo ) =>
				attribute.values.map( ( value ) => ( {
					...combo,
					[ attribute.uid ]: value.key,
				} ) )
			),
		[ {} ]
	);
}

/** Number of variations the attributes make, without building them. */
export function countCombinations( attributes: Attribute[] ): number {
	const active = activeAttributes( attributes );
	return active.length
		? active.reduce(
				( total, attribute ) => total * attribute.values.length,
				1
			)
		: 0;
}

/**
 * How well an existing variation fits a combination: the number of equal
 * values, or -1 when a value conflicts. Missing values (an attribute that was
 * just added, or "any") fit everything.
 * @param combo
 * @param variation
 */
export function score( combo: Combo, variation: Variation ): number {
	let matches = 0;
	for ( const [ uid, key ] of Object.entries( combo ) ) {
		const current = variation.attributes[ uid ];
		if ( current === undefined || current === '' ) {
			continue;
		}
		if ( current !== key ) {
			return -1;
		}
		matches++;
	}
	return matches;
}

/**
 * Rebuilds the variations after the attributes changed.
 *
 * Every combination gets a row. Existing variations are kept where they fit:
 * exact matches first, then the closest partial match (adding "Material"
 * keeps Black / S as Black / S / Cotton). New rows copy the price of the most
 * similar variation and the image of their group, so nothing has to be filled
 * in twice. Variations that fit no combination are dropped.
 * @param attributes
 * @param current
 */
export function rebuild(
	attributes: Attribute[],
	current: Variation[],
	seed: Partial< Pick< Variation, 'regular_price' | 'sale_price' > > = {}
): Variation[] {
	const combos = combinations( attributes );
	const used = new Set< number >();
	const result: ( Variation | null )[] = combos.map( () => null );
	const size = ( combo: Combo ) => Object.keys( combo ).length;

	// Pass 1: exact matches.
	combos.forEach( ( combo, index ) => {
		const match = current.findIndex(
			( variation, i ) =>
				! used.has( i ) && score( combo, variation ) === size( combo )
		);
		if ( match !== -1 ) {
			used.add( match );
			result[ index ] = { ...current[ match ], attributes: combo };
		}
	} );

	// Pass 2: best partial match among what is left.
	combos.forEach( ( combo, index ) => {
		if ( result[ index ] ) {
			return;
		}
		let best = -1;
		let bestScore = 0;
		current.forEach( ( variation, i ) => {
			const s = used.has( i ) ? -1 : score( combo, variation );
			if ( s > bestScore ) {
				best = i;
				bestScore = s;
			}
		} );
		if ( best !== -1 ) {
			used.add( best );
			result[ index ] = { ...current[ best ], attributes: combo };
		}
	} );

	// Pass 3: new rows, prefilled from their closest relative.
	const firstUid = activeAttributes( attributes )[ 0 ]?.uid;
	return combos.map( ( combo, index ) => {
		const kept = result[ index ];
		if ( kept ) {
			return kept;
		}
		let relative: Variation | undefined;
		let relativeScore = 0;
		for ( const variation of current ) {
			const s = score( combo, variation );
			if ( s > relativeScore ) {
				relative = variation;
				relativeScore = s;
			}
		}
		const group = firstUid
			? current.find(
					( variation ) =>
						variation.image_id &&
						variation.attributes[ firstUid ] === combo[ firstUid ]
				)
			: undefined;
		const priced =
			relative ??
			current.find( ( variation ) => variation.regular_price !== '' );
		return {
			...blankVariation( combo ),
			// The first variations of a simple product start at its price.
			regular_price: priced?.regular_price ?? seed.regular_price ?? '',
			sale_price: priced ? '' : ( seed.sale_price ?? '' ),
			image_id: group?.image_id ?? 0,
			image_url: group?.image_url ?? '',
			// Usually the same garment, so the same parcel.
			weight: priced?.weight ?? '',
			length: priced?.length ?? '',
			width: priced?.width ?? '',
			height: priced?.height ?? '',
			shipping_class: priced?.shipping_class ?? 0,
		};
	} );
}

/** A new, empty variation for a combination. */
export function blankVariation( combo: Combo ): Variation {
	return {
		id: 0,
		attributes: combo,
		enabled: true,
		regular_price: '',
		sale_price: '',
		sku: '',
		stock: null,
		image_id: 0,
		image_url: '',
		weight: '',
		length: '',
		width: '',
		height: '',
		shipping_class: 0,
		description: '',
	};
}

/** "Black / S" */
export function variationTitle(
	attributes: Attribute[],
	variation: Variation
): string {
	return activeAttributes( attributes )
		.map( ( attribute ) =>
			valueLabel( attribute, variation.attributes[ attribute.uid ] )
		)
		.join( ' / ' );
}

/** "Color: Black · Size: S" */
export function variationDetails(
	attributes: Attribute[],
	variation: Variation
): string {
	return activeAttributes( attributes )
		.map(
			( attribute ) =>
				`${ attribute.name }: ${ valueLabel( attribute, variation.attributes[ attribute.uid ] ) }`
		)
		.join( ' · ' );
}

/** Label of a value key, or the key itself. */
export function valueLabel(
	attribute: Attribute,
	key: string | undefined
): string {
	return (
		attribute.values.find( ( value ) => value.key === key )?.label ??
		key ??
		''
	);
}

/**
 * Variations in the order of their attribute values (the order the editor
 * shows), whatever order WooCommerce saved them in. Rows that fit no
 * combination go last.
 * @param attributes
 * @param variations
 */
export function sortByCombination(
	attributes: Attribute[],
	variations: Variation[]
): Variation[] {
	const active = activeAttributes( attributes );
	const rank = ( v: Variation ) =>
		active.reduce( ( total, attribute ) => {
			const index = attribute.values.findIndex(
				( value ) => value.key === v.attributes[ attribute.uid ]
			);
			return (
				total * ( attribute.values.length + 1 ) +
				( index === -1 ? attribute.values.length : index )
			);
		}, 0 );
	return [ ...variations ].sort( ( a, b ) => rank( a ) - rank( b ) );
}
