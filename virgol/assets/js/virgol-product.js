/**
 * VIRGOL single product page.
 *
 * Three progressive enhancements over WooCommerce's own markup:
 *  - the sticky buy bar appears after the summary scrolls away, and its "choose
 *    options" action jumps to the real variations form;
 *  - swatch buttons drive WooCommerce's own attribute <select> (which stays the single
 *    source of truth) and mirror its value in both directions;
 *  - a quantity stepper wraps the real quantity input, so the posted value is still
 *    WooCommerce's input.
 *
 * Without JavaScript the page keeps working: selects and the quantity field are exactly
 * what WooCommerce renders.
 */
( function () {
	'use strict';

	/* --------------------------------------------------------------- sticky bar */
	function initStickyBar() {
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

	/* ---------------------------------------------------------------- swatches */
	function syncSwatches( group, value ) {
		var buttons = group.querySelectorAll( '[data-vgl-swatch-value]' );

		Array.prototype.forEach.call( buttons, function ( button ) {
			var active = button.getAttribute( 'data-vgl-swatch-value' ) === value;
			button.classList.toggle( 'is-selected', active );
			button.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
		} );
	}

	function initSwatches() {
		var groups = document.querySelectorAll( '[data-vgl-swatches]' );

		if ( ! groups.length ) {
			return;
		}

		Array.prototype.forEach.call( groups, function ( group ) {
			var select = document.querySelector( 'select[name="' + group.getAttribute( 'data-vgl-swatches' ) + '"]' );

			if ( ! select ) {
				return;
			}

			syncSwatches( group, select.value );

			group.addEventListener( 'click', function ( event ) {
				var button = event.target.closest( '[data-vgl-swatch-value]' );

				if ( ! button ) {
					return;
				}

				select.value = button.getAttribute( 'data-vgl-swatch-value' );
				// jQuery-bound WooCommerce handlers plus the native form serializer.
				select.dispatchEvent( new Event( 'change', { bubbles: true } ) );

				if ( window.jQuery ) {
					window.jQuery( select ).trigger( 'change' );
				}

				syncSwatches( group, select.value );
			} );

			select.addEventListener( 'change', function () {
				syncSwatches( group, select.value );
			} );
		} );

		// WooCommerce resets every select when "Clear" is pressed.
		document.addEventListener( 'click', function ( event ) {
			if ( ! event.target.closest( '.reset_variations' ) ) {
				return;
			}

			Array.prototype.forEach.call( groups, function ( group ) {
				syncSwatches( group, '' );
			} );
		} );
	}

	/* ---------------------------------------------------------------- quantity */
	function initQuantity() {
		var inputs = document.querySelectorAll( 'form.cart .quantity input.qty' );

		if ( ! inputs.length ) {
			return;
		}

		Array.prototype.forEach.call( inputs, function ( input ) {
			if ( input.parentNode.querySelector( '[data-vgl-qty-step]' ) ) {
				return;
			}

			var wrapper = document.createElement( 'div' );
			wrapper.className = 'vgl-qty';

			var minus = document.createElement( 'button' );
			minus.type = 'button';
			minus.className = 'vgl-qty__btn';
			minus.setAttribute( 'data-vgl-qty-step', '-1' );
			minus.setAttribute( 'aria-label', 'کاهش تعداد' );
			minus.textContent = '−';

			var plus = document.createElement( 'button' );
			plus.type = 'button';
			plus.className = 'vgl-qty__btn';
			plus.setAttribute( 'data-vgl-qty-step', '1' );
			plus.setAttribute( 'aria-label', 'افزایش تعداد' );
			plus.textContent = '+';

			input.parentNode.insertBefore( wrapper, input );
			wrapper.appendChild( minus );
			wrapper.appendChild( input );
			wrapper.appendChild( plus );

			wrapper.addEventListener( 'click', function ( event ) {
				var button = event.target.closest( '[data-vgl-qty-step]' );

				if ( ! button ) {
					return;
				}

				var step = parseInt( button.getAttribute( 'data-vgl-qty-step' ), 10 );
				var min = parseInt( input.getAttribute( 'min' ) || '1', 10 );
				var max = parseInt( input.getAttribute( 'max' ) || '0', 10 );
				var next = ( parseInt( input.value, 10 ) || min ) + step;

				if ( next < min ) {
					next = min;
				}

				if ( max > 0 && next > max ) {
					next = max;
				}

				input.value = String( next );
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );

				if ( window.jQuery ) {
					window.jQuery( input ).trigger( 'change' );
				}
			} );
		} );
	}

	function init() {
		initStickyBar();
		initSwatches();
		initQuantity();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
