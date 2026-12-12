import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import apiFetch from '@wordpress/api-fetch';
import { __, _n, sprintf } from '@wordpress/i18n';
import type {
	Attribute,
	BootData,
	Photo,
	VariantsData,
	Variation,
} from './types';
import {
	activeAttributes,
	combinations,
	countCombinations,
	rebuild,
	type Combo,
} from './lib/combine';
import { countChanges } from './lib/changes';
import { AttributesCard } from './AttributesCard';
import { VariationsTable } from './VariationsTable';

type Props = { boot: BootData; root: HTMLElement };

/** What the REST API needs from a variation. */
const forSave = ( v: Variation ) => ( {
	id: v.id,
	attributes: v.attributes,
	enabled: v.enabled,
	regular_price: v.regular_price,
	sale_price: v.sale_price,
	sku: v.sku,
	stock: v.stock,
	image_id: v.image_id,
	weight: v.weight,
	length: v.length,
	width: v.width,
	height: v.height,
	shipping_class: v.shipping_class,
	description: v.description,
} );

/** Whether a combination contains every value of a deleted one. */
const covers = ( deleted: Combo, combo: Combo ) =>
	Object.entries( deleted ).every( ( [ uid, key ] ) => combo[ uid ] === key );

/**
 * Combinations the saved product leaves out: they were deleted before, so
 * changing attributes should not bring them back.
 * @param data
 */
const missingCombos = ( data: VariantsData ): Combo[] => {
	if ( ! data.variations.length ) {
		return [];
	}
	const uids = activeAttributes( data.attributes ).map( ( a ) => a.uid );
	const have = new Set(
		data.variations.map( ( v ) =>
			uids.map( ( uid ) => v.attributes[ uid ] ?? '' ).join( '\u0000' )
		)
	);
	return combinations( data.attributes ).filter(
		( combo ) =>
			! have.has( uids.map( ( uid ) => combo[ uid ] ).join( '\u0000' ) )
	);
};

const productName = () =>
	( document.getElementById( 'title' ) as HTMLInputElement | null )?.value ??
	'';

/** The price of the product while it was a simple product, for its first variations. */
const simplePrices = () => {
	const read = ( id: string ) => {
		const input = document.getElementById( id ) as HTMLInputElement | null;
		const decimal = window.sawcVariations?.currency.decimal ?? '.';
		const value = ( input?.value ?? '' ).trim().replace( decimal, '.' );
		return /^\d+(\.\d+)?$/.test( value ) ? value : '';
	};
	const regular = read( '_regular_price' );
	const sale = read( '_sale_price' );
	return {
		regular_price: regular,
		sale_price:
			sale && regular && Number( sale ) < Number( regular ) ? sale : '',
	};
};

const productType = () =>
	( document.getElementById( 'product-type' ) as HTMLSelectElement | null )
		?.value;

