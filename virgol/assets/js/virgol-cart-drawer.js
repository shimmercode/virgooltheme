/**
 * VIRGOL cart drawer.
 *
 * Progressive enhancement on top of WooCommerce's own cart fragments:
 *  - the header cart link opens the drawer (without JS it still goes to /cart/);
 *  - WooCommerce's `added_to_cart` event opens it after an AJAX add-to-cart;
 *  - `wc_fragment_refresh` re-requests fragments so the panel is WooCommerce's own;
 *  - quantity, remove and coupon controls post to the theme's cart endpoint, which
 *    calls WooCommerce's cart API — the drawer renders whatever WooCommerce answers,
 *    including its error messages when a coupon is rejected;
 *  - the header mini-cart is refreshed from the same response fragments;
 *  - Escape, backdrop and the close button close it and restore focus;
 *  - focus is moved into the panel on open so keyboard users are not stranded, and
 *    returned to the triggering control when it closes.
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

	var config = window.VirgolCart || {};
	var busy = false;

	/**
	 * Posts an operation to the cart endpoint and applies the answer.
	 */
	function request( op, data ) {
		if ( busy || ! config.endpoint || ! drawer ) {
			return Promise.resolve( null );
		}

		busy = true;
		drawer.classList.add( 'is-busy' );

		var body = new URLSearchParams();
		body.set( 'op', op );
		body.set( 'nonce', config.nonce || '' );

		Object.keys( data || {} ).forEach( function ( key ) {
			var value = data[ key ];

			if ( value && 'object' === typeof value ) {
				Object.keys( value ).forEach( function ( inner ) {
					body.set( key + '[' + inner + ']', value[ inner ] );
				} );
			} else {
				body.set( key, value );
			}
		} );

		return fetch( config.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString(),
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( payload ) {
				apply( payload && payload.data ? payload.data : {} );
				return payload;
			} )
			.catch( function () {
				// No endpoint, no JS cart: send the shopper to the real cart page.
				if ( config.cartUrl ) {
					window.location.href = config.cartUrl;
				}
				return null;
			} )
			.then( function ( payload ) {
				busy = false;

				if ( drawer ) {
					drawer.classList.remove( 'is-busy' );
				}

				return payload;
			} );
	}

	/**
	 * Repaints from a cart response: content, count and WooCommerce's own fragments.
	 */
	function apply( data ) {
		if ( ! drawer || ! data ) {
			return;
		}

		if ( data.cart && 'undefined' !== typeof data.cart.count ) {
			drawer.setAttribute( 'data-count', String( data.cart.count ) );
		}

		// Remember where focus was: the content is about to be replaced.
		var active  = document.activeElement;
		var focused = null;

		if ( active && drawer.contains( active ) ) {
			[ 'data-vgl-cart-qty', 'data-vgl-cart-remove', 'data-vgl-cart-uncoupon' ].forEach( function ( attr ) {
				if ( ! focused && active.hasAttribute( attr ) ) {
					focused = { attr: attr, key: active.getAttribute( attr ) };
				}
			} );
		}

		var fragment = data.fragments && data.fragments[ 'div.vgl-cart-drawer' ] ? data.fragments[ 'div.vgl-cart-drawer' ] : '';

		if ( fragment ) {
			var template = document.createElement( 'template' );
			template.innerHTML = fragment.trim();

			var fresh = template.content.querySelector( '[data-vgl-cart-drawer]' );
			var content = fresh ? fresh.querySelector( '[data-vgl-cart-content]' ) : null;
			var current = drawer.querySelector( '[data-vgl-cart-content]' );
			var heading = drawer.querySelector( '.vgl-cart-drawer__count' );

			if ( content && current ) {
				current.innerHTML = content.innerHTML;
			}

			if ( fresh && heading ) {
				var freshHeading = fresh.querySelector( '.vgl-cart-drawer__count' );

				if ( freshHeading ) {
					heading.textContent = freshHeading.textContent;
				}
			}
		}

		// Whatever WooCommerce replaced in its own fragments (header counter, badge, total).
		Object.keys( data.fragments || {} ).forEach( function ( selector ) {
			if ( 'div.vgl-cart-drawer' === selector ) {
				return;
			}

			var targets = document.querySelectorAll( selector );

			if ( ! targets.length ) {
				return;
			}

			var template = document.createElement( 'template' );
			template.innerHTML = data.fragments[ selector ].trim();

			var replacement = template.content.firstElementChild;

			if ( replacement ) {
				targets.forEach( function ( target ) {
					target.replaceWith( replacement.cloneNode( true ) );
				} );
			}
		} );

		if ( focused && focused.key ) {
			var again = drawer.querySelector( '[' + focused.attr + '="' + focused.key + '"]' );

			if ( again && typeof again.focus === 'function' ) {
				again.focus( { preventScroll: true } );
			}
		}

		notices( data.notices || [], data.success );

		if ( window.jQuery ) {
			window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
		}
	}

	/**
	 * Shows WooCommerce's notices in the drawer's live region.
	 */
	function notices( list, success ) {
		var region = drawer ? drawer.querySelector( '[data-vgl-cart-notices]' ) : null;

		if ( ! region ) {
			return;
		}

		region.textContent = '';

		( list || [] ).forEach( function ( notice ) {
			var line = document.createElement( 'p' );
			line.className = 'vgl-cart-drawer__notice vgl-cart-drawer__notice--' + ( notice.type || 'info' );
			line.textContent = notice.message || '';
			region.appendChild( line );
		} );

		region.classList.toggle( 'has-errors', ! success );
	}

