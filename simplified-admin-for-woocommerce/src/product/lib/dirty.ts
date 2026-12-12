/** Fields that change without the person changing anything. */
const IGNORED =
	/^(_wpnonce|_wp_http_referer|.*nonce.*|hidden_.*|original_.*|cur_.*|referredby|_wp_original_http_referer|post_ID|user_ID|action|originalaction|post_author|post_type|auto_draft|wp-preview|meta-box-order-nonce|closedpostboxesnonce|samplepermalinknonce|ajax_nonce.*|newproduct_cat.*|newproduct_cat_parent|newtag.*|_original_stock|sawc_.*)$/;

/**
 * A stable fingerprint of form entries, so "changed" means "different from
 * how the page loaded", not "an event fired".
 * @param entries Name/value pairs, as FormData gives them.
 */
export function fingerprint(
	entries: Iterable< [ string, unknown ] >
): string {
	const kept: string[] = [];
	for ( const [ name, value ] of entries ) {
		if ( typeof value !== 'string' || IGNORED.test( name ) ) {
			continue;
		}
		kept.push( `${ name }=${ value }` );
	}
	return kept.sort().join( '\n' );
}

/** Fingerprint of the product form right now. */
export function formFingerprint( form: HTMLFormElement ): string {
	return fingerprint( new FormData( form ).entries() );
}
