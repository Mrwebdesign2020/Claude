import { useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { MoneyInput } from '../variations/Inputs';
import { formatMoney } from '../variations/lib/money';
import {
	fromLocal,
	hasField,
	readValue,
	toLocal,
	writeValue,
} from './lib/form';
import { activePrice, badSale, profitAndMargin } from './lib/pricing';
import { Card, Check, Field, useFormValue } from './ui';
import type { BootData } from './types';

type Props = { boot: BootData };

/** Pricing for simple products (screen 09). */
export function PricingCard( { boot }: Props ) {
	const { currency } = boot;
	const local = ( name: string ) =>
		fromLocal( readValue( name ), currency.decimal );

	const [ regular, setRegular ] = useState( () => local( '_regular_price' ) );
	const [ sale, setSale ] = useState( () => local( '_sale_price' ) );
	const [ cost, setCost ] = useState( () => local( '_cogs_value' ) );
	const [ taxStatus, setTaxStatus ] = useFormValue( '_tax_status' );
	const [ taxClass ] = useFormValue( '_tax_class' );
	const [ from, setFrom ] = useFormValue( '_sale_price_dates_from' );
	const [ to, setTo ] = useFormValue( '_sale_price_dates_to' );
	const [ scheduling, setScheduling ] = useState( from !== '' || to !== '' );

	const write =
		( name: string, setter: ( v: string ) => void ) =>
		( value: string ) => {
			setter( value );
			writeValue( name, toLocal( value, currency.decimal ) );
		};

	const hasCost = hasField( '_cogs_value' );
	const result = profitAndMargin( activePrice( regular, sale ), cost );
	const invalidSale = badSale( regular, sale );
	let saleHelp: React.ReactNode = null;
	if ( invalidSale ) {
		saleHelp = (
			<span className="sawc-perror" role="alert">
				{ __(
					'The sale price must be lower than the regular price.',
					'simplified-admin-for-woocommerce'
				) }
			</span>
		);
	} else if ( sale !== '' && regular !== '' ) {
		saleHelp = sprintf(
			/* translators: 1: regular price, 2: sale price. */
			__(
				'Shown as %1$s → %2$s on the product page',
				'simplified-admin-for-woocommerce'
			),
			formatMoney( regular, currency ),
			formatMoney( sale, currency )
		);
	}
	const taxLabel =
		boot.taxes.classes.find( ( c ) => c.slug === taxClass )?.label ??
		__( 'Standard', 'simplified-admin-for-woocommerce' );

	return (
		<Card
			title={ __( 'Pricing', 'simplified-admin-for-woocommerce' ) }
			id="sawc-card-pricing"
		>
			<div className="sawc-pgrid sawc-pgrid--2">
				<Field
					label={ __(
						'Regular price',
						'simplified-admin-for-woocommerce'
					) }
				>
					<MoneyInput
						value={ regular }
						currency={ currency }
						label={ __(
							'Regular price',
							'simplified-admin-for-woocommerce'
						) }
						onChange={ write( '_regular_price', setRegular ) }
					/>
				</Field>
				<Field
					label={ __(
						'Sale price',
						'simplified-admin-for-woocommerce'
					) }
					help={ saleHelp }
				>
					<MoneyInput
						value={ sale }
						currency={ currency }
						label={ __(
							'Sale price',
							'simplified-admin-for-woocommerce'
						) }
						onChange={ write( '_sale_price', setSale ) }
					/>
				</Field>
			</div>

			{ boot.taxes.enabled && (
				<div className="sawc-prow">
					<Check
						label={ sprintf(
							/* translators: %s: tax class, for example "Standard · 21%". */
							__(
								'Taxable · tax class %s',
								'simplified-admin-for-woocommerce'
							),
							taxLabel
						) }
						checked={ taxStatus !== 'none' }
						onChange={ ( on ) =>
							setTaxStatus( on ? 'taxable' : 'none' )
						}
					/>
				</div>
			) }

			{ hasCost && (
				<>
					<hr className="sawc-pdivider" />
					<div className="sawc-pgrid sawc-pgrid--3">
						<Field
							label={ __(
								'Cost of goods',
								'simplified-admin-for-woocommerce'
							) }
							help={ __(
								'Customers won’t see this',
								'simplified-admin-for-woocommerce'
							) }
						>
							<MoneyInput
								value={ cost }
								currency={ currency }
								label={ __(
									'Cost of goods',
									'simplified-admin-for-woocommerce'
								) }
								onChange={ write( '_cogs_value', setCost ) }
							/>
						</Field>
						<Field
							label={ __(
								'Profit',
								'simplified-admin-for-woocommerce'
							) }
						>
							<output className="sawc-preadonly">
								{ result
									? formatMoney( result.profit, currency )
									: '—' }
							</output>
						</Field>
						<Field
							label={ __(
								'Margin',
								'simplified-admin-for-woocommerce'
							) }
						>
							<output className="sawc-preadonly">
								{ result
									? `${ result.margin.replace( '.', currency.decimal ) } %`
									: '—' }
							</output>
						</Field>
					</div>
				</>
			) }

			{ scheduling ? (
				<div className="sawc-pgrid sawc-pgrid--2 sawc-pschedule">
					<Field
						label={ __(
							'Sale starts',
							'simplified-admin-for-woocommerce'
						) }
						htmlFor="sawc-sale-from"
					>
						<input
							id="sawc-sale-from"
							type="date"
							className="sawc-input"
							value={ from }
							onChange={ ( e ) => setFrom( e.target.value ) }
						/>
					</Field>
					<Field
						label={ __(
							'Sale ends',
							'simplified-admin-for-woocommerce'
						) }
						htmlFor="sawc-sale-to"
					>
						<input
							id="sawc-sale-to"
							type="date"
							className="sawc-input"
							value={ to }
							min={ from || undefined }
							onChange={ ( e ) => setTo( e.target.value ) }
						/>
					</Field>
					<button
						type="button"
						className="sawc-link-button"
						onClick={ () => {
							setFrom( '' );
							setTo( '' );
							setScheduling( false );
						} }
					>
						{ __(
							'Remove schedule',
							'simplified-admin-for-woocommerce'
						) }
					</button>
				</div>
			) : (
				<button
					type="button"
					className="sawc-link-button sawc-pcard__more"
					onClick={ () => setScheduling( true ) }
				>
					{ __(
						'Schedule a sale',
						'simplified-admin-for-woocommerce'
					) }
				</button>
			) }
		</Card>
	);
}
