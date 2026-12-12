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

type RankMathSelect = { getTitle: () => string; getDescription: () => string };
type RankMathDispatch = {
	updateTitle: ( value: string ) => void;
	updateDescription: ( value: string ) => void;
};

declare global {
	interface Window {
		tinymce?: Tiny;
	}
}

type Store = {
	plugin: string;
	/** False when the page title is always the product title. */
	hasTitle: boolean;
	readTitle: () => string;
	writeTitle: ( value: string ) => void;
	readDescription: () => string;
	writeDescription: ( value: string ) => void;
};

/** Rank Math's editor data store, when Rank Math runs on this screen. */
function rankMath(): {
	select: RankMathSelect;
	dispatch: RankMathDispatch;
} | null {
	const data = window.wp?.data;
	const select = data?.select( 'rank-math' ) as RankMathSelect | undefined;
	if ( ! data || typeof select?.getTitle !== 'function' ) {
		return null;
	}
	return {
		select,
		dispatch: data.dispatch( 'rank-math' ) as RankMathDispatch,
	};
}

/** Where the search title and description are stored: Yoast SEO, Rank Math, or the short description. */
function adapter(): Store {
	if ( hasField( 'yoast_wpseo_metadesc' ) ) {
		return {
			plugin: 'Yoast SEO',
			hasTitle: true,
			readTitle: () => readValue( 'yoast_wpseo_title' ),
			writeTitle: ( v ) => writeValue( 'yoast_wpseo_title', v ),
			readDescription: () => readValue( 'yoast_wpseo_metadesc' ),
			writeDescription: ( v ) => writeValue( 'yoast_wpseo_metadesc', v ),
		};
	}
	// Rank Math keeps these in its data store and saves them when the form is sent.
	const rm = rankMath();
	if ( rm ) {
		return {
			plugin: 'Rank Math',
			hasTitle: true,
			readTitle: () => rm.select.getTitle() ?? '',
			writeTitle: ( v ) => rm.dispatch.updateTitle( v ),
			readDescription: () => rm.select.getDescription() ?? '',
			writeDescription: ( v ) => rm.dispatch.updateDescription( v ),
		};
	}
	return {
		plugin: '',
		hasTitle: false,
		readTitle: () => '',
		writeTitle: () => undefined,
		readDescription: () => plainText( editorContent( 'excerpt' ) ),
		writeDescription: ( v ) => setEditorContent( 'excerpt', v ),
	};
}

/** True when the search title or description was changed in Rank Math and not saved yet. */
export function seoStoreDirty(): boolean {
	const select = window.wp?.data?.select( 'rank-math' ) as
		{ getDirtyMetadata?: () => Record< string, unknown > } | undefined;
	const dirty = select?.getDirtyMetadata?.() ?? {};
	return 'rank_math_title' in dirty || 'rank_math_description' in dirty;
}

/** A title made of variables such as %title% is the plugin's default, not a written title. */
function writtenTitle( value: string ): string {
	return value.includes( '%' ) ? '' : value;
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
		writtenTitle( store.readTitle() )
	);
	const [ description, setDescription ] = useState( store.readDescription );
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

	const shownTitle = seoTitle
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
					{ store.hasTitle ? (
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
									store.writeTitle( e.target.value );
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
								store.writeDescription( e.target.value );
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
