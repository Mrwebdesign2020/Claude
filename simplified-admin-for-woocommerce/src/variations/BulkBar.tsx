import { useState, type ReactNode } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import type { Attribute, Currency, Shipping, Variation } from './types';
import {
	adjustPrice,
	badSales,
	bulkStock,
	salePrice,
	type AdjustMode,
	type AdjustUnit,
	type SaleMode,
	type StockMode,
} from './lib/bulk';
import { formatMoney, parseAmount } from './lib/money';
import { variationTitle } from './lib/combine';
import { openMediaPicker } from '../lib/media';
import { Popover } from './Popover';
import { ShippingFields, type ShippingValues } from './ShippingFields';

type Props = {
	attributes: Attribute[];
	selected: Variation[];
	total: number;
	currency: Currency;
	shipping: Shipping;
	onApply: ( change: ( v: Variation ) => Variation ) => void;
	onDelete: () => void;
	onSelectAll: () => void;
	onClear: () => void;
};

type Action =
	'price' | 'adjust' | 'sale' | 'stock' | 'shipping' | 'delete' | null;

/** "10" or "10,5" => 10.5; null when not a number. */
const number = ( text: string ): number | null => {
	const t = text.trim().replace( ',', '.' );
	return /^-?\d+(\.\d+)?$/.test( t ) ? Number( t ) : null;
};

