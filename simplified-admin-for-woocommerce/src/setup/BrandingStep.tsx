import { useEffect, useId, useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { Toggle } from '../components';
import { openMediaPicker } from '../lib/media';
import { accessible, contrast, normalize } from '../lib/palette';
import { Mark } from './Header';
import type { BrandingAnswers } from './types';

const SWATCHES = [ '#0B5C63', '#A3123F', '#1D2327' ];

type Props = {
	siteName: string;
	howdyAvailable: boolean;
	branding: BrandingAnswers;
	busy: boolean;
	onChange: ( patch: Partial< BrandingAnswers > ) => void;
	onBack: () => void;
	onLater: () => void;
	onApply: () => void;
};

/**
 * Step 4 (optional): logo, accent colour and where to show them.
 * @param root0
 * @param root0.siteName
 * @param root0.howdyAvailable
 * @param root0.branding
 * @param root0.busy
 * @param root0.onChange
 * @param root0.onBack
 * @param root0.onLater
 * @param root0.onApply
 */
export function BrandingStep( {
	siteName,
	howdyAvailable,
	branding,
	busy,
	onChange,
	onBack,
	onLater,
	onApply,
}: Props ) {
	const hexId = useId();
	const [ hex, setHex ] = useState( branding.accent );
	useEffect( () => setHex( branding.accent ), [ branding.accent ] );

	const readable = contrast( branding.accent, '#FFFFFF' ) >= 4.5;
	const suggestion = readable ? null : accessible( branding.accent );

	return (
		<section className="sawc-setup__card is-wide is-branding">
			<p className="sawc-setup__kicker">
				{ sprintf(
					/* translators: 1: current step, 2: number of steps. */
					__(
						'Step %1$d of %2$d · Optional',
						'simplified-admin-for-woocommerce'
					),
					4,
					5
				) }
			</p>
			<h1 tabIndex={ -1 }>
				{ __(
					'Make it feel like your product',
					'simplified-admin-for-woocommerce'
				) }
			</h1>
			<p className="sawc-setup__lead">
				{ __(
					'Your client sees your logo and colours instead of WordPress.',
					'simplified-admin-for-woocommerce'
				) }
			</p>

			<div className="sawc-setup__split">
				<div className="sawc-setup__form">
					<div className="sawc-setup__field">
						<p className="sawc-setup__label">
							{ __(
								'Agency logo',
								'simplified-admin-for-woocommerce'
							) }
						</p>
						<div className="sawc-setup__logo">
							<button
								type="button"
								className="sawc-setup__drop"
								onClick={ () =>
									openMediaPicker(
										__(
											'Agency logo',
											'simplified-admin-for-woocommerce'
										),
										( logo ) => onChange( { logo } )
									)
								}
							>
								{ branding.logo ? (
									<img src={ branding.logo.url } alt="" />
								) : (
									<span
										className="sawc-setup__drop-icon"
										aria-hidden="true"
									/>
								) }
								<span className="sawc-setup__drop-text">
									<span className="sawc-setup__drop-title">
										{ branding.logo
											? __(
													'Replace logo',
													'simplified-admin-for-woocommerce'
												)
											: __(
													'Choose your logo',
													'simplified-admin-for-woocommerce'
												) }
									</span>
									<span className="sawc-setup__drop-help">
										{ branding.logo
											? branding.logo.filename
											: __(
													'From the Media Library, or upload one. Shown on the login screen.',
													'simplified-admin-for-woocommerce'
												) }
									</span>
								</span>
							</button>
							{ branding.logo && (
								<button
									type="button"
									className="sawc-setup__btn is-text is-small"
									onClick={ () => onChange( { logo: null } ) }
								>
									{ __(
										'Remove',
										'simplified-admin-for-woocommerce'
									) }
								</button>
							) }
						</div>
					</div>

					<div className="sawc-setup__field">
						<p
							className="sawc-setup__label"
							id={ `${ hexId }-label` }
						>
							{ __(
								'Accent colour',
								'simplified-admin-for-woocommerce'
							) }
						</p>
						<p className="sawc-setup__help">
							{ __(
								'Used for buttons, the active menu item and links.',
								'simplified-admin-for-woocommerce'
							) }
						</p>
						<div
							className="sawc-setup__swatches"
							role="group"
							aria-labelledby={ `${ hexId }-label` }
						>
							{ SWATCHES.map( ( color ) => (
								<button
									key={ color }
									type="button"
									className={ `sawc-setup__swatch ${
										branding.accent === color ? 'is-on' : ''
									}` }
									style={ { background: color } }
									aria-pressed={ branding.accent === color }
									aria-label={ color }
									onClick={ () =>
										onChange( { accent: color } )
									}
								/>
							) ) }
							<label
								className="screen-reader-text"
								htmlFor={ hexId }
							>
								{ __(
									'Hex colour',
									'simplified-admin-for-woocommerce'
								) }
							</label>
							<input
								id={ hexId }
								className="sawc-setup__hex"
								type="text"
								value={ hex }
								maxLength={ 7 }
								spellCheck={ false }
								onChange={ ( e ) => {
									setHex( e.target.value );
									const value = normalize( e.target.value );
									if (
										value &&
										e.target.value.replace( '#', '' )
											.length === 6
									) {
										onChange( { accent: value } );
									}
								} }
								onBlur={ () => setHex( branding.accent ) }
							/>
						</div>
						{ suggestion && (
							<p className="sawc-setup__warn">
								{ __(
									'White text on this colour is hard to read.',
									'simplified-admin-for-woocommerce'
								) }{ ' ' }
								<button
									type="button"
									className="sawc-setup__link"
									onClick={ () =>
										onChange( { accent: suggestion } )
									}
								>
									{ sprintf(
										/* translators: %s: hex colour, for example #1F5A8C. */
										__(
											'Use %s instead',
											'simplified-admin-for-woocommerce'
										),
										suggestion
									) }
								</button>
							</p>
						) }
					</div>

					<div className="sawc-setup__field">
						<p className="sawc-setup__label">
							{ __(
								'Where to show it',
								'simplified-admin-for-woocommerce'
							) }
						</p>
						<Toggle
							label={ __(
								'Login screen',
								'simplified-admin-for-woocommerce'
							) }
							checked={ branding.login }
							onChange={ ( login ) => onChange( { login } ) }
						/>
						<Toggle
							label={ __(
								'Admin sidebar & top bar',
								'simplified-admin-for-woocommerce'
							) }
							checked={ branding.admin }
							onChange={ ( admin ) => onChange( { admin } ) }
						/>
						{ howdyAvailable && (
							<Toggle
								label={ __(
									'Replace “Howdy” greeting',
									'simplified-admin-for-woocommerce'
								) }
								help={ __(
									'Shows just the name in the top bar.',
									'simplified-admin-for-woocommerce'
								) }
								checked={ branding.howdy }
								onChange={ ( howdy ) => onChange( { howdy } ) }
							/>
						) }
					</div>
				</div>

				<div className="sawc-setup__login-wrap">
					<p className="sawc-setup__label">
						{ __(
							'Preview: login screen',
							'simplified-admin-for-woocommerce'
						) }
					</p>
					<div
						className={ `sawc-setup__login ${ branding.login ? '' : 'is-off' }` }
						aria-hidden="true"
					>
						<div className="sawc-setup__login-logo">
							{ branding.logo ? (
								<img src={ branding.logo.url } alt="" />
							) : (
								<span className="sawc-setup__login-name">
									<Mark size={ 26 } />
									{ siteName || 'WordPress' }
								</span>
							) }
						</div>
						<div className="sawc-setup__login-form">
							<span>
								{ __(
									'Username or email',
									'simplified-admin-for-woocommerce'
								) }
							</span>
							<i />
							<span>
								{ __(
									'Password',
									'simplified-admin-for-woocommerce'
								) }
							</span>
							<i />
							<b
								style={
									branding.login
										? { background: branding.accent }
										: undefined
								}
							>
								{ __(
									'Log in',
									'simplified-admin-for-woocommerce'
								) }
							</b>
						</div>
					</div>
					{ ! branding.login && (
						<p className="sawc-setup__help">
							{ __(
								'The login screen stays as WordPress shows it.',
								'simplified-admin-for-woocommerce'
							) }
						</p>
					) }
				</div>
			</div>

			<div className="sawc-setup__actions">
				<button
					type="button"
					className="sawc-setup__btn is-text"
					onClick={ onBack }
				>
					{ __( 'Back', 'simplified-admin-for-woocommerce' ) }
				</button>
				<span className="sawc-setup__actions-end">
					<button
						type="button"
						className="sawc-setup__btn is-outline"
						disabled={ busy }
						onClick={ onLater }
					>
						{ __(
							'Do this later',
							'simplified-admin-for-woocommerce'
						) }
					</button>
					<button
						type="button"
						className="sawc-setup__btn is-primary"
						disabled={ busy }
						aria-busy={ busy || undefined }
						onClick={ onApply }
					>
						{ busy
							? __(
									'Applying…',
									'simplified-admin-for-woocommerce'
								)
							: __(
									'Apply & finish',
									'simplified-admin-for-woocommerce'
								) }
					</button>
				</span>
			</div>
		</section>
	);
}
