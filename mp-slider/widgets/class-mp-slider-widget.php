<?php
/**
 * Widget mp Slider para Elementor.
 *
 * @package mp-slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Widget_Base;

class MP_Slider_Widget extends Widget_Base {

	public function get_name() {
		return 'mp-slider';
	}

	public function get_title() {
		return __( 'mp Slider', 'mp-slider' );
	}

	public function get_icon() {
		return 'eicon-slides';
	}

	public function get_categories() {
		return array( 'mp-plugins' );
	}

	public function get_keywords() {
		return array( 'slider', 'slides', 'carrusel', 'carousel', 'mp' );
	}

	public function get_style_depends() {
		return array( 'mp-slider' );
	}

	public function get_script_depends() {
		return array( 'mp-slider' );
	}

	/**
	 * Opciones Sí / No / Global.
	 */
	private function tri_options() {
		return array(
			'global' => __( 'Usar configuración global', 'mp-slider' ),
			'yes'    => __( 'Sí', 'mp-slider' ),
			'no'     => __( 'No', 'mp-slider' ),
		);
	}

	protected function register_controls() {
		$g = MP_Slider_Settings::get();

		/* ---------------- Diapositivas ---------------- */
		$this->start_controls_section( 'section_slides', array( 'label' => __( 'Diapositivas', 'mp-slider' ) ) );

		$repeater = new Repeater();

		$repeater->add_control(
			'image',
			array(
				'label'       => __( 'Imagen horizontal (PC y tablet horizontal)', 'mp-slider' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
			)
		);
		$repeater->add_control(
			'image_portrait',
			array(
				'label'       => __( 'Imagen vertical (celular y tablet vertical)', 'mp-slider' ),
				'type'        => Controls_Manager::MEDIA,
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'description' => __( 'Opcional. Si la dejas vacía se usa la imagen horizontal.', 'mp-slider' ),
			)
		);
		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Título', 'mp-slider' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Título de la diapositiva', 'mp-slider' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'description',
			array(
				'label'   => __( 'Descripción', 'mp-slider' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Describe aquí el contenido de esta diapositiva.', 'mp-slider' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'button_text',
			array(
				'label'   => __( 'Texto del botón', 'mp-slider' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Ver más', 'mp-slider' ),
			)
		);
		$repeater->add_control(
			'link',
			array(
				'label'       => __( 'Enlace', 'mp-slider' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$repeater->add_control(
			'slide_effect',
			array(
				'label'       => __( 'Efecto de esta diapositiva', 'mp-slider' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array( '' => __( 'El del slider', 'mp-slider' ) ) + MP_Slider_Settings::effects(),
				'description' => __( 'Efecto usado al entrar a esta diapositiva.', 'mp-slider' ),
			)
		);

		$this->add_control(
			'slides',
			array(
				'label'       => __( 'Diapositivas', 'mp-slider' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ title }}}',
				'default'     => array(
					array( 'title' => __( 'Primera diapositiva', 'mp-slider' ) ),
					array( 'title' => __( 'Segunda diapositiva', 'mp-slider' ) ),
					array( 'title' => __( 'Tercera diapositiva', 'mp-slider' ) ),
				),
			)
		);

		$this->end_controls_section();

		/* ---------------- Efectos y reproducción ---------------- */
		$this->start_controls_section( 'section_settings', array( 'label' => __( 'Efectos y reproducción', 'mp-slider' ) ) );

		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Efecto de transición', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'global',
				'options' => array( 'global' => __( 'Usar configuración global', 'mp-slider' ) ) + MP_Slider_Settings::effects(),
			)
		);
		$this->add_control(
			'text_animation',
			array(
				'label'   => __( 'Animación del texto', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'global',
				'options' => array( 'global' => __( 'Usar configuración global', 'mp-slider' ) ) + MP_Slider_Settings::text_animations(),
			)
		);
		$this->add_control(
			'speed',
			array(
				'label'       => __( 'Duración de la transición (ms)', 'mp-slider' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 100,
				'max'         => 5000,
				'step'        => 50,
				/* translators: %d: valor global */
				'placeholder' => (string) $g['speed'],
				'description' => __( 'Vacío = configuración global.', 'mp-slider' ),
			)
		);

		$descriptions = array(
			'pause_on_hover' => __( 'Elige «No» para que el banner siga pasando aunque el cursor esté encima.', 'mp-slider' ),
		);
		foreach ( array(
			'autoplay'       => __( 'Reproducción automática', 'mp-slider' ),
			'pause_on_hover' => __( 'Pausar con el cursor encima', 'mp-slider' ),
			'loop'           => __( 'Repetir en bucle', 'mp-slider' ),
		) as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'       => $label,
					'type'        => Controls_Manager::SELECT,
					'default'     => 'global',
					'options'     => $this->tri_options(),
					'description' => isset( $descriptions[ $key ] ) ? $descriptions[ $key ] : '',
				)
			);
		}

		$this->add_control(
			'delay',
			array(
				'label'       => __( 'Tiempo entre diapositivas (ms)', 'mp-slider' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1000,
				'max'         => 60000,
				'step'        => 500,
				'placeholder' => (string) $g['delay'],
				'description' => __( 'Vacío = configuración global.', 'mp-slider' ),
			)
		);

		$this->add_control( 'heading_nav', array( 'label' => __( 'Navegación', 'mp-slider' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'nav_hint',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'El diseño, la posición, el tamaño y los efectos de flechas, paginación y barra de progreso están en la pestaña <b>Estilo</b>.', 'mp-slider' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		foreach ( array(
			'arrows'   => __( 'Flechas', 'mp-slider' ),
			'dots'     => __( 'Puntos', 'mp-slider' ),
			'progress' => __( 'Barra de progreso', 'mp-slider' ),
			'keyboard' => __( 'Teclado', 'mp-slider' ),
			'swipe'    => __( 'Deslizar (táctil / ratón)', 'mp-slider' ),
		) as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'   => $label,
					'type'    => Controls_Manager::SELECT,
					'default' => 'global',
					'options' => $this->tri_options(),
				)
			);
		}

		$this->end_controls_section();

		/* ---------------- Contenido visible ---------------- */
		$this->start_controls_section( 'section_visibility', array( 'label' => __( 'Contenido visible', 'mp-slider' ) ) );
		$this->add_control(
			'caption_position',
			array(
				'label'       => __( 'Ubicación del texto', 'mp-slider' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'overlay',
				'options'     => array(
					'overlay' => __( 'Sobre la imagen', 'mp-slider' ),
					'below'   => __( 'En una franja debajo de la imagen', 'mp-slider' ),
				),
				'description' => __( 'Con la franja, el título, la descripción y el botón no tapan la imagen. Ajusta la franja en Estilo › Franja inferior.', 'mp-slider' ),
			)
		);
		foreach ( array(
			'show_title'  => __( 'Mostrar título', 'mp-slider' ),
			'show_desc'   => __( 'Mostrar descripción', 'mp-slider' ),
			'show_button' => __( 'Mostrar botón', 'mp-slider' ),
		) as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'label_on'     => __( 'Sí', 'mp-slider' ),
					'label_off'    => __( 'No', 'mp-slider' ),
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}
		$this->add_control(
			'slide_link_whole',
			array(
				'label'        => __( 'Toda la diapositiva es enlace', 'mp-slider' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Sí', 'mp-slider' ),
				'label_off'    => __( 'No', 'mp-slider' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Útil cuando ocultas el botón: un clic en la imagen abre el enlace de la diapositiva.', 'mp-slider' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Créditos (panel del editor) ---------------- */
		$this->start_controls_section( 'section_credits', array( 'label' => __( 'Créditos', 'mp-slider' ) ) );
		$this->add_control(
			'credits_info',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => MP_Slider_Credits::html( 'editor' ),
				'content_classes' => 'mp-credits-editor',
			)
		);
		$this->end_controls_section();

		/* ---------------- Estilo: slider ---------------- */
		$this->start_controls_section( 'style_slider', array( 'label' => __( 'Slider', 'mp-slider' ), 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->add_control(
			'height_mode',
			array(
				'label'       => __( 'Altura', 'mp-slider' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'fixed',
				'options'     => array(
					'fixed' => __( 'Fija', 'mp-slider' ),
					'auto'  => __( 'Automática según la imagen', 'mp-slider' ),
				),
				'description' => __( 'Automática: el slider toma la proporción de la primera imagen en todos los dispositivos, sin franjas.', 'mp-slider' ),
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Altura fija', 'mp-slider' ),
				'condition'  => array( 'height_mode' => 'fixed' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 10, 'max' => 1200 ),
					'vh' => array( 'min' => 10, 'max' => 100 ),
				),
				'selectors'  => array( '{{WRAPPER}} .mp-slider' => '--mp-height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'border_radius',
			array(
				'label'      => __( 'Radio del borde', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'overlay',
			array(
				'label'   => __( 'Capa oscura sobre la imagen', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'global',
				'options' => $this->tri_options(),
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Color de la capa', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slider' => '--mp-overlay: {{VALUE}};' ),
				'condition' => array( 'overlay!' => 'no' ),
			)
		);
		$this->add_control(
			'accent_color',
			array(
				'label'     => __( 'Color de acento', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slider' => '--mp-accent: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Ajuste de imagen', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cover',
				'options' => array(
					'cover'   => __( 'Cubrir', 'mp-slider' ),
					'contain' => __( 'Contener', 'mp-slider' ),
					'auto'    => __( 'Original', 'mp-slider' ),
				),
				'selectors' => array( '{{WRAPPER}} .mp-slide__bg' => 'background-size: {{VALUE}};' ),
				'condition' => array( 'height_mode' => 'fixed' ),
			)
		);

		$this->end_controls_section();

		/* ---------------- Estilo: franja inferior ---------------- */
		$this->start_controls_section(
			'style_band',
			array(
				'label'     => __( 'Franja inferior', 'mp-slider' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'caption_position' => 'below' ),
			)
		);
		$this->add_responsive_control(
			'band_height',
			array(
				'label'      => __( 'Alto de la franja', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 30, 'max' => 400 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider' => '--mp-band-h: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'band_bg',
			array(
				'label'     => __( 'Color de fondo', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slider' => '--mp-band-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'band_border_width',
			array(
				'label'     => __( 'Borde superior (grosor)', 'mp-slider' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'selectors' => array( '{{WRAPPER}} .mp-slider' => '--mp-band-border-w: {{SIZE}}px;' ),
			)
		);
		$this->add_control(
			'band_border_color',
			array(
				'label'     => __( 'Borde superior (color)', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slider' => '--mp-band-border-c: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'band_bottom_border_width',
			array(
				'label'     => __( 'Borde inferior (grosor)', 'mp-slider' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 20 ) ),
				'selectors' => array( '{{WRAPPER}} .mp-slider' => '--mp-band-bborder-w: {{SIZE}}px;' ),
			)
		);
		$this->add_control(
			'band_bottom_border_color',
			array(
				'label'     => __( 'Borde inferior (color)', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slider' => '--mp-band-bborder-c: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'band_padding',
			array(
				'label'      => __( 'Relleno', 'mp-slider' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .mp-caption-below .mp-slide__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Estilo: contenido ---------------- */
		$this->start_controls_section( 'style_content', array( 'label' => __( 'Contenido', 'mp-slider' ), 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->add_control(
			'align',
			array(
				'label'   => __( 'Alineación horizontal', 'mp-slider' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'center',
				'options' => array(
					'left'   => array( 'title' => __( 'Izquierda', 'mp-slider' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => __( 'Centro', 'mp-slider' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => __( 'Derecha', 'mp-slider' ), 'icon' => 'eicon-text-align-right' ),
				),
			)
		);
		$this->add_control(
			'valign',
			array(
				'label'   => __( 'Alineación vertical', 'mp-slider' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'middle',
				'options' => array(
					'top'    => array( 'title' => __( 'Arriba', 'mp-slider' ), 'icon' => 'eicon-v-align-top' ),
					'middle' => array( 'title' => __( 'Centro', 'mp-slider' ), 'icon' => 'eicon-v-align-middle' ),
					'bottom' => array( 'title' => __( 'Abajo', 'mp-slider' ), 'icon' => 'eicon-v-align-bottom' ),
				),
			)
		);
		$this->add_responsive_control(
			'content_width',
			array(
				'label'      => __( 'Ancho del contenido', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 200, 'max' => 1400 ),
					'%'  => array( 'min' => 10, 'max' => 100 ),
				),
				'selectors'  => array( '{{WRAPPER}} .mp-slide__inner' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'content_padding',
			array(
				'label'      => __( 'Relleno', 'mp-slider' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .mp-slide__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control( 'heading_title', array( 'label' => __( 'Título', 'mp-slider' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Color', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slide__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'title_typo', 'selector' => '{{WRAPPER}} .mp-slide__title' ) );

		$this->add_control( 'heading_desc', array( 'label' => __( 'Descripción', 'mp-slider' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'desc_color',
			array(
				'label'     => __( 'Color', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slide__desc' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'desc_typo', 'selector' => '{{WRAPPER}} .mp-slide__desc' ) );

		$this->add_control( 'heading_button', array( 'label' => __( 'Botón', 'mp-slider' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Color del texto', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slide__button' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Color de fondo', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slide__button' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'button_typo', 'selector' => '{{WRAPPER}} .mp-slide__button' ) );
		$this->add_control(
			'button_radius',
			array(
				'label'      => __( 'Radio del borde', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slide__button' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		$this->register_nav_style_controls();
	}

	/**
	 * Controles de estilo de flechas, paginación y barra de progreso.
	 */
	private function register_nav_style_controls() {
		/* ---------------- Estilo: flechas ---------------- */
		$this->start_controls_section( 'style_arrows', array( 'label' => __( 'Flechas', 'mp-slider' ), 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->add_control( 'heading_arrows_layout', array( 'label' => __( 'Diseño y ubicación', 'mp-slider' ), 'type' => Controls_Manager::HEADING ) );
		$this->add_control(
			'arrow_icon',
			array(
				'label'   => __( 'Icono', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'chevron',
				'options' => array(
					'chevron' => __( 'Chevron', 'mp-slider' ),
					'thin'    => __( 'Chevron fino', 'mp-slider' ),
					'arrow'   => __( 'Flecha', 'mp-slider' ),
					'long'    => __( 'Flecha larga', 'mp-slider' ),
					'caret'   => __( 'Triángulo', 'mp-slider' ),
					'double'  => __( 'Doble chevron', 'mp-slider' ),
				),
			)
		);
		$this->add_control(
			'arrow_shape',
			array(
				'label'   => __( 'Forma', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'circle',
				'options' => array(
					'circle'  => __( 'Círculo', 'mp-slider' ),
					'rounded' => __( 'Cuadrado redondeado', 'mp-slider' ),
					'square'  => __( 'Cuadrado', 'mp-slider' ),
					'none'    => __( 'Solo icono', 'mp-slider' ),
				),
			)
		);
		$this->add_control(
			'arrow_position',
			array(
				'label'   => __( 'Posición', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'sides',
				'options' => array(
					'sides'         => __( 'A los lados, centradas', 'mp-slider' ),
					'sides-bottom'  => __( 'A los lados, abajo', 'mp-slider' ),
					'bottom-left'   => __( 'Juntas abajo a la izquierda', 'mp-slider' ),
					'bottom-center' => __( 'Juntas abajo al centro', 'mp-slider' ),
					'bottom-right'  => __( 'Juntas abajo a la derecha', 'mp-slider' ),
					'top-right'     => __( 'Juntas arriba a la derecha', 'mp-slider' ),
				),
			)
		);
		$this->add_control(
			'arrow_hover',
			array(
				'label'        => __( 'Mostrar solo al pasar el ratón', 'mp-slider' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);
		$this->add_responsive_control(
			'arrow_display',
			array(
				'label'     => __( 'Visibles en este dispositivo', 'mp-slider' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'flex',
				'options'   => array(
					'flex' => __( 'Sí', 'mp-slider' ),
					'none' => __( 'No', 'mp-slider' ),
				),
				'selectors' => array( '{{WRAPPER}} .mp-slider__arrow' => 'display: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'arrow_y',
			array(
				'label'      => __( 'Mover vertical (Y)', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => -400, 'max' => 400 ),
					'%'  => array( 'min' => -50, 'max' => 50 ),
				),
				'selectors'  => array( '{{WRAPPER}} .mp-slider' => '--mp-arrow-y: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control( 'heading_arrow_sizes', array( 'label' => __( 'Tamaños y colores', 'mp-slider' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );

		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Tamaño del botón', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 20, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider' => '--mp-arrow-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'arrow_icon_size',
			array(
				'label'      => __( 'Tamaño del icono', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider' => '--mp-arrow-icon: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'arrow_offset',
			array(
				'label'      => __( 'Distancia al borde', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => -60, 'max' => 200 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider' => '--mp-arrow-offset: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'arrow_gap',
			array(
				'label'      => __( 'Separación entre flechas juntas', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider' => '--mp-arrow-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'arrow_stroke',
			array(
				'label'     => __( 'Grosor del icono', 'mp-slider' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 5, 'step' => 0.5 ) ),
				'selectors' => array( '{{WRAPPER}} .mp-slider__arrow svg' => 'stroke-width: {{SIZE}};' ),
			)
		);
		$this->add_control(
			'arrow_radius',
			array(
				'label'      => __( 'Radio del borde', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider__arrow' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'arrow_border_width',
			array(
				'label'     => __( 'Grosor del borde', 'mp-slider' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 6 ) ),
				'selectors' => array( '{{WRAPPER}} .mp-slider__arrow' => 'border-style: solid; border-width: {{SIZE}}px;' ),
			)
		);

		$this->start_controls_tabs( 'arrow_colors' );
		foreach ( array(
			'normal' => array( __( 'Normal', 'mp-slider' ), '{{WRAPPER}} .mp-slider__arrow' ),
			'hover'  => array( __( 'Al pasar el ratón', 'mp-slider' ), '{{WRAPPER}} .mp-slider__arrow:hover, {{WRAPPER}} .mp-slider__arrow:focus-visible' ),
		) as $state => $def ) {
			$this->start_controls_tab( 'arrow_tab_' . $state, array( 'label' => $def[0] ) );
			$this->add_control(
				'arrow_color_' . $state,
				array(
					'label'     => __( 'Color del icono', 'mp-slider' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $def[1] => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'arrow_bg_' . $state,
				array(
					'label'     => __( 'Color de fondo', 'mp-slider' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $def[1] => 'background-color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'arrow_opacity_' . $state,
				array(
					'label'      => __( 'Opacidad (%)', 'mp-slider' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( '%' ),
					'range'      => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
					'default'    => array( 'unit' => '%' ),
					'selectors'  => array( $def[1] => 'opacity: calc({{SIZE}} / 100);' ),
				)
			);
			$this->add_control(
				'arrow_border_' . $state,
				array(
					'label'     => __( 'Color del borde', 'mp-slider' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $def[1] => 'border-color: {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ---------------- Estilo: paginación ---------------- */
		$this->start_controls_section( 'style_pagination', array( 'label' => __( 'Paginación', 'mp-slider' ), 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->add_control( 'heading_pag_layout', array( 'label' => __( 'Tipo y ubicación', 'mp-slider' ), 'type' => Controls_Manager::HEADING ) );
		$this->add_control(
			'pagination_type',
			array(
				'label'   => __( 'Tipo', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'dots',
				'options' => array(
					'dots'       => __( 'Puntos', 'mp-slider' ),
					'lines'      => __( 'Líneas', 'mp-slider' ),
					'numbers'    => __( 'Números', 'mp-slider' ),
					'fraction'   => __( 'Fracción (1 / 5)', 'mp-slider' ),
					'thumbnails' => __( 'Miniaturas', 'mp-slider' ),
				),
			)
		);
		$this->add_control(
			'dots_style',
			array(
				'label'     => __( 'Estilo de los puntos', 'mp-slider' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'pill',
				'options'   => array(
					'pill'   => __( 'Activo alargado', 'mp-slider' ),
					'circle' => __( 'Círculo relleno', 'mp-slider' ),
					'ring'   => __( 'Anillo', 'mp-slider' ),
					'square' => __( 'Cuadrado', 'mp-slider' ),
					'scale'  => __( 'Activo más grande', 'mp-slider' ),
				),
				'condition' => array( 'pagination_type' => 'dots' ),
			)
		);
		$this->add_control(
			'pagination_position',
			array(
				'label'   => __( 'Posición', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bottom-center',
				'options' => array(
					'bottom-center' => __( 'Abajo al centro', 'mp-slider' ),
					'bottom-left'   => __( 'Abajo a la izquierda', 'mp-slider' ),
					'bottom-right'  => __( 'Abajo a la derecha', 'mp-slider' ),
					'top-center'    => __( 'Arriba al centro', 'mp-slider' ),
					'top-left'      => __( 'Arriba a la izquierda', 'mp-slider' ),
					'top-right'     => __( 'Arriba a la derecha', 'mp-slider' ),
					'left'          => __( 'Izquierda (vertical)', 'mp-slider' ),
					'right'         => __( 'Derecha (vertical)', 'mp-slider' ),
					'band'          => __( 'En la franja inferior (debajo del texto)', 'mp-slider' ),
					'below'         => __( 'Debajo del slider', 'mp-slider' ),
				),
			)
		);
		$this->add_responsive_control(
			'pagination_display',
			array(
				'label'     => __( 'Visible en este dispositivo', 'mp-slider' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'flex',
				'options'   => array(
					'flex' => __( 'Sí', 'mp-slider' ),
					'none' => __( 'No', 'mp-slider' ),
				),
				'selectors' => array( '{{WRAPPER}} .mp-pagination' => 'display: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'pagination_x',
			array(
				'label'      => __( 'Mover horizontal (X)', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => -600, 'max' => 600 ),
					'%'  => array( 'min' => -50, 'max' => 50 ),
				),
				'selectors'  => array( '{{WRAPPER}} .mp-pagination' => '--mp-pag-x: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'pagination_y',
			array(
				'label'      => __( 'Mover vertical (Y)', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => -400, 'max' => 400 ),
					'%'  => array( 'min' => -50, 'max' => 50 ),
				),
				'selectors'  => array( '{{WRAPPER}} .mp-pagination' => '--mp-pag-y: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'pagination_scale',
			array(
				'label'     => __( 'Escala general', 'mp-slider' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.5, 'max' => 3, 'step' => 0.05 ) ),
				'selectors' => array( '{{WRAPPER}} .mp-pagination' => '--mp-pag-scale: {{SIZE}};' ),
			)
		);

		$this->add_control( 'heading_pag_effects', array( 'label' => __( 'Efectos', 'mp-slider' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'pagination_anim',
			array(
				'label'   => __( 'Efecto del activo', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'   => __( 'Ninguno', 'mp-slider' ),
					'fill'   => __( 'Se llena con el tiempo', 'mp-slider' ),
					'pulse'  => __( 'Pulso', 'mp-slider' ),
					'glow'   => __( 'Brillo', 'mp-slider' ),
					'morph'  => __( 'Rombo (gira)', 'mp-slider' ),
					'bounce' => __( 'Rebote', 'mp-slider' ),
					'ring'   => __( 'Anillo exterior', 'mp-slider' ),
				),
				'description' => __( '«Se llena con el tiempo» muestra cuánto falta para la siguiente diapositiva (con reproducción automática).', 'mp-slider' ),
			)
		);
		$this->add_control(
			'pagination_hover',
			array(
				'label'   => __( 'Efecto al pasar el ratón', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'  => __( 'Ninguno', 'mp-slider' ),
					'grow'  => __( 'Crecer', 'mp-slider' ),
					'lift'  => __( 'Elevar', 'mp-slider' ),
					'fade'  => __( 'Resaltar (los demás se atenúan)', 'mp-slider' ),
				),
			)
		);
		$this->add_control(
			'pagination_speed',
			array(
				'label'     => __( 'Velocidad de la animación (ms)', 'mp-slider' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 1500, 'step' => 50 ) ),
				'selectors' => array( '{{WRAPPER}} .mp-pagination' => '--mp-dot-speed: {{SIZE}}ms;' ),
			)
		);
		$this->add_responsive_control(
			'pagination_opacity',
			array(
				'label'      => __( 'Opacidad general (%)', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => '%' ),
				'selectors'  => array( '{{WRAPPER}} .mp-pagination' => 'opacity: calc({{SIZE}} / 100);' ),
			)
		);
		$this->add_control(
			'pagination_inactive_opacity',
			array(
				'label'      => __( 'Opacidad de los inactivos (%)', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => '%' ),
				'selectors'  => array( '{{WRAPPER}} .mp-pagination' => '--mp-dot-opacity: calc({{SIZE}} / 100);' ),
			)
		);
		$this->add_control(
			'pagination_active_opacity',
			array(
				'label'      => __( 'Opacidad del activo (%)', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => '%' ),
				'selectors'  => array( '{{WRAPPER}} .mp-pagination' => '--mp-dot-active-opacity: calc({{SIZE}} / 100);' ),
			)
		);

		$this->add_control( 'heading_pag_sizes', array( 'label' => __( 'Tamaños y distancias', 'mp-slider' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );

		$this->add_responsive_control(
			'dot_size',
			array(
				'label'      => __( 'Tamaño', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider, {{WRAPPER}} .mp-pagination' => '--mp-dot-size: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'pagination_type' => array( 'dots', 'lines', 'numbers' ) ),
			)
		);
		$this->add_responsive_control(
			'dot_active_width',
			array(
				'label'      => __( 'Ancho del activo', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 4, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider, {{WRAPPER}} .mp-pagination' => '--mp-dot-active-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'pagination_type' => array( 'dots', 'lines' ) ),
			)
		);
		$this->add_responsive_control(
			'line_width',
			array(
				'label'      => __( 'Largo de cada línea', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 160 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider, {{WRAPPER}} .mp-pagination' => '--mp-line-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'pagination_type' => 'lines' ),
			)
		);
		$this->add_responsive_control(
			'thumb_width',
			array(
				'label'      => __( 'Ancho de las miniaturas', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 30, 'max' => 240 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider, {{WRAPPER}} .mp-pagination' => '--mp-thumb-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'pagination_type' => 'thumbnails' ),
			)
		);
		$this->add_responsive_control(
			'dot_gap',
			array(
				'label'      => __( 'Separación', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider, {{WRAPPER}} .mp-pagination' => '--mp-dot-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'pagination_offset',
			array(
				'label'      => __( 'Distancia al borde', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 150 ) ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider, {{WRAPPER}} .mp-pagination' => '--mp-pag-offset: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'pagination_typo',
				'selector'  => '{{WRAPPER}} .mp-pagination--numbers .mp-pagination__item, {{WRAPPER}} .mp-pagination__fraction',
				'condition' => array( 'pagination_type' => array( 'numbers', 'fraction' ) ),
			)
		);

		$this->start_controls_tabs( 'dot_colors' );
		foreach ( array(
			'normal' => __( 'Normal', 'mp-slider' ),
			'hover'  => __( 'Al pasar el ratón', 'mp-slider' ),
			'active' => __( 'Activo', 'mp-slider' ),
		) as $state => $label ) {
			$this->start_controls_tab( 'dot_tab_' . $state, array( 'label' => $label ) );
			$this->add_control(
				'dot_color_' . $state,
				array(
					'label'     => __( 'Color', 'mp-slider' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .mp-slider, {{WRAPPER}} .mp-pagination' => '--mp-dot-' . $state . ': {{VALUE}};' ),
				)
			);
			if ( 'hover' !== $state ) {
				$this->add_control(
					'dot_text_' . $state,
					array(
						'label'     => __( 'Color del número / borde', 'mp-slider' ),
						'type'      => Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .mp-slider, {{WRAPPER}} .mp-pagination' => '--mp-dot-' . $state . '-text: {{VALUE}};' ),
					)
				);
			}
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$this->add_control(
			'pagination_bg',
			array(
				'label'     => __( 'Fondo del contenedor', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .mp-pagination' => 'background-color: {{VALUE}}; padding: 6px 10px; border-radius: 999px;' ),
			)
		);
		$this->end_controls_section();

		/* ---------------- Estilo: botón pausa / reproducir ---------------- */
		$this->start_controls_section( 'style_playpause', array( 'label' => __( 'Botón pausa / reproducir', 'mp-slider' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control(
			'show_playpause',
			array(
				'label'        => __( 'Mostrar botón', 'mp-slider' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Solo aparece si la reproducción automática está activa.', 'mp-slider' ),
			)
		);
		$pp = array( 'show_playpause' => 'yes' );
		$this->add_control(
			'pp_position',
			array(
				'label'     => __( 'Posición', 'mp-slider' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'top-right',
				'options'   => array(
					'top-right'     => __( 'Arriba a la derecha', 'mp-slider' ),
					'top-left'      => __( 'Arriba a la izquierda', 'mp-slider' ),
					'bottom-right'  => __( 'Abajo a la derecha', 'mp-slider' ),
					'bottom-left'   => __( 'Abajo a la izquierda', 'mp-slider' ),
					'bottom-center' => __( 'Abajo al centro', 'mp-slider' ),
				),
				'condition' => $pp,
			)
		);
		$this->add_control(
			'pp_shape',
			array(
				'label'     => __( 'Forma', 'mp-slider' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'circle',
				'options'   => array(
					'circle'  => __( 'Círculo', 'mp-slider' ),
					'rounded' => __( 'Cuadrado redondeado', 'mp-slider' ),
					'square'  => __( 'Cuadrado', 'mp-slider' ),
					'none'    => __( 'Solo icono', 'mp-slider' ),
				),
				'condition' => $pp,
			)
		);
		$this->add_control(
			'pp_hover',
			array(
				'label'        => __( 'Mostrar solo al pasar el ratón', 'mp-slider' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => $pp,
			)
		);
		$this->add_responsive_control(
			'pp_display',
			array(
				'label'     => __( 'Visible en este dispositivo', 'mp-slider' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'flex',
				'options'   => array(
					'flex' => __( 'Sí', 'mp-slider' ),
					'none' => __( 'No', 'mp-slider' ),
				),
				'selectors' => array( '{{WRAPPER}} .mp-slider__playpause' => 'display: {{VALUE}};' ),
				'condition' => $pp,
			)
		);
		foreach ( array(
			'pp_size'   => array( __( 'Tamaño del botón', 'mp-slider' ), '--mp-pp-size', 16, 100 ),
			'pp_icon'   => array( __( 'Tamaño del icono', 'mp-slider' ), '--mp-pp-icon', 8, 60 ),
			'pp_offset' => array( __( 'Distancia al borde', 'mp-slider' ), '--mp-pp-offset', 0, 150 ),
		) as $key => $def ) {
			$this->add_responsive_control(
				$key,
				array(
					'label'      => $def[0],
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array( 'px' => array( 'min' => $def[2], 'max' => $def[3] ) ),
					'selectors'  => array( '{{WRAPPER}} .mp-slider__playpause' => $def[1] . ': {{SIZE}}{{UNIT}};' ),
					'condition'  => $pp,
				)
			);
		}
		foreach ( array(
			'pp_x' => array( __( 'Mover horizontal (X)', 'mp-slider' ), '--mp-pp-x' ),
			'pp_y' => array( __( 'Mover vertical (Y)', 'mp-slider' ), '--mp-pp-y' ),
		) as $key => $def ) {
			$this->add_responsive_control(
				$key,
				array(
					'label'      => $def[0],
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px', '%' ),
					'range'      => array(
						'px' => array( 'min' => -400, 'max' => 400 ),
						'%'  => array( 'min' => -50, 'max' => 50 ),
					),
					'selectors'  => array( '{{WRAPPER}} .mp-slider__playpause' => $def[1] . ': {{SIZE}}{{UNIT}};' ),
					'condition'  => $pp,
				)
			);
		}
		$this->start_controls_tabs( 'pp_colors', array( 'condition' => $pp ) );
		foreach ( array(
			'normal' => array( __( 'Normal', 'mp-slider' ), '{{WRAPPER}} .mp-slider__playpause' ),
			'hover'  => array( __( 'Al pasar el ratón', 'mp-slider' ), '{{WRAPPER}} .mp-slider__playpause:hover, {{WRAPPER}} .mp-slider__playpause:focus-visible' ),
		) as $state => $def ) {
			$this->start_controls_tab( 'pp_tab_' . $state, array( 'label' => $def[0] ) );
			$this->add_control(
				'pp_color_' . $state,
				array(
					'label'     => __( 'Color del icono', 'mp-slider' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $def[1] => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'pp_bg_' . $state,
				array(
					'label'     => __( 'Color de fondo', 'mp-slider' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $def[1] => 'background-color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'pp_opacity_' . $state,
				array(
					'label'      => __( 'Opacidad (%)', 'mp-slider' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( '%' ),
					'range'      => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
					'default'    => array( 'unit' => '%' ),
					'selectors'  => array( $def[1] => 'opacity: calc({{SIZE}} / 100);' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ---------------- Estilo: barra de progreso ---------------- */
		$this->start_controls_section( 'style_progress', array( 'label' => __( 'Barra de progreso', 'mp-slider' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control(
			'progress_position',
			array(
				'label'   => __( 'Posición', 'mp-slider' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bottom',
				'options' => array(
					'bottom' => __( 'Abajo', 'mp-slider' ),
					'top'    => __( 'Arriba', 'mp-slider' ),
				),
			)
		);

		$this->add_control(
			'progress_height',
			array(
				'label'     => __( 'Grosor', 'mp-slider' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 1, 'max' => 20 ) ),
				'selectors' => array( '{{WRAPPER}} .mp-slider__progress' => 'height: {{SIZE}}px;' ),
			)
		);
		$this->add_control(
			'progress_color',
			array(
				'label'     => __( 'Color', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slider__progress span' => 'background: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'progress_opacity',
			array(
				'label'      => __( 'Opacidad (%)', 'mp-slider' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'    => array( 'unit' => '%' ),
				'selectors'  => array( '{{WRAPPER}} .mp-slider__progress' => 'opacity: calc({{SIZE}} / 100);' ),
			)
		);
		$this->add_control(
			'progress_track',
			array(
				'label'     => __( 'Color del fondo', 'mp-slider' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .mp-slider__progress' => 'background: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Lee una opción de lista y devuelve un valor permitido.
	 */
	private function pick( $settings, $key, $allowed, $default ) {
		$v = isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
		return in_array( $v, $allowed, true ) ? $v : $default;
	}

	/**
	 * Combina los valores del widget con la configuración global.
	 *
	 * @param array $settings Valores del widget.
	 * @return array
	 */
	private function resolve_config( $settings ) {
		$s = MP_Slider_Settings::get();

		if ( ! empty( $settings['effect'] ) && 'global' !== $settings['effect'] && isset( MP_Slider_Settings::effects()[ $settings['effect'] ] ) ) {
			$s['effect'] = $settings['effect'];
		}
		if ( ! empty( $settings['text_animation'] ) && 'global' !== $settings['text_animation'] && isset( MP_Slider_Settings::text_animations()[ $settings['text_animation'] ] ) ) {
			$s['text_animation'] = $settings['text_animation'];
		}
		if ( isset( $settings['speed'] ) && '' !== $settings['speed'] && null !== $settings['speed'] ) {
			$s['speed'] = min( 5000, max( 100, absint( $settings['speed'] ) ) );
		}
		if ( isset( $settings['delay'] ) && '' !== $settings['delay'] && null !== $settings['delay'] ) {
			$s['delay'] = min( 60000, max( 1000, absint( $settings['delay'] ) ) );
		}
		foreach ( array( 'autoplay', 'pause_on_hover', 'loop', 'arrows', 'dots', 'progress', 'keyboard', 'swipe', 'overlay' ) as $key ) {
			if ( isset( $settings[ $key ] ) && in_array( $settings[ $key ], array( 'yes', 'no' ), true ) ) {
				$s[ $key ] = 'yes' === $settings[ $key ] ? 1 : 0;
			}
		}
		return $s;
	}

	/**
	 * Proporción «ancho / alto» de la primera imagen, si WordPress la conoce.
	 *
	 * @param array $slides Diapositivas.
	 * @return string
	 */
	private function first_image_ratio( $slides, $key = 'image' ) {
		foreach ( $slides as $slide ) {
			$id = ! empty( $slide[ $key ]['id'] ) ? (int) $slide[ $key ]['id'] : 0;
			if ( $id ) {
				$src = wp_get_attachment_image_src( $id, 'full' );
				if ( $src && ! empty( $src[1] ) && ! empty( $src[2] ) ) {
					return (int) $src[1] . ' / ' . (int) $src[2];
				}
			}
			if ( ! empty( $slide[ $key ]['url'] ) ) {
				return ''; // Sin datos: el JavaScript la calcula al cargar la imagen.
			}
		}
		return '';
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$slides   = isset( $settings['slides'] ) && is_array( $settings['slides'] ) ? $settings['slides'] : array();

		if ( empty( $slides ) ) {
			return;
		}

		$s      = $this->resolve_config( $settings );
		$config = MP_Slider_Elementor::js_config( $s );
		$align  = in_array( $settings['align'] ?? '', array( 'left', 'center', 'right' ), true ) ? $settings['align'] : 'center';
		$valign = in_array( $settings['valign'] ?? '', array( 'top', 'middle', 'bottom' ), true ) ? $settings['valign'] : 'middle';
		$label  = __( 'Carrusel de imágenes', 'mp-slider' );

		$style = sprintf(
			'--mp-g-height:%dpx;--mp-g-accent:%s;--mp-g-overlay:%s;',
			(int) $s['height'],
			$s['accent_color'],
			$s['overlay_color']
		);

		$auto_height   = 'auto' === ( $settings['height_mode'] ?? 'fixed' );
		$caption_below = 'below' === ( $settings['caption_position'] ?? 'overlay' );
		$classes     = empty( $s['overlay'] ) ? ' mp-no-overlay' : '';
		if ( $caption_below ) {
			$classes .= ' mp-caption-below';
		}
		if ( $auto_height ) {
			$classes .= ' mp-height-auto';
			$ratio    = $this->first_image_ratio( $slides );
			if ( $ratio ) {
				$style .= '--mp-ratio:' . $ratio . ';';
			}
			$ratio_p = $this->first_image_ratio( $slides, 'image_portrait' );
			if ( $ratio_p ) {
				$style .= '--mp-ratio-p:' . $ratio_p . ';';
			}
		}

		// Navegación.
		$arrow_icon  = $this->pick( $settings, 'arrow_icon', array( 'chevron', 'thin', 'arrow', 'long', 'caret', 'double' ), 'chevron' );
		$arrow_shape = $this->pick( $settings, 'arrow_shape', array( 'circle', 'rounded', 'square', 'none' ), 'circle' );
		$arrow_pos   = $this->pick( $settings, 'arrow_position', array( 'sides', 'sides-bottom', 'bottom-left', 'bottom-center', 'bottom-right', 'top-right' ), 'sides' );
		$pag_type    = $this->pick( $settings, 'pagination_type', array( 'dots', 'lines', 'numbers', 'fraction', 'thumbnails' ), 'dots' );
		$dots_style  = $this->pick( $settings, 'dots_style', array( 'pill', 'circle', 'ring', 'square', 'scale' ), 'pill' );
		$pag_pos     = $this->pick( $settings, 'pagination_position', array( 'bottom-center', 'bottom-left', 'bottom-right', 'top-center', 'top-left', 'top-right', 'left', 'right', 'below', 'band' ), 'bottom-center' );
		$prog_pos    = $this->pick( $settings, 'progress_position', array( 'bottom', 'top' ), 'bottom' );

		$classes .= ' mp-arrows--' . $arrow_shape . ' mp-arrows-pos--' . $arrow_pos . ' mp-progress-pos--' . $prog_pos;
		if ( 'yes' === ( $settings['arrow_hover'] ?? '' ) ) {
			$classes .= ' mp-arrows-hover';
		}
		$config['arrowIcon']          = $arrow_icon;
		$config['paginationType']     = $pag_type;
		$config['paginationStyle']    = $dots_style;
		$config['paginationPosition'] = $pag_pos;
		if ( 'yes' === ( $settings['show_playpause'] ?? '' ) ) {
			$config['playPause'] = true;
			$classes            .= ' mp-pp-pos--' . $this->pick( $settings, 'pp_position', array( 'top-right', 'top-left', 'bottom-right', 'bottom-left', 'bottom-center' ), 'top-right' );
			$classes            .= ' mp-pp--' . $this->pick( $settings, 'pp_shape', array( 'circle', 'rounded', 'square', 'none' ), 'circle' );
			if ( 'yes' === ( $settings['pp_hover'] ?? '' ) ) {
				$classes .= ' mp-pp-hover';
			}
		}
		$config['paginationAnim']     = $this->pick( $settings, 'pagination_anim', array( 'none', 'fill', 'pulse', 'glow', 'morph', 'bounce', 'ring' ), 'none' );
		$config['paginationHover']    = $this->pick( $settings, 'pagination_hover', array( 'none', 'grow', 'lift', 'fade' ), 'none' );

		printf(
			'<div class="mp-slider%4$s" data-mp-slider="%1$s" style="%2$s" role="region" aria-roledescription="carousel" aria-label="%3$s" tabindex="0">%5$s<div class="mp-slider__track">',
			esc_attr( wp_json_encode( $config ) ),
			esc_attr( $style ),
			esc_attr( $label ),
			esc_attr( $classes ),
			$caption_below ? '<div class="mp-slider__sizer" aria-hidden="true"></div>' : ''
		);

		$show_title  = 'yes' === ( $settings['show_title'] ?? 'yes' );
		$show_desc   = 'yes' === ( $settings['show_desc'] ?? 'yes' );
		$show_button = 'yes' === ( $settings['show_button'] ?? 'yes' );
		$whole_link  = 'yes' === ( $settings['slide_link_whole'] ?? '' );

		$total = count( $slides );
		foreach ( $slides as $i => $slide ) {
			$img       = ! empty( $slide['image']['url'] ) ? $slide['image']['url'] : '';
			$img_p     = ! empty( $slide['image_portrait']['url'] ) ? $slide['image_portrait']['url'] : '';
			$effect    = ( ! empty( $slide['slide_effect'] ) && isset( MP_Slider_Settings::effects()[ $slide['slide_effect'] ] ) ) ? $slide['slide_effect'] : '';
			$has_link  = ! empty( $slide['link']['url'] );
			$link_key  = 'link_' . $i;

			if ( $has_link ) {
				$this->add_link_attributes( $link_key, $slide['link'] );
				$this->add_render_attribute( $link_key, 'class', 'mp-slide__button' );
				if ( $whole_link ) {
					$this->add_link_attributes( $link_key . '_full', $slide['link'] );
					$this->add_render_attribute( $link_key . '_full', 'class', 'mp-slide__link' );
					$this->add_render_attribute( $link_key . '_full', 'aria-label', ! empty( $slide['title'] ) ? $slide['title'] : $slide['link']['url'] );
				}
			}

			printf(
				'<div class="mp-slide%1$s" role="group" aria-roledescription="slide" aria-label="%2$s"%3$s%4$s>',
				0 === $i ? ' is-active' : '',
				esc_attr( sprintf( '%d / %d', $i + 1, $total ) ),
				$effect ? ' data-mp-effect="' . esc_attr( $effect ) . '"' : '',
				$img ? ' data-mp-thumb="' . esc_url( $img ) . '"' : ''
			);
			$bg_style = '';
			if ( $img ) {
				$bg_style .= "--mp-bg-l:url('" . esc_url( $img ) . "');";
			}
			if ( $img_p ) {
				$bg_style .= "--mp-bg-p:url('" . esc_url( $img_p ) . "');";
			}
			printf(
				'<div class="mp-slide__bg"%1$s%2$s%3$s></div>',
				$bg_style ? ' style="' . esc_attr( $bg_style ) . '"' : '',
				$img ? ' data-mp-l="' . esc_url( $img ) . '"' : '',
				$img_p ? ' data-mp-p="' . esc_url( $img_p ) . '"' : ''
			);
			echo '<div class="mp-slide__overlay"></div>';
			if ( $has_link && $whole_link ) {
				echo '<a ' . $this->get_render_attribute_string( $link_key . '_full' ) . '></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			$title_on  = $show_title && ! empty( $slide['title'] );
			$desc_on   = $show_desc && ! empty( $slide['description'] );
			$button_on = $show_button && $has_link && ! empty( $slide['button_text'] );
			if ( ! $title_on && ! $desc_on && ! $button_on ) {
				if ( $caption_below ) {
					printf( '<div class="mp-slide__content mp-align-%1$s mp-valign-%2$s"></div>', esc_attr( $align ), esc_attr( $valign ) );
				}
				echo '</div>';
				continue;
			}

			printf( '<div class="mp-slide__content mp-align-%1$s mp-valign-%2$s"><div class="mp-slide__inner">', esc_attr( $align ), esc_attr( $valign ) );
			if ( $title_on ) {
				echo '<h2 class="mp-slide__title">' . esc_html( $slide['title'] ) . '</h2>';
			}
			if ( $desc_on ) {
				echo '<div class="mp-slide__desc">' . wp_kses_post( $slide['description'] ) . '</div>';
			}
			if ( $button_on ) {
				echo '<a ' . $this->get_render_attribute_string( $link_key ) . '>' . esc_html( $slide['button_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div></div></div>';
		}

		echo '</div></div>';

		if ( ! empty( $s['show_credits'] ) ) {
			echo MP_Slider_Credits::html( 'frontend' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado internamente.
		}
	}
}
