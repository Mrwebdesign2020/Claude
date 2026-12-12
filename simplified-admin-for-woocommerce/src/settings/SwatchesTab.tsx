import { __, sprintf } from '@wordpress/i18n';
import { Card, Field, Notice, Toggle } from '../components';
import type { SwatchSettings } from './types';

type Props = {
	swatches: SwatchSettings;
	otherPlugin: string;
	onChange: ( patch: Partial< SwatchSettings > ) => void;
};

/**
 * Settings › Simplified Admin › Swatches: the product page swatches.
 * Which options show as colours, buttons or a dropdown is set per product,
 * in the variations editor.
 */
export function SwatchesTab( { swatches, otherPlugin, onChange }: Props ) {
	return (
		<Card
			title={ __(
				'Swatches on the product page',
				'simplified-admin-for-woocommerce'
			) }
			description={ __(
				'Shows colour dots and buttons instead of dropdowns, in classic and block themes. Choose per option how it shows in the variations editor of a product.',
				'simplified-admin-for-woocommerce'
			) }
		>
			{ otherPlugin && (
				<Notice tone="warning">
					{ sprintf(
						/* translators: %s: name of another plugin. */
						__(
							'%s also shows swatches, so your product pages use its swatches and these settings are paused. Deactivate it in Plugins to use the swatches from Simplified Admin.',
							'simplified-admin-for-woocommerce'
						),
						otherPlugin
					) }
				</Notice>
			) }
			<Toggle
				label={ __(
					'Show swatches',
					'simplified-admin-for-woocommerce'
				) }
				help={ __(
					'When off, every option shows as a dropdown, as in WooCommerce.',
					'simplified-admin-for-woocommerce'
				) }
				checked={ swatches.enabled }
				onChange={ ( enabled ) => onChange( { enabled } ) }
			/>
			<Field
				label={ __(
					'Long lists become a dropdown',
					'simplified-admin-for-woocommerce'
				) }
				help={ __(
					'Options with more values than this show as a dropdown.',
					'simplified-admin-for-woocommerce'
				) }
				htmlFor="sawc-dropdown-after"
			>
				<input
					id="sawc-dropdown-after"
					type="number"
					className="sawc-number"
					min={ 2 }
					max={ 100 }
					value={ swatches.dropdown_after }
					disabled={ ! swatches.enabled }
					onChange={ ( e ) =>
						onChange( {
							dropdown_after: Math.min(
								100,
								Math.max( 2, Number( e.target.value ) || 2 )
							),
						} )
					}
				/>
			</Field>
			<Toggle
				label={ __(
					'Add to cart bar on phones',
					'simplified-admin-for-woocommerce'
				) }
				help={ __(
					'Keeps the choice, the price and the button at the bottom of the screen once the form scrolls away.',
					'simplified-admin-for-woocommerce'
				) }
				checked={ swatches.mobile_bar }
				disabled={ ! swatches.enabled }
				onChange={ ( on ) => onChange( { mobile_bar: on } ) }
			/>
		</Card>
	);
}
