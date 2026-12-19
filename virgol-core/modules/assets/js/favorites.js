/* VIRGOL favorites runtime: heart toggle + compare cap + guest capture (VGL-071). */
(function () {
	'use strict';

	var PENDING_KEY = 'virgol_fav_pending';

	function restRoot() {
		return (window.VirgolFavorites && window.VirgolFavorites.restRoot) || '/wp-json/virgol/v1';
	}

	function nonce() {
		return (window.VirgolFavorites && window.VirgolFavorites.nonce) || '';
	}

	function updateBadges(list, count) {
		var digits = '۰۱۲۳۴۵۶۷۸۹';
		var fa = String(count).replace(/\d/g, function (d) {
			return digits[parseInt(d, 10)];
		});

		document.querySelectorAll('.vgl-fav-count[data-list="' + list + '"]').forEach(function (badge) {
			badge.textContent = fa;
		});
	}

	function toggle(button) {
		var productId = parseInt(button.getAttribute('data-product-id') || '0', 10);
		var list = button.getAttribute('data-list') || 'favorite';

		if (!productId) {
			return;
		}

		button.disabled = true;

		fetch(restRoot() + '/favorites/toggle', {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': nonce()
			},
			body: JSON.stringify({
				product_id: productId,
				list: list
			})
		}).then(function (response) {
			return response.ok ? response.json() : null;
		}).then(function (data) {
			if (!data || typeof data.active === 'undefined') {
				return;
			}

			button.classList.toggle('vgl-fav-btn--active', !!data.active);
			updateBadges(list, data.count || 0);
		}).catch(function () {}).then(function () {
			button.disabled = false;
		});
	}

	function guestCapture(button) {
		try {
			window.localStorage.setItem(PENDING_KEY, JSON.stringify({
				product_id: button.getAttribute('data-product-id'),
				list: button.getAttribute('data-list') || 'favorite',
				time: Date.now()
			}));
		} catch (e) {
			/* storage unavailable - redirect only */
		}

		window.location.href = button.getAttribute('data-login-url') || '/my-account/';
	}

	function boot() {
		document.addEventListener('click', function (event) {
			var button = event.target.closest ? event.target.closest('.vgl-fav-btn') : null;

			if (!button) {
				return;
			}

			event.preventDefault();

			if (button.getAttribute('data-guest') === '1') {
				guestCapture(button);
				return;
			}

			toggle(button);
		});

		/* After login, replay a pending guest intent once. */
		var pending = null;

		try {
			pending = window.localStorage.getItem(PENDING_KEY);
		} catch (e) {
			pending = null;
		}

		if (pending && !document.querySelector('.vgl-fav-btn[data-guest="1"]')) {
			var intent = null;

			try {
				intent = JSON.parse(pending);
			} catch (e) {
				intent = null;
			}

			if (intent && intent.product_id) {
				var match = document.querySelector('.vgl-fav-btn[data-product-id="' + intent.product_id + '"]');

				if (!match) {
					fetch(restRoot() + '/favorites/toggle', {
						method: 'POST',
						credentials: 'same-origin',
						headers: {
							'Content-Type': 'application/json',
							'X-WP-Nonce': nonce()
						},
						body: JSON.stringify({
							product_id: parseInt(intent.product_id, 10),
							list: intent.list || 'favorite'
						})
					}).catch(function () {}).then(function () {
						try {
							window.localStorage.removeItem(PENDING_KEY);
						} catch (e) {
							/* ignore */
						}
					});
				}
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
