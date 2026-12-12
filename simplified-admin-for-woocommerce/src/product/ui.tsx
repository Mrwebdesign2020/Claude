import { useCallback, useState, type ReactNode } from 'react';
import { readChecked, readValue, writeChecked, writeValue } from './lib/form';

type CardProps = {
	title: string;
	action?: ReactNode;
	children: ReactNode;
	id?: string;
	className?: string;
};

/** A white card with a title and an optional link on the right. */
export function Card( { title, action, children, id, className }: CardProps ) {
	const headingId = `${ id ?? title.replace( /\W+/g, '-' ).toLowerCase() }-title`;
	return (
		<section
			className={ `sawc-pcard${ className ? ` ${ className }` : '' }` }
			id={ id }
			aria-labelledby={ headingId }
		>
			<header className="sawc-pcard__header">
				<h2 className="sawc-pcard__title" id={ headingId }>
					{ title }
				</h2>
				{ action }
			</header>
			{ children }
		</section>
	);
}

type FieldProps = {
	label: string;
	htmlFor?: string;
	help?: ReactNode;
	children: ReactNode;
	className?: string;
};

/** A label above its input, with an optional line of help below. */
export function Field( {
	label,
	htmlFor,
	help,
	children,
	className,
}: FieldProps ) {
	return (
		<div className={ `sawc-pfield${ className ? ` ${ className }` : '' }` }>
			<label className="sawc-pfield__label" htmlFor={ htmlFor }>
				{ label }
			</label>
			{ children }
			{ help && <p className="sawc-pfield__help">{ help }</p> }
		</div>
	);
}

type CheckProps = {
	label: ReactNode;
	checked: boolean;
	onChange: ( checked: boolean ) => void;
	disabled?: boolean;
};

export function Check( { label, checked, onChange, disabled }: CheckProps ) {
	return (
		<label className="sawc-pcheck">
			<input
				type="checkbox"
				checked={ checked }
				disabled={ disabled }
				onChange={ ( e ) => onChange( e.target.checked ) }
			/>
			<span>{ label }</span>
		</label>
	);
}

/** State that mirrors a text field, select or radio group of the product form. */
export function useFormValue(
	name: string
): [ string, ( value: string ) => void ] {
	const [ value, setValue ] = useState( () => readValue( name ) );
	const set = useCallback(
		( next: string ) => {
			setValue( next );
			writeValue( name, next );
		},
		[ name ]
	);
	return [ value, set ];
}

/** State that mirrors a checkbox of the product form. */
export function useFormChecked(
	name: string
): [ boolean, ( checked: boolean ) => void ] {
	const [ checked, setChecked ] = useState( () => readChecked( name ) );
	const set = useCallback(
		( next: boolean ) => {
			setChecked( next );
			writeChecked( name, next );
		},
		[ name ]
	);
	return [ checked, set ];
}

/** Watches the product type select (simple or variable). */
export function readProductType(): string {
	return readValue( 'product-type' ) || 'simple';
}
