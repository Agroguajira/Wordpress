<?php
/**
 * Plugin Name:       mp Imagen Descripción
 * Plugin URI:        https://github.com/Agroguajira/wordpress
 * Description:       Widget para Elementor: agrega imágenes con título y descripción dentro de la imagen (arriba, centro, abajo, izquierda, derecha), con múltiples diseños (mosaico, destacado, cuadrícula, masonry, carrusel), efectos y opciones de estilo.
 * Version:           1.5.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Agroindustriales de la Guajira
 * Author URI:        https://agroindustrialesdelaguajira.com/
 * Text Domain:       mp-imagen-descripcion
 * Domain Path:       /languages
 * Elementor tested up to: 3.25.0
 * Elementor Pro tested up to: 3.25.0
 * License:           GPL-2.0-or-later
 * Update URI:        https://github.com/Agroguajira/wordpress
 *
 * © mp Imagen Descripción · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

define( 'MPID_VERSION', '1.5.0' );
define( 'MPID_FILE', __FILE__ );
define( 'MPID_PATH', plugin_dir_path( __FILE__ ) );
define( 'MPID_URL', plugin_dir_url( __FILE__ ) );

/* Créditos, actualizaciones desde GitHub y panel en pestañas (familia Agroindustriales de la Guajira). */
require_once MPID_PATH . 'includes/familia.php';
require_once MPID_PATH . 'includes/panel.php';
MPID_Familia::iniciar(
	[
		'archivo'     => MPID_FILE,
		'version'     => MPID_VERSION,
		'nombre'      => 'mp Imagen Descripción',
		'zip'         => 'mp-imagen-descripcion',
		'pagina'      => 'mp-imagen-descripcion',
		'icono'       => 'dashicons-format-image',
		'posicion'    => 58.4,
		'descripcion' => 'Imágenes con título y descripción para Elementor: mosaico, destacado, cuadrícula, masonry y carrusel, con efectos y estilos.',
		'inicio'      => 'mpid_panel_inicio',
	]
);

final class MP_Imagen_Descripcion {

	const MIN_ELEMENTOR = '3.5.0';
	const MIN_PHP       = '7.4';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', [ $this, 'init' ] );
	}

	public function init() {
		load_plugin_textdomain( 'mp-imagen-descripcion', false, dirname( plugin_basename( MPID_FILE ) ) . '/languages' );

		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_missing_elementor' ] );
			return;
		}
		if ( ! version_compare( ELEMENTOR_VERSION, self::MIN_ELEMENTOR, '>=' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_elementor_version' ] );
			return;
		}
		if ( version_compare( PHP_VERSION, self::MIN_PHP, '<' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_php_version' ] );
			return;
		}

		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_styles' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_scripts' ] );
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'mp-widgets',
			[
				'title' => __( 'MP Widgets', 'mp-imagen-descripcion' ),
				'icon'  => 'eicon-image-box',
			]
		);
	}

	public function register_styles() {
		wp_register_style( 'mp-imagen-descripcion', MPID_URL . 'assets/css/mp-imagen-descripcion.css', [], MPID_VERSION );
	}

	public function register_scripts() {
		wp_register_script( 'mp-imagen-descripcion', MPID_URL . 'assets/js/mp-imagen-descripcion.js', [ 'jquery' ], MPID_VERSION, true );
	}

	public function register_widgets( $widgets_manager ) {
		require_once MPID_PATH . 'includes/class-mpid-widget.php';
		$widgets_manager->register( new \MPID_Widget() );
	}

	public function notice_missing_elementor() {
		$this->notice(
			sprintf(
				/* translators: 1: plugin name, 2: Elementor */
				esc_html__( '"%1$s" requiere que %2$s esté instalado y activado.', 'mp-imagen-descripcion' ),
				'<strong>mp Imagen Descripción</strong>',
				'<strong>Elementor</strong>'
			)
		);
	}

	public function notice_elementor_version() {
		$this->notice(
			sprintf(
				esc_html__( '"%1$s" requiere Elementor versión %2$s o superior.', 'mp-imagen-descripcion' ),
				'<strong>mp Imagen Descripción</strong>',
				self::MIN_ELEMENTOR
			)
		);
	}

	public function notice_php_version() {
		$this->notice(
			sprintf(
				esc_html__( '"%1$s" requiere PHP %2$s o superior.', 'mp-imagen-descripcion' ),
				'<strong>mp Imagen Descripción</strong>',
				self::MIN_PHP
			)
		);
	}

	private function notice( $message ) {
		echo '<div class="notice notice-warning is-dismissible"><p>' . wp_kses_post( $message ) . '</p></div>';
	}
}

MP_Imagen_Descripcion::instance();
