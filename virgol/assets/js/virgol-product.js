/**
 * VIRGOL single product page.
 *
 * Shows the sticky buy bar once the reader has scrolled past the summary, and makes
 * its "choose options" action jump to the real WooCommerce variations form.
 */
( function () {
	'use strict';

	function init() {
		var bar = document.querySelector( '[data-vgl-sticky-buy]' );

		if ( ! bar ) {
			return;
		}

		var threshold = parseInt( bar.getAttribute( 'data-threshold' ) || '600', 10 );
		var ticking = false;

		function update() {
			ticking = false;
			var show = window.scrollY > threshold;
			bar.hidden = ! show;
			document.documentElement.classList.toggle( 'vgl-sticky-buy-active', show );
		}

		window.addEventListener(
			'scroll',
			function () {
				if ( ticking ) {
					return;
				}

				ticking = true;
				window.requestAnimationFrame( update );
			},
			{ passive: true }
		);

		update();

		bar.addEventListener( 'click', function ( event ) {
			var goto = event.target.closest( '[data-vgl-sticky-goto-form]' );

			if ( ! goto ) {
				return;
			}

			var form = document.querySelector( 'form.variations_form, form.cart' );

			if ( form ) {
				event.preventDefault();
				form.scrollIntoView( { behavior: 'smooth', block: 'center' } );

				var first = form.querySelector( 'select, input' );

				if ( first && first.focus ) {
					first.focus( { preventScroll: true } );
				}
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
