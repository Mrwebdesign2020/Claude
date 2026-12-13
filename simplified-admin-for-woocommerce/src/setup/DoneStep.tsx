import { useState } from 'react';
import apiFetch from '@wordpress/api-fetch';
import { __, sprintf } from '@wordpress/i18n';
import type { Audience, BootData, Summary } from './types';

type Props = {
	boot: BootData;
	audience: Audience;
	summary: Summary;
	brandingSkipped: boolean;
};

/**
 * Step 5: what changed, what to do next, and the feedback-call offer.
 * @param root0
 * @param root0.boot
 * @param root0.audience
 * @param root0.summary
 * @param root0.brandingSkipped
 */
export function DoneStep( {
	boot,
	audience,
	summary,
	brandingSkipped,
}: Props ) {
	const [ feedback, setFeedback ] = useState( boot.feedback );
	const own = audience === 'own';

	const lead = own
		? sprintf(
				/* translators: 1: items now, 2: items before. */
				__(
					'Your admin now shows %1$d menu items instead of %2$d. Nothing was deleted, only hidden.',
					'simplified-admin-for-woocommerce'
				),
				summary.after,
				summary.before
			)
		: sprintf(
				/* translators: 1: items now, 2: items before. */
				__(
					'The roles you picked now see %1$d menu items instead of %2$d. Nothing was deleted, only hidden.',
					'simplified-admin-for-woocommerce'
				),
				summary.after,
				summary.before
			);

	const rolesLabel =
		1 === summary.roles
			? __( 'role simplified', 'simplified-admin-for-woocommerce' )
			: __( 'roles simplified', 'simplified-admin-for-woocommerce' );

	const dismiss = () => {
		setFeedback( null );
		apiFetch( { path: '/sawc/v1/setup/feedback', method: 'POST' } ).catch(
			() => undefined
		);
	};

	const menuUrl = `${ boot.urls.settings }#menu`;
	const brandingUrl = `${ boot.urls.settings }#branding`;

	return (
		<section className="sawc-setup__card is-medium">
			<span className="sawc-setup__success" aria-hidden="true" />
			<h1 tabIndex={ -1 }>
				{ __(
					'Your admin is simplified',
					'simplified-admin-for-woocommerce'
				) }
			</h1>
			<p className="sawc-setup__lead">{ lead }</p>

			<dl className="sawc-setup__stats">
				<div>
					<dt>
						{ 1 === summary.hidden
							? __(
									'menu item hidden',
									'simplified-admin-for-woocommerce'
								)
							: __(
									'menu items hidden',
									'simplified-admin-for-woocommerce'
								) }
					</dt>
					<dd>{ summary.hidden }</dd>
				</div>
				<div>
					<dt>
						{ own
							? __(
									'menu items',
									'simplified-admin-for-woocommerce'
								)
							: rolesLabel }
					</dt>
					<dd>
						{ own
							? `${ summary.before }→${ summary.after }`
							: summary.roles }
					</dd>
				</div>
				<div>
					<dt>
						{ __(
							'items deleted',
							'simplified-admin-for-woocommerce'
						) }
					</dt>
					<dd>0</dd>
				</div>
			</dl>

			<h2 className="sawc-setup__subhead">
				{ __( 'Next steps', 'simplified-admin-for-woocommerce' ) }
			</h2>
			<ul className="sawc-setup__next">
				<li className="is-done">
					{ __(
						'Pick a preset',
						'simplified-admin-for-woocommerce'
					) }
				</li>
				{ ! own && (
					<li className="is-done">
						{ __(
							'Choose roles',
							'simplified-admin-for-woocommerce'
						) }
					</li>
				) }
				{ ! own && (
					<li className={ brandingSkipped ? '' : 'is-done' }>
						{ brandingSkipped ? (
							<a href={ brandingUrl }>
								{ __(
									'Add your branding',
									'simplified-admin-for-woocommerce'
								) }
							</a>
						) : (
							__(
								'Add your branding',
								'simplified-admin-for-woocommerce'
							)
						) }
					</li>
				) }
				<li>
					<a href={ menuUrl }>
						{ __(
							'Fine-tune menus per role',
							'simplified-admin-for-woocommerce'
						) }
					</a>
				</li>
				{ own && (
					<li>
						<a href={ window.location.href }>
							{ __(
								'Building a client site? Run setup again in client mode',
								'simplified-admin-for-woocommerce'
							) }
						</a>
					</li>
				) }
			</ul>

			{ feedback && (
				<div className="sawc-setup__offer">
					<p>{ feedback.text }</p>
					<span className="sawc-setup__offer-actions">
						<a
							className="sawc-setup__btn is-primary is-small"
							href={ feedback.url }
							target="_blank"
							rel="noopener noreferrer"
						>
							{ __(
								'Book a call',
								'simplified-admin-for-woocommerce'
							) }
							<span className="screen-reader-text">
								{ __(
									'(opens in a new tab)',
									'simplified-admin-for-woocommerce'
								) }
							</span>
						</a>
						<button
							type="button"
							className="sawc-setup__btn is-text is-small"
							onClick={ dismiss }
						>
							{ __(
								'No thanks',
								'simplified-admin-for-woocommerce'
							) }
						</button>
					</span>
				</div>
			) }

			<div className="sawc-setup__actions is-end">
				{ ! own && summary.preview && (
					<a
						className="sawc-setup__btn is-outline"
						href={ summary.preview.url }
					>
						{ sprintf(
							/* translators: %s: role name, such as Shop manager. */
							__(
								'Preview the %s menu',
								'simplified-admin-for-woocommerce'
							),
							summary.preview.label
						) }
					</a>
				) }
				{ ! own && ! summary.preview && (
					<a className="sawc-setup__btn is-outline" href={ menuUrl }>
						{ __(
							'Fine-tune per role',
							'simplified-admin-for-woocommerce'
						) }
					</a>
				) }
				<a
					className="sawc-setup__btn is-primary"
					href={ boot.urls.dashboard }
				>
					{ own
						? __(
								'See your new admin',
								'simplified-admin-for-woocommerce'
							)
						: __(
								'Go to dashboard',
								'simplified-admin-for-woocommerce'
							) }
				</a>
			</div>
		</section>
	);
}
