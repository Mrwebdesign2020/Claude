import { __, sprintf } from '@wordpress/i18n';
import { Card, Field, Toggle } from '../components';
import type { MenuSettings } from './types';

type Props = {
	menu: MenuSettings;
	roles: { value: string; label: string }[];
	setupUrl: string;
	previews: { role: string; label: string; url: string }[];
	onChange: ( patch: Partial< MenuSettings > ) => void;
};

/**
 * Settings › Simplified Admin › Menu.
 */
export function MenuTab( {
	menu,
	roles,
	setupUrl,
	previews,
	onChange,
}: Props ) {
	const toggleRole = ( role: string, on: boolean ) =>
		onChange( {
			roles: on
				? [ ...menu.roles, role ]
				: menu.roles.filter( ( r ) => r !== role ),
		} );

	return (
		<>
			<Card
				title={ __( 'Setup', 'simplified-admin-for-woocommerce' ) }
				description={ __(
					'Pick a ready-made menu for your clients or for your own shop, and choose which roles get it.',
					'simplified-admin-for-woocommerce'
				) }
			>
				<a
					className="sawc-button sawc-button--secondary"
					href={ setupUrl }
				>
					{ __(
						'Run setup again',
						'simplified-admin-for-woocommerce'
					) }
				</a>
			</Card>
			<Card
				title={ __(
					'Simplified menu',
					'simplified-admin-for-woocommerce'
				) }
				description={ __(
					'Groups the admin menu into Store and Site, with WordPress names. Menu items from other plugins stay available under “Full WordPress menu” at the bottom of the menu.',
					'simplified-admin-for-woocommerce'
				) }
			>
				<Toggle
					label={ __(
						'Use the simplified menu',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'Users can switch to the full WordPress menu, unless setup turned that off for their role.',
						'simplified-admin-for-woocommerce'
					) }
					checked={ menu.enabled }
					onChange={ ( enabled ) => onChange( { enabled } ) }
				/>
				<Field
					label={ __(
						'Who gets the simplified menu',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'Other roles keep the standard WordPress menu.',
						'simplified-admin-for-woocommerce'
					) }
				>
					<fieldset
						className="sawc-checklist"
						disabled={ ! menu.enabled }
					>
						<legend className="screen-reader-text">
							{ __(
								'User roles',
								'simplified-admin-for-woocommerce'
							) }
						</legend>
						{ roles.map( ( role ) => (
							<label
								key={ role.value }
								className="sawc-checklist__item"
							>
								<input
									type="checkbox"
									checked={ menu.roles.includes(
										role.value
									) }
									onChange={ ( e ) =>
										toggleRole(
											role.value,
											e.target.checked
										)
									}
								/>
								{ role.label }
							</label>
						) ) }
					</fieldset>
				</Field>
			</Card>
			{ previews.length > 0 && (
				<Card
					title={ __(
						'Preview',
						'simplified-admin-for-woocommerce'
					) }
					description={ __(
						'See the menu a role gets, as last saved. Pages you open still use your own permissions.',
						'simplified-admin-for-woocommerce'
					) }
				>
					<ul className="sawc-preview-links">
						{ previews.map( ( preview ) => (
							<li key={ preview.role }>
								<a
									className="sawc-button sawc-button--secondary"
									href={ preview.url }
								>
									{ sprintf(
										/* translators: %s: role name, such as Shop manager. */
										__(
											'Preview the %s menu',
											'simplified-admin-for-woocommerce'
										),
										preview.label
									) }
								</a>
							</li>
						) ) }
					</ul>
				</Card>
			) }
		</>
	);
}
