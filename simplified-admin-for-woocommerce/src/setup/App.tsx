import { useEffect, useId, useMemo, useRef, useState } from 'react';
import apiFetch from '@wordpress/api-fetch';
import { __, sprintf } from '@wordpress/i18n';
import { Header, Mark } from './Header';
import { PresetStep } from './PresetStep';
import { RolesStep } from './RolesStep';
import { BrandingStep } from './BrandingStep';
import { DoneStep } from './DoneStep';
import { visible } from './menu';
import type {
	Audience,
	BootData,
	BrandingAnswers,
	PresetName,
	Summary,
} from './types';

export type Screen =
	'welcome' | 'who' | 'preset' | 'roles' | 'branding' | 'done';

const DEFAULT_ACCENT = '#0B5C63';

/**
 * The setup screen: welcome, then the steps of the chosen path.
 * @param root0
 * @param root0.boot
 */
export function App( { boot }: { boot: BootData } ) {
	const [ screen, setScreen ] = useState< Screen >( 'welcome' );
	const [ audience, setAudience ] = useState< Audience >(
		boot.state.audience || 'client'
	);
	const [ preset, setPreset ] = useState< PresetName >(
		boot.wcActive ? 'shop' : 'content'
	);
	const [ custom, setCustom ] = useState< string[] >(
		boot.presets[ boot.wcActive ? 'shop' : 'content' ] ?? []
	);
	const [ roles, setRoles ] = useState< string[] >( () =>
		boot.roles
			.map( ( role ) => role.value )
			.filter( ( role ) => role === 'shop_manager' || role === 'editor' )
	);
	const [ admins, setAdmins ] = useState( false );
	const [ branding, setBranding ] = useState< BrandingAnswers >( {
		logo: boot.branding.logo,
		accent: boot.branding.accent || DEFAULT_ACCENT,
		login: boot.branding.login,
		admin: boot.branding.accent ? boot.branding.admin : true,
		howdy: boot.branding.howdy,
	} );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ summary, setSummary ] = useState< Summary | null >( null );
	const [ brandingSkipped, setBrandingSkipped ] = useState( false );

	const items = useMemo(
		() =>
			preset === 'custom' ? custom : ( boot.presets[ preset ] ?? [] ),
		[ preset, custom, boot.presets ]
	);
	const shown = useMemo(
		() => visible( items, boot.catalog.items, boot.order ),
		[ items, boot.catalog.items, boot.order ]
	);

	// Move focus to the new step's heading, so screen readers follow along.
	const main = useRef< HTMLDivElement >( null );
	useEffect( () => {
		main.current?.querySelector< HTMLElement >( 'h1' )?.focus();
		window.scrollTo( 0, 0 );
	}, [ screen ] );

	const presetLabel = ( name: PresetName ) =>
		( {
			shop: __( 'Shop manager', 'simplified-admin-for-woocommerce' ),
			content: __( 'Content editor', 'simplified-admin-for-woocommerce' ),
			minimal: __( 'Minimal', 'simplified-admin-for-woocommerce' ),
			custom: __( 'Custom', 'simplified-admin-for-woocommerce' ),
		} )[ name ];

	const skip = async ( to: string ) => {
		setBusy( true );
		try {
			await apiFetch( { path: '/sawc/v1/setup/skip', method: 'POST' } );
		} catch {
			// Leaving still works; the reminder simply stays.
		}
		window.location.href = to;
	};

	const apply = async ( withBranding: boolean ) => {
		setBusy( true );
		setError( '' );
		try {
			const result = await apiFetch< Summary >( {
				path: '/sawc/v1/setup',
				method: 'POST',
				data: {
					audience,
					preset,
					items: preset === 'custom' ? custom : [],
					roles:
						audience === 'client'
							? [
									...roles,
									...( admins ? [ 'administrator' ] : [] ),
								]
							: [],
					branding:
						audience === 'client' && withBranding
							? {
									logo: branding.logo?.id ?? 0,
									accent: branding.accent,
									login: branding.login,
									admin: branding.admin,
									howdy: branding.howdy,
								}
							: null,
				},
			} );
			setSummary( result );
			setBrandingSkipped( audience === 'client' && ! withBranding );
			setScreen( 'done' );
		} catch ( e ) {
			setError(
				( e as { message?: string } )?.message ||
					__(
						'Something went wrong. Nothing was changed. Try again.',
						'simplified-admin-for-woocommerce'
					)
			);
		} finally {
			setBusy( false );
		}
	};

	const done = boot.state.state === 'done';
	const leaveLabel = done
		? __( 'Exit setup', 'simplified-admin-for-woocommerce' )
		: __( 'Skip setup', 'simplified-admin-for-woocommerce' );
	const leave = () =>
		done
			? ( window.location.href = boot.urls.settings )
			: skip( boot.urls.dashboard );

	return (
		<div className="sawc-setup__frame">
			<Header
				screen={ screen }
				audience={ audience }
				leaveLabel={ screen === 'done' ? '' : leaveLabel }
				onLeave={ leave }
				busy={ busy }
			/>
			{ /* A div: WordPress already marks #wpbody as the main landmark. */ }
			<div className="sawc-setup__main" ref={ main }>
				{ error && (
					<div className="sawc-setup__error" role="alert">
						{ error }
					</div>
				) }

				{ screen === 'welcome' && (
					<section className="sawc-setup__card is-narrow">
						<Mark size={ 56 } />
						<p className="sawc-setup__kicker">
							{ __(
								'Simplified Admin is active',
								'simplified-admin-for-woocommerce'
							) }
						</p>
						<h1 tabIndex={ -1 }>
							{ __(
								"Let's make wp-admin feel simple again",
								'simplified-admin-for-woocommerce'
							) }
						</h1>
						<p className="sawc-setup__lead">
							{ __(
								"Answer three quick questions and we'll hide the clutter your clients don't need. It takes about 2 minutes, and you can run it again any time.",
								'simplified-admin-for-woocommerce'
							) }
						</p>
						<ul className="sawc-setup__ticks">
							<li>
								{ __(
									'Hide menu items per role',
									'simplified-admin-for-woocommerce'
								) }
							</li>
							<li>
								{ __(
									'Ready-made presets for WooCommerce shops',
									'simplified-admin-for-woocommerce'
								) }
							</li>
							<li>
								{ __(
									'Your own account always keeps full access',
									'simplified-admin-for-woocommerce'
								) }
							</li>
						</ul>
						<div className="sawc-setup__actions is-welcome">
							<p className="sawc-setup__note">
								{ __(
									'Nothing changes until you click Apply.',
									'simplified-admin-for-woocommerce'
								) }
							</p>
							<button
								type="button"
								className="sawc-setup__btn is-text"
								disabled={ busy }
								onClick={ () =>
									done
										? ( window.location.href =
												boot.urls.settings )
										: skip( boot.urls.settings )
								}
							>
								{ __(
									"I'll set it up myself",
									'simplified-admin-for-woocommerce'
								) }
							</button>
							<button
								type="button"
								className="sawc-setup__btn is-primary"
								onClick={ () => setScreen( 'who' ) }
							>
								{ __(
									'Get started',
									'simplified-admin-for-woocommerce'
								) }
							</button>
						</div>
					</section>
				) }

				{ screen === 'who' && (
					<section className="sawc-setup__card is-medium">
						<p className="sawc-setup__kicker">
							{ sprintf(
								/* translators: 1: current step, 2: number of steps. */
								__(
									'Step %1$d of %2$d',
									'simplified-admin-for-woocommerce'
								),
								1,
								audience === 'client' ? 5 : 3
							) }
						</p>
						<h1 tabIndex={ -1 }>
							{ __(
								'Who will use this admin?',
								'simplified-admin-for-woocommerce'
							) }
						</h1>
						<p className="sawc-setup__lead">
							{ __(
								"We'll tailor the next steps to your answer.",
								'simplified-admin-for-woocommerce'
							) }
						</p>
						<fieldset className="sawc-setup__choices is-two">
							<legend className="screen-reader-text">
								{ __(
									'Who will use this admin?',
									'simplified-admin-for-woocommerce'
								) }
							</legend>
							<Choice
								name="audience"
								checked={ audience === 'client' }
								onChange={ () => setAudience( 'client' ) }
								label={ __(
									"I'm building it for a client",
									'simplified-admin-for-woocommerce'
								) }
								help={ __(
									'Limit what roles like Shop manager and Editor see, and add your agency branding.',
									'simplified-admin-for-woocommerce'
								) }
							/>
							<Choice
								name="audience"
								checked={ audience === 'own' }
								onChange={ () => setAudience( 'own' ) }
								label={ __(
									"It's my own shop",
									'simplified-admin-for-woocommerce'
								) }
								help={ __(
									"Simplify your own view. We'll skip the roles and branding steps.",
									'simplified-admin-for-woocommerce'
								) }
							/>
						</fieldset>
						<div className="sawc-setup__actions">
							<button
								type="button"
								className="sawc-setup__btn is-text"
								onClick={ () => setScreen( 'welcome' ) }
							>
								{ __(
									'Back',
									'simplified-admin-for-woocommerce'
								) }
							</button>
							<button
								type="button"
								className="sawc-setup__btn is-primary"
								onClick={ () => setScreen( 'preset' ) }
							>
								{ __(
									'Continue',
									'simplified-admin-for-woocommerce'
								) }
							</button>
						</div>
					</section>
				) }

				{ screen === 'preset' && (
					<PresetStep
						boot={ boot }
						audience={ audience }
						preset={ preset }
						custom={ custom }
						shown={ shown }
						busy={ busy }
						presetLabel={ presetLabel }
						onPreset={ ( name ) => {
							if ( name === 'custom' && preset !== 'custom' ) {
								setCustom( boot.presets[ preset ] ?? [] );
							}
							setPreset( name );
						} }
						onCustom={ setCustom }
						onBack={ () => setScreen( 'who' ) }
						onNext={ () =>
							audience === 'client'
								? setScreen( 'roles' )
								: apply( false )
						}
					/>
				) }

				{ screen === 'roles' && (
					<RolesStep
						boot={ boot }
						roles={ roles }
						admins={ admins }
						presetName={ presetLabel( preset ) }
						onRoles={ setRoles }
						onAdmins={ setAdmins }
						onBack={ () => setScreen( 'preset' ) }
						onNext={ () => setScreen( 'branding' ) }
					/>
				) }

				{ screen === 'branding' && (
					<BrandingStep
						siteName={ boot.siteName }
						howdyAvailable={ boot.howdy }
						branding={ branding }
						busy={ busy }
						onChange={ ( patch ) =>
							setBranding( ( b ) => ( { ...b, ...patch } ) )
						}
						onBack={ () => setScreen( 'roles' ) }
						onLater={ () => apply( false ) }
						onApply={ () => apply( true ) }
					/>
				) }

				{ screen === 'done' && summary && (
					<DoneStep
						boot={ boot }
						audience={ audience }
						summary={ summary }
						brandingSkipped={ brandingSkipped }
					/>
				) }
			</div>
		</div>
	);
}

type ChoiceProps = {
	name: string;
	checked: boolean;
	onChange: () => void;
	label: string;
	help: string;
	badge?: string;
};

/**
 * One large radio option.
 * @param root0
 * @param root0.name
 * @param root0.checked
 * @param root0.onChange
 * @param root0.label
 * @param root0.help
 * @param root0.badge
 */
export function Choice( {
	name,
	checked,
	onChange,
	label,
	help,
	badge,
}: ChoiceProps ) {
	const id = useId();
	return (
		// The label's text is the label prop, inside the spans below.
		// eslint-disable-next-line jsx-a11y/label-has-associated-control
		<label
			className={ `sawc-setup__choice ${ checked ? 'is-on' : '' }` }
			htmlFor={ id }
		>
			<input
				id={ id }
				type="radio"
				name={ name }
				checked={ checked }
				onChange={ onChange }
			/>
			<span className="sawc-setup__choice-text">
				<span className="sawc-setup__choice-label">
					{ label }
					{ badge && (
						<span className="sawc-setup__badge is-accent">
							{ badge }
						</span>
					) }
				</span>
				<span className="sawc-setup__choice-help">{ help }</span>
			</span>
		</label>
	);
}
