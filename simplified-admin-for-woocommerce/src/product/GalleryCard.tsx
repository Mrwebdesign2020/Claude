import { useEffect, useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { openMediaPickerMultiple } from '../lib/media';
import { move, useDragSort } from '../variations/useDragSort';
import { Close, Plus } from '../variations/icons';
import { writeValue } from './lib/form';
import { Card } from './ui';
import type { Photo } from './types';

type Props = {
	initial: Photo[];
	variable: boolean;
};

/**
 * Product image and gallery. The first photo is the product image
 * (_thumbnail_id), the rest the gallery (product_image_gallery).
 *
 * @param props          Card props.
 * @param props.initial  Photos when the page loaded.
 * @param props.variable Whether the product has variations.
 */
export function GalleryCard( { initial, variable }: Props ) {
	const [ photos, setPhotos ] = useState< Photo[] >( initial );
	const [ touched, setTouched ] = useState( false );

	useEffect( () => {
		if ( ! touched ) {
			return;
		}
		writeValue(
			'_thumbnail_id',
			photos[ 0 ] ? String( photos[ 0 ].id ) : '-1'
		);
		writeValue(
			'product_image_gallery',
			photos
				.slice( 1 )
				.map( ( p ) => p.id )
				.join( ',' )
		);
	}, [ photos, touched ] );

	const update = ( next: Photo[] ) => {
		setTouched( true );
		setPhotos( next );
	};
	const { dragging, over, itemProps } = useDragSort( ( from, to ) =>
		update( move( photos, from, to ) )
	);

	const add = () =>
		openMediaPickerMultiple(
			__( 'Product images', 'simplified-admin-for-woocommerce' ),
			( media ) => {
				const have = new Set( photos.map( ( p ) => p.id ) );
				update( [
					...photos,
					...media
						.filter( ( m ) => ! have.has( m.id ) )
						.map( ( m ) => ( { id: m.id, url: m.url } ) ),
				] );
			}
		);

	return (
		<Card
			title={ __(
				'Product image & gallery',
				'simplified-admin-for-woocommerce'
			) }
			id="sawc-card-gallery"
			action={
				<button
					type="button"
					className="sawc-link-button"
					onClick={ add }
				>
					{ __( 'Add images', 'simplified-admin-for-woocommerce' ) }
				</button>
			}
		>
			<ul className="sawc-pgallery">
				{ photos.map( ( photo, index ) => (
					<li
						key={ photo.id }
						className={ `sawc-pgallery__item${ index === 0 ? ' is-main' : '' }${
							dragging === index ? ' is-dragging' : ''
						}${ over === index && dragging !== index ? ' is-over' : '' }` }
						draggable
						{ ...itemProps( index ) }
					>
						<img src={ photo.url } alt="" />
						{ index === 0 && (
							<span className="sawc-pgallery__label">
								{ __(
									'Product image',
									'simplified-admin-for-woocommerce'
								) }
							</span>
						) }
						<button
							type="button"
							className="sawc-pgallery__remove"
							aria-label={ sprintf(
								/* translators: %d: position of the photo. */
								__(
									'Remove photo %d',
									'simplified-admin-for-woocommerce'
								),
								index + 1
							) }
							onClick={ () =>
								update(
									photos.filter( ( p ) => p.id !== photo.id )
								)
							}
						>
							<Close size={ 10 } />
						</button>
						<button
							type="button"
							className="sawc-pgallery__move"
							aria-label={ sprintf(
								/* translators: %d: position of the photo. */
								__(
									'Photo %d. Use the arrow keys to move it.',
									'simplified-admin-for-woocommerce'
								),
								index + 1
							) }
							onKeyDown={ ( e ) => {
								const step: Record< string, number > = {
									ArrowLeft: -1,
									ArrowRight: 1,
								};
								const to =
									e.key in step ? index + step[ e.key ] : -1;
								if ( to >= 0 && to < photos.length ) {
									e.preventDefault();
									update( move( photos, index, to ) );
									const target = e.currentTarget;
									requestAnimationFrame( () =>
										target
											.closest( '.sawc-pgallery' )
											?.querySelectorAll< HTMLButtonElement >(
												'.sawc-pgallery__move'
											)
											[ to ]?.focus()
									);
								}
							} }
						/>
					</li>
				) ) }
				<li className="sawc-pgallery__add">
					<button type="button" onClick={ add }>
						<Plus />
						<span>
							{ __( 'Add', 'simplified-admin-for-woocommerce' ) }
						</span>
					</button>
				</li>
			</ul>
			<p className="sawc-pcard__note">
				{ variable
					? __(
							'Tip: link images to a color in Variations — the product page then shows the right images per color.',
							'simplified-admin-for-woocommerce'
						)
					: __(
							'Drag to change the order. The first photo is the product image.',
							'simplified-admin-for-woocommerce'
						) }
			</p>
		</Card>
	);
}
