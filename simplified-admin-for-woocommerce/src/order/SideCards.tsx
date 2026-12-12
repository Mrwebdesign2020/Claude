import { useState } from 'react';
import { __ } from '@wordpress/i18n';
import { openBox, setField } from './native';
import { Card, CopyButton } from './ui';
import type { BootData } from './types';

const BILLING = '.order_data_column:nth-child(2) a.edit_address';
const SHIPPING = '.order_data_column:nth-child(3) a.edit_address';

function EditButton( { click, label }: { click: string; label: string } ) {
	return (
		<button
			type="button"
			className="sawc-olink"
			aria-label={ label }
			onClick={ () => openBox( 'woocommerce-order-data', click ) }
		>
			{ __( 'Edit', 'simplified-admin-for-woocommerce' ) }
		</button>
	);
}

export function CustomerCard( { boot }: { boot: BootData } ) {
	const { customer, addresses } = boot;
	return (
		<Card
			id="sawc-order-customer"
			title={ __( 'Customer', 'simplified-admin-for-woocommerce' ) }
			action={
				<EditButton
					click={ BILLING }
					label={ __(
						'Edit customer details',
						'simplified-admin-for-woocommerce'
					) }
				/>
			}
		>
			<div className="sawc-ocustomer">
				{ customer.url ? (
					<a className="sawc-ocustomer__name" href={ customer.url }>
						{ customer.name }
					</a>
				) : (
					<span className="sawc-ocustomer__name">
						{ customer.name }
					</span>
				) }
				<span className="sawc-ocustomer__meta">{ customer.meta }</span>
				{ customer.email && (
					<a
						className="sawc-ocontact is-email"
						href={ `mailto:${ customer.email }` }
					>
						{ customer.email }
					</a>
				) }
				{ customer.phone && (
					<a
						className="sawc-ocontact is-phone"
						href={ `tel:${ customer.phone.replace( /[^\d+]/g, '' ) }` }
					>
						{ customer.phone }
					</a>
				) }
			</div>

			<div className="sawc-osection">
				<div className="sawc-osection__header">
					<h3>
						{ __(
							'Shipping address',
							'simplified-admin-for-woocommerce'
						) }
					</h3>
					<span className="sawc-osection__actions">
						{ addresses.shipping.length > 0 && (
							<CopyButton
								text={ addresses.shipping.join( '\n' ) }
								label={ __(
									'Copy',
									'simplified-admin-for-woocommerce'
								) }
							/>
						) }
						<EditButton
							click={ SHIPPING }
							label={ __(
								'Edit shipping address',
								'simplified-admin-for-woocommerce'
							) }
						/>
					</span>
				</div>
				{ addresses.shipping.length > 0 ? (
					<address className="sawc-oaddress">
						{ addresses.shipping.map( ( line, i ) => (
							<span key={ i }>{ line }</span>
						) ) }
					</address>
				) : (
					<p className="sawc-omuted">
						{ __(
							'No shipping address',
							'simplified-admin-for-woocommerce'
						) }
					</p>
				) }
			</div>

			<div className="sawc-osection">
				<div className="sawc-osection__header">
					<h3>
						{ __(
							'Billing address',
							'simplified-admin-for-woocommerce'
						) }
					</h3>
					<EditButton
						click={ BILLING }
						label={ __(
							'Edit billing address',
							'simplified-admin-for-woocommerce'
						) }
					/>
				</div>
				{ addresses.same && (
					<p className="sawc-omuted">
						{ __(
							'Same as shipping address',
							'simplified-admin-for-woocommerce'
						) }
					</p>
				) }
				{ ! addresses.same && addresses.billing.length > 0 && (
					<address className="sawc-oaddress">
						{ addresses.billing.map( ( line, i ) => (
							<span key={ i }>{ line }</span>
						) ) }
					</address>
				) }
				{ ! addresses.same && addresses.billing.length === 0 && (
					<p className="sawc-omuted">
						{ __(
							'No billing address',
							'simplified-admin-for-woocommerce'
						) }
					</p>
				) }
			</div>
		</Card>
	);
}

export function CustomerNoteCard( { note }: { note: string } ) {
	return (
		<Card
			id="sawc-order-customer-note"
			title={ __(
				'Customer provided note',
				'simplified-admin-for-woocommerce'
			) }
		>
			<blockquote className="sawc-oquote">{ note }</blockquote>
		</Card>
	);
}

type StatusProps = {
	boot: BootData;
	onChange: () => void;
};

export function StatusCard( { boot, onChange }: StatusProps ) {
	const [ status, setStatus ] = useState( boot.status );
	const [ date, setDate ] = useState( boot.created?.date ?? '' );
	const [ time, setTime ] = useState( boot.created?.time ?? '' );

	return (
		<Card
			id="sawc-order-status"
			title={ __( 'Status & date', 'simplified-admin-for-woocommerce' ) }
		>
			<div className="sawc-ofield">
				<label htmlFor="sawc-order-status-select">
					{ __( 'Status', 'simplified-admin-for-woocommerce' ) }
				</label>
				<select
					id="sawc-order-status-select"
					value={ status }
					onChange={ ( e ) => {
						setStatus( e.target.value );
						setField( '#order_status', e.target.value );
						onChange();
					} }
				>
					{ boot.statuses.map( ( s ) => (
						<option key={ s.value } value={ s.value }>
							{ s.label }
						</option>
					) ) }
				</select>
			</div>
			<div className="sawc-ofield">
				<label htmlFor="sawc-order-date">
					{ __( 'Date created', 'simplified-admin-for-woocommerce' ) }
				</label>
				<div className="sawc-ofield__row">
					<input
						id="sawc-order-date"
						type="date"
						value={ date }
						onChange={ ( e ) => {
							setDate( e.target.value );
							setField(
								'input[name="order_date"]',
								e.target.value
							);
							onChange();
						} }
					/>
					<input
						type="time"
						aria-label={ __(
							'Time created',
							'simplified-admin-for-woocommerce'
						) }
						value={ time }
						onChange={ ( e ) => {
							const [ h = '', m = '' ] =
								e.target.value.split( ':' );
							setTime( e.target.value );
							setField( 'input[name="order_date_hour"]', h );
							setField( 'input[name="order_date_minute"]', m );
							onChange();
						} }
					/>
				</div>
			</div>
		</Card>
	);
}

export function AttributionCard( { boot }: { boot: BootData } ) {
	return (
		<Card
			id="sawc-order-attribution"
			title={ __(
				'Order attribution',
				'simplified-admin-for-woocommerce'
			) }
		>
			<dl className="sawc-ototals">
				{ boot.attribution.map( ( row ) => (
					<div className="sawc-ototals__row" key={ row.label }>
						<dt>{ row.label }</dt>
						<dd>{ row.value }</dd>
					</div>
				) ) }
			</dl>
		</Card>
	);
}
