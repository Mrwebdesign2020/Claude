import { __, _n, sprintf } from '@wordpress/i18n';
import { formatAmount, formatMoney } from '../variations/lib/money';
import { SalesChart, Sparkline } from './SalesChart';
import type { BootData, Kpi } from './types';

const ICONS: Record< string, string > = {
	ship: '', // dashicons-cart
	hold: '', // dashicons-clock
	stock: '', // dashicons-warning
	updates: '', // dashicons-update
};

function Card( {
	title,
	action,
	children,
	className = '',
}: {
	title: string;
	action?: React.ReactNode;
	children: React.ReactNode;
	className?: string;
} ) {
	const id = `sawc-home-${ title.replace( /\W+/g, '-' ).toLowerCase() }`;
	return (
		<section
			className={ `sawc-hcard ${ className }` }
			aria-labelledby={ id }
		>
			<header className="sawc-hcard__header">
				<h2 id={ id }>{ title }</h2>
				{ action }
			</header>
			{ children }
		</section>
	);
}

function Change( { value }: { value: number | null } ) {
	if ( value === null ) {
		return null;
	}
	const up = value >= 0;
	return (
		<span className={ `sawc-kpi__change ${ up ? 'is-up' : 'is-down' }` }>
			<span aria-hidden="true">{ up ? '↑' : '↓' }</span>
			<span className="screen-reader-text">
				{ up
					? __( 'Up', 'simplified-admin-for-woocommerce' )
					: __( 'Down', 'simplified-admin-for-woocommerce' ) }
			</span>
			{ `${ up ? '+' : '' }${ value }%` }
		</span>
	);
}

function KpiTile( { kpi, boot }: { kpi: Kpi; boot: BootData } ) {
	const value = kpi.money
		? formatMoney( String( kpi.value ), {
				...boot.currency,
				decimals: kpi.value >= 10000 ? 0 : boot.currency.decimals,
			} )
		: formatAmount( String( kpi.value ), {
				...boot.currency,
				decimals: 0,
			} );
	return (
		<div className="sawc-kpi">
			<span className="sawc-kpi__label">{ kpi.label }</span>
			<span className="sawc-kpi__line">
				<span className="sawc-kpi__value">{ value }</span>
				<Change value={ kpi.change } />
			</span>
			<Sparkline values={ kpi.series } />
		</div>
	);
}

function Thumb( { src }: { src: string } ) {
	return src ? (
		<img
			className="sawc-hthumb"
			src={ src }
			alt=""
			width={ 32 }
			height={ 32 }
		/>
	) : (
		<span className="sawc-hthumb is-empty" />
	);
}

