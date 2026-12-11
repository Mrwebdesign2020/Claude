import type { VariantsData, Variation } from '../types';

const FIELDS: ( keyof Variation )[] = [
	'regular_price',
	'sale_price',
	'sku',
	'stock',
	'image_id',
	'enabled',
	'weight',
	'length',
	'width',
	'height',
	'shipping_class',
	'description',
];

/**
 * Number of unsaved changes, for the save bar: one per changed attribute,
 * per changed field of an existing variation, and per added or removed
 * variation.
 * @param saved
 * @param current
 */
export function countChanges(
	saved: VariantsData,
	current: VariantsData
): number {
	let changes = 0;

	const savedAttributes = new Map(
		saved.attributes.map( ( a ) => [ a.uid, a ] )
	);
	for ( const attribute of current.attributes ) {
		const before = savedAttributes.get( attribute.uid );
		if (
			! before ||
			JSON.stringify( before ) !== JSON.stringify( attribute )
		) {
			changes++;
		}
		savedAttributes.delete( attribute.uid );
	}
	changes += savedAttributes.size;

	const savedVariations = new Map(
		saved.variations.map( ( v ) => [ v.id, v ] )
	);
	const kept = new Set< number >();
	for ( const variation of current.variations ) {
		const before = variation.id
			? savedVariations.get( variation.id )
			: undefined;
		if ( ! before ) {
			changes++;
			continue;
		}
		kept.add( variation.id );
		for ( const field of FIELDS ) {
			if ( before[ field ] !== variation[ field ] ) {
				changes++;
			}
		}
		if (
			JSON.stringify( before.attributes ) !==
			JSON.stringify( variation.attributes )
		) {
			changes++;
		}
	}
	changes += saved.variations.filter( ( v ) => ! kept.has( v.id ) ).length;

	return changes;
}
