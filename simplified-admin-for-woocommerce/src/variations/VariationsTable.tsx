import { useMemo, useState } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import type { Attribute, Currency, Variation } from './types';
import {
	activeAttributes,
	sortByCombination,
	variationDetails,
	variationTitle,
} from './lib/combine';
import { priceRange } from './lib/money';
import { stockState, type StockState } from './lib/status';
import { openMediaPicker } from '../lib/media';
import { MoneyInput, StockInput } from './Inputs';
import { Chevron, Search } from './icons';

type Props = {
	attributes: Attribute[];
	variations: Variation[];
	currency: Currency;
	lowStock: number;
	onChange: ( variations: Variation[] ) => void;
};

const STATUS: Record< StockState, { label: string; tone: string } > = {
	instock: {
		label: __( 'In stock', 'simplified-admin-for-woocommerce' ),
		tone: 'success',
	},
	low: {
		label: __( 'Low stock', 'simplified-admin-for-woocommerce' ),
		tone: 'warning',
	},
	outofstock: {
		label: __( 'Out of stock', 'simplified-admin-for-woocommerce' ),
		tone: 'error',
	},
	onbackorder: {
		label: __( 'On backorder', 'simplified-admin-for-woocommerce' ),
		tone: 'warning',
	},
};

/** Stable key of a variation inside the editor: its attribute values. */
const rowKey = ( v: Variation ) => JSON.stringify( v.attributes );

