<?php
/**
 * Plugin Name:       mp Categorías
 * Plugin URI:        https://github.com/Agroguajira/wordpress
 * Description:       Widget de Elementor "MP Categorías": tarjetas con imagen que cambia al pasar el cursor, enlace "Ver más", y bordes y sombras configurables.
 * Version:           1.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            Agroindustriales de la Guajira
 * Author URI:        https://agroindustrialesdelaguajira.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       mi-servicios
 * Update URI:        https://github.com/Agroguajira/wordpress
 *
 * © mp Categorías · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MPCAT_VERSION', '1.1.0' );
define( 'MPCAT_FILE', __FILE__ );

/* Créditos, actualizaciones desde GitHub y panel en pestañas (familia Agroindustriales de la Guajira). */
require_once plugin_dir_path( __FILE__ ) . 'includes/familia.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/panel.php';
MPCAT_Familia::iniciar(
	array(
		'archivo'     => MPCAT_FILE,
		'version'     => MPCAT_VERSION,
		'nombre'      => 'mp Categorías',
		'zip'         => 'mp-categorias',
		'pagina'      => 'mp-categorias',
		'icono'       => 'dashicons-screenoptions',
		'posicion'    => 58.3,
		'descripcion' => 'Tarjetas de categorías para Elementor: imagen que cambia al pasar el cursor, enlace «Ver más», bordes y sombras configurables.',
		'inicio'      => 'mpcat_panel_inicio',
	)
);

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
		echo '<div class="notice notice-warning"><p><strong>mp Categorías</strong> necesita que el plugin Elementor esté instalado y activo.</p></div>';
	}
}

Mi_Servicios::init();
