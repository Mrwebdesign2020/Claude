import { useState } from 'react';
import { __ } from '@wordpress/i18n';
import { DecimalInput } from '../variations/Inputs';
import { Card, Check, Field, useFormChecked, useFormValue } from './ui';
import type { Shipping } from './types';

type Props = { shipping: Shipping; simple: boolean };

/** Virtual, weight, dimensions and shipping class. */
export function ShippingCard( { shipping, simple }: Props ) {
	const [ virtual, setVirtual ] = useFormChecked( '_virtual' );
	const [ downloadable, setDownloadable ] = useFormChecked( '_downloadable' );
	const [ weight, setWeight ] = useFormValue( '_weight' );
	const [ length, setLength ] = useFormValue( '_length' );
	const [ width, setWidth ] = useFormValue( '_width' );
	const [ height, setHeight ] = useFormValue( '_height' );
	const [ shippingClass, setShippingClass ] = useFormValue(
		'product_shipping_class'
	);
	const [ dimensions, setDimensions ] = useState(
		length !== '' || width !== '' || height !== ''
	);
	const unit = shipping.dimensionUnit;

	return (
		<Card
			title={ __( 'Shipping', 'simplified-admin-for-woocommerce' ) }
			id="sawc-card-shipping"
		>
			<Check
				label={ __(
					'Virtual (no shipping needed)',
					'simplified-admin-for-woocommerce'
				) }
				checked={ virtual }
				onChange={ setVirtual }
			/>
			{ simple && (
				<Check
					label={ __(
						'Downloadable (customers get files after paying)',
						'simplified-admin-for-woocommerce'
					) }
					checked={ downloadable }
					onChange={ setDownloadable }
				/>
			) }
			{ simple && downloadable && (
				<p className="sawc-pcard__note">
					{ __(
						'Add the files in the Product data box under More settings.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }
			{ ! virtual && (
				<>
					<div className="sawc-pgrid sawc-pgrid--2">
						<Field
							label={ __(
								'Weight',
								'simplified-admin-for-woocommerce'
							) }
						>
							<DecimalInput
								value={ weight }
								label={ __(
									'Weight',
									'simplified-admin-for-woocommerce'
								) }
								suffix={ shipping.weightUnit }
								onChange={ setWeight }
							/>
						</Field>
						<Field
							label={ __(
								'Shipping class',
								'simplified-admin-for-woocommerce'
							) }
							htmlFor="sawc-shipping-class"
						>
							<select
								id="sawc-shipping-class"
								className="sawc-input"
								value={ shippingClass || '-1' }
								onChange={ ( e ) =>
									setShippingClass( e.target.value )
								}
							>
								<option value="-1">
									{ __(
										'No shipping class',
										'simplified-admin-for-woocommerce'
									) }
								</option>
								{ shipping.classes.map( ( c ) => (
									<option
										key={ c.id }
										value={ String( c.id ) }
									>
										{ c.name }
									</option>
								) ) }
							</select>
						</Field>
					</div>
					{ dimensions ? (
						<Field
							label={ `${ __( 'Dimensions (L × W × H)', 'simplified-admin-for-woocommerce' ) }` }
						>
							<div className="sawc-pdimensions">
								<DecimalInput
									value={ length }
									label={ __(
										'Length',
										'simplified-admin-for-woocommerce'
									) }
									placeholder={ __(
										'Length',
										'simplified-admin-for-woocommerce'
									) }
									suffix={ unit }
									onChange={ setLength }
								/>
								<span aria-hidden="true">×</span>
								<DecimalInput
									value={ width }
									label={ __(
										'Width',
										'simplified-admin-for-woocommerce'
									) }
									placeholder={ __(
										'Width',
										'simplified-admin-for-woocommerce'
									) }
									suffix={ unit }
									onChange={ setWidth }
								/>
								<span aria-hidden="true">×</span>
								<DecimalInput
									value={ height }
									label={ __(
										'Height',
										'simplified-admin-for-woocommerce'
									) }
									placeholder={ __(
										'Height',
										'simplified-admin-for-woocommerce'
									) }
									suffix={ unit }
									onChange={ setHeight }
								/>
							</div>
						</Field>
					) : (
						<button
							type="button"
							className="sawc-link-button sawc-pcard__more"
							onClick={ () => setDimensions( true ) }
						>
							{ __(
								'+ Add dimensions (L × W × H)',
								'simplified-admin-for-woocommerce'
							) }
						</button>
					) }
				</>
			) }
		</Card>
	);
}
