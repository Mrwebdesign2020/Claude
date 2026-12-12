import { __ } from '@wordpress/i18n';

export type Media = { id: number; url: string; filename: string };

type WpMediaFrame = {
	on: ( event: string, cb: () => void ) => void;
	open: () => void;
	state: () => {
		get: ( key: string ) => {
			first: () => { toJSON: () => any };
			toJSON: () => any[];
		};
	};
};

declare global {
	interface Window {
		wp?: {
			media?: ( options: Record< string, unknown > ) => WpMediaFrame;
			data?: {
				select: ( store: string ) => unknown;
				dispatch: ( store: string ) => unknown;
			};
		};
	}
}

/**
 * Opens the WordPress media modal for one image. Needs wp_enqueue_media().
 * @param title
 * @param onSelect
 */
export function openMediaPicker(
	title: string,
	onSelect: ( media: Media ) => void
): void {
	const media = window.wp?.media;
	if ( ! media ) {
		return;
	}
	const frame = media( {
		title,
		library: { type: 'image' },
		multiple: false,
		button: {
			text: __( 'Use this image', 'simplified-admin-for-woocommerce' ),
		},
	} );
	frame.on( 'select', () => {
		onSelect(
			toMedia( frame.state().get( 'selection' ).first().toJSON() )
		);
	} );
	frame.open();
}

const toMedia = ( attachment: any ): Media => ( {
	id: attachment.id,
	url: attachment.sizes?.medium?.url ?? attachment.url,
	filename: attachment.filename,
} );

/**
 * Opens the WordPress media modal for several images at once.
 * @param title
 * @param onSelect
 */
export function openMediaPickerMultiple(
	title: string,
	onSelect: ( media: Media[] ) => void
): void {
	const media = window.wp?.media;
	if ( ! media ) {
		return;
	}
	const frame = media( {
		title,
		library: { type: 'image' },
		multiple: 'add',
		button: {
			text: __( 'Add photos', 'simplified-admin-for-woocommerce' ),
		},
	} );
	frame.on( 'select', () =>
		onSelect( frame.state().get( 'selection' ).toJSON().map( toMedia ) )
	);
	frame.open();
}
