/**
 * The bridge to WooCommerce's own order form, which stays on the page and
 * does all saving.
 */

type JQueryLike = ( el: Element ) => { trigger: ( event: string ) => void };

const form = () =>
	document
		.querySelector< HTMLFormElement >( '#poststuff' )
		?.closest( 'form' ) ?? null;

/** Sets a field of the form and tells WooCommerce's scripts (select2). */
export function setField( selector: string, value: string ): void {
	const field = form()?.querySelector< HTMLInputElement | HTMLSelectElement >(
		selector
	);
	if ( ! field ) {
		return;
	}
	field.value = value;
	const $ = ( window as unknown as { jQuery?: JQueryLike } ).jQuery;
	if ( $ ) {
		$( field ).trigger( 'change' );
	} else {
		field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}
}

export function getField( selector: string ): string {
	return (
		form()?.querySelector< HTMLInputElement | HTMLSelectElement >(
			selector
		)?.value ?? ''
	);
}

/** Saves the order with WooCommerce's own Update button. */
export function save(): void {
	const button =
		form()?.querySelector< HTMLButtonElement >( 'button.save_order' );
	if ( button ) {
		button.click();
	} else {
		form()?.requestSubmit();
	}
}

/** The order actions WooCommerce and plugins offer ("Send order details…"). */
export function orderActions(): { value: string; label: string }[] {
	const select = form()?.querySelector< HTMLSelectElement >(
		'select[name="wc_order_action"]'
	);
	return select
		? [ ...select.options ]
				.filter( ( o ) => o.value !== '' )
				.map( ( o ) => ( { value: o.value, label: o.text.trim() } ) )
		: [];
}

/** Calls back when the person changes something in WooCommerce's form. */
export function watchForm( onChange: () => void ): () => void {
	const target = form();
	const listener = ( e: Event ) => {
		if ( e.isTrusted ) {
			onChange();
		}
	};
	target?.addEventListener( 'input', listener );
	target?.addEventListener( 'change', listener );
	return () => {
		target?.removeEventListener( 'input', listener );
		target?.removeEventListener( 'change', listener );
	};
}

/**
 * Shows WooCommerce's own box, for example the items for a refund, and
 * clicks a button in it once it is visible.
 */
export function openBox( box: string, click?: string ): void {
	document.body.classList.add( 'sawc-order-native' );
	const element = document.getElementById( box );
	element?.classList.remove( 'closed' );
	window.requestAnimationFrame( () => {
		element?.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		if ( click ) {
			element?.querySelector< HTMLElement >( click )?.click();
		}
	} );
}

export function closeBoxes(): void {
	document.body.classList.remove( 'sawc-order-native' );
	window.scrollTo( { top: 0 } );
}
