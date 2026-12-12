import { useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { openBox } from './native';
import { Card, CopyButton, Money, Pill } from './ui';
import type { BootData, Note } from './types';

export function ItemsCard( { boot }: { boot: BootData } ) {
	const { method, toShip } = boot.shipping;
	let pill = null;
	if ( toShip ) {
		pill = (
			<Pill tone="warning">
				{ method
					? sprintf(
							/* translators: %s: shipping method, for example PostNL Standard. */
							__(
								'To ship · %s',
								'simplified-admin-for-woocommerce'
							),
							method
						)
					: __( 'To ship', 'simplified-admin-for-woocommerce' ) }
			</Pill>
		);
	} else if ( method ) {
		pill = <Pill tone="neutral">{ method }</Pill>;
	}
	return (
		<Card
			id="sawc-order-items"
			title={ __( 'Items', 'simplified-admin-for-woocommerce' ) }
			action={ pill }
		>
			<ul className="sawc-oitems">
				{ boot.items.map( ( item ) => (
					<li className="sawc-oitem" key={ item.id }>
						{ item.image ? (
							<img
								className="sawc-oitem__image"
								src={ item.image }
								alt=""
								width={ 48 }
								height={ 48 }
							/>
						) : (
							<span className="sawc-oitem__image is-empty" />
						) }
						<div className="sawc-oitem__body">
							{ item.url ? (
								<a
									className="sawc-oitem__name"
									href={ item.url }
								>
									{ item.name }
								</a>
							) : (
								<span className="sawc-oitem__name">
									{ item.name }
								</span>
							) }
							{ item.details && (
								<span className="sawc-oitem__meta">
									{ item.details }
								</span>
							) }
							{ item.sku && (
								<span className="sawc-oitem__meta">
									{ sprintf(
										/* translators: %s: product SKU. */
										__(
											'SKU: %s',
											'simplified-admin-for-woocommerce'
										),
										item.sku
									) }
								</span>
							) }
							{ item.refunded > 0 && (
								<span className="sawc-oitem__refunded">
									{ sprintf(
										/* translators: %d: refunded quantity. */
										__(
											'%d refunded',
											'simplified-admin-for-woocommerce'
										),
										item.refunded
									) }
								</span>
							) }
						</div>
						<span className="sawc-oitem__price">
							<Money html={ item.price } /> × { item.qty }
						</span>
						<span className="sawc-oitem__total">
							<Money html={ item.total } />
						</span>
					</li>
				) ) }
			</ul>
			{ boot.editable && (
				<footer className="sawc-ocard__footer">
					<button
						type="button"
						className="sawc-olink"
						onClick={ () => openBox( 'woocommerce-order-items' ) }
					>
						{ __(
							'Edit items',
							'simplified-admin-for-woocommerce'
						) }
					</button>
					<span aria-hidden="true">·</span>
					<button
						type="button"
						className="sawc-olink"
						onClick={ () =>
							openBox(
								'woocommerce-order-items',
								'button.add-coupon'
							)
						}
					>
						{ __(
							'Add coupon',
							'simplified-admin-for-woocommerce'
						) }
					</button>
				</footer>
			) }
		</Card>
	);
}

export function PaymentCard( { boot }: { boot: BootData } ) {
	return (
		<Card
			id="sawc-order-payment"
			title={ __( 'Payment', 'simplified-admin-for-woocommerce' ) }
			action={
				<Pill tone={ boot.payment.tone }>{ boot.payment.label }</Pill>
			}
		>
			<dl className="sawc-ototals">
				{ boot.totals.map( ( row ) => (
					<div
						key={ row.key }
						className={ `sawc-ototals__row is-${ row.key.replace( /_/g, '-' ) }` }
					>
						<dt>{ row.label }</dt>
						<dd>
							<Money html={ row.value } />
						</dd>
					</div>
				) ) }
			</dl>
			{ boot.paidBy && (
				<div className="sawc-opaid">
					<div className="sawc-ototals__row">
						<span>
							{ boot.paidBy.method
								? sprintf(
										/* translators: %s: payment method, for example iDEAL. */
										__(
											'Paid by customer · %s',
											'simplified-admin-for-woocommerce'
										),
										boot.paidBy.method
									)
								: __(
										'Paid by customer',
										'simplified-admin-for-woocommerce'
									) }
						</span>
						<Money html={ boot.paidBy.amount } />
					</div>
					{ boot.transaction && (
						<p className="sawc-otransaction">
							{ sprintf(
								/* translators: %s: transaction ID of the payment provider. */
								__(
									'Transaction ID: %s',
									'simplified-admin-for-woocommerce'
								),
								boot.transaction
							) }{ ' ' }
							<CopyButton
								text={ boot.transaction }
								label={
									<span className="screen-reader-text">
										{ __(
											'Copy transaction ID',
											'simplified-admin-for-woocommerce'
										) }
									</span>
								}
								className="sawc-ocopy"
							/>
						</p>
					) }
				</div>
			) }
		</Card>
	);
}

export function NotesCard( { boot }: { boot: BootData } ) {
	const [ notes, setNotes ] = useState< Note[] >( boot.notes );
	const [ text, setText ] = useState( '' );
	const [ type, setType ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );

	const add = async () => {
		if ( ! text.trim() ) {
			return;
		}
		setBusy( true );
		setError( '' );
		const body = new URLSearchParams( {
			action: 'woocommerce_add_order_note',
			post_id: String( boot.id ),
			note: text,
			note_type: type,
			security: boot.noteNonce,
		} );
		try {
			const response = await window.fetch( boot.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body,
			} );
			const html = await response.text();
			const doc = new window.DOMParser().parseFromString(
				html,
				'text/html'
			);
			const li = doc.querySelector( 'li[rel]' );
			if ( ! response.ok || ! li ) {
				throw new Error( 'note' );
			}
			setNotes( ( list ) => [
				{
					id: Number( li.getAttribute( 'rel' ) ),
					type: type === 'customer' ? 'customer' : 'private',
					content: li.querySelector( '.note_body' )?.innerHTML ?? '',
					date: boot.now,
					meta:
						type === 'customer'
							? __(
									'Note to customer',
									'simplified-admin-for-woocommerce'
								)
							: __(
									'Private note',
									'simplified-admin-for-woocommerce'
								),
				},
				...list,
			] );
			setText( '' );
		} catch {
			setError(
				__(
					'The note could not be added. Try again.',
					'simplified-admin-for-woocommerce'
				)
			);
		}
		setBusy( false );
	};

	return (
		<Card
			id="sawc-order-notes"
			title={ __( 'Order notes', 'simplified-admin-for-woocommerce' ) }
		>
			<div className="sawc-onote-add">
				<label className="screen-reader-text" htmlFor="sawc-note-text">
					{ __( 'Add a note', 'simplified-admin-for-woocommerce' ) }
				</label>
				<textarea
					id="sawc-note-text"
					rows={ 2 }
					value={ text }
					placeholder={ __(
						'Add a note…',
						'simplified-admin-for-woocommerce'
					) }
					onChange={ ( e ) => setText( e.target.value ) }
				/>
				<div className="sawc-onote-add__bar">
					<select
						value={ type }
						aria-label={ __(
							'Note type',
							'simplified-admin-for-woocommerce'
						) }
						onChange={ ( e ) => setType( e.target.value ) }
					>
						<option value="">
							{ __(
								'Private note',
								'simplified-admin-for-woocommerce'
							) }
						</option>
						<option value="customer">
							{ __(
								'Note to customer',
								'simplified-admin-for-woocommerce'
							) }
						</option>
					</select>
					<button
						type="button"
						className="sawc-button sawc-button--secondary"
						disabled={ busy || ! text.trim() }
						onClick={ add }
					>
						{ busy
							? __(
									'Adding…',
									'simplified-admin-for-woocommerce'
								)
							: __(
									'Add note',
									'simplified-admin-for-woocommerce'
								) }
					</button>
				</div>
				{ type === 'customer' && (
					<p className="sawc-onote-add__help">
						{ __(
							'The customer gets this note by email.',
							'simplified-admin-for-woocommerce'
						) }
					</p>
				) }
				{ error && (
					<p className="sawc-onote-add__error" role="alert">
						{ error }
					</p>
				) }
			</div>
			{ notes.length > 0 && (
				<ol className="sawc-otimeline">
					{ notes.map( ( note ) => (
						<li
							key={ note.id }
							className={ `sawc-otimeline__item is-${ note.type }` }
						>
							<div
								className="sawc-otimeline__content"

								dangerouslySetInnerHTML={ {
									__html: note.content,
								} }
							/>
							<p className="sawc-otimeline__meta">
								{ note.date } · { note.meta }
							</p>
						</li>
					) ) }
				</ol>
			) }
		</Card>
	);
}
