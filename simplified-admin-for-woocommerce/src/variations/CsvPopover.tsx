import { useRef, useState } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import type { Attribute, Variation } from './types';
import { applyCsv, parseCsv, toCsv, type ImportResult } from './lib/csv';
import { Popover } from './Popover';
import { Download, Upload } from './icons';

type Props = {
	attributes: Attribute[];
	variations: Variation[];
	/** For the file name. */
	productName: string;
	onImport: ( variations: Variation[] ) => void;
};

const slug = ( text: string ) =>
	text
		.toLowerCase()
		.normalize( 'NFKD' )
		.replace( /[^a-z0-9]+/g, '-' )
		.replace( /^-|-$/g, '' ) || 'product';

/** "Import / export CSV": edit many variations in a spreadsheet. */
export function CsvPopover( {
	attributes,
	variations,
	productName,
	onImport,
}: Props ) {
	const [ open, setOpen ] = useState( false );
	const [ result, setResult ] = useState< ImportResult | null >( null );
	const file = useRef< HTMLInputElement >( null );

	const download = () => {
		const blob = new Blob( [ toCsv( attributes, variations ) ], {
			type: 'text/csv;charset=utf-8',
		} );
		const url = URL.createObjectURL( blob );
		const link = document.createElement( 'a' );
		link.href = url;
		link.download = `${ slug( productName ) }-variations.csv`;
		document.body.appendChild( link );
		link.click();
		link.remove();
		URL.revokeObjectURL( url );
	};

	const upload = async ( picked: File ) => {
		const imported = applyCsv(
			attributes,
			variations,
			parseCsv( await picked.text() )
		);
		setResult( imported );
		if ( imported.updated ) {
			onImport( imported.variations );
		}
	};

	return (
		<span className="sawc-csv">
			<button
				type="button"
				className="sawc-link-button"
				aria-expanded={ open }
				onClick={ () => {
					setOpen( ! open );
					setResult( null );
				} }
			>
				{ __(
					'Import / export CSV',
					'simplified-admin-for-woocommerce'
				) }
			</button>
			{ open && (
				<Popover
					label={ __(
						'Import or export variations',
						'simplified-admin-for-woocommerce'
					) }
					align="end"
					onClose={ () => setOpen( false ) }
				>
					<p className="sawc-popover__title">
						{ __(
							'Edit variations in a spreadsheet',
							'simplified-admin-for-woocommerce'
						) }
					</p>
					<ol className="sawc-steps">
						<li>
							{ __(
								'Download the variations and open the file in Excel, Numbers or Google Sheets.',
								'simplified-admin-for-woocommerce'
							) }
						</li>
						<li>
							{ __(
								'Change prices, stock, SKUs or weights. Keep the attribute columns as they are; they tell which row is which.',
								'simplified-admin-for-woocommerce'
							) }
						</li>
						<li>
							{ __(
								'Upload the file. Check the changes, then click Update.',
								'simplified-admin-for-woocommerce'
							) }
						</li>
					</ol>
					<div className="sawc-csv__buttons">
						<button
							type="button"
							className="sawc-button sawc-button--secondary"
							onClick={ download }
						>
							<Download />
							{ __(
								'Download CSV',
								'simplified-admin-for-woocommerce'
							) }
						</button>
						<button
							type="button"
							className="sawc-button sawc-button--secondary"
							onClick={ () => file.current?.click() }
						>
							<Upload />
							{ __(
								'Upload CSV',
								'simplified-admin-for-woocommerce'
							) }
						</button>
						<input
							ref={ file }
							type="file"
							accept=".csv,text/csv"
							hidden
							aria-label={ __(
								'CSV file',
								'simplified-admin-for-woocommerce'
							) }
							onChange={ ( e ) => {
								const picked = e.target.files?.[ 0 ];
								e.target.value = '';
								if ( picked ) {
									upload( picked );
								}
							} }
						/>
					</div>
					{ result && (
						<div
							className={ `sawc-csv__result${ result.updated ? '' : ' is-error' }` }
							role="status"
						>
							<p>
								{ result.updated
									? sprintf(
											/* translators: %d: number of variations. */
											_n(
												'Updated %d variation. Click Update to save.',
												'Updated %d variations. Click Update to save.',
												result.updated,
												'simplified-admin-for-woocommerce'
											),
											result.updated
										)
									: __(
											'No rows matched these variations. Keep the attribute columns or the SKU column from the download.',
											'simplified-admin-for-woocommerce'
										) }
							</p>
							{ result.unmatched.length > 0 && (
								<p>
									{ sprintf(
										/* translators: %s: line numbers, for example "4, 9". */
										__(
											'Skipped lines that match no variation: %s. New combinations are added with attribute values, not by import.',
											'simplified-admin-for-woocommerce'
										),
										result.unmatched.join( ', ' )
									) }
								</p>
							) }
							{ result.problems.slice( 0, 5 ).map( ( p ) => (
								<p key={ p }>{ p }</p>
							) ) }
						</div>
					) }
				</Popover>
			) }
		</span>
	);
}
