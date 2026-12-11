import { __ } from '@wordpress/i18n';
import { Field } from './Field';
import { Button } from './Button';
import { openMediaPicker, type Media } from '../lib/media';

type Props = {
	label: string;
	help?: string;
	value: Media | null;
	/** Dark backgrounds suit a light logo for the menu. */
	dark?: boolean;
	square?: boolean;
	changeLabel?: string;
	onChange: ( media: Media | null ) => void;
};

/**
 * Image chosen from the WordPress Media Library, with Replace and Remove.
 */
export function MediaField( {
	label,
	help,
	value,
	dark = false,
	square = false,
	changeLabel,
	onChange,
}: Props ) {
	const pick = () => openMediaPicker( label, ( media ) => onChange( media ) );

	return (
		<Field label={ label } help={ help }>
			<div className="sawc-media">
				<div
					className={ `sawc-media__preview ${ dark ? 'is-dark' : '' } ${
						square ? 'is-square' : ''
					}` }
				>
					{ value ? (
						<img src={ value.url } alt="" />
					) : (
						<span className="sawc-media__empty">
							{ __(
								'No image',
								'simplified-admin-for-woocommerce'
							) }
						</span>
					) }
				</div>
				<div className="sawc-media__meta">
					{ value && (
						<span className="sawc-media__file">
							{ value.filename }
						</span>
					) }
					<div className="sawc-media__actions">
						<Button variant="secondary" onClick={ pick }>
							{ value
								? ( changeLabel ??
									__(
										'Replace',
										'simplified-admin-for-woocommerce'
									) )
								: __(
										'Choose image',
										'simplified-admin-for-woocommerce'
									) }
						</Button>
						{ value && (
							<Button
								variant="tertiary"
								onClick={ () => onChange( null ) }
							>
								{ __(
									'Remove',
									'simplified-admin-for-woocommerce'
								) }
							</Button>
						) }
					</div>
				</div>
			</div>
		</Field>
	);
}
