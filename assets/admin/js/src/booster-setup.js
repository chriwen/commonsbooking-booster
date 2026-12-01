/* Setup of the booster (progress bar, steps via AJAX), see src/Service/Booster/SettingsView.php::renderSetup(). */
/* The admin script is loaded in the head, so wait for the markup. */
document.addEventListener( 'DOMContentLoaded', function () {
	var box = document.getElementById( 'cb-booster-setup' );
	if ( ! box || ! window.fetch || ! window.FormData ) {
		return;
	}
	var button = box.querySelector( '.cb-booster-setup-button' );
	var status = box.querySelector( '.cb-booster-setup-status' ), label = box.querySelector( '.cb-booster-bar-label' );
	var fill = box.querySelector( '.cb-booster-bar-fill' ), text = box.querySelector( '.cb-booster-bar-text' );
	var running = false, failures = 0;
	/* Disables the button while a step runs, so the setup is not started twice. */
	function setBusy( busy ) {
		running = busy;
		button.classList.toggle( 'disabled', busy );
		button.setAttribute( 'aria-disabled', busy ? 'true' : 'false' );
	}
	/* Ends the setup and shows the final message. */
	function stop( message ) {
		setBusy( false );
		status.textContent = message;
	}
	/* Runs one setup step via AJAX (about 8 s on the server) and schedules the next until it is done. */
	function step() {
		var data = new FormData();
		data.append( 'action', button.dataset.action );
		data.append( '_wpnonce', button.dataset.nonce );
		fetch( box.dataset.ajax, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}
				return response.json();
			} )
			.then( function ( response ) {
				if ( ! response || ! response.success ) {
					throw new Error( 'step failed' );
				}
				var result = response.data;
				failures = 0;
				if ( result.phase === 'calendars' ) {
					label.textContent = box.dataset.calendars;
				}
				fill.style.width = result.percent + '%';
				text.textContent = result.percent + ' %';
				status.textContent = result.message;
				if ( result.done ) {
					fill.className = 'cb-booster-bar-fill cb-booster-ok';
					window.setTimeout( function () { window.location.assign( box.dataset.done ); }, 1200 );
					return;
				}
				window.setTimeout( step, result.busy ? 3000 : 100 );
			} )
			.catch( function () {
				// a single failure (e.g. a time limit of the server) is retried
				if ( ++failures < 3 ) {
					window.setTimeout( step, 3000 );
					return;
				}
				stop( box.dataset.error );
			} );
	}
	/* Starts the setup when the button is clicked. */
	function start() {
		if ( running ) {
			return;
		}
		setBusy( true );
		failures = 0;
		status.textContent = box.dataset.started;
		step();
	}
	button.addEventListener( 'click', function ( event ) {
		event.preventDefault();
		start();
	} );
	if ( box.dataset.autostart === '1' ) {
		start();
	}
} );
