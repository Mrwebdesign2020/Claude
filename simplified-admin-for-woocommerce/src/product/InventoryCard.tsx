import { __ } from '@wordpress/i18n';
import { hasField } from './lib/form';
import { Card, Check, Field, useFormChecked, useFormValue } from './ui';

/** Inventory for simple products (screen 09). */
export function InventoryCard() {
	const [ manage, setManage ] = useFormChecked( '_manage_stock' );
	const [ stock, setStock ] = useFormValue( '_stock' );
	const [ status, setStatus ] = useFormValue( '_stock_status' );
	const [ sku, setSku ] = useFormValue( '_sku' );
	const [ gtin, setGtin ] = useFormValue( '_global_unique_id' );
	const [ backorders, setBackorders ] = useFormValue( '_backorders' );
	const [ low, setLow ] = useFormValue( '_low_stock_amount' );

	return (
		<Card
			title={ __( 'Inventory', 'simplified-admin-for-woocommerce' ) }
			id="sawc-card-inventory"
		>
			<Check
				label={ __(
					'Track stock quantity for this product',
					'simplified-admin-for-woocommerce'
				) }
				checked={ manage }
				onChange={ setManage }
			/>
			{ manage ? (
				<div className="sawc-pbox">
					<label htmlFor="sawc-stock">
						{ __(
							'Stock quantity',
							'simplified-admin-for-woocommerce'
						) }
					</label>
					<input
						id="sawc-stock"
						className="sawc-input sawc-input--short"
						type="number"
						step="1"
						value={ stock }
						onChange={ ( e ) => setStock( e.target.value ) }
					/>
				</div>
			) : (
				<div className="sawc-pbox">
					<label htmlFor="sawc-stock-status">
						{ __(
							'Stock status',
							'simplified-admin-for-woocommerce'
						) }
					</label>
					<select
						id="sawc-stock-status"
						className="sawc-input sawc-input--auto"
						value={ status || 'instock' }
						onChange={ ( e ) => setStatus( e.target.value ) }
					>
						<option value="instock">
							{ __(
								'In stock',
								'simplified-admin-for-woocommerce'
							) }
						</option>
						<option value="outofstock">
							{ __(
								'Out of stock',
								'simplified-admin-for-woocommerce'
							) }
						</option>
						<option value="onbackorder">
							{ __(
								'On backorder',
								'simplified-admin-for-woocommerce'
							) }
						</option>
					</select>
				</div>
			) }

			<div className="sawc-pgrid sawc-pgrid--2">
				<Field
					label={ __( 'SKU', 'simplified-admin-for-woocommerce' ) }
					htmlFor="sawc-sku"
				>
					<input
						id="sawc-sku"
						className="sawc-input"
						value={ sku }
						onChange={ ( e ) => setSku( e.target.value ) }
					/>
				</Field>
				{ hasField( '_global_unique_id' ) && (
					<Field
						label={ __(
							'GTIN, UPC, EAN or ISBN',
							'simplified-admin-for-woocommerce'
						) }
						htmlFor="sawc-gtin"
					>
						<input
							id="sawc-gtin"
							className="sawc-input"
							value={ gtin }
							onChange={ ( e ) => setGtin( e.target.value ) }
						/>
					</Field>
				) }
			</div>

			{ manage && (
				<div className="sawc-prow sawc-prow--inline">
					<Check
						label={ __(
							'Allow backorders',
							'simplified-admin-for-woocommerce'
						) }
						checked={ backorders !== '' && backorders !== 'no' }
						onChange={ ( on ) =>
							setBackorders( on ? 'notify' : 'no' )
						}
					/>
					<label className="sawc-pinline" htmlFor="sawc-low-stock">
						{ __(
							'Low stock threshold',
							'simplified-admin-for-woocommerce'
						) }
						<input
							id="sawc-low-stock"
							className="sawc-input sawc-input--tiny"
							type="number"
							min="0"
							step="1"
							value={ low }
							placeholder={
								(
									document.getElementById(
										'_low_stock_amount'
									) as HTMLInputElement | null
								 )?.placeholder?.replace( /\D+/g, '' ) ?? ''
							}
							onChange={ ( e ) => setLow( e.target.value ) }
						/>
					</label>
				</div>
			) }
		</Card>
	);
}