/** The toolbar shown while variations are selected. */
export function BulkBar( {
	attributes,
	selected,
	total,
	currency,
	shipping,
	onApply,
	onDelete,
	onSelectAll,
	onClear,
}: Props ) {
	const [ open, setOpen ] = useState< Action >( null );
	const count = selected.length;
	const close = () => setOpen( null );
	const apply = ( change: ( v: Variation ) => Variation ) => {
		onApply( change );
		close();
	};
	const allOff = selected.every( ( v ) => ! v.enabled );

	const button = ( action: Exclude< Action, null >, label: string ) => (
		<button
			type="button"
			className={ `sawc-bulkbar__action${ open === action ? ' is-open' : '' }` }
			aria-expanded={ open === action }
			onClick={ () => setOpen( open === action ? null : action ) }
		>
			{ label }
		</button>
	);

	const title = ( label: string ) =>
		sprintf(
			/* translators: 1: action, for example "Adjust price", 2: number of variations. */
			_n(
				'%1$s · %2$d variation',
				'%1$s · %2$d variations',
				count,
				'simplified-admin-for-woocommerce'
			),
			label,
			count
		);

	return (
		<div
			className="sawc-bulkbar"
			role="toolbar"
			aria-label={ __( 'Bulk edit', 'simplified-admin-for-woocommerce' ) }
		>
			<span className="sawc-bulkbar__count">
				{ sprintf(
					/* translators: %d: number of variations. */
					_n(
						'%d variation selected',
						'%d variations selected',
						count,
						'simplified-admin-for-woocommerce'
					),
					count
				) }
			</span>
			{ count < total && (
				<button
					type="button"
					className="sawc-link-button sawc-bulkbar__all"
					onClick={ onSelectAll }
				>
					{ sprintf(
						/* translators: %d: number of variations. */
						__(
							'Select all %d',
							'simplified-admin-for-woocommerce'
						),
						total
					) }
				</button>
			) }

			<span className="sawc-bulkbar__actions">
				{ button(
					'price',
					__( 'Set price', 'simplified-admin-for-woocommerce' )
				) }
				{ button(
					'adjust',
					__( 'Adjust price', 'simplified-admin-for-woocommerce' )
				) }
				{ button(
					'sale',
					__( 'Sale price', 'simplified-admin-for-woocommerce' )
				) }
				{ button(
					'stock',
					__( 'Stock', 'simplified-admin-for-woocommerce' )
				) }
				<button
					type="button"
					className="sawc-bulkbar__action"
					onClick={ () =>
						openMediaPicker(
							title(
								__(
									'Image',
									'simplified-admin-for-woocommerce'
								)
							),
							( media ) =>
								onApply( ( v ) => ( {
									...v,
									image_id: media.id,
									image_url: media.url,
								} ) )
						)
					}
				>
					{ __( 'Image', 'simplified-admin-for-woocommerce' ) }
				</button>
				{ button(
					'shipping',
					__(
						'Weight & shipping',
						'simplified-admin-for-woocommerce'
					)
				) }
				<button
					type="button"
					className="sawc-bulkbar__action"
					onClick={ () =>
						onApply( ( v ) => ( { ...v, enabled: allOff } ) )
					}
				>
					{ allOff
						? __( 'Turn on', 'simplified-admin-for-woocommerce' )
						: __( 'Turn off', 'simplified-admin-for-woocommerce' ) }
				</button>

				{ open === 'price' && (
					<Popover
						label={ title(
							__(
								'Set price',
								'simplified-admin-for-woocommerce'
							)
						) }
						onClose={ close }
					>
						<SetPrice
							title={ title(
								__(
									'Set price',
									'simplified-admin-for-woocommerce'
								)
							) }
							count={ count }
							currency={ currency }
							onCancel={ close }
							onApply={ ( price ) =>
								apply( ( v ) => ( {
									...v,
									regular_price: price,
								} ) )
							}
						/>
					</Popover>
				) }
				{ open === 'adjust' && (
					<Popover
						label={ title(
							__(
								'Adjust price',
								'simplified-admin-for-woocommerce'
							)
						) }
						onClose={ close }
					>
						<AdjustPrice
							title={ title(
								__(
									'Adjust price',
									'simplified-admin-for-woocommerce'
								)
							) }
							attributes={ attributes }
							selected={ selected }
							currency={ currency }
							onCancel={ close }
							onApply={ apply }
						/>
					</Popover>
				) }
				{ open === 'sale' && (
					<Popover
						label={ title(
							__(
								'Sale price',
								'simplified-admin-for-woocommerce'
							)
						) }
						onClose={ close }
					>
						<SalePrice
							title={ title(
								__(
									'Sale price',
									'simplified-admin-for-woocommerce'
								)
							) }
							selected={ selected }
							currency={ currency }
							onCancel={ close }
							onApply={ apply }
						/>
					</Popover>
				) }
				{ open === 'stock' && (
					<Popover
						label={ title(
							__( 'Stock', 'simplified-admin-for-woocommerce' )
						) }
						onClose={ close }
					>
						<Stock
							title={ title(
								__(
									'Stock',
									'simplified-admin-for-woocommerce'
								)
							) }
							count={ count }
							onCancel={ close }
							onApply={ apply }
						/>
					</Popover>
				) }
				{ open === 'shipping' && (
					<Popover
						label={ title(
							__(
								'Weight & shipping',
								'simplified-admin-for-woocommerce'
							)
						) }
						onClose={ close }
					>
						<BulkShipping
							title={ title(
								__(
									'Weight & shipping',
									'simplified-admin-for-woocommerce'
								)
							) }
							count={ count }
							shipping={ shipping }
							onCancel={ close }
							onApply={ apply }
						/>
					</Popover>
				) }
			</span>

			<span className="sawc-bulkbar__end">
				<button
					type="button"
					className="sawc-bulkbar__action sawc-bulkbar__delete"
					aria-expanded={ open === 'delete' }
					onClick={ () =>
						setOpen( open === 'delete' ? null : 'delete' )
					}
				>
					{ __( 'Delete', 'simplified-admin-for-woocommerce' ) }
				</button>
				<button
					type="button"
					className="sawc-bulkbar__action sawc-bulkbar__clear"
					onClick={ onClear }
				>
					{ __(
						'Clear selection',
						'simplified-admin-for-woocommerce'
					) }
				</button>
				{ open === 'delete' && (
					<Popover
						label={ __(
							'Delete variations',
							'simplified-admin-for-woocommerce'
						) }
						align="end"
						onClose={ close }
					>
						<p className="sawc-popover__title">
							{ sprintf(
								/* translators: %d: number of variations. */
								_n(
									'Delete %d variation?',
									'Delete %d variations?',
									count,
									'simplified-admin-for-woocommerce'
								),
								count
							) }
						</p>
						<p className="sawc-popover__help">
							{ __(
								'Customers can no longer choose these combinations. They are deleted when you click Update, and the attributes summary can restore them until then.',
								'simplified-admin-for-woocommerce'
							) }
						</p>
						<Footer
							onCancel={ close }
							onApply={ () => {
								onDelete();
								close();
							} }
							label={ sprintf(
								/* translators: %d: number of variations. */
								_n(
									'Delete %d variation',
									'Delete %d variations',
									count,
									'simplified-admin-for-woocommerce'
								),
								count
							) }
							danger
						/>
					</Popover>
				) }
			</span>
		</div>
	);
}

