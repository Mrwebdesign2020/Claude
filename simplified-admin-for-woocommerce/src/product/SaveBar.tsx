import { __, _n, sprintf } from '@wordpress/i18n';

type Props = {
	variationChanges: number;
	saving: boolean;
	label: string;
	onDiscard: () => void;
	onSave: () => void;
};

/** "Unsaved product changes" with Discard and Update, at the top of the page. */
export function SaveBar( {
	variationChanges,
	saving,
	label,
	onDiscard,
	onSave,
}: Props ) {
	return (
		<div
			className="sawc-psavebar"
			role="region"
			aria-label={ __(
				'Unsaved changes',
				'simplified-admin-for-woocommerce'
			) }
		>
			<span className="sawc-psavebar__text">
				{ __(
					'Unsaved product changes',
					'simplified-admin-for-woocommerce'
				) }
				{ variationChanges > 0 && (
					<span className="sawc-psavebar__note">
						{ sprintf(
							/* translators: %d: number of changed variations. */
							_n(
								'including %d variation change',
								'including %d variation changes',
								variationChanges,
								'simplified-admin-for-woocommerce'
							),
							variationChanges
						) }
					</span>
				) }
			</span>
			<span className="sawc-psavebar__actions">
				<button
					type="button"
					className="sawc-button sawc-button--secondary"
					disabled={ saving }
					onClick={ onDiscard }
				>
					{ __( 'Discard', 'simplified-admin-for-woocommerce' ) }
				</button>
				<button
					type="button"
					className="sawc-button sawc-button--primary"
					disabled={ saving }
					onClick={ onSave }
				>
					{ saving
						? __( 'Saving…', 'simplified-admin-for-woocommerce' )
						: label }
				</button>
			</span>
		</div>
	);
}
