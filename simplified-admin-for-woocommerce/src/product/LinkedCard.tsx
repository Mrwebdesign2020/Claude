import { useCallback, useEffect, useState } from 'react';
import apiFetch from '@wordpress/api-fetch';
import { __, sprintf } from '@wordpress/i18n';
import { Popover } from '../variations/Popover';
import { Close } from '../variations/icons';
import { writeSelected } from './lib/form';
import { Card } from './ui';
import type { LinkedProduct } from './types';

type Props = { productId: number; initial: LinkedProduct[] };

const FIELD = { upsell: 'upsell_ids[]', crosssell: 'crosssell_ids[]' } as const;

/** Upsells (shown on the product page) and cross-sells (shown in the cart). */
export function LinkedCard( { productId, initial }: Props ) {
	const [ items, setItems ] = useState< LinkedProduct[] >( initial );
	const [ adding, setAdding ] = useState( false );
	const [ touched, setTouched ] = useState( false );

	useEffect( () => {
		if ( ! touched ) {
			return;
		}
		( [ 'upsell', 'crosssell' ] as const ).forEach( ( kind ) =>
			writeSelected(
				FIELD[ kind ],
				items
					.filter( ( i ) => i.kind === kind )
					.map( ( i ) => ( {
						value: String( i.id ),
						label: i.name,
					} ) )
			)
		);
	}, [ items, touched ] );

	const change = ( next: LinkedProduct[] ) => {
		setTouched( true );
		setItems( next );
	};
	const close = useCallback( () => setAdding( false ), [] );

	return (
		<Card
			title={ __(
				'Linked products',
				'simplified-admin-for-woocommerce'
			) }
			id="sawc-card-linked"
			action={
				<span className="sawc-plinked__add">
					<button
						type="button"
						className="sawc-link-button"
						aria-expanded={ adding }
						onClick={ () => setAdding( ! adding ) }
					>
						{ __( 'Add', 'simplified-admin-for-woocommerce' ) }
					</button>
					{ adding && (
						<Popover
							label={ __(
								'Link a product',
								'simplified-admin-for-woocommerce'
							) }
							onClose={ close }
							align="end"
						>
							<ProductSearch
								exclude={ [
									productId,
									...items.map( ( i ) => i.id ),
								] }
								onPick={ ( item ) =>
									change( [ ...items, item ] )
								}
							/>
						</Popover>
					) }
				</span>
			}
		>
			{ items.length > 0 ? (
				<ul className="sawc-plinked">
					{ items.map( ( item ) => (
						<li key={ `${ item.kind }-${ item.id }` }>
							{ item.image ? (
								<img src={ item.image } alt="" />
							) : (
								<span className="sawc-plinked__blank" />
							) }
							<span className="sawc-plinked__text">
								<span className="sawc-plinked__name">
									{ item.name }
								</span>
								<span className="sawc-plinked__meta">
									{ [
										item.price,
										item.kind === 'upsell'
											? __(
													'Upsell',
													'simplified-admin-for-woocommerce'
												)
											: __(
													'Cross-sell',
													'simplified-admin-for-woocommerce'
												),
									]
										.filter( Boolean )
										.join( ' · ' ) }
								</span>
							</span>
							<button
								type="button"
								className="sawc-icon-button"
								aria-label={ sprintf(
									/* translators: %s: name of the item to remove, such as a product, category, attribute or value. */
									__(
										'Remove %s',
										'simplified-admin-for-woocommerce'
									),
									item.name
								) }
								onClick={ () =>
									change(
										items.filter(
											( i ) =>
												! (
													i.id === item.id &&
													i.kind === item.kind
												)
										)
									)
								}
							>
								<Close size={ 10 } />
							</button>
						</li>
					) ) }
				</ul>
			) : (
				<p className="sawc-pcard__note">
					{ __(
						'Suggest other products to buy with this one.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }
			<p className="sawc-pcard__note">
				{ __(
					'Upsells on the product page · cross-sells in the cart',
					'simplified-admin-for-woocommerce'
				) }
			</p>
		</Card>
	);
}

type Found = Omit< LinkedProduct, 'kind' >;

function ProductSearch( {
	exclude,
	onPick,
}: {
	exclude: number[];
	onPick: ( item: LinkedProduct ) => void;
} ) {
	const [ text, setText ] = useState( '' );
	const [ results, setResults ] = useState< Found[] | null >( null );
	const excluded = exclude.join( ',' );

	useEffect( () => {
		let cancelled = false;
		const timer = window.setTimeout( () => {
			const params = new URLSearchParams( { search: text.trim() } );
			excluded
				.split( ',' )
				.forEach( ( id ) => params.append( 'exclude[]', id ) );
			apiFetch< Found[] >( {
				path: `/sawc/v1/products/search?${ params.toString() }`,
			} )
				.then( ( found ) => ! cancelled && setResults( found ) )
				.catch( () => ! cancelled && setResults( [] ) );
		}, 200 );
		return () => {
			cancelled = true;
			window.clearTimeout( timer );
		};
	}, [ text, excluded ] );

	return (
		<div className="sawc-plinked-search">
			<input
				className="sawc-input"
				value={ text }
				placeholder={ __(
					'Search products',
					'simplified-admin-for-woocommerce'
				) }
				aria-label={ __(
					'Search products',
					'simplified-admin-for-woocommerce'
				) }
				onChange={ ( e ) => setText( e.target.value ) }
			/>
			{ results === null && (
				<p className="sawc-pcard__note">
					{ __( 'Searching…', 'simplified-admin-for-woocommerce' ) }
				</p>
			) }
			{ results?.length === 0 && (
				<p className="sawc-pcard__note">
					{ __(
						'No products found.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }
			{ !! results?.length && (
				<ul>
					{ results.map( ( item ) => (
						<li key={ item.id }>
							<span className="sawc-plinked__name">
								{ item.name }
							</span>
							<span className="sawc-plinked-search__actions">
								<button
									type="button"
									className="sawc-button sawc-button--secondary sawc-button--small"
									onClick={ () =>
										onPick( { ...item, kind: 'upsell' } )
									}
								>
									{ __(
										'Upsell',
										'simplified-admin-for-woocommerce'
									) }
								</button>
								<button
									type="button"
									className="sawc-button sawc-button--secondary sawc-button--small"
									onClick={ () =>
										onPick( { ...item, kind: 'crosssell' } )
									}
								>
									{ __(
										'Cross-sell',
										'simplified-admin-for-woocommerce'
									) }
								</button>
							</span>
						</li>
					) ) }
				</ul>
			) }
		</div>
	);
}
