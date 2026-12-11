import { useEffect, useRef, type ReactNode } from 'react';

type Props = {
	label: string;
	onClose: () => void;
	children: ReactNode;
	align?: 'start' | 'end';
};

/** A small dialog under its trigger. Closes on Escape and on clicks outside. */
export function Popover( {
	label,
	onClose,
	children,
	align = 'start',
}: Props ) {
	const ref = useRef< HTMLDivElement >( null );

	useEffect( () => {
		// The WordPress media modal opens from inside popovers; using it is not "outside".
		const inMediaModal = ( target: EventTarget | null ) =>
			target instanceof Element &&
			!! target.closest( '.media-modal, .media-modal-backdrop' );
		const onKey = ( e: KeyboardEvent ) =>
			e.key === 'Escape' && ! inMediaModal( e.target ) && onClose();
		const onDown = ( e: MouseEvent ) => {
			if (
				ref.current &&
				! ref.current.contains( e.target as Node ) &&
				! inMediaModal( e.target )
			) {
				onClose();
			}
		};
		document.addEventListener( 'keydown', onKey );
		document.addEventListener( 'mousedown', onDown );
		ref.current?.querySelector< HTMLElement >( 'input, button' )?.focus();
		return () => {
			document.removeEventListener( 'keydown', onKey );
			document.removeEventListener( 'mousedown', onDown );
		};
	}, [ onClose ] );

	return (
		<div
			ref={ ref }
			className={ `sawc-popover sawc-popover--${ align }` }
			role="dialog"
			aria-label={ label }
		>
			{ children }
		</div>
	);
}
