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
	function facetInputs(root) {
		return root.querySelectorAll('[data-virgol-filter], [data-virgol-cat], [data-virgol-attr], [data-virgol-brand]');
	}

	function isChecked(input) {
		return input.type === 'radio' ? input.checked : input.checked;
	}

	/**
	 * Filter state as the endpoint expects it.
	 *
	 * Every facet is included, so changing one never drops another: the request always
	 * carries the complete set the shopper currently sees ticked.
	 */
	function readFilters(root) {
		var state = {};
		var cats = [];
		var brands = [];
		var attributes = {};

		root.querySelectorAll('[data-virgol-filter]').forEach(function (input) {
			var key = input.getAttribute('data-virgol-filter');
			var value = input.type === 'checkbox' ? (input.checked ? 1 : 0) : input.value;

			if (value === '' || value === 0 || value === '0') {
				return;
			}

			state[key] = value;
		});

		root.querySelectorAll('[data-virgol-cat]:checked').forEach(function (input) {
			cats.push(input.getAttribute('data-virgol-cat'));
		});

		root.querySelectorAll('[data-virgol-brand]:checked').forEach(function (input) {
			brands.push(input.getAttribute('data-virgol-brand'));
		});

		root.querySelectorAll('[data-virgol-attr]:checked').forEach(function (input) {
			var group = input.closest('[data-virgol-attr-group]');

			if (!group) {
				return;
			}

			var taxonomy = group.getAttribute('data-virgol-attr-group');

			attributes[taxonomy] = attributes[taxonomy] || [];
			attributes[taxonomy].push(input.getAttribute('data-virgol-attr'));
		});

		if (cats.length) {
			state.categories = cats.join(',');
		}

		if (brands.length) {
			state.brands = brands.join(',');
		}

		Object.keys(attributes).forEach(function (taxonomy) {
			state['attributes[' + taxonomy + '][]'] = attributes[taxonomy];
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

	function buildQuery(extra) {
		var params = [];

		Object.keys(extra).forEach(function (key) {
			var value = extra[key];

			Array.prototype.forEach.call(Array.isArray(value) ? value : [value], function (entry) {
				// Undefined values would otherwise be sent as the string "undefined".
				params.push(encodeURIComponent(key) + '=' + encodeURIComponent(entry === undefined || entry === null ? '' : entry));
			});
		});

		return params.join('&');
	}

	/** ------------------------------ Fetching ------------------------------- */
	function fetchResults(query, append, done) {
		var url = cfg.restRoot + '/shop/filter?' + query;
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
					var current = container.querySelector('.virgol-grid');

					if (grid && current) {
						Array.prototype.forEach.call(grid.children, function (item) {
							current.appendChild(item);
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

	/**
	 * Visible summary of the active filters, each with its own clear control, so removing
	 * one facet never touches the others.
	 */
	function renderChips(root, onClear) {
		var box = document.querySelector('[data-virgol-active-filters]');

		if (!box) {
			return;
		}

		box.textContent = '';

		if (!root) {
			return;
		}

		root.querySelectorAll('[data-virgol-cat]:checked, [data-virgol-brand]:checked, [data-virgol-attr]:checked, [data-virgol-filter]:checked').forEach(function (input) {
			var label = input.closest('label');
			var text = label ? label.textContent.replace(/\s+/g, ' ').trim() : '';

			if (!text) {
				return;
			}

			var chip = document.createElement('button');
			chip.type = 'button';
			chip.className = 'virgol-chip';
			chip.setAttribute('data-virgol-chip', '');
			chip.textContent = text;

			chip.addEventListener('click', function () {
				input.checked = false;

				if (typeof onClear === 'function') {
					onClear();
				}
			});

			box.appendChild(chip);
		});
	}

	/**
	 * Reflects the URL into the form: a refresh, a shared link or a back/forward
	 * navigation shows the same state the shopper left behind.
	 */
	function applyUrlState(root, toolbar, params) {
		if (root) {
			facetInputs(root).forEach(function (input) {
				var key = input.getAttribute('data-virgol-cat')
					? 'categories'
					: (input.getAttribute('data-virgol-brand')
						? 'brands'
						: (input.getAttribute('data-virgol-attr') ? 'attributes' : input.getAttribute('data-virgol-filter')));

				var value = input.getAttribute('data-virgol-cat') || input.getAttribute('data-virgol-brand') || input.getAttribute('data-virgol-attr') || input.value;

				if ('attributes' === key) {
					var group = input.closest('[data-virgol-attr-group]');
					var taxonomy = group ? group.getAttribute('data-virgol-attr-group') : '';
					var list = params.getAll('attributes[' + taxonomy + '][]');

					input.checked = list.indexOf(value) !== -1;
					return;
				}

				if (input.type === 'checkbox') {
					if ('categories' === key || 'brands' === key) {
						var slugs = (params.get(key) || '').split(',').filter(Boolean);
						input.checked = slugs.indexOf(value) !== -1;
					} else {
						input.checked = params.get(key) === '1';
					}
					return;
				}

				if (input.type === 'radio') {
					input.checked = params.get(key) === value;
					return;
				}

				if (params.has(key)) {
					input.value = params.get(key);
				}
			});
		}

		if (toolbar) {
			var sort = toolbar.querySelector('[data-virgol-sort]');

			if (sort && params.get('orderby')) {
				sort.value = params.get('orderby');
			}

			if (params.get('layout')) {
				toolbar.querySelectorAll('[data-view]').forEach(function (button) {
					button.classList.toggle('is-active', button.getAttribute('data-view') === params.get('layout'));
				});
			}
		}
	}

	/** -------------------------------- Boot --------------------------------- */
	function boot() {
		var toolbar = document.querySelector('[data-virgol-toolbar]');
		var filtersRoot = document.querySelector('[data-virgol-filters]');
		var resultsRoot = document.querySelector('[data-virgol-shop-results]');

		if (!toolbar && !filtersRoot && !resultsRoot) { return; }

		var pending = null;
		var silent = false;

		function facetState() {
			var state = filtersRoot ? readFilters(filtersRoot) : {};
			state.page = 1;
			state.per_page = 12;

			if (toolbar) {
				state.orderby = collectSort(toolbar);
				state.layout = collectView(toolbar);
			}

			return state;
		}

		function syncClears() {
			if (!filtersRoot) {
				return;
			}

			filtersRoot.querySelectorAll('[data-virgol-clear]').forEach(function (button) {
				var facet = button.getAttribute('data-virgol-clear');
				var group = button.closest('[data-virgol-facet]');
				var active = group
					? group.querySelector('[data-virgol-cat]:checked, [data-virgol-brand]:checked, [data-virgol-attr]:checked, [data-virgol-filter]:checked')
					: null;

				button.hidden = !active;
			});
		}

		function refresh(page, append, fromUi) {
			var state = facetState();

			if (page) {
				state.page = page;
			}

			if (pending) { window.clearTimeout(pending); }

			pending = window.setTimeout(function () {
				var qs = buildQuery(state);

				/* pushState when the shopper changed something, replaceState for pagination
				 * and infinite scroll, so Back steps through filter states rather than pages. */
				if (window.history && window.history.pushState) {
					if (fromUi) {
						window.history.pushState({ virgolShop: qs }, '', qs ? '?' + qs : window.location.pathname);
					} else {
						window.history.replaceState({ virgolShop: qs }, '', '?' + qs);
					}
				}

				renderChips(filtersRoot, function () { refresh(1, false, true); });
				syncClears();

				fetchResults(qs, append, function (err) {
					if (err) {
						var container = document.querySelector('[data-virgol-shop-results]');
						if (container && !append) {
							container.innerHTML = '<div class="virgol-empty"><p>خطا در دریافت نتایج؛ دوباره تلاش کنید.</p></div>';
						}
					}
				});
			}, append ? 0 : 300);
		}

		if (filtersRoot) {
			filtersRoot.addEventListener('change', function (e) {
				if (e.target.matches('[data-virgol-filter], [data-virgol-cat], [data-virgol-attr], [data-virgol-brand]')) {
					refresh(1, false, true);
				}
			});

			/* Per-facet clear: only the inputs inside its own group are reset. */
			filtersRoot.addEventListener('click', function (e) {
				var clear = e.target.closest('[data-virgol-clear]');

				if (!clear) {
					return;
				}

				e.preventDefault();

				var group = clear.closest('[data-virgol-facet]');

				if (!group) {
					return;
				}

				group.querySelectorAll('input').forEach(function (input) {
					if (input.type === 'checkbox' || input.type === 'radio') {
						input.checked = false;
					} else {
						input.value = '';
					}
				});

				refresh(1, false, true);
			});
		}

		var resetAll = function (e) {
			if (e) {
				e.preventDefault();
			}

			if (!filtersRoot) {
				return;
			}

			filtersRoot.querySelectorAll('input').forEach(function (input) {
				if (input.type === 'checkbox' || input.type === 'radio') {
					input.checked = false;
				} else {
					input.value = '';
				}
			});

			refresh(1, false, true);
		};

		/* The empty state ships its own "clear all" button; the sidebar has one too. */
		document.addEventListener('click', function (e) {
			var reset = e.target.closest ? e.target.closest('[data-virgol-filter-reset]') : null;

			if (reset && reset.closest('[data-virgol-filters]') === null) {
				resetAll(e);
			}
		});

		if (filtersRoot) {
			var resetButton = filtersRoot.querySelector('[data-virgol-filter-reset]');

			if (resetButton) {
				resetButton.addEventListener('click', resetAll);
			}
		}

		if (toolbar) {
			var sort = toolbar.querySelector('[data-virgol-sort]');

			if (sort) {
				sort.addEventListener('change', function () { refresh(1, false, true); });
			}

			toolbar.querySelectorAll('[data-view]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					toolbar.querySelectorAll('[data-view]').forEach(function (b) { b.classList.remove('is-active'); });
					btn.classList.add('is-active');
					refresh(1, false, true);
				});
			});
		}

		document.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('[data-virgol-pagination] [data-page]') : null;

			if (btn) {
				e.preventDefault();
				refresh(parseInt(btn.getAttribute('data-page'), 10) || 1, false, false);
			}
		});

		/* Back/forward: restore the state in the URL and refetch quietly. */
		window.addEventListener('popstate', function () {
			var params = new URLSearchParams(window.location.search);

			applyUrlState(filtersRoot, toolbar, params);
			silent = true;
			renderChips(filtersRoot, function () { refresh(1, false, true); });
			syncClears();

			var qs = window.location.search.replace(/^\?/, '');
			fetchResults(qs, false, function () { silent = false; });
		});

		/* A refresh (or a shared link) with filters in the URL: show them and honour them. */
		var initial = new URLSearchParams(window.location.search);

		if (initial.toString()) {
			applyUrlState(filtersRoot, toolbar, initial);
			renderChips(filtersRoot, function () { refresh(1, false, true); });
			syncClears();
		} else if (window.history && window.history.replaceState && filtersRoot) {
			window.history.replaceState({ virgolShop: '' }, '', window.location.pathname);
		}

		var sentinel = document.querySelector('[data-virgol-infinite-sentinel]');
		var nextPage = 2;
		var loading = false;

		if (sentinel && 'IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting && !loading && !silent) {
						loading = true;
						refresh(nextPage, true, false);
						nextPage++;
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
