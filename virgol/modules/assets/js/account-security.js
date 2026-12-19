/* VIRGOL account security runtime: destroy other sessions + password change (VGL-072). */
(function () {
	'use strict';

	function page() {
		return document.querySelector('.virgol-security-page');
	}

	function config() {
		var root = page();
		return {
			rest: root ? (root.getAttribute('data-rest') || '/wp-json/virgol/v1/account') : '/wp-json/virgol/v1/account',
			nonce: root ? (root.getAttribute('data-nonce') || '') : ''
		};
	}

	function status(message, ok) {
		var note = document.querySelector('.virgol-security-page .vgl-sec-status');

		if (!note) {
			note = document.createElement('p');
			note.className = 'vgl-sec-status';
			var root = page();

			if (root) {
				root.appendChild(note);
			}
		}

		note.textContent = message;
		note.className = 'vgl-sec-status' + (ok ? ' vgl-sec-status--ok' : '');
		note.hidden = false;
	}

	function post(path, payload, done) {
		var cfg = config();

		fetch(cfg.rest + path, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.nonce
			},
			body: JSON.stringify(payload)
		}).then(function (response) {
			return response.json().then(function (data) {
				return { ok: response.ok, data: data };
			});
		}).then(function (result) {
			done(result);
		}).catch(function () {
			done({ ok: false, data: null });
		});
	}

	function boot() {
		var root = page();

		if (!root) {
			return;
		}

		root.addEventListener('click', function (event) {
			var button = event.target.closest ? event.target.closest('.vgl-sec-btn') : null;

			if (!button) {
				return;
			}

			button.disabled = true;

			if (button.getAttribute('data-action') === 'destroy-others') {
				post('/sessions/destroy-others', { nonce: config().nonce }, function (result) {
					status(result.ok ? 'از سایر دستگاه‌ها خارج شدید.' : 'عملیات ناموفق بود.', result.ok);
					button.disabled = false;
				});

				return;
			}

			if (button.getAttribute('data-action') === 'password') {
				var current = root.querySelector('.vgl-sec-current');
				var next = root.querySelector('.vgl-sec-new');

				post('/password', {
					nonce: config().nonce,
					current_password: current ? current.value : '',
					new_password: next ? next.value : ''
				}, function (result) {
					var message = (result.data && result.data.message) ? result.data.message : (result.ok ? 'رمز تغییر کرد.' : 'تغییر رمز ناموفق بود؛ رمز فعلی را بررسی کنید.');
					status(message, result.ok);

					if (current) {
						current.value = '';
					}

					if (next) {
						next.value = '';
					}

					button.disabled = false;
				});

				return;
			}

			button.disabled = false;
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
