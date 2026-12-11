import type { ReactNode } from 'react';

type Props = {
	tone?: 'info' | 'success' | 'warning' | 'error';
	children: ReactNode;
};

/**
 * Inline message. Errors are announced to screen readers.
 */
export function Notice( { tone = 'info', children }: Props ) {
	return (
		<div
			className={ `sawc-notice sawc-notice--${ tone }` }
			role={ tone === 'error' ? 'alert' : 'status' }
		>
			{ children }
		</div>
	);
}
