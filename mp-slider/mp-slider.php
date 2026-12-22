<?php
/**
 * Plugin Name:       mp Slider
 * Plugin URI:        https://agroindustrialesdelaguajira.com/
 * Description:       Slider para Elementor con múltiples efectos de transición (fade, slide, zoom, flip, cubo, cortina, círculo, desenfoque, Ken Burns, parallax y aleatorio) y panel de configuración global. Desarrollado por Agroindustriales de la Guajira.
 * Version:           1.9.7
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Agroindustriales de la Guajira
 * Author URI:        https://agroindustrialesdelaguajira.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mp-slider
 * Domain Path:       /languages
 * Elementor tested up to: 3.30
 * Update URI:        https://github.com/Agroguajira/wordpress
 *
 * © mp Slider · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MP_SLIDER_VERSION', '1.9.7' );
define( 'MP_SLIDER_FILE', __FILE__ );
define( 'MP_SLIDER_PATH', plugin_dir_path( __FILE__ ) );
define( 'MP_SLIDER_URL', plugin_dir_url( __FILE__ ) );
define( 'MP_SLIDER_OPTION', 'mp_slider_settings' );

require_once MP_SLIDER_PATH . 'includes/familia-menu.php';
require_once MP_SLIDER_PATH . 'includes/class-mp-slider-settings.php';
require_once MP_SLIDER_PATH . 'includes/class-mp-slider-credits.php';
require_once MP_SLIDER_PATH . 'includes/class-mp-slider-admin.php';
require_once MP_SLIDER_PATH . 'includes/class-mp-slider-elementor.php';
require_once MP_SLIDER_PATH . 'includes/class-mp-slider-updater.php';

/**
 * Arranque del plugin.
 */
function mp_slider_init() {
	load_plugin_textdomain( 'mp-slider', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	MP_Slider_Admin::instance();
	MP_Slider_Updater::instance();
	MP_Slider_Elementor::instance();
}
add_action( 'plugins_loaded', 'mp_slider_init' );

/**
 * Guarda los valores por defecto al activar.
 */
function mp_slider_activate() {
	if ( false === get_option( MP_SLIDER_OPTION ) ) {
		add_option( MP_SLIDER_OPTION, MP_Slider_Settings::defaults() );
	}
}
register_activation_hook( __FILE__, 'mp_slider_activate' );
