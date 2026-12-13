import { useId, useMemo, useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { Close } from '../variations/icons';

export type TermOption = { value: string; label: string };

type Props = {
	label: string;
	options: TermOption[];
	selected: string[];
	onChange: ( values: string[] ) => void;
	/** Adds a term that does not exist yet; resolves with its option. */
	onCreate?: ( name: string ) => Promise< TermOption | null >;
	/** Options that are not loaded yet are searched here. */
	onSearch?: ( text: string ) => void;
	placeholder?: string;
};

/** Chips for the chosen terms, and an input that suggests or adds terms. */
export function TermPicker( {
	label,
	options,
	selected,
	onChange,
	onCreate,
	onSearch,
	placeholder,
}: Props ) {
	const id = useId();
	const [ text, setText ] = useState( '' );
	const [ open, setOpen ] = useState( false );
	const [ active, setActive ] = useState( 0 );
	const [ busy, setBusy ] = useState( false );

	const byValue = useMemo(
		() => new Map( options.map( ( o ) => [ o.value, o ] ) ),
		[ options ]
	);
	const query = text.trim().toLowerCase();
	const matches = options
		.filter(
			( o ) =>
				! selected.includes( o.value ) &&
				( ! query || o.label.toLowerCase().includes( query ) )
		)
		.slice( 0, 8 );
	const exact = options.some(
		( o ) =>
			o.label.toLowerCase() === query ||
			o.label.toLowerCase().endsWith( `› ${ query }` )
	);

	const add = ( value: string ) => {
		onChange( [ ...selected, value ] );
		setText( '' );
		setActive( 0 );
	};
	const create = async () => {
		if ( ! onCreate || ! query || busy ) {
			return;
		}
		setBusy( true );
		const option = await onCreate( text.trim() );
		setBusy( false );
		if ( option ) {
			add( option.value );
		}
	};

	return (
		<div className="sawc-terms">
			<div
				className="sawc-terms__box"
				onClick={ ( e ) =>
					(
						e.currentTarget.querySelector(
							'input'
						) as HTMLInputElement | null
					 )?.focus()
				}
				role="presentation"
			>
				{ selected.map( ( value ) => (
					<span key={ value } className="sawc-chip sawc-chip--term">
						{ byValue.get( value )?.label ?? value }
						<button
							type="button"
							aria-label={ sprintf(
								/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
								__(
									'Remove %s',
									'simplified-admin-for-woocommerce'
								),
								byValue.get( value )?.label ?? value
							) }
							onClick={ () =>
								onChange(
									selected.filter( ( v ) => v !== value )
								)
							}
						>
							<Close size={ 10 } />
						</button>
					</span>
				) ) }
				<input
					id={ id }
					className="sawc-terms__input"
					value={ text }
					aria-label={ label }
					placeholder={ selected.length ? '' : placeholder }
					role="combobox"
					aria-expanded={
						open &&
						( matches.length > 0 ||
							( !! onCreate && !! query && ! exact ) )
					}
					aria-controls={ `${ id }-list` }
					aria-autocomplete="list"
					onFocus={ () => setOpen( true ) }
					onBlur={ () =>
						window.setTimeout( () => setOpen( false ), 150 )
					}
					onChange={ ( e ) => {
						setText( e.target.value );
						setActive( 0 );
						setOpen( true );
						onSearch?.( e.target.value );
					} }
					onKeyDown={ ( e ) => {
						if ( e.key === 'ArrowDown' ) {
							e.preventDefault();
							setActive( ( a ) =>
								Math.min(
									a + 1,
									Math.max( matches.length - 1, 0 )
								)
							);
						} else if ( e.key === 'ArrowUp' ) {
							e.preventDefault();
							setActive( ( a ) => Math.max( a - 1, 0 ) );
						} else if ( e.key === 'Enter' || e.key === ',' ) {
							if ( ! query ) {
								return;
							}
							e.preventDefault();
							if (
								matches[ active ] &&
								( e.key === 'Enter' || exact )
							) {
								add( matches[ active ].value );
							} else {
								create();
							}
						} else if (
							e.key === 'Backspace' &&
							text === '' &&
							selected.length
						) {
							onChange( selected.slice( 0, -1 ) );
						}
					} }
				/>
			</div>
			{ open &&
				( matches.length > 0 || ( onCreate && query && ! exact ) ) && (
					<ul
						className="sawc-terms__list"
						id={ `${ id }-list` }
						role="listbox"
					>
						{ matches.map( ( option, index ) => (
							<li
								key={ option.value }
								role="option"
								aria-selected={ index === active }
								className={
									index === active ? 'is-active' : ''
								}
								onMouseDown={ ( e ) => {
									e.preventDefault();
									add( option.value );
								} }
							>
								{ option.label }
							</li>
						) ) }
						{ onCreate && query && ! exact && (
							<li
								role="option"
								aria-selected={ false }
								className="sawc-terms__create"
								onMouseDown={ ( e ) => {
									e.preventDefault();
									create();
								} }
							>
								{ busy
									? __(
											'Adding…',
											'simplified-admin-for-woocommerce'
										)
									: sprintf(
											/* translators: %s: new term name. */
											__(
												'Add “%s”',
												'simplified-admin-for-woocommerce'
											),
											text.trim()
										) }
							</li>
						) }
					</ul>
				) }
		</div>
	);
}
