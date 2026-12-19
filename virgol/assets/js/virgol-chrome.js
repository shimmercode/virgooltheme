/**
 * VIRGOL chrome runtime - drawer, countdown, sticky nav polish.
 * Progressive enhancement only; the storefront is fully usable without JS.
 */
(function () {
	'use strict';

	/* ------------------------------- Drawer -------------------------------- */
	function initDrawer() {
		var drawer = document.querySelector('[data-virgol-drawer-panel]');
		if (!drawer) { return; }

		var openers = document.querySelectorAll('[data-virgol-drawer="open"]');
		var closers = drawer.querySelectorAll('[data-virgol-drawer="close"]');

		function open() {
			drawer.hidden = false;
			// Double rAF so the transition applies after unhide.
			window.requestAnimationFrame(function () {
				window.requestAnimationFrame(function () {
					drawer.classList.add('is-open');
				});
			});
			document.body.style.overflow = 'hidden';
			document.addEventListener('keydown', onKey);
		}

		function close() {
			drawer.classList.remove('is-open');
			document.body.style.overflow = '';
			document.removeEventListener('keydown', onKey);
			window.setTimeout(function () {
				drawer.hidden = true;
			}, 320);
		}

		function onKey(e) {
			if (e.key === 'Escape') { close(); }
		}

		openers.forEach(function (btn) {
			btn.addEventListener('click', open);
		});
		closers.forEach(function (btn) {
			btn.addEventListener('click', close);
		});
	}

	/* ------------------------------ Countdown ------------------------------- */
	function faDigits(value) {
		return String(value).replace(/\d/g, function (d) {
			return '۰۱۲۳۴۵۶۷۸۹'[d];
		});
	}

	function pad(n) {
		return faDigits(n < 10 ? '0' + n : String(n));
	}

	function initCountdowns() {
		var nodes = document.querySelectorAll('[data-virgol-countdown]');
		if (!nodes.length) { return; }

		nodes.forEach(function (node) {
			var deadline = new Date(node.getAttribute('data-virgol-countdown')).getTime();
			if (isNaN(deadline)) { return; }

			var d = node.querySelector('[data-cd="d"]');
			var h = node.querySelector('[data-cd="h"]');
			var m = node.querySelector('[data-cd="m"]');
			var s = node.querySelector('[data-cd="s"]');

			function tick() {
				var diff = deadline - Date.now();

				if (diff <= 0) {
					if (d) { d.textContent = '۰۰'; }
					if (h) { h.textContent = '۰۰'; }
					if (m) { m.textContent = '۰۰'; }
					if (s) { s.textContent = '۰۰'; }
					return;
				}

				var days = Math.floor(diff / 86400000);
				var hours = Math.floor((diff % 86400000) / 3600000);
				var mins = Math.floor((diff % 3600000) / 60000);
				var secs = Math.floor((diff % 60000) / 1000);

				if (d) { d.textContent = pad(days); }
				if (h) { h.textContent = pad(hours); }
				if (m) { m.textContent = pad(mins); }
				if (s) { s.textContent = pad(secs); }

				window.setTimeout(tick, 1000);
			}

			tick();
		});
	}

	/* ------------------------------ Boot ------------------------------------ */
	document.addEventListener('DOMContentLoaded', function () {
		initDrawer();
		initCountdowns();
	});
})();