function Footer( {
	onCancel,
	onApply,
	label,
	disabled,
	danger,
}: {
	onCancel: () => void;
	onApply: () => void;
	label: string;
	disabled?: boolean;
	danger?: boolean;
} ) {
	return (
		<div className="sawc-popover__actions">
			<button
				type="button"
				className="sawc-button sawc-button--tertiary"
				onClick={ onCancel }
			>
				{ __( 'Cancel', 'simplified-admin-for-woocommerce' ) }
			</button>
			<button
				type="button"
				className={ `sawc-button sawc-button--primary${ danger ? ' is-danger' : '' }` }
				disabled={ disabled }
				onClick={ onApply }
			>
				{ label }
			</button>
		</div>
	);
}

const applyLabel = ( count: number ) =>
	sprintf(
		/* translators: %d: number of variations. */
		_n(
			'Apply to %d variation',
			'Apply to %d variations',
			count,
			'simplified-admin-for-woocommerce'
		),
		count
	);

function Segmented< T extends string >( {
	value,
	options,
	label,
	onChange,
}: {
	value: T;
	options: [ T, string ][];
	label: string;
	onChange: ( value: T ) => void;
} ) {
	return (
		<div className="sawc-segmented" role="radiogroup" aria-label={ label }>
			{ options.map( ( [ key, text ] ) => (
				<button
					key={ key }
					type="button"
					role="radio"
					aria-checked={ value === key }
					className={ value === key ? 'is-selected' : '' }
					onClick={ () => onChange( key ) }
				>
					{ text }
				</button>
			) ) }
		</div>
	);
}

function Field( { label, children }: { label: string; children: ReactNode } ) {
	return (
		<div className="sawc-popover__field">
			<span className="sawc-field-label">{ label }</span>
			{ children }
		</div>
	);
}

function SetPrice( {
	title,
	count,
	currency,
	onCancel,
	onApply,
}: {
	title: string;
	count: number;
	currency: Currency;
	onCancel: () => void;
	onApply: ( price: string ) => void;
} ) {
	const [ text, setText ] = useState( '' );
	const price = parseAmount( text, currency );
	return (
		<>
			<p className="sawc-popover__title">{ title }</p>
			<input
				className="sawc-input"
				inputMode="decimal"
				value={ text }
				placeholder={ formatMoney( '29.95', currency ) }
				aria-label={ __(
					'New price',
					'simplified-admin-for-woocommerce'
				) }
				aria-invalid={ price === null || undefined }
				onChange={ ( e ) => setText( e.target.value ) }
				onKeyDown={ ( e ) => {
					if ( e.key === 'Enter' && price ) {
						e.preventDefault();
						onApply( price );
					}
				} }
			/>
			<Footer
				onCancel={ onCancel }
				onApply={ () => price && onApply( price ) }
				label={ applyLabel( count ) }
				disabled={ ! price }
			/>
		</>
	);
}

