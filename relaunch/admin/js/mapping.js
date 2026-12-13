/* Relaunch mapping screen: builds the mapping JSON, shows transform options, live preview. */
( function () {
	'use strict';
	var form = document.getElementById( 'relaunch-mapping' );
	if ( ! form ) {
		return;
	}
	var cfg = window.relaunchMapping || { choices: {}, attrTerms: {} };
	var ajax = window.relaunchAdmin || {};
	var preview = document.getElementById( 'relaunch-preview' );
	var countEl = document.getElementById( 'relaunch-preview-count' );
	var index = 0;
	var count = 0;
	var timer = null;
	var seq = 0;

	function build() {
		var out = {};
		form.querySelectorAll( '[data-path]' ).forEach( function ( el ) {
			if ( el.type === 'radio' && ! el.checked ) {
				return;
			}
			if ( el.closest( '.relaunch-param' ) && el.closest( '.relaunch-param' ).hidden ) {
				return;
			}
			var path = JSON.parse( el.getAttribute( 'data-path' ) );
			var node = out;
			for ( var i = 0; i < path.length - 1; i++ ) {
				if ( typeof node[ path[ i ] ] !== 'object' || node[ path[ i ] ] === null ) {
					node[ path[ i ] ] = {};
				}
				node = node[ path[ i ] ];
			}
			node[ path[ path.length - 1 ] ] = el.value;
		} );
		return out;
	}

	function option( value, label, selected ) {
		var o = document.createElement( 'option' );
		o.value = value;
		o.textContent = label;
		if ( selected ) {
			o.selected = true;
		}
		return o;
	}

	// Fill a value select with the target's choices. Keeps the current pick.
	function fill( select, choices, extra ) {
		var current = select.options.length ? select.value : select.getAttribute( 'data-selected' ) || '';
		select.innerHTML = '';
		select.appendChild( option( '', '— not matched —', current === '' ) );
		Object.keys( choices || {} ).forEach( function ( k ) {
			select.appendChild( option( k, choices[ k ], current === k ) );
		} );
		( extra || [] ).forEach( function ( e ) {
			select.appendChild( option( e[ 0 ], e[ 1 ], current === e[ 0 ] ) );
		} );
		select.classList.toggle( 'is-unmatched', select.value === '' );
	}

	function refreshRow( key ) {
		var row = form.querySelector( '.relaunch-map-row[data-key="' + CSS.escape( key ) + '"]' );
		var params = form.querySelector( '.relaunch-params[data-key="' + CSS.escape( key ) + '"]' );
		if ( ! row || ! params ) {
			return;
		}
		var target = row.querySelector( '.relaunch-target' ).value;
		var transform = row.querySelector( '.relaunch-transform' ).value;
		var any = false;
		params.querySelectorAll( '.relaunch-param' ).forEach( function ( p ) {
			var show = p.getAttribute( 'data-for' ) === transform && target !== 'skip';
			p.hidden = ! show;
			any = any || show;
		} );
		params.hidden = ! any;
		row.querySelector( '.relaunch-transform' ).disabled = target === 'skip';
		params.querySelectorAll( '.relaunch-value' ).forEach( function ( s ) {
			fill( s, cfg.choices[ target ] || {}, [ [ '__skip', 'Leave out' ] ] );
		} );
		row.classList.toggle( 'is-unset', target === '' );
	}

	function refreshAttr( box ) {
		var target = box.querySelector( '.relaunch-attr-target' ).value;
		var table = box.querySelector( '.relaunch-attr-values' );
		table.hidden = target === 'local' || target === 'skip';
		box.querySelectorAll( '.relaunch-attr-value' ).forEach( function ( s ) {
			var terms = target === 'create' ? {} : cfg.attrTerms[ target ] || {};
			fill( s, terms, [ [ '__create', 'Create "' + s.getAttribute( 'data-old' ).trim() + '"' ] ] );
		} );
	}

	function loadPreview() {
		if ( ! preview ) {
			return;
		}
		var my = ++seq;
		preview.classList.add( 'is-loading' );
		var body = new FormData();
		body.append( 'action', 'relaunch_mapping_preview' );
		body.append( 'nonce', ajax.nonce );
		body.append( 'index', index );
		body.append( 'mapping_json', JSON.stringify( build() ) );
		fetch( ajax.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( r ) {
				if ( my !== seq ) {
					return;
				}
				preview.classList.remove( 'is-loading' );
				if ( ! r || ! r.success ) {
					preview.innerHTML = '<p class="relaunch-muted">Preview failed. Reload the page.</p>';
					return;
				}
				preview.innerHTML = r.data.html;
				count = r.data.count || 0;
				index = r.data.index || 0;
				if ( countEl ) {
					countEl.textContent = count ? index + 1 + ' / ' + count : '';
				}
			} )
			.catch( function () {
				if ( my === seq ) {
					preview.classList.remove( 'is-loading' );
					preview.innerHTML = '<p class="relaunch-muted">Preview failed. Check your connection.</p>';
				}
			} );
	}

	function schedule() {
		clearTimeout( timer );
		timer = setTimeout( loadPreview, 350 );
	}

	form.addEventListener( 'change', function ( e ) {
		var row = e.target.closest( '.relaunch-map-row, .relaunch-params' );
		if ( row ) {
			refreshRow( row.getAttribute( 'data-key' ) );
		}
		var attr = e.target.closest( '.relaunch-attr' );
		if ( attr && e.target.classList.contains( 'relaunch-attr-target' ) ) {
			refreshAttr( attr );
		}
		if ( e.target.tagName === 'SELECT' ) {
			e.target.classList.toggle( 'is-unmatched', e.target.value === '' && e.target.matches( '.relaunch-value, .relaunch-attr-value' ) );
		}
		schedule();
	} );
	form.addEventListener( 'input', function ( e ) {
		if ( e.target.tagName === 'INPUT' && e.target.type === 'text' ) {
			schedule();
		}
	} );

	document.querySelectorAll( '[data-preview]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			if ( ! count ) {
				return;
			}
			index = ( index + parseInt( b.getAttribute( 'data-preview' ), 10 ) + count ) % count;
			loadPreview();
		} );
	} );

	form.addEventListener( 'submit', function () {
		form.querySelector( '[name="mapping_json"]' ).value = JSON.stringify( build() );
	} );

	form.querySelectorAll( '.relaunch-map-row' ).forEach( function ( r ) {
		refreshRow( r.getAttribute( 'data-key' ) );
	} );
	form.querySelectorAll( '.relaunch-attr' ).forEach( refreshAttr );
	loadPreview();
} )();
