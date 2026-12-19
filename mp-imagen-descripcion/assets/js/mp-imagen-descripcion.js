/* MP imagen_descripción — comportamiento del widget */
(function () {
	'use strict';

	var lb = null;

	/* ---------------- Lightbox ---------------- */
	function getLightbox() {
		if (lb) { return lb; }

		var el = document.createElement('div');
		el.className = 'mpid-lb';
		el.setAttribute('role', 'dialog');
		el.setAttribute('aria-modal', 'true');
		el.innerHTML =
			'<button type="button" class="mpid-lb-close" aria-label="Cerrar">&times;</button>' +
			'<button type="button" class="mpid-lb-nav mpid-lb-prev" aria-label="Anterior">&#10094;</button>' +
			'<figure class="mpid-lb-fig"><img alt=""><figcaption><strong></strong><span></span></figcaption></figure>' +
			'<button type="button" class="mpid-lb-nav mpid-lb-next" aria-label="Siguiente">&#10095;</button>';
		document.body.appendChild(el);

		lb = {
			el: el,
			img: el.querySelector('img'),
			title: el.querySelector('strong'),
			desc: el.querySelector('span'),
			list: [],
			index: 0
		};

		function close() {
			el.classList.remove('mpid-lb-open');
			document.documentElement.classList.remove('mpid-lb-lock');
		}
		function go(step) {
			if (!lb.list.length) { return; }
			lb.index = (lb.index + step + lb.list.length) % lb.list.length;
			render();
		}
		function render() {
			var it = lb.list[lb.index];
			lb.img.src = it.getAttribute('data-mpid-full');
			lb.img.alt = it.getAttribute('data-mpid-title') || '';
			lb.title.textContent = it.getAttribute('data-mpid-title') || '';
			lb.desc.textContent = it.getAttribute('data-mpid-desc') || '';
		}

		lb.render = render;
		lb.close = close;

		el.querySelector('.mpid-lb-close').addEventListener('click', close);
		el.querySelector('.mpid-lb-prev').addEventListener('click', function () { go(-1); });
		el.querySelector('.mpid-lb-next').addEventListener('click', function () { go(1); });
		el.addEventListener('click', function (e) {
			if (e.target === el) { close(); }
		});
		document.addEventListener('keydown', function (e) {
			if (!el.classList.contains('mpid-lb-open')) { return; }
			if (e.key === 'Escape') { close(); }
			if (e.key === 'ArrowLeft') { go(-1); }
			if (e.key === 'ArrowRight') { go(1); }
		});

		return lb;
	}

	function initLightbox(wrap) {
		var items = [].slice.call(wrap.querySelectorAll('[data-mpid-full]'));
		if (!items.length) { return; }

		function open(item) {
			var box = getLightbox();
			box.list = items;
			box.index = items.indexOf(item);
			box.render();
			box.el.classList.add('mpid-lb-open');
			document.documentElement.classList.add('mpid-lb-lock');
		}

		items.forEach(function (item) {
			item.addEventListener('click', function () { open(item); });
			item.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					open(item);
				}
			});
		});
	}

	/* ---------------- Animación de entrada ---------------- */
	function initEntrance(wrap) {
		var items = [].slice.call(wrap.querySelectorAll('.mpid-item'));
		if (/mpid-anim-none/.test(wrap.className)) { return; }

		var stagger = parseInt(wrap.getAttribute('data-stagger'), 10) || 0;

		if (!('IntersectionObserver' in window)) {
			items.forEach(function (it) { it.classList.add('mpid-visible'); });
			return;
		}

		var io = new IntersectionObserver(function (entries) {
			var k = 0;
			entries.forEach(function (entry) {
				if (!entry.isIntersecting) { return; }
				entry.target.style.transitionDelay = (k * stagger) + 'ms';
				entry.target.classList.add('mpid-visible');
				io.unobserve(entry.target);
				k++;
			});
		}, { threshold: 0.12 });

		items.forEach(function (it) { io.observe(it); });
	}

	/* ---------------- Inclinación 3D ---------------- */
	function initTilt(wrap) {
		var max = parseFloat(wrap.getAttribute('data-tilt')) || 0;
		if (!max) { return; }

		[].slice.call(wrap.querySelectorAll('.mpid-media')).forEach(function (media) {
			media.addEventListener('mousemove', function (e) {
				var r = media.getBoundingClientRect();
				var x = (e.clientX - r.left) / r.width - 0.5;
				var y = (e.clientY - r.top) / r.height - 0.5;
				media.classList.remove('mpid-tilt-reset');
				media.style.transform =
					'perspective(900px) rotateX(' + (-y * max).toFixed(2) + 'deg) rotateY(' + (x * max).toFixed(2) + 'deg) scale3d(1.02,1.02,1.02)';
			});
			media.addEventListener('mouseleave', function () {
				media.classList.add('mpid-tilt-reset');
				media.style.transform = '';
			});
		});
	}

	/* ---------------- Carrusel ---------------- */
	function initCarousel(wrap) {
		if (!/mpid-layout-carousel/.test(wrap.className)) { return; }

		var track = wrap.querySelector('.mpid-gallery');
		var first = track.querySelector('.mpid-item');
		if (!first) { return; }

		function step() {
			var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
			return first.getBoundingClientRect().width + gap;
		}
		function next() {
			var end = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
			if (end) {
				track.scrollTo({ left: 0, behavior: 'smooth' });
			} else {
				track.scrollBy({ left: step(), behavior: 'smooth' });
			}
		}
		function prev() {
			if (track.scrollLeft <= 4) {
				track.scrollTo({ left: track.scrollWidth, behavior: 'smooth' });
			} else {
				track.scrollBy({ left: -step(), behavior: 'smooth' });
			}
		}

		var btnNext = wrap.querySelector('.mpid-next');
		var btnPrev = wrap.querySelector('.mpid-prev');
		if (btnNext) { btnNext.addEventListener('click', next); }
		if (btnPrev) { btnPrev.addEventListener('click', prev); }

		var delay = parseInt(wrap.getAttribute('data-autoplay'), 10) || 0;
		if (delay > 0) {
			var paused = false;
			wrap.addEventListener('mouseenter', function () { paused = true; });
			wrap.addEventListener('mouseleave', function () { paused = false; });
			wrap.addEventListener('touchstart', function () { paused = true; }, { passive: true });

			var timer = setInterval(function () {
				if (!document.body.contains(wrap)) { clearInterval(timer); return; }
				if (!paused) { next(); }
			}, delay);
		}
	}

	/* ---------------- Init ---------------- */
	function init(scope) {
		if (!scope) { return; }
		var wrap = scope.querySelector('.mpid-wrap');
		if (!wrap) { return; }

		initEntrance(wrap);
		initTilt(wrap);
		initLightbox(wrap);
		initCarousel(wrap);
	}

	function register() {
		if (!window.elementorFrontend || !elementorFrontend.hooks) { return; }
		elementorFrontend.hooks.addAction(
			'frontend/element_ready/mp_imagen_descripcion.default',
			function ($scope) { init($scope[0]); }
		);
	}

	if (window.elementorFrontend && elementorFrontend.hooks) {
		register();
	} else {
		window.addEventListener('elementor/frontend/init', register);
	}
})();
