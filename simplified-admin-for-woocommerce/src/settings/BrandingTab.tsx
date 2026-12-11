import { __ } from '@wordpress/i18n';
import {
	Card,
	ColorField,
	MediaField,
	RadioCards,
	Toggle,
} from '../components';
import { PRESETS, accessible, contrast, type Tokens } from '../lib/palette';
import type { Branding, MediaSet } from './types';

type Props = {
	branding: Branding;
	media: MediaSet;
	palette: Tokens;
	wcActive: boolean;
	onBranding: ( patch: Partial< Branding > ) => void;
	onMedia: ( patch: Partial< MediaSet > ) => void;
};

const TEXT_PRIMARY = '#1D2327';
const WHITE = '#FFFFFF';

/**
 * Settings › Simplified Admin › Branding (Figma screen 27).
 */
export function BrandingTab( {
	branding,
	media,
	palette,
	wcActive,
	onBranding,
	onMedia,
}: Props ) {
	const presetLabels: Record< Branding[ 'preset' ], string > = {
		brand: __( 'Your brand', 'simplified-admin-for-woocommerce' ),
		wordpress: __(
			'WordPress default',
			'simplified-admin-for-woocommerce'
		),
		modern: __( 'Modern', 'simplified-admin-for-woocommerce' ),
		midnight: __( 'Midnight', 'simplified-admin-for-woocommerce' ),
		ocean: __( 'Ocean', 'simplified-admin-for-woocommerce' ),
		coffee: __( 'Coffee', 'simplified-admin-for-woocommerce' ),
	};

	// Links use the primary colour on white, so that is the contrast that matters most.
	const primaryOnWhite = contrast( palette.brand, WHITE );

	return (
		<>
			<Card
				title={ __( 'Logo', 'simplified-admin-for-woocommerce' ) }
				description={ __(
					'Uses your WordPress Site Logo and Site Icon, so the theme, the login page and the admin always match.',
					'simplified-admin-for-woocommerce'
				) }
			>
				<MediaField
					label={ __(
						'Logo for the admin menu',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'Shown at the top of the menu. Use a light version on a dark menu. SVG or PNG, at least 320 px wide.',
						'simplified-admin-for-woocommerce'
					) }
					value={ media.menuLogo }
					dark
					onChange={ ( menuLogo ) => onMedia( { menuLogo } ) }
				/>
				<MediaField
					label={ __(
						'Logo for light backgrounds',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'Used on the login page and in WooCommerce emails. Same setting as the Site Logo of your theme.',
						'simplified-admin-for-woocommerce'
					) }
					value={ media.siteLogo }
					onChange={ ( siteLogo ) => onMedia( { siteLogo } ) }
				/>
				<MediaField
					label={ __(
						'Site icon',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'Browser tab, bookmarks and the WordPress app. Square, at least 512 × 512 px. Same setting as Settings › General › Site Icon.',
						'simplified-admin-for-woocommerce'
					) }
					value={ media.siteIcon }
					square
					changeLabel={ __(
						'Change',
						'simplified-admin-for-woocommerce'
					) }
					onChange={ ( siteIcon ) => onMedia( { siteIcon } ) }
				/>
			</Card>

			<Card
				title={ __(
					'Brand colours',
					'simplified-admin-for-woocommerce'
				) }
				description={ __(
					'Changes buttons, links, the active menu item and the menu background for the whole admin.',
					'simplified-admin-for-woocommerce'
				) }
			>
				<div
					className="sawc-presets"
					role="group"
					aria-label={ __(
						'Start from',
						'simplified-admin-for-woocommerce'
					) }
				>
					<span className="sawc-presets__label">
						{ __(
							'Start from',
							'simplified-admin-for-woocommerce'
						) }
					</span>
					{ ( Object.keys( PRESETS ) as Branding[ 'preset' ][] ).map(
						( key ) => {
							const colors = PRESETS[ key ] ?? {
								primary: branding.primary,
								sidebar: branding.sidebar,
							};
							return (
								<button
									key={ key }
									type="button"
									className={ `sawc-preset ${ branding.preset === key ? 'is-selected' : '' }` }
									aria-pressed={ branding.preset === key }
									onClick={ () =>
										onBranding( {
											preset: key,
											...( PRESETS[ key ] ?? {} ),
										} )
									}
								>
									<span
										className="sawc-preset__chips"
										aria-hidden="true"
									>
										<span
											style={ {
												background: colors.sidebar,
											} }
										/>
										<span
											style={ {
												background: colors.primary,
											} }
										/>
									</span>
									{ presetLabels[ key ] }
								</button>
							);
						}
					) }
				</div>
				<p className="sawc-help">
					{ __(
						'WordPress default, Modern, Midnight, Ocean and Coffee are the built-in WordPress admin colour schemes.',
						'simplified-admin-for-woocommerce'
					) }
				</p>

				<ColorField
					label={ __(
						'Primary colour',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'Buttons, links, toggles, the active menu item and focus outlines.',
						'simplified-admin-for-woocommerce'
					) }
					value={ branding.primary }
					ratio={ primaryOnWhite }
					suggestion={ accessible( branding.primary ) }
					onChange={ ( primary ) =>
						onBranding( { primary, preset: 'brand' } )
					}
				/>
				<ColorField
					label={ __(
						'Menu background',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'The admin menu on the left.',
						'simplified-admin-for-woocommerce'
					) }
					value={ branding.sidebar }
					ratio={ contrast(
						palette.sidebar,
						palette[ 'sidebar-text' ]
					) }
					suggestion={ accessible( branding.sidebar ) }
					onChange={ ( sidebar ) =>
						onBranding( { sidebar, preset: 'brand' } )
					}
				/>
				<ColorField
					label={ __(
						'Menu text',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'Picked automatically for readability on the menu background.',
						'simplified-admin-for-woocommerce'
					) }
					value={ palette[ 'sidebar-text' ] }
					ratio={ contrast(
						palette.sidebar,
						palette[ 'sidebar-text' ]
					) }
					automatic
				/>
				<ColorField
					label={ __(
						'Light tint',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'Selected rows, highlights and info badges. Made from the primary colour.',
						'simplified-admin-for-woocommerce'
					) }
					value={ palette[ 'brand-50' ] }
					ratio={ contrast( palette[ 'brand-50' ], TEXT_PRIMARY ) }
					automatic
				/>
				<p className="sawc-help">
					{ __(
						'Green, orange and red status colours don’t change, so “Paid”, “On hold” and “Out of stock” always look the same. If a colour is too light to read, you’ll get a warning and a darker suggestion.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			</Card>

			<Card
				title={ __(
					'Where to use your branding',
					'simplified-admin-for-woocommerce'
				) }
			>
				<RadioCards
					name="sawc-scope"
					legend={ __(
						'Who sees the brand colours',
						'simplified-admin-for-woocommerce'
					) }
					value={ branding.scope }
					onChange={ ( scope ) => onBranding( { scope } ) }
					options={ [
						{
							value: 'everyone',
							label: __(
								'Everyone on this site',
								'simplified-admin-for-woocommerce'
							),
							help: __(
								'All users see your brand colours. Admin Color Scheme is hidden in their profile.',
								'simplified-admin-for-woocommerce'
							),
						},
						{
							value: 'choice',
							label: __(
								'Let each user choose',
								'simplified-admin-for-woocommerce'
							),
							help: __(
								'Your brand becomes an extra option under Users › Profile › Admin Color Scheme.',
								'simplified-admin-for-woocommerce'
							),
						},
					] }
				/>
				<Toggle
					label={ __(
						'Login page',
						'simplified-admin-for-woocommerce'
					) }
					help={ __(
						'Your logo and primary colour on the WordPress login screen.',
						'simplified-admin-for-woocommerce'
					) }
					checked={ branding.login }
					onChange={ ( login ) => onBranding( { login } ) }
				/>
				<Toggle
					label={ __(
						'WooCommerce emails',
						'simplified-admin-for-woocommerce'
					) }
					help={
						wcActive
							? __(
									'Sets the email header image and base colour (WooCommerce › Settings › Emails).',
									'simplified-admin-for-woocommerce'
								)
							: __(
									'Available when WooCommerce is active.',
									'simplified-admin-for-woocommerce'
								)
					}
					checked={ branding.emails && wcActive }
					disabled={ ! wcActive }
					onChange={ ( emails ) => onBranding( { emails } ) }
				/>
			</Card>
		</>
	);
}
