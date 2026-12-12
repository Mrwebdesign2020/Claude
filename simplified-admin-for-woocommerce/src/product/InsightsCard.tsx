import { useEffect, useMemo, useState } from 'react';
import apiFetch from '@wordpress/api-fetch';
import { __, _n, sprintf } from '@wordpress/i18n';
import { formatMoney } from '../variations/lib/money';
import { Card } from './ui';
import type { Currency } from './types';

type Stats = {
	totals: { items_sold: number; net_revenue: number; orders_count: number };
	intervals: {
		interval: string;
		date_start: string;
		subtotals: { items_sold: number };
	}[];
};

const DAYS = [ 7, 30, 90 ];

const day = ( date: Date ) => date.toISOString().slice( 0, 10 );

type Props = { productId: number; currency: Currency };

/** Units sold, sales and orders from WooCommerce Analytics, with a daily sparkline. */
export function InsightsCard( { productId, currency }: Props ) {
	const [ days, setDays ] = useState( 30 );
	const [ stats, setStats ] = useState< Stats | null >( null );
	const [ failed, setFailed ] = useState( false );

	useEffect( () => {
		let cancelled = false;
		const before = new Date();
		const after = new Date( before.getTime() - ( days - 1 ) * 86400000 );
		setStats( null );
		setFailed( false );
		apiFetch< Stats >( {
			path:
				`/wc-analytics/reports/products/stats?products=${ productId }&interval=day&per_page=100` +
				`&after=${ day( after ) }T00:00:00&before=${ day( before ) }T23:59:59` +
				'&fields[0]=items_sold&fields[1]=net_revenue&fields[2]=orders_count',
		} )
			.then( ( result ) => ! cancelled && setStats( result ) )
			.catch( () => ! cancelled && setFailed( true ) );
		return () => {
			cancelled = true;
		};
	}, [ productId, days ] );

	return (
		<Card
			title={ __( 'Insights', 'simplified-admin-for-woocommerce' ) }
			id="sawc-card-insights"
			action={
				<>
					<label
						className="screen-reader-text"
						htmlFor="sawc-insights-days"
					>
						{ __( 'Period', 'simplified-admin-for-woocommerce' ) }
					</label>
					<select
						id="sawc-insights-days"
						className="sawc-pinsights__period"
						value={ days }
						onChange={ ( e ) =>
							setDays( Number( e.target.value ) )
						}
					>
						{ DAYS.map( ( d ) => (
							<option key={ d } value={ d }>
								{ sprintf(
									/* translators: %d: number of days. */
									__(
										'Last %d days',
										'simplified-admin-for-woocommerce'
									),
									d
								) }
							</option>
						) ) }
					</select>
				</>
			}
		>
			{ failed && (
				<p className="sawc-pcard__note">
					{ __(
						'Insights are not available. They need WooCommerce Analytics.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }
			{ ! failed && (
				<>
					<dl
						className={ `sawc-pinsights${ stats ? '' : ' is-loading' }` }
						aria-busy={ ! stats }
					>
						<div>
							<dt>
								{ __(
									'sold',
									'simplified-admin-for-woocommerce'
								) }
							</dt>
							<dd>
								{ stats
									? stats.totals.items_sold.toLocaleString()
									: '—' }
							</dd>
						</div>
						<div>
							<dt>
								{ __(
									'sales',
									'simplified-admin-for-woocommerce'
								) }
							</dt>
							<dd>
								{ stats
									? formatMoney(
											String(
												Math.round(
													stats.totals.net_revenue
												)
											),
											{ ...currency, decimals: 0 }
										)
									: '—' }
							</dd>
						</div>
						<div>
							<dt>
								{ __(
									'orders',
									'simplified-admin-for-woocommerce'
								) }
							</dt>
							<dd>
								{ stats
									? stats.totals.orders_count.toLocaleString()
									: '—' }
							</dd>
						</div>
					</dl>
					{ stats && <Sparkline intervals={ stats.intervals } /> }
				</>
			) }
		</Card>
	);
}

const WIDTH = 264;
const HEIGHT = 40;

/** Units sold per day. Hover or focus shows the day. */
function Sparkline( { intervals }: { intervals: Stats[ 'intervals' ] } ) {
	const [ hover, setHover ] = useState< number | null >( null );
	const points = useMemo( () => {
		const values = intervals.map( ( i ) => i.subtotals.items_sold );
		const max = Math.max( 1, ...values );
		const step = values.length > 1 ? WIDTH / ( values.length - 1 ) : 0;
		return values.map( ( v, i ) => ( {
			x: i * step,
			y: HEIGHT - 3 - ( v / max ) * ( HEIGHT - 6 ),
			value: v,
		} ) );
	}, [ intervals ] );

	if ( points.length < 2 ) {
		return null;
	}
	const current = hover === null ? null : points[ hover ];
	const label = ( index: number ) => {
		const date = new Date( `${ intervals[ index ].interval }T12:00:00` );
		return sprintf(
			/* translators: 1: date, 2: number of units sold. */
			_n(
				'%1$s · %2$d sold',
				'%1$s · %2$d sold',
				points[ index ].value,
				'simplified-admin-for-woocommerce'
			),
			date.toLocaleDateString( undefined, {
				day: 'numeric',
				month: 'short',
			} ),
			points[ index ].value
		);
	};

	return (
		<div className="sawc-spark">
			<svg
				viewBox={ `0 0 ${ WIDTH } ${ HEIGHT }` }
				width="100%"
				height={ HEIGHT }
				preserveAspectRatio="none"
				role="img"
				aria-label={ __(
					'Units sold per day',
					'simplified-admin-for-woocommerce'
				) }
				tabIndex={ 0 }
				onMouseLeave={ () => setHover( null ) }
				onBlur={ () => setHover( null ) }
				onMouseMove={ ( e ) => {
					const rect = e.currentTarget.getBoundingClientRect();
					const ratio = ( e.clientX - rect.left ) / rect.width;
					setHover(
						Math.max(
							0,
							Math.min(
								points.length - 1,
								Math.round( ratio * ( points.length - 1 ) )
							)
						)
					);
				} }
				onKeyDown={ ( e ) => {
					if ( e.key === 'ArrowLeft' || e.key === 'ArrowRight' ) {
						e.preventDefault();
						const base = hover ?? points.length - 1;
						setHover(
							Math.max(
								0,
								Math.min(
									points.length - 1,
									base + ( e.key === 'ArrowLeft' ? -1 : 1 )
								)
							)
						);
					}
				} }
			>
				<polyline
					points={ points
						.map( ( p ) => `${ p.x },${ p.y }` )
						.join( ' ' ) }
					fill="none"
					stroke="var(--sawc-brand, #2271b1)"
					strokeWidth="2"
					strokeLinejoin="round"
					strokeLinecap="round"
					vectorEffect="non-scaling-stroke"
				/>
				{ current && (
					<>
						<line
							x1={ current.x }
							x2={ current.x }
							y1="0"
							y2={ HEIGHT }
							stroke="var(--sawc-border-strong, #8c8f94)"
							strokeWidth="1"
							vectorEffect="non-scaling-stroke"
						/>
						<circle
							cx={ current.x }
							cy={ current.y }
							r="3"
							fill="var(--sawc-brand, #2271b1)"
							stroke="#fff"
							strokeWidth="2"
							vectorEffect="non-scaling-stroke"
						/>
					</>
				) }
			</svg>
			<div className="sawc-spark__tip" aria-live="polite">
				{ hover !== null ? label( hover ) : '' }
			</div>
		</div>
	);
}
