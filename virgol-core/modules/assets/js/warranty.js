/* VIRGOL warranty runtime: per-item RMA form on order details (VGL-070). */
(function () {
	'use strict';

	function buildForm(button) {
		var slot = document.querySelector('.vgl-warranty-box .vgl-war-form-slot');

		if (!slot) {
			return null;
		}

		var wrap = document.createElement('div');
		wrap.className = 'vgl-war-form';
		wrap.setAttribute('data-order-id', button.getAttribute('data-order-id') || '');

		var select = document.createElement('select');
		select.className = 'vgl-war-form__type';
		[
			['warranty', 'گارانتی'],
			['return', 'مرجوعی'],
			['repair', 'تعمیر']
		].forEach(function (pair) {
			var option = document.createElement('option');
			option.value = pair[0];
			option.textContent = pair[1];
			select.appendChild(option);
		});

		var reason = document.createElement('textarea');
		reason.className = 'vgl-war-form__reason';
		reason.placeholder = 'علت درخواست را بنویسید…';
		reason.rows = 3;

		var submit = document.createElement('button');
		submit.type = 'button';
		submit.className = 'vgl-war-form__submit';
		submit.textContent = 'ثبت درخواست';

		var status = document.createElement('p');
		status.className = 'vgl-war-form__status';
		status.hidden = true;

		wrap.appendChild(select);
		wrap.appendChild(reason);
		wrap.appendChild(submit);
		wrap.appendChild(status);

		submit.addEventListener('click', function () {
			var orderId = button.getAttribute('data-order-id') || '';
			var productId = button.getAttribute('data-product-id') || '';
			var rest = button.getAttribute('data-rest') || '/wp-json/virgol/v1/warranty-requests';
			var nonce = button.getAttribute('data-nonce') || '';

			if (!orderId || !productId) {
				return;
			}

			submit.disabled = true;

			fetch(rest, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': nonce
				},
				body: JSON.stringify({
					order_id: parseInt(orderId, 10),
					product_id: parseInt(productId, 10),
					type: select.value,
					reason: reason.value
				})
			}).then(function (response) {
				return response.json();
			}).then(function (data) {
				status.hidden = false;
				status.textContent = (data && data.message) ? data.message : 'درخواست ثبت شد.';
				wrap.className = 'vgl-war-form vgl-war-form--done';
			}).catch(function () {
				status.hidden = false;
				status.textContent = 'خطا در ثبت درخواست؛ دوباره تلاش کنید.';
			}).then(function () {
				submit.disabled = false;
			});
		});

		return wrap;
	}

	function boot() {
		document.addEventListener('click', function (event) {
			var button = event.target.closest ? event.target.closest('.vgl-war-btn') : null;

			if (!button) {
				return;
			}

			var slot = document.querySelector('.vgl-warranty-box .vgl-war-form-slot');

			if (!slot) {
				return;
			}

			var existing = slot.querySelector('.vgl-war-form');

			if (existing) {
				slot.removeChild(existing);
				return;
			}

			var form = buildForm(button);

			if (form) {
				slot.appendChild(form);
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
