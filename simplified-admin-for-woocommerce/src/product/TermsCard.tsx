import { useCallback, useRef, useState } from 'react';
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';
import {
	hasField,
	readCheckedValues,
	readValue,
	writeCheckedValues,
	writeValue,
} from './lib/form';
import { TermPicker, type TermOption } from './TermPicker';
import { Card, Field } from './ui';

/** Terms of a hierarchical taxonomy from WordPress's checklist box: "Men › T-shirts". */
function checklistOptions( taxonomy: string ): TermOption[] {
	const list = document.getElementById( `${ taxonomy }checklist` );
	if ( ! list ) {
		return [];
	}
	const options: TermOption[] = [];
	list.querySelectorAll< HTMLInputElement >(
		'input[type="checkbox"]'
	).forEach( ( input ) => {
		const names: string[] = [];
		let item: Element | null = input.closest( 'li' );
		while ( item && list.contains( item ) ) {
			const own = item.querySelector( ':scope > label' );
			if ( own ) {
				names.unshift( ( own.textContent ?? '' ).trim() );
			}
			item = item.parentElement?.closest( 'li' ) ?? null;
		}
		options.push( { value: input.value, label: names.join( ' › ' ) } );
	} );
	return options;
}

function useHierarchical( taxonomy: string ) {
	const name = `tax_input[${ taxonomy }][]`;
	const [ options, setOptions ] = useState( () =>
		checklistOptions( taxonomy )
	);
	const [ selected, setSelected ] = useState( () =>
		readCheckedValues( name )
	);
	const change = useCallback(
		( values: string[] ) => {
			setSelected( values );
			writeCheckedValues( name, values );
		},
		[ name ]
	);
	const create = useCallback(
		async ( termName: string ) => {
			try {
				const term = await apiFetch< { id: number; name: string } >( {
					path: `/wp/v2/${ taxonomy }`,
					method: 'POST',
					data: { name: termName },
				} );
				const option = { value: String( term.id ), label: term.name };
				setOptions( ( current ) => [ ...current, option ] );
				return option;
			} catch {
				return null;
			}
		},
		[ taxonomy ]
	);
	return { options, selected, change, create, available: hasField( name ) };
}

const TAG_FIELD = 'tax_input[product_tag]';

/** Product categories, tags and brand. */
export function TermsCard() {
	const categories = useHierarchical( 'product_cat' );
	const brands = useHierarchical( 'product_brand' );

	const [ tags, setTags ] = useState< string[] >( () =>
		readValue( TAG_FIELD )
			.split( ',' )
			.map( ( t ) => t.trim() )
			.filter( Boolean )
	);
	const [ suggestions, setSuggestions ] = useState< string[] >( [] );
	const timer = useRef< number | undefined >( undefined );

	const changeTags = ( values: string[] ) => {
		setTags( values );
		writeValue( TAG_FIELD, values.join( ', ' ) );
	};
	const searchTags = ( text: string ) => {
		window.clearTimeout( timer.current );
		if ( text.trim().length < 2 ) {
			return;
		}
		timer.current = window.setTimeout( async () => {
			try {
				const found = await apiFetch< { name: string }[] >( {
					path: `/wp/v2/product_tag?search=${ encodeURIComponent( text.trim() ) }&per_page=8&_fields=name`,
				} );
				setSuggestions( found.map( ( t ) => t.name ) );
			} catch {
				setSuggestions( [] );
			}
		}, 250 );
	};
	const tagOptions = Array.from( new Set( [ ...tags, ...suggestions ] ) ).map(
		( t ) => ( { value: t, label: t } )
	);

	return (
		<Card
			title={ __(
				'Categories, tags & brand',
				'simplified-admin-for-woocommerce'
			) }
			id="sawc-card-terms"
		>
			{ categories.available && (
				<Field
					label={ __(
						'Product categories',
						'simplified-admin-for-woocommerce'
					) }
				>
					<TermPicker
						label={ __(
							'Product categories',
							'simplified-admin-for-woocommerce'
						) }
						options={ categories.options }
						selected={ categories.selected }
						onChange={ categories.change }
						onCreate={ categories.create }
						placeholder={ __(
							'Choose or add a category',
							'simplified-admin-for-woocommerce'
						) }
					/>
				</Field>
			) }
			{ hasField( TAG_FIELD ) && (
				<Field
					label={ __(
						'Product tags',
						'simplified-admin-for-woocommerce'
					) }
				>
					<TermPicker
						label={ __(
							'Product tags',
							'simplified-admin-for-woocommerce'
						) }
						options={ tagOptions }
						selected={ tags }
						onChange={ changeTags }
						onSearch={ searchTags }
						onCreate={ async ( name ) => ( {
							value: name,
							label: name,
						} ) }
						placeholder={ __(
							'Add tags',
							'simplified-admin-for-woocommerce'
						) }
					/>
				</Field>
			) }
			{ brands.available && (
				<Field
					label={ __( 'Brands', 'simplified-admin-for-woocommerce' ) }
				>
					<TermPicker
						label={ __(
							'Brands',
							'simplified-admin-for-woocommerce'
						) }
						options={ brands.options }
						selected={ brands.selected }
						onChange={ brands.change }
						onCreate={ brands.create }
						placeholder={ __(
							'Choose or add a brand',
							'simplified-admin-for-woocommerce'
						) }
					/>
				</Field>
			) }
		</Card>
	);
}
