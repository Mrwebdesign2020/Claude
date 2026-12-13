import { useState, type KeyboardEvent } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import type { Attribute, GlobalAttribute, Photo, Value } from './types';
import { guessColor, hasValue, makeValue } from './lib/attributes';
import { openMediaPicker, openMediaPickerMultiple } from '../lib/media';
import { Close, Plus } from './icons';
import { Popover } from './Popover';
import { ColorFromPhoto } from './ColorFromPhoto';
import { move, useDragSort } from './useDragSort';

/** What a value's popover needs to know about the variations. */
export type ValueVariations = {
	/** Number of variations with this value. */
	count: ( key: string ) => number;
	/** Images already used by these variations, for "Pick from photo". */
	photos: ( key: string ) => Photo[];
	/** Whether every variation with this value shows this image. */
	allUse: ( key: string, imageId: number ) => boolean;
	/** Sets (or clears, with null) the image of every variation with this value. */
	setImage: ( key: string, photo: Photo | null ) => void;
};

type Props = {
	attribute: Attribute;
	global?: GlobalAttribute;
	onChange: ( values: Value[] ) => void;
	/** The values in a new order, moved by hand. */
	onReorder: ( values: Value[] ) => void;
	variations: ValueVariations;
};

/** Value chips with a free-text input; Enter or comma adds a value. */
export function ValuesInput( {
	attribute,
	global,
	onChange,
	onReorder,
	variations,
}: Props ) {
	const [ text, setText ] = useState( '' );
	const [ editing, setEditing ] = useState< string | null >( null );
	const listId = `sawc-values-${ attribute.uid }`;
	const isColor = attribute.display === 'color';
	const drag = useDragSort( ( from, to ) =>
		onReorder( move( attribute.values, from, to ) )
	);

	const add = ( raw: string ) => {
		const labels = raw
			.split( ',' )
			.map( ( l ) => l.trim() )
			.filter( Boolean );
		let next = attribute.values;
		for ( const label of labels ) {
			if ( ! hasValue( { ...attribute, values: next }, label ) ) {
				next = [
					...next,
					makeValue(
						label,
						global,
						isColor ? guessColor( label ) : null
					),
				];
			}
		}
		if ( next !== attribute.values ) {
			onChange( next );
		}
		setText( '' );
	};

	const onKeyDown = ( e: KeyboardEvent< HTMLInputElement > ) => {
		if ( e.key === 'Enter' || e.key === ',' ) {
			e.preventDefault();
			add( text );
		} else if (
			e.key === 'Backspace' &&
			text === '' &&
			attribute.values.length
		) {
			onChange( attribute.values.slice( 0, -1 ) );
		}
	};

	const update = ( key: string, patch: Partial< Value > ) =>
		onChange(
			attribute.values.map( ( v ) =>
				v.key === key ? { ...v, ...patch } : v
			)
		);

	const suggestions = ( global?.values ?? [] ).filter(
		( v ) => ! hasValue( attribute, v.label )
	);
	const editingValue = attribute.values.find( ( v ) => v.key === editing );

	return (
		<div className="sawc-values">
			<div className="sawc-values__box">
				{ attribute.values.map( ( value, index ) => (
					<span
						key={ value.key }
						className={ [
							'sawc-chip',
							editing === value.key && 'is-active',
							drag.dragging === index && 'is-dragging',
							drag.over === index &&
								drag.dragging !== index &&
								'is-over',
						]
							.filter( Boolean )
							.join( ' ' ) }
						draggable
						{ ...drag.itemProps( index ) }
					>
						<button
							type="button"
							className="sawc-chip__label"
							onClick={ () => setEditing( value.key ) }
							onKeyDown={ ( e ) => {
								// Alt + arrow moves the value, like dragging.
								if (
									e.altKey &&
									( e.key === 'ArrowLeft' ||
										e.key === 'ArrowRight' )
								) {
									e.preventDefault();
									onReorder(
										move(
											attribute.values,
											index,
											index +
												( e.key === 'ArrowLeft'
													? -1
													: 1 )
										)
									);
								}
							} }
							aria-label={ sprintf(
								/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
								__(
									'%s: swatch and photos. Alt and arrow keys move it.',
									'simplified-admin-for-woocommerce'
								),
								value.label
							) }
						>
							<Swatch value={ value } isColor={ isColor } />
							{ value.label }
						</button>
						<button
							type="button"
							className="sawc-chip__remove"
							onClick={ () =>
								onChange(
									attribute.values.filter(
										( v ) => v.key !== value.key
									)
								)
							}
							aria-label={ sprintf(
								/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
								__(
									'Remove %s',
									'simplified-admin-for-woocommerce'
								),
								value.label
							) }
						>
							<Close />
						</button>
					</span>
				) ) }
				<input
					className="sawc-values__input"
					value={ text }
					list={ suggestions.length ? listId : undefined }
					placeholder={ __(
						'Add value, press Enter…',
						'simplified-admin-for-woocommerce'
					) }
					aria-label={ sprintf(
						/* translators: %s: attribute name, for example "Color". */
						__(
							'Add a value to %s',
							'simplified-admin-for-woocommerce'
						),
						attribute.name ||
							__(
								'this attribute',
								'simplified-admin-for-woocommerce'
							)
					) }
					onChange={ ( e ) => {
						if ( e.target.value.includes( ',' ) ) {
							add( e.target.value );
						} else {
							setText( e.target.value );
						}
					} }
					onKeyDown={ onKeyDown }
					onBlur={ () => text.trim() && add( text ) }
				/>
				{ suggestions.length > 0 && (
					<datalist id={ listId }>
						{ suggestions.map( ( v ) => (
							<option key={ v.key } value={ v.label } />
						) ) }
					</datalist>
				) }
			</div>

			{ attribute.reordered && attribute.taxonomy && (
				<p className="sawc-attribute__hint">
					{ __(
						'This order applies to all products that use these values.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }

			{ editingValue && (
				<Popover
					label={ sprintf(
						/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
						__(
							'Swatch for “%s”',
							'simplified-admin-for-woocommerce'
						),
						editingValue.label
					) }
					align="end"
					onClose={ () => setEditing( null ) }
				>
					<ValueEditor
						value={ editingValue }
						isColor={ isColor }
						variations={ variations }
						onChange={ ( patch ) =>
							update( editingValue.key, patch )
						}
						onDone={ () => setEditing( null ) }
					/>
				</Popover>
			) }
		</div>
	);
}

/** The dot in a chip: a photo swatch, a colour, or nothing. */
function Swatch( { value, isColor }: { value: Value; isColor: boolean } ) {
	if ( isColor && value.image_url ) {
		return (
			<span
				className="sawc-dot sawc-dot--photo"
				style={ { backgroundImage: `url(${ value.image_url })` } }
			/>
		);
	}
	if ( isColor ) {
		return (
			<span
				className={ `sawc-dot${ value.color ? '' : ' is-empty' }` }
				style={ { background: value.color ?? undefined } }
			/>
		);
	}
	return value.gallery?.length ? (
		<span
			className="sawc-dot sawc-dot--photo"
			style={ { backgroundImage: `url(${ value.gallery[ 0 ].url })` } }
		/>
	) : null;
}

type EditorProps = {
	value: Value;
	isColor: boolean;
	variations: ValueVariations;
	onChange: ( patch: Partial< Value > ) => void;
	onDone: () => void;
};

function ValueEditor( {
	value,
	isColor,
	variations,
	onChange,
	onDone,
}: EditorProps ) {
	const [ mode, setMode ] = useState< 'color' | 'photo' >(
		value.image_id ? 'photo' : 'color'
	);
	const [ hex, setHex ] = useState( value.color ?? '' );
	const [ picking, setPicking ] = useState( false );
	const gallery = value.gallery ?? [];
	const count = variations.count( value.key );
	const first = gallery[ 0 ];
	const usesFirst = !! first && variations.allUse( value.key, first.id );

	// Photos to pick a colour from: this value's photos, then its variation images.
	const photos = [ ...gallery, ...variations.photos( value.key ) ].filter(
		( p, i, list ) => list.findIndex( ( o ) => o.id === p.id ) === i
	);

	const setColor = ( color: string | null ) => {
		setHex( color ?? '' );
		onChange( { color } );
	};
	const commitHex = ( input: string ) => {
		const normalized = input
			.trim()
			.toUpperCase()
			.replace( /^([0-9A-F]{6})$/, '#$1' );
		if ( /^#[0-9A-F]{6}$/.test( normalized ) ) {
			onChange( { color: normalized } );
		} else if ( normalized === '' ) {
			onChange( { color: null } );
		}
	};

	const setGallery = ( next: Photo[] ) => {
		const firstChanged = next[ 0 ]?.id !== first?.id;
		onChange( { gallery: next } );
		// Keep "use the first photo" true to its label when the first photo changes.
		if ( usesFirst && firstChanged ) {
			variations.setImage( value.key, next[ 0 ] ?? null );
		}
	};

	if ( picking ) {
		return (
			<div className="sawc-swatch-editor">
				<p className="sawc-popover__title">
					{ sprintf(
						/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
						__(
							'Pick the colour of “%s”',
							'simplified-admin-for-woocommerce'
						),
						value.label
					) }
				</p>
				<ColorFromPhoto
					photos={ photos }
					onPick={ ( color ) => {
						setColor( color );
						setPicking( false );
					} }
					onCancel={ () => setPicking( false ) }
				/>
			</div>
		);
	}

	return (
		<div className="sawc-swatch-editor">
			<p className="sawc-popover__title">
				{ isColor
					? sprintf(
							/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
							__(
								'Swatch for “%s”',
								'simplified-admin-for-woocommerce'
							),
							value.label
						)
					: sprintf(
							/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
							__(
								'Photos for “%s”',
								'simplified-admin-for-woocommerce'
							),
							value.label
						) }
			</p>

			{ isColor && (
				<>
					<div
						className="sawc-segmented"
						role="radiogroup"
						aria-label={ __(
							'Swatch type',
							'simplified-admin-for-woocommerce'
						) }
					>
						{ (
							[
								[
									'color',
									__(
										'Color',
										'simplified-admin-for-woocommerce'
									),
								],
								[
									'photo',
									__(
										'Photo',
										'simplified-admin-for-woocommerce'
									),
								],
							] as const
						 ).map( ( [ key, label ] ) => (
							<button
								key={ key }
								type="button"
								role="radio"
								aria-checked={ mode === key }
								className={ mode === key ? 'is-selected' : '' }
								onClick={ () => {
									setMode( key );
									if ( key === 'color' && value.image_id ) {
										onChange( {
											image_id: 0,
											image_url: '',
										} );
									}
								} }
							>
								{ label }
							</button>
						) ) }
					</div>

					{ mode === 'color' ? (
						<div className="sawc-swatch-editor__row">
							<label
								className="sawc-swatch-editor__picker"
								style={ {
									background: value.color ?? '#FFFFFF',
								} }
							>
								<input
									type="color"
									value={ (
										value.color ?? '#FFFFFF'
									).toLowerCase() }
									onChange={ ( e ) =>
										setColor( e.target.value.toUpperCase() )
									}
									aria-label={ __(
										'Pick a colour',
										'simplified-admin-for-woocommerce'
									) }
								/>
							</label>
							<input
								className="sawc-input sawc-swatch-editor__hex"
								value={ hex }
								maxLength={ 7 }
								placeholder="#D8C3A5"
								spellCheck={ false }
								aria-label={ __(
									'Hex colour',
									'simplified-admin-for-woocommerce'
								) }
								onChange={ ( e ) => {
									setHex( e.target.value );
									commitHex( e.target.value );
								} }
							/>
							{ photos.length > 0 && (
								<button
									type="button"
									className="sawc-link-button"
									onClick={ () => setPicking( true ) }
								>
									{ __(
										'Pick from photo',
										'simplified-admin-for-woocommerce'
									) }
								</button>
							) }
						</div>
					) : (
						<div className="sawc-swatch-editor__row">
							<span
								className="sawc-swatch-editor__picker"
								style={ {
									backgroundImage: value.image_url
										? `url(${ value.image_url })`
										: undefined,
								} }
							/>
							<button
								type="button"
								className="sawc-button sawc-button--secondary"
								onClick={ () =>
									openMediaPicker(
										sprintf(
											/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
											__(
												'Swatch photo for %s',
												'simplified-admin-for-woocommerce'
											),
											value.label
										),
										( media ) =>
											onChange( {
												image_id: media.id,
												image_url: media.url,
											} )
									)
								}
							>
								{ value.image_id
									? __(
											'Change photo',
											'simplified-admin-for-woocommerce'
										)
									: __(
											'Choose photo',
											'simplified-admin-for-woocommerce'
										) }
							</button>
							<span className="sawc-swatch-editor__note">
								{ __(
									'A close-up of the fabric or pattern.',
									'simplified-admin-for-woocommerce'
								) }
							</span>
						</div>
					) }
				</>
			) }

			<p className="sawc-swatch-editor__label">
				{ sprintf(
					/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
					__(
						'Photos for %s · shown in the gallery',
						'simplified-admin-for-woocommerce'
					),
					value.label
				) }
			</p>
			<div className="sawc-gallery">
				{ gallery.map( ( photo, index ) => (
					<span key={ photo.id } className="sawc-gallery__item">
						<span
							className="sawc-gallery__image"
							style={ { backgroundImage: `url(${ photo.url })` } }
						/>
						<button
							type="button"
							className="sawc-gallery__remove"
							onClick={ () =>
								setGallery(
									gallery.filter( ( _, i ) => i !== index )
								)
							}
							aria-label={ __(
								'Remove photo',
								'simplified-admin-for-woocommerce'
							) }
						>
							<Close />
						</button>
						{ index > 0 && (
							<button
								type="button"
								className="sawc-gallery__first"
								onClick={ () =>
									setGallery( move( gallery, index, 0 ) )
								}
							>
								{ __(
									'Make first',
									'simplified-admin-for-woocommerce'
								) }
							</button>
						) }
					</span>
				) ) }
				<button
					type="button"
					className="sawc-gallery__add"
					onClick={ () =>
						openMediaPickerMultiple(
							sprintf(
								/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
								__(
									'Photos for %s',
									'simplified-admin-for-woocommerce'
								),
								value.label
							),
							( media ) =>
								setGallery( [
									...gallery,
									...media
										.filter(
											( m ) =>
												! gallery.some(
													( p ) => p.id === m.id
												)
										)
										.map( ( m ) => ( {
											id: m.id,
											url: m.url,
										} ) ),
								] )
						)
					}
				>
					<Plus />
					{ __( 'Add', 'simplified-admin-for-woocommerce' ) }
				</button>
			</div>

			{ first && count > 0 && (
				<label className="sawc-check">
					<input
						type="checkbox"
						checked={ usesFirst }
						onChange={ ( e ) =>
							variations.setImage(
								value.key,
								e.target.checked ? first : null
							)
						}
					/>
					{ sprintf(
						/* translators: 1: number of variations, 2: value, for example "Sand". */
						_n(
							'Use the first photo for %1$d %2$s variation',
							'Use the first photo for all %1$d %2$s variations',
							count,
							'simplified-admin-for-woocommerce'
						),
						count,
						value.label
					) }
				</label>
			) }

			<div className="sawc-popover__actions">
				<button
					type="button"
					className="sawc-button sawc-button--primary"
					onClick={ onDone }
				>
					{ __( 'Done', 'simplified-admin-for-woocommerce' ) }
				</button>
			</div>
		</div>
	);
}
