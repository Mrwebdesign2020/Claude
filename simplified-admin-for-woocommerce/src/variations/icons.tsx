import type { ReactElement } from 'react';

/** Small inline icons (24px grid, currentColor). */
type Props = { size?: number };

const svg = ( path: ReactElement, size = 16 ) => (
	<svg
		width={ size }
		height={ size }
		viewBox="0 0 24 24"
		fill="none"
		stroke="currentColor"
		strokeWidth={ 2 }
		strokeLinecap="round"
		strokeLinejoin="round"
		aria-hidden="true"
		focusable="false"
	>
		{ path }
	</svg>
);

export const Close = ( { size = 12 }: Props ) =>
	svg( <path d="M6 6l12 12M18 6L6 18" />, size );
export const Plus = ( { size = 16 }: Props ) =>
	svg( <path d="M12 5v14M5 12h14" />, size );
export const Trash = ( { size = 18 }: Props ) =>
	svg(
		<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" />,
		size
	);
export const Chevron = ( { size = 16 }: Props ) =>
	svg( <path d="M6 9l6 6 6-6" />, size );
export const Info = ( { size = 16 }: Props ) =>
	svg(
		<>
			<circle cx="12" cy="12" r="9" />
			<path d="M12 11v5M12 8h.01" />
		</>,
		size
	);
export const Search = ( { size = 16 }: Props ) =>
	svg(
		<>
			<circle cx="11" cy="11" r="7" />
			<path d="M20 20l-3.5-3.5" />
		</>,
		size
	);
export const Image = ( { size = 16 }: Props ) =>
	svg(
		<>
			<rect x="3" y="4" width="18" height="16" rx="2" />
			<circle cx="9" cy="10" r="2" />
			<path d="M21 16l-5-5-9 9" />
		</>,
		size
	);
export const Grip = ( { size = 16 }: Props ) =>
	svg(
		<path d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01" />,
		size
	);
export const More = ( { size = 18 }: Props ) =>
	svg( <path d="M5 12h.01M12 12h.01M19 12h.01" />, size );
export const Upload = ( { size = 16 }: Props ) =>
	svg( <path d="M12 16V4M7 9l5-5 5 5M4 20h16" />, size );
export const Download = ( { size = 16 }: Props ) =>
	svg( <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />, size );
