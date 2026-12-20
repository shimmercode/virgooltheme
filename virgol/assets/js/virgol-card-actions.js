/* ---------------------------------------------------------------------------
 * Product card actions: Quick View, wishlist, compare.
 *
 * Quick View fetches `virgol/v1/quick-view/{id}`, which answers with the product's
 * real data *and* a server-rendered body. The browser only injects that body, so no
 * product text is ever concatenated into markup here.
 *
 * Inside the dialog:
 *  - variations come from the product's own variation rows: choosing attribute values
 *    resolves the matching variation id, its price, its stock and its image;
 *  - the form posts WooCommerce's own fields, and is upgraded to an AJAX add through
 *    the theme's cart endpoint when that endpoint is available;
 *  - unavailable products show "ناموجود" with a disabled button instead of a control
 *    that would fail;
 *  - Escape, the close button and the backdrop close it; focus is trapped while open
 *    and returned to the card button that opened it.
 * Without JavaScript the dialog never opens and the card links to the product page.
 * ------------------------------------------------------------------------- */
(function () {
	'use strict';

	var cfg = window.VirgolChild || {};
	var dialogNode = null;
	var current = null;
	var invoker = null;
	var busy = false;

	function ensureDialog() {
		if (dialogNode && document.body.contains(dialogNode)) {
			return dialogNode;
		}

		dialogNode = document.getElementById('virgol-quick-view');

		if (dialogNode) {
			return dialogNode;
		}

		dialogNode = document.createElement('div');
		dialogNode.id = 'virgol-quick-view';
		dialogNode.className = 'virgol-qv';
		dialogNode.setAttribute('role', 'dialog');
		dialogNode.setAttribute('aria-modal', 'true');
		dialogNode.setAttribute('aria-labelledby', 'virgol-qv-title');
		dialogNode.hidden = true;
		dialogNode.innerHTML = '<div class="virgol-qv__panel">' +
			'<button type="button" class="virgol-qv__close" aria-label="بستن" data-vgl-qv-close>×</button>' +
			'<div class="virgol-qv__body" data-vgl-qv-body></div>' +
			'</div>';
		document.body.appendChild(dialogNode);

		dialogNode.addEventListener('click', function (event) {
			if (event.target === dialogNode || event.target.closest('[data-vgl-qv-close]')) {
				close();
			}
		});

		return dialogNode;
	}

	function focusables(node) {
		return Array.prototype.filter.call(
			node.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'),
			function (element) { return element.offsetParent !== null; }
		);
	}

	function close() {
		if (!dialogNode || dialogNode.hidden) {
			return;
		}

		dialogNode.hidden = true;
		document.body.classList.remove('virgol-qv-open');

		if (invoker && typeof invoker.focus === 'function') {
			invoker.focus({ preventScroll: true });
		}

		invoker = null;
		current = null;
	}

	function open(node) {
		node.hidden = false;
		document.body.classList.add('virgol-qv-open');

		var target = node.querySelector('[data-vgl-qv-close]') || node;

		if (target && typeof target.focus === 'function') {
			target.focus({ preventScroll: true });
		}
	}

	function onKeydown(event) {
		if (!dialogNode || dialogNode.hidden) {
			return;
		}

		if ('Escape' === event.key) {
			event.preventDefault();
			close();
			return;
		}

		if ('Tab' !== event.key) {
			return;
		}

		var items = focusables(dialogNode);

		if (!items.length) {
			return;
		}

		var first = items[0];
		var last = items[items.length - 1];

		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	}

	function errorLine(node, message) {
		var box = node.querySelector('[data-vgl-qv-error]');

		if (!box) {
			return;
		}

		if (message) {
			box.textContent = message;
			box.hidden = false;
		} else {
			box.textContent = '';
			box.hidden = true;
		}
	}

	function resolveVariation(form, variations) {
		var selects = form.querySelectorAll('[data-vgl-qv-attr]');
		var chosen = {};
		var complete = true;

		Array.prototype.forEach.call(selects, function (select) {
			var key = 'attribute_' + select.getAttribute('data-vgl-qv-attr');
			chosen[key] = select.value;

			if (!select.value) {
				complete = false;
			}
		});

		if (!complete) {
			return null;
		}

		for (var i = 0; i < variations.length; i += 1) {
			var row = variations[i];
			var match = true;

			Object.keys(chosen).forEach(function (key) {
				if ((row.attributes[key] || '') !== chosen[key]) {
					match = false;
				}
			});

			if (match) {
				return row;
			}
		}

		return null;
	}

	function applyVariation(node, form, row) {
		var hidden = form.querySelector('[data-vgl-qv-variation]');
		var price = node.querySelector('[data-vgl-qv-price]');
		var stock = node.querySelector('[data-vgl-qv-stock]');
		var add = node.querySelector('[data-vgl-qv-add]');
		var image = node.querySelector('[data-vgl-qv-image]');

		if (hidden) {
			hidden.value = row ? String(row.id) : '';
		}

		if (row && price && row.price_html) {
			price.innerHTML = row.price_html;
		}

		if (stock) {
			stock.textContent = row ? (row.is_in_stock ? (cfg.inStockText || 'موجود در انبار') : (cfg.outOfStockText || 'ناموجود')) : (cfg.chooseText || 'یک گزینه را انتخاب کنید');
			stock.classList.toggle('is-out', !row || !row.is_in_stock);
		}

		if (add) {
			var canBuy = !!(row && row.is_in_stock && row.is_purchasable);
			add.disabled = !canBuy;
			add.setAttribute('aria-disabled', canBuy ? 'false' : 'true');
		}

		if (row && image && row.image && row.image.url) {
			image.src = row.image.url;

			if (row.image.srcset) {
				image.srcset = row.image.srcset;
			}
		}

		return !!(row && row.is_in_stock && row.is_purchasable);
	}

	function collect(form) {
		var product = form.querySelector('[name="add-to-cart"]');
		var qty = form.querySelector('[name="quantity"]');
		var variation = form.querySelector('[data-vgl-qv-variation]');
		var attributes = {};
		var hasAttributes = false;

		Array.prototype.forEach.call(form.querySelectorAll('[data-vgl-qv-attr]'), function (select) {
			if (!select.value) {
				return;
			}

			attributes['attribute_' + select.getAttribute('data-vgl-qv-attr')] = select.value;
			hasAttributes = true;
		});

		return {
			product_id: product ? Number(product.value) : 0,
			quantity: qty ? Math.max(1, Number(qty.value) || 1) : 1,
			variation_id: variation ? Number(variation.value) || 0 : 0,
			attributes: hasAttributes ? attributes : null
		};
	}

	function fragmentsInto(fragments) {
		Object.keys(fragments || {}).forEach(function (selector) {
			var targets = document.querySelectorAll(selector);

			if (!targets.length) {
				return;
			}

			var template = document.createElement('template');
			template.innerHTML = fragments[selector].trim();

			var replacement = template.content.firstElementChild;

			if (!replacement) {
				return;
			}

			targets.forEach(function (target) {
				target.replaceWith(replacement.cloneNode(true));
			});
		});
	}

	function addToCart(node, form) {
		var payload = collect(form);
		var cart = window.VirgolCart || {};

		if (!cart.endpoint) {
			// No AJAX cart on this page: let WooCommerce handle the real form post.
			form.submit();
			return;
		}

		if (busy) {
			return;
		}

		busy = true;
		errorLine(node, '');

		var body = new URLSearchParams();
		body.set('op', 'add');
		body.set('nonce', cart.nonce || '');
		body.set('product_id', String(payload.product_id));
		body.set('quantity', String(payload.quantity));

		if (payload.variation_id) {
			body.set('variation_id', String(payload.variation_id));
		}

		Object.keys(payload.attributes || {}).forEach(function (key) {
			body.set('attributes[' + key + ']', payload.attributes[key]);
		});

		fetch(cart.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then(function (response) { return response.json(); })
			.then(function (result) {
				var data = result && result.data ? result.data : {};

				if (!data.success) {
					var message = (data.notices && data.notices.length) ? data.notices[0].message : (cfg.addFailedText || 'افزودن به سبد خرید ممکن نشد.');
					errorLine(node, message);
					return;
				}

				fragmentsInto(data.fragments || {});

				if (window.VirgolCartDrawer && window.VirgolCartDrawer.open) {
					close();
					window.VirgolCartDrawer.open(null);
				} else {
					close();
				}
			})
			.catch(function () {
				form.submit();
			})
			.then(function () {
				busy = false;
			});
	}

	function wire(node, data) {
		var form = node.querySelector('[data-vgl-qv-form]');

		node.querySelectorAll('[data-vgl-qv-thumb]').forEach(function (thumb) {
			thumb.addEventListener('click', function () {
				var image = node.querySelector('[data-vgl-qv-image]');

				if (image) {
					image.src = thumb.getAttribute('data-vgl-qv-thumb');
					image.removeAttribute('srcset');
				}
			});
		});

		if (!form) {
			return;
		}

		var variations = data && data.variations ? data.variations : [];

		Array.prototype.forEach.call(form.querySelectorAll('[data-vgl-qv-attr]'), function (select) {
			select.addEventListener('change', function () {
				applyVariation(node, form, resolveVariation(form, variations));
			});
		});

		if (variations.length) {
			applyVariation(node, form, null);
		}

		Array.prototype.forEach.call(form.querySelectorAll('[data-vgl-qv-step]'), function (button) {
			button.addEventListener('click', function () {
				var input = form.querySelector('[name="quantity"]');

				if (!input) {
					return;
				}

				var next = (parseInt(input.value, 10) || 1) + parseInt(button.getAttribute('data-vgl-qv-step'), 10);
				input.value = String(Math.max(1, next));
			});
		});

		form.addEventListener('submit', function (event) {
			event.preventDefault();

			var add = node.querySelector('[data-vgl-qv-add]');

			if (add && add.disabled) {
				return;
			}

			addToCart(node, form);
		});
	}

	function openQuickView(trigger) {
		var id = trigger.getAttribute('data-virgol-quick-view');
		var fallback = trigger.getAttribute('data-product-url');
		var base = String(cfg.restRoot || '/wp-json/virgol/v1/').replace(/\/+$/, '');
		var url = base + '/quick-view/' + id;

		invoker = trigger;

		fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
			.then(function (response) {
				if (!response.ok) {
					throw new Error('quick-view unavailable');
				}

				return response.json();
			})
			.then(function (data) {
				var node = ensureDialog();
				var body = node.querySelector('[data-vgl-qv-body]');

				current = data;
				body.innerHTML = data.html || '';
				node.setAttribute('aria-labelledby', 'virgol-qv-title');
				wire(body, data);
				open(node);
			})
			.catch(function () {
				// No quick view (no WooCommerce, no product): the product page is the truth.
				if (fallback) {
					window.location.href = fallback;
				}
			});
	}

	document.addEventListener('click', function (event) {
		var quick = event.target.closest('[data-virgol-quick-view]');

		if (quick) {
			event.preventDefault();
			openQuickView(quick);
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

	document.addEventListener('keydown', onKeydown);

	window.VirgolQuickView = { close: close };
}());
