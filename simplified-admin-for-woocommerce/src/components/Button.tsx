import type { ButtonHTMLAttributes } from 'react';

type Props = ButtonHTMLAttributes< HTMLButtonElement > & {
	variant?: 'primary' | 'secondary' | 'tertiary';
	busy?: boolean;
};

/**
 * Button in the three Figma styles: Primary, Secondary, Tertiary.
 */
export function Button( {
	variant = 'secondary',
	busy = false,
	className = '',
	type = 'button',
	children,
	...rest
}: Props ) {
	return (
		<button
			type={ type }
			className={ `sawc-button sawc-button--${ variant } ${
				busy ? 'is-busy' : ''
			} ${ className }`.trim() }
			aria-busy={ busy || undefined }
			{ ...rest }
		>
			{ children }
		</button>
	);
}
