import { useEffect, useRef, useState } from 'react';
import { __ } from '@wordpress/i18n';
import { formatMoney } from '../variations/lib/money';
import type { Currency } from '../variations/types';
import { labelIndexes, linePath, niceTicks } from './scale';
import type { ChartData } from './types';

const HEIGHT = 240;
const PAD = { top: 12, right: 12, bottom: 28, left: 56 };

type Props = {
	chart: ChartData;
	currency: Currency;
};

/** Money without decimals, for the axis. */
const axisMoney = ( value: number, currency: Currency ) =>
	formatMoney( String( value ), { ...currency, decimals: 0 } );

/**
 * Total sales per day, this period as a solid line and the previous period
 * dashed, on one axis, with a crosshair and tooltip on hover.
 */
export function SalesChart( { chart, currency }: Props ) {
	const wrap = useRef< HTMLDivElement >( null );
	const [ width, setWidth ] = useState( 640 );
	const [ hover, setHover ] = useState< number | null >( null );

	useEffect( () => {
		const element = wrap.current;
		if ( ! element ) {
			return;
		}
		const observer = new window.ResizeObserver( ( [ entry ] ) =>
			setWidth( Math.max( 280, Math.floor( entry.contentRect.width ) ) )
		);
		observer.observe( element );
		return () => observer.disconnect();
	}, [] );

	const days = chart.sales.length;
	const ticks = niceTicks( Math.max( ...chart.sales, ...chart.previous ) );
	const top = ticks[ ticks.length - 1 ];
	const plotW = width - PAD.left - PAD.right;
	const plotH = HEIGHT - PAD.top - PAD.bottom;
	const x = ( i: number ) =>
		PAD.left + ( days > 1 ? ( i / ( days - 1 ) ) * plotW : plotW / 2 );
	const y = ( v: number ) => PAD.top + plotH - ( v / top ) * plotH;
	const points = ( values: number[] ) =>
		values.map( ( v, i ) => [ x( i ), y( v ) ] as [ number, number ] );

	const onMove = ( e: React.MouseEvent< SVGRectElement > ) => {
		const box = e.currentTarget.getBoundingClientRect();
		const ratio = ( e.clientX - box.left ) / box.width;
		setHover(
			Math.min(
				days - 1,
				Math.max( 0, Math.round( ratio * ( days - 1 ) ) )
			)
		);
	};

	const tipLeft =
		hover !== null && x( hover ) > width - 200
			? x( hover ) - 192
			: ( hover !== null ? x( hover ) : 0 ) + 12;

	return (
		<div className="sawc-chart" ref={ wrap }>
			<ul className="sawc-chart__legend">
				<li>
					<span
						className="sawc-chart__key is-current"
						aria-hidden="true"
					/>
					{ __( 'This period', 'simplified-admin-for-woocommerce' ) }{ ' ' }
					<strong>
						{ formatMoney( String( chart.total ), currency ) }
					</strong>
				</li>
				<li>
					<span
						className="sawc-chart__key is-previous"
						aria-hidden="true"
					/>
					{ __(
						'Previous period',
						'simplified-admin-for-woocommerce'
					) }{ ' ' }
					<strong>
						{ formatMoney( String( chart.prevTotal ), currency ) }
					</strong>
				</li>
			</ul>
			<div className="sawc-chart__plot">
				<svg
					width={ width }
					height={ HEIGHT }
					viewBox={ `0 0 ${ width } ${ HEIGHT }` }
					aria-hidden="true"
				>
					{ ticks.map( ( t ) => (
						<g key={ t }>
							<line
								className="sawc-chart__grid"
								x1={ PAD.left }
								x2={ width - PAD.right }
								y1={ y( t ) }
								y2={ y( t ) }
							/>
							<text
								className="sawc-chart__tick"
								x={ PAD.left - 8 }
								y={ y( t ) }
								textAnchor="end"
								dominantBaseline="middle"
							>
								{ axisMoney( t, currency ) }
							</text>
						</g>
					) ) }
					{ labelIndexes( days ).map( ( i ) => (
						<text
							key={ i }
							className="sawc-chart__tick"
							x={ x( i ) }
							y={ HEIGHT - 8 }
							textAnchor={
								// eslint-disable-next-line no-nested-ternary
								i === 0
									? 'start'
									: i === days - 1
										? 'end'
										: 'middle'
							}
						>
							{ chart.dates[ i ]?.short }
						</text>
					) ) }
					<path
						className="sawc-chart__line is-previous"
						d={ linePath( points( chart.previous ) ) }
					/>
					<path
						className="sawc-chart__line is-current"
						d={ linePath( points( chart.sales ) ) }
					/>
					{ hover !== null && (
						<g>
							<line
								className="sawc-chart__cross"
								x1={ x( hover ) }
								x2={ x( hover ) }
								y1={ PAD.top }
								y2={ PAD.top + plotH }
							/>
							<circle
								className="sawc-chart__dot is-previous"
								cx={ x( hover ) }
								cy={ y( chart.previous[ hover ] ) }
								r={ 4 }
							/>
							<circle
								className="sawc-chart__dot is-current"
								cx={ x( hover ) }
								cy={ y( chart.sales[ hover ] ) }
								r={ 4 }
							/>
						</g>
					) }
					<rect
						className="sawc-chart__hit"
						x={ PAD.left }
						y={ PAD.top }
						width={ plotW }
						height={ plotH }
						onMouseMove={ onMove }
						onMouseLeave={ () => setHover( null ) }
					/>
				</svg>
				{ hover !== null && (
					<div
						className="sawc-chart__tip"
						style={ { left: tipLeft, top: PAD.top } }
					>
						<strong>{ chart.dates[ hover ]?.long }</strong>
						<span>
							<span className="sawc-chart__key is-current" />
							{ __(
								'This period',
								'simplified-admin-for-woocommerce'
							) }
							<b>
								{ formatMoney(
									String( chart.sales[ hover ] ),
									currency
								) }
							</b>
						</span>
						<span>
							<span className="sawc-chart__key is-previous" />
							{ chart.dates[ hover ]?.prev }
							<b>
								{ formatMoney(
									String( chart.previous[ hover ] ),
									currency
								) }
							</b>
						</span>
					</div>
				) }
			</div>
			<table className="screen-reader-text">
				<caption>
					{ __(
						'Total sales per day',
						'simplified-admin-for-woocommerce'
					) }
				</caption>
				<thead>
					<tr>
						<th scope="col">
							{ __( 'Day', 'simplified-admin-for-woocommerce' ) }
						</th>
						<th scope="col">
							{ __(
								'This period',
								'simplified-admin-for-woocommerce'
							) }
						</th>
						<th scope="col">
							{ __(
								'Previous period',
								'simplified-admin-for-woocommerce'
							) }
						</th>
					</tr>
				</thead>
				<tbody>
					{ chart.dates.map( ( d, i ) => (
						<tr key={ i }>
							<th scope="row">{ d.long }</th>
							<td>
								{ formatMoney(
									String( chart.sales[ i ] ),
									currency
								) }
							</td>
							<td>
								{ formatMoney(
									String( chart.previous[ i ] ),
									currency
								) }
							</td>
						</tr>
					) ) }
				</tbody>
			</table>
		</div>
	);
}

/** A small line of a daily series, under a figure. */
export function Sparkline( { values }: { values: number[] } ) {
	const w = 120;
	const h = 28;
	const max = Math.max( ...values, 1 );
	const pts = values.map(
		( v, i ) =>
			[
				values.length > 1 ? ( i / ( values.length - 1 ) ) * w : w / 2,
				h - 2 - ( v / max ) * ( h - 4 ),
			] as [ number, number ]
	);
	return (
		<svg
			className="sawc-spark"
			width={ w }
			height={ h }
			viewBox={ `0 0 ${ w } ${ h }` }
			aria-hidden="true"
		>
			<path d={ linePath( pts ) } />
		</svg>
	);
}
