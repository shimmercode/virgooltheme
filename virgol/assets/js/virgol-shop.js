/**
 * VIRGOL Child - shop runtime: AJAX filters, sorting, view toggle,
 * pagination + infinite scroll (VGL-031/032).
 *
 * All requests go through virgol/v1/shop/filter (single endpoint, official
 * WP_Query under the hood). URL state kept in sync (history.pushState).
 */
(function () {
	'use strict';

	var cfg = window.VirgolChild || {};

	/** ---------------------------- State handling ---------------------------- */
	function readFilters(root) {
		var state = {};
		var inputs = root.querySelectorAll('[data-virgol-filter]');

		inputs.forEach(function (input) {
			var key = input.getAttribute('data-virgol-filter');
			var value = input.type === 'checkbox' ? (input.checked ? 1 : 0) : input.value;

			if (value === '' || value === 0 || value === '0') { return; }

			state[key] = value;
		});

		// Categories (checkbox group).
		var cats = root.querySelectorAll('[data-virgol-cat]:checked');
		var catSlugs = [];
		cats.forEach(function (input) { catSlugs.push(input.getAttribute('data-virgol-cat')); });
		if (catSlugs.length) { state.categories = catSlugs.join(','); }

		// Attributes (checkbox groups under [data-attr]).
		var attrGroups = root.querySelectorAll('[data-virgol-attr-group]');
		attrGroups.forEach(function (group) {
			var taxonomy = group.getAttribute('data-virgol-attr-group');
			var checked = group.querySelectorAll('[data-virgol-attr]:checked');
			/*
			 * The endpoint takes the documented `attributes` map, which is
			 * `attributes[pa_color][]` in the query string. The previous
			 * `attr_<taxonomy>` key was read by nobody, so attribute checkboxes
			 * silently did nothing.
			 */
			checked.forEach(function (input) {
				state['attributes[' + taxonomy + '][]'] = input.getAttribute('data-virgol-attr');
			});
		});

		return state;
	}

	function collectSort(toolbar) {
		var select = toolbar.querySelector('[data-virgol-sort]');
		return select ? select.value : 'date';
	}

	function collectView(toolbar) {
		var active = toolbar.querySelector('[data-view].is-active');
		return active ? active.getAttribute('data-view') : 'grid';
	}

	function buildQuery(base, extra) {
		var params = [];

		Object.keys(extra).forEach(function (key) {
			var value = extra[key];
			// Undefined values would otherwise be sent as the string "undefined".
			params.push(encodeURIComponent(key) + '=' + encodeURIComponent(value === undefined || value === null ? '' : value));
		});

		return params.join('&');
	}

	/** ------------------------------ Fetching ------------------------------- */
	function fetchResults(state, append, done) {
		var url = cfg.restRoot + '/shop/filter?' + state;
		var headers = { 'Content-Type': 'application/json' };

		if (cfg.nonce) { headers['X-WP-Nonce'] = cfg.nonce; }

		window.fetch(url, { headers: headers, credentials: 'same-origin' })
			.then(function (res) { return res.ok ? res.json() : Promise.reject(new Error('HTTP ' + res.status)); })
			.then(function (data) {
				var container = document.querySelector('[data-virgol-shop-results]');
				var countBox = document.querySelector('[data-virgol-toolbar] [data-virgol-toolbar-count], .virgol-toolbar__count');

				if (!append && container && data.html !== undefined) {
					container.innerHTML = data.html;
				} else if (append && container && data.html) {
					var tmp = document.createElement('div');
					tmp.innerHTML = data.html;
					var grid = tmp.querySelector('.virgol-grid');

					if (grid) {
						Array.prototype.forEach.call(grid.children, function (item) {
							container.querySelector('.virgol-grid').appendChild(item);
						});
					}
				}

				if (countBox && data.foundText) {
					countBox.textContent = data.foundText;
				}

				if (done) { done(null, data); }
			})
			.catch(function (err) {
				if (done) { done(err, null); }
			});
	}

	/** -------------------------------- Boot --------------------------------- */
	function boot() {
		var toolbar = document.querySelector('[data-virgol-toolbar]');
		var filtersRoot = document.querySelector('[data-virgol-filters]');
		var resultsRoot = document.querySelector('[data-virgol-shop-results]');

		if (!toolbar && !filtersRoot && !resultsRoot) { return; }

		var pending = null;

		function refresh(page, append) {
			var state = filtersRoot ? readFilters(filtersRoot) : {};
			state.page = page || 1;
			state.per_page = 12;

			if (toolbar) {
				state.orderby = collectSort(toolbar);
				state.layout = collectView(toolbar);
			}

			if (pending) { window.clearTimeout(pending); }

			pending = window.setTimeout(function () {
				var qs = buildQuery(0, state);

				if (window.history && window.history.replaceState) {
					window.history.replaceState(null, '', '?' + qs);
				}

				fetchResults(qs, append, function (err, data) {
					if (err) {
						var container = document.querySelector('[data-virgol-shop-results]');
						if (container && !append) {
							container.innerHTML = '<div class="virgol-empty"><p>خطا در دریافت نتایج؛ دوباره تلاش کنید.</p></div>';
						}
					}
				});
			}, append ? 0 : 300);
		}

		// Filter inputs.
		if (filtersRoot) {
			filtersRoot.addEventListener('change', function (e) {
				var target = e.target;

				if (target.matches('[data-virgol-filter], [data-virgol-cat], [data-virgol-attr]')) {
					refresh(1, false);
				}
			});

			var reset = filtersRoot.querySelector('[data-virgol-filter-reset]');
			if (reset) {
				reset.addEventListener('click', function () {
					filtersRoot.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.checked = false; });
					filtersRoot.querySelectorAll('input[type="number"]').forEach(function (num) { num.value = ''; });
					refresh(1, false);
				});
			}
		}

		// Sort select.
		if (toolbar) {
			var sort = toolbar.querySelector('[data-virgol-sort]');
			if (sort) {
				sort.addEventListener('change', function () { refresh(1, false); });
			}

			// View toggle.
			toolbar.querySelectorAll('[data-view]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					toolbar.querySelectorAll('[data-view]').forEach(function (b) { b.classList.remove('is-active'); });
					btn.classList.add('is-active');
					refresh(1, false);
				});
			});
		}

		// Pagination clicks (buttons render inside results container).
		document.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('[data-virgol-pagination] [data-page]') : null;

			if (btn) {
				e.preventDefault();
				refresh(parseInt(btn.getAttribute('data-page'), 10) || 1, false);
			}
		});

		// Infinite scroll (sentinel optional).
		var sentinel = document.querySelector('[data-virgol-infinite-sentinel]');
		var nextPage = 2;
		var loading = false;

		if (sentinel && 'IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting && !loading) {
						loading = true;
						refresh(nextPage, true);
						nextPage++;
						// Simple guard: stop after page 12 to avoid endless loops on filter resets.
						if (nextPage > 12) { io.disconnect(); }
						window.setTimeout(function () { loading = false; }, 800);
					}
				});
			}, { rootMargin: '300px' });

			io.observe(sentinel);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();

