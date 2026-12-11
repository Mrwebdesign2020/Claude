import { useState, type DragEvent } from 'react';

/** Moves one item of a list to another position. */
export function move< T >( list: T[], from: number, to: number ): T[] {
	if ( from === to || from < 0 || to < 0 || from >= list.length ) {
		return list;
	}
	const next = [ ...list ];
	const [ item ] = next.splice( from, 1 );
	next.splice( Math.min( to, next.length ), 0, item );
	return next;
}

/**
 * Drag and drop sorting with the browser's own drag events. Spread
 * itemProps( index ) on each item; onMove gets the old and new position.
 * @param onMove
 */
export function useDragSort( onMove: ( from: number, to: number ) => void ) {
	const [ dragging, setDragging ] = useState< number | null >( null );
	const [ over, setOver ] = useState< number | null >( null );

	const reset = () => {
		setDragging( null );
		setOver( null );
	};

	const itemProps = ( index: number ) => ( {
		onDragStart: ( e: DragEvent ) => {
			e.stopPropagation();
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData( 'text/plain', String( index ) );
			setDragging( index );
		},
		onDragOver: ( e: DragEvent ) => {
			if ( dragging === null ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			setOver( index );
		},
		onDrop: ( e: DragEvent ) => {
			if ( dragging === null ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			if ( dragging !== index ) {
				onMove( dragging, index );
			}
			reset();
		},
		onDragEnd: reset,
	} );

	return { dragging, over, itemProps };
}
