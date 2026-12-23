/* MP tabla de precios — comportamiento */
(function () {
	'use strict';

	function initToggle(wrap) {
		var opts = [].slice.call(wrap.querySelectorAll('.mpt-opt'));
		if (!opts.length) { return; }

		opts.forEach(function (opt) {
			opt.addEventListener('click', function () {
				var period = opt.getAttribute('data-period');
				['m', 's', 'a'].forEach(function (x) { wrap.classList.remove('mpt-p-' + x); });
				wrap.classList.add('mpt-p-' + period);
				opts.forEach(function (b) {
					var on = (b === opt);
					b.classList.toggle('mpt-on', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
			});
		});
	}

	function initEntrance(wrap) {
		if (/mpt-anim-none/.test(wrap.className)) { return; }

		var cols = [].slice.call(wrap.querySelectorAll('.mpt-col'));
		var stagger = parseInt(wrap.getAttribute('data-stagger'), 10) || 0;

		if (!('IntersectionObserver' in window)) {
			cols.forEach(function (c) { c.classList.add('mpt-visible'); });
			return;
		}

		var io = new IntersectionObserver(function (entries) {
			var k = 0;
			entries.forEach(function (entry) {
				if (!entry.isIntersecting) { return; }
				entry.target.style.transitionDelay = (k * stagger) + 'ms';
				entry.target.classList.add('mpt-visible');
				io.unobserve(entry.target);
				k++;
			});
		}, { threshold: 0.12 });

		cols.forEach(function (c) { io.observe(c); });
	}

	function init(scope) {
		if (!scope) { return; }
		var wrap = scope.querySelector('.mpt-wrap');
		if (!wrap) { return; }
		initToggle(wrap);
		initEntrance(wrap);
	}

	function register() {
		if (!window.elementorFrontend || !elementorFrontend.hooks) { return; }
		elementorFrontend.hooks.addAction(
			'frontend/element_ready/mp_tabla_precios.default',
			function ($scope) { init($scope[0]); }
		);
	}

	if (window.elementorFrontend && elementorFrontend.hooks) {
		register();
	} else {
		window.addEventListener('elementor/frontend/init', register);
	}
})();
