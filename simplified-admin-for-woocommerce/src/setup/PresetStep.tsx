import { __, sprintf, _n } from '@wordpress/i18n';
import { Choice } from './App';
import { ALWAYS, hiddenCount, toggle } from './menu';
import type { Audience, BootData, CatalogItem, PresetName } from './types';

type Props = {
	boot: BootData;
	audience: Audience;
	preset: PresetName;
	custom: string[];
	shown: CatalogItem[];
	busy: boolean;
	presetLabel: ( name: PresetName ) => string;
	onPreset: ( name: PresetName ) => void;
	onCustom: ( ids: string[] ) => void;
	onBack: () => void;
	onNext: () => void;
};

/**
 * Step 2: pick a preset, with a live before/after preview or, for Custom,
 * the list of menu items to tick.
 * @param root0
 * @param root0.boot
 * @param root0.audience
 * @param root0.preset
 * @param root0.custom
 * @param root0.shown
 * @param root0.busy
 * @param root0.presetLabel
 * @param root0.onPreset
 * @param root0.onCustom
 * @param root0.onBack
 * @param root0.onNext
 */
export function PresetStep( {
	boot,
	audience,
	preset,
	custom,
	shown,
	busy,
	presetLabel,
	onPreset,
	onCustom,
	onBack,
	onNext,
}: Props ) {
	const help: Record< PresetName, string > = {
		shop: __(
			'Orders, products, customers and analytics. Everything else hidden.',
			'simplified-admin-for-woocommerce'
		),
		content: __(
			'Pages, posts and media for clients who mainly edit content.',
			'simplified-admin-for-woocommerce'
		),
		minimal: __(
			'Just orders and pages. For clients who only check sales.',
			'simplified-admin-for-woocommerce'
		),
		custom: __(
			'Tick the menu items yourself.',
			'simplified-admin-for-woocommerce'
		),
	};
	const own = audience === 'own';
	let lead: string = __(
		'Choose what your client should see. The preview updates as you pick.',
		'simplified-admin-for-woocommerce'
	);
	if ( own ) {
		lead = __(
			'This only changes your own admin. You can adjust every menu item later.',
			'simplified-admin-for-woocommerce'
		);
	} else if ( preset === 'custom' ) {
		lead = __(
			'Tick the menu items your client should see. Everything else is hidden for the roles you pick next.',
			'simplified-admin-for-woocommerce'
		);
	}

	return (
		<section className="sawc-setup__card is-wide">
			<p className="sawc-setup__kicker">
				{ own
					? __( 'Your own shop', 'simplified-admin-for-woocommerce' )
					: sprintf(
							/* translators: 1: current step, 2: number of steps. */
							__(
								'Step %1$d of %2$d',
								'simplified-admin-for-woocommerce'
							),
							2,
							5
						) }
			</p>
			<h1 tabIndex={ -1 }>
				{ __(
					'Pick a starting point',
					'simplified-admin-for-woocommerce'
				) }
			</h1>
			<p className="sawc-setup__lead">{ lead }</p>

			<div className="sawc-setup__split">
				<fieldset className="sawc-setup__choices">
					<legend className="screen-reader-text">
						{ __( 'Preset', 'simplified-admin-for-woocommerce' ) }
					</legend>
					{ (
						[ 'shop', 'content', 'minimal', 'custom' ] as const
					 ).map( ( name ) => (
						<Choice
							key={ name }
							name="preset"
							checked={ preset === name }
							onChange={ () => onPreset( name ) }
							label={ presetLabel( name ) }
							help={ help[ name ] }
							badge={
								name === 'shop' && boot.wcActive
									? __(
											'WooCommerce detected',
											'simplified-admin-for-woocommerce'
										)
									: undefined
							}
						/>
					) ) }
				</fieldset>

				{ preset === 'custom' ? (
					<Picker
						items={ boot.catalog.items }
						total={ boot.catalog.top.length }
						chosen={ custom }
						shown={ shown.length }
						own={ own }
						onChange={ onCustom }
					/>
				) : (
					<Preview boot={ boot } shown={ shown } own={ own } />
				) }
			</div>

			<div className="sawc-setup__actions">
				<button
					type="button"
					className="sawc-setup__btn is-text"
					onClick={ onBack }
				>
					{ __( 'Back', 'simplified-admin-for-woocommerce' ) }
				</button>
				<button
					type="button"
					className="sawc-setup__btn is-primary"
					disabled={ busy }
					aria-busy={ busy || undefined }
					onClick={ onNext }
				>
					{ own
						? __( 'Apply', 'simplified-admin-for-woocommerce' )
						: __( 'Continue', 'simplified-admin-for-woocommerce' ) }
				</button>
			</div>
		</section>
	);
}

/**
 * Before and after menus, from this site's real menu.
 * @param root0
 * @param root0.boot
 * @param root0.shown
 * @param root0.own
 */
