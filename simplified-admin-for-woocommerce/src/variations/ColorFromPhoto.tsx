import { useEffect, useRef, useState, type MouseEvent } from 'react';
import { __ } from '@wordpress/i18n';
import type { Photo } from './types';

type Props = {
	photos: Photo[];
	onPick: ( hex: string ) => void;
	onCancel: () => void;
};

const hex = ( n: number ) => n.toString( 16 ).padStart( 2, '0' );

/**
 * Average colour of a small square around a point of an image, as #RRGGBB.
 * Averaging avoids picking a single stray pixel from fabric texture.
 * @param image
 * @param x     Position in the image's natural pixels.
 * @param y
 */
export function sampleColor(
	image: HTMLImageElement,
	x: number,
	y: number
): string | null {
	const canvas = document.createElement( 'canvas' );
	canvas.width = image.naturalWidth;
	canvas.height = image.naturalHeight;
	const context = canvas.getContext( '2d' );
	if ( ! context ) {
		return null;
	}
	context.drawImage( image, 0, 0 );
	const size = 5;
	const left = Math.max( 0, Math.round( x ) - 2 );
	const top = Math.max( 0, Math.round( y ) - 2 );
	let data: Uint8ClampedArray;
	try {
		data = context.getImageData( left, top, size, size ).data;
	} catch {
		// The image comes from another domain without permission to read it.
		return null;
	}
	let r = 0;
	let g = 0;
	let b = 0;
	let count = 0;
	for ( let i = 0; i < data.length; i += 4 ) {
		if ( data[ i + 3 ] > 0 ) {
			r += data[ i ];
			g += data[ i + 1 ];
			b += data[ i + 2 ];
			count++;
		}
	}
	if ( ! count ) {
		return null;
	}
	return `#${ hex( Math.round( r / count ) ) }${ hex(
		Math.round( g / count )
	) }${ hex( Math.round( b / count ) ) }`.toUpperCase();
}

/** Click a spot on a product photo to use its colour as the swatch. */
export function ColorFromPhoto( { photos, onPick, onCancel }: Props ) {
	const [ current, setCurrent ] = useState( 0 );
	const [ hover, setHover ] = useState< string | null >( null );
	const [ failed, setFailed ] = useState( false );
	const image = useRef< HTMLImageElement >( null );
	const photo = photos[ current ];

	useEffect( () => setFailed( false ), [ current ] );

	const at = ( e: MouseEvent< HTMLImageElement > ) => {
		const img = e.currentTarget;
		const rect = img.getBoundingClientRect();
		return sampleColor(
			img,
			( ( e.clientX - rect.left ) / rect.width ) * img.naturalWidth,
			( ( e.clientY - rect.top ) / rect.height ) * img.naturalHeight
		);
	};

	if ( ! photo ) {
		return null;
	}

	return (
		<div className="sawc-pick-color">
			<p className="sawc-popover__help">
				{ __(
					'Click the fabric to use its colour.',
					'simplified-admin-for-woocommerce'
				) }
			</p>
			<div className="sawc-pick-color__stage">
				{ /* eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-noninteractive-element-interactions -- the hex field next to it is the keyboard alternative. */ }
				<img
					ref={ image }
					src={ photo.url }
					alt=""
					crossOrigin="anonymous"
					onMouseMove={ ( e ) => setHover( at( e ) ) }
					onMouseLeave={ () => setHover( null ) }
					onClick={ ( e ) => {
						const color = at( e );
						if ( color ) {
							onPick( color );
						} else {
							setFailed( true );
						}
					} }
				/>
				{ hover && (
					<span
						className="sawc-pick-color__preview"
						style={ { background: hover } }
						aria-hidden="true"
					/>
				) }
			</div>
			{ photos.length > 1 && (
				<div className="sawc-pick-color__photos">
					{ photos.map( ( p, i ) => (
						<button
							key={ p.id }
							type="button"
							className={ `sawc-thumb sawc-thumb--small${ i === current ? ' is-selected' : '' }` }
							style={ { backgroundImage: `url(${ p.url })` } }
							onClick={ () => setCurrent( i ) }
							aria-label={ __(
								'Use this photo',
								'simplified-admin-for-woocommerce'
							) }
							aria-pressed={ i === current }
						/>
					) ) }
				</div>
			) }
			{ failed && (
				<p className="sawc-popover__help is-error" role="alert">
					{ __(
						'This photo cannot be read. Type the colour code instead.',
						'simplified-admin-for-woocommerce'
					) }
				</p>
			) }
			<div className="sawc-popover__actions">
				<button
					type="button"
					className="sawc-button sawc-button--tertiary"
					onClick={ onCancel }
				>
					{ __( 'Back', 'simplified-admin-for-woocommerce' ) }
				</button>
			</div>
		</div>
	);
}