export function App( { boot }: { boot: BootData } ) {
	const periods = [
		[ '7', __( 'Last 7 days', 'simplified-admin-for-woocommerce' ) ],
		[ '30', __( 'Last 30 days', 'simplified-admin-for-woocommerce' ) ],
		[ '90', __( 'Last 90 days', 'simplified-admin-for-woocommerce' ) ],
	];
	const periodLabel =
		periods.find( ( [ v ] ) => v === boot.period )?.[ 1 ] ?? '';
	const origins = boot.origins;
	const maxOrigin = Math.max(
		1,
		...( origins?.rows.map( ( r ) => r.orders ) ?? [] )
	);

	return (
		<>
			<header className="sawc-hheader">
				<div>
					<h1>{ boot.greeting }</h1>
					<p>
						{ sprintf(
							/* translators: %s: store name. */
							__(
								'Here’s what’s happening at %s.',
								'simplified-admin-for-woocommerce'
							),
							boot.store
						) }
					</p>
				</div>
				<div className="sawc-hheader__actions">
					{ boot.available && (
						<>
							<select
								aria-label={ __(
									'Period',
									'simplified-admin-for-woocommerce'
								) }
								value={ boot.period }
								onChange={ ( e ) => {
									const url = new URL( window.location.href );
									url.searchParams.set(
										'sawc_period',
										e.target.value
									);
									window.location.href = url.toString();
								} }
							>
								{ periods.map( ( [ value, label ] ) => (
									<option key={ value } value={ value }>
										{ label }
									</option>
								) ) }
							</select>
							<span className="sawc-hmuted">
								{ __(
									'vs previous period',
									'simplified-admin-for-woocommerce'
								) }
							</span>
						</>
					) }
					<a
						className="sawc-button sawc-button--secondary"
						href={ boot.storeUrl }
					>
						{ __(
							'View store',
							'simplified-admin-for-woocommerce'
						) }
					</a>
				</div>
			</header>

			{ boot.todo.length > 0 && (
				<ul
					className="sawc-todo"
					aria-label={ __(
						'To do',
						'simplified-admin-for-woocommerce'
					) }
				>
					{ boot.todo.map( ( card ) => (
						<li key={ card.key }>
							<a
								className={ `sawc-todo__card is-${ card.tone }` }
								href={ card.url }
							>
								<span
									className="sawc-todo__icon"
									aria-hidden="true"
								>
									{ ICONS[ card.key ] }
								</span>
								<span className="sawc-todo__text">
									<strong>{ card.title }</strong>
									{ card.text && <span>{ card.text }</span> }
								</span>
								<span
									className="sawc-todo__arrow"
									aria-hidden="true"
								>
									›
								</span>
							</a>
						</li>
					) ) }
				</ul>
			) }

			{ ! boot.available && (
				<p className="sawc-hnotice">
					{ __(
						'Sales figures appear here when WooCommerce Analytics is on (WooCommerce › Settings › Advanced › Features).',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }

			{ boot.kpis && (
				<div className="sawc-kpis">
					{ boot.kpis.map( ( kpi ) => (
						<KpiTile key={ kpi.key } kpi={ kpi } boot={ boot } />
					) ) }
				</div>
			) }

			<div className="sawc-hgrid">
				{ boot.chart && (
					<Card
						title={ __(
							'Total sales',
							'simplified-admin-for-woocommerce'
						) }
						action={
							boot.reportUrl && (
								<a href={ boot.reportUrl }>
									{ __(
										'View report',
										'simplified-admin-for-woocommerce'
									) }
								</a>
							)
						}
						className="is-wide"
					>
						<SalesChart
							chart={ boot.chart }
							currency={ boot.currency }
						/>
					</Card>
				) }

				{ origins && (
					<Card
						title={ __(
							'Orders by origin',
							'simplified-admin-for-woocommerce'
						) }
						action={
							<span className="sawc-hmuted">{ periodLabel }</span>
						}
					>
						{ origins.rows.length ? (
							<ul className="sawc-origins">
								{ origins.rows.map( ( row ) => {
									const pct = origins.orders
										? Math.round(
												( row.orders /
													origins.orders ) *
													100
											)
										: 0;
									return (
										<li key={ row.label }>
											<span className="sawc-origins__line">
												<span>{ row.label }</span>
												<span className="sawc-hmuted">
													{ row.orders } · { pct }%
												</span>
											</span>
											<span
												className="sawc-origins__track"
												aria-hidden="true"
											>
												<span
													className="sawc-origins__bar"
													style={ {
														width: `${ ( row.orders / maxOrigin ) * 100 }%`,
													} }
												/>
											</span>
										</li>
									);
								} ) }
							</ul>
						) : (
							<p className="sawc-hmuted">
								{ __(
									'No orders with an origin in this period.',
									'simplified-admin-for-woocommerce'
								) }
							</p>
						) }
						<p className="sawc-hfoot">
							{ sprintf(
								/* translators: %d: number of orders. */
								_n(
									'From WooCommerce order attribution · %d order',
									'From WooCommerce order attribution · %d orders',
									origins.orders,
									'simplified-admin-for-woocommerce'
								),
								origins.orders
							) }
						</p>
					</Card>
				) }

				<Card
					title={ __(
						'Recent orders',
						'simplified-admin-for-woocommerce'
					) }
					action={
						<a href={ boot.ordersUrl }>
							{ __(
								'View all orders',
								'simplified-admin-for-woocommerce'
							) }
						</a>
					}
					className="is-wide"
				>
					{ boot.recent.length ? (
						<table className="sawc-recent">
							<thead className="screen-reader-text">
								<tr>
									<th scope="col">
										{ __(
											'Order',
											'simplified-admin-for-woocommerce'
										) }
									</th>
									<th scope="col">
										{ __(
											'Customer',
											'simplified-admin-for-woocommerce'
										) }
									</th>
									<th scope="col">
										{ __(
											'Date',
											'simplified-admin-for-woocommerce'
										) }
									</th>
									<th scope="col">
										{ __(
											'Status',
											'simplified-admin-for-woocommerce'
										) }
									</th>
									<th scope="col">
										{ __(
											'Total',
											'simplified-admin-for-woocommerce'
										) }
									</th>
								</tr>
							</thead>
							<tbody>
								{ boot.recent.map( ( order ) => (
									<tr key={ order.id }>
										<td>
											<a href={ order.url }>
												#{ order.number }
											</a>
										</td>
										<td>{ order.customer }</td>
										<td className="sawc-hmuted">
											{ order.when }
										</td>
										<td>
											<span
												className={ `sawc-status sawc-status--${ order.tone }` }
											>
												{ order.status }
											</span>
										</td>
										<td
											className={ `sawc-recent__total${ order.muted ? ' is-muted' : '' }` }

											dangerouslySetInnerHTML={ {
												__html: order.total,
											} }
										/>
									</tr>
								) ) }
							</tbody>
						</table>
					) : (
						<p className="sawc-hmuted">
							{ __(
								'No orders yet.',
								'simplified-admin-for-woocommerce'
							) }
						</p>
					) }
				</Card>

				{ boot.top && (
					<Card
						title={ __(
							'Top products',
							'simplified-admin-for-woocommerce'
						) }
						action={
							<span className="sawc-hmuted">{ periodLabel }</span>
						}
					>
						{ boot.top.length ? (
							<ul className="sawc-hlist">
								{ boot.top.map( ( product ) => (
									<li key={ product.id }>
										<Thumb src={ product.image } />
										<span className="sawc-hlist__text">
											{ product.url ? (
												<a href={ product.url }>
													{ product.name }
												</a>
											) : (
												product.name
											) }
											<span className="sawc-hmuted">
												{ sprintf(
													/* translators: %d: number of items sold. */
													__(
														'%d sold',
														'simplified-admin-for-woocommerce'
													),
													product.sold
												) }
											</span>
										</span>
										<strong className="sawc-hlist__value">
											{ formatMoney(
												String( product.sales ),
												{
													...boot.currency,
													decimals: 0,
												}
											) }
										</strong>
									</li>
								) ) }
							</ul>
						) : (
							<p className="sawc-hmuted">
								{ __(
									'No sales in this period.',
									'simplified-admin-for-woocommerce'
								) }
							</p>
						) }
					</Card>
				) }

				{ boot.stock.length > 0 && (
					<Card
						title={ __(
							'Stock alerts',
							'simplified-admin-for-woocommerce'
						) }
						action={
							<a href={ boot.stockUrl }>
								{ __(
									'View all',
									'simplified-admin-for-woocommerce'
								) }
							</a>
						}
						className="is-wide"
					>
						<ul className="sawc-hlist is-stock">
							{ boot.stock.map( ( item ) => (
								<li key={ item.id }>
									<Thumb src={ item.image } />
									<span className="sawc-hlist__text is-inline">
										<strong>{ item.name }</strong>
										<span
											className={ `sawc-hdot is-${ item.tone }` }
										>
											{ item.text }
										</span>
									</span>
									{ item.url && (
										<a
											className="sawc-hlist__value"
											href={ item.url }
										>
											{ __(
												'Restock',
												'simplified-admin-for-woocommerce'
											) }
											<span className="screen-reader-text">
												{ ` ${ item.name }` }
											</span>
										</a>
									) }
								</li>
							) ) }
						</ul>
					</Card>
				) }
			</div>
		</>
	);
}
