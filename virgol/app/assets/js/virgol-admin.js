/**
 * VIRGOL Core - Admin behaviors (real REST calls through wp.apiFetch).
 * Module activate/deactivate with confirm + inline feedback.
 */
( function ( window, document ) {
	'use strict';

	var config = window.VirgolAdmin || {};

	function feedback( message, isError ) {
		var box = document.querySelector( '.virgol-feedback' );

		if ( ! box ) {
			return;
		}

		box.textContent = message;
		box.style.color = isError ? '#b91c1c' : '';
	}

	function toggleModule( button ) {
		var moduleId    = button.getAttribute( 'data-module' );
		var nextState   = button.getAttribute( 'data-next-state' );
		var confirmText = config.i18n && config.i18n.confirmToggle ? config.i18n.confirmToggle : 'Are you sure?';

		if ( ! window.confirm( confirmText ) ) {
			return;
		}

		button.disabled = true;

		feedback(
			'activate' === nextState
				? ( config.i18n ? config.i18n.activating : '' )
				: ( config.i18n ? config.i18n.deactivating : '' )
		);

		window.wp.apiFetch( {
			path: '/' + ( config.restRoot || 'virgol/v1' ) + '/modules/' + moduleId + '/' + nextState,
			method: 'POST'
		} ).then( function () {
			window.location.reload();
		} ).catch( function ( error ) {
			button.disabled = false;

			var message = error && error.message ? error.message : ( config.i18n ? config.i18n.error : 'Error' );

			feedback( message, true );
		} );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '.vg-module-toggle' ) : null;

		if ( button ) {
			event.preventDefault();
			toggleModule( button );
		}
	} );
}( window, document ) );