function bind() {
		drawer = document.querySelector( '[data-vgl-cart-drawer]' );

		if ( ! drawer ) {
			return;
		}

	function qtyInput( key ) {
		return drawer ? drawer.querySelector( '[data-vgl-cart-qty="' + key + '"]' ) : null;
	}

	function sendQty( key, value ) {
		var input = qtyInput( key );

		if ( ! input ) {
			return;
		}

		var max  = parseInt( input.getAttribute( 'max' ) || '0', 10 );
		var next = Math.max( 0, parseInt( value, 10 ) || 0 );

		if ( max > 0 && next > max ) {
			next = max;
		}

		request( 'qty', { key: key, quantity: next } );
	}

	function bindCartControls() {
		drawer.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '[data-vgl-cart-close]' ) ) {
				event.preventDefault();
				close();
				return;
			}

			var step = event.target.closest( '[data-vgl-cart-step]' );

			if ( step ) {
				event.preventDefault();

				var stepKey = step.getAttribute( 'data-vgl-cart-key' );
				var input   = qtyInput( stepKey );

				if ( input ) {
					sendQty( stepKey, ( parseInt( input.value, 10 ) || 0 ) + parseInt( step.getAttribute( 'data-vgl-cart-step' ), 10 ) );
				}

				return;
			}

			var remove = event.target.closest( '[data-vgl-cart-remove]' );

			if ( remove ) {
				event.preventDefault();
				request( 'remove', { key: remove.getAttribute( 'data-vgl-cart-remove' ) } );
				return;
			}

			var uncoupon = event.target.closest( '[data-vgl-cart-uncoupon]' );

			if ( uncoupon ) {
				event.preventDefault();
				request( 'uncoupon', { code: uncoupon.getAttribute( 'data-vgl-cart-uncoupon' ) } );
			}
		} );

		drawer.addEventListener( 'change', function ( event ) {
			var input = event.target.closest( '[data-vgl-cart-qty]' );

			if ( input ) {
				sendQty( input.getAttribute( 'data-vgl-cart-qty' ), input.value );
			}
		} );

		drawer.addEventListener( 'submit', function ( event ) {
			var form = event.target.closest( '[data-vgl-cart-coupon-form]' );

			if ( ! form ) {
				return;
			}

			event.preventDefault();

			var field = form.querySelector( 'input[name="code"]' );
			var code  = field ? field.value.trim() : '';

			if ( ! code ) {
				notices( [ { type: 'error', message: 'کد تخفیف را وارد کنید.' } ], false );
				return;
			}

			request( 'coupon', { code: code } );
		} );
	}

		bindCartControls();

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
