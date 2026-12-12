import { useState, type ReactNode } from 'react';
import { __ } from '@wordpress/i18n';
import type { Tone } from './types';

type CardProps = {
	title: string;
	action?: ReactNode;
	children: ReactNode;
	id: string;
};

/** A white card with a title and an optional action on the right. */
export function Card( { title, action, children, id }: CardProps ) {
	return (
		<section className="sawc-ocard" aria-labelledby={ `${ id }-title` }>
			<header className="sawc-ocard__header">
				<h2 className="sawc-ocard__title" id={ `${ id }-title` }>
					{ title }
				</h2>
				{ action }
			</header>
			{ children }
		</section>
	);
}

export function Pill( {
	tone,
	children,
}: {
	tone: Tone;
	children: ReactNode;
} ) {
	return (
		<span className={ `sawc-status sawc-status--${ tone }` }>
			{ children }
		</span>
	);
}

/** Server-formatted money (wc_price markup). */
export function Money( { html }: { html: string } ) {
	return (
		<span
			className="sawc-money"
			dangerouslySetInnerHTML={ { __html: html } }
		/>
	);
}

/** A link-styled button that copies text and says "Copied" for a moment. */
export function CopyButton( {
	text,
	label,
	className = 'sawc-olink',
}: {
	text: string;
	label: ReactNode;
	className?: string;
} ) {
	const [ copied, setCopied ] = useState( false );
	return (
		<button
			type="button"
			className={ className }
			onClick={ () => {
				window.navigator.clipboard?.writeText( text ).then( () => {
					setCopied( true );
					window.setTimeout( () => setCopied( false ), 2000 );
				} );
			} }
		>
			{ copied
				? __( 'Copied', 'simplified-admin-for-woocommerce' )
				: label }
		</button>
	);
}
