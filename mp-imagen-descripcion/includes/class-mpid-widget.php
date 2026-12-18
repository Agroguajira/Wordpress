<?php
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Widget_Base;

class MPID_Widget extends Widget_Base {

	public function get_name() {
		return 'mp_imagen_descripcion';
	}

	public function get_title() {
		return 'MP imagen_descripción v' . MPID_VERSION;
	}

	public function get_icon() {
		return 'eicon-image-box';
	}

	public function get_categories() {
		return [ 'mp-widgets', 'general' ];
	}

	public function get_keywords() {
		return [ 'imagen', 'descripcion', 'galeria', 'overlay', 'titulo', 'mp', 'image', 'gallery', 'caption' ];
	}

	public function get_style_depends() {
		return [ 'mp-imagen-descripcion' ];
	}

	public function get_script_depends() {
		return [ 'mp-imagen-descripcion' ];
	}

	/* ------------------------------------------------------------------ */
	/*  CONTROLES                                                         */
	/* ------------------------------------------------------------------ */
	protected function register_controls() {
		$d = 'mp-imagen-descripcion';

		/* ============ CONTENIDO: IMÁGENES ============ */
		$this->start_controls_section( 'section_items', [ 'label' => __( 'Imágenes', $d ) ] );

		$repeater = new Repeater();

		$repeater->add_control( 'image', [
			'label'   => __( 'Imagen', $d ),
			'type'    => Controls_Manager::MEDIA,
			'dynamic' => [ 'active' => true ],
			'default' => [ 'url' => Utils::get_placeholder_image_src() ],
		] );
		$repeater->add_control( 'title', [
			'label'       => __( 'Título', $d ),
			'type'        => Controls_Manager::TEXT,
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => __( 'Título de la imagen', $d ),
		] );
		$repeater->add_control( 'description', [
			'label'   => __( 'Descripción', $d ),
			'type'    => Controls_Manager::TEXTAREA,
			'rows'    => 4,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => __( 'Escribe aquí la descripción de la imagen.', $d ),
		] );
		$repeater->add_control( 'link', [
			'label'       => __( 'Enlace (opcional)', $d ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => 'https://tusitio.com',
		] );
		$repeater->add_control( 'item_custom_heading', [
			'label'     => __( 'Ajustes individuales', $d ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$repeater->add_control( 'item_vpos', [
			'label'   => __( 'Posición vertical del texto', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'default',
			'options' => [
				'default' => __( 'Por defecto (general)', $d ),
				'top'     => __( 'Arriba', $d ),
				'center'  => __( 'Centro', $d ),
				'bottom'  => __( 'Abajo', $d ),
			],
		] );
		$repeater->add_control( 'item_hpos', [
			'label'   => __( 'Posición horizontal del texto', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'default',
			'options' => [
				'default' => __( 'Por defecto (general)', $d ),
				'left'    => __( 'Izquierda', $d ),
				'center'  => __( 'Centro', $d ),
				'right'   => __( 'Derecha', $d ),
			],
		] );
		$repeater->add_control( 'item_span', [
			'label'       => __( 'Ocupar columnas (solo Cuadrícula)', $d ),
			'type'        => Controls_Manager::SELECT,
			'default'     => '1',
			'options'     => [ '1' => '1', '2' => '2', '3' => '3' ],
		] );
		$repeater->add_control( 'item_rspan', [
			'label'       => __( 'Ocupar filas (solo Cuadrícula)', $d ),
			'type'        => Controls_Manager::SELECT,
			'default'     => '1',
			'options'     => [ '1' => '1', '2' => '2' ],
		] );

		$this->add_control( 'items', [
			'label'       => __( 'Elementos', $d ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ title || "Imagen" }}}',
			'default'     => [ [ 'item_vpos' => 'default' ], [ 'item_vpos' => 'default' ], [ 'item_vpos' => 'default' ] ],
		] );

		$this->add_group_control( Group_Control_Image_Size::get_type(), [
			'name'      => 'thumbnail',
			'default'   => 'large',
			'separator' => 'before',
		] );

		$this->end_controls_section();

		/* ============ CONTENIDO: DISEÑO ============ */
		$this->start_controls_section( 'section_layout', [ 'label' => __( 'Diseño / Vista', $d ) ] );

		$this->add_control( 'layout', [
			'label'   => __( 'Tipo de vista', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'mosaic',
			'options' => [
				'mosaic'   => __( 'Mosaico (1 grande + 2 pequeños)', $d ),
				'featured' => __( 'Destacado (una grande + una angosta)', $d ),
				'grid'     => __( 'Cuadrícula', $d ),
				'masonry'  => __( 'Masonry (alturas libres)', $d ),
				'carousel' => __( 'Carrusel', $d ),
			],
		] );
		$this->add_control( 'mosaic_ratio', [
			'label'     => __( 'Ancho del bloque grande vs. pequeños', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '1fr 1fr',
			'options'   => [
				'1fr 1fr' => '1 : 1',
				'3fr 2fr' => '3 : 2',
				'2fr 1fr' => '2 : 1',
				'3fr 1fr' => '3 : 1',
			],
			'selectors' => [ '{{WRAPPER}} .mpid-wrap' => '--mpid-featured: {{VALUE}};' ],
			'condition' => [ 'layout' => 'mosaic' ],
		] );
		$this->add_control( 'mosaic_reverse', [
			'label'       => __( 'Bloque grande a la derecha', $d ),
			'description' => __( 'Con más de 3 imágenes, el patrón (1 grande + 2 pequeños) se repite.', $d ),
			'type'        => Controls_Manager::SWITCHER,
			'condition'   => [ 'layout' => 'mosaic' ],
		] );
		$this->add_control( 'featured_ratio', [
			'label'     => __( 'Proporción de columnas', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '2fr 1fr',
			'options'   => [
				'2fr 1fr' => '2 : 1',
				'3fr 1fr' => '3 : 1',
				'1fr 1fr' => '1 : 1',
				'1fr 2fr' => '1 : 2',
				'1fr 3fr' => '1 : 3',
			],
			'selectors' => [ '{{WRAPPER}} .mpid-wrap' => '--mpid-featured: {{VALUE}};' ],
			'condition' => [ 'layout' => 'featured' ],
		] );
		$this->add_responsive_control( 'columns', [
			'label'          => __( 'Columnas', $d ),
			'type'           => Controls_Manager::SELECT,
			'default'        => '3',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ],
			'selectors'      => [ '{{WRAPPER}} .mpid-wrap' => '--mpid-cols: {{VALUE}};' ],
			'condition'      => [ 'layout' => [ 'grid', 'masonry', 'carousel' ] ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => __( 'Espacio entre imágenes', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 20, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .mpid-wrap' => '--mpid-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'height_mode', [
			'label'       => __( 'Tamaño de la imagen', $d ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'options'     => [
				'auto'  => __( 'Automático (imagen completa, sin recortar)', $d ),
				'ratio' => __( 'Relación de aspecto', $d ),
				'fixed' => __( 'Altura fija', $d ),
			],
			'condition'   => [ 'layout!' => [ 'masonry', 'mosaic' ] ],
		] );
		$this->add_control( 'aspect_ratio', [
			'label'     => __( 'Relación de aspecto', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => '16 / 9',
			'options'   => [
				'16 / 9'  => '16:9',
				'4 / 3'   => '4:3',
				'3 / 2'   => '3:2',
				'1 / 1'   => '1:1',
				'3 / 4'   => '3:4',
				'9 / 16'  => '9:16',
				'21 / 9'  => '21:9',
			],
			'selectors' => [ '{{WRAPPER}} .mpid-wrap' => '--mpid-ratio: {{VALUE}};' ],
			'condition' => [ 'layout!' => [ 'masonry', 'mosaic' ], 'height_mode' => 'ratio' ],
		] );
		$this->add_responsive_control( 'height', [
			'label'      => __( 'Altura de la imagen / del bloque', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'vh' ],
			'range'      => [
				'px' => [ 'min' => 120, 'max' => 1000 ],
				'vh' => [ 'min' => 10, 'max' => 100 ],
			],
			'default'    => [ 'size' => 400, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .mpid-wrap' => '--mpid-height: {{SIZE}}{{UNIT}};' ],
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'layout', 'operator' => '==', 'value' => 'mosaic' ],
					[
						'relation' => 'and',
						'terms'    => [
							[ 'name' => 'layout', 'operator' => '!==', 'value' => 'masonry' ],
							[ 'name' => 'height_mode', 'operator' => '==', 'value' => 'fixed' ],
						],
					],
				],
			],
		] );
		$this->add_control( 'image_fit', [
			'label'     => __( 'Ajuste de la imagen', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'cover',
			'options'   => [
				'cover'   => __( 'Cubrir (recorta)', $d ),
				'contain' => __( 'Contener (completa)', $d ),
				'fill'    => __( 'Estirar', $d ),
			],
			'selectors' => [ '{{WRAPPER}} .mpid-media img' => 'object-fit: {{VALUE}};' ],
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'layout', 'operator' => '==', 'value' => 'mosaic' ],
					[
						'relation' => 'and',
						'terms'    => [
							[ 'name' => 'layout', 'operator' => '!==', 'value' => 'masonry' ],
							[ 'name' => 'height_mode', 'operator' => '!==', 'value' => 'auto' ],
						],
					],
				],
			],
		] );
		$this->add_control( 'image_position', [
			'label'     => __( 'Posición de la imagen', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'center center',
			'options'   => [
				'center center' => __( 'Centro', $d ),
				'center top'    => __( 'Arriba', $d ),
				'center bottom' => __( 'Abajo', $d ),
				'left center'   => __( 'Izquierda', $d ),
				'right center'  => __( 'Derecha', $d ),
			],
			'selectors' => [ '{{WRAPPER}} .mpid-media img' => 'object-position: {{VALUE}};' ],
			'conditions' => [
				'relation' => 'or',
				'terms'    => [
					[ 'name' => 'layout', 'operator' => '==', 'value' => 'mosaic' ],
					[
						'relation' => 'and',
						'terms'    => [
							[ 'name' => 'layout', 'operator' => '!==', 'value' => 'masonry' ],
							[ 'name' => 'height_mode', 'operator' => '!==', 'value' => 'auto' ],
						],
					],
				],
			],
		] );

		$this->end_controls_section();

		/* ============ CONTENIDO: TEXTO ============ */
		$this->start_controls_section( 'section_text', [ 'label' => __( 'Título y descripción', $d ) ] );

		$this->add_control( 'content_mode', [
			'label'   => __( 'Ubicación del texto', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'inside',
			'options' => [
				'inside' => __( 'Dentro de la imagen', $d ),
				'below'  => __( 'Debajo de la imagen', $d ),
			],
		] );
		$this->add_control( 'vpos', [
			'label'   => __( 'Posición vertical', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'bottom',
			'options' => [
				'top'    => __( 'Arriba', $d ),
				'center' => __( 'Centro', $d ),
				'bottom' => __( 'Abajo', $d ),
			],
			'condition' => [ 'content_mode' => 'inside' ],
		] );
		$this->add_control( 'hpos', [
			'label'   => __( 'Alineación horizontal', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'left',
			'options' => [
				'left'   => __( 'Izquierda', $d ),
				'center' => __( 'Centro', $d ),
				'right'  => __( 'Derecha', $d ),
			],
		] );
		$this->add_control( 'text_fit', [
			'label'     => __( 'Ancho de la caja de texto', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'full',
			'options'   => [
				'auto'  => __( 'Ajustada al texto', $d ),
				'full'  => __( 'Todo el ancho de la imagen', $d ),
				'flush' => __( 'Todo el ancho y pegada al borde', $d ),
			],
			'condition' => [ 'content_mode' => 'inside' ],
		] );
		$this->add_control( 'show_title', [
			'label'     => __( 'Mostrar título', $d ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'title_tag', [
			'label'     => __( 'Etiqueta HTML del título', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'h3',
			'options'   => [ 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p' ],
			'condition' => [ 'show_title' => 'yes' ],
		] );
		$this->add_control( 'show_desc', [
			'label'   => __( 'Mostrar descripción', $d ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'desc_lines', [
			'label'       => __( 'Limitar líneas de la descripción', $d ),
			'description' => __( 'Deja vacío para mostrar todo el texto.', $d ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 12,
			'selectors'   => [
				'{{WRAPPER}} .mpid-desc' => 'display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:{{VALUE}};overflow:hidden;',
			],
			'condition'   => [ 'show_desc' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ============ CONTENIDO: EFECTOS ============ */
		$this->start_controls_section( 'section_effects', [ 'label' => __( 'Efectos', $d ) ] );

		$this->add_control( 'image_hover', [
			'label'   => __( 'Efecto de la imagen al pasar el cursor', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'zoom-in',
			'options' => [
				'none'          => __( 'Ninguno', $d ),
				'zoom-in'       => __( 'Acercar (zoom in)', $d ),
				'zoom-out'      => __( 'Alejar (zoom out)', $d ),
				'gray-to-color' => __( 'Blanco y negro → color', $d ),
				'color-to-gray' => __( 'Color → blanco y negro', $d ),
				'blur'          => __( 'Desenfocar', $d ),
				'rotate'        => __( 'Rotar + zoom', $d ),
				'slide'         => __( 'Deslizar', $d ),
				'brighten'      => __( 'Iluminar', $d ),
			],
		] );
		$this->add_control( 'text_visibility', [
			'label'     => __( 'Visibilidad del texto', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'always',
			'options'   => [
				'always' => __( 'Siempre visible', $d ),
				'hover'  => __( 'Solo al pasar el cursor', $d ),
				'desc'   => __( 'Título siempre, descripción al pasar el cursor', $d ),
			],
			'condition' => [ 'content_mode' => 'inside' ],
		] );
		$this->add_control( 'text_anim', [
			'label'     => __( 'Animación del texto al aparecer', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'slide-up',
			'options'   => [
				'fade'       => __( 'Aparecer (fade)', $d ),
				'slide-up'   => __( 'Subir', $d ),
				'slide-down' => __( 'Bajar', $d ),
				'slide-left' => __( 'Desde la izquierda', $d ),
				'zoom'       => __( 'Zoom', $d ),
			],
			'condition' => [ 'content_mode' => 'inside', 'text_visibility' => 'hover' ],
		] );
		$this->add_control( 'hover_speed', [
			'label'      => __( 'Velocidad de transición (ms)', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 100, 'max' => 2000, 'step' => 50 ] ],
			'default'    => [ 'size' => 500, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .mpid-wrap' => '--mpid-speed: {{SIZE}}ms;' ],
		] );

		$this->add_control( 'extra_heading', [
			'label'     => __( 'Efectos extra', $d ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$this->add_control( 'fx_shine', [
			'label' => __( 'Brillo que cruza la imagen', $d ),
			'type'  => Controls_Manager::SWITCHER,
		] );
		$this->add_control( 'fx_frame', [
			'label' => __( 'Marco interior al pasar el cursor', $d ),
			'type'  => Controls_Manager::SWITCHER,
		] );
		$this->add_control( 'fx_lift', [
			'label' => __( 'Elevar tarjeta al pasar el cursor', $d ),
			'type'  => Controls_Manager::SWITCHER,
		] );
		$this->add_control( 'fx_tilt', [
			'label' => __( 'Inclinación 3D siguiendo el cursor', $d ),
			'type'  => Controls_Manager::SWITCHER,
		] );
		$this->add_control( 'tilt_max', [
			'label'      => __( 'Intensidad de inclinación (°)', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 2, 'max' => 25 ] ],
			'default'    => [ 'size' => 8, 'unit' => 'px' ],
			'condition'  => [ 'fx_tilt' => 'yes' ],
		] );

		$this->add_control( 'entrance_heading', [
			'label'     => __( 'Animación de entrada (al hacer scroll)', $d ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$this->add_control( 'entrance', [
			'label'   => __( 'Animación', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'fade-up',
			'options' => [
				'none'       => __( 'Ninguna', $d ),
				'fade'       => __( 'Aparecer', $d ),
				'fade-up'    => __( 'Subir y aparecer', $d ),
				'fade-down'  => __( 'Bajar y aparecer', $d ),
				'fade-left'  => __( 'Desde la izquierda', $d ),
				'fade-right' => __( 'Desde la derecha', $d ),
				'zoom-in'    => __( 'Zoom', $d ),
				'flip'       => __( 'Giro 3D', $d ),
			],
		] );
		$this->add_control( 'stagger', [
			'label'     => __( 'Retraso escalonado (ms)', $d ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 120,
			'min'       => 0,
			'max'       => 1000,
			'condition' => [ 'entrance!' => 'none' ],
		] );

		$this->add_control( 'lightbox_heading', [
			'label'     => __( 'Lightbox', $d ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$this->add_control( 'lightbox', [
			'label'       => __( 'Abrir imagen ampliada al hacer clic', $d ),
			'description' => __( 'Solo en elementos que no tengan enlace.', $d ),
			'type'        => Controls_Manager::SWITCHER,
		] );

		$this->end_controls_section();

		/* ============ CONTENIDO: CARRUSEL ============ */
		$this->start_controls_section( 'section_carousel', [
			'label'     => __( 'Carrusel', $d ),
			'condition' => [ 'layout' => 'carousel' ],
		] );
		$this->add_control( 'arrows', [
			'label'   => __( 'Mostrar flechas', $d ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'autoplay', [
			'label'   => __( 'Reproducción automática', $d ),
			'type'    => Controls_Manager::SWITCHER,
		] );
		$this->add_control( 'autoplay_speed', [
			'label'     => __( 'Tiempo entre diapositivas (ms)', $d ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 3500,
			'min'       => 1000,
			'max'       => 20000,
			'condition' => [ 'autoplay' => 'yes' ],
		] );
		$this->end_controls_section();

		/* ============ ESTILO: IMAGEN ============ */
		$this->start_controls_section( 'section_style_media', [
			'label' => __( 'Imagen / Tarjeta', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_control( 'media_radius', [
			'label'      => __( 'Bordes redondeados', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'default'    => [ 'top' => 16, 'right' => 16, 'bottom' => 16, 'left' => 16, 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [
				'{{WRAPPER}} .mpid-media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );
		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'media_border',
			'selector' => '{{WRAPPER}} .mpid-media',
		] );

		$this->start_controls_tabs( 'media_tabs' );
		$this->start_controls_tab( 'media_tab_normal', [ 'label' => __( 'Normal', $d ) ] );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'media_shadow',
			'selector' => '{{WRAPPER}} .mpid-media',
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'media_tab_hover', [ 'label' => __( 'Hover', $d ) ] );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'media_shadow_hover',
			'selector' => '{{WRAPPER}} .mpid-item:hover .mpid-media',
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ============ ESTILO: SOMBREADO ============ */
		$this->start_controls_section( 'section_style_overlay', [
			'label' => __( 'Sombreado sobre la imagen', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_control( 'overlay_style', [
			'label'   => __( 'Tipo de sombreado', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'gradient-bottom',
			'options' => [
				'none'            => __( 'Sin sombreado', $d ),
				'solid'           => __( 'Color sólido', $d ),
				'gradient-bottom' => __( 'Degradado desde abajo', $d ),
				'gradient-top'    => __( 'Degradado desde arriba', $d ),
			],
		] );
		$this->add_control( 'overlay_color', [
			'label'     => __( 'Color del sombreado', $d ),
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(0,0,0,0.65)',
			'selectors' => [ '{{WRAPPER}} .mpid-wrap' => '--mpid-ov: {{VALUE}};' ],
			'condition' => [ 'overlay_style!' => 'none' ],
		] );
		$this->add_control( 'overlay_hover_opacity', [
			'label'       => __( 'Opacidad del sombreado al pasar el cursor', $d ),
			'description' => __( 'Usa 0 para que el sombreado desaparezca al hacer hover.', $d ),
			'type'        => Controls_Manager::SLIDER,
			'range'       => [ 'px' => [ 'min' => 0, 'max' => 1, 'step' => 0.05 ] ],
			'selectors'   => [ '{{WRAPPER}} .mpid-item:hover .mpid-overlay' => 'opacity: {{SIZE}};' ],
			'condition'   => [ 'overlay_style!' => 'none' ],
		] );
		$this->add_control( 'overlay_hover_color', [
			'label'       => __( 'Capa de color extra al pasar el cursor', $d ),
			'type'        => Controls_Manager::COLOR,
			'selectors'   => [ '{{WRAPPER}} .mpid-overlay-h' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_section();

		/* ============ ESTILO: CONTENEDOR DE TEXTO ============ */
		$this->start_controls_section( 'section_style_box', [
			'label' => __( 'Caja de texto', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_responsive_control( 'caption_offset', [
			'label'      => __( 'Distancia al borde de la imagen', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'default'    => [ 'top' => 24, 'right' => 24, 'bottom' => 24, 'left' => 24, 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [
				'{{WRAPPER}} .mpid-caption' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
			'condition'  => [ 'content_mode' => 'inside' ],
		] );
		$this->add_responsive_control( 'text_width', [
			'label'      => __( 'Ancho máximo del texto', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ '%', 'px' ],
			'range'      => [ '%' => [ 'min' => 10, 'max' => 100 ], 'px' => [ 'min' => 100, 'max' => 1000 ] ],
			'default'    => [ 'size' => 100, 'unit' => '%' ],
			'selectors'  => [ '{{WRAPPER}} .mpid-text' => 'max-width: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'text_padding', [
			'label'      => __( 'Relleno interno', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [
				'{{WRAPPER}} .mpid-text' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );
		$this->add_group_control( Group_Control_Background::get_type(), [
			'name'     => 'text_bg',
			'types'    => [ 'classic', 'gradient' ],
			'selector' => '{{WRAPPER}} .mpid-text',
		] );
		$this->add_control( 'text_blur', [
			'label'      => __( 'Efecto vidrio (desenfoque de fondo)', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
			'selectors'  => [
				'{{WRAPPER}} .mpid-text' => 'backdrop-filter: blur({{SIZE}}px); -webkit-backdrop-filter: blur({{SIZE}}px);',
			],
		] );
		$this->add_control( 'text_radius', [
			'label'      => __( 'Bordes redondeados de la caja', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [
				'{{WRAPPER}} .mpid-text' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );
		$this->end_controls_section();

		/* ============ ESTILO: TÍTULO ============ */
		$this->start_controls_section( 'section_style_title', [
			'label'     => __( 'Título', $d ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_title' => 'yes' ],
		] );
		$this->add_control( 'title_color', [
			'label'     => __( 'Color', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpid-title' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .mpid-title',
		] );
		$this->add_group_control( Group_Control_Text_Shadow::get_type(), [
			'name'     => 'title_shadow',
			'selector' => '{{WRAPPER}} .mpid-title',
		] );
		$this->add_responsive_control( 'title_spacing', [
			'label'      => __( 'Espacio inferior', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
			'selectors'  => [ '{{WRAPPER}} .mpid-title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );
		$this->end_controls_section();

		/* ============ ESTILO: DESCRIPCIÓN ============ */
		$this->start_controls_section( 'section_style_desc', [
			'label'     => __( 'Descripción', $d ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_desc' => 'yes' ],
		] );
		$this->add_control( 'desc_color', [
			'label'     => __( 'Color', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpid-desc' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'desc_typography',
			'selector' => '{{WRAPPER}} .mpid-desc',
		] );
		$this->add_group_control( Group_Control_Text_Shadow::get_type(), [
			'name'     => 'desc_shadow',
			'selector' => '{{WRAPPER}} .mpid-desc',
		] );
		$this->end_controls_section();

		/* ============ ESTILO: FLECHAS ============ */
		$this->start_controls_section( 'section_style_arrows', [
			'label'     => __( 'Flechas del carrusel', $d ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'layout' => 'carousel', 'arrows' => 'yes' ],
		] );
		$this->add_control( 'arrow_color', [
			'label'     => __( 'Color del icono', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpid-arrow' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_bg', [
			'label'     => __( 'Color de fondo', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpid-arrow' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'arrow_size', [
			'label'      => __( 'Tamaño del botón', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 28, 'max' => 90 ] ],
			'selectors'  => [ '{{WRAPPER}} .mpid-arrow' => 'width: {{SIZE}}px; height: {{SIZE}}px;' ],
		] );
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/*  RENDER                                                            */
	/* ------------------------------------------------------------------ */
	protected function render() {
		$s = $this->get_settings_for_display();

		if ( empty( $s['items'] ) ) {
			return;
		}

		$layout = $s['layout'];
		$mode   = $s['content_mode'];
		$inside = ( 'inside' === $mode );
		$tilt   = ( 'yes' === $s['fx_tilt'] );

		if ( 'masonry' === $layout ) {
			$size = 'auto';
		} elseif ( 'mosaic' === $layout ) {
			$size = 'fixed';
		} else {
			$size = $s['height_mode'];
		}

		$classes = [
			'mpid-wrap',
			'mpid-size-' . $size,
			'mpid-layout-' . $layout,
			'mpid-mode-' . $mode,
			'mpid-hover-' . $s['image_hover'],
			'mpid-anim-' . $s['entrance'],
			'mpid-ov-' . $s['overlay_style'],
		];
		if ( $inside ) {
			$classes[] = 'mpid-text-' . $s['text_visibility'];
			$classes[] = 'mpid-textanim-' . $s['text_anim'];
			$classes[] = 'mpid-fit-' . $s['text_fit'];
		}
		$fx = [ 'fx_shine' => 'mpid-shine', 'fx_frame' => 'mpid-frame', 'fx_lift' => 'mpid-lift' ];
		foreach ( $fx as $key => $class ) {
			if ( 'yes' === $s[ $key ] ) {
				$classes[] = $class;
			}
		}
		if ( $tilt ) {
			$classes[] = 'mpid-tilt';
		}
		if ( 'mosaic' === $layout && 'yes' === $s['mosaic_reverse'] ) {
			$classes[] = 'mpid-reverse';
		}

		$tilt_max = ( $tilt && ! empty( $s['tilt_max']['size'] ) ) ? (float) $s['tilt_max']['size'] : 0;
		$autoplay = ( 'carousel' === $layout && 'yes' === $s['autoplay'] ) ? (int) $s['autoplay_speed'] : 0;

		$this->add_render_attribute( 'wrap', [
			'class'        => $classes,
			'data-tilt'    => $tilt_max,
			'data-stagger' => (int) $s['stagger'],
			'data-autoplay' => $autoplay,
		] );

		$lightbox = ( 'yes' === $s['lightbox'] );

		echo '<div ' . $this->get_render_attribute_string( 'wrap' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="mpid-gallery">';

		foreach ( $s['items'] as $index => $item ) {
			$key = 'item_' . $index;

			$v = ( ! empty( $item['item_vpos'] ) && 'default' !== $item['item_vpos'] ) ? $item['item_vpos'] : $s['vpos'];
			$h = ( ! empty( $item['item_hpos'] ) && 'default' !== $item['item_hpos'] ) ? $item['item_hpos'] : $s['hpos'];

			$item_classes = [ 'mpid-item', 'elementor-repeater-item-' . $item['_id'], 'mpid-v-' . $v, 'mpid-h-' . $h ];
			if ( 'grid' === $layout ) {
				if ( ! empty( $item['item_span'] ) && '1' !== $item['item_span'] ) {
					$item_classes[] = 'mpid-span-' . (int) $item['item_span'];
				}
				if ( ! empty( $item['item_rspan'] ) && '1' !== $item['item_rspan'] ) {
					$item_classes[] = 'mpid-rspan-' . (int) $item['item_rspan'];
				}
			}
			$this->add_render_attribute( $key, 'class', $item_classes );

			$tag      = 'div';
			$has_link = ! empty( $item['link']['url'] );

			if ( $has_link ) {
				$tag = 'a';
				$this->add_link_attributes( $key, $item['link'] );
			} elseif ( $lightbox && ! empty( $item['image']['url'] ) ) {
				$full = ! empty( $item['image']['id'] ) ? wp_get_attachment_image_url( $item['image']['id'], 'full' ) : $item['image']['url'];
				$this->add_render_attribute( $key, [
					'role'            => 'button',
					'tabindex'        => '0',
					'data-mpid-full'  => esc_url( $full ),
					'data-mpid-title' => wp_strip_all_tags( $item['title'] ),
					'data-mpid-desc'  => wp_strip_all_tags( $item['description'] ),
				] );
			}

			// Imagen.
			$img = '';
			if ( ! empty( $item['image']['url'] ) ) {
				$img = Group_Control_Image_Size::get_attachment_image_html(
					[
						'image'                      => $item['image'],
						'thumbnail_size'             => $s['thumbnail_size'],
						'thumbnail_custom_dimension' => isset( $s['thumbnail_custom_dimension'] ) ? $s['thumbnail_custom_dimension'] : [],
					],
					'thumbnail',
					'image'
				);
			}
			if ( empty( $img ) ) {
				$img = '<img src="' . esc_url( Utils::get_placeholder_image_src() ) . '" alt="">';
			}

			$text = $this->get_text_html( $s, $item );

			echo '<' . esc_html( $tag ) . ' ' . $this->get_render_attribute_string( $key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<div class="mpid-media">';
			echo $img; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<span class="mpid-overlay"></span><span class="mpid-overlay-h"></span>';
			if ( $inside && $text ) {
				echo '<div class="mpid-caption">' . $text . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
			if ( ! $inside && $text ) {
				echo $text; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</' . esc_html( $tag ) . '>';
		}

		echo '</div>'; // .mpid-gallery

		if ( 'carousel' === $layout && 'yes' === $s['arrows'] ) {
			$prev = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>';
			$next = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';
			echo '<button type="button" class="mpid-arrow mpid-prev" aria-label="' . esc_attr__( 'Anterior', 'mp-imagen-descripcion' ) . '">' . $prev . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<button type="button" class="mpid-arrow mpid-next" aria-label="' . esc_attr__( 'Siguiente', 'mp-imagen-descripcion' ) . '">' . $next . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}

		echo '</div>'; // .mpid-wrap
	}

	private function get_text_html( $s, $item ) {
		$title = ( 'yes' === $s['show_title'] && '' !== trim( (string) $item['title'] ) ) ? $item['title'] : '';
		$desc  = ( 'yes' === $s['show_desc'] && '' !== trim( (string) $item['description'] ) ) ? $item['description'] : '';

		if ( '' === $title && '' === $desc ) {
			return '';
		}

		$tag  = Utils::validate_html_tag( $s['title_tag'] );
		$html = '<div class="mpid-text">';
		if ( '' !== $title ) {
			$html .= '<' . $tag . ' class="mpid-title">' . esc_html( $title ) . '</' . $tag . '>';
		}
		if ( '' !== $desc ) {
			$html .= '<div class="mpid-desc">' . nl2br( esc_html( $desc ) ) . '</div>';
		}
		$html .= '</div>';

		return $html;
	}
}
