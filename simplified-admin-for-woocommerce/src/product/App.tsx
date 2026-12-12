import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { __ } from '@wordpress/i18n';
import { formatMoney } from '../variations/lib/money';
import { AdvancedCard } from './AdvancedCard';
import { GalleryCard } from './GalleryCard';
import { Header } from './Header';
import { InsightsCard } from './InsightsCard';
import { InventoryCard } from './InventoryCard';
import { LinkedCard } from './LinkedCard';
import { PricingCard } from './PricingCard';
import { SaveBar } from './SaveBar';
import { SeoCard, seoStoreDirty } from './SeoCard';
import { ShippingCard } from './ShippingCard';
import { StatusCard, type Target } from './StatusCard';
import { TermsCard } from './TermsCard';
import { VariationsCard } from './VariationsCard';
import { arrangeMoreSettings } from './moreSettings';
import { formFingerprint } from './lib/dirty';
import {
	fromLocal,
	productForm,
	readChecked,
	readValue,
	writeValue,
} from './lib/form';
import { isFuture } from './lib/dates';
import { activePrice } from './lib/pricing';
import { readProductType } from './ui';
import type { BootData } from './types';

type Props = { boot: BootData; header: HTMLElement; side: HTMLElement };

type JQueryish = ( target: unknown ) => { off: ( event: string ) => void };

const initialTarget = ( status: string ): Target => {
	if ( status === 'publish' || status === 'future' ) {
		return 'publish';
	}
	if ( status === 'pending' || status === 'private' ) {
		return status;
	}
	return 'draft';
};

/** Lets the page go without "Leave site?" (after Discard or a link that saves nothing). */
function allowLeaving() {
	window.dispatchEvent( new Event( 'sawc:leave' ) );
	( window as unknown as { jQuery?: JQueryish } )
		.jQuery?.( window )
		.off( 'beforeunload.edit-post' );
	window.onbeforeunload = null;
}

/** How long after the last key press or click a changed field still counts as the person's edit. */
const IDLE_MS = 2000;

