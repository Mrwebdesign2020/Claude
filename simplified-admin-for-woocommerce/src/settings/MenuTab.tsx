import { __ } from '@wordpress/i18n';
import { Card, Field, Toggle } from '../components';
import type { MenuSettings } from './types';

type Props = {
	menu: MenuSettings;
	roles: { value: string; label: string }[];
	onChange: ( patch: Partial< MenuSettings > ) => void;
};

/**
 * Settings › Simplified Admin › Menu.
 */
export function MenuTab( { menu, roles, onChange }: Props ) {
	const toggleRole = ( role: string, on: boolean ) =>
		onChange( {
			roles: on
				? [ ...menu.roles, role ]
				: menu.roles.filter( ( r ) => r !== role ),
		} );

	return (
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
					'Each user can still switch to the full WordPress menu at any time.',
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
								checked={ menu.roles.includes( role.value ) }
								onChange={ ( e ) =>
									toggleRole( role.value, e.target.checked )
								}
							/>
							{ role.label }
						</label>
					) ) }
				</fieldset>
			</Field>
		</Card>
	);
}
