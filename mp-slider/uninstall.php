<?php
/**
 * Limpieza al desinstalar mp Slider.
 *
 * © mp Slider · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 *
 * @package mp-slider
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mp_slider_settings' );
