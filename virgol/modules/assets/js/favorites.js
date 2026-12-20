/* VIRGOL favorites runtime: wishlist + compare (VGL-071).
 *
 * Two storage backends, one behaviour:
 *  - signed-in customers use the server list (`virgol/v1/favorites`), which is the
 *    durable table/index owned by the Favorites module;
 *  - guests keep the same two lists in this browser, so the buttons are not dead ends
 *    and nothing is silently lost by asking a shopper to log in;
 *  - when a guest signs in, the browser lists are replayed into the account once and
 *    the local copy is cleared.
 *
 * Compare is capped by the module's own limit; the cap is enforced on the server and
 * mirrored here so the shopper sees it immediately.
 */
(function () {
	'use strict';

	var STORAGE_KEY = 'virgol_lists';
	var LISTS = ['favorite', 'compare'];
	var config = window.VirgolFavorites || {};
	var state = { favorite: [], compare: [] };
	var signedIn = config.loggedIn === '1';
	var busy = false;

	function restRoot() {
		return String(config.restRoot || '/wp-json/virgol/v1').replace(/\/+$/, '');
	}

	function nonce() {
		return config.nonce || '';
	}

	function cap() {
		return parseInt(config.compareCap || '4', 10);
	}

	function message(key, fallback) {
		var i18n = config.i18n || {};
		return i18n[key] || fallback;
	}

	/* ------------------------------------------------------------------ storage */

	function readLocal() {
		try {
			var raw = window.localStorage.getItem(STORAGE_KEY);

			if (!raw) {
				return { favorite: [], compare: [] };
			}

			var parsed = JSON.parse(raw);

			return {
				favorite: Array.isArray(parsed.favorite) ? parsed.favorite.map(Number).filter(Boolean) : [],
				compare: Array.isArray(parsed.compare) ? parsed.compare.map(Number).filter(Boolean) : []
			};
		} catch (e) {
			return { favorite: [], compare: [] };
		}
	}

	function writeLocal(lists) {
		try {
			window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
				favorite: lists.favorite,
				compare: lists.compare
			}));
		} catch (e) {
			/* private mode: the click still updates the UI, the list just is not kept */
		}
	}

	function clearLocal() {
		try {
			window.localStorage.removeItem(STORAGE_KEY);
		} catch (e) {
			/* ignore */
		}
	}

	/* -------------------------------------------------------------------- server */

	function api(path, options) {
		return fetch(restRoot() + path, Object.assign({
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce() }
		}, options || {}));
	}

	function fetchServerLists() {
		return api('/favorites')
			.then(function (response) {
				return response.ok ? response.json() : null;
			})
			.then(function (data) {
				if (!data || !Array.isArray(data.items)) {
					return;
				}

				state = { favorite: [], compare: [] };

				data.items.forEach(function (item) {
					var list = item.list === 'compare' ? 'compare' : 'favorite';

					if (state[list].indexOf(item.product_id) === -1) {
						state[list].push(item.product_id);
					}
				});

				paint();
			})
			.catch(function () {});
	}

	/**
	 * Replays the browser lists into the signed-in account, once.
	 */
	function syncAfterLogin() {
		var local = readLocal();
		var queue = [];

		LISTS.forEach(function (list) {
			local[list].forEach(function (id) {
				queue.push({ product_id: id, list: list });
			});
		});

		if (!queue.length) {
			return;
		}

		var chain = Promise.resolve();

		queue.forEach(function (entry) {
			chain = chain.then(function () {
				return api('/favorites/toggle', {
					method: 'POST',
					body: JSON.stringify(entry)
				}).catch(function () {});
			});
		});

		chain.then(function () {
			clearLocal();
			fetchServerLists();
		});
	}

	/* ----------------------------------------------------------------------- UI */

	function faDigits(value) {
		var digits = '۰۱۲۳۴۵۶۷۸۹';

		return String(value).replace(/\d/g, function (d) {
			return digits[parseInt(d, 10)];
		});
	}

	function paint() {
		document.querySelectorAll('.vgl-fav-btn, [data-virgol-compare]').forEach(function (button) {
			var list = button.hasAttribute('data-virgol-compare')
				? 'compare'
				: (button.getAttribute('data-list') || 'favorite');
			var id = Number(button.getAttribute('data-product-id') || button.getAttribute('data-virgol-compare') || 0);

			if (!id) {
				return;
			}

			var active = state[list].indexOf(id) !== -1;

			button.classList.toggle('vgl-fav-btn--active', active);
			button.classList.toggle('is-active', active);
			button.setAttribute('aria-pressed', active ? 'true' : 'false');

			if (state[list].length >= cap() && !active && list === 'compare') {
				button.setAttribute('aria-disabled', 'true');
			} else {
				button.removeAttribute('aria-disabled');
			}
		});

		document.querySelectorAll('.vgl-fav-count[data-list]').forEach(function (badge) {
			var list = badge.getAttribute('data-list');
			badge.textContent = faDigits(state[list] ? state[list].length : 0);
		});

		document.querySelectorAll('[data-vgl-list-count]').forEach(function (badge) {
			var list = badge.getAttribute('data-vgl-list-count');
			badge.textContent = faDigits(state[list] ? state[list].length : 0);
		});
	}

	function announce(text) {
		var region = document.querySelector('[data-vgl-lists-status]');

		if (!region) {
			return;
		}

		region.textContent = text;
	}

	/* ------------------------------------------------------------------ toggling */

	function toggleLocal(list, id) {
		var index = state[list].indexOf(id);

		if (index === -1) {
			if (list === 'compare' && state.compare.length >= cap()) {
				announce(message('compareFull', 'حداکثر ۴ کالا را می‌توانید مقایسه کنید.'));
				return;
			}

			state[list].push(id);
		} else {
			state[list].splice(index, 1);
		}

		writeLocal(state);
		paint();
		refreshPageRoots();
	}

	function toggleServer(list, id) {
		if (busy) {
			return Promise.resolve();
		}

		busy = true;

		return api('/favorites/toggle', {
			method: 'POST',
			body: JSON.stringify({ product_id: id, list: list })
		})
			.then(function (response) {
				return response.json().then(function (data) {
					return { ok: response.ok, data: data };
				});
			})
			.then(function (result) {
				if (!result.ok) {
					announce((result.data && result.data.message) || message('failed', 'ذخیره نشد.'));
					return;
				}

				var index = state[list].indexOf(id);

				if (result.data.active && index === -1) {
					state[list].push(id);
				} else if (!result.data.active && index !== -1) {
					state[list].splice(index, 1);
				}

				paint();
				refreshPageRoots();
			})
			.catch(function () {
				announce(message('failed', 'ذخیره نشد.'));
			})
			.then(function () {
				busy = false;
			});
	}

	function toggle(list, id) {
		if (signedIn) {
			return toggleServer(list, id);
		}

		toggleLocal(list, id);
		return Promise.resolve();
	}

	/* ------------------------------------------------------------- page containers */

	function renderRoots() {
		var compareRoot = document.querySelector('[data-vgl-compare-root]');
		var favoritesRoot = document.querySelector('[data-vgl-favorites-root]');

		if (compareRoot) {
			var ids = state.compare.slice(0, cap());
			var empty = compareRoot.parentNode.querySelector('[data-vgl-empty-state]');

			if (!ids.length) {
				if (empty) {
					empty.hidden = false;
				}

				return;
			}

			if (empty) {
				empty.hidden = true;
			}

			api('/compare?ids=' + ids.join(','))
				.then(function (response) {
					return response.ok ? response.json() : null;
				})
				.then(function (data) {
					if (data && data.html) {
						compareRoot.innerHTML = data.html;
					}
				})
				.catch(function () {});
		}

		if (favoritesRoot) {
			var favorites = state.favorite;
			var emptyFav = favoritesRoot.parentNode.querySelector('[data-vgl-empty-state]');

			if (!favorites.length) {
				if (emptyFav) {
					emptyFav.hidden = false;
				}

				return;
			}

			if (emptyFav) {
				emptyFav.hidden = true;
			}

			api('/cards?ids=' + favorites.join(','))
				.then(function (response) {
					return response.ok ? response.json() : null;
				})
				.then(function (data) {
					if (data && data.html) {
						favoritesRoot.innerHTML = data.html;
					}
				})
				.catch(function () {});
		}
	}

	var rootTimer = null;

	function refreshPageRoots() {
		if (!document.querySelector('[data-vgl-compare-root], [data-vgl-favorites-root]')) {
			return;
		}

		window.clearTimeout(rootTimer);
		rootTimer = window.setTimeout(renderRoots, 60);
	}

	/* --------------------------------------------------------------------- boot */

	function boot() {
		document.addEventListener('click', function (event) {
			var compare = event.target.closest ? event.target.closest('[data-virgol-compare]') : null;

			if (compare) {
				event.preventDefault();

				if (compare.getAttribute('aria-disabled') === 'true') {
					announce(message('compareFull', 'حداکثر ۴ کالا را می‌توانید مقایسه کنید.'));
					return;
				}

				var compareId = Number(compare.getAttribute('data-virgol-compare'));

				toggle('compare', compareId).then(function () {
					document.dispatchEvent(new CustomEvent('virgol:compare', {
						detail: { productId: compareId, active: state.compare.indexOf(compareId) !== -1 }
					}));
				});
				return;
			}

			var heart = event.target.closest ? event.target.closest('.vgl-fav-btn') : null;

			if (!heart) {
				return;
			}

			event.preventDefault();

			toggle(heart.getAttribute('data-list') || 'favorite', Number(heart.getAttribute('data-product-id')));
		});

		if (signedIn) {
			syncAfterLogin();
			fetchServerLists();
		} else {
			state = readLocal();
			paint();
			renderRoots();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}

	window.VirgolLists = {
		toggle: toggle,
		paint: paint,
		state: function () { return state; }
	};
}());