function AdjustPrice( {
	title,
	attributes,
	selected,
	currency,
	onCancel,
	onApply,
}: {
	title: string;
	attributes: Attribute[];
	selected: Variation[];
	currency: Currency;
	onCancel: () => void;
	onApply: ( change: ( v: Variation ) => Variation ) => void;
} ) {
	const [ mode, setMode ] = useState< AdjustMode >( 'increase' );
	const [ unit, setUnit ] = useState< AdjustUnit >( 'percent' );
	const [ text, setText ] = useState( '' );
	const [ round95, setRound95 ] = useState( true );
	const amount =
		mode === 'set' || unit === 'fixed'
			? Number( parseAmount( text, currency ) ?? NaN )
			: ( number( text ) ?? NaN );
	const valid =
		text.trim() !== '' && Number.isFinite( amount ) && amount >= 0;
	const adjustment = {
		mode,
		amount,
		unit: mode === 'set' ? ( 'fixed' as const ) : unit,
		round95,
	};
	const next = ( v: Variation ) =>
		adjustPrice( v.regular_price, adjustment, currency.decimals );
	const preview = selected.slice( 0, 5 );
	const changed = selected.map( ( v ) => ( {
		...v,
		regular_price: valid ? next( v ) : v.regular_price,
	} ) );
	const conflicts = valid ? badSales( changed ).length : 0;

	return (
		<>
			<p className="sawc-popover__title">{ title }</p>
			<Segmented
				value={ mode }
				label={ __( 'How', 'simplified-admin-for-woocommerce' ) }
				onChange={ setMode }
				options={ [
					[
						'set',
						__( 'Set to', 'simplified-admin-for-woocommerce' ),
					],
					[
						'increase',
						__( 'Increase', 'simplified-admin-for-woocommerce' ),
					],
					[
						'decrease',
						__( 'Decrease', 'simplified-admin-for-woocommerce' ),
					],
				] }
			/>
			<div className="sawc-amount">
				<input
					className="sawc-input"
					inputMode="decimal"
					value={ text }
					placeholder={ mode === 'set' ? '29,95' : '10' }
					aria-label={ __(
						'Amount',
						'simplified-admin-for-woocommerce'
					) }
					aria-invalid={
						( text.trim() !== '' && ! valid ) || undefined
					}
					onChange={ ( e ) => setText( e.target.value ) }
				/>
				{ mode !== 'set' && (
					<Segmented
						value={ unit }
						label={ __(
							'Unit',
							'simplified-admin-for-woocommerce'
						) }
						onChange={ setUnit }
						options={ [
							[ 'percent', '%' ],
							[ 'fixed', currency.symbol ],
						] }
					/>
				) }
			</div>

			<div className="sawc-preview" aria-live="polite">
				<span className="sawc-preview__title">
					{ __( 'Preview', 'simplified-admin-for-woocommerce' ) }
				</span>
				{ preview.map( ( v ) => (
					<span
						key={ JSON.stringify( v.attributes ) }
						className="sawc-preview__row"
					>
						<span>{ variationTitle( attributes, v ) }</span>
						<span className="sawc-preview__old">
							{ v.regular_price
								? formatMoney( v.regular_price, currency )
								: '—' }
						</span>
						<span aria-hidden="true">→</span>
						<strong>
							{ valid && next( v )
								? formatMoney( next( v ), currency )
								: '—' }
						</strong>
					</span>
				) ) }
				{ selected.length > preview.length && (
					<span className="sawc-preview__more">
						{ sprintf(
							/* translators: %d: number of other variations. */
							__(
								'and %d more',
								'simplified-admin-for-woocommerce'
							),
							selected.length - preview.length
						) }
					</span>
				) }
			</div>

			<label className="sawc-check">
				<input
					type="checkbox"
					checked={ round95 }
					onChange={ ( e ) => setRound95( e.target.checked ) }
				/>
				{ sprintf(
					/* translators: %s: ",95" or ".95". */
					__( 'Round to %s', 'simplified-admin-for-woocommerce' ),
					`${ currency.decimal }95`
				) }
			</label>
			{ conflicts > 0 && (
				<p className="sawc-popover__help is-error">
					{ sprintf(
						/* translators: %d: number of variations. */
						_n(
							'%d variation would have a sale price that is not lower than its price. Change its sale price too.',
							'%d variations would have a sale price that is not lower than their price. Change their sale prices too.',
							conflicts,
							'simplified-admin-for-woocommerce'
						),
						conflicts
					) }
				</p>
			) }
			<Footer
				onCancel={ onCancel }
				onApply={ () =>
					onApply( ( v ) => ( { ...v, regular_price: next( v ) } ) )
				}
				label={ applyLabel( selected.length ) }
				disabled={ ! valid }
			/>
		</>
	);
}

function SalePrice( {
	title,
	selected,
	currency,
	onCancel,
	onApply,
}: {
	title: string;
	selected: Variation[];
	currency: Currency;
	onCancel: () => void;
	onApply: ( change: ( v: Variation ) => Variation ) => void;
} ) {
	const [ mode, setMode ] = useState< SaleMode >( 'percent' );
	const [ text, setText ] = useState( '' );
	const amount =
		mode === 'set'
			? Number( parseAmount( text, currency ) ?? NaN )
			: ( number( text ) ?? NaN );
	const valid =
		mode === 'remove' ||
		( text.trim() !== '' &&
			Number.isFinite( amount ) &&
			amount >= 0 &&
			( mode !== 'percent' || amount < 100 ) );
	const change = ( v: Variation ) => ( {
		...v,
		sale_price: salePrice( v, mode, amount, currency.decimals ),
	} );
	const conflicts = valid ? badSales( selected.map( change ) ).length : 0;

	return (
		<>
			<p className="sawc-popover__title">{ title }</p>
			<Segmented
				value={ mode }
				label={ __( 'How', 'simplified-admin-for-woocommerce' ) }
				onChange={ setMode }
				options={ [
					[
						'percent',
						__( '% off', 'simplified-admin-for-woocommerce' ),
					],
					[
						'set',
						__( 'Fixed price', 'simplified-admin-for-woocommerce' ),
					],
					[
						'remove',
						__( 'No sale', 'simplified-admin-for-woocommerce' ),
					],
				] }
			/>
			{ mode !== 'remove' && (
				<Field
					label={
						mode === 'percent'
							? __(
									'Discount in %',
									'simplified-admin-for-woocommerce'
								)
							: __(
									'Sale price',
									'simplified-admin-for-woocommerce'
								)
					}
				>
					<input
						className="sawc-input"
						inputMode="decimal"
						value={ text }
						placeholder={ mode === 'percent' ? '20' : '24,95' }
						aria-label={ __(
							'Sale amount',
							'simplified-admin-for-woocommerce'
						) }
						onChange={ ( e ) => setText( e.target.value ) }
					/>
				</Field>
			) }
			{ conflicts > 0 && (
				<p className="sawc-popover__help is-error">
					{ sprintf(
						/* translators: %d: number of variations. */
						_n(
							'The sale price of %d variation would not be lower than its price.',
							'The sale price of %d variations would not be lower than their price.',
							conflicts,
							'simplified-admin-for-woocommerce'
						),
						conflicts
					) }
				</p>
			) }
			<Footer
				onCancel={ onCancel }
				onApply={ () => onApply( change ) }
				label={ applyLabel( selected.length ) }
				disabled={ ! valid || conflicts > 0 }
			/>
		</>
	);
}

