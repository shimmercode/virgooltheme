/**
 * VIRGOL Motion Slider - public engine (VGL-073).
 *
 * Timeline/keyframe motion runtime. Performance contract:
 *  - animates ONLY transform (translate3d + scale) and opacity -> 60fps,
 *    compositor-friendly, zero layout thrash, zero CLS;
 *  - initializes through IntersectionObserver (motion runs only when the
 *    slider is actually visible);
 *  - pauses on document.visibilitychange and (optionally) on hover;
 *  - prefers-reduced-motion: renders the first scene statically, no loop;
 *  - RTL: x offsets are direction-agnostic - keyframe x is a percentage of
 *    the container width converted to px and applied via translate3d, the
 *    exact same math for LTR and RTL (authors design in percent, engine
 *    never flips signs).
 *
 * Vanilla JS, no external libraries, no jQuery.
 */
(function () {
	'use strict';

	var REDUCED_MOTION = window.matchMedia &&
		window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/** ------------------------------ easing ------------------------------ */

	/**
	 * Generic cubic-bezier solver (same easing curves as CSS).
	 */
	function cubicBezier(x1, y1, x2, y2) {
		function sampleX(t) {
			return 3 * t * (1 - t) * (1 - t) * x1 + 3 * t * t * (1 - t) * x2 + t * t * t;
		}
		function sampleY(t) {
			return 3 * t * (1 - t) * (1 - t) * y1 + 3 * t * t * (1 - t) * y2 + t * t * t;
		}
		return function (p) {
			if (p <= 0) { return 0; }
			if (p >= 1) { return 1; }
			var lo = 0, hi = 1, t = p, i;
			for (i = 0; i < 12; i++) {
				t = (lo + hi) / 2;
				if (sampleX(t) < p) { lo = t; } else { hi = t; }
			}
			return sampleY(t);
		};
	}

	var EASINGS = {
		'linear': function (p) { return p; },
		'ease': cubicBezier(0.25, 0.1, 0.25, 1),
		'ease-in-out': cubicBezier(0.42, 0, 0.58, 1),
		'cubic-bezier(.4,0,.2,1)': cubicBezier(0.4, 0, 0.2, 1)
	};

	function easingFor(name) {
		return EASINGS[name] || EASINGS['ease'];
	}

	/** ------------------------------ helpers ----------------------------- */

	function parseJSON(raw, fallback) {
		if (!raw) { return fallback; }
		try {
			var value = JSON.parse(raw);
			return value ? value : fallback;
		} catch (e) {
			return fallback;
		}
	}

	function clamp(v, min, max) {
		return Math.max(min, Math.min(max, v));
	}

	/** ------------------------------ engine ------------------------------ */

	function SliderEngine(root) {
		this.root = root;
		this.config = parseJSON(root.getAttribute('data-config') || '{}', {});
		this.scenes = [];
		this.index = 0;
		this.elapsed = 0;          // ms inside the current scene.
		this.gapElapsed = 0;       // ms inside the autoplay gap.
		this.inGap = false;
		this.rafId = 0;
		this.lastTick = 0;
		this.visible = false;
		this.hovering = false;
		this.hidden = false;
		this.running = false;
		this.observe();
	}

	SliderEngine.prototype.prepare = function () {
		var nodes = this.root.querySelectorAll('.vgl-ms__scene');
		var self = this;

		this.scenes = [];
		nodes.forEach(function (node, i) {
			self.scenes.push({
				node: node,
				keyframes: parseJSON(node.getAttribute('data-keyframes') || '[]', []),
				duration: parseInt(node.getAttribute('data-duration') || '5000', 10),
				easing: easingFor(node.getAttribute('data-easing') || 'ease')
			});
			if (i > 0) {
				node.style.opacity = '0';
			}
		});

		this.applyKeyframeState(this.scenes[0] || null, this.firstKeyframe(this.scenes[0] || null), 1);

		if (REDUCED_MOTION) {
			return false; // Static first scene, no animation loop.
		}

		return (this.config.autoplay === true) && this.scenes.length > 1;
	};

	SliderEngine.prototype.firstKeyframe = function (scene) {
		if (!scene || !scene.keyframes.length) {
			return { opacity: 1, x: 0, y: 0, scale: 1 };
		}
		return scene.keyframes[0];
	};

	/**
	 * Applies one interpolated state to a scene node (transform/opacity only).
	 */
	SliderEngine.prototype.applyKeyframeState = function (scene, kf, opacity) {
		if (!scene || !kf) { return; }
		var width = this.root.clientWidth || 1;
		var height = this.root.clientHeight || 1;
		var px = (clamp(kf.x || 0, -100, 100) / 100) * width;
		var py = (clamp(kf.y || 0, -100, 100) / 100) * height;
		var scale = clamp(kf.scale || 1, 0, 3);
		scene.node.style.transform =
			'translate3d(' + px.toFixed(2) + 'px,' + py.toFixed(2) + 'px,0) scale(' + scale.toFixed(4) + ')';
		scene.node.style.opacity = String(clamp(opacity, 0, 1));
	};

	SliderEngine.prototype.observe = function () {
		var self = this;

		if (!('IntersectionObserver' in window)) {
			this.visible = true;
			this.start();
			return;
		}

		this.observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				self.visible = entry.isIntersecting;
				if (self.visible) { self.start(); } else { self.stop(); }
			});
		}, { threshold: 0.15 });

		this.observer.observe(this.root);
	};

	SliderEngine.prototype.canRun = function () {
		return this.visible && !this.hidden && !(this.config.pause_on_hover === true && this.hovering);
	};

	SliderEngine.prototype.start = function () {
		var animated = this.prepare();

		if (!animated || this.running) {
			return;
		}

		this.running = true;
		this.lastTick = 0;

		var self = this;

		function tick(ts) {
			if (!self.running) { return; }

			if (!self.canRun()) {
				self.lastTick = 0;
				self.rafId = window.requestAnimationFrame(tick);
				return;
			}

			if (!self.lastTick) {
				self.lastTick = ts;
			}

			var dt = Math.min(ts - self.lastTick, 200);
			self.lastTick = ts;
			self.advance(dt);
			self.rafId = window.requestAnimationFrame(tick);
		}

		this.rafId = window.requestAnimationFrame(tick);
	};

	SliderEngine.prototype.stop = function () {
		this.running = false;
		if (this.rafId) {
			window.cancelAnimationFrame(this.rafId);
			this.rafId = 0;
		}
	};

	/**
	 * Timeline advance: keyframe interpolation within the scene (progress =
	 * percent position mapped onto the scene duration), then gap -> next.
	 */
	SliderEngine.prototype.advance = function (dt) {
		var scene = this.scenes[this.index];

		if (!scene) { this.stop(); return; }

		if (this.inGap) {
			this.gapElapsed += dt;
			if (this.gapElapsed >= (this.config.interval_ms || 5000)) {
				this.inGap = false;
				this.gapElapsed = 0;
				this.next();
			}
			return;
		}

		this.elapsed += dt;
		this.renderScene(scene, this.elapsed);

		if (this.elapsed >= scene.duration) {
			if (this.config.autoplay === true) {
				this.inGap = true;
				this.gapElapsed = 0;
			} else {
				this.stop();
			}
		}
	};

	/**
	 * Interpolates the scene keyframes at `elapsed` ms and applies the state.
	 */
	SliderEngine.prototype.renderScene = function (scene, elapsed) {
		var kfs = scene.keyframes;
		var duration = Math.max(scene.duration, 1);
		var progress = clamp((elapsed / duration) * 100, 0, 100);

		if (!kfs.length) {
			this.applyKeyframeState(scene, { opacity: 1, x: 0, y: 0, scale: 1 }, 1);
			return;
		}

		var prev = kfs[0];
		var next = kfs[kfs.length - 1];
		var i, span, t;

		for (i = 0; i < kfs.length - 1; i++) {
			if (progress >= kfs[i].at && progress <= kfs[i + 1].at) {
				prev = kfs[i];
				next = kfs[i + 1];
				break;
			}
		}

		span = Math.max(next.at - prev.at, 0.001);
		t = clamp((progress - prev.at) / span, 0, 1);
		t = scene.easing(t);

		var state = {
			opacity: prev.opacity + (next.opacity - prev.opacity) * t,
			x: prev.x + (next.x - prev.x) * t,
			y: prev.y + (next.y - prev.y) * t,
			scale: prev.scale + (next.scale - prev.scale) * t
		};

		this.applyKeyframeState(scene, state, state.opacity);
	};

	SliderEngine.prototype.next = function () {
		var current = this.scenes[this.index];

		this.elapsed = 0;
		this.index += 1;

		if (this.index >= this.scenes.length) {
			if (this.config.loop === false) {
				this.index = this.scenes.length - 1;
				this.stop();
				return;
			}
			this.index = 0;
		}

		if (current) { current.node.style.opacity = '0'; }
		this.renderScene(this.scenes[this.index], 0);
	};

	/** ------------------------------ bootstrap --------------------------- */

	var engines = [];

	function initAll() {
		var roots = document.querySelectorAll('.vgl-ms[data-vgl-ms]');
		roots.forEach(function (root) {
			if (root.__vglMsEngine) { return; }
			var engine = new SliderEngine(root);
			root.__vglMsEngine = engine;
			engines.push(engine);
		});
	}

	document.addEventListener('visibilitychange', function () {
		var hidden = document.hidden === true;
		engines.forEach(function (engine) {
			engine.hidden = hidden;
		});
	});

	document.addEventListener('DOMContentLoaded', initAll);
	window.addEventListener('load', initAll);

	window.VirgolMotion = {
		init: initAll,
		engines: engines,
		reducedMotion: REDUCED_MOTION
	};
})();
