type Option< T extends string > = {
	value: T;
	label: string;
	help?: string;
};

type Props< T extends string > = {
	name: string;
	legend: string;
	value: T;
	options: Option< T >[];
	onChange: ( value: T ) => void;
};

/**
 * A group of large radio options with a title and a line of help each.
 */
export function RadioCards< T extends string >( {
	name,
	legend,
	value,
	options,
	onChange,
}: Props< T > ) {
	return (
		<fieldset className="sawc-radio-cards">
			<legend className="screen-reader-text">{ legend }</legend>
			{ options.map( ( option ) => (
				<label
					key={ option.value }
					className={ `sawc-radio-card ${
						value === option.value ? 'is-selected' : ''
					}` }
				>
					<input
						type="radio"
						name={ name }
						value={ option.value }
						checked={ value === option.value }
						onChange={ () => onChange( option.value ) }
					/>
					<span className="sawc-radio-card__text">
						<span className="sawc-radio-card__label">
							{ option.label }
						</span>
						{ option.help && (
							<span className="sawc-radio-card__help">
								{ option.help }
							</span>
						) }
					</span>
				</label>
			) ) }
		</fieldset>
	);
}