function Stock( {
	title,
	count,
	onCancel,
	onApply,
}: {
	title: string;
	count: number;
	onCancel: () => void;
	onApply: ( change: ( v: Variation ) => Variation ) => void;
} ) {
	const [ mode, setMode ] = useState< StockMode >( 'set' );
	const [ text, setText ] = useState( '' );
	const amount = /^-?\d+$/.test( text.trim() ) ? parseInt( text, 10 ) : NaN;
	const valid =
		mode === 'untrack' ||
		( Number.isFinite( amount ) && ( mode === 'add' || amount >= 0 ) );

	return (
		<>
			<p className="sawc-popover__title">{ title }</p>
			<Segmented
				value={ mode }
				label={ __( 'How', 'simplified-admin-for-woocommerce' ) }
				onChange={ setMode }
				options={ [
					[
						'set',
						__( 'Set to', 'simplified-admin-for-woocommerce' ),
					],
					[
						'add',
						__(
							'Add or remove',
							'simplified-admin-for-woocommerce'
						),
					],
					[
						'untrack',
						__( 'Don’t track', 'simplified-admin-for-woocommerce' ),
					],
				] }
			/>
			{ mode !== 'untrack' ? (
				<input
					className="sawc-input"
					inputMode="numeric"
					value={ text }
					placeholder={ mode === 'add' ? '+10 or -2' : '25' }
					aria-label={ __(
						'Stock amount',
						'simplified-admin-for-woocommerce'
					) }
					onChange={ ( e ) =>
						setText( e.target.value.replace( '+', '' ) )
					}
				/>
			) : (
				<p className="sawc-popover__help">
					{ __(
						'These variations stay in stock without counting.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }
			<Footer
				onCancel={ onCancel }
				onApply={ () =>
					onApply( ( v ) => ( {
						...v,
						stock: bulkStock( v.stock, mode, amount ),
					} ) )
				}
				label={ applyLabel( count ) }
				disabled={ ! valid }
			/>
		</>
	);
}

function BulkShipping( {
	title,
	count,
	shipping,
	onCancel,
	onApply,
}: {
	title: string;
	count: number;
	shipping: Shipping;
	onCancel: () => void;
	onApply: ( change: ( v: Variation ) => Variation ) => void;
} ) {
	const [ values, setValues ] = useState< ShippingValues >( {
		weight: '',
		length: '',
		width: '',
		height: '',
		shipping_class: -1,
	} );
	const nothing =
		! values.weight &&
		! values.length &&
		! values.width &&
		! values.height &&
		values.shipping_class === -1;

	return (
		<>
			<p className="sawc-popover__title">{ title }</p>
			<ShippingFields
				bulk
				value={ values }
				shipping={ shipping }
				onChange={ ( patch ) => setValues( { ...values, ...patch } ) }
			/>
			<p className="sawc-popover__help">
				{ __(
					'Empty fields stay as they are.',
					'simplified-admin-for-woocommerce'
				) }
			</p>
			<Footer
				onCancel={ onCancel }
				onApply={ () =>
					onApply( ( v ) => ( {
						...v,
						weight: values.weight || v.weight,
						length: values.length || v.length,
						width: values.width || v.width,
						height: values.height || v.height,
						shipping_class:
							values.shipping_class === -1
								? v.shipping_class
								: values.shipping_class,
					} ) )
				}
				label={ applyLabel( count ) }
				disabled={ nothing }
			/>
		</>
	);
}
