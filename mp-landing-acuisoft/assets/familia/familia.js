/*!
 * Familia Agroindustriales de la Guajira · Panel y actualizaciones
 * © Agroindustriales de la Guajira · Todos los derechos reservados
 */
(function ($) {
	'use strict';

	$(function () {
		var cfg = window.agfFamilia || {};

		// Actualizar sin salir del panel, con barra de progreso.
		$('#agf-actualizar').on('click', function (e) {
			var $btn = $(this);
			if (!cfg.ajaxUrl) { return; } // Sin datos: se usa el enlace clásico de WordPress.
			e.preventDefault();
			if ($btn.hasClass('disabled')) { return; }

			var $p = $('#agf-progreso');
			var $txt = $p.find('.agf-progreso__texto');
			$btn.addClass('disabled').attr('aria-disabled', 'true');
			$('#agf-buscar').addClass('disabled');
			$p.removeClass('is-error is-done').prop('hidden', false);

			var guardia = function (ev) { ev.preventDefault(); ev.returnValue = ''; };
			window.addEventListener('beforeunload', guardia);

			function falla(msg) {
				window.removeEventListener('beforeunload', guardia);
				$p.addClass('is-error').find('.spinner').removeClass('is-active');
				$txt.text('No se pudo actualizar: ' + (msg || '') + ' Puedes intentarlo de nuevo o usar la página de actualizaciones de WordPress.');
				$btn.removeClass('disabled').removeAttr('aria-disabled');
				$('#agf-buscar').removeClass('disabled');
			}

			$.post(cfg.ajaxUrl, {
				action: 'update-plugin',
				plugin: $btn.data('plugin'),
				slug: $btn.data('slug'),
				_ajax_nonce: $btn.data('nonce')
			}).done(function (res) {
				if (res && res.success) {
					window.removeEventListener('beforeunload', guardia);
					$p.addClass('is-done').find('.spinner').removeClass('is-active');
					$txt.text('Actualización completada. Recargando el panel…');
					window.setTimeout(function () { window.location.href = $btn.data('listo'); }, 1200);
				} else {
					falla(res && res.data && (res.data.errorMessage || res.data.error) || '');
				}
			}).fail(function (xhr) {
				falla(xhr && xhr.status ? 'HTTP ' + xhr.status : '');
			});
		});

		// Quita los avisos de la dirección para que no se repitan al recargar.
		if (window.history && window.history.replaceState && /[?&](agf-(actualizado|buscado)|settings-updated)=/.test(window.location.search)) {
			var limpia = window.location.search.replace(/[?&](agf-(actualizado|buscado)|settings-updated)=[^&]*/g, '').replace(/^&/, '?');
			window.history.replaceState(null, '', window.location.pathname + limpia + window.location.hash);
		}

		// Pestañas del panel de la familia.
		var $panel = $('.agf-panel');
		var $tabs = $panel.find('[data-agf-tab]');
		var CLAVE = cfg.clave || 'agfPestana';
		if (!$tabs.length) { return; }

		function mostrar(id) {
			if (!$tabs.filter('[data-agf-tab="' + id + '"]').length) {
				id = $tabs.first().data('agfTab');
			}
			$tabs.removeClass('nav-tab-active').attr('aria-selected', 'false')
				.filter('[data-agf-tab="' + id + '"]').addClass('nav-tab-active').attr('aria-selected', 'true');
			$panel.find('[data-agf-panel]').each(function () {
				$(this).toggle($(this).data('agfPanel') === id);
			});
			try { window.sessionStorage.setItem(CLAVE, id); } catch (err) {}
		}

		$panel.addClass('agf-listo');
		$tabs.on('click', function (e) {
			e.preventDefault();
			var id = $(this).data('agfTab');
			mostrar(id);
			if (window.history && window.history.replaceState) {
				window.history.replaceState(null, '', '#' + id);
			}
		});
		$panel.on('click', 'a[href^="#"]', function (e) {
			var id = this.getAttribute('href').slice(1);
			if ($tabs.filter('[data-agf-tab="' + id + '"]').length && !$(this).is('[data-agf-tab]')) {
				e.preventDefault();
				$tabs.filter('[data-agf-tab="' + id + '"]').trigger('click');
			}
		});
		var inicio = (window.location.hash || '').replace('#', '');
		if (!inicio) {
			try { inicio = window.sessionStorage.getItem(CLAVE) || ''; } catch (err) {}
		}
		mostrar(inicio);
	});
})(jQuery);
