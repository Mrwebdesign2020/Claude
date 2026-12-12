import { useEffect, useRef } from 'react';
import { __ } from '@wordpress/i18n';
import { Plus } from '../variations/icons';
import { writeValue } from './lib/form';
import { Card } from './ui';

type Props = {
	variable: boolean;
	wide: boolean;
	onWide: ( wide: boolean ) => void;
	classicUrl: string;
};

/**
 * Hosts the variations editor (which mounts in the hidden Product data box)
 * for variable products, or offers to add attributes to a simple product.
 *
 * @param props            Card props.
 * @param props.variable   Whether the product is variable.
 * @param props.wide       Whether the full-width editor is on.
 * @param props.onWide     Turns the full-width editor on or off.
 * @param props.classicUrl Link to WooCommerce's own variations screen.
 */
export function VariationsCard( {
	variable,
	wide,
	onWide,
	classicUrl,
}: Props ) {
	const slot = useRef< HTMLDivElement >( null );
	const editor =
		typeof document !== 'undefined'
			? document.getElementById( 'sawc-variations' )
			: null;

	// Moving the container keeps the editor's React tree and state.
	useEffect( () => {
		if (
			variable &&
			slot.current &&
			editor &&
			editor.parentElement !== slot.current
		) {
			slot.current.appendChild( editor );
		}
	}, [ variable, editor ] );

	if ( ! variable ) {
		return (
			<Card
				title={ __( 'Variations', 'simplified-admin-for-woocommerce' ) }
				id="sawc-card-variations"
			>
				<button
					type="button"
					className="sawc-padd-variants"
					onClick={ () => writeValue( 'product-type', 'variable' ) }
				>
					<Plus />
					<span>
						<strong>
							{ __(
								'Add attributes like size or color',
								'simplified-admin-for-woocommerce'
							) }
						</strong>
						<span>
							{ __(
								'The price then moves to each variation automatically',
								'simplified-admin-for-woocommerce'
							) }
						</span>
					</span>
				</button>
			</Card>
		);
	}

	return (
		<Card
			title={ __( 'Variations', 'simplified-admin-for-woocommerce' ) }
			id="sawc-card-variations"
			className="sawc-pcard--variations"
			action={
				editor ? (
					<button
						type="button"
						className="sawc-link-button"
						aria-pressed={ wide }
						onClick={ () => onWide( ! wide ) }
					>
						{ wide
							? __(
									'Close full-width editor',
									'simplified-admin-for-woocommerce'
								)
							: __(
									'Open full-width editor',
									'simplified-admin-for-woocommerce'
								) }
					</button>
				) : null
			}
		>
			{ editor ? (
				<div ref={ slot } className="sawc-pvariations" />
			) : (
				<p className="sawc-pcard__note">
					{ __(
						'You edit variations in WooCommerce’s own editor, in the Product data box under More settings.',
						'simplified-admin-for-woocommerce'
					) }{ ' ' }
					<a href={ classicUrl }>
						{ __(
							'Use the simplified variations editor',
							'simplified-admin-for-woocommerce'
						) }
					</a>
				</p>
			) }
			<button
				type="button"
				className="sawc-link-button sawc-pcard__more"
				onClick={ () => writeValue( 'product-type', 'simple' ) }
			>
				{ __(
					'Sell with one price instead (simple product)',
					'simplified-admin-for-woocommerce'
				) }
			</button>
		</Card>
	);
}
