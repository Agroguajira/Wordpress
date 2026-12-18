/*!
 * mp Slider · Panel de configuración
 * © mp Slider · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados
 */
(function ($) {
	'use strict';

	var MAP = {
		effect: 'effect',
		text_animation: 'textAnimation',
		speed: 'speed',
		autoplay: 'autoplay',
		delay: 'delay',
		pause_on_hover: 'pauseOnHover',
		loop: 'loop',
		arrows: 'arrows',
		dots: 'dots',
		progress: 'progress',
		keyboard: 'keyboard',
		swipe: 'swipe'
	};

	function readValue($input) {
		if ($input.is(':checkbox')) {
			return $input.is(':checked');
		}
		if ($input.attr('type') === 'number') {
			return parseInt($input.val(), 10) || 0;
		}
		return $input.val();
	}

	function refresh($input) {
		var el = document.getElementById('mp-preview');
		if (!el) { return; }
		var key = $input.data('mpKey');
		var val = readValue($input);

		if (key === 'accent_color') {
			el.style.setProperty('--mp-accent', val);
			return;
		}
		if (key === 'overlay') {
			el.classList.toggle('mp-no-overlay', !val);
			return;
		}
		if (key === 'overlay_color') {
			el.style.setProperty('--mp-overlay', val);
			return;
		}
		if (MAP[key] && el.mpSlider) {
			var opts = {};
			opts[MAP[key]] = val;
			el.mpSlider.update(opts);
			// Muestra el efecto elegido de inmediato.
			if (key === 'effect' || key === 'text_animation' || key === 'speed') {
				el.mpSlider.next();
			}
		}
	}

	$(function () {
		$('.mp-color').wpColorPicker({
			change: function (event, ui) {
				var $input = $(event.target);
				$input.val(ui.color.toString());
				refresh($input);
			}
		});

		$('.mp-admin').on('change input', '[data-mp-key]', function () {
			refresh($(this));
		});

		// Actualizar sin salir del panel.
		$('#mp-update-now').on('click', function (e) {
			var $btn = $(this);
			var cfg = window.mpSliderAdmin || {};
			var t = cfg.i18n || {};
			if (!cfg.ajaxUrl) { return; } // Sin datos: se usa el enlace clásico.
			e.preventDefault();
			if ($btn.hasClass('disabled')) { return; }

			var $progress = $('#mp-update-progress');
			var $text = $progress.find('.mp-update-progress__text');
			$btn.addClass('disabled').attr('aria-disabled', 'true');
			$('#mp-check-now').addClass('disabled');
			$progress.removeClass('is-error is-done').prop('hidden', false);

			var leaveGuard = function (ev) { ev.preventDefault(); ev.returnValue = ''; };
			window.addEventListener('beforeunload', leaveGuard);

			$.post(cfg.ajaxUrl, {
				action: 'update-plugin',
				plugin: $btn.data('plugin'),
				slug: $btn.data('slug'),
				_ajax_nonce: $btn.data('nonce')
			}).done(function (res) {
				window.removeEventListener('beforeunload', leaveGuard);
				if (res && res.success) {
					$progress.addClass('is-done').find('.spinner').removeClass('is-active');
					$text.text(t.done || 'OK');
					window.setTimeout(function () {
						window.location.href = $btn.data('done');
					}, 1200);
				} else {
					fail(res && res.data && (res.data.errorMessage || res.data.error) || '');
				}
			}).fail(function (xhr) {
				window.removeEventListener('beforeunload', leaveGuard);
				fail(xhr && xhr.status ? 'HTTP ' + xhr.status : '');
			});

			function fail(msg) {
				$progress.addClass('is-error').find('.spinner').removeClass('is-active');
				$text.text((t.failed || 'Error') + ' ' + msg + ' ' + (t.retry || ''));
				$btn.removeClass('disabled').removeAttr('aria-disabled');
				$('#mp-check-now').removeClass('disabled');
			}
		});

		// Quita los parámetros de aviso de la dirección para que no se repitan al recargar.
		if (window.history && window.history.replaceState && /[?&]mp-(updated|checked)=/.test(window.location.search)) {
			var clean = window.location.search.replace(/[?&]mp-(updated|checked)=[^&]*/g, '').replace(/^&/, '?');
			window.history.replaceState(null, '', window.location.pathname + clean + window.location.hash);
		}

		// Pestañas.
		var $admin = $('.mp-admin');
		var $tabs = $admin.find('[data-mp-tab]');
		var KEY = 'mpSliderTab';

		function showTab(id) {
			if (!$tabs.filter('[data-mp-tab="' + id + '"]').length) {
				id = $tabs.first().data('mpTab');
			}
			$tabs.removeClass('nav-tab-active').attr('aria-selected', 'false')
				.filter('[data-mp-tab="' + id + '"]').addClass('nav-tab-active').attr('aria-selected', 'true');
			$admin.find('[data-mp-panel]').each(function () {
				$(this).toggle($(this).data('mpPanel') === id);
			});
			// La pestaña Actualizaciones tiene su propio formulario.
			$admin.find('.mp-admin__grid').toggle(id !== 'actualizaciones');
			try { window.sessionStorage.setItem(KEY, id); } catch (e) {}
		}

		if ($tabs.length) {
			$admin.addClass('mp-tabs-ready');
			$tabs.on('click', function (e) {
				e.preventDefault();
				var id = $(this).data('mpTab');
				showTab(id);
				if (window.history && window.history.replaceState) {
					window.history.replaceState(null, '', '#' + id);
				}
			});
			var start = (window.location.hash || '').replace('#', '');
			if (!start) {
				try { start = window.sessionStorage.getItem(KEY) || ''; } catch (e) {}
			}
			showTab(start);
		}
	});
})(jQuery);
