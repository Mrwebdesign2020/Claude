import type { CatalogEntry, CatalogItem } from './types';

export const ALWAYS = 'dashboard';

/**
 * The items a profile shows on this site, in menu order: core items in the
 * order of the menu spec, then other plugins' items in catalog order.
 * Items that don't exist here (no WooCommerce, say) are left out.
 *
 * @param ids   Item ids of the profile.
 * @param items Catalog items: what this site has.
 * @param order Core ids in menu order.
 */
export function visible(
	ids: string[],
	items: CatalogItem[],
	order: string[]
): CatalogItem[] {
	const chosen = new Set( [ ALWAYS, ...ids ] );
	const byId = new Map( items.map( ( item ) => [ item.id, item ] ) );
	const result: CatalogItem[] = [];
	for ( const id of order ) {
		const item = byId.get( id );
		if ( item && chosen.has( id ) ) {
			result.push( item );
		}
	}
	for ( const item of items ) {
		if ( ! order.includes( item.id ) && chosen.has( item.id ) ) {
			result.push( item );
		}
	}
	return result;
}

/**
 * Top-level entries of the full menu that the profile hides.
 *
 * @param top   The full menu's top-level entries.
 * @param shown Result of visible().
 */
export function hiddenCount(
	top: CatalogEntry[],
	shown: CatalogItem[]
): number {
	const ids = new Set( shown.map( ( item ) => item.id ) );
	return top.filter( ( entry ) => ! ids.has( entry.id ) ).length;
}

/**
 * Adds or removes one id, keeping Dashboard.
 *
 * @param ids Current ids.
 * @param id  Id to switch.
 * @param on  Whether it should be shown.
 */
export function toggle( ids: string[], id: string, on: boolean ): string[] {
	if ( id === ALWAYS ) {
		return ids;
	}
	const rest = ids.filter( ( item ) => item !== id );
	return on ? [ ...rest, id ] : rest;
}