function Preview( {
	boot,
	shown,
	own,
}: {
	boot: BootData;
	shown: CatalogItem[];
	own: boolean;
} ) {
	const top = boot.catalog.top;
	const hidden = hiddenCount( top, shown );
	return (
		<div className="sawc-setup__panel" aria-live="polite">
			<div className="sawc-setup__panel-head">
				<h2>
					{ __( 'Live preview', 'simplified-admin-for-woocommerce' ) }
				</h2>
				<span className="sawc-setup__badge is-accent">
					{ sprintf(
						/* translators: %d: number of menu items. */
						_n(
							'%d item hidden',
							'%d items hidden',
							hidden,
							'simplified-admin-for-woocommerce'
						),
						hidden
					) }
				</span>
			</div>
			<div className="sawc-setup__menus">
				<div>
					<p className="sawc-setup__menu-caption">
						{ sprintf(
							/* translators: %d: number of menu items. */
							__(
								'Before · %d items',
								'simplified-admin-for-woocommerce'
							),
							top.length
						) }
					</p>
					<ul className="sawc-setup__menu is-before">
						{ top.map( ( item ) => (
							<li key={ item.id }>{ item.label }</li>
						) ) }
					</ul>
				</div>
				<div>
					<p className="sawc-setup__menu-caption is-after">
						{ sprintf(
							/* translators: %d: number of menu items. */
							__(
								'After · %d items',
								'simplified-admin-for-woocommerce'
							),
							shown.length
						) }
					</p>
					<ul className="sawc-setup__menu is-after">
						{ shown.map( ( item ) => (
							<li key={ item.id }>{ item.label }</li>
						) ) }
					</ul>
					<p className="sawc-setup__lock">
						{ own
							? __(
									'Hidden items stay one click away under “Full WordPress menu”.',
									'simplified-admin-for-woocommerce'
								)
							: __(
									'You still see everything.',
									'simplified-admin-for-woocommerce'
								) }
					</p>
				</div>
			</div>
		</div>
	);
}

/**
 * Custom: tick menu items by group.
 * @param root0
 * @param root0.items
 * @param root0.total
 * @param root0.chosen
 * @param root0.shown
 * @param root0.own
 * @param root0.onChange
 */
function Picker( {
	items,
	total,
	chosen,
	shown,
	own,
	onChange,
}: {
	items: CatalogItem[];
	total: number;
	chosen: string[];
	shown: number;
	own: boolean;
	onChange: ( ids: string[] ) => void;
} ) {
	const groups: [ CatalogItem[ 'group' ], string ][] = [
		[
			'always',
			__( 'Always visible', 'simplified-admin-for-woocommerce' ),
		],
		[ 'shop', __( 'Shop', 'simplified-admin-for-woocommerce' ) ],
		[ 'content', __( 'Content', 'simplified-admin-for-woocommerce' ) ],
		[ 'site', __( 'Site', 'simplified-admin-for-woocommerce' ) ],
		[
			'plugins',
			__( 'Other plugins', 'simplified-admin-for-woocommerce' ),
		],
	];
	return (
		<div className="sawc-setup__panel">
			<div className="sawc-setup__panel-head">
				<h2>
					{ __( 'Menu items', 'simplified-admin-for-woocommerce' ) }
				</h2>
				<span className="sawc-setup__badge is-ok" aria-live="polite">
					{ sprintf(
						/* translators: 1: visible items, 2: all items. */
						__(
							'%1$d of %2$d visible',
							'simplified-admin-for-woocommerce'
						),
						shown,
						Math.max( total, items.length )
					) }
				</span>
			</div>
			<div className="sawc-setup__groups">
				{ groups.map( ( [ group, label ] ) => {
					const list = items.filter(
						( item ) => item.group === group
					);
					if ( ! list.length ) {
						return null;
					}
					return (
						<fieldset key={ group } className="sawc-setup__group">
							<legend>{ label }</legend>
							{ list.map( ( item ) => {
								const locked = item.id === ALWAYS;
								return (
									<label
										key={ item.id }
										className={ `sawc-setup__check ${
											locked ? 'is-locked' : ''
										}` }
									>
										<input
											type="checkbox"
											checked={
												locked ||
												chosen.includes( item.id )
											}
											disabled={ locked }
											onChange={ ( e ) =>
												onChange(
													toggle(
														chosen,
														item.id,
														e.target.checked
													)
												)
											}
										/>
										{ item.label }
									</label>
								);
							} ) }
						</fieldset>
					);
				} ) }
			</div>
			<p className="sawc-setup__lock">
				{ own
					? __(
							'Hidden items stay one click away under “Full WordPress menu”.',
							'simplified-admin-for-woocommerce'
						)
					: __(
							'You still see everything. This only applies to the roles you pick.',
							'simplified-admin-for-woocommerce'
						) }
			</p>
		</div>
	);
}
