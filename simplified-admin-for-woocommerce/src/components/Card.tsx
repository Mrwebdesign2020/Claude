import type { ReactNode } from 'react';

type Props = {
	title: string;
	description?: ReactNode;
	actions?: ReactNode;
	children: ReactNode;
};

/**
 * White card with a title row, as used on every settings screen.
 */
export function Card( { title, description, actions, children }: Props ) {
	return (
		<section className="sawc-card">
			<header className="sawc-card__header">
				<div>
					<h2 className="sawc-card__title">{ title }</h2>
					{ description && (
						<p className="sawc-card__description">
							{ description }
						</p>
					) }
				</div>
				{ actions && (
					<div className="sawc-card__actions">{ actions }</div>
				) }
			</header>
			<div className="sawc-card__body">{ children }</div>
		</section>
	);
}
