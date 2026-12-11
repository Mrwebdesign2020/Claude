import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import apiFetch from '@wordpress/api-fetch';
import { __, _n, sprintf } from '@wordpress/i18n';
import type { Attribute, BootData, VariantsData, Variation } from './types';
import { countCombinations, rebuild } from './lib/combine';
import { countChanges } from './lib/changes';
import { AttributesCard } from './AttributesCard';
import { VariationsTable } from './VariationsTable';

type Props = { boot: BootData; root: HTMLElement };

/** What the REST API needs from a variation. */
const forSave = ( v: Variation ) => ( {
	id: v.id,
	attributes: v.attributes,
	regular_price: v.regular_price,
	sale_price: v.sale_price,
	sku: v.sku,
	stock: v.stock,
	image_id: v.image_id,
} );

const productType = () =>
	( document.getElementById( 'product-type' ) as HTMLSelectElement | null )
		?.value;

export function App( { boot, root }: Props ) {
	const [ saved, setSaved ] = useState< VariantsData >( boot.data );
	const [ data, setData ] = useState< VariantsData >( boot.data );
	const [ error, setError ] = useState< string | null >( null );
	const [ saving, setSaving ] = useState( false );

	const changes = useMemo(
		() => countChanges( saved, data ),
		[ saved, data ]
	);
	const dirty = changes > 0;

	const setAttributes = ( attributes: Attribute[] ) =>
		setData( ( current ) => {
			// Saved variations stay available, so removing and re-adding a value restores its prices.
			const ids = new Set( current.variations.map( ( v ) => v.id ) );
			const pool = [
				...current.variations,
				...saved.variations.filter( ( v ) => ! ids.has( v.id ) ),
			];
			return { attributes, variations: rebuild( attributes, pool ) };
		} );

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
		if ( countCombinations( data.attributes ) > boot.maxVariations ) {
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
		window.addEventListener( 'submit', onSubmit, true );
		window.addEventListener( 'beforeunload', onUnload );
		return () => {
			window.removeEventListener( 'submit', onSubmit, true );
			window.removeEventListener( 'beforeunload', onUnload );
		};
	}, [ root ] );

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
				onChange={ setAttributes }
				countFor={ ( uid, key ) =>
					data.variations.filter(
						( v ) => v.attributes[ uid ] === key
					).length
				}
			/>

			{ data.variations.length > 0 && (
				<VariationsTable
					attributes={ data.attributes }
					variations={ data.variations }
					currency={ boot.currency }
					lowStock={ boot.lowStock }
					onChange={ ( variations ) =>
						setData( ( current ) => ( { ...current, variations } ) )
					}
				/>
			) }

			{ ! data.attributes.length && (
				<p className="sawc-variants__footnote">
					{ __(
						'No attributes? Choose “Simple product” above to sell it with one price.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }

			{ dirty && (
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
