/**
 * VIRGOL Child - frontend runtime.
 * Progressive enhancement: live-search hooks, AJAX filter delegation,
 * recently-viewed tracking. All features activate only when their
 * owning module registered the corresponding data attributes/endpoints.
 */
(function () {
        'use strict';

        var VirgolChild = window.VirgolChild || {};

        /** ---------------------- Recently viewed (localStorage) ---------------------- */
        function trackRecentlyViewed() {
                var pid = parseInt(document.body.getAttribute('data-virgol-product-id') || '0', 10);
                if (!pid) { return; }
                try {
                        var raw = window.localStorage.getItem('virgol_recently_viewed');
                        var list = raw ? JSON.parse(raw) : [];
                        list = list.filter(function (id) { return id !== pid; });
                        list.unshift(pid);
                        list = list.slice(0, 12);
                        window.localStorage.setItem('virgol_recently_viewed', JSON.stringify(list));
                } catch (e) { /* storage unavailable - silently skip */ }
        }

        /** ------------------------------ Live search -------------------------------- */
        function initLiveSearch() {
                var forms = document.querySelectorAll('form[data-virgol-search]');
                if (!forms.length) { return; }

                forms.forEach(function (form) {
                        var input = form.querySelector('input[type="search"]');
                        var panel = form.parentElement.querySelector('.virgol-search-suggestions');

                        if (!input) { return; }

                        // Create the panel when missing (component-owned markup).
                        if (!panel) {
                                panel = document.createElement('div');
                                panel.className = 'virgol-search-suggestions';
                                form.parentElement.style.position = 'relative';
                                form.parentElement.appendChild(panel);
                        }

                        var timer = null;

                        input.addEventListener('input', function () {
                                window.clearTimeout(timer);
                                var term = input.value.trim();

                                if (term.length < 2) {
                                        panel.classList.remove('is-open');
                                        return;
                                }

                                timer = window.setTimeout(function () {
                                        var url = VirgolChild.restRoot + '/search/suggest?term=' + encodeURIComponent(term);

                                        window.fetch(url, {
                                                headers: { 'X-WP-Nonce': VirgolChild.nonce },
                                                credentials: 'same-origin'
                                        }).then(function (res) { return res.ok ? res.json() : null; })
                                                .then(function (data) {
                                                        if (!data || !data.items) { return; }
                                                        renderSuggestions(panel, data.items);
                                                }).catch(function () { /* endpoint absent - fallback stays */ });
                                }, 300);
                        });

                        document.addEventListener('click', function (event) {
                                if (!form.parentElement.contains(event.target)) {
                                        panel.classList.remove('is-open');
                                }
                        });
                });
        }

        function renderSuggestions(panel, items) {
                var html = '';

                items.forEach(function (item) {
                        html += '<a class="virgol-suggestion-item" href="' + item.url + '">' +
                                (item.thumbnail ? '<img src="' + item.thumbnail + '" alt="" loading="lazy" />' : '') +
                                '<span>' + escapeHtml(item.title) + '</span>' +
                                (item.price ? '<span class="virgol-cart-subtotal">' + item.price + '</span>' : '') +
                                '</a>';
                });

                if (!html) {
                        html = '<div class="virgol-empty">نتیجه‌ای یافت نشد</div>';
                }

                panel.innerHTML = html;
                panel.classList.add('is-open');
        }

        function escapeHtml(text) {
                var div = document.createElement('div');
                div.textContent = text == null ? '' : String(text);
                return div.innerHTML;
        }

        /** ------------------------ Campaign countdown (VGL-064) --------------------- */
        /* Drives the `vgl-campaign-timer` markup emitted by the Campaign module
         * (data-ends = ISO8601 UTC). Text-only 1s updates, timers stop when the
         * panel leaves the DOM or the campaign ends. Persian digits. */
        var PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

        function toPersianDigits(value) {
                return String(value).replace(/\d/g, function (d) { return PERSIAN_DIGITS[Number(d)]; });
        }

        function pad2(n) {
                return (n < 10 ? '0' : '') + n;
        }

        function countdownLabel(msLeft) {
                var total = Math.max(0, Math.floor(msLeft / 1000));
                var days = Math.floor(total / 86400);
                var hours = Math.floor((total % 86400) / 3600);
                var minutes = Math.floor((total % 3600) / 60);
                var seconds = total % 60;
                return (days > 0 ? toPersianDigits(days) + ' روز و ' : '') +
                        toPersianDigits(pad2(hours)) + ':' + toPersianDigits(pad2(minutes)) + ':' + toPersianDigits(pad2(seconds));
        }

        function initCampaignTimers() {
                var timers = document.querySelectorAll('.vgl-campaign-timer[data-ends]');
                if (!timers.length) { return; }

                var ends = [];
                var nodes = [];
                for (var i = 0; i < timers.length; i++) {
                        var t = Date.parse(timers[i].getAttribute('data-ends'));
                        if (!isNaN(t)) { ends.push(t); nodes.push(timers[i]); }
                }
                if (!nodes.length) { return; }

                function tick() {
                        var now = Date.now();
                        var alive = false;
                        for (var i = 0; i < nodes.length; i++) {
                                if (!nodes[i].isConnected) { continue; }
                                var left = ends[i] - now;
                                if (left <= 0) {
                                        nodes[i].textContent = 'پایان یافت';
                                        nodes[i].classList.add('is-ended');
                                } else {
                                        alive = true;
                                        nodes[i].textContent = countdownLabel(left);
                                }
                        }
                        if (alive) { window.setTimeout(tick, 1000); }
                }

                tick();
        }

        /** --------------------------------- Boot ----------------------------------- */
        document.addEventListener('DOMContentLoaded', function () {
                trackRecentlyViewed();
                initLiveSearch();
                initCampaignTimers();

                /**
                 * Virgol child modules announce themselves here.
                 * @type {CustomEvent}
                 */
                document.dispatchEvent(new CustomEvent('virgol:child:ready'));
        });
})();
