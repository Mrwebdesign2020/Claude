import { useEffect, useRef, useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import {
	closeBoxes,
	openBox,
	orderActions,
	save,
	setField,
	watchForm,
} from './native';
import { ItemsCard, NotesCard, PaymentCard } from './MainCards';
import {
	AttributionCard,
	CustomerCard,
	CustomerNoteCard,
	StatusCard,
} from './SideCards';
import { Pill } from './ui';
import type { BootData } from './types';

const DONE = [ 'wc-completed', 'wc-cancelled', 'wc-refunded', 'wc-failed' ];

/** "Order actions" menu: WooCommerce's and plugins' actions, run on save. */
function ActionsMenu() {
	const [ open, setOpen ] = useState( false );
	const ref = useRef< HTMLDivElement >( null );
	const actions = orderActions();

	useEffect( () => {
		if ( ! open ) {
			return;
		}
		const close = ( e: MouseEvent | KeyboardEvent ) => {
			if (
				( e instanceof KeyboardEvent && e.key === 'Escape' ) ||
				( e instanceof MouseEvent &&
					! ref.current?.contains( e.target as Node ) )
			) {
				setOpen( false );
			}
		};
		document.addEventListener( 'mousedown', close );
		document.addEventListener( 'keydown', close );
		return () => {
			document.removeEventListener( 'mousedown', close );
			document.removeEventListener( 'keydown', close );
		};
	}, [ open ] );

	if ( ! actions.length ) {
		return null;
	}
	return (
		<div className="sawc-omenu" ref={ ref }>
			<button
				type="button"
				className="sawc-button sawc-button--secondary"
				aria-expanded={ open }
				aria-haspopup="menu"
				onClick={ () => setOpen( ! open ) }
			>
				{ __( 'Order actions', 'simplified-admin-for-woocommerce' ) }
			</button>
			{ open && (
				<ul className="sawc-omenu__list" role="menu">
					{ actions.map( ( action ) => (
						<li key={ action.value } role="none">
							<button
								type="button"
								role="menuitem"
								onClick={ () => {
									setField(
										'select[name="wc_order_action"]',
										action.value
									);
									save();
								} }
							>
								{ action.label }
							</button>
						</li>
					) ) }
				</ul>
			) }
		</div>
	);
}

/** "Print" menu: the invoice and packing slip from a PDF plugin. */
function PrintMenu( { links }: { links: BootData[ 'printLinks' ] } ) {
	const [ open, setOpen ] = useState( false );
	const ref = useRef< HTMLDivElement >( null );

	useEffect( () => {
		if ( ! open ) {
			return;
		}
		const close = ( e: MouseEvent | KeyboardEvent ) => {
			if (
				( e instanceof KeyboardEvent && e.key === 'Escape' ) ||
				( e instanceof MouseEvent &&
					! ref.current?.contains( e.target as Node ) )
			) {
				setOpen( false );
			}
		};
		document.addEventListener( 'mousedown', close );
		document.addEventListener( 'keydown', close );
		return () => {
			document.removeEventListener( 'mousedown', close );
			document.removeEventListener( 'keydown', close );
		};
	}, [ open ] );

	if ( ! Array.isArray( links ) || ! links.length ) {
		return null;
	}
	if ( links.length === 1 ) {
		return (
			<a
				className="sawc-button sawc-button--tertiary"
				href={ links[ 0 ].url }
				target="_blank"
				rel="noreferrer"
			>
				{ links[ 0 ].label }
			</a>
		);
	}
	return (
		<div className="sawc-omenu sawc-omenu--print" ref={ ref }>
			<button
				type="button"
				className="sawc-button sawc-button--tertiary"
				aria-expanded={ open }
				aria-haspopup="menu"
				onClick={ () => setOpen( ! open ) }
			>
				{ __( 'Print', 'simplified-admin-for-woocommerce' ) }
				<span className="sawc-omenu__caret" aria-hidden="true" />
			</button>
			{ open && (
				<ul className="sawc-omenu__list" role="menu">
					{ links.map( ( link ) => (
						<li key={ link.type } role="none">
							<a
								role="menuitem"
								href={ link.url }
								target="_blank"
								rel="noreferrer"
								onClick={ () => setOpen( false ) }
							>
								{ link.label }
							</a>
						</li>
					) ) }
				</ul>
			) }
		</div>
	);
}

export function App( { boot }: { boot: BootData } ) {
	const [ dirty, setDirty ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ native, setNative ] = useState( false );

	useEffect( () => watchForm( () => setDirty( true ) ), [] );

	// The full order form opens from several places; follow the body class.
	useEffect( () => {
		const observer = new window.MutationObserver( () =>
			setNative( document.body.classList.contains( 'sawc-order-native' ) )
		);
		observer.observe( document.body, {
			attributes: true,
			attributeFilter: [ 'class' ],
		} );
		return () => observer.disconnect();
	}, [] );

	const submit = () => {
		setSaving( true );
		save();
	};

	const complete = () => {
		setField( '#order_status', 'wc-completed' );
		submit();
	};

	return (
		<>
			{ dirty && (
				<div
					className="sawc-osavebar"
					role="region"
					aria-label={ __(
						'Unsaved changes',
						'simplified-admin-for-woocommerce'
					) }
				>
					<span>
						{ __(
							'Unsaved order changes',
							'simplified-admin-for-woocommerce'
						) }
					</span>
					<span className="sawc-osavebar__actions">
						<button
							type="button"
							className="sawc-button sawc-button--secondary"
							disabled={ saving }
							onClick={ () => window.location.reload() }
						>
							{ __(
								'Discard',
								'simplified-admin-for-woocommerce'
							) }
						</button>
						<button
							type="button"
							className="sawc-button sawc-button--primary"
							disabled={ saving }
							onClick={ submit }
						>
							{ saving
								? __(
										'Saving…',
										'simplified-admin-for-woocommerce'
									)
								: __(
										'Save',
										'simplified-admin-for-woocommerce'
									) }
						</button>
					</span>
				</div>
			) }

			<header className="sawc-oheader">
				{ native ? (
					<button
						type="button"
						className="sawc-oback"
						onClick={ closeBoxes }
						aria-label={ __(
							'Back to the order summary',
							'simplified-admin-for-woocommerce'
						) }
					>
						<span aria-hidden="true">‹</span>
					</button>
				) : (
					<a
						className="sawc-oback"
						href={ boot.listUrl }
						aria-label={ __(
							'Back to Orders',
							'simplified-admin-for-woocommerce'
						) }
					>
						<span aria-hidden="true">‹</span>
					</a>
				) }
				<div className="sawc-oheader__text">
					<h1 className="sawc-oheader__title">
						{ sprintf(
							/* translators: %s: order number. */
							__(
								'Order #%s',
								'simplified-admin-for-woocommerce'
							),
							boot.number
						) }
						<Pill tone={ boot.statusTone }>
							{ boot.statusLabel }
						</Pill>
						<Pill tone={ boot.payment.tone }>
							{ boot.payment.label }
						</Pill>
					</h1>
					{ boot.subtitle && (
						<p className="sawc-oheader__sub">{ boot.subtitle }</p>
					) }
				</div>
				<div className="sawc-oheader__actions">
					{ native ? (
						<button
							type="button"
							className="sawc-button sawc-button--secondary"
							onClick={ closeBoxes }
						>
							{ __(
								'Back to summary',
								'simplified-admin-for-woocommerce'
							) }
						</button>
					) : (
						<>
							{ boot.canRefund && (
								<button
									type="button"
									className="sawc-button sawc-button--tertiary"
									onClick={ () =>
										openBox(
											'woocommerce-order-items',
											'button.refund-items'
										)
									}
								>
									{ __(
										'Refund',
										'simplified-admin-for-woocommerce'
									) }
								</button>
							) }
							<PrintMenu links={ boot.printLinks } />
							<ActionsMenu />
							{ ! DONE.includes( boot.status ) && (
								<button
									type="button"
									className="sawc-button sawc-button--primary"
									disabled={ saving }
									onClick={ complete }
								>
									{ __(
										'Mark as completed',
										'simplified-admin-for-woocommerce'
									) }
								</button>
							) }
						</>
					) }
				</div>
			</header>

			{ ! native && (
				<div className="sawc-olayout">
					<div className="sawc-olayout__main">
						<ItemsCard boot={ boot } />
						<PaymentCard boot={ boot } />
						<NotesCard boot={ boot } />
					</div>
					<div className="sawc-olayout__side">
						<CustomerCard boot={ boot } />
						{ boot.note && <CustomerNoteCard note={ boot.note } /> }
						<StatusCard
							boot={ boot }
							onChange={ () => setDirty( true ) }
						/>
						{ boot.attribution.length > 0 && (
							<AttributionCard boot={ boot } />
						) }
						<p className="sawc-omore">
							<button
								type="button"
								className="sawc-olink"
								onClick={ () =>
									openBox( 'woocommerce-order-data' )
								}
							>
								{ __(
									'All order fields',
									'simplified-admin-for-woocommerce'
								) }
							</button>
							<span aria-hidden="true">·</span>
							<a className="sawc-olink" href={ boot.classicUrl }>
								{ __(
									'Classic order screen',
									'simplified-admin-for-woocommerce'
								) }
							</a>
						</p>
					</div>
				</div>
			) }
		</>
	);
}
