<?php
/**
 * Plugin Name:       mp Tabla de Precios
 * Plugin URI:        https://github.com/Agroguajira/wordpress
 * Description:       Widget para Elementor: tablas de precios con tantas columnas como quieras, colores por plan, selector de periodo (mensual, semestral y anual), efectos y muchas opciones de estilo.
 * Version:           1.14.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Agroindustriales de la Guajira
 * Author URI:        https://agroindustrialesdelaguajira.com/
 * Text Domain:       mp-tabla-de-precios
 * Elementor tested up to: 3.25.0
 * Elementor Pro tested up to: 3.25.0
 * License:           GPL-2.0-or-later
 * Update URI:        https://github.com/Agroguajira/wordpress
 *
 * © mp Tabla de Precios · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

define( 'MPTP_VERSION', '1.14.0' );
define( 'MPTP_FILE', __FILE__ );
define( 'MPTP_PATH', plugin_dir_path( __FILE__ ) );
define( 'MPTP_URL', plugin_dir_url( __FILE__ ) );

/* Créditos, actualizaciones desde GitHub y panel en pestañas (familia Agroindustriales de la Guajira). */
require_once MPTP_PATH . 'includes/familia.php';
require_once MPTP_PATH . 'includes/panel.php';
require_once MPTP_PATH . 'includes/prueba.php';
require_once MPTP_PATH . 'includes/qr.php';
MPTP_Familia::iniciar(
	[
		'archivo'     => MPTP_FILE,
		'version'     => MPTP_VERSION,
		'nombre'      => 'mp Tabla de Precios',
		'zip'         => 'mp-tabla-de-precios',
		'pagina'      => 'mp-tabla-de-precios',
		'posicion'    => 58.2,
		'descripcion' => 'Tablas de precios para Elementor: planes ilimitados, colores por plan, periodos mensual, semestral y anual, efectos y estilos.',
		'inicio'      => 'mptp_panel_inicio',
		'pestanas'    => [
			'pagos'  => [ 'dashicons-money-alt', 'Enlaces de pago', 'mptp_panel_pagos' ],
			'qr'     => [ 'dashicons-smartphone', 'Pago con QR', [ 'MPTP_QR', 'pestana' ] ],
			'prueba' => [ 'dashicons-email-alt', 'Prueba gratis', [ 'MPTP_Prueba', 'pestana' ] ],
		],
	]
);

/* Instalar una versión desde un .zip a mano: Plugins › Actualizar plugins MP. */
if ( is_admin() || wp_doing_ajax() ) {
	require_once MPTP_PATH . 'includes/mp-actualizar.php';
	mp_actualizable( [
		'carpeta'   => 'mp-tabla-de-precios',
		'archivo'   => MPTP_FILE,
		'nombre'    => 'mp Tabla de Precios',
		'version'   => MPTP_VERSION,
		'constante' => 'MPTP_VERSION',
		'dominio'   => 'mp-tabla-de-precios',
		'archivos'  => [ 'readme.txt', 'includes/class-mptp-widget.php', 'includes/mp-actualizar.php', 'includes/familia.php', 'includes/prueba.php', 'includes/qr.php', 'assets/css/mp-tabla-precios.css', 'assets/css/mp-pago-qr.css', 'assets/js/mp-tabla-precios.js', 'assets/js/mp-pago-qr.js', 'assets/js/qrcode.js' ],
	] );
}

final class MP_Tabla_Precios {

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
				'title' => __( 'MP Widgets', 'mp-tabla-de-precios' ),
				'icon'  => 'eicon-price-table',
			]
		);
	}

	public function register_styles() {
		wp_register_style( 'mp-tabla-precios', MPTP_URL . 'assets/css/mp-tabla-precios.css', [], MPTP_VERSION );
		wp_register_style( 'mp-pago-qr', MPTP_URL . 'assets/css/mp-pago-qr.css', [], MPTP_VERSION );
	}

	public function register_scripts() {
		wp_register_script( 'mp-tabla-precios', MPTP_URL . 'assets/js/mp-tabla-precios.js', [ 'jquery' ], MPTP_VERSION, true );
		wp_register_script( 'mp-pago-qr', MPTP_URL . 'assets/js/mp-pago-qr.js', [], MPTP_VERSION, true );
	}

	public function register_widgets( $widgets_manager ) {
		require_once MPTP_PATH . 'includes/class-mptp-widget.php';
		$widgets_manager->register( new \MPTP_Widget() );
	}

	public function notice_missing_elementor() {
		$this->notice(
			sprintf(
				/* translators: 1: plugin name, 2: Elementor */
				esc_html__( '"%1$s" requiere que %2$s esté instalado y activado.', 'mp-tabla-de-precios' ),
				'<strong>mp Tabla de Precios</strong>',
				'<strong>Elementor</strong>'
			)
		);
	}

	public function notice_elementor_version() {
		$this->notice(
			sprintf(
				esc_html__( '"%1$s" requiere Elementor versión %2$s o superior.', 'mp-tabla-de-precios' ),
				'<strong>mp Tabla de Precios</strong>',
				self::MIN_ELEMENTOR
			)
		);
	}

	public function notice_php_version() {
		$this->notice(
			sprintf(
				esc_html__( '"%1$s" requiere PHP %2$s o superior.', 'mp-tabla-de-precios' ),
				'<strong>mp Tabla de Precios</strong>',
				self::MIN_PHP
			)
		);
	}

	private function notice( $message ) {
		echo '<div class="notice notice-warning is-dismissible"><p>' . wp_kses_post( $message ) . '</p></div>';
	}
}

MP_Tabla_Precios::instance();
