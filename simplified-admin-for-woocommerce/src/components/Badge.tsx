import type { ReactNode } from 'react';

type Props = {
	tone?: 'neutral' | 'brand' | 'success' | 'warning' | 'error';
	children: ReactNode;
};

/**
 * Small status label. Status colours never follow the branding.
 */
export function Badge( { tone = 'neutral', children }: Props ) {
	return (
		<span className={ `sawc-badge sawc-badge--${ tone }` }>
			{ children }
		</span>
	);
}
