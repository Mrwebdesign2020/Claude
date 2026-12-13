/* Relaunch: drives the scan one step per request and reloads the report when it is done. */
( function () {
	const cfg = window.relaunchScan;
	const box = document.getElementById( 'relaunch-scan-run' );
	if ( ! cfg || ! box ) {
		return;
	}
	const bar = box.querySelector( '.relaunch-bar span' );
	const label = box.querySelector( '.relaunch-scan-label' );
	const errorBox = box.querySelector( '.relaunch-scan-error' );
	const startBtn = document.getElementById( 'relaunch-scan-start' );
	const againBtn = document.getElementById( 'relaunch-scan-again' );
	let failures = 0;

	function post( action ) {
		const body = new URLSearchParams( { action, nonce: cfg.nonce } );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body } ).then( ( r ) => r.json() );
	}

	function show( state ) {
		bar.style.width = ( state.progress || 0 ) + '%';
		label.textContent = state.label || '';
	}

	function fail( message ) {
		errorBox.textContent = message;
		errorBox.hidden = false;
		startBtn.hidden = false;
		startBtn.textContent = 'Try again';
	}

	function loop() {
		post( 'relaunch_scan_step' )
			.then( ( res ) => {
				if ( ! res.success ) {
					throw new Error( ( res.data && res.data.message ) || 'Request failed' );
				}
				failures = 0;
				const state = res.data;
				show( state );
				if ( state.status === 'done' ) {
					window.location.href = cfg.reportUrl;
				} else if ( state.status === 'error' ) {
					fail( state.error );
				} else {
					loop();
				}
			} )
			.catch( ( e ) => {
				// Cheap hosting sometimes drops a request: retry a few times before giving up.
				if ( ++failures <= 3 ) {
					setTimeout( loop, 2000 * failures );
				} else {
					fail( e.message );
				}
			} );
	}

	function start() {
		box.hidden = false;
		errorBox.hidden = true;
		startBtn.hidden = true;
		show( { progress: 0, label: 'Starting…' } );
		post( 'relaunch_scan_start' ).then( ( res ) => {
			if ( ! res.success ) {
				fail( ( res.data && res.data.message ) || 'Could not start the scan' );
				return;
			}
			loop();
		} );
	}

	startBtn && startBtn.addEventListener( 'click', start );
	againBtn && againBtn.addEventListener( 'click', () => {
		box.scrollIntoView( { behavior: 'smooth' } );
		start();
	} );

	if ( box.dataset.autostart === 'start' ) {
		start();
	} else if ( box.dataset.autostart === 'resume' ) {
		loop();
	}
} )();
