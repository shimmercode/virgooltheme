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

/* ---------------------------------------------------------------------------
 * Mega menu behaviour.
 *
 * Desktop: hover/focus opens a panel, the toggle button clicks it open, Escape
 * closes and returns focus to the toggle, arrow keys move between items.
 * Mobile: the toggle becomes an accordion switch inside the drawer.
 * Without JavaScript the links still work; only the panel open state is scripted.
 * ------------------------------------------------------------------------- */
(function () {
	'use strict';

	var mq = window.matchMedia('(max-width: 1024px)');

	function items() {
		return Array.prototype.slice.call(document.querySelectorAll('.vgl-menu__item--mega'));
	}

	function closeAll(except) {
		items().forEach(function (item) {
			if (item === except) { return; }
			item.classList.remove('is-open');
			var toggle = item.querySelector('.vgl-menu__toggle');
			if (toggle) { toggle.setAttribute('aria-expanded', 'false'); }
		});
	}

	function setOpen(item, open) {
		item.classList.toggle('is-open', open);
		var toggle = item.querySelector('.vgl-menu__toggle');
		if (toggle) { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
	}

	document.addEventListener('click', function (event) {
		var toggle = event.target.closest('.vgl-menu__toggle');

		if (toggle) {
			var item = toggle.closest('.vgl-menu__item--mega');
			var open = !item.classList.contains('is-open');
			event.preventDefault();
			closeAll(item);
			setOpen(item, open);
			return;
		}

		if (!event.target.closest('.vgl-menu')) {
			closeAll(null);
		}
	});

	document.addEventListener('keydown', function (event) {
		var openItem = document.querySelector('.vgl-menu__item--mega.is-open');

		if ('Escape' === event.key && openItem) {
			var toggle = openItem.querySelector('.vgl-menu__toggle');
			closeAll(null);
			if (toggle) { toggle.focus(); }
			return;
		}

		if ('ArrowDown' === event.key || 'ArrowUp' === event.key) {
			var anchor = event.target.closest('.vgl-menu a, .vgl-menu__toggle');
			if (!anchor) { return; }
			event.preventDefault();
			var item = anchor.closest('li');
			var links = Array.prototype.slice.call(
				(item.parentElement || document).querySelectorAll('a[href], .vgl-menu__toggle')
			).filter(function (node) { return node.offsetParent !== null; });
			var index = links.indexOf(anchor);
			var next = 'ArrowDown' === event.key ? links[index + 1] : links[index - 1];
			if (next) { next.focus(); }
		}
	});

	// Desktop hover/focus intent.
	document.addEventListener('mouseover', function (event) {
		if (mq.matches) { return; }
		var item = event.target.closest('.vgl-menu__item--mega');
		if (!item) { return; }
		closeAll(item);
		setOpen(item, true);
	});

	document.addEventListener('focusin', function (event) {
		if (mq.matches) { return; }
		var item = event.target.closest('.vgl-menu__item--mega');
		if (!item) { return; }
		closeAll(item);
		setOpen(item, true);
	});

	// Leaving the header closes panels.
	document.addEventListener('mouseleave', function () {}, true);

	document.addEventListener('mouseout', function (event) {
		if (mq.matches) { return; }
		var item = event.target.closest('.vgl-menu__item--mega');
		if (item && !item.contains(event.relatedTarget)) {
			setOpen(item, false);
		}
	}, true);
}());
