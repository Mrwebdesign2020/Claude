import type { ReactNode } from 'react';

type Props = {
	label: string;
	help?: ReactNode;
	htmlFor?: string;
	children: ReactNode;
};

/**
 * A settings row: label and help text on the left, the control on the right.
 */
export function Field( { label, help, htmlFor, children }: Props ) {
	return (
		<div className="sawc-field">
			<div className="sawc-field__text">
				{ htmlFor ? (
					<label className="sawc-field__label" htmlFor={ htmlFor }>
						{ label }
					</label>
				) : (
					<span className="sawc-field__label">{ label }</span>
				) }
				{ help && <p className="sawc-field__help">{ help }</p> }
			</div>
			<div className="sawc-field__control">{ children }</div>
		</div>
	);
}
