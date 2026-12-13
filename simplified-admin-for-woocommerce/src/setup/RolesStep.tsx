import { __, sprintf, _n } from '@wordpress/i18n';
import type { BootData } from './types';

type Props = {
	boot: BootData;
	roles: string[];
	admins: boolean;
	presetName: string;
	onRoles: ( roles: string[] ) => void;
	onAdmins: ( on: boolean ) => void;
	onBack: () => void;
	onNext: () => void;
};

/**
 * What a role is for, for the roles WordPress and WooCommerce add.
 * @param role
 */
function describe( role: string ): string {
	switch ( role ) {
		case 'shop_manager':
			return __(
				'Handles orders, products and customers',
				'simplified-admin-for-woocommerce'
			);
		case 'editor':
			return __(
				'Edits pages and blog posts',
				'simplified-admin-for-woocommerce'
			);
		case 'author':
			return __(
				'Writes and publishes their own posts',
				'simplified-admin-for-woocommerce'
			);
		case 'contributor':
			return __(
				"Writes posts but can't publish them",
				'simplified-admin-for-woocommerce'
			);
		default:
			return '';
	}
}

/**
 * Step 3: which roles get the preset.
 * @param root0
 * @param root0.boot
 * @param root0.roles
 * @param root0.admins
 * @param root0.presetName
 * @param root0.onRoles
 * @param root0.onAdmins
 * @param root0.onBack
 * @param root0.onNext
 */
export function RolesStep( {
	boot,
	roles,
	admins,
	presetName,
	onRoles,
	onAdmins,
	onBack,
	onNext,
}: Props ) {
	const users = ( count: number ) =>
		sprintf(
			/* translators: %d: number of users. */
			_n(
				'%d user',
				'%d users',
				count,
				'simplified-admin-for-woocommerce'
			),
			count
		);
	const none = ! roles.length && ! admins;

	return (
		<section className="sawc-setup__card is-medium">
			<p className="sawc-setup__kicker">
				{ sprintf(
					/* translators: 1: current step, 2: number of steps. */
					__(
						'Step %1$d of %2$d',
						'simplified-admin-for-woocommerce'
					),
					3,
					5
				) }
			</p>
			<h1 tabIndex={ -1 }>
				{ __(
					'Who gets the simplified admin?',
					'simplified-admin-for-woocommerce'
				) }
			</h1>
			<p className="sawc-setup__lead">
				{ sprintf(
					/* translators: %s: preset name, for example "Shop manager". */
					__(
						'These roles get the %s preset. You can fine-tune each role later.',
						'simplified-admin-for-woocommerce'
					),
					presetName
				) }
			</p>

			<fieldset className="sawc-setup__rows">
				<legend className="screen-reader-text">
					{ __( 'Roles', 'simplified-admin-for-woocommerce' ) }
				</legend>
				{ boot.roles.map( ( role ) => {
					const on = roles.includes( role.value );
					const help = describe( role.value );
					return (
						<label
							key={ role.value }
							className={ `sawc-setup__row ${ on ? 'is-on' : '' }` }
						>
							<input
								type="checkbox"
								checked={ on }
								onChange={ ( e ) =>
									onRoles(
										e.target.checked
											? [ ...roles, role.value ]
											: roles.filter(
													( r ) => r !== role.value
												)
									)
								}
							/>
							<span className="sawc-setup__row-text">
								<span className="sawc-setup__row-label">
									{ role.label }
								</span>
								{ help && (
									<span className="sawc-setup__row-help">
										{ help }
									</span>
								) }
							</span>
							<span
								className={ `sawc-setup__badge ${
									role.users ? 'is-ok' : 'is-muted'
								}` }
							>
								{ users( role.users ) }
							</span>
						</label>
					);
				} ) }

				<label
					className={ `sawc-setup__row ${ admins ? 'is-on' : '' }` }
				>
					<input
						type="checkbox"
						checked={ admins }
						onChange={ ( e ) => onAdmins( e.target.checked ) }
					/>
					<span className="sawc-setup__row-text">
						<span className="sawc-setup__row-label">
							{ __(
								'Other administrators',
								'simplified-admin-for-woocommerce'
							) }
						</span>
						<span className="sawc-setup__row-help">
							{ __(
								'Full access unless you tick this',
								'simplified-admin-for-woocommerce'
							) }
						</span>
					</span>
					<span
						className={ `sawc-setup__badge ${
							boot.admins ? 'is-ok' : 'is-muted'
						}` }
					>
						{ users( boot.admins ) }
					</span>
				</label>

				<div className="sawc-setup__row is-locked">
					<span className="sawc-setup__lockbox" aria-hidden="true" />
					<span className="sawc-setup__row-text">
						<span className="sawc-setup__row-label">
							{ __(
								'You (Administrator)',
								'simplified-admin-for-woocommerce'
							) }
						</span>
						<span className="sawc-setup__row-help">
							{ __(
								"You always keep full access, so you can't lock yourself out.",
								'simplified-admin-for-woocommerce'
							) }
						</span>
					</span>
					<span className="sawc-setup__badge is-muted">
						{ __( 'Always', 'simplified-admin-for-woocommerce' ) }
					</span>
				</div>
			</fieldset>

			<p className="sawc-setup__hint">
				{ __(
					'Changed your mind? Run this setup again any time from Settings › Simplified Admin › Menu.',
					'simplified-admin-for-woocommerce'
				) }
			</p>

			<div className="sawc-setup__actions">
				<button
					type="button"
					className="sawc-setup__btn is-text"
					onClick={ onBack }
				>
					{ __( 'Back', 'simplified-admin-for-woocommerce' ) }
				</button>
				{ none && (
					<p className="sawc-setup__note" id="sawc-roles-none">
						{ __(
							'Tick at least one role.',
							'simplified-admin-for-woocommerce'
						) }
					</p>
				) }
				<button
					type="button"
					className="sawc-setup__btn is-primary"
					disabled={ none }
					aria-describedby={ none ? 'sawc-roles-none' : undefined }
					onClick={ onNext }
				>
					{ __( 'Continue', 'simplified-admin-for-woocommerce' ) }
				</button>
			</div>
		</section>
	);
}
