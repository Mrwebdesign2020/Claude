/**
 * Product page swatches. WooCommerce's selects stay in the form and stay the
 * source of truth: a swatch sets its select and triggers "change", so the
 * variation script, the cart and other plugins work as before.
 */
import './swatches.scss';
import {
	availableWith,
	format,
	listJoin,
	onlyChoice,
	readUrl,
	status,
	writeUrl,
	type Selection,
	type Variant,
} from './logic';

type Gallery = { html: string; label: string };

type Data = {
	product: number;
	variants: Variant[];
	galleries: {
		default: string;
		values: Record< string, Record< string, Gallery > >;
	};
	reserved: string[];
	mobileBar: boolean;
	strings: Record< string, string >;
	priceLabel: string;
};

type FoundVariation = {
	price_html?: string;
	sawc_low?: boolean;
	sawc_left?: number | null;
	is_purchasable?: boolean;
	is_in_stock?: boolean;
};

type Group = {
	field: string;
	display: string;
	element: HTMLElement;
	select: HTMLSelectElement;
	buttons: HTMLButtonElement[];
	label: HTMLLabelElement | null;
	chosen: HTMLSpanElement;
	note: HTMLElement | null;
};

declare const jQuery: any;

/** Where the product's own blocks live; WooCommerce's block templates put .product on <body>. */
function scopeOf( form: HTMLElement ): HTMLElement {
	return (
		form.closest< HTMLElement >(
			'.wp-block-woocommerce-single-product, div.product, .product'
		) ?? document.body
	);
}

/**
 * The main price of the product, outside the form and outside lists of other products.
 *
 * @param form Variations form.
 */
function mainPrice( form: HTMLElement ): HTMLElement | null {
	const candidates = scopeOf( form ).querySelectorAll< HTMLElement >(
		'.summary .price, .wp-block-woocommerce-product-price .price, .wc-block-components-product-price'
	);
	for ( const element of candidates ) {
		if (
			! form.contains( element ) &&
			! element.closest(
				'.wp-block-woocommerce-product-collection, .related, .upsells, .wc-block-mini-cart, .wc-block-grid'
			)
		) {
			return element;
		}
	}
	return null;
}

class SwatchForm {
	private form: HTMLFormElement;
	private data: Data;
	private groups: Group[];
	private originalPrice: { element: HTMLElement; html: string } | null;
	private galleryKey = '';
	private bar: HTMLElement | null = null;
	private lastVariation: FoundVariation | null = null;

	constructor( form: HTMLFormElement, data: Data ) {
		this.form = form;
		this.data = data;
		this.groups = Array.from(
			form.querySelectorAll< HTMLElement >( '.sawc-swatches' )
		)
			.map( ( element ) => this.group( element ) )
			.filter( ( group ): group is Group => group !== null );

		const price = mainPrice( form );
		this.originalPrice = price
			? { element: price, html: price.innerHTML }
			: null;

		form.classList.add( 'sawc-has-swatches' );
		this.groups.forEach( ( group ) => this.bind( group ) );
		this.applyInitialChoices();
		this.bindWooEvents();
		this.refresh();
		if ( data.mobileBar ) {
			this.mountBar();
		}
	}

	private group( element: HTMLElement ): Group | null {
		const field = element.dataset.field ?? '';
		const select = this.form.querySelector< HTMLSelectElement >(
			`select[name="${ CSS.escape( field ) }"]`
		);
		if ( ! select ) {
			return null;
		}
		const label = select.id
			? this.form.querySelector< HTMLLabelElement >(
					`label[for="${ CSS.escape( select.id ) }"]`
				)
			: null;
		const chosen = document.createElement( 'span' );
		chosen.className = 'sawc-swatch-chosen';
		label?.append( chosen );

		select.classList.add( 'sawc-swatch-select' );
		select.tabIndex = -1;
		select.setAttribute( 'aria-hidden', 'true' );
		element.hidden = false;
		if ( label?.id ) {
			element.setAttribute( 'aria-labelledby', label.id );
		}

		return {
			field,
			display: element.classList.contains( 'sawc-swatches--color' )
				? 'color'
				: 'buttons',
			element,
			select,
			buttons: Array.from(
				element.querySelectorAll< HTMLButtonElement >( '.sawc-swatch' )
			),
			label,
			chosen,
			note:
				element.parentElement?.querySelector< HTMLElement >(
					'.sawc-swatch-note'
				) ?? null,
		};
	}

