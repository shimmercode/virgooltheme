/**
 * VIRGOL Modules - Price alert form (VGL-066).
 *
 * Vanilla JS (no jQuery), RTL-safe (no direction assumptions - all copy
 * comes from PHP data attributes), submits through fetch to the public
 * virgol/v1/price-alerts endpoint. The X-WP-Nonce header is attached only
 * for logged-in visitors (guests hit the rate-limited public route).
 */
( function () {
	'use strict';

	function collect( form ) {
		var email = form.querySelector( 'input[name="vgl_price_alert_email"]' );
		var phone = form.querySelector( 'input[name="vgl_price_alert_phone"]' );
		var target = form.querySelector( 'input[name="vgl_price_alert_target"]' );
		var backInStock = form.querySelector( 'input[name="vgl_price_alert_back_in_stock"]' );
		var priceDrop = form.querySelector( 'input[name="vgl_price_alert_price_drop"]' );
		var payload = {
			product_id: parseInt( form.getAttribute( 'data-product' ), 10 ) || 0,
			want_back_in_stock: ! ! ( backInStock && backInStock.checked ),
			want_price_drop: ! ! ( priceDrop ? priceDrop.checked : true )
		};

		if ( email && email.value ) {
			payload.email = email.value.trim();
		}

		if ( phone && phone.value ) {
			payload.phone = phone.value.trim();
		}

		if ( target && target.value ) {
			payload.target_price = parseFloat( target.value ) || 0;
		}

		return payload;
	}

	function submit( form ) {
		var result = form.querySelector( '.vgl-price-alert-result' );
		var button = form.querySelector( '.vgl-price-alert-submit' );
		var headers = { 'Content-Type': 'application/json' };

		if ( form.getAttribute( 'data-logged-in' ) === '1' && form.getAttribute( 'data-nonce' ) ) {
			headers[ 'X-WP-Nonce' ] = form.getAttribute( 'data-nonce' );
		}

		if ( button ) {
			button.disabled = true;
		}

		if ( result ) {
			result.textContent = '';
		}

		window.fetch( form.getAttribute( 'data-rest' ), {
			method: 'POST',
			headers: headers,
			credentials: 'same-origin',
			body: JSON.stringify( collect( form ) )
		} )
			.then( function ( res ) {
				return res.json().catch( function () {
					return { ok: res.ok };
				} );
			} )
			.then( function ( body ) {
				if ( result ) {
					result.textContent = ( body && body.ok )
						? ( form.getAttribute( 'data-msg-success' ) || '' )
						: ( form.getAttribute( 'data-msg-error' ) || '' );
				}
			} )
			.catch( function () {
				if ( result ) {
					result.textContent = form.getAttribute( 'data-msg-error' ) || '';
				}
			} )
			.finally( function () {
				if ( button ) {
					button.disabled = false;
				}
			} );
	}

	function init() {
		var forms = document.querySelectorAll( '.vgl-price-alert-form' );

		Array.prototype.forEach.call( forms, function ( form ) {
			var button = form.querySelector( '.vgl-price-alert-submit' );

			if ( ! button || button.getAttribute( 'data-vgl-bound' ) === '1' ) {
				return;
			}

			button.setAttribute( 'data-vgl-bound', '1' );
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				submit( form );
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
