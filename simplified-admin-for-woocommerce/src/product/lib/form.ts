/**
 * The cards read and write the fields WordPress and WooCommerce render in the
 * product form (#post), so saving still goes through their own code and hooks.
 * Each write fires input and change events, which WooCommerce's own scripts
 * (and the unsaved changes check) listen to.
 */

type Field = HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement;

export const productForm = (): HTMLFormElement | null =>
	document.getElementById( 'post' ) as HTMLFormElement | null;

/** Every element with this name inside the product form. */
export function fields( name: string ): Field[] {
	const form = productForm();
	if ( ! form ) {
		return [];
	}
	return Array.from(
		form.querySelectorAll< Field >( `[name="${ CSS.escape( name ) }"]` )
	);
}

export const hasField = ( name: string ): boolean => fields( name ).length > 0;

function notify( element: Element ): void {
	element.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	element.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

/** The value of a text field, select or checked radio; "" when missing. */
export function readValue( name: string ): string {
	const list = fields( name );
	const first = list[ 0 ];
	if ( ! first ) {
		return '';
	}
	if ( first instanceof HTMLInputElement && first.type === 'radio' ) {
		const checked = list.find(
			( el ) => ( el as HTMLInputElement ).checked
		);
		return checked ? checked.value : '';
	}
	if ( first instanceof HTMLInputElement && first.type === 'checkbox' ) {
		return first.checked ? first.value : '';
	}
	return first.value;
}

/** Writes a text field, select or radio group; creates a hidden input when the field is missing. */
export function writeValue( name: string, value: string ): void {
	const list = fields( name );
	const first = list[ 0 ];
	if ( ! first ) {
		const form = productForm();
		if ( form ) {
			const input = document.createElement( 'input' );
			input.type = 'hidden';
			input.name = name;
			input.value = value;
			form.appendChild( input );
		}
		return;
	}
	if ( first instanceof HTMLInputElement && first.type === 'radio' ) {
		const target = list.find( ( el ) => el.value === value ) as
			HTMLInputElement | undefined;
		if ( target && ! target.checked ) {
			target.checked = true;
			notify( target );
		}
		return;
	}
	if ( first.value !== value ) {
		first.value = value;
		notify( first );
	}
}

export function readChecked( name: string ): boolean {
	const first = fields( name )[ 0 ];
	return first instanceof HTMLInputElement && first.checked;
}

export function writeChecked( name: string, checked: boolean ): void {
	const first = fields( name )[ 0 ];
	if ( first instanceof HTMLInputElement && first.checked !== checked ) {
		first.checked = checked;
		notify( first );
	}
}

/** Checked checkbox values of a list such as tax_input[product_cat][]. */
export function readCheckedValues( name: string ): string[] {
	return fields( name )
		.filter( ( el ) => ( el as HTMLInputElement ).checked )
		.map( ( el ) => el.value );
}

/** Checks exactly these values in a checkbox list. Values without a checkbox get a hidden input. */
export function writeCheckedValues( name: string, values: string[] ): void {
	const list = fields( name ) as HTMLInputElement[];
	const want = new Set( values );
	const seen = new Set< string >();
	for ( const el of list ) {
		if ( el.type === 'hidden' ) {
			// One we added earlier.
			if ( ! want.has( el.value ) || seen.has( el.value ) ) {
				el.remove();
			} else {
				seen.add( el.value );
			}
			continue;
		}
		// The same term can appear twice ("Most used" tab); keep them in step.
		const checked = want.has( el.value );
		if ( el.checked !== checked ) {
			el.checked = checked;
			notify( el );
		}
		if ( checked ) {
			seen.add( el.value );
		}
	}
	const form = productForm();
	for ( const value of values ) {
		if ( ! seen.has( value ) && form ) {
			const input = document.createElement( 'input' );
			input.type = 'hidden';
			input.name = name;
			input.value = value;
			form.appendChild( input );
			notify( input );
		}
	}
}

/** Selected options of a multiple select such as upsell_ids[]. */
export function readSelected( name: string ): string[] {
	const select = fields( name )[ 0 ];
	return select instanceof HTMLSelectElement
		? Array.from( select.selectedOptions ).map( ( o ) => o.value )
		: [];
}

/** Selects exactly these options, adding options that are missing. */
export function writeSelected(
	name: string,
	items: { value: string; label: string }[]
): void {
	const select = fields( name )[ 0 ];
	if ( ! ( select instanceof HTMLSelectElement ) ) {
		return;
	}
	const want = new Set( items.map( ( i ) => i.value ) );
	for ( const option of Array.from( select.options ) ) {
		option.selected = want.has( option.value );
	}
	for ( const item of items ) {
		if (
			! Array.from( select.options ).some(
				( o ) => o.value === item.value
			)
		) {
			select.add( new Option( item.label, item.value, true, true ) );
		}
	}
	notify( select );
}

/** WooCommerce shows prices with the store's decimal separator: "29,95" <=> "29.95". */
export const fromLocal = ( value: string, decimal: string ): string =>
	decimal === '.' ? value.trim() : value.trim().replace( decimal, '.' );

export const toLocal = ( value: string, decimal: string ): string =>
	decimal === '.' ? value : value.replace( '.', decimal );
