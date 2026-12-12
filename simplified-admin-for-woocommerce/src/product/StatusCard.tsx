import { useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { readValue, writeValue } from './lib/form';
import {
	fromInputValue,
	isFuture,
	toInputValue,
	type DateParts,
} from './lib/dates';
import { Card, Check, useFormChecked, useFormValue } from './ui';

export type Target = 'publish' | 'draft' | 'pending' | 'private';

const readDate = (): DateParts => ( {
	aa: readValue( 'aa' ),
	mm: readValue( 'mm' ),
	jj: readValue( 'jj' ),
	hh: readValue( 'hh' ),
	mn: readValue( 'mn' ),
} );

type Props = {
	target: Target;
	onTarget: ( target: Target ) => void;
	canPublish: boolean;
	wasPublished: boolean;
	isNew: boolean;
	onScheduled: ( scheduled: boolean ) => void;
};

/** Status, visibility in the shop, featured, password and publish date. */
export function StatusCard( {
	target,
	onTarget,
	canPublish,
	wasPublished,
	isNew,
	onScheduled,
}: Props ) {
	const [ catalog, setCatalog ] = useFormValue( '_visibility' );
	const [ featured, setFeatured ] = useFormChecked( '_featured' );
	const [ password, setPassword ] = useFormValue( 'post_password' );
	const [ protectedOn, setProtectedOn ] = useState(
		() => readValue( 'visibility' ) === 'password'
	);
	const [ date, setDate ] = useState< DateParts >( readDate );
	const [ dateEdited, setDateEdited ] = useState( false );
	const [ editingDate, setEditingDate ] = useState( false );

	const future = isFuture( date );
	const changeDate = ( parts: DateParts ) => {
		setDate( parts );
		setDateEdited( true );
		( Object.keys( parts ) as ( keyof DateParts )[] ).forEach( ( key ) =>
			writeValue( key, parts[ key ] )
		);
		onScheduled( isFuture( parts ) );
	};

	const setProtected = ( on: boolean ) => {
		setProtectedOn( on );
		writeValue( 'visibility', on ? 'password' : 'public' );
		if ( ! on ) {
			setPassword( '' );
		}
	};

	const shownDate = toInputValue( date );
	const dateLabel = ( () => {
		if ( ! wasPublished && ! dateEdited && ! future ) {
			return __(
				'Publish immediately',
				'simplified-admin-for-woocommerce'
			);
		}
		const formatted = shownDate
			? new Date( shownDate ).toLocaleDateString( undefined, {
					day: 'numeric',
					month: 'short',
					year: 'numeric',
				} )
			: '';
		if ( future ) {
			return sprintf(
				/* translators: %s: date. */
				__( 'Scheduled for: %s', 'simplified-admin-for-woocommerce' ),
				formatted
			);
		}
		return sprintf(
			/* translators: %s: date. */
			__( 'Published on: %s', 'simplified-admin-for-woocommerce' ),
			formatted
		);
	} )();

	return (
		<Card
			title={ __( 'Status', 'simplified-admin-for-woocommerce' ) }
			id="sawc-card-status"
		>
			<label className="screen-reader-text" htmlFor="sawc-status">
				{ __( 'Status', 'simplified-admin-for-woocommerce' ) }
			</label>
			<select
				id="sawc-status"
				className="sawc-input"
				value={ target }
				onChange={ ( e ) => {
					const next = e.target.value as Target;
					onTarget( next );
					if ( next === 'private' ) {
						setProtectedOn( false );
					}
				} }
			>
				{ ( canPublish || wasPublished ) && (
					<option value="publish">
						{ future
							? __(
									'Scheduled',
									'simplified-admin-for-woocommerce'
								)
							: __(
									'Published',
									'simplified-admin-for-woocommerce'
								) }
					</option>
				) }
				<option value="draft">
					{ __( 'Draft', 'simplified-admin-for-woocommerce' ) }
				</option>
				<option value="pending">
					{ __(
						'Pending review',
						'simplified-admin-for-woocommerce'
					) }
				</option>
				{ canPublish && (
					<option value="private">
						{ __(
							'Private (only for logged-in staff)',
							'simplified-admin-for-woocommerce'
						) }
					</option>
				) }
			</select>

			<div
				className="sawc-pstatus__group"
				role="group"
				aria-labelledby="sawc-visibility-label"
			>
				<div className="sawc-pstatus__label" id="sawc-visibility-label">
					{ __( 'Visibility', 'simplified-admin-for-woocommerce' ) }
				</div>
				<Check
					label={ catalogLabel( catalog ) }
					checked={ catalog !== 'hidden' }
					onChange={ ( on ) =>
						setCatalog( on ? 'visible' : 'hidden' )
					}
				/>
				<Check
					label={ __(
						'Featured product',
						'simplified-admin-for-woocommerce'
					) }
					checked={ featured }
					onChange={ setFeatured }
				/>
				{ target !== 'private' && (
					<Check
						label={ __(
							'Password protected',
							'simplified-admin-for-woocommerce'
						) }
						checked={ protectedOn }
						onChange={ setProtected }
					/>
				) }
				{ protectedOn && target !== 'private' && (
					<input
						className="sawc-input"
						aria-label={ __(
							'Password',
							'simplified-admin-for-woocommerce'
						) }
						placeholder={ __(
							'Password',
							'simplified-admin-for-woocommerce'
						) }
						value={ password }
						onChange={ ( e ) => setPassword( e.target.value ) }
					/>
				) }
			</div>

			{ ! isNew || target === 'publish' ? (
				<div className="sawc-pstatus__date">
					{ editingDate ? (
						<>
							<label
								className="screen-reader-text"
								htmlFor="sawc-publish-date"
							>
								{ __(
									'Publish date',
									'simplified-admin-for-woocommerce'
								) }
							</label>
							<input
								id="sawc-publish-date"
								type="datetime-local"
								className="sawc-input"
								value={ shownDate }
								onChange={ ( e ) => {
									const parts = fromInputValue(
										e.target.value
									);
									if ( parts ) {
										changeDate( parts );
									}
								} }
							/>
							<button
								type="button"
								className="sawc-link-button"
								onClick={ () => setEditingDate( false ) }
							>
								{ __(
									'Done',
									'simplified-admin-for-woocommerce'
								) }
							</button>
						</>
					) : (
						<>
							<span>{ dateLabel }</span>
							{ ' · ' }
							<button
								type="button"
								className="sawc-link-button"
								onClick={ () => setEditingDate( true ) }
							>
								{ __(
									'Edit',
									'simplified-admin-for-woocommerce'
								) }
							</button>
						</>
					) }
				</div>
			) : null }
		</Card>
	);
}

/**
 * Label of the "show in the shop" checkbox for a catalog visibility.
 *
 * @param catalog The _visibility value.
 */
function catalogLabel( catalog: string ): string {
	if ( catalog === 'catalog' ) {
		return __(
			'Shop only (hidden in search results)',
			'simplified-admin-for-woocommerce'
		);
	}
	if ( catalog === 'search' ) {
		return __(
			'Search results only (hidden in the shop)',
			'simplified-admin-for-woocommerce'
		);
	}
	return __( 'Shop and search results', 'simplified-admin-for-woocommerce' );
}