export function App( { boot, root }: Props ) {
	const [ saved, setSaved ] = useState< VariantsData >( boot.data );
	const [ data, setData ] = useState< VariantsData >( boot.data );
	const [ error, setError ] = useState< string | null >( null );
	const [ saving, setSaving ] = useState( false );
	const [ deleted, setDeleted ] = useState< Combo[] >( () =>
		missingCombos( boot.data )
	);

	const changes = useMemo(
		() => countChanges( saved, data ),
		[ saved, data ]
	);
	const dirty = changes > 0;

	const rebuildWith = ( attributes: Attribute[], skip: Combo[] ) =>
		setData( ( current ) => {
			// Saved variations stay available, so removing and re-adding a value restores its prices.
			const ids = new Set( current.variations.map( ( v ) => v.id ) );
			const pool = [
				...current.variations,
				...saved.variations.filter( ( v ) => ! ids.has( v.id ) ),
			];
			return {
				attributes,
				variations: rebuild( attributes, pool, simplePrices() ).filter(
					( v ) => ! skip.some( ( d ) => covers( d, v.attributes ) )
				),
			};
		} );
	const setAttributes = ( attributes: Attribute[] ) =>
		rebuildWith( attributes, deleted );

	const deleteVariations = ( rows: Variation[] ) => {
		const gone = new Set(
			rows.map( ( v ) => JSON.stringify( v.attributes ) )
		);
		setDeleted( [ ...deleted, ...rows.map( ( v ) => v.attributes ) ] );
		setData( ( current ) => ( {
			...current,
			variations: current.variations.filter(
				( v ) => ! gone.has( JSON.stringify( v.attributes ) )
			),
		} ) );
	};
	const removedCount = Math.max(
		0,
		countCombinations( data.attributes ) - data.variations.length
	);

	// What the value popovers need: counts, images and "use the first photo".
	const valueVariations = ( uid: string ) => {
		const rows = ( key: string ) =>
			data.variations.filter( ( v ) => v.attributes[ uid ] === key );
		return {
			count: ( key: string ) => rows( key ).length,
			photos: ( key: string ): Photo[] =>
				rows( key )
					.filter( ( v ) => v.image_id && v.image_url )
					.map( ( v ) => ( { id: v.image_id, url: v.image_url } ) ),
			allUse: ( key: string, imageId: number ) =>
				rows( key ).length > 0 &&
				rows( key ).every( ( v ) => v.image_id === imageId ),
			setImage: ( key: string, photo: Photo | null ) =>
				setData( ( current ) => ( {
					...current,
					variations: current.variations.map( ( v ) =>
						v.attributes[ uid ] === key
							? {
									...v,
									image_id: photo?.id ?? 0,
									image_url: photo?.url ?? '',
								}
							: v
					),
				} ) ),
		};
	};

	const validate = useCallback( (): string | null => {
		for ( const a of data.attributes ) {
			if ( ! a.name.trim() && a.values.length ) {
				return __(
					'Give every attribute a name.',
					'simplified-admin-for-woocommerce'
				);
			}
			if ( a.name.trim() && ! a.values.length ) {
				return sprintf(
					/* translators: %s: attribute name. */
					__(
						'Add at least one value to %s, or remove it.',
						'simplified-admin-for-woocommerce'
					),
					a.name
				);
			}
		}
		if ( data.variations.length > boot.maxVariations ) {
			return sprintf(
				/* translators: %d: maximum number of variations. */
				__(
					'A product can have at most %d variations.',
					'simplified-admin-for-woocommerce'
				),
				boot.maxVariations
			);
		}
		if ( root.querySelector( '[aria-invalid="true"]' ) ) {
			return __(
				'Fix the highlighted prices and stock amounts first.',
				'simplified-admin-for-woocommerce'
			);
		}
		return null;
	}, [ data, boot.maxVariations, root ] );

	const save = useCallback( async (): Promise< boolean > => {
		const problem = validate();
		if ( problem ) {
			setError( problem );
			return false;
		}
		setSaving( true );
		setError( null );
		try {
			const response = await apiFetch< VariantsData >( {
				path: `/sawc/v1/products/${ boot.productId }/variants`,
				method: 'PUT',
				data: {
					// Unnamed attributes without values are leftovers of "Add another attribute".
					attributes: data.attributes.filter(
						( a ) => a.name.trim() || a.values.length
					),
					variations: data.variations.map( forSave ),
				},
			} );
			setSaved( response );
			setData( response );
			setDeleted( missingCombos( response ) );
			return true;
		} catch ( e ) {
			setError(
				( e as { message?: string } ).message ??
					__(
						'The variations could not be saved.',
						'simplified-admin-for-woocommerce'
					)
			);
			return false;
		} finally {
			setSaving( false );
		}
	}, [ data, boot.productId, validate ] );

	// Save variations first whenever the product form is submitted (our Update or WordPress's).
	const state = useRef( { dirty, save, bypass: false } );
	state.current.dirty = dirty;
	state.current.save = save;

	useEffect( () => {
		const onSubmit = async ( e: SubmitEvent ) => {
			const form = e.target as HTMLFormElement;
			if (
				form.id !== 'post' ||
				state.current.bypass ||
				! state.current.dirty ||
				productType() !== 'variable'
			) {
				return;
			}
			e.preventDefault();
			e.stopImmediatePropagation();
			const submitter = e.submitter as HTMLElement | null;
			if ( await state.current.save() ) {
				state.current.bypass = true;
				form.requestSubmit(
					submitter && form.contains( submitter )
						? ( submitter as HTMLButtonElement )
						: undefined
				);
			} else {
				window.dispatchEvent(
					new Event( 'sawc:variations-save-failed' )
				);
				document
					.querySelector< HTMLAnchorElement >(
						'.sawc_variants_options a'
					)
					?.click();
				root.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			}
		};
		const onUnload = ( e: BeforeUnloadEvent ) => {
			if ( state.current.dirty && ! state.current.bypass ) {
				e.preventDefault();
			}
		};
		const onLeave = () => {
			state.current.bypass = true;
		};
		window.addEventListener( 'submit', onSubmit, true );
		window.addEventListener( 'beforeunload', onUnload );
		window.addEventListener( 'sawc:leave', onLeave );
		return () => {
			window.removeEventListener( 'submit', onSubmit, true );
			window.removeEventListener( 'beforeunload', onUnload );
			window.removeEventListener( 'sawc:leave', onLeave );
		};
	}, [ root ] );

	// The product editor shows one save bar for the product and its variations.
	useEffect( () => {
		window.dispatchEvent(
			new CustomEvent( 'sawc:variations-state', {
				detail: {
					dirty: dirty && productType() === 'variable',
					changes,
				},
			} )
		);
	}, [ dirty, changes ] );

	// Variation count next to the tab name.
	useEffect( () => {
		const link = document.querySelector( '.sawc_variants_options a' );
		if ( ! link ) {
			return;
		}
		let badge = link.querySelector( '.sawc-tab-count' );
		if ( ! badge ) {
			badge = document.createElement( 'span' );
			badge.className = 'sawc-tab-count';
			link.appendChild( badge );
		}
		badge.textContent = data.variations.length
			? String( data.variations.length )
			: '';
	}, [ data.variations.length ] );

	const publish = document.getElementById(
		'publish'
	) as HTMLInputElement | null;
	const keptCount = data.variations.filter( ( v ) => v.id ).length;

	return (
		<div className="sawc-variants">
			<div className="sawc-variants__top">
				<a
					className="sawc-variants__classic"
					href={ boot.classicUrl }
					onClick={ ( e ) => {
						if (
							dirty &&
							// eslint-disable-next-line no-alert -- a native confirm is enough for this rare case.
							! window.confirm(
								__(
									'Switch to the classic editor? Your unsaved changes here will be lost.',
									'simplified-admin-for-woocommerce'
								)
							)
						) {
							e.preventDefault();
						} else {
							state.current.bypass = true;
						}
					} }
				>
					{ __(
						'Classic editor',
						'simplified-admin-for-woocommerce'
					) }
				</a>
			</div>

			{ error && (
				<div className="sawc-variants__error" role="alert">
					{ error }
				</div>
			) }

			<AttributesCard
				attributes={ data.attributes }
				globals={ boot.globals }
				maxVariations={ boot.maxVariations }
				keptCount={ keptCount }
				removed={ removedCount }
				onRestore={ () => {
					setDeleted( [] );
					rebuildWith( data.attributes, [] );
				} }
				onChange={ setAttributes }
				valueVariations={ valueVariations }
			/>

			{ data.variations.length > 0 && (
				<VariationsTable
					attributes={ data.attributes }
					variations={ data.variations }
					currency={ boot.currency }
					lowStock={ boot.lowStock }
					shipping={ boot.shipping }
					productName={ productName() }
					onChange={ ( variations ) =>
						setData( ( current ) => ( { ...current, variations } ) )
					}
					onDelete={ deleteVariations }
				/>
			) }

			{ ! data.attributes.length && ! boot.embedded && (
				<p className="sawc-variants__footnote">
					{ __(
						'No attributes? Choose “Simple product” above to sell it with one price.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }

			{ dirty && ! boot.embedded && (
				<div
					className="sawc-savebar-dark"
					role="region"
					aria-label={ __(
						'Unsaved changes',
						'simplified-admin-for-woocommerce'
					) }
				>
					<span className="sawc-savebar-dark__count">
						{ sprintf(
							/* translators: %d: number of changes. */
							_n(
								'%d unsaved change',
								'%d unsaved changes',
								changes,
								'simplified-admin-for-woocommerce'
							),
							changes
						) }
					</span>
					<span className="sawc-savebar-dark__note">
						{ __(
							'Product and all variations are saved together',
							'simplified-admin-for-woocommerce'
						) }
					</span>
					<span className="sawc-savebar-dark__actions">
						<button
							type="button"
							className="sawc-button sawc-button--secondary"
							disabled={ saving }
							onClick={ () => {
								setData( saved );
								setDeleted( missingCombos( saved ) );
								setError( null );
							} }
						>
							{ __(
								'Discard',
								'simplified-admin-for-woocommerce'
							) }
						</button>
						<button
							type="button"
							className="sawc-button sawc-button--primary"
							disabled={ saving }
							onClick={ () =>
								publish ? publish.click() : save()
							}
						>
							{ saving
								? __(
										'Saving…',
										'simplified-admin-for-woocommerce'
									)
								: publish?.value ||
									__(
										'Update',
										'simplified-admin-for-woocommerce'
									) }
						</button>
					</span>
				</div>
			) }
		</div>
	);
}
