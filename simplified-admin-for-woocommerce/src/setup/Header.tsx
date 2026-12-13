import { __, sprintf } from '@wordpress/i18n';
import type { Screen } from './App';
import type { Audience } from './types';

/**
 * The Simplified Admin mark from the logo kit.
 * @param root0
 * @param root0.size
 */
export function Mark( { size = 32 }: { size?: number } ) {
	return (
		<svg
			className="sawc-setup__mark"
			xmlns="http://www.w3.org/2000/svg"
			viewBox="24 24 208 208"
			width={ size }
			height={ size }
			aria-hidden="true"
			focusable="false"
		>
			<path
				fill="currentColor"
				fillRule="evenodd"
				d="M68 24H188A44 44 0 0 1 232 68V188A44 44 0 0 1 188 232H68A44 44 0 0 1 24 188V68A44 44 0 0 1 68 24ZM232 66.67H86.67A20 20 0 0 0 86.67 106.67H232ZM24 149.33H169.33A20 20 0 0 1 169.33 189.33H24Z"
			/>
		</svg>
	);
}

const STEPS: Screen[] = [ 'who', 'preset', 'roles', 'branding', 'done' ];

type Props = {
	screen: Screen;
	audience: Audience;
	/** Empty hides the button. */
	leaveLabel: string;
	onLeave: () => void;
	busy: boolean;
};

/**
 * Logo, stepper (client path only) and Skip setup.
 * @param root0
 * @param root0.screen
 * @param root0.audience
 * @param root0.leaveLabel
 * @param root0.onLeave
 * @param root0.busy
 */
export function Header( {
	screen,
	audience,
	leaveLabel,
	onLeave,
	busy,
}: Props ) {
	const labels: Record< string, string > = {
		who: __( "Who it's for", 'simplified-admin-for-woocommerce' ),
		preset: __( 'Preset', 'simplified-admin-for-woocommerce' ),
		roles: __( 'Roles', 'simplified-admin-for-woocommerce' ),
		branding: __( 'Branding', 'simplified-admin-for-woocommerce' ),
		done: __( 'Done', 'simplified-admin-for-woocommerce' ),
	};
	const current = STEPS.indexOf( screen );
	const showSteps =
		current >= 0 && ( audience === 'client' || screen === 'who' );

	return (
		<header className="sawc-setup__header">
			<div className="sawc-setup__brand">
				<Mark size={ 34 } />
				<span className="sawc-setup__brand-text">
					<span className="sawc-setup__brand-name">
						Simplified Admin
					</span>
					<span className="sawc-setup__brand-sub">
						{ __(
							'for WooCommerce',
							'simplified-admin-for-woocommerce'
						) }
					</span>
				</span>
			</div>

			{ showSteps && (
				<>
					<ol
						className="sawc-setup__steps"
						aria-label={ __(
							'Setup steps',
							'simplified-admin-for-woocommerce'
						) }
					>
						{ STEPS.map( ( step, i ) => {
							let state = 'is-todo';
							if ( i < current ) {
								state = 'is-done';
							} else if ( i === current ) {
								state = 'is-current';
							}
							return (
								<li
									key={ step }
									className={ `sawc-setup__step ${ state }` }
									aria-current={
										i === current ? 'step' : undefined
									}
								>
									<span
										className="sawc-setup__step-dot"
										aria-hidden="true"
									>
										{ i < current ? '' : i + 1 }
									</span>
									<span className="sawc-setup__step-label">
										{ labels[ step ] }
									</span>
									{ i < current && (
										<span className="screen-reader-text">
											{ __(
												'(done)',
												'simplified-admin-for-woocommerce'
											) }
										</span>
									) }
								</li>
							);
						} ) }
					</ol>
					<p className="sawc-setup__steps-compact">
						{ sprintf(
							/* translators: 1: current step, 2: number of steps, 3: step name. */
							__(
								'Step %1$d of %2$d · %3$s',
								'simplified-admin-for-woocommerce'
							),
							current + 1,
							STEPS.length,
							labels[ screen ]
						) }
					</p>
				</>
			) }

			{ leaveLabel ? (
				<button
					type="button"
					className="sawc-setup__btn is-text sawc-setup__leave"
					disabled={ busy }
					onClick={ onLeave }
				>
					{ leaveLabel }
				</button>
			) : (
				<span className="sawc-setup__leave" />
			) }
		</header>
	);
}
