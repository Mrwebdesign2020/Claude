import { useId } from 'react';

type Props = {
	label: string;
	help?: string;
	checked: boolean;
	disabled?: boolean;
	onChange: ( checked: boolean ) => void;
};

/**
 * On/off switch with its label, keyboard accessible (role="switch").
 */
export function Toggle( { label, help, checked, disabled, onChange }: Props ) {
	const id = useId();
	return (
		<div className={ `sawc-toggle ${ disabled ? 'is-disabled' : '' }` }>
			<div className="sawc-toggle__text">
				<label className="sawc-toggle__label" htmlFor={ id }>
					{ label }
				</label>
				{ help && (
					<p className="sawc-toggle__help" id={ `${ id }-help` }>
						{ help }
					</p>
				) }
			</div>
			<button
				id={ id }
				type="button"
				role="switch"
				aria-checked={ checked }
				aria-describedby={ help ? `${ id }-help` : undefined }
				disabled={ disabled }
				className={ `sawc-switch ${ checked ? 'is-on' : '' }` }
				onClick={ () => onChange( ! checked ) }
			>
				<span className="sawc-switch__thumb" />
			</button>
		</div>
	);
}
