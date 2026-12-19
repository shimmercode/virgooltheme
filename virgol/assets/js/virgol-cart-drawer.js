/**
 * VIRGOL cart drawer.
 *
 * Progressive enhancement on top of WooCommerce's own cart fragments:
 *  - the header cart link opens the drawer (without JS it still goes to /cart/);
 *  - WooCommerce's `added_to_cart` event opens it after an AJAX add-to-cart;
 *  - `wc_fragment_refresh` re-requests fragments so the panel is WooCommerce's own;
 *  - Escape, backdrop and the close button close it and restore focus;
 *  - focus is moved into the panel on open so keyboard users are not stranded.
 */
( function ( $ ) {
	'use strict';

	var drawer = null;
	var lastTrigger = null;

	function panel() {
		return drawer ? drawer.querySelector( '.vgl-cart-drawer__panel' ) : null;
	}

	function focusables() {
		var p = panel();

		if ( ! p ) {
			return [];
		}

		return Array.prototype.filter.call(
			p.querySelectorAll( 'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])' ),
			function ( el ) {
				return el.offsetParent !== null;
			}
		);
	}

	function open( trigger ) {
		if ( ! drawer ) {
			return;
		}

		lastTrigger = trigger || null;
		drawer.hidden = false;
		drawer.setAttribute( 'aria-hidden', 'false' );
		document.documentElement.classList.add( 'vgl-cart-drawer-open' );

		var first = focusables()[ 0 ] || panel();

		if ( first && typeof first.focus === 'function' ) {
			first.focus();
		}

		// Ask WooCommerce for fresh fragments (count, totals, panel contents).
		if ( $( document.body ).trigger ) {
			$( document.body ).trigger( 'wc_fragment_refresh' );
		}
	}

	function close() {
		if ( ! drawer ) {
			return;
		}

		drawer.hidden = true;
		drawer.setAttribute( 'aria-hidden', 'true' );
		document.documentElement.classList.remove( 'vgl-cart-drawer-open' );

		if ( lastTrigger && typeof lastTrigger.focus === 'function' ) {
			lastTrigger.focus();
		}
	}

	function onKeydown( event ) {
		if ( ! drawer || drawer.hidden ) {
			return;
		}

		if ( 'Escape' === event.key ) {
			event.preventDefault();
			close();
			return;
		}

		if ( 'Tab' !== event.key ) {
			return;
		}

		var items = focusables();

		if ( ! items.length ) {
			return;
		}

		var first = items[ 0 ];
		var last = items[ items.length - 1 ];

		if ( event.shiftKey && document.activeElement === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	}

	function bind() {
		drawer = document.querySelector( '[data-vgl-cart-drawer]' );

		if ( ! drawer ) {
			return;
		}

		drawer.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '[data-vgl-cart-close]' ) ) {
				event.preventDefault();
				close();
			}
		} );

		document.addEventListener( 'keydown', onKeydown );

		document.addEventListener( 'click', function ( event ) {
			var trigger = event.target.closest( '[data-vgl-cart-open], .virgol-nav-cart' );

			if ( ! trigger || ! drawer ) {
				return;
			}

			// Only intercept when the drawer can actually open.
			event.preventDefault();
			open( trigger );
		} );

		if ( $( document.body ).on ) {
			$( document.body ).on( 'added_to_cart', function () {
				open( null );
			} );

			// The drawer itself was replaced by a fragment: rebind to the new node.
			$( document.body ).on( 'wc_fragments_refreshed wc_fragments_loaded', function () {
				var next = document.querySelector( '[data-vgl-cart-drawer]' );

				if ( next && next !== drawer ) {
					drawer = next;
				}
			} );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', bind );
	} else {
		bind();
	}

	window.VirgolCartDrawer = { open: open, close: close };
} )( window.jQuery );
