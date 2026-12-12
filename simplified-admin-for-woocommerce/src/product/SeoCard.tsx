import { useEffect, useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { hasField, readValue, writeValue } from './lib/form';
import { breadcrumb, plainText, slugify, snippet } from './lib/seo';
import { Card, Field } from './ui';
import type { BootData } from './types';

type Editor = {
	getContent: () => string;
	setContent: ( html: string ) => void;
	isHidden?: () => boolean;
	save?: () => void;
};
type Tiny = { get: ( id: string ) => Editor | null };

declare global {
	interface Window {
		tinymce?: Tiny;
	}
}

/** Where the search title and description are stored: Yoast SEO, Rank Math, or the short description. */
function adapter() {
	if ( hasField( 'yoast_wpseo_metadesc' ) ) {
		return {
			plugin: 'Yoast SEO',
			title: 'yoast_wpseo_title',
			description: 'yoast_wpseo_metadesc',
		};
	}
	if ( hasField( 'rank_math_description' ) ) {
		return {
			plugin: 'Rank Math',
			title: 'rank_math_title',
			description: 'rank_math_description',
		};
	}
	return { plugin: '', title: '', description: 'excerpt' };
}

/** The HTML of a classic editor field, from TinyMCE when it is showing. */
export function editorContent( id: string ): string {
	const editor = window.tinymce?.get( id );
	if ( editor && ! editor.isHidden?.() ) {
		return editor.getContent();
	}
	return readValue( id );
}

function setEditorContent( id: string, text: string ) {
	const editor = window.tinymce?.get( id );
	if ( editor && ! editor.isHidden?.() ) {
		editor.setContent( text );
		editor.save?.();
	}
	writeValue( id, text );
}

type Props = {
	boot: BootData;
	title: string;
	priceLine: string;
};

/** Google-style preview of the product, with its search title, description and URL. */
export function SeoCard( { boot, title, priceLine }: Props ) {
	const [ store ] = useState( adapter );
	const [ editing, setEditing ] = useState( false );
	const [ seoTitle, setSeoTitle ] = useState( () =>
		store.title ? readValue( store.title ) : ''
	);
	const [ description, setDescription ] = useState( () =>
		store.description === 'excerpt'
			? plainText( editorContent( 'excerpt' ) )
			: readValue( store.description )
	);
	const [ slug, setSlug ] = useState( () => readValue( 'post_name' ) );
	const [ fallback, setFallback ] = useState( '' );

	// Without a description, search engines show the start of the product description.
	useEffect( () => {
		const update = () =>
			setFallback( plainText( editorContent( 'content' ) ) );
		update();
		const timer = window.setInterval( update, 2000 );
		return () => window.clearInterval( timer );
	}, [] );

	const shownTitle =
		seoTitle && ! seoTitle.includes( '%' )
			? seoTitle
			: `${ title || __( 'Product name', 'simplified-admin-for-woocommerce' ) } – ${ boot.site.name }`;
	const shownSlug = slug || slugify( title );

	return (
		<Card
			title={ __(
				'Search engine listing',
				'simplified-admin-for-woocommerce'
			) }
			id="sawc-card-seo"
			action={
				<button
					type="button"
					className="sawc-link-button"
					aria-expanded={ editing }
					onClick={ () => setEditing( ! editing ) }
				>
					{ editing
						? __( 'Done', 'simplified-admin-for-woocommerce' )
						: __( 'Edit', 'simplified-admin-for-woocommerce' ) }
				</button>
			}
		>
			<div className="sawc-pseo">
				<div className="sawc-pseo__site">{ boot.site.name }</div>
				<div className="sawc-pseo__url">
					{ breadcrumb( boot.site.url, boot.site.base, shownSlug ) }
				</div>
				<div className="sawc-pseo__title">
					{ snippet( shownTitle, 65 ) }
				</div>
				<p className="sawc-pseo__description">
					{ snippet( description || fallback, 160 ) ||
						__(
							'Add a description so people know what they will find.',
							'simplified-admin-for-woocommerce'
						) }
				</p>
				{ priceLine && (
					<div className="sawc-pseo__price">{ priceLine }</div>
				) }
			</div>

			{ editing && (
				<div className="sawc-pseo__form">
					{ store.title ? (
						<Field
							label={ __(
								'Page title',
								'simplified-admin-for-woocommerce'
							) }
							htmlFor="sawc-seo-title"
							help={ sprintf(
								/* translators: 1: number of characters, 2: plugin name. */
								__(
									'%1$d of 60 characters · saved in %2$s',
									'simplified-admin-for-woocommerce'
								),
								seoTitle.length,
								store.plugin
							) }
						>
							<input
								id="sawc-seo-title"
								className="sawc-input"
								value={ seoTitle }
								placeholder={ shownTitle }
								onChange={ ( e ) => {
									setSeoTitle( e.target.value );
									writeValue( store.title, e.target.value );
								} }
							/>
						</Field>
					) : (
						<p className="sawc-pcard__note">
							{ __(
								'The page title is the product title. Install an SEO plugin such as Yoast SEO or Rank Math to write a separate one.',
								'simplified-admin-for-woocommerce'
							) }
						</p>
					) }
					<Field
						label={
							store.plugin
								? __(
										'Meta description',
										'simplified-admin-for-woocommerce'
									)
								: __(
										'Short description',
										'simplified-admin-for-woocommerce'
									)
						}
						htmlFor="sawc-seo-description"
						help={
							store.plugin
								? sprintf(
										/* translators: %d: number of characters. */
										__(
											'%d of 160 characters',
											'simplified-admin-for-woocommerce'
										),
										description.length
									)
								: __(
										'Also shown next to the price on the product page.',
										'simplified-admin-for-woocommerce'
									)
						}
					>
						<textarea
							id="sawc-seo-description"
							className="sawc-input sawc-textarea"
							rows={ 3 }
							value={ description }
							onChange={ ( e ) => {
								setDescription( e.target.value );
								if ( store.description === 'excerpt' ) {
									setEditorContent(
										'excerpt',
										e.target.value
									);
								} else {
									writeValue(
										store.description,
										e.target.value
									);
								}
							} }
						/>
					</Field>
					<Field
						label={ __(
							'URL handle',
							'simplified-admin-for-woocommerce'
						) }
						htmlFor="sawc-seo-slug"
					>
						<input
							id="sawc-seo-slug"
							className="sawc-input"
							value={ slug }
							placeholder={ slugify( title ) }
							onChange={ ( e ) => {
								setSlug( e.target.value );
								writeValue( 'post_name', e.target.value );
							} }
						/>
					</Field>
				</div>
			) }
		</Card>
	);
}
