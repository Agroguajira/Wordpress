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
				'label'   => __( 'Imagen', 'mp-slider' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic' => array( 'active' => true ),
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

		foreach ( array(
			'autoplay'       => __( 'Reproducción automática', 'mp-slider' ),
			'pause_on_hover' => __( 'Pausar al pasar el ratón', 'mp-slider' ),
			'loop'           => __( 'Repetir en bucle', 'mp-slider' ),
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
	private function first_image_ratio( $slides ) {
		foreach ( $slides as $slide ) {
			$id = ! empty( $slide['image']['id'] ) ? (int) $slide['image']['id'] : 0;
			if ( $id ) {
				$src = wp_get_attachment_image_src( $id, 'full' );
				if ( $src && ! empty( $src[1] ) && ! empty( $src[2] ) ) {
					return (int) $src[1] . ' / ' . (int) $src[2];
				}
			}
			if ( ! empty( $slide['image']['url'] ) ) {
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

		$auto_height = 'auto' === ( $settings['height_mode'] ?? 'fixed' );
		$classes     = empty( $s['overlay'] ) ? ' mp-no-overlay' : '';
		if ( $auto_height ) {
			$classes .= ' mp-height-auto';
			$ratio    = $this->first_image_ratio( $slides );
			if ( $ratio ) {
				$style .= '--mp-ratio:' . $ratio . ';';
			}
		}

		printf(
			'<div class="mp-slider%4$s" data-mp-slider="%1$s" style="%2$s" role="region" aria-roledescription="carousel" aria-label="%3$s" tabindex="0"><div class="mp-slider__track">',
			esc_attr( wp_json_encode( $config ) ),
			esc_attr( $style ),
			esc_attr( $label ),
			esc_attr( $classes )
		);

		$show_title  = 'yes' === ( $settings['show_title'] ?? 'yes' );
		$show_desc   = 'yes' === ( $settings['show_desc'] ?? 'yes' );
		$show_button = 'yes' === ( $settings['show_button'] ?? 'yes' );
		$whole_link  = 'yes' === ( $settings['slide_link_whole'] ?? '' );

		$total = count( $slides );
		foreach ( $slides as $i => $slide ) {
			$img       = ! empty( $slide['image']['url'] ) ? $slide['image']['url'] : '';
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
				'<div class="mp-slide%1$s" role="group" aria-roledescription="slide" aria-label="%2$s"%3$s>',
				0 === $i ? ' is-active' : '',
				esc_attr( sprintf( '%d / %d', $i + 1, $total ) ),
				$effect ? ' data-mp-effect="' . esc_attr( $effect ) . '"' : ''
			);
			if ( $img ) {
				printf( '<div class="mp-slide__bg" style="background-image:url(\'%s\');"></div>', esc_url( $img ) );
			} else {
				echo '<div class="mp-slide__bg"></div>';
			}
			echo '<div class="mp-slide__overlay"></div>';
			if ( $has_link && $whole_link ) {
				echo '<a ' . $this->get_render_attribute_string( $link_key . '_full' ) . '></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			$title_on  = $show_title && ! empty( $slide['title'] );
			$desc_on   = $show_desc && ! empty( $slide['description'] );
			$button_on = $show_button && $has_link && ! empty( $slide['button_text'] );
			if ( ! $title_on && ! $desc_on && ! $button_on ) {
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
