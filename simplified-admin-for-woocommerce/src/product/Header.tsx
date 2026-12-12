import { useCallback, useState } from 'react';
import { __ } from '@wordpress/i18n';
import { Popover } from '../variations/Popover';
import { Chevron } from '../variations/icons';
import type { BootData } from './types';

const STATUS: Record< string, [ string, string ] > = {
	publish: [
		__( 'Published', 'simplified-admin-for-woocommerce' ),
		'success',
	],
	future: [ __( 'Scheduled', 'simplified-admin-for-woocommerce' ), 'brand' ],
	draft: [ __( 'Draft', 'simplified-admin-for-woocommerce' ), 'neutral' ],
	'auto-draft': [
		__( 'Not saved yet', 'simplified-admin-for-woocommerce' ),
		'neutral',
	],
	pending: [
		__( 'Pending review', 'simplified-admin-for-woocommerce' ),
		'warning',
	],
	private: [ __( 'Private', 'simplified-admin-for-woocommerce' ), 'neutral' ],
};

type Props = {
	boot: BootData;
	title: string;
	onLeave: () => void;
	/** Publishes an unchanged draft; the save bar handles everything else. */
	onPublish?: () => void;
	publishLabel?: string;
};

/** Back to the list, the product name and status, and the page actions. */
export function Header( {
	boot,
	title,
	onLeave,
	onPublish,
	publishLabel,
}: Props ) {
	const [ menu, setMenu ] = useState( false );
	const close = useCallback( () => setMenu( false ), [] );
	const [ label, tone ] = STATUS[ boot.status ] ?? [ boot.status, 'neutral' ];
	const published = boot.status === 'publish' || boot.status === 'private';

	return (
		<div className="sawc-pheader">
			<a
				className="sawc-pheader__back"
				href={ boot.listUrl }
				aria-label={ __(
					'Back to products',
					'simplified-admin-for-woocommerce'
				) }
			>
				<Chevron />
			</a>
			<h1 className="sawc-pheader__title">
				{ title ||
					( boot.isNew
						? __(
								'Add new product',
								'simplified-admin-for-woocommerce'
							)
						: __(
								'(no title)',
								'simplified-admin-for-woocommerce'
							) ) }
			</h1>
			{ ! boot.isNew && (
				<span className={ `sawc-status sawc-status--${ tone }` }>
					{ label }
				</span>
			) }

			<div className="sawc-pheader__actions">
				{ boot.duplicateUrl && (
					<a
						className="sawc-link-button"
						href={ boot.duplicateUrl }
						onClick={ onLeave }
					>
						{ __(
							'Copy to a new draft',
							'simplified-admin-for-woocommerce'
						) }
					</a>
				) }
				<button
					type="button"
					className="sawc-link-button"
					onClick={ () =>
						document.getElementById( 'post-preview' )?.click()
					}
				>
					{ __( 'Preview', 'simplified-admin-for-woocommerce' ) }
				</button>
				<span className="sawc-pheader__menu">
					<button
						type="button"
						className="sawc-button sawc-button--secondary"
						aria-expanded={ menu }
						aria-haspopup="true"
						onClick={ () => setMenu( ! menu ) }
					>
						{ __(
							'More actions',
							'simplified-admin-for-woocommerce'
						) }
					</button>
					{ menu && (
						<Popover
							label={ __(
								'More actions',
								'simplified-admin-for-woocommerce'
							) }
							onClose={ close }
							align="end"
						>
							<ul className="sawc-menu">
								{ published && boot.viewUrl && (
									<li>
										<a
											href={ boot.viewUrl }
											target="_blank"
											rel="noreferrer"
										>
											{ __(
												'View in the shop',
												'simplified-admin-for-woocommerce'
											) }
										</a>
									</li>
								) }
								<li>
									<a
										href={ boot.classicUrl }
										onClick={ onLeave }
									>
										{ __(
											'Classic editor',
											'simplified-admin-for-woocommerce'
										) }
									</a>
								</li>
								{ boot.trashUrl && (
									<li>
										<a
											className="is-danger"
											href={ boot.trashUrl }
											onClick={ onLeave }
										>
											{ __(
												'Move to Trash',
												'simplified-admin-for-woocommerce'
											) }
										</a>
									</li>
								) }
							</ul>
						</Popover>
					) }
				</span>
				{ onPublish && (
					<button
						type="button"
						className="sawc-button sawc-button--primary"
						onClick={ onPublish }
					>
						{ publishLabel }
					</button>
				) }
			</div>
		</div>
	);
}
