import { useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import type { Shipping, Variation } from './types';
import { Popover } from './Popover';
import { ShippingFields } from './ShippingFields';
import { More } from './icons';

type Props = {
	variation: Variation;
	title: string;
	shipping: Shipping;
	onChange: ( patch: Partial< Variation > ) => void;
	onDelete: () => void;
};

/** The "…" menu at the end of a row: details that do not fit in the table. */
export function RowMenu( {
	variation,
	title,
	shipping,
	onChange,
	onDelete,
}: Props ) {
	const [ open, setOpen ] = useState( false );
	const [ panel, setPanel ] = useState< 'menu' | 'shipping' | 'details' >(
		'menu'
	);
	const close = () => {
		setOpen( false );
		setPanel( 'menu' );
	};

	return (
		<span className="sawc-row-menu">
			<button
				type="button"
				className="sawc-icon-button"
				aria-haspopup="dialog"
				aria-expanded={ open }
				aria-label={ sprintf(
					/* translators: %s: variation, for example "Black / S". */
					__(
						'More options for %s',
						'simplified-admin-for-woocommerce'
					),
					title
				) }
				onClick={ () => ( open ? close() : setOpen( true ) ) }
			>
				<More />
			</button>
			{ open && (
				<Popover label={ title } align="end" onClose={ close }>
					{ panel === 'menu' && (
						<div className="sawc-menu" role="menu">
							<p className="sawc-popover__title">{ title }</p>
							<button
								type="button"
								role="menuitem"
								onClick={ () => setPanel( 'shipping' ) }
							>
								{ __(
									'Weight & shipping',
									'simplified-admin-for-woocommerce'
								) }
							</button>
							<button
								type="button"
								role="menuitem"
								onClick={ () => setPanel( 'details' ) }
							>
								{ __(
									'Description',
									'simplified-admin-for-woocommerce'
								) }
							</button>
							<button
								type="button"
								role="menuitem"
								onClick={ () => {
									onChange( {
										enabled: ! variation.enabled,
									} );
									close();
								} }
							>
								{ variation.enabled
									? __(
											'Turn off (not for sale)',
											'simplified-admin-for-woocommerce'
										)
									: __(
											'Turn on (for sale)',
											'simplified-admin-for-woocommerce'
										) }
							</button>
							<button
								type="button"
								role="menuitem"
								className="is-danger"
								onClick={ () => {
									onDelete();
									close();
								} }
							>
								{ __(
									'Delete variation',
									'simplified-admin-for-woocommerce'
								) }
							</button>
						</div>
					) }
					{ panel === 'shipping' && (
						<>
							<p className="sawc-popover__title">
								{ sprintf(
									/* translators: %s: variation, for example "Black / S". */
									__(
										'Weight & shipping · %s',
										'simplified-admin-for-woocommerce'
									),
									title
								) }
							</p>
							<ShippingFields
								value={ variation }
								shipping={ shipping }
								onChange={ onChange }
							/>
							<Done onDone={ close } />
						</>
					) }
					{ panel === 'details' && (
						<>
							<label
								className="sawc-popover__title"
								htmlFor="sawc-row-description"
							>
								{ sprintf(
									/* translators: %s: variation, for example "Black / S". */
									__(
										'Description · %s',
										'simplified-admin-for-woocommerce'
									),
									title
								) }
							</label>
							<textarea
								id="sawc-row-description"
								className="sawc-input"
								rows={ 4 }
								value={ variation.description }
								placeholder={ __(
									'Shown on the product page when this variation is chosen.',
									'simplified-admin-for-woocommerce'
								) }
								onChange={ ( e ) =>
									onChange( { description: e.target.value } )
								}
							/>
							<Done onDone={ close } />
						</>
					) }
				</Popover>
			) }
		</span>
	);
}

function Done( { onDone }: { onDone: () => void } ) {
	return (
		<div className="sawc-popover__actions">
			<button
				type="button"
				className="sawc-button sawc-button--primary"
				onClick={ onDone }
			>
				{ __( 'Done', 'simplified-admin-for-woocommerce' ) }
			</button>
		</div>
	);
}