	private bind( group: Group ): void {
		group.buttons.forEach( ( button, index ) => {
			button.addEventListener( 'click', () =>
				this.choose( group, button.dataset.value ?? '' )
			);
			button.addEventListener( 'keydown', ( event ) => {
				const step = {
					ArrowRight: 1,
					ArrowDown: 1,
					ArrowLeft: -1,
					ArrowUp: -1,
				}[ event.key ];
				let target: number | null = null;
				if ( step ) {
					target =
						( index + step + group.buttons.length ) %
						group.buttons.length;
				} else if ( event.key === 'Home' ) {
					target = 0;
				} else if ( event.key === 'End' ) {
					target = group.buttons.length - 1;
				}
				if ( target === null ) {
					return;
				}
				event.preventDefault();
				const next = group.buttons[ target ];
				next.focus();
				this.choose( group, next.dataset.value ?? '' );
			} );
		} );
	}

	/** Current choices from the selects. */
	private selection(): Selection {
		const out: Selection = {};
		this.form
			.querySelectorAll< HTMLSelectElement >(
				'select[name^="attribute_"]'
			)
			.forEach( ( select ) => {
				out[ select.name ] = select.value;
			} );
		return out;
	}

	private setSelect( select: HTMLSelectElement, value: string ): void {
		if ( select.value === value ) {
			return;
		}
		select.value = value;
		jQuery( select ).trigger( 'change' );
	}

	private choose( group: Group, value: string ): void {
		const current = this.selection();
		if (
			status( this.data.variants, current, group.field, value ) === 'none'
		) {
			// No variation has this value with the other choices: start over from this one.
			this.form
				.querySelectorAll< HTMLSelectElement >(
					'select[name^="attribute_"]'
				)
				.forEach( ( select ) => {
					if ( select !== group.select ) {
						this.setSelect( select, '' );
					}
				} );
		}
		this.setSelect( group.select, value );
		this.refresh();
	}

	private applyInitialChoices(): void {
		const fields: Record< string, string[] > = {};
		this.groups.forEach( ( group ) => {
			fields[ group.field ] = group.buttons.map(
				( button ) => button.dataset.value ?? ''
			);
		} );

		const fromUrl = readUrl(
			window.location.search,
			fields,
			this.data.reserved
		);
		this.groups.forEach( ( group ) => {
			if ( fromUrl[ group.field ] ) {
				this.setSelect( group.select, fromUrl[ group.field ] );
			}
		} );

		// Choose a colour up front only when it is the only one in stock; never a size.
		this.groups
			.filter(
				( group ) => group.display === 'color' && ! group.select.value
			)
			.forEach( ( group ) => {
				const only = onlyChoice(
					this.data.variants,
					group.field,
					fields[ group.field ]
				);
				if ( only ) {
					this.setSelect( group.select, only );
				}
			} );
	}

	private bindWooEvents(): void {
		const $form = jQuery( this.form );
		$form.on(
			'woocommerce_variation_has_changed reset_data check_variations',
			() => this.refresh()
		);
		$form.on(
			'found_variation',
			( _event: unknown, variation: FoundVariation ) => {
				this.lastVariation = variation;
				this.showVariation( variation );
			}
		);
		$form.on( 'reset_data hide_variation', () => {
			this.lastVariation = null;
			this.showVariation( null );
		} );
	}

	private labelOf( field: string, value: string ): string {
		const group = this.groups.find( ( g ) => g.field === field );
		const button = group?.buttons.find(
			( b ) => b.dataset.value === value
		);
		if ( button ) {
			return button.dataset.label ?? value;
		}
		const select = this.form.querySelector< HTMLSelectElement >(
			`select[name="${ CSS.escape( field ) }"]`
		);
		const option = Array.from( select?.options ?? [] ).find(
			( o ) => o.value === value
		);
		return option?.textContent?.trim() || value;
	}

	private chosenLabels( selection: Selection, except = '' ): string[] {
		return Object.entries( selection )
			.filter( ( [ field, value ] ) => value && field !== except )
			.map( ( [ field, value ] ) => this.labelOf( field, value ) );
	}

