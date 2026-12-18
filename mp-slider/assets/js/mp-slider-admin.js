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
	});
})(jQuery);
