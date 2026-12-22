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

	/* ---------- Formulario de prueba gratis ---------- */
	function abrir(btn) {
		var wrap = btn.closest('.mpt-wrap');
		var dlg = wrap && wrap.querySelector('.mpt-modal');
		if (!dlg) { return; }
		var plan = btn.getAttribute('data-mpt-prueba') || '';
		dlg.querySelector('.mpt-m-plan').textContent = plan;
		dlg.querySelector('.mpt-m-insignia').hidden = !plan;
		dlg.querySelector('[name="plan"]').value = plan;
		dlg.querySelector('[name="ref"]').value = btn.getAttribute('data-mpt-ref') || '';
		dlg.querySelector('.mpt-m-form').hidden = false;
		dlg.querySelector('.mpt-m-listo').hidden = true;
		aviso(dlg, '');
		if (dlg.open) { return; }
		if (dlg.showModal) { dlg.showModal(); } else { dlg.setAttribute('open', ''); }
	}

	function cerrar(dlg) {
		if (dlg.close) { dlg.close(); } else { dlg.removeAttribute('open'); }
	}

	function aviso(dlg, texto) {
		var e = dlg.querySelector('.mpt-m-error');
		e.textContent = texto;
		e.hidden = !texto;
	}

	function bandera(sel) {
		var img = sel.parentNode.querySelector('img');
		var otro = sel.value === 'xx';
		img.hidden = otro;
		if (!otro) { img.src = img.getAttribute('data-base') + sel.value + '.png'; }
		sel.form.querySelector('[name="telefono"]').placeholder = otro ? 'Ej. +44 7400 123456' : (sel.value === 'co' ? 'Ej. 300 123 4567' : 'Número sin indicativo');
	}

	function enviar(form) {
		var dlg = form.closest('.mpt-modal');
		var btn = form.querySelector('.mpt-m-enviar');
		if (btn.disabled) { return; }
		var rotulo = btn.querySelector('span');
		var texto = rotulo.textContent;
		var falla = 'No pudimos enviar tu solicitud. Revisa tu conexión e inténtalo de nuevo.';
		btn.disabled = true;
		rotulo.textContent = 'Enviando…';
		aviso(dlg, '');
		fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (!j || !j.success) {
					aviso(dlg, (j && j.data && j.data.mensaje) || falla);
					return;
				}
				form.reset();
				bandera(form.querySelector('[name="pais"]'));
				form.hidden = true;
				var listo = dlg.querySelector('.mpt-m-listo');
				listo.hidden = false;
				listo.focus();
			})
			.catch(function () { aviso(dlg, falla); })
			.then(function () {
				btn.disabled = false;
				rotulo.textContent = texto;
			});
	}

	document.addEventListener('click', function (e) {
		if (!e.target.closest) { return; }
		var btn = e.target.closest('[data-mpt-prueba]');
		if (btn) {
			e.preventDefault();
			abrir(btn);
			return;
		}
		var dlg = e.target.closest('.mpt-modal');
		if (dlg && e.target.closest('[data-mpt-cerrar]')) { cerrar(dlg); }
	});
	// Clic en el fondo: se mira dónde empieza, para no cerrar al seleccionar texto.
	document.addEventListener('mousedown', function (e) {
		if (e.target.classList && e.target.classList.contains('mpt-modal')) { cerrar(e.target); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === ' ' && e.target.matches && e.target.matches('[data-mpt-prueba]')) {
			e.preventDefault();
			abrir(e.target);
		}
	});
	document.addEventListener('change', function (e) {
		if (e.target.matches && e.target.matches('.mpt-m-sel select')) { bandera(e.target); }
	});
	document.addEventListener('submit', function (e) {
		if (e.target.matches && e.target.matches('.mpt-m-form')) {
			e.preventDefault();
			enviar(e.target);
		}
	});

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
