import { __, _n, sprintf } from '@wordpress/i18n';
import type { Attribute, Display, GlobalAttribute } from './types';
import { activeAttributes, countCombinations } from './lib/combine';
import {
	defaultDisplay,
	findGlobal,
	fromPreset,
	newUid,
	PRESETS,
	renameAttribute,
	TEMPLATES,
} from './lib/attributes';
import { ValuesInput, type ValueVariations } from './ValuesInput';
import { Grip, Info, Plus, Trash } from './icons';
import { move, useDragSort } from './useDragSort';
import { useState } from 'react';

type Props = {
	attributes: Attribute[];
	globals: GlobalAttribute[];
	maxVariations: number;
	keptCount: number;
	/** Combinations deleted from the variations table, which stay deleted. */
	removed: number;
	onRestore: () => void;
	onChange: ( attributes: Attribute[] ) => void;
	valueVariations: ( uid: string ) => ValueVariations;
};

const DISPLAYS: { value: Display; label: string }[] = [
	{
		value: 'buttons',
		label: __( 'Buttons', 'simplified-admin-for-woocommerce' ),
	},
	{
		value: 'color',
		label: __( 'Color dots', 'simplified-admin-for-woocommerce' ),
	},
	{
		value: 'dropdown',
		label: __( 'Dropdown', 'simplified-admin-for-woocommerce' ),
	},
];

/** "3 colors × 4 sizes = 12 variations" */
function summary( attributes: Attribute[], removed: number ): string {
	const active = activeAttributes( attributes );
	const parts = active.map( ( a ) => {
		const name = a.name.trim().toLowerCase();
		return `${ a.values.length } ${ a.values.length === 1 ? name : `${ name }s` }`;
	} );
	const total = countCombinations( attributes ) - removed;
	const variations = sprintf(
		/* translators: %d: number of variations. */
		_n(
			'%d variation',
			'%d variations',
			total,
			'simplified-admin-for-woocommerce'
		),
		total
	);
	if ( removed > 0 ) {
		parts.push(
			sprintf(
				/* translators: %d: number of deleted variations. */
				__( '%d deleted', 'simplified-admin-for-woocommerce' ),
				removed
			)
		);
	}
	const sum =
		parts.slice( 0, active.length ).join( ' × ' ) +
		( removed > 0 ? ` − ${ parts[ parts.length - 1 ] }` : '' );
	return parts.length > 1 ? `${ sum } = ${ variations }` : variations;
}