export function VariationsTable( {
	attributes,
	variations,
	currency,
	lowStock,
	onChange,
}: Props ) {
	const active = activeAttributes( attributes );
	const [ search, setSearch ] = useState( '' );
	const [ filters, setFilters ] = useState< Record< string, string > >( {} );
	const [ stock, setStock ] = useState< '' | StockState >( '' );
	const [ groupBy, setGroupBy ] = useState< string >(
		active[ 0 ]?.uid ?? ''
	);
	const [ collapsed, setCollapsed ] = useState< Record< string, boolean > >(
		{}
	);

	const groupAttribute =
		active.find( ( a ) => a.uid === groupBy ) ??
		( groupBy === '' ? undefined : active[ 0 ] );

	const visible = useMemo( () => {
		const q = search.trim().toLowerCase();
		return sortByCombination( attributes, variations ).filter( ( v ) => {
			if (
				q &&
				! variationTitle( attributes, v ).toLowerCase().includes( q ) &&
				! v.sku.toLowerCase().includes( q )
			) {
				return false;
			}
			for ( const [ uid, key ] of Object.entries( filters ) ) {
				if ( key && v.attributes[ uid ] !== key ) {
					return false;
				}
			}
			return ! stock || stockState( v, lowStock ) === stock;
		} );
	}, [ variations, attributes, search, filters, stock, lowStock ] );

	const update = ( target: Variation, patch: Partial< Variation > ) => {
		const key = rowKey( target );
		onChange(
			variations.map( ( v ) =>
				rowKey( v ) === key ? { ...v, ...patch } : v
			)
		);
	};

	const groups = groupAttribute
		? groupAttribute.values
				.map( ( value ) => ( {
					value,
					rows: visible.filter(
						( v ) =>
							v.attributes[ groupAttribute.uid ] === value.key
					),
					all: variations.filter(
						( v ) =>
							v.attributes[ groupAttribute.uid ] === value.key
					),
				} ) )
				.filter( ( g ) => g.rows.length )
		: [ { value: null, rows: visible, all: variations } ];

	const setGroupImage = ( rows: Variation[], label: string ) =>
		openMediaPicker(
			sprintf(
				/* translators: %s: value, for example "Black". */
				__(
					'Image for all %s variations',
					'simplified-admin-for-woocommerce'
				),
				label
			),
			( media ) => {
				const keys = new Set( rows.map( rowKey ) );
				onChange(
					variations.map( ( v ) =>
						keys.has( rowKey( v ) )
							? { ...v, image_id: media.id, image_url: media.url }
							: v
					)
				);
			}
		);

	return (
		<section className="sawc-variants-section">
			<div className="sawc-variants-section__header">
				<h3 className="sawc-variants-section__title">
					{ __( 'Variations', 'simplified-admin-for-woocommerce' ) }{ ' ' }
					<span className="sawc-count">{ variations.length }</span>
				</h3>
			</div>

			<div className="sawc-toolbar">
				<label className="sawc-search">
					<Search />
					<input
						type="search"
						value={ search }
						onChange={ ( e ) => setSearch( e.target.value ) }
						placeholder={ __(
							'Search by variation or SKU',
							'simplified-admin-for-woocommerce'
						) }
						aria-label={ __(
							'Search variations',
							'simplified-admin-for-woocommerce'
						) }
					/>
				</label>
				{ active.map( ( a ) => (
					<select
						key={ a.uid }
						className="sawc-input sawc-filter"
						value={ filters[ a.uid ] ?? '' }
						onChange={ ( e ) =>
							setFilters( {
								...filters,
								[ a.uid ]: e.target.value,
							} )
						}
						aria-label={ sprintf(
							/* translators: %s: attribute name. */
							__(
								'Filter by %s',
								'simplified-admin-for-woocommerce'
							),
							a.name
						) }
					>
						<option value="">
							{ sprintf(
								/* translators: %s: attribute name. */
								__(
									'%s: All',
									'simplified-admin-for-woocommerce'
								),
								a.name
							) }
						</option>
						{ a.values.map( ( v ) => (
							<option key={ v.key } value={ v.key }>
								{ `${ a.name }: ${ v.label }` }
							</option>
						) ) }
					</select>
				) ) }
				<select
					className="sawc-input sawc-filter"
					value={ stock }
					onChange={ ( e ) =>
						setStock( e.target.value as '' | StockState )
					}
					aria-label={ __(
						'Filter by stock',
						'simplified-admin-for-woocommerce'
					) }
				>
					<option value="">
						{ __(
							'Stock: All',
							'simplified-admin-for-woocommerce'
						) }
					</option>
					{ (
						[ 'instock', 'low', 'outofstock' ] as StockState[]
					 ).map( ( s ) => (
						<option key={ s } value={ s }>
							{ `${ __( 'Stock', 'simplified-admin-for-woocommerce' ) }: ${ STATUS[ s ].label }` }
						</option>
					) ) }
				</select>
				{ active.length > 1 && (
					<label className="sawc-groupby">
						{ __( 'Group by', 'simplified-admin-for-woocommerce' ) }
						<select
							className="sawc-input"
							value={ groupAttribute?.uid ?? '' }
							onChange={ ( e ) => setGroupBy( e.target.value ) }
						>
							{ active.map( ( a ) => (
								<option key={ a.uid } value={ a.uid }>
									{ a.name }
								</option>
							) ) }
							<option value="">
								{ __(
									'Nothing',
									'simplified-admin-for-woocommerce'
								) }
							</option>
						</select>
					</label>
				) }
			</div>

			<div
				className="sawc-table"
				role="table"
				aria-label={ __(
					'Variations',
					'simplified-admin-for-woocommerce'
				) }
			>
				<div className="sawc-table__head" role="row">
					<span role="columnheader">
						{ __(
							'Variation',
							'simplified-admin-for-woocommerce'
						) }
					</span>
					<span role="columnheader">
						{ __( 'Price', 'simplified-admin-for-woocommerce' ) }
					</span>
					<span role="columnheader">
						{ __(
							'Sale price',
							'simplified-admin-for-woocommerce'
						) }
					</span>
					<span role="columnheader">
						{ __( 'SKU', 'simplified-admin-for-woocommerce' ) }
					</span>
					<span role="columnheader">
						{ __( 'Stock', 'simplified-admin-for-woocommerce' ) }
					</span>
					<span role="columnheader">
						{ __( 'Status', 'simplified-admin-for-woocommerce' ) }
					</span>
				</div>

				{ ! visible.length && (
					<p className="sawc-table__empty">
						{ __(
							'No variations match these filters.',
							'simplified-admin-for-woocommerce'
						) }
					</p>
				) }

				{ groups.map( ( group ) => {
					const id = group.value?.key ?? '__all';
					const isCollapsed = !! collapsed[ id ];
					const stockTotal = group.all.reduce(
						( sum, v ) =>
							sum + ( v.stock && v.stock > 0 ? v.stock : 0 ),
						0
					);
					const image = group.all.find(
						( v ) => v.image_url
					)?.image_url;
					return (
						<div key={ id } className="sawc-group" role="rowgroup">
							{ group.value && groupAttribute && (
								<div className="sawc-group__header" role="row">
									<button
										type="button"
										className={ `sawc-group__toggle${ isCollapsed ? ' is-collapsed' : '' }` }
										aria-expanded={ ! isCollapsed }
										onClick={ () =>
											setCollapsed( {
												...collapsed,
												[ id ]: ! isCollapsed,
											} )
										}
									>
										<Chevron />
										{ groupAttribute.display ===
											'color' && (
											<span
												className={ `sawc-dot${ group.value.color ? '' : ' is-empty' }` }
												style={ {
													background:
														group.value.color ??
														undefined,
												} }
											/>
										) }
										<strong>{ group.value.label }</strong>
									</button>
									<span className="sawc-group__meta">
										{ [
											sprintf(
												/* translators: %d: number of variations. */
												_n(
													'%d variation',
													'%d variations',
													group.all.length,
													'simplified-admin-for-woocommerce'
												),
												group.all.length
											),
											priceRange(
												group.all.map(
													( v ) => v.regular_price
												),
												currency
											),
											sprintf(
												/* translators: %d: items in stock. */
												__(
													'%d in stock',
													'simplified-admin-for-woocommerce'
												),
												stockTotal
											),
										]
											.filter( Boolean )
											.join( ' · ' ) }
									</span>
									<span className="sawc-group__image">
										<span
											className="sawc-thumb sawc-thumb--small"
											style={ {
												backgroundImage: image
													? `url(${ image })`
													: undefined,
												background: image
													? undefined
													: ( group.value.color ??
														undefined ),
											} }
										/>
										<span className="sawc-group__image-label">
											{ sprintf(
												/* translators: %s: value, for example "Black". */
												__(
													'Image for all %s',
													'simplified-admin-for-woocommerce'
												),
												group.value.label
											) }
										</span>
										<button
											type="button"
											className="sawc-link-button"
											onClick={ () =>
												setGroupImage(
													group.all,
													group.value!.label
												)
											}
										>
											{ __(
												'Change',
												'simplified-admin-for-woocommerce'
											) }
										</button>
									</span>
								</div>
							) }

							{ ! isCollapsed &&
								group.rows.map( ( v ) => {
									const title = variationTitle(
										attributes,
										v
									);
									const state = stockState( v, lowStock );
									const swatch = active.find(
										( a ) => a.display === 'color'
									);
									const swatchColor = swatch?.values.find(
										( val ) =>
											val.key ===
											v.attributes[ swatch.uid ]
									)?.color;
									return (
										<div
											key={ rowKey( v ) }
											className="sawc-row"
											role="row"
										>
											<span
												className="sawc-row__variation"
												role="cell"
											>
												<button
													type="button"
													className="sawc-thumb"
													style={
														v.image_url
															? {
																	backgroundImage: `url(${ v.image_url })`,
																}
															: {
																	background:
																		swatchColor ??
																		undefined,
																}
													}
													onClick={ () =>
														openMediaPicker(
															title,
															( media ) =>
																update( v, {
																	image_id:
																		media.id,
																	image_url:
																		media.url,
																} )
														)
													}
													aria-label={ sprintf(
														/* translators: %s: variation, for example "Black / S". */
														__(
															'Image for %s',
															'simplified-admin-for-woocommerce'
														),
														title
													) }
												/>
												<span>
													<span className="sawc-row__title">
														{ title }
														{ ! v.id && (
															<span className="sawc-new">
																{ __(
																	'New',
																	'simplified-admin-for-woocommerce'
																) }
															</span>
														) }
													</span>
													<span className="sawc-row__details">
														{ variationDetails(
															attributes,
															v
														) }
													</span>
												</span>
											</span>
											<span role="cell">
												<MoneyInput
													value={ v.regular_price }
													currency={ currency }
													label={ sprintf(
														/* translators: %s: variation. */
														__(
															'Price of %s',
															'simplified-admin-for-woocommerce'
														),
														title
													) }
													onChange={ ( price ) =>
														update( v, {
															regular_price:
																price,
														} )
													}
												/>
											</span>
											<span role="cell">
												<MoneyInput
													value={ v.sale_price }
													currency={ currency }
													placeholder="—"
													label={ sprintf(
														/* translators: %s: variation. */
														__(
															'Sale price of %s',
															'simplified-admin-for-woocommerce'
														),
														title
													) }
													onChange={ ( price ) =>
														update( v, {
															sale_price: price,
														} )
													}
												/>
											</span>
											<span role="cell">
												<input
													className="sawc-cell-input"
													value={ v.sku }
													aria-label={ sprintf(
														/* translators: %s: variation. */
														__(
															'SKU of %s',
															'simplified-admin-for-woocommerce'
														),
														title
													) }
													onChange={ ( e ) =>
														update( v, {
															sku: e.target.value,
														} )
													}
												/>
											</span>
											<span role="cell">
												<StockInput
													value={ v.stock }
													label={ sprintf(
														/* translators: %s: variation. */
														__(
															'Stock of %s',
															'simplified-admin-for-woocommerce'
														),
														title
													) }
													onChange={ ( value ) =>
														update( v, {
															stock: value,
														} )
													}
												/>
											</span>
											<span role="cell">
												<span
													className={ `sawc-badge sawc-badge--${ STATUS[ state ].tone }` }
												>
													<span className="sawc-badge__dot" />
													{ STATUS[ state ].label }
												</span>
											</span>
										</div>
									);
								} ) }
						</div>
					);
				} ) }
			</div>
		</section>
	);
}
