import { useEffect, useState } from 'react';
import type { Currency } from './types';
import { formatAmount, parseAmount } from './lib/money';

type MoneyProps = {
	value: string;
	currency: Currency;
	label: string;
	placeholder?: string;
	onChange: ( value: string ) => void;
};

/** Price input in the store's format ("29,95"); reports WooCommerce's format ("29.95"). */
export function MoneyInput( {
	value,
	currency,
	label,
	placeholder,
	onChange,
}: MoneyProps ) {
	const [ text, setText ] = useState( formatAmount( value, currency ) );
	const [ focused, setFocused ] = useState( false );
	const invalid = parseAmount( text, currency ) === null;

	useEffect( () => {
		if ( ! focused ) {
			setText( formatAmount( value, currency ) );
		}
	}, [ value, currency, focused ] );

	const before = currency.position.startsWith( 'left' );
	return (
		<span className={ `sawc-money${ invalid ? ' is-invalid' : '' }` }>
			{ before && (
				<span className="sawc-money__symbol">{ currency.symbol }</span>
			) }
			<input
				className="sawc-cell-input"
				inputMode="decimal"
				value={ text }
				placeholder={ placeholder }
				aria-label={ label }
				aria-invalid={ invalid || undefined }
				onFocus={ () => setFocused( true ) }
				onChange={ ( e ) => {
					setText( e.target.value );
					const parsed = parseAmount( e.target.value, currency );
					if ( parsed !== null ) {
						onChange( parsed );
					}
				} }
				onBlur={ () => {
					setFocused( false );
					setText( formatAmount( value, currency ) );
				} }
			/>
			{ ! before && (
				<span className="sawc-money__symbol">{ currency.symbol }</span>
			) }
		</span>
	);
}

type StockProps = {
	value: number | null;
	label: string;
	onChange: ( value: number | null ) => void;
};

/** Whole-number stock; empty means stock is not tracked. */
export function StockInput( { value, label, onChange }: StockProps ) {
	const [ text, setText ] = useState( value === null ? '' : String( value ) );
	useEffect(
		() => setText( value === null ? '' : String( value ) ),
		[ value ]
	);
	const invalid = text.trim() !== '' && ! /^-?\d+$/.test( text.trim() );

	return (
		<input
			className={ `sawc-cell-input sawc-cell-input--stock${ invalid ? ' is-invalid' : '' }` }
			inputMode="numeric"
			value={ text }
			placeholder="—"
			aria-label={ label }
			aria-invalid={ invalid || undefined }
			onChange={ ( e ) => {
				setText( e.target.value );
				const t = e.target.value.trim();
				if ( t === '' ) {
					onChange( null );
				} else if ( /^-?\d+$/.test( t ) ) {
					onChange( parseInt( t, 10 ) );
				}
			} }
		/>
	);
}

type DecimalProps = {
	value: string;
	label: string;
	placeholder?: string;
	suffix?: string;
	onChange: ( value: string ) => void;
};

/** A weight or size: accepts "0,25" and "0.25", reports "0.25"; empty is allowed. */
export function DecimalInput( {
	value,
	label,
	placeholder,
	suffix,
	onChange,
}: DecimalProps ) {
	const [ text, setText ] = useState( value );
	useEffect( () => {
		setText( ( current ) =>
			current.replace( ',', '.' ) === value ? current : value
		);
	}, [ value ] );
	const normalized = text.trim().replace( ',', '.' );
	const invalid = normalized !== '' && ! /^\d+(\.\d+)?$/.test( normalized );

	return (
		<span className={ `sawc-unit-input${ invalid ? ' is-invalid' : '' }` }>
			<input
				className="sawc-input"
				inputMode="decimal"
				value={ text }
				placeholder={ placeholder }
				aria-label={ label }
				aria-invalid={ invalid || undefined }
				onChange={ ( e ) => {
					setText( e.target.value );
					const next = e.target.value.trim().replace( ',', '.' );
					if ( next === '' || /^\d+(\.\d+)?$/.test( next ) ) {
						onChange( next );
					}
				} }
			/>
			{ suffix && (
				<span className="sawc-unit-input__suffix">{ suffix }</span>
			) }
		</span>
	);
}