	/** Brings every swatch, label, note, the gallery and the URL in line with the selects. */
	refresh(): void {
		const selection = this.selection();
		const s = this.data.strings;

		this.groups.forEach( ( group ) => {
			const current = selection[ group.field ] ?? '';
			const others = Object.keys( selection ).filter(
				( field ) => field !== group.field && selection[ field ]
			);
			const otherLabels = this.chosenLabels(
				selection,
				group.field
			).join( ' / ' );
			const soldOut: string[] = [];
			let focusable: HTMLButtonElement | null = null;

			group.buttons.forEach( ( button ) => {
				const value = button.dataset.value ?? '';
				const label = button.dataset.label ?? value;
				const state = status(
					this.data.variants,
					selection,
					group.field,
					value
				);
				const checked = value === current;
				let tip = format( s.inStock, label );
				if ( state === 'out' && others.length ) {
					tip = format( s.soldOutIn, otherLabels );
					const otherField = others[ 0 ];
					const rest = { ...selection, [ otherField ]: '' };
					const otherValues = this.valuesOf( otherField );
					const where = availableWith(
						this.data.variants,
						rest,
						group.field,
						value,
						otherField,
						otherValues
					).map( ( v ) => this.labelOf( otherField, v ) );
					if ( where.length ) {
						tip +=
							' · ' + format( s.availableIn, where.join( ', ' ) );
					}
					soldOut.push( label );
				} else if ( state === 'out' ) {
					tip = format( s.soldOut, label );
				} else if ( state === 'none' ) {
					tip = format( s.notOffered, label );
				}

				button.setAttribute(
					'aria-checked',
					checked ? 'true' : 'false'
				);
				button.classList.toggle( 'is-out', state === 'out' );
				button.classList.toggle( 'is-none', state === 'none' );
				button.dataset.tip = tip;
				button.setAttribute(
					'aria-label',
					state === 'in' ? label : `${ label }, ${ tip }`
				);
				if ( checked ) {
					focusable = button;
				}
			} );

			const first: HTMLButtonElement | undefined = group.buttons[ 0 ];
			group.buttons.forEach( ( button ) => {
				button.tabIndex = button === ( focusable ?? first ) ? 0 : -1;
			} );

			group.chosen.textContent = current
				? ': ' + this.labelOf( group.field, current )
				: '';

			// Colours show sold out on the dot itself; the note is for sizes and the like.
			if ( group.note && group.display !== 'color' ) {
				const allOthersChosen =
					others.length > 0 &&
					others.length === Object.keys( selection ).length - 1;
				if ( allOthersChosen && soldOut.length ) {
					group.note.textContent = format(
						soldOut.length === 1
							? s.noteSoldOutOne
							: s.noteSoldOutMany,
						listJoin( soldOut, s.and ),
						otherLabels
					);
					group.note.hidden = false;
				} else {
					group.note.textContent = '';
					group.note.hidden = true;
				}
			}
		} );

		this.updateGallery( selection );
		this.updateUrl( selection );
		this.updateBar();
	}

	private valuesOf( field: string ): string[] {
		const group = this.groups.find( ( g ) => g.field === field );
		if ( group ) {
			return group.buttons.map( ( b ) => b.dataset.value ?? '' );
		}
		const select = this.form.querySelector< HTMLSelectElement >(
			`select[name="${ CSS.escape( field ) }"]`
		);
		return Array.from( select?.options ?? [] )
			.map( ( o ) => o.value )
			.filter( Boolean );
	}

	private updateUrl( selection: Selection ): void {
		const query = writeUrl(
			window.location.search,
			selection,
			this.data.reserved
		);
		if ( query !== window.location.search ) {
			window.history.replaceState(
				window.history.state,
				'',
				window.location.pathname + query + window.location.hash
			);
		}
	}

	/** Shows the photos of the chosen value that has its own photos (usually the colour). */
	private updateGallery( selection: Selection ): void {
		const galleries = this.data.galleries;
		let key = '';
		let gallery: Gallery | null = null;
		for ( const [ field, values ] of Object.entries( galleries.values ) ) {
			const value = selection[ field ];
			if ( value && values[ value ] ) {
				key = field + '=' + value;
				gallery = values[ value ];
				break;
			}
		}
		if ( key === this.galleryKey ) {
			return;
		}
		this.galleryKey = key;

		const current = scopeOf( this.form ).querySelector< HTMLElement >(
			'.woocommerce-product-gallery'
		);
		if ( ! current || typeof jQuery.fn.wc_product_gallery !== 'function' ) {
			return;
		}

		const columns = current.dataset.columns ?? '4';
		const next = document.createElement( 'div' );
		next.className = `woocommerce-product-gallery woocommerce-product-gallery--with-images woocommerce-product-gallery--columns-${ columns } images sawc-gallery`;
		next.dataset.columns = columns;
		next.style.opacity = '0';
		next.innerHTML = `<div class="woocommerce-product-gallery__wrapper">${
			gallery ? gallery.html : galleries.default
		}</div>`;
		if ( gallery ) {
			const pill = document.createElement( 'span' );
			pill.className = 'sawc-gallery-pill';
			pill.textContent = format(
				this.data.strings.showingPhoto,
				gallery.label
			);
			next.append( pill );
		}

		jQuery( current ).trigger( 'wc-product-gallery-before-destroy', [
			current,
		] );
		current.replaceWith( next );
		const params = ( window as unknown as Record< string, unknown > )
			.wc_single_product_params;
		jQuery( next ).wc_product_gallery( params );
		jQuery( next ).trigger( 'wc-product-gallery-after-init', [
			next,
			params,
		] );
		this.form.removeAttribute( 'current-image' );
	}

