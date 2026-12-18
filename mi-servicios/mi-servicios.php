<?php
/**
 * Plugin Name: MP Categorías
 * Description: Widget de Elementor "MP Categorías": tarjetas con imagen que cambia al pasar el cursor, enlace "Ver más", y bordes y sombras configurables.
 * Version: 1.0.1
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 * Author: Tu Nombre
 * License: GPL-2.0-or-later
 * Text Domain: mi-servicios
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Mi_Servicios {

	public static function init() {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'registrar_widget' ) );
		add_action( 'admin_notices', array( __CLASS__, 'aviso_elementor' ) );
	}

	public static function registrar_widget( $widgets_manager ) {
		require_once plugin_dir_path( __FILE__ ) . 'includes/widget-servicios.php';
		$widgets_manager->register( new Mi_Servicios_Widget() );
	}

	public static function aviso_elementor() {
		if ( did_action( 'elementor/loaded' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>MP Categorías</strong> necesita que el plugin Elementor esté instalado y activo.</p></div>';
	}
}

Mi_Servicios::init();
