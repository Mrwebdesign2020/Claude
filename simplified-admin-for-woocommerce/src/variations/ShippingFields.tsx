import { __ } from '@wordpress/i18n';
import type { Shipping, Variation } from './types';
import { DecimalInput } from './Inputs';

export type ShippingValues = Pick<
	Variation,
	'weight' | 'length' | 'width' | 'height' | 'shipping_class'
>;

type Props = {
	value: ShippingValues;
	shipping: Shipping;
	onChange: ( patch: Partial< ShippingValues > ) => void;
	/** Bulk mode: empty fields and class -1 leave each variation as it is. */
	bulk?: boolean;
};

/** Weight, dimensions and shipping class of a variation. */
export function ShippingFields( { value, shipping, onChange, bulk }: Props ) {
	const empty = bulk
		? __( 'Keep', 'simplified-admin-for-woocommerce' )
		: __( 'Same as product', 'simplified-admin-for-woocommerce' );
	const dimension = (
		field: 'length' | 'width' | 'height',
		label: string
	) => (
		<DecimalInput
			value={ value[ field ] }
			label={ `${ label } (${ shipping.dimensionUnit })` }
			placeholder={ label.charAt( 0 ) }
			onChange={ ( v ) => onChange( { [ field ]: v } ) }
		/>
	);

	return (
		<div className="sawc-shipping-fields">
			<span className="sawc-field-label">
				{ __( 'Weight', 'simplified-admin-for-woocommerce' ) }
			</span>
			<DecimalInput
				value={ value.weight }
				label={ `${ __(
					'Weight',
					'simplified-admin-for-woocommerce'
				) } (${ shipping.weightUnit })` }
				placeholder={ empty }
				suffix={ shipping.weightUnit }
				onChange={ ( weight ) => onChange( { weight } ) }
			/>

			<span className="sawc-field-label">
				{ __( 'Dimensions', 'simplified-admin-for-woocommerce' ) }
			</span>
			<span className="sawc-dimensions">
				{ dimension(
					'length',
					__( 'Length', 'simplified-admin-for-woocommerce' )
				) }
				<span aria-hidden="true">×</span>
				{ dimension(
					'width',
					__( 'Width', 'simplified-admin-for-woocommerce' )
				) }
				<span aria-hidden="true">×</span>
				{ dimension(
					'height',
					__( 'Height', 'simplified-admin-for-woocommerce' )
				) }
				<span className="sawc-unit-input__suffix">
					{ shipping.dimensionUnit }
				</span>
			</span>

			<label
				className="sawc-field-label"
				htmlFor={ bulk ? 'sawc-bulk-class' : 'sawc-row-class' }
			>
				{ __( 'Shipping class', 'simplified-admin-for-woocommerce' ) }
			</label>
			<select
				id={ bulk ? 'sawc-bulk-class' : 'sawc-row-class' }
				className="sawc-input"
				value={ value.shipping_class }
				onChange={ ( e ) =>
					onChange( {
						shipping_class: parseInt( e.target.value, 10 ),
					} )
				}
			>
				{ bulk && (
					<option value={ -1 }>
						{ __( 'Keep', 'simplified-admin-for-woocommerce' ) }
					</option>
				) }
				<option value={ 0 }>
					{ __(
						'Same as product',
						'simplified-admin-for-woocommerce'
					) }
				</option>
				{ shipping.classes.map( ( c ) => (
					<option key={ c.id } value={ c.id }>
						{ c.name }
					</option>
				) ) }
			</select>
		</div>
	);
}
