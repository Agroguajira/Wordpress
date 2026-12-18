<?php
/**
 * Integración con Elementor.
 *
 * @package mp-slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MP_Slider_Elementor {

	const MIN_ELEMENTOR = '3.5.0';

	/** @var MP_Slider_Elementor|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_missing' ) );
			return;
		}
		if ( defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, self::MIN_ELEMENTOR, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_version' ) );
			return;
		}

		add_action( 'elementor/elements/categories_registered', array( $this, 'category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'widgets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'editor_styles' ) );
	}

	public function notice_missing() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'mp Slider necesita Elementor instalado y activo.', 'mp-slider' ) . '</p></div>';
	}

	public function notice_version() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		/* translators: %s: versión mínima */
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( sprintf( __( 'mp Slider necesita Elementor %s o superior.', 'mp-slider' ), self::MIN_ELEMENTOR ) ) . '</p></div>';
	}

	public function category( $elements_manager ) {
		$elements_manager->add_category(
			'mp-plugins',
			array(
				'title' => __( 'mp Plugins', 'mp-slider' ),
				'icon'  => 'fa fa-plug',
			)
		);
	}

	public function widgets( $widgets_manager ) {
		require_once MP_SLIDER_PATH . 'widgets/class-mp-slider-widget.php';
		$widgets_manager->register( new MP_Slider_Widget() );
	}

	public function register_assets() {
		wp_register_style( 'mp-slider', MP_SLIDER_URL . 'assets/css/mp-slider.css', array(), MP_SLIDER_VERSION );
		wp_register_script( 'mp-slider', MP_SLIDER_URL . 'assets/js/mp-slider.js', array(), MP_SLIDER_VERSION, true );
	}

	public function editor_styles() {
		wp_enqueue_style( 'mp-slider-admin', MP_SLIDER_URL . 'assets/css/mp-slider-admin.css', array(), MP_SLIDER_VERSION );
	}

	/**
	 * Convierte la configuración en el objeto que lee el JavaScript.
	 *
	 * @param array $s Configuración.
	 * @return array
	 */
	public static function js_config( $s ) {
		return array(
			'effect'        => (string) $s['effect'],
			'textAnimation' => (string) $s['text_animation'],
			'speed'         => (int) $s['speed'],
			'autoplay'      => (bool) $s['autoplay'],
			'delay'         => (int) $s['delay'],
			'pauseOnHover'  => (bool) $s['pause_on_hover'],
			'loop'          => (bool) $s['loop'],
			'arrows'        => (bool) $s['arrows'],
			'dots'          => (bool) $s['dots'],
			'progress'      => (bool) $s['progress'],
			'keyboard'      => (bool) $s['keyboard'],
			'swipe'         => (bool) $s['swipe'],
		);
	}
}
