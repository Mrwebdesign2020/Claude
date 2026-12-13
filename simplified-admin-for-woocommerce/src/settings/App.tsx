import { useEffect, useMemo, useState } from 'react';
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';
import { Button, Notice } from '../components';
import { DEFAULT_PRIMARY, DEFAULT_SIDEBAR, tokens } from '../lib/palette';
import { BrandingTab } from './BrandingTab';
import { MenuTab } from './MenuTab';
import { Preview } from './Preview';
import { SwatchesTab } from './SwatchesTab';
import { UsageTab } from './UsageTab';
import type {
	BootData,
	Branding,
	MediaSet,
	MenuSettings,
	SwatchSettings,
} from './types';

type Tab = 'branding' | 'menu' | 'swatches' | 'usage';

const TABS: Tab[] = [ 'branding', 'menu', 'swatches', 'usage' ];

type State = {
	branding: Branding;
	menu: MenuSettings;
	swatches: SwatchSettings;
	media: MediaSet;
	usage: '' | 'yes' | 'no';
};

export function App( { initial }: { initial: BootData } ) {
	const saved = useMemo< State >(
		() => ( {
			branding: initial.branding,
			menu: initial.menu,
			swatches: initial.swatches,
			media: initial.media,
			usage: initial.usage?.choice ?? '',
		} ),
		[ initial ]
	);
	const [ state, setState ] = useState< State >( saved );
	const [ tab, setTab ] = useState< Tab >( () => {
		const hash = window.location.hash.slice( 1 ) as Tab;
		if ( hash === 'usage' && ! initial.usage ) {
			return 'branding';
		}
		return TABS.includes( hash ) ? hash : 'branding';
	} );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState< string | null >( null );

	const dirty = JSON.stringify( state ) !== JSON.stringify( saved );
	const palette = tokens( state.branding.primary, state.branding.sidebar );

	// Warn before leaving with unsaved changes.
	useEffect( () => {
		const warn = ( e: BeforeUnloadEvent ) => {
			if ( dirty && ! saving ) {
				e.preventDefault();
			}
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ dirty, saving ] );

	// Any branding change turns branding on; "Reset to WordPress default" turns it off.
	const setBranding = ( patch: Partial< Branding > ) =>
		setState( ( s ) => ( {
			...s,
			branding: { ...s.branding, enabled: true, ...patch },
		} ) );
	const setMenu = ( patch: Partial< MenuSettings > ) =>
		setState( ( s ) => ( { ...s, menu: { ...s.menu, ...patch } } ) );
	const setSwatches = ( patch: Partial< SwatchSettings > ) =>
		setState( ( s ) => ( {
			...s,
			swatches: { ...s.swatches, ...patch },
		} ) );
	const setMedia = ( patch: Partial< MediaSet > ) =>
		setState( ( s ) => ( {
			...s,
			branding: { ...s.branding, enabled: true },
			media: { ...s.media, ...patch },
		} ) );

	const save = async ( next: State ) => {
		setSaving( true );
		setError( null );
		try {
			await apiFetch( {
				path: '/wp/v2/settings',
				method: 'POST',
				data: {
					sawc_branding: {
						...next.branding,
						menu_logo: next.media.menuLogo?.id ?? 0,
					},
					sawc_menu: next.menu,
					sawc_swatches: next.swatches,
					...( initial.usage && next.usage !== saved.usage
						? { sawc_usage: next.usage }
						: {} ),
					site_logo: next.media.siteLogo?.id ?? 0,
					site_icon: next.media.siteIcon?.id ?? 0,
				},
			} );
			// Reload so the menu, colours and logo apply to the whole admin.
			window.location.reload();
		} catch ( e: any ) {
			setSaving( false );
			setError(
				e?.message ??
					__(
						'The settings could not be saved. Please try again.',
						'simplified-admin-for-woocommerce'
					)
			);
		}
	};

	const reset = () => {
		const next: State = {
			...state,
			branding: {
				...state.branding,
				enabled: false,
				preset: 'wordpress',
				primary: DEFAULT_PRIMARY,
				sidebar: DEFAULT_SIDEBAR,
				menu_logo: 0,
			},
			media: { ...state.media, menuLogo: null },
		};
		setState( next );
	};

	return (
		<div className="sawc-settings">
			<header className="sawc-settings__header">
				<h1 className="sawc-settings__title">
					{ __(
						'Simplified Admin',
						'simplified-admin-for-woocommerce'
					) }
				</h1>
				<p className="sawc-settings__intro">
					{ __(
						'Make the admin feel like your own: logo, colours and menu, plus the swatches on your product pages.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
				<nav
					className="sawc-tabs"
					aria-label={ __(
						'Simplified Admin settings',
						'simplified-admin-for-woocommerce'
					) }
				>
					{ (
						[
							[
								'branding',
								__(
									'Branding',
									'simplified-admin-for-woocommerce'
								),
							],
							[
								'menu',
								__(
									'Menu',
									'simplified-admin-for-woocommerce'
								),
							],
							[
								'swatches',
								__(
									'Swatches',
									'simplified-admin-for-woocommerce'
								),
							],
							[
								'usage',
								__(
									'Usage data',
									'simplified-admin-for-woocommerce'
								),
							],
						] as [ Tab, string ][]
					 )
						.filter(
							( [ key ] ) => key !== 'usage' || initial.usage
						)
						.map( ( [ key, label ] ) => (
							<a
								key={ key }
								href={ `#${ key }` }
								className={ `sawc-tabs__tab ${ tab === key ? 'is-active' : '' }` }
								aria-current={
									tab === key ? 'page' : undefined
								}
								onClick={ () => setTab( key ) }
							>
								{ label }
							</a>
						) ) }
				</nav>
			</header>

			{ error && <Notice tone="error">{ error }</Notice> }

			<div
				className={ `sawc-settings__layout ${ tab === 'branding' ? 'has-preview' : '' }` }
			>
				<div className="sawc-settings__main">
					{ tab === 'branding' ? (
						<BrandingTab
							branding={ state.branding }
							media={ state.media }
							palette={ palette }
							wcActive={ initial.wcActive }
							onBranding={ setBranding }
							onMedia={ setMedia }
						/>
					) : null }
					{ tab === 'menu' && (
						<MenuTab
							menu={ state.menu }
							roles={ initial.roles }
							setupUrl={ initial.setupUrl }
							previews={ initial.previews }
							onChange={ setMenu }
						/>
					) }
					{ tab === 'usage' && initial.usage && (
						<UsageTab
							usage={ initial.usage }
							enabled={ state.usage === 'yes' }
							onChange={ ( on ) =>
								setState( ( s ) => ( {
									...s,
									usage: on ? 'yes' : 'no',
								} ) )
							}
						/>
					) }
					{ tab === 'swatches' && (
						<SwatchesTab
							swatches={ state.swatches }
							otherPlugin={ initial.swatchesOtherPlugin }
							onChange={ setSwatches }
						/>
					) }

					<div className="sawc-savebar">
						{ tab === 'branding' && (
							<Button
								variant="tertiary"
								onClick={ reset }
								disabled={ saving }
							>
								{ __(
									'Reset to WordPress default',
									'simplified-admin-for-woocommerce'
								) }
							</Button>
						) }
						<Button
							variant="primary"
							busy={ saving }
							disabled={ saving || ! dirty }
							onClick={ () => save( state ) }
						>
							{ saving
								? __(
										'Saving…',
										'simplified-admin-for-woocommerce'
									)
								: __(
										'Save changes',
										'simplified-admin-for-woocommerce'
									) }
						</Button>
					</div>
				</div>

				{ tab === 'branding' && (
					<Preview
						siteName={ initial.siteName }
						palette={ palette }
						media={ state.media }
						dirty={ dirty }
						showLogin={ state.branding.login }
					/>
				) }
			</div>
		</div>
	);
}
