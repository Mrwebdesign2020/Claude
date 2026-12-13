import { useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { Button, Card, Notice, Toggle } from '../components';
import type { UsageData } from './types';

type Props = {
	usage: UsageData;
	enabled: boolean;
	onChange: ( enabled: boolean ) => void;
};

/**
 * Settings › Simplified Admin › Usage data: the opt-in, what is sent and the
 * report exactly as it would be sent now.
 */
export function UsageTab( { usage, enabled, onChange }: Props ) {
	const [ showData, setShowData ] = useState( false );

	const sent = [
		__(
			'Which screens of this plugin are opened, and how often.',
			'simplified-admin-for-woocommerce'
		),
		__(
			'How often people switch to a classic screen or the full WordPress menu, and back.',
			'simplified-admin-for-woocommerce'
		),
		__(
			'Saves that fail, as an error code.',
			'simplified-admin-for-woocommerce'
		),
		__(
			'How many minutes it takes to set up a new variable product.',
			'simplified-admin-for-woocommerce'
		),
		__(
			'Versions of WordPress, WooCommerce, PHP and this plugin; the language; whether the theme is a block theme and orders use HPOS.',
			'simplified-admin-for-woocommerce'
		),
		__(
			'The number of products and of orders in the last 30 days, as a range such as 51–200.',
			'simplified-admin-for-woocommerce'
		),
		__(
			'Which settings of this plugin are on, and the folder names of the other active plugins.',
			'simplified-admin-for-woocommerce'
		),
	];

	return (
		<Card
			title={ __( 'Usage data', 'simplified-admin-for-woocommerce' ) }
			description={ __(
				'Anonymous figures, sent once a week, show which parts of the plugin help and which get in the way. Nothing is collected until you turn this on.',
				'simplified-admin-for-woocommerce'
			) }
		>
			<Toggle
				label={ __(
					'Send anonymous usage data',
					'simplified-admin-for-woocommerce'
				) }
				help={ __(
					'Turning it off stops sending and deletes what was collected on this site.',
					'simplified-admin-for-woocommerce'
				) }
				checked={ enabled }
				onChange={ onChange }
			/>

			{ usage.last && (
				<Notice tone={ usage.last.ok ? 'success' : 'warning' }>
					{ usage.last.ok
						? sprintf(
								/* translators: %s: date and time. */
								__(
									'Last sent on %s.',
									'simplified-admin-for-woocommerce'
								),
								usage.last.when
							)
						: sprintf(
								/* translators: %s: date and time. */
								__(
									'Sending failed on %s. It is tried again next week, with the figures kept.',
									'simplified-admin-for-woocommerce'
								),
								usage.last.when
							) }
				</Notice>
			) }

			<div className="sawc-usage">
				<h3 className="sawc-usage__title">
					{ __( 'What is sent', 'simplified-admin-for-woocommerce' ) }
				</h3>
				<ul className="sawc-usage__list">
					{ sent.map( ( line ) => (
						<li key={ line }>{ line }</li>
					) ) }
				</ul>
				<h3 className="sawc-usage__title">
					{ __(
						'What is never sent',
						'simplified-admin-for-woocommerce'
					) }
				</h3>
				<p className="sawc-usage__text">
					{ __(
						'The store name or web address, names, e-mail addresses, customers, orders, products, prices or your IP address. The site is identified only by a random number made when you turn this on.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
				<Button
					variant="secondary"
					aria-expanded={ showData }
					onClick={ () => setShowData( ! showData ) }
				>
					{ showData
						? __(
								'Hide the data',
								'simplified-admin-for-woocommerce'
							)
						: __(
								'Show the data as it would be sent now',
								'simplified-admin-for-woocommerce'
							) }
				</Button>
				{ showData && (
					<pre
						className="sawc-usage__data"
						tabIndex={ 0 }
						aria-label={ __(
							'Usage data as it would be sent now',
							'simplified-admin-for-woocommerce'
						) }
					>
						{ usage.payload }
					</pre>
				) }
			</div>
		</Card>
	);
}
