/* Relaunch: runs background jobs (scan, trial, migrate, undo) one step per request, then reloads the page. */
( function () {
	const cfg = window.relaunchAdmin;
	if ( ! cfg ) {
		return;
	}

	function post( action, job, extra ) {
		const body = new URLSearchParams( Object.assign( { action, job, nonce: cfg.nonce }, extra || {} ) );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body } ).then( ( r ) => r.json() );
	}

	function runner( box ) {
		const job = box.dataset.relaunchJob;
		const bar = box.querySelector( '.relaunch-bar span' );
		const label = box.querySelector( '.relaunch-job-label' );
		const errorBox = box.querySelector( '.relaunch-job-error' );
		const startBtn = box.querySelector( '.relaunch-job-start' );
		const pauseBtn = box.querySelector( '.relaunch-job-pause' );
		const resumeBtn = box.querySelector( '.relaunch-job-resume' );
		let failures = 0;
		let paused = false;

		function show( state ) {
			bar.style.width = ( state.progress || 0 ) + '%';
			label.textContent = state.label || '';
		}

		function controls( running ) {
			if ( pauseBtn ) {
				pauseBtn.hidden = ! running;
				pauseBtn.disabled = false;
			}
			if ( resumeBtn ) {
				resumeBtn.hidden = running;
			}
		}

		function fail( message ) {
			errorBox.textContent = message;
			errorBox.hidden = false;
			if ( startBtn ) {
				startBtn.hidden = false;
				startBtn.textContent = 'Try again';
			}
			controls( false );
			if ( resumeBtn ) {
				resumeBtn.hidden = true;
			}
		}

		function loop() {
			if ( paused ) {
				return;
			}
			post( 'relaunch_job_step', job )
				.then( ( res ) => {
					if ( ! res.success ) {
						throw new Error( ( res.data && res.data.message ) || 'Request failed' );
					}
					failures = 0;
					const state = res.data;
					show( state );
					if ( state.status === 'done' ) {
						window.location.href = cfg.urls[ job ] || window.location.href;
					} else if ( state.status === 'error' ) {
						fail( state.error );
					} else if ( state.status === 'paused' ) {
						paused = true;
						controls( false );
					} else if ( state.status === 'running' ) {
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

		function start( extra ) {
			box.hidden = false;
			errorBox.hidden = true;
			if ( startBtn ) {
				startBtn.hidden = true;
			}
			paused = false;
			show( { progress: 0, label: 'Starting…' } );
			post( 'relaunch_job_start', job, extra ).then( ( res ) => {
				if ( ! res.success ) {
					fail( ( res.data && res.data.message ) || 'Could not start' );
					return;
				}
				controls( true );
				show( res.data );
				loop();
			} );
		}

		if ( startBtn ) {
			startBtn.addEventListener( 'click', () => start( box.dataset.params ? JSON.parse( box.dataset.params ) : {} ) );
		}
		if ( pauseBtn ) {
			pauseBtn.addEventListener( 'click', () => {
				pauseBtn.disabled = true;
				paused = true;
				post( 'relaunch_job_pause', job ).then( ( res ) => {
					if ( res.success ) {
						show( res.data );
					}
					controls( false );
				} );
			} );
		}
		if ( resumeBtn ) {
			resumeBtn.addEventListener( 'click', () => {
				post( 'relaunch_job_resume', job ).then( ( res ) => {
					if ( ! res.success ) {
						fail( ( res.data && res.data.message ) || 'Could not resume' );
						return;
					}
					paused = false;
					controls( true );
					loop();
				} );
			} );
		}

		if ( box.dataset.autostart === 'start' ) {
			start( box.dataset.params ? JSON.parse( box.dataset.params ) : {} );
		} else if ( box.dataset.autostart === 'resume' ) {
			controls( true );
			loop();
		} else if ( box.dataset.autostart === 'paused' ) {
			paused = true;
			controls( false );
		}
		return { start };
	}

	const runners = {};
	document.querySelectorAll( '[data-relaunch-job]' ).forEach( ( box ) => {
		runners[ box.dataset.relaunchJob ] = runner( box );
	} );

	// Buttons elsewhere on the page that (re)start a job, e.g. "Run the trial again" or "Undo this run".
	document.querySelectorAll( '[data-relaunch-job-restart]' ).forEach( ( el ) =>
		el.addEventListener( 'click', () => {
			const r = runners[ el.dataset.relaunchJobRestart ];
			if ( ! r || ( el.dataset.confirm && ! window.confirm( el.dataset.confirm ) ) ) {
				return;
			}
			document.querySelector( '[data-relaunch-job="' + el.dataset.relaunchJobRestart + '"]' ).scrollIntoView( { behavior: 'smooth' } );
			r.start( el.dataset.params ? JSON.parse( el.dataset.params ) : {} );
		} )
	);
} )();
