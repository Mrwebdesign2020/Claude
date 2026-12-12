/**
 * A rounded top for a chart axis and the gridline values below it:
 * 0, 250, 500, 750, 1000 for a maximum of 913.
 */
export function niceTicks( max: number, count = 4 ): number[] {
	if ( max <= 0 ) {
		return [ 0, 1 ];
	}
	const raw = max / count;
	const power = 10 ** Math.floor( Math.log10( raw ) );
	const step =
		[ 1, 2, 2.5, 5, 10 ]
			.map( ( m ) => m * power )
			.find( ( s ) => s >= raw ) ?? 10 * power;
	const ticks: number[] = [];
	for ( let v = 0; v < max + step * 0.999; v += step ) {
		ticks.push( Math.round( v * 100 ) / 100 );
	}
	return ticks;
}

/** SVG path through points; gaps are not expected (missing days are 0). */
export function linePath( points: [ number, number ][] ): string {
	return points
		.map(
			( [ x, y ], i ) =>
				`${ i ? 'L' : 'M' }${ x.toFixed( 1 ) },${ y.toFixed( 1 ) }`
		)
		.join( '' );
}

/** Indexes of the x-axis labels: about five, always the first and last. */
export function labelIndexes( length: number, wanted = 5 ): number[] {
	if ( length <= wanted ) {
		return Array.from( { length }, ( _, i ) => i );
	}
	const step = ( length - 1 ) / ( wanted - 1 );
	return Array.from( { length: wanted }, ( _, i ) => Math.round( i * step ) );
}
