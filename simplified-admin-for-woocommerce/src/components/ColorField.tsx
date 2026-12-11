import { useEffect, useId, useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { Field } from './Field';
import { Badge } from './Badge';
import { normalize, ratioLabel } from '../lib/palette';

type Props = {
	label: string;
	help?: string;
	value: string;
	/** Contrast ratio to show next to the colour. */
	ratio: number;
	/** Shown under the field when the contrast is too low. */
	suggestion?: string | null;
	onChange?: ( value: string ) => void;
	/** Read-only fields show "Automatic" instead of an input. */
	automatic?: boolean;
};

/**
 * Colour picker plus hex input, with its WCAG contrast badge.
 */
export function ColorField( {
	label,
	help,
	value,
	ratio,
	suggestion,
	onChange,
	automatic = false,
}: Props ) {
	const id = useId();
	const [ text, setText ] = useState( value );
	useEffect( () => setText( value ), [ value ] );

	const passes = ratio >= 4.5;
	const badge = (
		<Badge tone={ passes ? 'success' : 'warning' }>
			{ ratioLabel( ratio ) }{ ' ' }
			{ passes
				? 'AA'
				: __( 'Too light', 'simplified-admin-for-woocommerce' ) }
		</Badge>
	);

	return (
		<Field
			label={ label }
			help={ help }
			htmlFor={ automatic ? undefined : id }
		>
			<div className="sawc-color">
				<span
					className="sawc-color__swatch"
					style={ { background: value } }
				>
					{ ! automatic && (
						<input
							type="color"
							aria-label={ sprintf(
								/* translators: %s: field label, for example "Primary colour". */
								__(
									'%s picker',
									'simplified-admin-for-woocommerce'
								),
								label
							) }
							value={ value.toLowerCase() }
							onChange={ ( e ) =>
								onChange?.( e.target.value.toUpperCase() )
							}
						/>
					) }
				</span>
				{ automatic ? (
					<span className="sawc-color__auto">
						{ __(
							'Automatic',
							'simplified-admin-for-woocommerce'
						) }
					</span>
				) : (
					<input
						id={ id }
						className="sawc-color__hex"
						type="text"
						value={ text }
						spellCheck={ false }
						maxLength={ 7 }
						onChange={ ( e ) => {
							setText( e.target.value );
							const hex = normalize( e.target.value );
							if (
								hex &&
								e.target.value.replace( '#', '' ).length === 6
							) {
								onChange?.( hex );
							}
						} }
						onBlur={ () => setText( value ) }
					/>
				) }
				{ badge }
			</div>
			{ ! passes && suggestion && onChange && (
				<p className="sawc-color__warning">
					{ __(
						'Text on this colour is hard to read.',
						'simplified-admin-for-woocommerce'
					) }{ ' ' }
					<button
						type="button"
						className="sawc-link-button"
						onClick={ () => {
							setText( suggestion );
							onChange( suggestion );
						} }
					>
						{ sprintf(
							/* translators: %s: hex colour, for example #1F5A8C. */
							__(
								'Use %s instead',
								'simplified-admin-for-woocommerce'
							),
							suggestion
						) }
					</button>
				</p>
			) }
		</Field>
	);
}
