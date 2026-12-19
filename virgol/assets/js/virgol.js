/**
 * VIRGOL front-end interactions.
 *
 * No jQuery dependency, no build step. Progressive enhancement only: every
 * element this file controls works (or is hidden) without JavaScript.
 */
(function () {
	'use strict';

	var data = window.virgolData || {};
	var i18n = data.i18n || {};

	function qs(selector, scope) {
		return (scope || document).querySelector(selector);
	}

	function qsa(selector, scope) {
		return Array.prototype.slice.call((scope || document).querySelectorAll(selector));
	}

	/* ------------------------------------------------------------ Drawers */
	var lastFocused = null;

	function overlay() {
		return qs('[data-vg-overlay]');
	}

	function openDrawer(drawer) {
		if (!drawer) {
			return;
		}

		lastFocused = document.activeElement;

		qsa('.vg-drawer.is-open').forEach(function (open) {
			if (open !== drawer) {
				closeDrawer(open);
			}
		});

		drawer.hidden = false;
		drawer.setAttribute('aria-hidden', 'false');
		document.body.classList.add('vg-no-scroll');

		var cover = overlay();
		if (cover) {
			cover.hidden = false;
			window.requestAnimationFrame(function () {
				cover.classList.add('is-open');
			});
		}

		window.requestAnimationFrame(function () {
			drawer.classList.add('is-open');
		});

		var focusable = drawer.querySelector('button, a[href], input, select, textarea');
		if (focusable) {
			focusable.focus({ preventScroll: true });
		}
	}

	function closeDrawer(drawer) {
		if (!drawer) {
			return;
		}

		drawer.classList.remove('is-open');
		drawer.setAttribute('aria-hidden', 'true');

		window.setTimeout(function () {
			drawer.hidden = true;
		}, 200);

		if (!qs('.vg-drawer.is-open')) {
			var cover = overlay();
			if (cover) {
				cover.classList.remove('is-open');
				window.setTimeout(function () {
					cover.hidden = true;
				}, 200);
			}
			document.body.classList.remove('vg-no-scroll');
		}

		if (lastFocused && typeof lastFocused.focus === 'function') {
			lastFocused.focus({ preventScroll: true });
		}
	}

	function toggleDrawer(name) {
		var map = {
			'cart-drawer': '#vg-cart-drawer',
			'mobile-nav': '#vg-mobile-nav'
		};
		var selector = map[name];
		if (!selector) {
			return;
		}
		var drawer = document.querySelector(selector);
		if (!drawer) {
			return;
		}
		if (drawer.classList.contains('is-open')) {
			closeDrawer(drawer);
		} else {
			openDrawer(drawer);
			if (name === 'cart-drawer') {
				refreshCart();
			}
		}
	}

	/* ---------------------------------------------------------- Cart sync */
	function applyFragments(fragments) {
		if (!fragments) {
			return;
		}
		Object.keys(fragments).forEach(function (selector) {
			var target = qs(selector);
			if (!target) {
				return;
			}
			var template = document.createElement('template');
			template.innerHTML = fragments[selector].trim();
			var replacement = template.content.firstElementChild;
			if (replacement) {
				target.replaceWith(replacement);
			}
		});
	}

	function refreshCart() {
		if (!data.ajaxUrl) {
			return;
		}
		var url = data.ajaxUrl + (data.ajaxUrl.indexOf('?') === -1 ? '?' : '&') + 'wc-ajax=get_refreshed_fragments';

		window
			.fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
			.then(function (response) {
				return response.json();
			})
			.then(function (payload) {
				if (payload && payload.fragments) {
					applyFragments(payload.fragments);
				}
			})
			.catch(function () {
				/* Silent: cart is also reachable through the cart page. */
			});
	}

	/* --------------------------------------------------------- Quick view */
	function modal() {
		var node = qs('#vg-quick-view');
		if (node) {
			return node;
		}

		node = document.createElement('div');
		node.id = 'vg-quick-view';
		node.className = 'vg-modal';
		node.hidden = true;
		node.innerHTML =
			'<div class="vg-modal__dialog" role="dialog" aria-modal="true">' +
			'<button type="button" class="vg-icon-btn vg-modal__close" data-vg-modal-close aria-label="' +
			(i18n.close || 'Close') +
			'">&times;</button>' +
			'<div class="vg-modal__body"></div>' +
			'</div>';
		document.body.appendChild(node);

		return node;
	}

	function openQuickView(productId) {
		var node = modal();
		var body = node.querySelector('.vg-modal__body');
		if (!body) {
			return;
		}

		body.innerHTML = '<p>' + (i18n.loading || 'Loading…') + '</p>';
		node.hidden = false;

		var payload = new FormData();
		payload.append('action', 'virgol_quick_view');
		payload.append('nonce', data.nonce || '');
		payload.append('product_id', productId);

		window
			.fetch(data.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: payload })
			.then(function (response) {
				return response.json();
			})
			.then(function (result) {
				if (result && result.success && result.data && result.data.html) {
					body.innerHTML = result.data.html;
				} else {
					body.innerHTML = '<p>' + (i18n.error || 'Error') + '</p>';
				}
			})
			.catch(function () {
				body.innerHTML = '<p>' + (i18n.error || 'Error') + '</p>';
			});

		var close = node.querySelector('[data-vg-modal-close]');
		if (close) {
			close.focus({ preventScroll: true });
		}
	}

	function closeModal() {
		var node = qs('#vg-quick-view');
		if (node) {
			node.hidden = true;
		}
	}

	/* ----------------------------------------------------------- Wishlist */
	function toggleWishlist(button) {
		var productId = button.getAttribute('data-vg-wishlist');
		if (!productId) {
			return;
		}

		var payload = new FormData();
		payload.append('action', 'virgol_wishlist_toggle');
		payload.append('nonce', data.nonce || '');
		payload.append('product_id', productId);

		button.disabled = true;

		window
			.fetch(data.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: payload })
			.then(function (response) {
				return response.json();
			})
			.then(function (result) {
				if (result && result.success) {
					button.classList.toggle('is-active', !!result.data.in_wishlist);
					button.setAttribute('aria-pressed', result.data.in_wishlist ? 'true' : 'false');
					var count = qs('[data-vg-wishlist-count]');
					if (count) {
						count.textContent = String(result.data.count);
						count.hidden = result.data.count < 1;
					}
				}
				button.disabled = false;
			})
			.catch(function () {
				button.disabled = false;
			});
	}

	/* ------------------------------------------------------ View switching */
	function setView(view) {
		var list = qs('.vg-product-list');
		if (!list) {
			return;
		}

		var isList = 'list' === view;
		list.classList.toggle('vg-view-list', isList);
		list.classList.toggle('vg-view-grid', !isList);

		qsa('[data-vg-view]').forEach(function (button) {
			var active = button.getAttribute('data-vg-view') === view;
			button.classList.toggle('is-active', active);
			button.setAttribute('aria-pressed', active ? 'true' : 'false');
		});

		try {
			window.localStorage.setItem('virgolView', view);
		} catch (e) {
			/* Storage can be blocked; the view still applies for this page. */
		}
	}

	function restoreView() {
		if (!qs('.vg-product-list')) {
			return;
		}
		var stored = null;
		try {
			stored = window.localStorage.getItem('virgolView');
		} catch (e) {
			stored = null;
		}
		if ('list' === stored) {
			setView('list');
		}
	}

	/* ------------------------------------------------------------- Events */
	document.addEventListener('click', function (event) {
		var target = event.target;

		var toggle = target.closest('[data-vg-toggle]');
		if (toggle) {
			event.preventDefault();
			var name = toggle.getAttribute('data-vg-toggle');

			if ('search' === name) {
				var panel = qs('#vg-search-panel');
				if (panel) {
					var open = panel.hidden;
					panel.hidden = !open;
					toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
					if (open) {
						var input = panel.querySelector('input[type="search"]');
						if (input) {
							input.focus({ preventScroll: true });
						}
					}
				}
				return;
			}

			toggleDrawer(name);
			return;
		}

		if (target.closest('[data-vg-close]')) {
			event.preventDefault();
			closeDrawer(target.closest('.vg-drawer'));
			return;
		}

		if (target.matches('[data-vg-overlay]')) {
			qsa('.vg-drawer.is-open').forEach(closeDrawer);
			return;
		}

		var quickView = target.closest('[data-vg-quick-view]');
		if (quickView) {
			event.preventDefault();
			openQuickView(quickView.getAttribute('data-vg-quick-view'));
			return;
		}

		if (target.closest('[data-vg-modal-close]') || target.matches('.vg-modal')) {
			closeModal();
			return;
		}

		var wishlist = target.closest('[data-vg-wishlist]');
		if (wishlist) {
			event.preventDefault();
			toggleWishlist(wishlist);
			return;
		}

		var view = target.closest('[data-vg-view]');
		if (view) {
			event.preventDefault();
			setView(view.getAttribute('data-vg-view'));
		}
	});

	document.addEventListener('keydown', function (event) {
		if ('Escape' !== event.key) {
			return;
		}
		qsa('.vg-drawer.is-open').forEach(closeDrawer);
		closeModal();
	});

	document.addEventListener('DOMContentLoaded', function () {
		restoreView();

		// Keep the cart badge in sync when WooCommerce reports an add-to-cart
		// (WooCommerce's own AJAX emits a jQuery event; only used when present).
		if (window.jQuery) {
			window.jQuery(document.body).on('added_to_cart removed_from_cart wc_fragments_refreshed', function () {
				refreshCart();
			});
		}

		// Sticky header state for shadow styling.
		var header = qs('.vg-header--sticky');
		if (header) {
			var onScroll = function () {
				header.classList.toggle('is-scrolled', window.scrollY > 8);
			};
			window.addEventListener('scroll', onScroll, { passive: true });
			onScroll();
		}
	});
})();
