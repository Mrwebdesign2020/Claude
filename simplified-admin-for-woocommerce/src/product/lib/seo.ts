/** Shortens text to what search engines usually show, at a word boundary. */
export function snippet( text: string, max: number ): string {
	const clean = text.replace( /\s+/g, ' ' ).trim();
	if ( clean.length <= max ) {
		return clean;
	}
	const cut = clean.slice( 0, max - 1 );
	const space = cut.lastIndexOf( ' ' );
	return (
		( space > max * 0.6 ? cut.slice( 0, space ) : cut ).replace(
			/[\s,.;:–-]+$/,
			''
		) + '…'
	);
}

/** Text of an HTML description, without tags or shortcodes. */
export function plainText( html: string ): string {
	const doc = new DOMParser().parseFromString( html, 'text/html' );
	return ( doc.body.textContent ?? '' )
		.replace( /\[[^\]]+\]/g, ' ' )
		.replace( /\s+/g, ' ' )
		.trim();
}

/** "Essential Organic T-Shirt" => "essential-organic-t-shirt", like WordPress makes slugs. */
export function slugify( text: string ): string {
	return text
		.normalize( 'NFD' )
		.replace( /[̀-ͯ]/g, '' )
		.toLowerCase()
		.replace( /[^a-z0-9]+/g, '-' )
		.replace( /^-+|-+$/g, '' );
}

/** "studiobasics.nl › products › essential-organic-t-shirt" */
export function breadcrumb(
	siteUrl: string,
	base: string,
	slug: string
): string {
	let host = siteUrl;
	try {
		const url = new URL( siteUrl );
		host = url.host + url.pathname.replace( /\/$/, '' );
	} catch {}
	return [ host, base, slug ].filter( Boolean ).join( ' › ' );
}