/* ---------------------------------------------------------------------------
 * Product card actions: Quick View, wishlist, compare.
 *
 * Quick View fetches virgol/v1/quick-view/{id}. When WooCommerce is absent the
 * endpoint answers 501 and the browser navigates to the product page instead of
 * showing an empty dialog.
 * ------------------------------------------------------------------------- */
(function () {
	'use strict';

	var cfg = window.VirgolChild || {};

	function dialog() {
		var node = document.getElementById('virgol-quick-view');

		if (node) { return node; }

		node = document.createElement('div');
		node.id = 'virgol-quick-view';
		node.className = 'virgol-qv';
		node.setAttribute('role', 'dialog');
		node.setAttribute('aria-modal', 'true');
		node.setAttribute('aria-label', 'نمایش سریع');
		node.hidden = true;
		node.innerHTML = '<div class="virgol-qv__panel"><button type="button" class="virgol-qv__close" aria-label="بستن">×</button><div class="virgol-qv__body"></div></div>';
		document.body.appendChild(node);

		node.addEventListener('click', function (event) {
			if (event.target === node || event.target.classList.contains('virgol-qv__close')) {
				node.hidden = true;
				document.body.classList.remove('virgol-qv-open');
			}
		});

		return node;
	}

	function openQuickView(button) {
		var url = (cfg.restUrl || '/wp-json/virgol/v1/quick-view/') + button.getAttribute('data-virgol-quick-view');
		var fallback = button.getAttribute('data-product-url');

		fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
			.then(function (response) {
				if (!response.ok) { throw new Error('quick-view unavailable'); }
				return response.json();
			})
			.then(function (data) {
				var node = dialog();
				var body = node.querySelector('.virgol-qv__body');

				body.innerHTML = '<div class="virgol-qv__media">' + (data.image || '') + '</div>' +
					'<h3 class="virgol-qv__title">' + (data.title || '') + '</h3>' +
					'<div class="virgol-qv__price">' + (data.price || '') + '</div>' +
					'<div class="virgol-qv__summary">' + (data.summary || '') + '</div>' +
					'<a class="button virgol-qv__more" href="' + (data.permalink || fallback || '#') + '">مشاهده محصول</a>';

				node.hidden = false;
				document.body.classList.add('virgol-qv-open');
				node.querySelector('.virgol-qv__close').focus();
			})
			.catch(function () {
				if (fallback) { window.location.href = fallback; }
			});
	}

	document.addEventListener('click', function (event) {
		var quick = event.target.closest('[data-virgol-quick-view]');
		if (quick) {
			event.preventDefault();
			openQuickView(quick);
			return;
		}

		var wish = event.target.closest('[data-virgol-wishlist]');
		if (wish) {
			event.preventDefault();
			wish.classList.toggle('is-active');
			wish.setAttribute('aria-pressed', wish.classList.contains('is-active') ? 'true' : 'false');

			if (cfg.wishlistUrl) {
				fetch(cfg.wishlistUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.restNonce || '' },
					body: JSON.stringify({ product_id: Number(wish.getAttribute('data-virgol-wishlist')) })
				}).catch(function () { /* the visual state still reflects the click */ });
			}

			return;
		}

		var compare = event.target.closest('[data-virgol-compare]');
		if (compare) {
			event.preventDefault();
			document.dispatchEvent(new CustomEvent('virgol:compare', {
				detail: { productId: Number(compare.getAttribute('data-virgol-compare')) }
			}));
		}
	});

	document.addEventListener('keydown', function (event) {
		if ('Escape' !== event.key) { return; }

		var node = document.getElementById('virgol-quick-view');

		if (node && !node.hidden) {
			node.hidden = true;
			document.body.classList.remove('virgol-qv-open');
		}
	});
}());
