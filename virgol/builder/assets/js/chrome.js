/**
 * VIRGOL chrome runtime: sticky header, mega menu (hover/click), mobile.
 */
(function () {
	'use strict';

	function initStickyHeader() {
		var headers = document.querySelectorAll('[data-virgol-header].virgol-header--sticky-enabled');
		if (!headers.length) { return; }

		var anchor = headers[0];
		var offset = 0;

		// Anchor: original header position (sticky bar replaces it when scrolled).
		var rect = anchor.getBoundingClientRect();
		offset = rect.top + window.scrollY;

		function onScroll() {
			headers.forEach(function (header) {
				if (window.scrollY > offset + 80) {
					header.classList.add('is-stuck');
				} else {
					header.classList.remove('is-stuck');
				}
			});
		}

		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	function initMegaMenu() {
		document.querySelectorAll('[data-virgol-mega]').forEach(function (mega) {
			// Click toggle for touch devices.
			mega.addEventListener('click', function (e) {
				if (e.target.closest('a')) { return; }
				mega.classList.toggle('is-open');
			});

			document.addEventListener('click', function (event) {
				if (!mega.contains(event.target)) {
					mega.classList.remove('is-open');
				}
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initStickyHeader();
		initMegaMenu();
	});
})();
