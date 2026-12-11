import { useState, type KeyboardEvent } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import type { Attribute, GlobalAttribute, Value } from './types';
import { guessColor, hasValue, makeValue } from './lib/attributes';
import { Close } from './icons';
import { Popover } from './Popover';

type Props = {
	attribute: Attribute;
	global?: GlobalAttribute;
	onChange: ( values: Value[] ) => void;
	/** Number of variations per value, for the swatch popover. */
	countFor: ( key: string ) => number;
};

/** Value chips with a free-text input; Enter or comma adds a value. */
export function ValuesInput( {
	attribute,
	global,
	onChange,
	countFor,
}: Props ) {
	const [ text, setText ] = useState( '' );
	const [ editing, setEditing ] = useState< string | null >( null );
	const listId = `sawc-values-${ attribute.uid }`;
	const isColor = attribute.display === 'color';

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
				{ attribute.values.map( ( value ) => (
					<span
						key={ value.key }
						className={ `sawc-chip${ editing === value.key ? ' is-active' : '' }` }
					>
						{ isColor ? (
							<button
								type="button"
								className="sawc-chip__label"
								onClick={ () => setEditing( value.key ) }
								aria-label={ sprintf(
									/* translators: %s: value, for example "Sand". */
									__(
										'Swatch for %s',
										'simplified-admin-for-woocommerce'
									),
									value.label
								) }
							>
								<span
									className={ `sawc-dot${ value.color ? '' : ' is-empty' }` }
									style={ {
										background: value.color ?? undefined,
									} }
								/>
								{ value.label }
							</button>
						) : (
							<span className="sawc-chip__label">
								{ value.label }
							</span>
						) }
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
								/* translators: %s: value, for example "Sand". */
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

			{ editingValue && (
				<Popover
					label={ sprintf(
						/* translators: %s: value, for example "Sand". */
						__(
							'Swatch for “%s”',
							'simplified-admin-for-woocommerce'
						),
						editingValue.label
					) }
					align="end"
					onClose={ () => setEditing( null ) }
				>
					<SwatchEditor
						value={ editingValue }
						count={ countFor( editingValue.key ) }
						onChange={ ( color ) =>
							update( editingValue.key, { color } )
						}
						onDone={ () => setEditing( null ) }
					/>
				</Popover>
			) }
		</div>
	);
}

type SwatchProps = {
	value: Value;
	count: number;
	onChange: ( color: string | null ) => void;
	onDone: () => void;
};

function SwatchEditor( { value, count, onChange, onDone }: SwatchProps ) {
	const [ hex, setHex ] = useState( value.color ?? '' );
	const commit = ( input: string ) => {
		const normalized = input
			.trim()
			.toUpperCase()
			.replace( /^([0-9A-F]{6})$/, '#$1' );
		if ( /^#[0-9A-F]{6}$/.test( normalized ) ) {
			onChange( normalized );
		} else if ( normalized === '' ) {
			onChange( null );
		}
	};

	return (
		<div className="sawc-swatch-editor">
			<p className="sawc-popover__title">
				{ sprintf(
					/* translators: %s: value, for example "Sand". */
					__( 'Swatch for “%s”', 'simplified-admin-for-woocommerce' ),
					value.label
				) }
			</p>
			<div className="sawc-swatch-editor__row">
				<label
					className="sawc-swatch-editor__picker"
					style={ { background: value.color ?? '#FFFFFF' } }
				>
					<input
						type="color"
						value={ ( value.color ?? '#FFFFFF' ).toLowerCase() }
						onChange={ ( e ) => {
							setHex( e.target.value.toUpperCase() );
							onChange( e.target.value.toUpperCase() );
						} }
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
						commit( e.target.value );
					} }
				/>
			</div>
			<p className="sawc-popover__help">
				{ sprintf(
					/* translators: 1: number of variations, 2: value, for example "Sand". */
					__(
						'Shown on the product page for all %1$d %2$s variations.',
						'simplified-admin-for-woocommerce'
					),
					count,
					value.label
				) }
			</p>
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
