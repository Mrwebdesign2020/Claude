import type { CSSProperties } from 'react';
import { __ } from '@wordpress/i18n';
import { Badge } from '../components';
import type { Tokens } from '../lib/palette';
import type { MediaSet } from './types';

type Props = {
	siteName: string;
	palette: Tokens;
	media: MediaSet;
	dirty: boolean;
	showLogin: boolean;
};

/**
 * Live preview of the admin and the login page with the chosen branding.
 */
export function Preview( {
	siteName,
	palette,
	media,
	dirty,
	showLogin,
}: Props ) {
	const vars = Object.fromEntries(
		Object.entries( palette ).map( ( [ key, value ] ) => [
			`--p-${ key }`,
			value,
		] )
	) as CSSProperties;

	const items = [
		__( 'Dashboard', 'simplified-admin-for-woocommerce' ),
		__( 'Orders', 'simplified-admin-for-woocommerce' ),
		__( 'Products', 'simplified-admin-for-woocommerce' ),
		__( 'Customers', 'simplified-admin-for-woocommerce' ),
		__( 'Analytics', 'simplified-admin-for-woocommerce' ),
		__( 'Settings', 'simplified-admin-for-woocommerce' ),
	];

	const storeMark = (
		<span className="sawc-preview__mark" aria-hidden="true">
			{ siteName.charAt( 0 ) }
		</span>
	);

	return (
		<aside
			className="sawc-preview"
			style={ vars }
			aria-label={ __(
				'Live preview',
				'simplified-admin-for-woocommerce'
			) }
		>
			<div className="sawc-preview__heading">
				<h2>
					{ __( 'Live preview', 'simplified-admin-for-woocommerce' ) }
				</h2>
				{ dirty && (
					<Badge tone="warning">
						{ __( 'Unsaved', 'simplified-admin-for-woocommerce' ) }
					</Badge>
				) }
			</div>

			<div className="sawc-preview__admin" aria-hidden="true">
				<div className="sawc-preview__menu">
					<div className="sawc-preview__store">
						{ media.menuLogo ? (
							<img src={ media.menuLogo.url } alt="" />
						) : (
							<>
								{ media.siteIcon ? (
									<img
										className="is-icon"
										src={ media.siteIcon.url }
										alt=""
									/>
								) : (
									storeMark
								) }
								<span>{ siteName }</span>
							</>
						) }
					</div>
					{ items.map( ( item, i ) => (
						<span
							key={ item }
							className={ `sawc-preview__item ${ i === 1 ? 'is-current' : '' }` }
						>
							{ item }
						</span>
					) ) }
				</div>
				<div className="sawc-preview__page">
					<p className="sawc-preview__hello">
						{ __(
							'Good afternoon',
							'simplified-admin-for-woocommerce'
						) }
					</p>
					<div className="sawc-preview__card">
						<strong>
							{ __(
								'3 orders to ship',
								'simplified-admin-for-woocommerce'
							) }
						</strong>
						<span className="sawc-preview__button">
							{ __(
								'View orders',
								'simplified-admin-for-woocommerce'
							) }
						</span>
						<span className="sawc-preview__link">
							{ __(
								'View all orders',
								'simplified-admin-for-woocommerce'
							) }
						</span>
					</div>
					<div className="sawc-preview__badges">
						<span className="sawc-preview__tint">
							{ __(
								'Returning',
								'simplified-admin-for-woocommerce'
							) }
						</span>
						<Badge tone="success">
							{ __( 'Paid', 'simplified-admin-for-woocommerce' ) }
						</Badge>
					</div>
				</div>
			</div>

			{ showLogin && (
				<div className="sawc-preview__login" aria-hidden="true">
					<p className="sawc-preview__caption">
						{ __(
							'Login page',
							'simplified-admin-for-woocommerce'
						) }
					</p>
					<div className="sawc-preview__login-box">
						<div className="sawc-preview__login-logo">
							{ media.siteLogo ? (
								<img src={ media.siteLogo.url } alt="" />
							) : (
								<strong>{ siteName }</strong>
							) }
						</div>
						<span className="sawc-preview__label">
							{ __(
								'Username or Email Address',
								'simplified-admin-for-woocommerce'
							) }
						</span>
						<span className="sawc-preview__input" />
						<span className="sawc-preview__label">
							{ __(
								'Password',
								'simplified-admin-for-woocommerce'
							) }
						</span>
						<span className="sawc-preview__input" />
						<span className="sawc-preview__button is-login">
							{ __(
								'Log In',
								'simplified-admin-for-woocommerce'
							) }
						</span>
					</div>
				</div>
			) }

			<p className="sawc-help">
				{ __(
					'The preview updates as you change the logo or colours. Nothing changes for other users until you save.',
					'simplified-admin-for-woocommerce'
				) }
			</p>
		</aside>
	);
}
