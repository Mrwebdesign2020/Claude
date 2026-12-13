/* Relaunch: runs a background job (scan or trial) one step per request, then reloads its report. */
( function () {
	const cfg = window.relaunchAdmin;
	const box = document.querySelector( '[data-relaunch-job]' );
	if ( ! cfg || ! box ) {
		return;
	}
	const job = box.dataset.relaunchJob;
	const bar = box.querySelector( '.relaunch-bar span' );
	const label = box.querySelector( '.relaunch-job-label' );
	const errorBox = box.querySelector( '.relaunch-job-error' );
	const startBtn = box.querySelector( '.relaunch-job-start' );
	let failures = 0;

	function post( action ) {
		const body = new URLSearchParams( { action, job, nonce: cfg.nonce } );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body } ).then( ( r ) => r.json() );
	}

	function show( state ) {
		bar.style.width = ( state.progress || 0 ) + '%';
		label.textContent = state.label || '';
	}

	function fail( message ) {
		errorBox.textContent = message;
		errorBox.hidden = false;
		if ( startBtn ) {
			startBtn.hidden = false;
			startBtn.textContent = 'Try again';
		}
	}

	function loop() {
		post( 'relaunch_job_step' )
			.then( ( res ) => {
				if ( ! res.success ) {
					throw new Error( ( res.data && res.data.message ) || 'Request failed' );
				}
				failures = 0;
				const state = res.data;
				show( state );
				if ( state.status === 'done' ) {
					window.location.href = cfg.urls[ job ];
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
		if ( startBtn ) {
			startBtn.hidden = true;
		}
		show( { progress: 0, label: 'Starting…' } );
		post( 'relaunch_job_start' ).then( ( res ) => {
			if ( ! res.success ) {
				fail( ( res.data && res.data.message ) || 'Could not start' );
				return;
			}
			loop();
		} );
	}

	if ( startBtn ) {
		startBtn.addEventListener( 'click', start );
	}
	document.querySelectorAll( '[data-relaunch-job-restart]' ).forEach( ( el ) =>
		el.addEventListener( 'click', () => {
			box.scrollIntoView( { behavior: 'smooth' } );
			start();
		} )
	);

	if ( box.dataset.autostart === 'start' ) {
		start();
	} else if ( box.dataset.autostart === 'resume' ) {
		loop();
	}
} )();