export function AttributesCard( {
	attributes,
	globals,
	maxVariations,
	keptCount,
	removed,
	onRestore,
	onChange,
	valueVariations,
}: Props ) {
	const update = ( uid: string, next: Attribute ) =>
		onChange( attributes.map( ( a ) => ( a.uid === uid ? next : a ) ) );
	const listId = 'sawc-global-attributes';
	const total = countCombinations( attributes );
	const drag = useDragSort( ( from, to ) =>
		onChange( move( attributes, from, to ) )
	);
	// Only the grip starts a drag, so text in the inputs can still be selected.
	const [ armed, setArmed ] = useState< string | null >( null );

	if ( ! attributes.length ) {
		return <EmptyState globals={ globals } onStart={ onChange } />;
	}

	return (
		<section className="sawc-variants-section">
			<h3 className="sawc-variants-section__title">
				{ __( 'Attributes', 'simplified-admin-for-woocommerce' ) }
			</h3>
			<p className="sawc-variants-section__description">
				{ __(
					'Add attributes like size or color. Variations are created for you.',
					'simplified-admin-for-woocommerce'
				) }
			</p>

			<div className="sawc-attributes">
				<datalist id={ listId }>
					{ globals.map( ( g ) => (
						<option key={ g.taxonomy } value={ g.label } />
					) ) }
				</datalist>

				{ attributes.map( ( attribute, index ) => {
					const global = findGlobal( attribute.name, globals );
					const nameId = `sawc-attr-name-${ attribute.uid }`;
					const displayId = `sawc-attr-display-${ attribute.uid }`;
					return (
						<div
							key={ attribute.uid }
							className={ [
								'sawc-attribute',
								drag.dragging === index && 'is-dragging',
								drag.over === index &&
									drag.dragging !== index &&
									'is-over',
							]
								.filter( Boolean )
								.join( ' ' ) }
							draggable={ armed === attribute.uid }
							{ ...drag.itemProps( index ) }
							onDragEnd={ () => {
								drag.itemProps( index ).onDragEnd();
								setArmed( null );
							} }
						>
							<button
								type="button"
								className="sawc-grip"
								onMouseDown={ () => setArmed( attribute.uid ) }
								onMouseUp={ () => setArmed( null ) }
								onKeyDown={ ( e ) => {
									if (
										e.key === 'ArrowUp' ||
										e.key === 'ArrowDown'
									) {
										e.preventDefault();
										onChange(
											move(
												attributes,
												index,
												index +
													( e.key === 'ArrowUp'
														? -1
														: 1 )
											)
										);
									}
								} }
								aria-label={ sprintf(
									/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
									__(
										'Move %s. Drag, or use the up and down arrow keys.',
										'simplified-admin-for-woocommerce'
									),
									attribute.name ||
										__(
											'attribute',
											'simplified-admin-for-woocommerce'
										)
								) }
							>
								<Grip />
							</button>
							<div className="sawc-attribute__field sawc-attribute__name">
								<label htmlFor={ nameId }>
									{ __(
										'Attribute name',
										'simplified-admin-for-woocommerce'
									) }
								</label>
								<input
									id={ nameId }
									className="sawc-input"
									value={ attribute.name }
									list={ listId }
									placeholder={ __(
										'For example Size',
										'simplified-admin-for-woocommerce'
									) }
									onChange={ ( e ) =>
										update(
											attribute.uid,
											renameAttribute(
												attribute,
												e.target.value,
												globals
											)
										)
									}
								/>
								{ attribute.taxonomy && (
									<span className="sawc-attribute__hint">
										{ __(
											'Shared with other products',
											'simplified-admin-for-woocommerce'
										) }
									</span>
								) }
							</div>
							<div className="sawc-attribute__field sawc-attribute__display">
								<label htmlFor={ displayId }>
									{ __(
										'Show as',
										'simplified-admin-for-woocommerce'
									) }
								</label>
								<select
									id={ displayId }
									className="sawc-input"
									value={ attribute.display }
									onChange={ ( e ) =>
										update( attribute.uid, {
											...attribute,
											display: e.target.value as Display,
										} )
									}
								>
									{ DISPLAYS.map( ( d ) => (
										<option
											key={ d.value }
											value={ d.value }
										>
											{ d.label }
										</option>
									) ) }
								</select>
							</div>
							<div className="sawc-attribute__field sawc-attribute__values">
								<span className="sawc-attribute__label">
									{ __(
										'Values',
										'simplified-admin-for-woocommerce'
									) }
								</span>
								<ValuesInput
									attribute={ attribute }
									global={ global }
									onChange={ ( values ) =>
										update( attribute.uid, {
											...attribute,
											values,
										} )
									}
									onReorder={ ( values ) =>
										update( attribute.uid, {
											...attribute,
											values,
											reordered: true,
										} )
									}
									variations={ valueVariations(
										attribute.uid
									) }
								/>
							</div>
							<button
								type="button"
								className="sawc-icon-button sawc-attribute__remove"
								onClick={ () =>
									onChange(
										attributes.filter(
											( a ) => a.uid !== attribute.uid
										)
									)
								}
								aria-label={ sprintf(
									/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
									__(
										'Remove %s',
										'simplified-admin-for-woocommerce'
									),
									attribute.name ||
										__(
											'attribute',
											'simplified-admin-for-woocommerce'
										)
								) }
							>
								<Trash />
							</button>
						</div>
					);
				} ) }

				<div className="sawc-attributes__footer">
					<button
						type="button"
						className="sawc-link-button"
						onClick={ () =>
							onChange( [
								...attributes,
								{
									uid: newUid(),
									name: '',
									taxonomy: '',
									display: defaultDisplay( '' ),
									values: [],
								},
							] )
						}
					>
						<Plus />{ ' ' }
						{ __(
							'Add another attribute',
							'simplified-admin-for-woocommerce'
						) }
					</button>
					<span
						className={ `sawc-attributes__summary${ total > maxVariations ? ' is-error' : '' }` }
					>
						<Info />{ ' ' }
						{ total > maxVariations
							? sprintf(
									/* translators: 1: number of variations, 2: maximum. */
									__(
										'%1$d variations is more than the maximum of %2$d. Remove some values.',
										'simplified-admin-for-woocommerce'
									),
									total,
									maxVariations
								)
							: summary( attributes, removed ) +
								( keptCount
									? ` · ${ __( 'existing prices are kept', 'simplified-admin-for-woocommerce' ) }`
									: '' ) }
						{ removed > 0 && total <= maxVariations && (
							<>
								{ ' · ' }
								<button
									type="button"
									className="sawc-link-button"
									onClick={ onRestore }
								>
									{ __(
										'Restore',
										'simplified-admin-for-woocommerce'
									) }
								</button>
							</>
						) }
					</span>
				</div>
			</div>
		</section>
	);
}

