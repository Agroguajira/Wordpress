<?php
/**
 * Plugin Name:       mp Landing AcuiSoft
 * Plugin URI:        https://github.com/Agroguajira/wordpress
 * Description:       Dos widgets para Elementor: la página de presentación de AcuiSuite y la de AcuiSoft Fish (portada, herramientas o funciones, para quién es, asistente, cómo empezar y franja final), con textos, imágenes, colores y enlaces editables.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Agroindustriales de la Guajira
 * Author URI:        https://agroindustrialesdelaguajira.com/
 * Text Domain:       mp-landing-acuisoft
 * Domain Path:       /languages
 * Elementor tested up to: 4.4.4
 * Elementor Pro tested up to: 4.4.4
 * License:           GPL-2.0-or-later
 * Update URI:        https://github.com/Agroguajira/wordpress
 *
 * © mp Landing AcuiSoft · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

define( 'MPLAS_VERSION', '1.0.0' );
define( 'MPLAS_FILE', __FILE__ );
define( 'MPLAS_PATH', plugin_dir_path( __FILE__ ) );
define( 'MPLAS_URL', plugin_dir_url( __FILE__ ) );

/* Créditos, actualizaciones desde GitHub y panel en pestañas (familia Agroindustriales de la Guajira). */
require_once MPLAS_PATH . 'includes/familia.php';
require_once MPLAS_PATH . 'includes/panel.php';
MPLAS_Familia::iniciar(
	[
		'archivo'     => MPLAS_FILE,
		'version'     => MPLAS_VERSION,
		'nombre'      => 'mp Landing AcuiSoft',
		'zip'         => 'mp-landing-acuisoft',
		'pagina'      => 'mp-landing-acuisoft',
		'posicion'    => 58.46,
		'descripcion' => 'Páginas de presentación de AcuiSuite y de AcuiSoft Fish para Elementor, con todo editable.',
		'inicio'      => 'mplas_panel_inicio',
	]
);

final class MP_Landing_AcuiSoft {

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
		load_plugin_textdomain( 'mp-landing-acuisoft', false, dirname( plugin_basename( MPLAS_FILE ) ) . '/languages' );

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
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'mp-widgets',
			[
				'title' => __( 'MP Widgets', 'mp-landing-acuisoft' ),
				'icon'  => 'eicon-image-box',
			]
		);
	}

	public function register_styles() {
		wp_register_style( 'mp-landing-acuisoft', MPLAS_URL . 'assets/css/mp-landing-acuisoft.css', [], MPLAS_VERSION );
	}

	public function register_widgets( $widgets_manager ) {
		require_once MPLAS_PATH . 'includes/iconos.php';
		require_once MPLAS_PATH . 'includes/class-mplas-widget.php';
		require_once MPLAS_PATH . 'includes/class-mplas-fish-widget.php';
		$widgets_manager->register( new \MPLAS_Widget() );
		$widgets_manager->register( new \MPLAS_Fish_Widget() );
	}

	public function notice_missing_elementor() {
		$this->notice(
			sprintf(
				/* translators: 1: plugin name, 2: Elementor */
				esc_html__( '"%1$s" requiere que %2$s esté instalado y activado.', 'mp-landing-acuisoft' ),
				'<strong>mp Landing AcuiSoft</strong>',
				'<strong>Elementor</strong>'
			)
		);
	}

	public function notice_elementor_version() {
		$this->notice(
			sprintf(
				esc_html__( '"%1$s" requiere Elementor versión %2$s o superior.', 'mp-landing-acuisoft' ),
				'<strong>mp Landing AcuiSoft</strong>',
				self::MIN_ELEMENTOR
			)
		);
	}

	public function notice_php_version() {
		$this->notice(
			sprintf(
				esc_html__( '"%1$s" requiere PHP %2$s o superior.', 'mp-landing-acuisoft' ),
				'<strong>mp Landing AcuiSoft</strong>',
				self::MIN_PHP
			)
		);
	}

	private function notice( $message ) {
		echo '<div class="notice notice-warning is-dismissible"><p>' . wp_kses_post( $message ) . '</p></div>';
	}
}

MP_Landing_AcuiSoft::instance();
