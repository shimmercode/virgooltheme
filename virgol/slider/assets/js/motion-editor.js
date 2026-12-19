/**
 * VIRGOL Motion Slider - admin scene/keyframe editor (VGL-073).
 *
 * Vanilla JS (no jQuery). Builds the scene list UI: add/remove/duplicate
 * scenes, per-scene fields and keyframe rows, with a live JSON preview
 * bound to the hidden inputs the metabox posts. Degradable: uses the
 * WordPress media picker when available (wp.media guard) and falls back to
 * a plain numeric attachment-id input otherwise.
 */
(function () {
	'use strict';

	var i18n = (window.VirgolMotionEditor && window.VirgolMotionEditor.i18n) || {};
	function t(key, fallback) { return i18n[key] || fallback; }

	var EASINGS = [
		{ value: 'linear', label: 'خطی (linear)' },
		{ value: 'ease', label: 'نرم (ease)' },
		{ value: 'ease-in-out', label: 'نرم دوطرفه (ease-in-out)' },
		{ value: 'cubic-bezier(.4,0,.2,1)', label: 'منحنی متریال' }
	];

	var root = document.getElementById('vgl-motion-editor');

	if (!root) {
		return;
	}

	var list = root.querySelector('#vgl_ms_scene_list');
	var hiddenScenes = root.querySelector('#vgl_ms_scenes');
	var hiddenConfig = root.querySelector('#vgl_ms_config');
	var preview = root.querySelector('#vgl_ms_scenes_preview');
	var scenes = [];
	var config = {};

	function parseJSON(raw, fallback) {
		try {
			var value = JSON.parse(raw || '');
			return value ? value : fallback;
		} catch (e) {
			return fallback;
		}
	}

	function el(tag, attrs, text) {
		var node = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (key) {
			if (key === 'class') { node.className = attrs[key]; return; }
			if (key === 'value') { node.value = attrs[key]; return; }
			node.setAttribute(key, attrs[key]);
		});
		if (text) { node.textContent = text; }
		return node;
	}

	function blankScene() {
		return {
			image_id: 0,
			title: '',
			subtitle: '',
			url: '',
			duration_ms: 5000,
			easing: 'ease',
			keyframes: [{ at: 0, opacity: 1, x: 0, y: 0, scale: 1 }]
		};
	}

	function load() {
		scenes = parseJSON(hiddenScenes.value, []);
		if (!scenes.length) { scenes = [blankScene()]; }
		config = parseJSON(hiddenConfig.value, {});
	}

	function sync() {
		var json = JSON.stringify(scenes);
		hiddenScenes.value = json;
		if (preview) { preview.value = JSON.stringify(scenes, null, 2); }
	}

	function syncConfig() {
		hiddenConfig.value = JSON.stringify(config);
	}

	/** --------------------------- image picker --------------------------- */

	function pickImage(index) {
		// wp.media guard: the editor stays fully usable without the media
		// library (numeric attachment-id input is the always-on fallback).
		if (window.wp && window.wp.media) {
			var frame = window.wp.media({ title: t('pickImage', 'انتخاب تصویر'), multiple: false });

			frame.on('select', function () {
				var attachment = frame.state().get('selection').first();
				if (attachment && attachment.get('id')) {
					scenes[index].image_id = parseInt(attachment.get('id'), 10);
					render();
					sync();
				}
			});

			frame.open();
			return;
		}

		window.prompt(t('imageId', 'شناسه تصویر را وارد کنید'), scenes[index].image_id || 0);
	}

	/** ------------------------------ rows -------------------------------- */

	function sceneHeader(index) {
		var head = el('div', { class: 'vgl-ms-scene__head' });
		var title = el('strong', { class: 'vgl-ms-scene__label' }, t('scene', 'صحنه') + ' ' + (index + 1));

		var duplicate = el('button', {
			type: 'button', class: 'button button-small',
			'data-vgl-ms-action': 'duplicate-scene', 'data-scene-index': String(index)
		}, t('duplicate', 'تکثیر صحنه'));

		var remove = el('button', {
			type: 'button', class: 'button button-small vgl-ms-btn--danger',
			'data-vgl-ms-action': 'remove-scene', 'data-scene-index': String(index)
		}, t('remove', 'حذف صحنه'));

		head.appendChild(title);
		head.appendChild(duplicate);
		head.appendChild(remove);

		return head;
	}

	function sceneFields(index) {
		var scene = scenes[index];
		var wrap = el('div', { class: 'vgl-ms-scene__fields' });

		function field(labelText, input) {
			var label = el('label', { class: 'vgl-ms-field' });
			label.appendChild(el('span', { class: 'vgl-ms-field__label' }, labelText));
			label.appendChild(input);
			return label;
		}

		var title = el('input', { type: 'text', class: 'regular-text', 'data-vgl-ms-field': 'title', value: scene.title });
		var subtitle = el('input', { type: 'text', class: 'regular-text', 'data-vgl-ms-field': 'subtitle', value: scene.subtitle });
		var url = el('input', { type: 'url', class: 'regular-text', dir: 'ltr', 'data-vgl-ms-field': 'url', value: scene.url });
		var duration = el('input', { type: 'number', min: '500', max: '20000', step: '100', 'data-vgl-ms-field': 'duration_ms', value: String(scene.duration_ms) });
		var easing = el('select', { 'data-vgl-ms-field': 'easing' });
		var image = el('input', { type: 'number', min: '0', dir: 'ltr', 'data-vgl-ms-field': 'image_id', value: String(scene.image_id || 0) });
		var browse = el('button', {
			type: 'button', class: 'button button-small', 'data-vgl-ms-action': 'pick-image', 'data-scene-index': String(index)
		}, t('pickImage', 'انتخاب تصویر'));

		EASINGS.forEach(function (item) {
			var option = el('option', { value: item.value }, item.label);
			if (item.value === scene.easing) { option.selected = true; }
			easing.appendChild(option);
		});

		wrap.appendChild(field(t('title', 'عنوان'), title));
		wrap.appendChild(field(t('subtitle', 'زیرعنوان'), subtitle));
		wrap.appendChild(field(t('url', 'پیوند'), url));
		wrap.appendChild(field(t('imageId', 'شناسه تصویر'), image));
		wrap.appendChild(browse);
		wrap.appendChild(field(t('duration', 'مدت صحنه (میلی‌ثانیه)'), duration));
		wrap.appendChild(field(t('easing', 'منحنی حرکت'), easing));

		return wrap;
	}

	function keyframeRow(sceneIndex, kfIndex) {
		var kf = scenes[sceneIndex].keyframes[kfIndex];
		var row = el('div', { class: 'vgl-ms-kf', 'data-kf-index': String(kfIndex) });

		function cell(name, value, min, max, step, label) {
			var input = el('input', {
				type: 'number', 'data-vgl-ms-kf': name,
				value: String(value), min: String(min), max: String(max), step: String(step)
			});
			var box = el('label', { class: 'vgl-ms-kf__cell' });
			box.appendChild(el('span', { class: 'vgl-ms-kf__label' }, label));
			box.appendChild(input);
			return box;
		}

		var remove = el('button', {
			type: 'button', class: 'button button-small vgl-ms-btn--danger',
			'data-vgl-ms-action': 'remove-keyframe',
			'data-scene-index': String(sceneIndex), 'data-kf-index': String(kfIndex)
		}, t('removeKf', 'حذف کی‌فریم'));

		row.appendChild(cell('at', kf.at, 0, 100, 1, '٪ زمان'));
		row.appendChild(cell('opacity', kf.opacity, 0, 1, 0.05, 'شفافیت'));
		row.appendChild(cell('x', kf.x, -100, 100, 1, 'X ٪'));
		row.appendChild(cell('y', kf.y, -100, 100, 1, 'Y ٪'));
		row.appendChild(cell('scale', kf.scale, 0, 3, 0.1, 'مقیاس'));
		row.appendChild(remove);

		return row;
	}

	function keyframeBlock(sceneIndex) {
		var block = el('div', { class: 'vgl-ms-scene__keyframes' });
		var head = el('p', { class: 'vgl-ms-scene__kf-title' }, t('keyframes', 'کی‌فریم‌ها'));

		block.appendChild(head);
		scenes[sceneIndex].keyframes.forEach(function (kf, kfIndex) {
			block.appendChild(keyframeRow(sceneIndex, kfIndex));
		});

		block.appendChild(el('button', {
			type: 'button', class: 'button button-small',
			'data-vgl-ms-action': 'add-keyframe', 'data-scene-index': String(sceneIndex)
		}, t('addKf', 'افزودن کی‌فریم')));

		return block;
	}

	function render() {
		list.textContent = '';

		scenes.forEach(function (scene, index) {
			var card = el('div', { class: 'vgl-ms-scene', 'data-scene-index': String(index) });
			card.appendChild(sceneHeader(index));
			card.appendChild(sceneFields(index));
			card.appendChild(keyframeBlock(index));
			list.appendChild(card);
		});

		sync();
	}

	/** --------------------------- interactions --------------------------- */

	list.addEventListener('click', function (event) {
		var target = event.target.closest('[data-vgl-ms-action]');
		if (!target) { return; }

		var action = target.getAttribute('data-vgl-ms-action');
		var sceneIndex = parseInt(target.getAttribute('data-scene-index') || '0', 10);

		if ('add-scene' === action) {
			scenes.push(blankScene());
		} else if ('duplicate-scene' === action) {
			var copy = JSON.parse(JSON.stringify(scenes[sceneIndex] || blankScene()));
			scenes.splice(sceneIndex + 1, 0, copy);
		} else if ('remove-scene' === action) {
			if (scenes.length <= 1) { return; } // Keep at least one scene.
			scenes.splice(sceneIndex, 1);
		} else if ('add-keyframe' === action) {
			scenes[sceneIndex].keyframes.push({ at: 100, opacity: 1, x: 0, y: 0, scale: 1 });
		} else if ('remove-keyframe' === action) {
			if (scenes[sceneIndex].keyframes.length <= 1) { return; }
			scenes[sceneIndex].keyframes.splice(parseInt(target.getAttribute('data-kf-index') || '0', 10), 1);
		} else if ('pick-image' === action) {
			pickImage(sceneIndex);
			return;
		} else {
			return;
		}

		render();
	});

	list.addEventListener('input', function (event) {
		var target = event.target;
		var card = target.closest('.vgl-ms-scene');
		if (!card) { return; }

		var sceneIndex = parseInt(card.getAttribute('data-scene-index') || '0', 10);
		var scene = scenes[sceneIndex];
		if (!scene) { return; }

		var field = target.getAttribute('data-vgl-ms-field');
		var kfField = target.getAttribute('data-vgl-ms-kf');
		var kfRow = target.closest('.vgl-ms-kf');

		if (field) {
			if ('image_id' === field || 'duration_ms' === field) {
				scene[field] = parseInt(target.value || '0', 10);
			} else {
				scene[field] = target.value;
			}
			if ('easing' === field || 'title' === field || 'subtitle' === field || 'url' === field) {
				// Keep the in-memory scene in sync only.
			}
		} else if (kfField && kfRow) {
			var kfIndex = parseInt(kfRow.getAttribute('data-kf-index') || '0', 10);
			var value = parseFloat(target.value || '0');
			if (!isNaN(value)) {
				scene.keyframes[kfIndex][kfField] = value;
			}
		}

		sync();
	});

	root.addEventListener('change', function (event) {
		var target = event.target;
		var name = target.getAttribute('data-vgl-ms-config');
		if (!name) { return; }

		if ('checkbox' === target.type) {
			config[name] = target.checked;
		} else if ('interval_ms' === name) {
			config[name] = parseInt(target.value || '5000', 10);
		} else {
			config[name] = target.value;
		}

		syncConfig();
	});

	load();
	syncConfig();
	render();
})();