function EmptyState( {
	globals,
	onStart,
}: {
	globals: GlobalAttribute[];
	onStart: ( a: Attribute[] ) => void;
} ) {
	const presets = [
		{
			key: 'size',
			title: __( 'Size', 'simplified-admin-for-woocommerce' ),
			help: __(
				'S, M, L, XL prefilled',
				'simplified-admin-for-woocommerce'
			),
		},
		{
			key: 'color',
			title: __( 'Color', 'simplified-admin-for-woocommerce' ),
			help: __( 'With swatches', 'simplified-admin-for-woocommerce' ),
		},
		{
			key: 'material',
			title: __( 'Material', 'simplified-admin-for-woocommerce' ),
			help: __( 'Cotton, Linen…', 'simplified-admin-for-woocommerce' ),
		},
	] as const;

	return (
		<section className="sawc-empty">
			<div className="sawc-empty__icon" aria-hidden="true">
				<span />
				<span />
			</div>
			<h3 className="sawc-empty__title">
				{ __(
					'Does this product have variations, like size or color?',
					'simplified-admin-for-woocommerce'
				) }
			</h3>
			<p className="sawc-empty__text">
				{ __(
					'Add attributes like size or color. Every combination becomes a variation automatically — you only fill in price and stock.',
					'simplified-admin-for-woocommerce'
				) }
			</p>
			<div className="sawc-empty__presets">
				{ presets.map( ( p ) => (
					<button
						key={ p.key }
						type="button"
						className="sawc-preset-card"
						onClick={ () =>
							onStart( [
								fromPreset( PRESETS[ p.key ], globals ),
							] )
						}
					>
						<span className="sawc-preset-card__title">
							<Plus /> { p.title }
						</span>
						<span className="sawc-preset-card__help">
							{ p.help }
						</span>
					</button>
				) ) }
				<button
					type="button"
					className="sawc-preset-card"
					onClick={ () =>
						onStart( [
							{
								uid: newUid(),
								name: '',
								taxonomy: '',
								display: 'buttons',
								values: [],
							},
						] )
					}
				>
					<span className="sawc-preset-card__title">
						<Plus />{ ' ' }
						{ __(
							'Custom attribute',
							'simplified-admin-for-woocommerce'
						) }
					</span>
					<span className="sawc-preset-card__help">
						{ __(
							'Name it yourself',
							'simplified-admin-for-woocommerce'
						) }
					</span>
				</button>
			</div>
			<p className="sawc-empty__templates">
				{ __(
					'Or start from a template:',
					'simplified-admin-for-woocommerce'
				) }{ ' ' }
				<button
					type="button"
					className="sawc-link-button"
					onClick={ () =>
						onStart(
							TEMPLATES.clothing.map( ( p ) =>
								fromPreset( p, globals )
							)
						)
					}
				>
					{ __(
						'Clothing (Size + Color)',
						'simplified-admin-for-woocommerce'
					) }
				</button>{ ' ' }
				<button
					type="button"
					className="sawc-link-button"
					onClick={ () =>
						onStart(
							TEMPLATES.shoes.map( ( p ) =>
								fromPreset( p, globals )
							)
						)
					}
				>
					{ __(
						'Shoes (EU sizes)',
						'simplified-admin-for-woocommerce'
					) }
				</button>{ ' ' }
				<button
					type="button"
					className="sawc-link-button"
					onClick={ () =>
						onStart(
							TEMPLATES.rings.map( ( p ) =>
								fromPreset( p, globals )
							)
						)
					}
				>
					{ __(
						'Rings (Ring size)',
						'simplified-admin-for-woocommerce'
					) }
				</button>
			</p>
		</section>
	);
}
