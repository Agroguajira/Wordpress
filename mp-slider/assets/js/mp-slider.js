/*!
 * mp Slider v1.5.0
 * © mp Slider · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados
 */
(function (window, document) {
	'use strict';

	var EFFECTS = ['fade', 'slide', 'slide-vertical', 'parallax', 'zoom-in', 'zoom-out', 'flip', 'cube', 'curtain', 'circle', 'blur', 'kenburns'];

	var DEFAULTS = {
		effect: 'fade',
		textAnimation: 'fade-up',
		speed: 800,
		autoplay: true,
		delay: 5000,
		pauseOnHover: true,
		loop: true,
		arrows: true,
		dots: true,
		progress: false,
		keyboard: true,
		swipe: true
	};

	var ICON_PREV = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>';
	var ICON_NEXT = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

	function extend(target) {
		for (var i = 1; i < arguments.length; i++) {
			var src = arguments[i] || {};
			for (var k in src) {
				if (Object.prototype.hasOwnProperty.call(src, k)) {
					target[k] = src[k];
				}
			}
		}
		return target;
	}

	function MPSlider(el, options) {
		if (el.mpSlider) {
			el.mpSlider.destroy();
		}
		var fromAttr = {};
		try {
			fromAttr = JSON.parse(el.getAttribute('data-mp-slider') || '{}');
		} catch (e) {
			fromAttr = {};
		}

		this.el = el;
		this.track = el.querySelector('.mp-slider__track');
		this.slides = Array.prototype.slice.call(el.querySelectorAll('.mp-slide'));
		this.opts = extend({}, DEFAULTS, fromAttr, options);
		this.index = 0;
		this.busy = false;
		this.timer = null;
		this.hovered = false;
		this.visible = true;
		this.handlers = [];

		el.mpSlider = this;

		if (!this.track || this.slides.length === 0) {
			return;
		}

		for (var i = 0; i < this.slides.length; i++) {
			if (this.slides[i].classList.contains('is-active')) {
				this.index = i;
				break;
			}
		}
		this.slides.forEach(function (s, n) {
			s.classList.toggle('is-active', n === this.index);
		}, this);

		this.applyOptions();
		this.autoRatio();
		this.buildUI();
		this.bind();
		this.el.classList.add('mp-first-load');
		this.markKenBurns(this.slides[this.index], this.effectFor(this.index));
		this.updateUI();
		this.play();
	}

	MPSlider.prototype.applyOptions = function () {
		this.el.style.setProperty('--mp-speed', this.opts.speed + 'ms');
		this.el.style.setProperty('--mp-delay', this.opts.delay + 'ms');
		this.el.setAttribute('data-mp-text', this.opts.textAnimation || 'none');
	};

	/**
	 * Altura automática: toma la proporción de la primera imagen.
	 */
	MPSlider.prototype.autoRatio = function () {
		var el = this.el;
		if (!el.classList.contains('mp-height-auto') || el.style.getPropertyValue('--mp-ratio')) { return; }
		var bg = el.querySelector('.mp-slide__bg');
		var m = bg && /url\(["']?([^"')]+)["']?\)/.exec(bg.style.backgroundImage || '');
		if (!m) { return; }
		var img = new Image();
		img.onload = function () {
			if (img.naturalWidth && img.naturalHeight) {
				el.style.setProperty('--mp-ratio', img.naturalWidth + ' / ' + img.naturalHeight);
			}
		};
		img.src = m[1];
	};

	MPSlider.prototype.on = function (target, type, fn, opts) {
		target.addEventListener(type, fn, opts || false);
		this.handlers.push([target, type, fn, opts || false]);
	};

	MPSlider.prototype.buildUI = function () {
		var self = this;
		this.removeUI();
		var multi = this.slides.length > 1;

		if (this.opts.arrows && multi) {
			this.prevBtn = document.createElement('button');
			this.prevBtn.type = 'button';
			this.prevBtn.className = 'mp-slider__arrow mp-slider__arrow--prev';
			this.prevBtn.setAttribute('aria-label', 'Anterior');
			this.prevBtn.innerHTML = ICON_PREV;

			this.nextBtn = document.createElement('button');
			this.nextBtn.type = 'button';
			this.nextBtn.className = 'mp-slider__arrow mp-slider__arrow--next';
			this.nextBtn.setAttribute('aria-label', 'Siguiente');
			this.nextBtn.innerHTML = ICON_NEXT;

			this.el.appendChild(this.prevBtn);
			this.el.appendChild(this.nextBtn);
			this.prevBtn.addEventListener('click', function () { self.prev(); });
			this.nextBtn.addEventListener('click', function () { self.next(); });
		}

		if (this.opts.dots && multi) {
			this.dotsWrap = document.createElement('div');
			this.dotsWrap.className = 'mp-slider__dots';
			this.dots = this.slides.map(function (_, i) {
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'mp-slider__dot';
				b.setAttribute('aria-label', 'Ir a la diapositiva ' + (i + 1));
				b.addEventListener('click', function () { self.goTo(i); });
				self.dotsWrap.appendChild(b);
				return b;
			});
			this.el.appendChild(this.dotsWrap);
		}

		if (this.opts.progress && this.opts.autoplay && multi) {
			this.progressBar = document.createElement('div');
			this.progressBar.className = 'mp-slider__progress';
			this.progressBar.innerHTML = '<span></span>';
			this.el.appendChild(this.progressBar);
		}
	};

	MPSlider.prototype.removeUI = function () {
		['prevBtn', 'nextBtn', 'dotsWrap', 'progressBar'].forEach(function (k) {
			if (this[k] && this[k].parentNode) {
				this[k].parentNode.removeChild(this[k]);
			}
			this[k] = null;
		}, this);
		this.dots = [];
	};

	MPSlider.prototype.bind = function () {
		var self = this;

		this.on(this.el, 'mouseenter', function () {
			self.hovered = true;
			if (self.opts.pauseOnHover) { self.pause(); }
		});
		this.on(this.el, 'mouseleave', function () {
			self.hovered = false;
			if (self.opts.pauseOnHover) { self.play(); }
		});

		this.on(this.el, 'keydown', function (e) {
			if (!self.opts.keyboard) { return; }
			if (e.key === 'ArrowLeft') { e.preventDefault(); self.prev(); }
			if (e.key === 'ArrowRight') { e.preventDefault(); self.next(); }
		});

		this.on(document, 'visibilitychange', function () {
			if (document.hidden) { self.pause(); } else { self.play(); }
		});

		if ('IntersectionObserver' in window) {
			this.io = new IntersectionObserver(function (entries) {
				self.visible = entries[0].isIntersecting;
				if (self.visible) { self.play(); } else { self.pause(); }
			}, { threshold: 0.15 });
			this.io.observe(this.el);
		}

		// Deslizar con el dedo o el ratón.
		var startX = null, startY = null, pid = null, swiped = false;
		this.on(this.el, 'pointerdown', function (e) {
			if (!self.opts.swipe || e.button > 0) { return; }
			if (e.target.closest && e.target.closest('button,.mp-slide__button')) { return; }
			swiped = false;
			startX = e.clientX;
			startY = e.clientY;
			pid = e.pointerId;
		});
		this.on(this.el, 'pointerup', function (e) {
			if (startX === null || e.pointerId !== pid) { return; }
			var dx = e.clientX - startX;
			var dy = e.clientY - startY;
			startX = null;
			if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
				swiped = true;
				if (dx < 0) { self.next(); } else { self.prev(); }
			}
		});
		// Un deslizamiento no debe abrir el enlace de la diapositiva.
		this.on(this.el, 'click', function (e) {
			if (swiped) {
				swiped = false;
				e.preventDefault();
				e.stopPropagation();
			}
		}, true);
		this.on(this.el, 'pointercancel', function () { startX = null; });
		this.on(this.el, 'dragstart', function (e) { e.preventDefault(); });
	};

	MPSlider.prototype.effectFor = function (index) {
		var slide = this.slides[index];
		var eff = (slide && slide.getAttribute('data-mp-effect')) || this.opts.effect || 'fade';
		if (eff === 'random') {
			eff = EFFECTS[Math.floor(Math.random() * EFFECTS.length)];
		}
		return EFFECTS.indexOf(eff) === -1 ? 'fade' : eff;
	};

	MPSlider.prototype.markKenBurns = function (slide, effect) {
		if (!slide) { return; }
		slide.classList.remove('mp-kb');
		if (effect === 'kenburns') {
			void slide.offsetWidth; // reinicia la animación
			slide.classList.add('mp-kb');
		}
	};

	MPSlider.prototype.canGo = function (to) {
		if (this.opts.loop) { return true; }
		return to >= 0 && to < this.slides.length;
	};

	MPSlider.prototype.next = function () {
		this.goTo(this.index + 1, 1);
	};

	MPSlider.prototype.prev = function () {
		this.goTo(this.index - 1, -1);
	};

	MPSlider.prototype.goTo = function (to, dir) {
		var total = this.slides.length;
		if (this.busy || total < 2) { return; }
		if (!this.canGo(to)) { return; }

		to = ((to % total) + total) % total;
		if (to === this.index) { return; }
		if (!dir) { dir = to > this.index ? 1 : -1; }

		var self = this;
		var from = this.slides[this.index];
		var next = this.slides[to];
		var effect = this.effectFor(to);

		this.busy = true;
		this.stopTimer();
		this.el.classList.remove('mp-first-load');

		this.el.style.setProperty('--mp-dir', String(dir));
		this.el.classList.toggle('mp-dir-prev', dir < 0);
		this.el.setAttribute('data-mp-run', effect);

		from.classList.remove('is-active');
		from.classList.add('mp-leaving');
		next.classList.add('mp-entering');
		this.markKenBurns(next, effect);

		this.index = to;
		this.updateUI();

		window.clearTimeout(this.doneTimer);
		this.doneTimer = window.setTimeout(function () {
			from.classList.remove('mp-leaving', 'mp-kb');
			next.classList.remove('mp-entering');
			next.classList.add('is-active');
			self.el.removeAttribute('data-mp-run');
			self.busy = false;
			self.play();
		}, this.opts.speed + 30);
	};

	MPSlider.prototype.updateUI = function () {
		var i = this.index;
		(this.dots || []).forEach(function (d, n) {
			d.classList.toggle('is-active', n === i);
			d.setAttribute('aria-current', n === i ? 'true' : 'false');
		});
		this.slides.forEach(function (s, n) {
			s.setAttribute('aria-hidden', n === i ? 'false' : 'true');
		});
		if (!this.opts.loop) {
			if (this.prevBtn) { this.prevBtn.disabled = i === 0; }
			if (this.nextBtn) { this.nextBtn.disabled = i === this.slides.length - 1; }
		}
	};

	MPSlider.prototype.shouldPlay = function () {
		if (!this.opts.autoplay || this.slides.length < 2 || this.busy) { return false; }
		if (this.opts.pauseOnHover && this.hovered) { return false; }
		if (document.hidden || !this.visible) { return false; }
		if (!this.opts.loop && this.index >= this.slides.length - 1) { return false; }
		return true;
	};

	MPSlider.prototype.play = function () {
		var self = this;
		this.stopTimer();
		if (!this.shouldPlay()) {
			this.el.classList.add('is-paused');
			return;
		}
		this.el.classList.remove('is-paused');
		if (this.progressBar) {
			this.progressBar.classList.remove('is-running');
			void this.progressBar.offsetWidth;
			this.progressBar.classList.add('is-running');
		}
		this.timer = window.setTimeout(function () { self.next(); }, this.opts.delay);
	};

	MPSlider.prototype.pause = function () {
		this.stopTimer();
		this.el.classList.add('is-paused');
	};

	MPSlider.prototype.stopTimer = function () {
		window.clearTimeout(this.timer);
		this.timer = null;
		if (this.progressBar) {
			this.progressBar.classList.remove('is-running');
		}
	};

	/**
	 * Cambia opciones en caliente (lo usa la vista previa del panel).
	 */
	MPSlider.prototype.update = function (options) {
		extend(this.opts, options || {});
		this.applyOptions();
		this.buildUI();
		this.updateUI();
		this.markKenBurns(this.slides[this.index], this.effectFor(this.index));
		this.play();
	};

	MPSlider.prototype.destroy = function () {
		this.stopTimer();
		window.clearTimeout(this.doneTimer);
		this.handlers.forEach(function (h) {
			h[0].removeEventListener(h[1], h[2], h[3]);
		});
		this.handlers = [];
		if (this.io) { this.io.disconnect(); }
		this.removeUI();
		this.el.removeAttribute('data-mp-run');
		this.el.mpSlider = null;
	};

	function initAll(root) {
		var scope = root || document;
		var list = scope.querySelectorAll ? scope.querySelectorAll('.mp-slider[data-mp-slider]') : [];
		Array.prototype.forEach.call(list, function (el) {
			new MPSlider(el);
		});
	}

	window.MPSlider = MPSlider;
	window.MPSlider.initAll = initAll;

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	} else {
		initAll(document);
	}

	// Integración con Elementor (editor y frontend).
	function hookElementor() {
		if (!window.elementorFrontend || !window.elementorFrontend.hooks) { return; }
		window.elementorFrontend.hooks.addAction('frontend/element_ready/mp-slider.default', function ($scope) {
			var node = $scope && $scope[0] ? $scope[0] : $scope;
			initAll(node);
		});
	}

	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		hookElementor();
	} else if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', hookElementor);
	}
})(window, document);