export function App( { boot, header, side }: Props ) {
	const [ type, setType ] = useState( readProductType );
	const [ title, setTitle ] = useState( () => readValue( 'post_title' ) );
	const [ target, setTarget ] = useState< Target >( () =>
		initialTarget( boot.status )
	);
	const [ scheduled, setScheduled ] = useState( () =>
		isFuture( {
			aa: readValue( 'aa' ),
			mm: readValue( 'mm' ),
			jj: readValue( 'jj' ),
			hh: readValue( 'hh' ),
			mn: readValue( 'mn' ),
		} )
	);
	const [ wide, setWide ] = useState( false );
	const [ formDirty, setFormDirty ] = useState( false );
	const [ variations, setVariations ] = useState( {
		dirty: false,
		changes: 0,
	} );
	const [ saving, setSaving ] = useState( false );
	const [ tick, setTick ] = useState( 0 );
	const baseline = useRef< string | null >( null );

	const wasPublished =
		boot.status === 'publish' ||
		boot.status === 'future' ||
		boot.status === 'private';
	const variable = type === 'variable';

	// Unsaved changes: the form differs from how it loaded, or an editor has edits.
	useEffect( () => {
		const form = productForm();
		if ( ! form ) {
			return;
		}
		const editorDirty = () =>
			[ 'content', 'excerpt' ].some(
				( id ) =>
					(
						window.tinymce?.get( id ) as
							{ isDirty?: () => boolean } | null | undefined
					 )?.isDirty?.() ?? false
			);
		// Other plugins (SEO scores, for example) keep writing hidden fields while
		// nobody types. A change made while the person has not touched the page for
		// a moment goes into the baseline instead of counting as their edit.
		let lastAct = 0;
		let userDirty = false;
		const check = () => {
			if ( baseline.current === null ) {
				return;
			}
			const now = formFingerprint( form );
			if (
				now !== baseline.current &&
				! userDirty &&
				Date.now() - lastAct > IDLE_MS
			) {
				baseline.current = now;
			}
			userDirty = now !== baseline.current;
			setFormDirty( userDirty || editorDirty() || seoStoreDirty() );
			setTick( ( t ) => t + 1 );
		};
		// WooCommerce's scripts adjust some fields on load; start comparing after
		// them, unless the person already changed something, then from the start.
		const initial = formFingerprint( form );
		let touched = false;
		const onTouch = ( e: Event ) => {
			if ( e.isTrusted ) {
				touched = true;
			}
		};
		const onAct = ( e: Event ) => {
			if ( e.isTrusted ) {
				lastAct = Date.now();
			}
		};
		const start = window.setTimeout( () => {
			baseline.current = touched ? initial : formFingerprint( form );
			check();
		}, 600 );
		const poll = window.setInterval( check, 1500 );
		const acts = [ 'input', 'change', 'keydown', 'pointerdown', 'drop' ];
		acts.forEach( ( name ) =>
			document.addEventListener( name, onAct, true )
		);
		form.addEventListener( 'input', onTouch, true );
		form.addEventListener( 'change', onTouch, true );
		form.addEventListener( 'input', check );
		form.addEventListener( 'change', check );
		return () => {
			window.clearTimeout( start );
			window.clearInterval( poll );
			acts.forEach( ( name ) =>
				document.removeEventListener( name, onAct, true )
			);
			form.removeEventListener( 'input', onTouch, true );
			form.removeEventListener( 'change', onTouch, true );
			form.removeEventListener( 'input', check );
			form.removeEventListener( 'change', check );
		};
	}, [] );

	// The title field, the product type and the variations editor.
	useEffect( () => {
		const titleInput = document.getElementById(
			'title'
		) as HTMLInputElement | null;
		const typeSelect = document.getElementById( 'product-type' );
		const onTitle = () => setTitle( titleInput?.value ?? '' );
		const onType = () => setType( readProductType() );
		const onVariations = ( e: Event ) =>
			setVariations(
				( e as CustomEvent< { dirty: boolean; changes: number } > )
					.detail
			);
		const onFailed = () => setSaving( false );
		titleInput?.addEventListener( 'input', onTitle );
		typeSelect?.addEventListener( 'change', onType );
		window.addEventListener( 'sawc:variations-state', onVariations );
		window.addEventListener( 'sawc:variations-save-failed', onFailed );
		return () => {
			titleInput?.removeEventListener( 'input', onTitle );
			typeSelect?.removeEventListener( 'change', onType );
			window.removeEventListener( 'sawc:variations-state', onVariations );
			window.removeEventListener(
				'sawc:variations-save-failed',
				onFailed
			);
		};
	}, [] );

	useEffect( () => {
		// WooCommerce shows and hides tabs on the type change first.
		const timer = window.setTimeout( () => arrangeMoreSettings( type ), 0 );
		return () => window.clearTimeout( timer );
	}, [ type, tick ] );

	useEffect( () => {
		document.body.classList.toggle( 'sawc-wide', wide );
	}, [ wide ] );

	const save = useCallback( () => {
		setSaving( true );
		let visibility = 'public';
		if ( target === 'private' ) {
			visibility = 'private';
		} else if ( readValue( 'visibility' ) === 'password' ) {
			visibility = 'password';
		}
		writeValue( 'visibility', visibility );

		const publish = document.getElementById(
			'publish'
		) as HTMLInputElement | null;
		const saveDraft = document.getElementById(
			'save-post'
		) as HTMLInputElement | null;
		if ( target === 'draft' || target === 'pending' ) {
			writeValue( 'post_status', target );
			( saveDraft ?? publish )?.click();
		} else {
			publish?.click();
		}
		// If something stops the form (a variation error), let the person try again.
		window.setTimeout( () => setSaving( false ), 15000 );
	}, [ target ] );

	// A draft that has not changed still needs a way to go live.
	const publishNow = useCallback( () => {
		setSaving( true );
		if ( readValue( 'visibility' ) !== 'password' ) {
			writeValue( 'visibility', 'public' );
		}
		document.getElementById( 'publish' )?.click();
		window.setTimeout( () => setSaving( false ), 15000 );
	}, [] );

	const discard = useCallback( () => {
		allowLeaving();
		window.location.reload();
	}, [] );

	const saveLabel = useMemo( () => {
		if ( target === 'publish' && ! wasPublished ) {
			return scheduled
				? __( 'Schedule', 'simplified-admin-for-woocommerce' )
				: __( 'Publish', 'simplified-admin-for-woocommerce' );
		}
		if ( target === 'draft' && ! wasPublished ) {
			return __( 'Save draft', 'simplified-admin-for-woocommerce' );
		}
		if ( target === 'pending' && ! boot.canPublish ) {
			return __(
				'Submit for review',
				'simplified-admin-for-woocommerce'
			);
		}
		return __( 'Update', 'simplified-admin-for-woocommerce' );
	}, [ target, wasPublished, scheduled, boot.canPublish ] );

	const priceLine = useMemo( () => {
		void tick;
		if ( variable ) {
			return boot.priceText;
		}
		const price = activePrice(
			fromLocal( readValue( '_regular_price' ), boot.currency.decimal ),
			fromLocal( readValue( '_sale_price' ), boot.currency.decimal )
		);
		if ( ! price ) {
			return '';
		}
		const managed = readChecked( '_manage_stock' );
		const status = readValue( '_stock_status' );
		const stock =
			( managed && Number( readValue( '_stock' ) ) <= 0 ) ||
			( ! managed && status === 'outofstock' )
				? __( 'Out of stock', 'simplified-admin-for-woocommerce' )
				: __( 'In stock', 'simplified-admin-for-woocommerce' );
		return `${ formatMoney( price, boot.currency ) } · ${ stock }`;
	}, [ tick, variable, boot.priceText, boot.currency ] );

	const dirty =
		formDirty || variations.dirty || ( boot.isNew && title.trim() !== '' );

	return (
		<>
			{ createPortal(
				<>
					{ ( dirty || saving ) && (
						<SaveBar
							variationChanges={ variations.changes }
							saving={ saving }
							label={ saveLabel }
							onDiscard={ discard }
							onSave={ save }
						/>
					) }
					<Header
						boot={ boot }
						title={ title }
						onLeave={ allowLeaving }
						onPublish={
							! dirty &&
							! saving &&
							! wasPublished &&
							! boot.isNew &&
							boot.canPublish
								? publishNow
								: undefined
						}
						publishLabel={
							scheduled
								? __(
										'Schedule',
										'simplified-admin-for-woocommerce'
									)
								: __(
										'Publish',
										'simplified-admin-for-woocommerce'
									)
						}
					/>
				</>,
				header
			) }

			<div className="sawc-pcards">
				<GalleryCard initial={ boot.images } variable={ variable } />
				{ ! variable && <PricingCard boot={ boot } /> }
				{ ! variable && <InventoryCard /> }
				<VariationsCard
					variable={ variable }
					wide={ wide }
					onWide={ setWide }
					classicUrl={ boot.variationsClassicUrl }
				/>
				<ShippingCard
					shipping={ boot.shipping }
					simple={ ! variable }
				/>
				<SeoCard
					boot={ boot }
					title={ title }
					priceLine={ priceLine }
				/>
			</div>

			{ createPortal(
				<div className="sawc-pcards sawc-pcards--side">
					<StatusCard
						target={ target }
						onTarget={ setTarget }
						canPublish={ boot.canPublish }
						wasPublished={ wasPublished }
						isNew={ boot.isNew }
						onScheduled={ setScheduled }
					/>
					<TermsCard />
					{ boot.analytics && (
						<InsightsCard
							productId={ boot.productId }
							currency={ boot.currency }
						/>
					) }
					<LinkedCard
						productId={ boot.productId }
						initial={ boot.linked }
					/>
					<AdvancedCard boot={ boot } />
				</div>,
				side
			) }
		</>
	);
}
