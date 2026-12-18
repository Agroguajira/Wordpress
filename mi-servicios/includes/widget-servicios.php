<?php
/**
 * Widget de Elementor: "MP Categorías".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;

class Mi_Servicios_Widget extends Widget_Base {

	public function get_name() {
		return 'mi_servicios';
	}

	public function get_title() {
		return 'MP Categorías';
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'mp', 'categorias', 'categorías', 'servicios', 'tarjetas', 'proyectos', 'hover', 'showcase' );
	}

	/** Lista de entradas y páginas publicadas para elegir en cada servicio. */
	private function opciones_entradas() {
		$tipos = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
		$items = get_posts(
			array(
				'post_type'      => $tipos,
				'post_status'    => 'publish',
				'posts_per_page' => 300,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		$op = array( '' => '— Selecciona —' );
		foreach ( $items as $p ) {
			$op[ $p->ID ] = $p->post_title . ' (' . ( 'page' === $p->post_type ? 'Página' : $p->post_type ) . ')';
		}
		return $op;
	}

	protected function register_controls() {

		/* =============== CONTENIDO: servicios =============== */
		$this->start_controls_section( 'seccion_servicios', array( 'label' => 'Servicios', 'tab' => Controls_Manager::TAB_CONTENT ) );

		$r = new Repeater();
		$r->add_control( 'origen', array(
			'label'   => 'Contenido',
			'type'    => Controls_Manager::SELECT,
			'default' => 'entrada',
			'options' => array(
				'entrada' => 'Entrada o página de WordPress',
				'manual'  => 'Escribirlo manualmente',
			),
		) );
		$r->add_control( 'entrada', array(
			'label'       => 'Selecciona la entrada o página',
			'type'        => Controls_Manager::SELECT2,
			'options'     => $this->opciones_entradas(),
			'label_block' => true,
			'condition'   => array( 'origen' => 'entrada' ),
		) );
		$r->add_control( 'titulo', array(
			'label'       => 'Título',
			'type'        => Controls_Manager::TEXT,
			'label_block' => true,
			'description' => 'Si lo dejas vacío se usa el título de la entrada.',
		) );
		$r->add_control( 'descripcion', array(
			'label'       => 'Descripción',
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 3,
			'description' => 'Si la dejas vacía se usa el resumen de la entrada.',
		) );
		$r->add_control( 'enlace', array(
			'label'       => 'Enlace',
			'type'        => Controls_Manager::URL,
			'placeholder' => 'https://',
			'condition'   => array( 'origen' => 'manual' ),
		) );
		$r->add_control( 'imagen', array(
			'label'       => 'Imagen principal',
			'type'        => Controls_Manager::MEDIA,
			'default'     => array( 'url' => '' ),
			'description' => 'Si la dejas vacía se usa la imagen destacada de la entrada.',
		) );
		$r->add_control( 'imagen_hover', array(
			'label'       => 'Imagen al pasar el cursor',
			'type'        => Controls_Manager::MEDIA,
			'default'     => array( 'url' => '' ),
			'description' => 'Reemplaza a la principal cuando el cursor está encima.',
		) );

		$this->add_control( 'servicios', array(
			'label'       => 'Lista de servicios',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'default'     => array( array( 'origen' => 'manual', 'titulo' => 'Servicio' ) ),
			'title_field' => '{{{ titulo ? titulo : "Servicio" }}}',
			'button_text' => 'Añadir servicio',
		) );

		$this->end_controls_section();

		/* =============== CONTENIDO: diseño general =============== */
		$this->start_controls_section( 'seccion_diseno', array( 'label' => 'Diseño', 'tab' => Controls_Manager::TAB_CONTENT ) );

		$this->add_responsive_control( 'columnas', array(
			'label'          => 'Columnas',
			'type'           => Controls_Manager::SELECT,
			'default'        => '3',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'options'        => array( '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ),
			'selectors'      => array( '{{WRAPPER}} .ms-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
		) );
		$this->add_responsive_control( 'separacion', array(
			'label'      => 'Separación entre tarjetas',
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
			'default'    => array( 'size' => 24, 'unit' => 'px' ),
			'selectors'  => array( '{{WRAPPER}} .ms-grid' => 'gap: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_responsive_control( 'alto_imagen', array(
			'label'      => 'Alto de la imagen',
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 100, 'max' => 600 ) ),
			'default'    => array( 'size' => 260, 'unit' => 'px' ),
			'selectors'  => array( '{{WRAPPER}} .ms-img' => 'height: {{SIZE}}{{UNIT}};' ),
		) );
		$this->add_control( 'ajuste_imagen', array(
			'label'     => 'Ajuste de la imagen',
			'type'      => Controls_Manager::SELECT,
			'default'   => 'cover',
			'options'   => array( 'cover' => 'Llenar (recorta los bordes)', 'contain' => 'Contener (muestra todo)' ),
			'selectors' => array( '{{WRAPPER}} .ms-img img' => 'object-fit: {{VALUE}};' ),
		) );
		$this->add_control( 'fondo_imagen', array(
			'label'     => 'Color de fondo de la imagen',
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .ms-img' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_control( 'efecto', array(
			'label'   => 'Efecto al pasar el cursor',
			'type'    => Controls_Manager::SELECT,
			'default' => 'fundido',
			'options' => array( 'fundido' => 'Cambio con fundido', 'fundido_zoom' => 'Fundido con zoom' ),
		) );
		$this->add_control( 'duracion', array(
			'label'      => 'Duración del cambio (ms)',
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 100, 'max' => 1500, 'step' => 50 ) ),
			'default'    => array( 'size' => 500, 'unit' => 'px' ),
			'selectors'  => array( '{{WRAPPER}} .ms-img img' => 'transition: opacity {{SIZE}}ms ease, transform {{SIZE}}ms ease;' ),
		) );
		$this->add_control( 'mostrar_desc', array( 'label' => 'Mostrar descripción', 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes' ) );
		$this->add_control( 'mostrar_vermas', array( 'label' => 'Mostrar "Ver más"', 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes' ) );
		$this->add_control( 'texto_vermas', array(
			'label'     => 'Texto del enlace',
			'type'      => Controls_Manager::TEXT,
			'default'   => 'Ver más',
			'condition' => array( 'mostrar_vermas' => 'yes' ),
		) );
		$this->add_control( 'nueva_pestana', array( 'label' => 'Abrir en una pestaña nueva', 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => '' ) );

		$this->end_controls_section();

		/* =============== ESTILO: tarjeta =============== */
		$this->start_controls_section( 'estilo_tarjeta', array( 'label' => 'Tarjeta: bordes y sombras', 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->start_controls_tabs( 'tabs_tarjeta' );

		$this->start_controls_tab( 'tab_normal', array( 'label' => 'Normal' ) );
		$this->add_control( 'fondo_tarjeta', array(
			'label'     => 'Color de fondo',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array( '{{WRAPPER}} .ms-card' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_group_control( Group_Control_Border::get_type(), array(
			'name'           => 'borde',
			'selector'       => '{{WRAPPER}} .ms-card',
			'fields_options' => array(
				'border' => array( 'default' => 'solid' ),
				'width'  => array( 'default' => array( 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'isLinked' => true ) ),
				'color'  => array( 'default' => '#0067FF' ),
			),
		) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name'           => 'sombra',
			'selector'       => '{{WRAPPER}} .ms-card',
			'fields_options' => array(
				'box_shadow_type' => array( 'default' => 'yes' ),
				'box_shadow'      => array( 'default' => array( 'horizontal' => 0, 'vertical' => 2, 'blur' => 10, 'spread' => 0, 'color' => 'rgba(0,0,0,0.08)' ) ),
			),
		) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_hover', array( 'label' => 'Hover' ) );
		$this->add_control( 'fondo_tarjeta_hover', array(
			'label'     => 'Color de fondo',
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .ms-card:hover' => 'background-color: {{VALUE}};' ),
		) );
		$this->add_control( 'borde_color_hover', array(
			'label'     => 'Color del borde',
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .ms-card:hover' => 'border-color: {{VALUE}};' ),
		) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array(
			'name'           => 'sombra_hover',
			'selector'       => '{{WRAPPER}} .ms-card:hover',
			'fields_options' => array(
				'box_shadow_type' => array( 'default' => 'yes' ),
				'box_shadow'      => array( 'default' => array( 'horizontal' => 0, 'vertical' => 12, 'blur' => 28, 'spread' => 0, 'color' => 'rgba(0,103,255,0.25)' ) ),
			),
		) );
		$this->add_control( 'elevacion', array(
			'label'      => 'Elevación al pasar el cursor',
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => -30, 'max' => 30 ) ),
			'default'    => array( 'size' => -6, 'unit' => 'px' ),
			'selectors'  => array( '{{WRAPPER}} .ms-card:hover' => 'transform: translateY({{SIZE}}{{UNIT}});' ),
		) );
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control( 'radio', array(
			'label'      => 'Bordes redondeados',
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'default'    => array( 'top' => '8', 'right' => '8', 'bottom' => '8', 'left' => '8', 'unit' => 'px', 'isLinked' => true ),
			'selectors'  => array( '{{WRAPPER}} .ms-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			'separator'  => 'before',
		) );
		$this->add_responsive_control( 'relleno', array(
			'label'      => 'Espacio interior de la tarjeta',
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', 'em' ),
			'default'    => array( 'top' => '8', 'right' => '8', 'bottom' => '8', 'left' => '8', 'unit' => 'px', 'isLinked' => true ),
			'selectors'  => array( '{{WRAPPER}} .ms-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
		) );

		$this->end_controls_section();

		/* =============== ESTILO: textos =============== */
		$this->start_controls_section( 'estilo_textos', array( 'label' => 'Textos', 'tab' => Controls_Manager::TAB_STYLE ) );

		$this->add_responsive_control( 'alineacion', array(
			'label'     => 'Alineación',
			'type'      => Controls_Manager::CHOOSE,
			'default'   => 'center',
			'options'   => array(
				'left'   => array( 'title' => 'Izquierda', 'icon' => 'eicon-text-align-left' ),
				'center' => array( 'title' => 'Centro', 'icon' => 'eicon-text-align-center' ),
				'right'  => array( 'title' => 'Derecha', 'icon' => 'eicon-text-align-right' ),
			),
			'selectors' => array( '{{WRAPPER}} .ms-cuerpo' => 'text-align: {{VALUE}};' ),
		) );

		$this->add_control( 'tit_encabezado', array( 'label' => 'Título', 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'color_titulo', array(
			'label'     => 'Color',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111827',
			'selectors' => array( '{{WRAPPER}} .ms-titulo' => 'color: {{VALUE}};' ),
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'tipo_titulo', 'selector' => '{{WRAPPER}} .ms-titulo' ) );

		$this->add_control( 'desc_encabezado', array( 'label' => 'Descripción', 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'color_desc', array(
			'label'     => 'Color',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#6b7280',
			'selectors' => array( '{{WRAPPER}} .ms-desc' => 'color: {{VALUE}};' ),
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'tipo_desc', 'selector' => '{{WRAPPER}} .ms-desc' ) );

		$this->add_control( 'vm_encabezado', array( 'label' => '"Ver más"', 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control( 'color_vermas', array(
			'label'     => 'Color',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#0067FF',
			'selectors' => array( '{{WRAPPER}} .ms-vermas' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'color_vermas_hover', array(
			'label'     => 'Color al pasar el cursor',
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .ms-card:hover .ms-vermas' => 'color: {{VALUE}};' ),
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'tipo_vermas', 'selector' => '{{WRAPPER}} .ms-vermas' ) );

		$this->end_controls_section();
	}

	/** Imagen (HTML) de un campo MEDIA, o de la destacada de la entrada. */
	private function html_imagen( $media, $post, $alt, $clase, $usar_destacada ) {
		$attr = array( 'class' => $clase, 'alt' => $alt, 'loading' => 'lazy' );
		if ( ! empty( $media['id'] ) ) {
			return wp_get_attachment_image( (int) $media['id'], 'large', false, $attr );
		}
		if ( ! empty( $media['url'] ) ) {
			return '<img class="' . esc_attr( $clase ) . '" src="' . esc_url( $media['url'] ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy">';
		}
		if ( $usar_destacada && $post && has_post_thumbnail( $post ) ) {
			return get_the_post_thumbnail( $post, 'large', $attr );
		}
		return '';
	}

	private function estilos_base() {
		return '.ms-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px}'
		. '@media(max-width:1024px){.ms-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}'
		. '@media(max-width:767px){.ms-grid{grid-template-columns:1fr}}'
		. '.ms-card{display:flex;flex-direction:column;position:relative;overflow:hidden;box-sizing:border-box;height:100%;background:#fff;color:inherit;text-decoration:none;transition:transform .3s ease,box-shadow .3s ease,border-color .3s ease,background-color .3s ease}'
		. '.ms-card:hover,.ms-card:focus{text-decoration:none;color:inherit}'
		. '.ms-img{position:relative;height:260px;overflow:hidden}'
		. '.ms-img img{position:absolute;inset:0;width:100%;height:100%;max-width:none;margin:0;object-fit:cover;transition:opacity .5s ease,transform .5s ease}'
		. '.ms-img .ms-img__hover{opacity:0}'
		. '.ms-card:hover .ms-img__hover,.ms-card:focus-visible .ms-img__hover{opacity:1}'
		. '.ms-tiene-hover:hover .ms-img__principal,.ms-tiene-hover:focus-visible .ms-img__principal{opacity:0}'
		. '.ms--zoom .ms-card:hover .ms-img img{transform:scale(1.06)}'
		. '.ms-cuerpo{display:flex;flex-direction:column;flex:1;padding:12px 8px 16px;text-align:center}'
		. '.ms-titulo{margin:0 0 8px;font-size:1.3rem;line-height:1.3;color:#111827}'
		. '.ms-desc{margin:0 0 12px;font-size:.95rem;line-height:1.6;color:#6b7280}'
		. '.ms-vermas{margin-top:auto;font-weight:500;color:#0067FF;transition:color .25s}'
		. '.ms-card:hover .ms-vermas{text-decoration:underline}'
		. '@media(prefers-reduced-motion:reduce){.ms-card,.ms-img img{transition:none!important}}';
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		if ( empty( $s['servicios'] ) ) {
			return;
		}

		static $css_impreso = false;
		if ( ! $css_impreso ) {
			echo '<style id="mi-servicios-estilos">' . $this->estilos_base() . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- CSS estático.
			$css_impreso = true;
		}

		$clases = 'ms-grid' . ( 'fundido_zoom' === $s['efecto'] ? ' ms--zoom' : '' );
		echo '<div class="' . esc_attr( $clases ) . '">';

		foreach ( $s['servicios'] as $it ) {
			$post = null;
			if ( 'entrada' === $it['origen'] && ! empty( $it['entrada'] ) ) {
				$post = get_post( (int) $it['entrada'] );
				if ( ! $post || 'publish' !== $post->post_status ) {
					$post = null;
				}
			}

			$titulo = ! empty( $it['titulo'] ) ? $it['titulo'] : ( $post ? get_the_title( $post ) : '' );

			$desc = '';
			if ( ! empty( $it['descripcion'] ) ) {
				$desc = $it['descripcion'];
			} elseif ( $post ) {
				$base = $post->post_excerpt ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
				$desc = wp_trim_words( $base, 22 );
			}

			$url   = $post ? get_permalink( $post ) : ( ! empty( $it['enlace']['url'] ) ? $it['enlace']['url'] : '' );
			$nueva = ( 'yes' === $s['nueva_pestana'] ) || ( ! $post && ! empty( $it['enlace']['is_external'] ) );

			$img   = $this->html_imagen( isset( $it['imagen'] ) ? $it['imagen'] : array(), $post, $titulo, 'ms-img__principal', true );
			$hover = $this->html_imagen( isset( $it['imagen_hover'] ) ? $it['imagen_hover'] : array(), $post, $titulo, 'ms-img__hover', false );

			$clase_card = 'ms-card' . ( $hover ? ' ms-tiene-hover' : '' );
			if ( $url ) {
				printf(
					'<a class="%s" href="%s"%s>',
					esc_attr( $clase_card ),
					esc_url( $url ),
					$nueva ? ' target="_blank" rel="noopener noreferrer"' : ''
				);
			} else {
				printf( '<div class="%s">', esc_attr( $clase_card ) );
			}

			if ( $img || $hover ) {
				echo '<div class="ms-img">' . wp_kses_post( $img ) . wp_kses_post( $hover ) . '</div>';
			}

			echo '<div class="ms-cuerpo">';
			if ( $titulo ) {
				echo '<h3 class="ms-titulo">' . esc_html( $titulo ) . '</h3>';
			}
			if ( 'yes' === $s['mostrar_desc'] && $desc ) {
				echo '<p class="ms-desc">' . esc_html( $desc ) . '</p>';
			}
			if ( 'yes' === $s['mostrar_vermas'] ) {
				echo '<span class="ms-vermas">' . esc_html( $s['texto_vermas'] ? $s['texto_vermas'] : 'Ver más' ) . '</span>';
			}
			echo '</div>';

			echo $url ? '</a>' : '</div>';
		}

		echo '</div>';
	}
}
