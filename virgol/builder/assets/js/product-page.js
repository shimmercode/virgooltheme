/**
 * VIRGOL single product page runtime (VGL-033..036).
 * Gallery switch/zoom/lightbox, tab switching, swatch selection,
 * sticky add-to-cart bar, variable add-to-cart via official WC endpoints.
 */
(function () {
	'use strict';

	/** ------------------------------- Gallery -------------------------------- */
	function initGallery() {
		var gallery = document.querySelector('[data-virgol-gallery]');
		if (!gallery) { return; }

		var main = gallery.querySelector('.virgol-gallery__main');
		var mainImg = main ? main.querySelector('img') : null;

		// Thumb switching.
		gallery.querySelectorAll('[data-virgol-gallery-item]').forEach(function (thumb) {
			thumb.addEventListener('click', function () {
				var full = thumb.getAttribute('data-full') || '';
				gallery.querySelectorAll('.virgol-gallery__thumb').forEach(function (t) { t.classList.remove('is-active'); });
				thumb.classList.add('is-active');

				if (main && mainImg && full) {
					main.setAttribute('data-full', full);
					mainImg.src = full;
				}
			});
		});

		// Zoom lens + lightbox.
		if (main && main.getAttribute('data-virgol-gallery-zoom') !== null) {
			main.addEventListener('mouseenter', function () { main.classList.add('virgol-zooming'); });
			main.addEventListener('mouseleave', function () { main.classList.remove('virgol-zooming'); });
		}

		if (main) {
			main.addEventListener('click', function () {
				var full = main.getAttribute('data-full');
				var src = full || (mainImg ? mainImg.src : '');

				if (!src) { return; }

				var box = document.createElement('div');
				box.className = 'virgol-lightbox';
				box.innerHTML = '<img src="' + src + '" alt="" />';
				box.addEventListener('click', function () { document.body.removeChild(box); });
				document.body.appendChild(box);
			});
		}

		// Video / 360 placeholders (open in new tab until a player module loads them).
		gallery.querySelectorAll('[data-virgol-media]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var src = btn.getAttribute('data-src');
				if (src) { window.open(src, '_blank', 'noopener'); }
			});
		});
	}

	/** -------------------------------- Tabs ---------------------------------- */
	function initTabs() {
		var root = document.querySelector('[data-virgol-tabs]');
		if (!root) { return; }

		root.querySelectorAll('[data-virgol-tab]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var key = btn.getAttribute('data-virgol-tab');

				root.querySelectorAll('[data-virgol-tab]').forEach(function (b) { b.classList.remove('is-active'); });
				root.querySelectorAll('[data-virgol-tab-panel]').forEach(function (p) {
					p.classList.toggle('is-active', p.getAttribute('data-virgol-tab-panel') === key);
				});
				btn.classList.add('is-active');
			});
		});
	}

	/** ------------------------------ Swatches -------------------------------- */
	function initSwatches() {
		document.querySelectorAll('[data-virgol-product-summary]').forEach(function (summary) {
			var addBtn = summary.querySelector('[data-virgol-variable-add]');
			var selected = {};

			summary.querySelectorAll('[data-virgol-attribute]').forEach(function (group) {
				var taxonomy = group.getAttribute('data-virgol-attribute');

				group.querySelectorAll('[data-virgol-swatch]').forEach(function (swatch) {
					swatch.addEventListener('click', function () {
						group.querySelectorAll('.virgol-swatch').forEach(function (s) { s.classList.remove('is-active'); });
						swatch.classList.add('is-active');

						selected[taxonomy] = swatch.getAttribute('data-virgol-swatch');

						// Enable the add button once every attribute group has a choice.
						var groups = summary.querySelectorAll('[data-virgol-attribute]');
						if (addBtn && Object.keys(selected).length === groups.length) {
							addBtn.disabled = false;
						}
					});
				});
			});

			// Variable add-to-cart through the official WC AJAX endpoint.
			if (addBtn) {
				addBtn.addEventListener('click', function () {
					var pid = addBtn.getAttribute('data-virgol-variable-add');
					var body = new URLSearchParams();
					body.append('add-to-cart', pid);

					Object.keys(selected).forEach(function (tax) {
						var cleanTax = tax.replace(/^attribute_/, '');
						body.append('attribute_' + cleanTax, selected[tax]);
					});

					window.location.href = window.location.pathname + '?' + body.toString();
				});
			}
		});
	}

	/** ---------------------------- Sticky bar -------------------------------- */
	function initStickyBar() {
		var bar = document.querySelector('[data-virgol-sticky-bar]');
		if (!bar) { return; }

		var threshold = parseInt(bar.getAttribute('data-threshold') || '600', 10);

		function onScroll() {
			if (window.scrollY > threshold) {
				bar.classList.add('is-visible');
			} else {
				bar.classList.remove('is-visible');
			}
		}

		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	document.addEventListener('DOMContentLoaded', function () {
		initGallery();
		initTabs();
		initSwatches();
		initStickyBar();
	});
})();
