import { useState, type ReactNode } from 'react';
import { __ } from '@wordpress/i18n';
import { Chevron } from '../variations/icons';
import { hasField } from './lib/form';
import { Card, Check, useFormChecked, useFormValue } from './ui';
import type { BootData } from './types';

type RowProps = {
	id: string;
	label: string;
	value: string;
	open: boolean;
	onToggle: () => void;
	children: ReactNode;
};

function Row( { id, label, value, open, onToggle, children }: RowProps ) {
	return (
		<li className={ `sawc-padv${ open ? ' is-open' : '' }` }>
			<button
				type="button"
				className="sawc-padv__row"
				aria-expanded={ open }
				aria-controls={ id }
				onClick={ onToggle }
			>
				<span>{ label }</span>
				<span className="sawc-padv__value">{ value }</span>
				<Chevron />
			</button>
			{ open && (
				<div className="sawc-padv__body" id={ id }>
					{ children }
				</div>
			) }
		</li>
	);
}

/** Reviews, purchase note, tax class and menu order. */
export function AdvancedCard( { boot }: { boot: BootData } ) {
	const [ open, setOpen ] = useState< string | null >( null );
	const [ reviews, setReviews ] = useFormChecked( 'comment_status' );
	const [ note, setNote ] = useFormValue( '_purchase_note' );
	const [ taxClass, setTaxClass ] = useFormValue( '_tax_class' );
	const [ order, setOrder ] = useFormValue( 'menu_order' );
	const toggle = ( key: string ) => () =>
		setOpen( open === key ? null : key );

	return (
		<Card
			title={ __( 'Advanced', 'simplified-admin-for-woocommerce' ) }
			id="sawc-card-advanced"
		>
			<ul className="sawc-padv-list">
				{ hasField( 'comment_status' ) && (
					<Row
						id="sawc-adv-reviews"
						label={ __(
							'Enable reviews',
							'simplified-admin-for-woocommerce'
						) }
						value={
							reviews
								? __( 'On', 'simplified-admin-for-woocommerce' )
								: __(
										'Off',
										'simplified-admin-for-woocommerce'
									)
						}
						open={ open === 'reviews' }
						onToggle={ toggle( 'reviews' ) }
					>
						<Check
							label={ __(
								'Customers can review this product',
								'simplified-admin-for-woocommerce'
							) }
							checked={ reviews }
							onChange={ setReviews }
						/>
					</Row>
				) }
				<Row
					id="sawc-adv-note"
					label={ __(
						'Purchase note',
						'simplified-admin-for-woocommerce'
					) }
					value={
						note
							? note.slice( 0, 18 ) +
								( note.length > 18 ? '…' : '' )
							: '—'
					}
					open={ open === 'note' }
					onToggle={ toggle( 'note' ) }
				>
					<textarea
						className="sawc-input sawc-textarea"
						rows={ 3 }
						value={ note }
						aria-label={ __(
							'Purchase note',
							'simplified-admin-for-woocommerce'
						) }
						onChange={ ( e ) => setNote( e.target.value ) }
					/>
					<p className="sawc-pfield__help">
						{ __(
							'Sent to the customer after they buy this product.',
							'simplified-admin-for-woocommerce'
						) }
					</p>
				</Row>
				{ boot.taxes.enabled && hasField( '_tax_class' ) && (
					<Row
						id="sawc-adv-tax"
						label={ __(
							'Tax class',
							'simplified-admin-for-woocommerce'
						) }
						value={
							boot.taxes.classes.find(
								( c ) => c.slug === taxClass
							)?.label ?? taxClass
						}
						open={ open === 'tax' }
						onToggle={ toggle( 'tax' ) }
					>
						<select
							className="sawc-input"
							value={ taxClass }
							aria-label={ __(
								'Tax class',
								'simplified-admin-for-woocommerce'
							) }
							onChange={ ( e ) => setTaxClass( e.target.value ) }
						>
							{ boot.taxes.classes.map( ( c ) => (
								<option key={ c.slug } value={ c.slug }>
									{ c.label }
								</option>
							) ) }
						</select>
					</Row>
				) }
				<Row
					id="sawc-adv-order"
					label={ __(
						'Menu order',
						'simplified-admin-for-woocommerce'
					) }
					value={ order || '0' }
					open={ open === 'order' }
					onToggle={ toggle( 'order' ) }
				>
					<input
						className="sawc-input sawc-input--short"
						type="number"
						step="1"
						value={ order }
						aria-label={ __(
							'Menu order',
							'simplified-admin-for-woocommerce'
						) }
						onChange={ ( e ) => setOrder( e.target.value ) }
					/>
					<p className="sawc-pfield__help">
						{ __(
							'Lower numbers come first when the shop is sorted by “Default sorting”.',
							'simplified-admin-for-woocommerce'
						) }
					</p>
				</Row>
			</ul>
		</Card>
	);
}