	/** Price follows the chosen variation; a low stock badge shows above the button. */
	private showVariation( variation: FoundVariation | null ): void {
		const price = this.originalPrice;
		const useHtml = variation?.price_html;
		if ( price ) {
			price.element.innerHTML = useHtml || price.html;
			this.form.classList.toggle( 'sawc-price-moved', !! useHtml );
		}

		this.form.querySelector( '.sawc-low-stock' )?.remove();
		if ( variation?.sawc_low && variation.sawc_left ) {
			const badge = document.createElement( 'p' );
			badge.className = 'sawc-low-stock';
			badge.textContent = format(
				this.data.strings.onlyLeft,
				variation.sawc_left,
				this.chosenLabels( this.selection() ).join( ' / ' )
			);
			this.form
				.querySelector( '.single_variation_wrap' )
				?.prepend( badge );
		}
		this.updateBar();
	}

	/** Phones: a bar at the bottom with the choice and the button, once the form scrolls away. */
	private mountBar(): void {
		const button = this.form.querySelector< HTMLButtonElement >(
			'.single_add_to_cart_button'
		);
		if ( ! button || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		const bar = document.createElement( 'div' );
		bar.className = 'sawc-sticky-bar';
		bar.hidden = true;
		bar.innerHTML =
			'<div class="sawc-sticky-bar__info"><span class="sawc-sticky-bar__choice"></span><span class="sawc-sticky-bar__price"></span></div><button type="button" class="sawc-sticky-bar__button"></button>';
		document.body.append( bar );
		this.bar = bar;

		bar.querySelector( 'button' )?.addEventListener( 'click', () => {
			if ( this.canBuy() ) {
				button.click();
			} else {
				this.form.scrollIntoView( {
					behavior: 'smooth',
					block: 'center',
				} );
				this.groups
					.find( ( g ) => ! g.select.value )
					?.buttons[ 0 ]?.focus( { preventScroll: true } );
			}
		} );

		const narrow = window.matchMedia( '(max-width: 600px)' );
		let formVisible = true;
		const toggle = () => {
			bar.hidden = ! narrow.matches || formVisible;
		};
		new IntersectionObserver( ( entries ) => {
			formVisible = entries.some( ( entry ) => entry.isIntersecting );
			toggle();
		} ).observe( this.form );
		narrow.addEventListener( 'change', toggle );
		this.updateBar();
	}

	private canBuy(): boolean {
		const variation = this.lastVariation;
		return (
			!! variation &&
			variation.is_purchasable !== false &&
			variation.is_in_stock !== false
		);
	}

	private updateBar(): void {
		if ( ! this.bar ) {
			return;
		}
		const choice = this.chosenLabels( this.selection() ).join( ' / ' );
		const priceText = this.lastVariation?.price_html
			? ( new DOMParser()
					.parseFromString(
						this.lastVariation.price_html,
						'text/html'
					)
					.body.textContent?.trim() ?? '' )
			: ( this.originalPrice?.element.textContent?.trim() ?? '' );
		const choiceEl = this.bar.querySelector( '.sawc-sticky-bar__choice' );
		const priceEl = this.bar.querySelector( '.sawc-sticky-bar__price' );
		const buttonEl = this.bar.querySelector( 'button' );
		if ( choiceEl ) {
			choiceEl.textContent = choice;
		}
		if ( priceEl ) {
			priceEl.textContent = priceText || this.data.priceLabel;
		}
		if ( buttonEl ) {
			buttonEl.textContent = this.canBuy()
				? this.data.strings.addToCart
				: this.data.strings.chooseFirst;
		}
	}
}

/** Starts the swatches in every variations form that has them. */
function boot(): void {
	document
		.querySelectorAll< HTMLFormElement >( 'form.variations_form' )
		.forEach( ( form ) => {
			if ( form.dataset.sawcSwatches ) {
				return;
			}
			const script = form.querySelector( 'script.sawc-swatch-data' );
			if (
				! script?.textContent ||
				! form.querySelector( '.sawc-swatches' )
			) {
				return;
			}
			form.dataset.sawcSwatches = '1';
			try {
				new SwatchForm(
					form,
					JSON.parse( script.textContent ) as Data
				);
			} catch {
				// Leave WooCommerce's selects in place when the data is broken.
			}
		} );
}

// WooCommerce sets up the form on DOM ready; run right after it.
jQuery( () => setTimeout( boot, 0 ) );
jQuery( document.body ).on( 'wc_variation_form', () => setTimeout( boot, 0 ) );
