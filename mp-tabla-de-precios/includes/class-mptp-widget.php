<?php
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Widget_Base;

class MPTP_Widget extends Widget_Base {

	/* Cuántas filas de características se pueden colorear una por una. */
	const FILAS = 10;

	public function get_name() {
		return 'mp_tabla_precios';
	}

	public function get_title() {
		return 'MP tabla de precios v' . MPTP_VERSION;
	}

	public function get_icon() {
		return 'eicon-price-table';
	}

	public function get_categories() {
		return [ 'mp-widgets', 'general' ];
	}

	public function get_keywords() {
		return [ 'precios', 'tabla', 'planes', 'pricing', 'price', 'table', 'plan', 'mp' ];
	}

	public function get_style_depends() {
		return [ 'mp-tabla-precios', 'mp-pago-qr' ];
	}

	public function get_script_depends() {
		return [ 'mp-tabla-precios', 'mp-pago-qr' ];
	}

	/* ------------------------------------------------------------------ */
	/*  CONTROLES                                                         */
	/* ------------------------------------------------------------------ */
	protected function register_controls() {
		$d = 'mp-tabla-de-precios';

		/* ============ CONTENIDO: PLANES ============ */
		$this->start_controls_section( 'section_plans', [ 'label' => __( 'Planes', $d ) ] );

		$r = new Repeater();

		$r->add_control( 'plan_name', [
			'label'       => __( 'Nombre del plan', $d ),
			'type'        => Controls_Manager::TEXT,
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => __( 'Ej: Básico', $d ),
		] );
		$r->add_control( 'show_plan', [
			'label'       => __( 'Mostrar este plan', $d ),
			'description' => __( 'Desactívalo para ocultar el plan sin borrarlo.', $d ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
		] );
		$r->add_control( 'featured', [
			'label'       => __( 'Plan destacado (más grande)', $d ),
			'type'        => Controls_Manager::SWITCHER,
		] );
		$r->add_control( 'badge', [
			'label'       => __( 'Insignia (opcional)', $d ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'Ej: Más popular', $d ),
		] );

		$r->add_control( 'h_titulo', [
			'label'       => __( 'Título y etiqueta de este plan', $d ),
			'description' => __( 'Tienen prioridad sobre Estilo → Nombre del plan y Estilo → Insignia. Vacío: queda como los demás planes.', $d ),
			'type'        => Controls_Manager::HEADING,
			'separator'   => 'before',
		] );
		$r->add_control( 'titulo_color', [
			'label'     => __( 'Color del título', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .mpt-name' => 'color: {{VALUE}};' ],
		] );
		$r->add_responsive_control( 'titulo_tam', [
			'label'       => __( 'Tamaño del título', $d ),
			'description' => __( 'Bájalo si el nombre ocupa dos líneas y el precio queda más abajo que en los demás planes.', $d ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ 'px' ],
			'range'       => [ 'px' => [ 'min' => 12, 'max' => 60 ] ],
			'selectors'   => [ '{{WRAPPER}} {{CURRENT_ITEM}} .mpt-name' => 'font-size: {{SIZE}}{{UNIT}};' ],
		] );
		$r->add_control( 'etiqueta_color', [
			'label'     => __( 'Etiqueta de arriba: color del texto', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .mpt-badge' => 'color: {{VALUE}};' ],
		] );
		$r->add_control( 'etiqueta_bg', [
			'label'     => __( 'Etiqueta de arriba: color de fondo', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .mpt-badge' => 'background-color: {{VALUE}};' ],
		] );

		$r->add_control( 'h_form', [
			'label'     => __( 'Formulario de prueba gratis', $d ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$r->add_control( 'button_action', [
			'label'       => __( 'Al pulsar el botón', $d ),
			'description' => __( 'Automático: abre el formulario si el plan dice «gratis», «prueba» o «demo» en su nombre o en su botón.', $d ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'options'     => [
				'auto' => __( 'Automático', $d ),
				'link' => __( 'Abrir el enlace', $d ),
				'form' => __( 'Abrir el formulario de prueba gratis', $d ),
			],
		] );
		$r->add_control( 'form_correos', [
			'label'       => __( 'Correos que reciben las solicitudes', $d ),
			'description' => __( 'Uno por línea o separados por comas, hasta 10. Los visitantes no los ven. Solo se usan si este plan abre el formulario.', $d ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 4,
			'placeholder' => 'ventas@tusitio.com',
			'ai'          => [ 'active' => false ],
			'condition'   => [ 'button_action!' => 'link' ],
		] );
		$r->add_control( 'form_aviso', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => MPTP_Prueba::aviso_editor(),
			'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			'condition'       => [ 'button_action!' => 'link' ],
		] );

		$r->add_control( 'qr_plan', [
			'label'       => __( 'Pago con QR Bre-B', $d ),
			'description' => __( 'Automático: lo reconoce por el nombre del plan (Estándar, Premium o Profesional). El valor lo da AcuiSuite.', $d ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'auto',
			'separator'   => 'before',
			'options'     => [ 'auto' => __( 'Automático', $d ) ] + MPTP_QR::PLANES + [ 'no' => __( 'No usar: abrir el enlace', $d ) ],
			'condition'   => [ 'button_action!' => 'form' ],
		] );

		$r->add_control( 'h_price', [
			'label'     => __( 'Precio (mensual)', $d ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$r->add_control( 'currency', [
			'label'   => __( 'Moneda', $d ),
			'type'    => Controls_Manager::TEXT,
			'default' => '$',
		] );
		$r->add_control( 'price', [
			'label'       => __( 'Precio', $d ),
			'type'        => Controls_Manager::TEXT,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => '11',
		] );
		$r->add_control( 'cents', [
			'label'       => __( 'Decimales (opcional)', $d ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '99',
		] );
		$r->add_control( 'period', [
			'label'       => __( 'Periodo (opcional)', $d ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( '/mes', $d ),
		] );

		$r->add_control( 'h_price_s', [
			'label'       => __( 'Precio semestral (opcional)', $d ),
			'description' => __( 'Se usa cuando el periodo semestral está activo. Si lo dejas vacío se mantiene el precio mensual.', $d ),
			'type'        => Controls_Manager::HEADING,
			'separator'   => 'before',
		] );
		$r->add_control( 'price_s', [
			'label'       => __( 'Precio semestral', $d ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '59',
		] );
		$r->add_control( 'cents_s', [
			'label' => __( 'Decimales semestral', $d ),
			'type'  => Controls_Manager::TEXT,
		] );
		$r->add_control( 'period_s', [
			'label'       => __( 'Periodo semestral', $d ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( '/semestre', $d ),
		] );
		$r->add_control( 'price_desc_s', [
			'label'       => __( 'Texto bajo el precio (semestral)', $d ),
			'description' => __( 'Vacío: se usa el del periodo mensual.', $d ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 3,
			'dynamic'     => [ 'active' => true ],
		] );
		$r->add_control( 'features_s', [
			'label'       => __( 'Características (semestral)', $d ),
			'description' => __( 'Una por línea. Vacío: se usan las del periodo mensual.', $d ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 8,
			'dynamic'     => [ 'active' => true ],
		] );
		$r->add_control( 'badge_s', [
			'label'       => __( 'Insignia (semestral, opcional)', $d ),
			'description' => __( 'Vacía: se usa la insignia general. Escribe un guion (-) para no mostrar ninguna en este periodo.', $d ),
			'type'        => Controls_Manager::TEXT,
		] );
		$r->add_control( 'h_price_a', [
			'label'       => __( 'Precio anual (opcional)', $d ),
			'description' => __( 'Se usa cuando el periodo anual está activo. Si lo dejas vacío se mantiene el precio mensual.', $d ),
			'type'        => Controls_Manager::HEADING,
			'separator'   => 'before',
		] );
		$r->add_control( 'price_a', [
			'label'       => __( 'Precio anual', $d ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => '99',
		] );
		$r->add_control( 'cents_a', [
			'label'       => __( 'Decimales anual', $d ),
			'type'        => Controls_Manager::TEXT,
		] );
		$r->add_control( 'period_a', [
			'label'       => __( 'Periodo anual', $d ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( '/año', $d ),
		] );
		$r->add_control( 'price_desc_a', [
			'label'       => __( 'Texto bajo el precio (anual)', $d ),
			'description' => __( 'Vacío: se usa el del periodo mensual.', $d ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 3,
			'dynamic'     => [ 'active' => true ],
		] );
		$r->add_control( 'features_a', [
			'label'       => __( 'Características (anual)', $d ),
			'description' => __( 'Una por línea. Vacío: se usan las del periodo mensual.', $d ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 8,
			'dynamic'     => [ 'active' => true ],
		] );
		$r->add_control( 'badge_a', [
			'label'       => __( 'Insignia (anual, opcional)', $d ),
			'description' => __( 'Vacía: se usa la insignia general. Escribe un guion (-) para no mostrar ninguna en este periodo.', $d ),
			'type'        => Controls_Manager::TEXT,
		] );

		$r->add_control( 'price_desc', [
			'label'     => __( 'Texto bajo el precio (mensual)', $d ),
			'type'      => Controls_Manager::TEXTAREA,
			'rows'      => 3,
			'dynamic'   => [ 'active' => true ],
			'separator' => 'before',
		] );

		$r->add_control( 'features', [
			'label'       => __( 'Características (mensual)', $d ),
			'description' => __( 'Una por línea. Empieza la línea con un guion (-) para marcarla como no incluida. También se usan en semestral y anual si allá las dejas vacías.', $d ),
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 8,
			'dynamic'     => [ 'active' => true ],
			'separator'   => 'before',
		] );

		/* Colores de las filas de características. La fila propia va después de las alternadas: gana sobre ellas. */
		$fila = '{{WRAPPER}} {{CURRENT_ITEM}} .mpt-feat:nth-child';
		$r->add_control( 'h_filas', [
			'label'       => __( 'Colores de las filas de características', $d ),
			'description' => __( 'Aplican solo a este plan. Vacío: queda el color de siempre.', $d ),
			'type'        => Controls_Manager::HEADING,
			'separator'   => 'before',
		] );
		$r->add_control( 'fila_impar_bg', [
			'label'     => __( 'Fondo de las filas 1, 3, 5…', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $fila . '(odd)' => 'background-color: {{VALUE}};' ],
		] );
		$r->add_control( 'fila_par_bg', [
			'label'     => __( 'Fondo de las filas 2, 4, 6…', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ $fila . '(even)' => 'background-color: {{VALUE}};' ],
		] );
		$r->add_control( 'filas_propias', [
			'label'       => __( 'Escoger el color fila por fila', $d ),
			'description' => sprintf( __( 'Fondo y texto propios para cada una de las primeras %d filas. El color del texto también cambia el icono.', $d ), self::FILAS ),
			'type'        => Controls_Manager::SWITCHER,
		] );
		for ( $n = 1; $n <= self::FILAS; $n++ ) {
			$r->add_control( 'fila_' . $n . '_bg', [
				'label'     => sprintf( __( 'Fila %d: fondo', $d ), $n ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $fila . '(' . $n . ')' => 'background-color: {{VALUE}};' ],
				'condition' => [ 'filas_propias' => 'yes' ],
				'separator' => 'before',
			] );
			$r->add_control( 'fila_' . $n . '_color', [
				'label'     => sprintf( __( 'Fila %d: texto', $d ), $n ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $fila . '(' . $n . ')' => 'color: {{VALUE}}; --mpt-icon: {{VALUE}};' ],
				'condition' => [ 'filas_propias' => 'yes' ],
			] );
		}

		$r->add_control( 'button_text', [
			'label'     => __( 'Texto del botón', $d ),
			'type'      => Controls_Manager::TEXT,
			'dynamic'   => [ 'active' => true ],
			'separator' => 'before',
		] );
		$r->add_control( 'button_link', [
			'label'       => __( 'Enlace del botón (mensual)', $d ),
			'description' => __( 'Si la tabla muestra un solo periodo y ese periodo no tiene enlace propio, se usa este.', $d ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => 'https://tusitio.com',
		] );
		$r->add_control( 'button_link_s', [
			'label'       => __( 'Enlace del botón (semestral)', $d ),
			'description' => __( 'Pega aquí el link de pago con el valor semestral. Vacío: se usa el enlace mensual, salvo que sea un link de pago y el precio semestral sea otro; en ese caso el botón sale como «No disponible» para no cobrar un valor equivocado.', $d ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => 'https://checkout.wompi.co/l/…',
		] );
		$r->add_control( 'button_link_a', [
			'label'       => __( 'Enlace del botón (anual)', $d ),
			'description' => __( 'Pega aquí el link de pago con el valor anual. Vacío: se usa el enlace mensual, salvo que sea un link de pago y el precio anual sea otro; en ese caso el botón sale como «No disponible» para no cobrar un valor equivocado.', $d ),
			'type'        => Controls_Manager::URL,
			'dynamic'     => [ 'active' => true ],
			'placeholder' => 'https://checkout.wompi.co/l/…',
		] );

		$r->add_control( 'h_btn_colors', [
			'label'       => __( 'Colores del botón de este plan', $d ),
			'description' => __( 'Tienen prioridad sobre los colores generales del botón (Estilo → Botón).', $d ),
			'type'        => Controls_Manager::HEADING,
			'separator'   => 'before',
		] );
		$r->add_control( 'button_bg', [
			'label'     => __( 'Color de fondo del botón', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .mpt-btn' => 'background-color: {{VALUE}};' ],
		] );
		$r->add_control( 'button_color', [
			'label'     => __( 'Color del texto del botón', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .mpt-btn' => 'color: {{VALUE}};' ],
		] );
		$r->add_control( 'button_bg_hover', [
			'label'     => __( 'Color de fondo (hover)', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .mpt-btn:hover' => 'background-color: {{VALUE}};' ],
		] );
		$r->add_control( 'button_color_hover', [
			'label'     => __( 'Color del texto (hover)', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .mpt-btn:hover' => 'color: {{VALUE}};' ],
		] );

		$r->add_control( 'h_colors', [
			'label'     => __( 'Colores del plan', $d ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$r->add_control( 'fill_mode', [
			'label'       => __( 'Tipo de relleno', $d ),
			'description' => __( 'También puedes quitar los colores de abajo: un plan sin colores queda sin relleno.', $d ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'gradient',
			'options'     => [
				'gradient' => __( 'Degradado (color principal → secundario)', $d ),
				'solid'    => __( 'Sólido (solo color principal)', $d ),
				'none'     => __( 'Sin relleno', $d ),
			],
		] );
		$r->add_control( 'color_1', [
			'label'   => __( 'Color principal (claro)', $d ),
			'type'    => Controls_Manager::COLOR,
			'default' => '#ec2fb1',
		] );
		$r->add_control( 'color_2', [
			'label'   => __( 'Color secundario (oscuro)', $d ),
			'type'    => Controls_Manager::COLOR,
			'default' => '#a21caf',
		] );

		$r->add_control( 'h_border', [
			'label'     => __( 'Borde del plan', $d ),
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );
		$r->add_control( 'border_style', [
			'label'   => __( 'Estilo del borde', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'default',
			'options' => [
				'default' => __( 'Igual que los demás planes', $d ),
				'none'    => __( 'Sin borde', $d ),
				'solid'   => __( 'Sólido', $d ),
				'dashed'  => __( 'Rayas', $d ),
				'dotted'  => __( 'Puntos', $d ),
				'double'  => __( 'Doble', $d ),
			],
		] );
		$r->add_control( 'border_width', [
			'label'      => __( 'Grosor del borde', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 16 ] ],
			'condition'  => [ 'border_style!' => 'none' ],
		] );
		$r->add_control( 'border_color', [
			'label'     => __( 'Color del borde', $d ),
			'type'      => Controls_Manager::COLOR,
			'condition' => [ 'border_style!' => 'none' ],
		] );

		$this->add_control( 'plans', [
			'label'       => __( 'Columnas / planes', $d ),
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ plan_name || "Plan" }}}',
			'default'     => [
				[ 'color_1' => '#ec2fb1', 'color_2' => '#a21caf' ],
				[ 'color_1' => '#19c6f5', 'color_2' => '#2b7fef' ],
				[ 'color_1' => '#ffc107', 'color_2' => '#f57c00' ],
				[ 'color_1' => '#ff3d14', 'color_2' => '#b81f0b' ],
			],
		] );

		$this->end_controls_section();

		/* ============ CONTENIDO: DISEÑO ============ */
		$this->start_controls_section( 'section_layout', [ 'label' => __( 'Diseño', $d ) ] );

		$this->add_responsive_control( 'columns', [
			'label'          => __( 'Columnas por fila', $d ),
			'type'           => Controls_Manager::SELECT,
			'default'        => '4',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ],
			'selectors'      => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-cols: {{VALUE}};' ],
		] );
		$this->add_responsive_control( 'gap', [
			'label'      => __( 'Espacio entre columnas', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'size' => 28, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_responsive_control( 'card_max_width', [
			'label'      => __( 'Ancho máximo de cada plan', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 180, 'max' => 700 ] ],
			'selectors'  => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-maxw: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_control( 'header_strip', [
			'label'     => __( 'Franja clara superior en el encabezado', $d ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'separator' => 'before',
		] );
		$this->add_control( 'stripes', [
			'label'   => __( 'Filas alternadas en la lista', $d ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'icon_style', [
			'label'   => __( 'Icono de cada característica', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'circle',
			'options' => [
				'circle' => __( 'Círculo', $d ),
				'check'  => __( 'Check ✓', $d ),
				'dot'    => __( 'Punto', $d ),
				'star'   => __( 'Estrella ★', $d ),
				'arrow'  => __( 'Flecha →', $d ),
				'none'   => __( 'Sin icono', $d ),
			],
		] );
		$this->add_control( 'features_align', [
			'label'     => __( 'Alineación de la lista', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'flex-start',
			'options'   => [
				'flex-start' => __( 'Izquierda', $d ),
				'center'     => __( 'Centro', $d ),
			],
			'selectors' => [ '{{WRAPPER}} .mpt-feat' => 'justify-content: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		/* ============ CONTENIDO: PERIODOS ============ */
		$this->start_controls_section( 'section_billing', [ 'label' => __( 'Periodos (mensual / semestral / anual)', $d ) ] );

		$this->add_control( 'billing_on_m', [
			'label'   => __( 'Activar periodo mensual', $d ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'billing_on_s', [
			'label'   => __( 'Activar periodo semestral', $d ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'billing_on_a', [
			'label'   => __( 'Activar periodo anual', $d ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		] );
		$this->add_control( 'billing_default', [
			'label'       => __( 'Periodo mostrado al cargar', $d ),
			'description' => __( 'Si ese periodo está desactivado, se usa el primero activo.', $d ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'monthly',
			'options'     => [
				'monthly'    => __( 'Mensual', $d ),
				'semiannual' => __( 'Semestral', $d ),
				'annual'     => __( 'Anual', $d ),
			],
		] );
		$this->add_control( 'billing', [
			'label'       => __( 'Mostrar selector de periodo', $d ),
			'description' => __( 'Permite al visitante alternar entre los periodos activos. Si solo hay un periodo activo, el selector no se muestra.', $d ),
			'type'        => Controls_Manager::SWITCHER,
			'separator'   => 'before',
		] );
		$this->add_control( 'billing_label_m', [
			'label'     => __( 'Etiqueta mensual', $d ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Mensual', $d ),
			'condition' => [ 'billing' => 'yes', 'billing_on_m' => 'yes' ],
		] );
		$this->add_control( 'billing_label_s', [
			'label'     => __( 'Etiqueta semestral', $d ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Semestral', $d ),
			'condition' => [ 'billing' => 'yes', 'billing_on_s' => 'yes' ],
		] );
		$this->add_control( 'billing_save_s', [
			'label'       => __( 'Etiqueta de ahorro semestral (opcional)', $d ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'Ahorra 10%', $d ),
			'condition'   => [ 'billing' => 'yes', 'billing_on_s' => 'yes' ],
		] );
		$this->add_control( 'billing_label_a', [
			'label'     => __( 'Etiqueta anual', $d ),
			'type'      => Controls_Manager::TEXT,
			'default'   => __( 'Anual', $d ),
			'condition' => [ 'billing' => 'yes', 'billing_on_a' => 'yes' ],
		] );
		$this->add_control( 'billing_save', [
			'label'       => __( 'Etiqueta de ahorro anual (opcional)', $d ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'Ahorra 20%', $d ),
			'condition'   => [ 'billing' => 'yes', 'billing_on_a' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ============ CONTENIDO: EFECTOS ============ */
		$this->start_controls_section( 'section_effects', [ 'label' => __( 'Efectos', $d ) ] );

		$this->add_control( 'card_hover', [
			'label'   => __( 'Efecto al pasar el cursor por el plan', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'lift',
			'options' => [
				'none'  => __( 'Ninguno', $d ),
				'lift'  => __( 'Elevar', $d ),
				'scale' => __( 'Agrandar', $d ),
				'glow'  => __( 'Resplandor', $d ),
			],
		] );
		$this->add_control( 'btn_hover', [
			'label'   => __( 'Efecto del botón al pasar el cursor', $d ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'scale',
			'options' => [
				'none'   => __( 'Ninguno', $d ),
				'lift'   => __( 'Elevar', $d ),
				'scale'  => __( 'Agrandar', $d ),
				'glow'   => __( 'Resplandor', $d ),
				'invert' => __( 'Invertir colores', $d ),
			],
		] );
		$this->add_control( 'fx_shine', [
			'label' => __( 'Brillo que cruza el encabezado', $d ),
			'type'  => Controls_Manager::SWITCHER,
		] );
		$this->add_control( 'speed', [
			'label'      => __( 'Velocidad de transición (ms)', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 100, 'max' => 1200, 'step' => 50 ] ],
			'default'    => [ 'size' => 350, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-speed: {{SIZE}}ms;' ],
		] );
		$this->add_control( 'entrance', [
			'label'     => __( 'Animación de entrada (al hacer scroll)', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'fade-up',
			'separator' => 'before',
			'options'   => [
				'none'    => __( 'Ninguna', $d ),
				'fade'    => __( 'Aparecer', $d ),
				'fade-up' => __( 'Subir y aparecer', $d ),
				'fade-down' => __( 'Bajar y aparecer', $d ),
				'zoom-in' => __( 'Zoom', $d ),
				'flip'    => __( 'Giro 3D', $d ),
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

		$this->end_controls_section();

		/* ============ ESTILO: TARJETA ============ */
		$this->start_controls_section( 'section_style_card', [
			'label' => __( 'Tarjeta del plan', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_control( 'card_radius', [
			'label'      => __( 'Bordes redondeados', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'default'    => [ 'top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8, 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [
				'{{WRAPPER}} .mpt-plan' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );
		$this->add_control( 'plan_border_style', [
			'label'     => __( 'Borde (todos los planes)', $d ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'none',
			'options'   => [
				'none'   => __( 'Sin borde', $d ),
				'solid'  => __( 'Sólido', $d ),
				'dashed' => __( 'Rayas', $d ),
				'dotted' => __( 'Puntos', $d ),
				'double' => __( 'Doble', $d ),
			],
			'selectors' => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-bs: {{VALUE}};' ],
		] );
		$this->add_control( 'plan_border_width', [
			'label'      => __( 'Grosor del borde', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 16 ] ],
			'default'    => [ 'size' => 2, 'unit' => 'px' ],
			'selectors'  => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-bw: {{SIZE}}{{UNIT}};' ],
			'condition'  => [ 'plan_border_style!' => 'none' ],
		] );
		$this->add_control( 'plan_border_color', [
			'label'     => __( 'Color del borde', $d ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e2e5ea',
			'selectors' => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-bc: {{VALUE}};' ],
			'condition' => [ 'plan_border_style!' => 'none' ],
		] );
		$this->add_control( 'featured_scale', [
			'label'      => __( 'Escala del plan destacado', $d ),
			'type'       => Controls_Manager::SLIDER,
			'range'      => [ 'px' => [ 'min' => 1, 'max' => 1.2, 'step' => 0.01 ] ],
			'default'    => [ 'size' => 1.05 ],
			'selectors'  => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-fscale: {{SIZE}};' ],
		] );
		$this->start_controls_tabs( 'card_tabs' );
		$this->start_controls_tab( 'card_tab_n', [ 'label' => __( 'Normal', $d ) ] );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow',
			'selector' => '{{WRAPPER}} .mpt-plan',
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'card_tab_h', [ 'label' => __( 'Hover', $d ) ] );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'card_shadow_hover',
			'selector' => '{{WRAPPER}} .mpt-plan:hover',
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ============ ESTILO: ENCABEZADO ============ */
		$this->start_controls_section( 'section_style_header', [
			'label' => __( 'Encabezado (nombre del plan)', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_control( 'name_color', [
			'label'     => __( 'Color del texto', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-name' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'name_typography',
			'selector' => '{{WRAPPER}} .mpt-name',
		] );
		$this->add_group_control( Group_Control_Text_Shadow::get_type(), [
			'name'     => 'name_shadow',
			'selector' => '{{WRAPPER}} .mpt-name',
		] );
		$this->add_responsive_control( 'header_padding', [
			'label'      => __( 'Relleno', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [
				'{{WRAPPER}} .mpt-name' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );
		$this->end_controls_section();

		/* ============ ESTILO: PRECIO ============ */
		$this->start_controls_section( 'section_style_price', [
			'label' => __( 'Precio', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_control( 'price_color', [
			'label'       => __( 'Color del precio (todos los planes)', $d ),
			'description' => __( 'Si lo dejas vacío usa el color principal de cada plan.', $d ),
			'type'        => Controls_Manager::COLOR,
			'selectors'   => [ '{{WRAPPER}} .mpt-price' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'price_typography',
			'selector' => '{{WRAPPER}} .mpt-price',
		] );
		$this->add_control( 'desc_color', [
			'label'     => __( 'Color del texto bajo el precio', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-pdesc' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'desc_typography',
			'selector' => '{{WRAPPER}} .mpt-pdesc',
		] );
		$this->add_control( 'pa_bg', [
			'label'     => __( 'Fondo de la franja del precio', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-pa-bg: {{VALUE}}; --mpt-pa-bg-user: {{VALUE}};' ],
			'separator' => 'before',
		] );
		$this->add_control( 'pcard_bg', [
			'label'     => __( 'Fondo de la caja del precio', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-pricecard' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_control( 'pcard_radius', [
			'label'      => __( 'Bordes de la caja del precio', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [
				'{{WRAPPER}} .mpt-pricecard' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'pcard_shadow',
			'selector' => '{{WRAPPER}} .mpt-pricecard',
		] );
		$this->end_controls_section();

		/* ============ ESTILO: CARACTERÍSTICAS ============ */
		$this->start_controls_section( 'section_style_feat', [
			'label' => __( 'Lista de características', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_control( 'feat_color', [
			'label'     => __( 'Color del texto', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-feat' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'feat_typography',
			'selector' => '{{WRAPPER}} .mpt-feat',
		] );
		$this->add_control( 'icon_color', [
			'label'     => __( 'Color del icono', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-icon: {{VALUE}};' ],
		] );
		$this->add_control( 'icon_size', [
			'label'      => __( 'Tamaño del icono', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 6, 'max' => 30 ] ],
			'selectors'  => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-icon-size: {{SIZE}}px;' ],
		] );
		$this->add_control( 'stripe_opacity', [
			'label'      => __( 'Intensidad de las filas alternadas', $d ),
			'type'       => Controls_Manager::SLIDER,
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 0.5, 'step' => 0.01 ] ],
			'selectors'  => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-stripe: {{SIZE}};' ],
			'condition'  => [ 'stripes' => 'yes' ],
		] );
		$this->add_responsive_control( 'feat_padding', [
			'label'      => __( 'Relleno de cada fila', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [
				'{{WRAPPER}} .mpt-feat' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );
		$this->end_controls_section();

		/* ============ ESTILO: BOTÓN ============ */
		$this->start_controls_section( 'section_style_btn', [
			'label' => __( 'Botón', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'btn_typography',
			'selector' => '{{WRAPPER}} .mpt-btn',
		] );
		$this->start_controls_tabs( 'btn_tabs' );
		$this->start_controls_tab( 'btn_tab_n', [ 'label' => __( 'Normal', $d ) ] );
		$this->add_control( 'btn_color', [
			'label'     => __( 'Color del texto', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-btn' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_bg', [
			'label'     => __( 'Color de fondo', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-btn' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_tab_h', [ 'label' => __( 'Hover', $d ) ] );
		$this->add_control( 'btn_hcolor', [
			'label'     => __( 'Color del texto', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-btn:hover' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'btn_hbg', [
			'label'     => __( 'Color de fondo', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-btn:hover' => 'background-color: {{VALUE}};' ],
		] );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control( 'btn_width', [
			'label'      => __( 'Ancho del botón', $d ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 30, 'max' => 100 ] ],
			'selectors'  => [ '{{WRAPPER}} .mpt-btn' => 'width: {{SIZE}}%;' ],
			'separator'  => 'before',
		] );
		$this->add_control( 'btn_radius', [
			'label'      => __( 'Bordes redondeados', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'selectors'  => [
				'{{WRAPPER}} .mpt-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );
		$this->add_responsive_control( 'btn_padding', [
			'label'      => __( 'Relleno', $d ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'selectors'  => [
				'{{WRAPPER}} .mpt-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'btn_shadow',
			'selector' => '{{WRAPPER}} .mpt-btn',
		] );
		$this->end_controls_section();

		/* ============ ESTILO: INSIGNIA ============ */
		$this->start_controls_section( 'section_style_ventana', [
			'label' => __( 'Ventana de pago y de demo', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_control( 'ventana_color', [
			'label'       => __( 'Color de la ventana', $d ),
			'description' => __( 'Color del plan: usa el mismo código de color del título; si es gris o negro, el del borde, la etiqueta o el botón. Se ve en la página publicada.', $d ),
			'type'        => Controls_Manager::SELECT,
			'default'     => 'plan',
			'options'     => [
				'plan' => __( 'Color del plan', $d ),
				'azul' => __( 'Azul original', $d ),
				'otro' => __( 'Otro color', $d ),
			],
		] );
		$this->add_control( 'ventana_otro', [
			'label'     => __( 'Otro color', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-ventana: {{VALUE}};' ],
			'condition' => [ 'ventana_color' => 'otro' ],
		] );
		$this->add_control( 'ventana_oscurecer', [
			'label'       => __( 'Oscurecer (%)', $d ),
			'description' => __( 'En 0 queda el color exacto. Súbalo si la letra blanca no se lee bien.', $d ),
			'type'        => Controls_Manager::SLIDER,
			'size_units'  => [ '%' ],
			'range'       => [ '%' => [ 'min' => 0, 'max' => 40, 'step' => 1 ] ],
			'default'     => [ 'unit' => '%', 'size' => 0 ],
			'condition'   => [ 'ventana_color!' => 'azul' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style_badge', [
			'label' => __( 'Insignia', $d ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );
		$this->add_control( 'badge_color', [
			'label'     => __( 'Color del texto', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-badge' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'badge_bg', [
			'label'     => __( 'Color de fondo', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-badge' => 'background-color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'badge_typography',
			'selector' => '{{WRAPPER}} .mpt-badge',
		] );
		$this->end_controls_section();

		/* ============ ESTILO: SELECTOR ============ */
		$this->start_controls_section( 'section_style_toggle', [
			'label'     => __( 'Selector de periodo', $d ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'billing' => 'yes' ],
		] );
		$this->add_control( 'tg_color', [
			'label'     => __( 'Color del texto', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-opt:not(.mpt-on)' => 'color: {{VALUE}};' ],
		] );
		$this->add_control( 'tg_active_color', [
			'label'     => __( 'Color del texto (opción activa)', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-opt.mpt-on' => 'color: {{VALUE}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'tg_typography',
			'selector' => '{{WRAPPER}} .mpt-opt',
		] );
		$this->add_control( 'tg_off', [
			'label'     => __( 'Fondo del selector', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-sw-off: {{VALUE}};' ],
		] );
		$this->add_control( 'tg_on', [
			'label'     => __( 'Fondo de la opción activa', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-sw-on: {{VALUE}};' ],
		] );
		$this->add_control( 'tg_save_bg', [
			'label'     => __( 'Fondo de la etiqueta de ahorro', $d ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .mpt-wrap' => '--mpt-save-bg: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/*  RENDER                                                            */
	/* ------------------------------------------------------------------ */
	private function safe_color( $value, $fallback ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' !== $value && preg_match( '/^[#\w(),.%\s\-]+$/', $value ) ) {
			return $value;
		}
		return $fallback;
	}

	private function price_html( $cur, $int, $cents, $period ) {
		$html  = '';
		$html .= ( '' !== $cur ) ? '<span class="mpt-cur">' . esc_html( $cur ) . '</span>' : '';
		$html .= '<span class="mpt-int">' . esc_html( $int ) . '</span>';
		$html .= ( '' !== $cents ) ? '<sup class="mpt-cents">' . esc_html( $cents ) . '</sup>' : '';
		$html .= ( '' !== $period ) ? '<span class="mpt-period">' . esc_html( $period ) . '</span>' : '';
		return $html;
	}

	/* Una sola vez si es igual en todos los periodos; si no, una por periodo y el selector muestra la que toca. @C@ = clases del periodo. */
	private function por_periodo( $variants, $arma ) {
		$G = [];
		foreach ( $variants as $k ) {
			$h = $arma( $k );
			if ( '' === $h ) {
				continue;
			}
			$G[ $h ][] = $k;
		}
		$solo = 1 === count( $G ) && count( reset( $G ) ) === count( $variants );
		$o    = '';
		foreach ( $G as $h => $ks ) {
			$c  = $solo ? '' : ' mpt-vv mpt-vv-' . implode( ' mpt-vv-', $ks );
			$o .= str_replace( '@C@', $c, $h );
		}
		return $o;
	}

	/* ¿El enlace cobra un valor fijo en una pasarela de pagos? */
	private function es_link_de_pago( $url ) {
		$host = strtolower( (string) wp_parse_url( trim( (string) $url ), PHP_URL_HOST ) );
		return (bool) preg_match( '/(^|\.)(wompi\.co|bold\.co|epayco\.(co|com)|payulatam\.com|payco\.link|mpago\.(la|li)|mercadopago\.com(\.co)?|paypal\.(com|me)|stripe\.com)$/', $host );
	}

	/*
	 * Enlace del botón en un periodo: [ enlace, falta ].
	 * El propio del periodo o, si está vacío, el mensual. Nunca un link de pago mensual
	 * en un periodo con otro precio: cobraría un valor distinto al que se ve.
	 */
	private function enlace_periodo( $p, $k, $con_selector ) {
		$base = isset( $p['button_link'] ) && is_array( $p['button_link'] ) ? $p['button_link'] : [];
		if ( 'm' === $k ) {
			return [ $base, false ];
		}
		$propio = isset( $p[ 'button_link_' . $k ] ) && is_array( $p[ 'button_link_' . $k ] ) ? $p[ 'button_link_' . $k ] : [];
		if ( ! empty( $propio['url'] ) ) {
			return [ $propio, false ];
		}
		$precio_propio = isset( $p[ 'price_' . $k ] ) && '' !== trim( (string) $p[ 'price_' . $k ] );
		if ( $con_selector && $precio_propio && ! empty( $base['url'] ) && $this->es_link_de_pago( $base['url'] ) ) {
			return [ [], true ];
		}
		return [ $base, false ];
	}

	private function lista( $feats ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $feats );
		$items = [];
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$off = false;
			if ( 0 === strpos( $line, '-' ) ) {
				$off  = true;
				$line = trim( substr( $line, 1 ) );
				if ( '' === $line ) {
					continue;
				}
			}
			$items[] = '<li class="mpt-feat' . ( $off ? ' mpt-off' : '' ) . '"><span class="mpt-ftxt">' . esc_html( $line ) . '</span></li>';
		}
		return implode( '', $items );
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$plans = isset( $s['plans'] ) ? $s['plans'] : [];

		if ( empty( $plans ) ) {
			return;
		}

		$v = function ( $key, $default = '' ) use ( $s ) {
			return ( isset( $s[ $key ] ) && null !== $s[ $key ] ) ? $s[ $key ] : $default;
		};

		$edit = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

		/* Periodos activos */
		$periods = [];
		foreach ( [ 'm' => 'billing_on_m', 's' => 'billing_on_s', 'a' => 'billing_on_a' ] as $k => $ctl ) {
			if ( 'yes' === $v( $ctl, 'yes' ) ) {
				$periods[] = $k;
			}
		}
		if ( empty( $periods ) ) {
			$periods = [ 'm' ];
		}
		$map      = [ 'monthly' => 'm', 'semiannual' => 's', 'annual' => 'a' ];
		$def      = isset( $map[ $v( 'billing_default', 'monthly' ) ] ) ? $map[ $v( 'billing_default', 'monthly' ) ] : 'm';
		$active   = in_array( $def, $periods, true ) ? $def : $periods[0];
		$show_sel = ( 'yes' === $v( 'billing' ) && count( $periods ) > 1 );
		$variants = $show_sel ? $periods : [ $active ];

		$labels = [
			'm' => $v( 'billing_label_m', __( 'Mensual', 'mp-tabla-de-precios' ) ),
			's' => $v( 'billing_label_s', __( 'Semestral', 'mp-tabla-de-precios' ) ),
			'a' => $v( 'billing_label_a', __( 'Anual', 'mp-tabla-de-precios' ) ),
		];
		$saves = [
			'm' => '',
			's' => $v( 'billing_save_s' ),
			'a' => $v( 'billing_save' ),
		];

		$classes = [
			'mpt-wrap',
			'mpt-p-' . $active,
			'mpt-hover-' . $v( 'card_hover', 'lift' ),
			'mpt-btnh-' . $v( 'btn_hover', 'scale' ),
			'mpt-anim-' . $v( 'entrance', 'fade-up' ),
			'mpt-icon-' . $v( 'icon_style', 'circle' ),
		];
		if ( 'yes' === $v( 'stripes' ) ) {
			$classes[] = 'mpt-stripes';
		}
		if ( 'yes' === $v( 'header_strip' ) ) {
			$classes[] = 'mpt-strip';
		}
		if ( 'yes' === $v( 'fx_shine' ) ) {
			$classes[] = 'mpt-shine';
		}

		$this->add_render_attribute( 'wrap', [
			'class'        => $classes,
			'data-stagger' => (int) $v( 'stagger', 0 ),
		] );

		echo '<div ' . $this->get_render_attribute_string( 'wrap' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput

		/* Selector de periodo */
		if ( $show_sel ) {
			echo '<div class="mpt-toggle"><div class="mpt-seg" role="group" aria-label="' . esc_attr__( 'Periodo de facturación', 'mp-tabla-de-precios' ) . '">';
			foreach ( $periods as $k ) {
				$on = ( $k === $active );
				echo '<button type="button" class="mpt-opt' . ( $on ? ' mpt-on' : '' ) . '" data-period="' . esc_attr( $k ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '">' . esc_html( $labels[ $k ] );
				if ( ! empty( $saves[ $k ] ) ) {
					echo '<span class="mpt-save">' . esc_html( $saves[ $k ] ) . '</span>';
				}
				echo '</button>';
			}
			echo '</div></div>';
		}

		$con_formulario = false;
		$con_qr         = false;
		$ventana        = isset( $s['ventana_color'] ) && in_array( $s['ventana_color'], [ 'azul', 'otro' ], true ) ? $s['ventana_color'] : 'plan';
		$oscurecer      = isset( $s['ventana_oscurecer']['size'] ) ? max( 0, min( 40, (int) $s['ventana_oscurecer']['size'] ) ) : 0;

		echo '<div class="mpt-grid" data-mpt-ventana="' . esc_attr( $ventana ) . '" data-mpt-oscurecer="' . esc_attr( $oscurecer ) . '">';

		foreach ( $plans as $i => $p ) {
			if ( 'yes' !== ( isset( $p['show_plan'] ) ? $p['show_plan'] : 'yes' ) ) {
				continue;
			}

			$name   = trim( (string) $p['plan_name'] );
			$cur    = trim( (string) $p['currency'] );
			$price  = trim( (string) $p['price'] );
			$cents  = trim( (string) $p['cents'] );
			$period = trim( (string) $p['period'] );
			$pdesc  = trim( (string) $p['price_desc'] );
			$feats  = (string) $p['features'];
			$btn    = trim( (string) $p['button_text'] );

			// Marcadores de posición solo dentro del editor de Elementor.
			if ( $edit ) {
				if ( '' === $name ) {
					$name = __( 'Nombre del plan', 'mp-tabla-de-precios' );
				}
				$any_price = ( '' !== $price );
				foreach ( [ 's', 'a' ] as $k ) {
					if ( ! empty( $p[ 'price_' . $k ] ) ) {
						$any_price = true;
					}
				}
				if ( ! $any_price ) {
					$price = '0';
					$cents = '00';
				}
				if ( '' === trim( $feats ) ) {
					$feats = __( 'Característica uno', 'mp-tabla-de-precios' ) . "\n" . __( 'Característica dos', 'mp-tabla-de-precios' ) . "\n" . __( 'Característica tres', 'mp-tabla-de-precios' );
				}
				if ( '' === $btn ) {
					$btn = __( 'Tu texto', 'mp-tabla-de-precios' );
				}
			}

			// Colores: si se quitan, el plan queda sin relleno (sin colores predefinidos).
			$fill = isset( $p['fill_mode'] ) ? $p['fill_mode'] : 'gradient';
			$c1   = $this->safe_color( isset( $p['color_1'] ) ? $p['color_1'] : '', '' );
			$c2   = $this->safe_color( isset( $p['color_2'] ) ? $p['color_2'] : '', '' );
			if ( 'none' === $fill ) {
				$c1 = '';
				$c2 = '';
			} elseif ( 'solid' === $fill && '' !== $c1 ) {
				$c2 = $c1;
			}
			if ( '' === $c1 && '' !== $c2 ) {
				$c1 = $c2;
			} elseif ( '' === $c2 && '' !== $c1 ) {
				$c2 = $c1;
			}
			$nofill = ( '' === $c1 && '' === $c2 );

			$vars = $nofill
				? '--mpt-c1:transparent;--mpt-c2:transparent;--mpt-fg:#333333;--mpt-fg2:#111111;--mpt-glow:rgba(0,0,0,.25);'
				: '--mpt-c1:' . $c1 . ';--mpt-c2:' . $c2 . ';--mpt-fg:' . $c1 . ';--mpt-fg2:' . $c2 . ';--mpt-glow:' . $c1 . ';';

			// Borde propio del plan (si no, hereda el borde general).
			$bs = isset( $p['border_style'] ) ? $p['border_style'] : 'default';
			if ( in_array( $bs, [ 'none', 'solid', 'dashed', 'dotted', 'double' ], true ) ) {
				$vars .= '--mpt-bs:' . $bs . ';';
				if ( 'none' !== $bs ) {
					if ( isset( $p['border_width']['size'] ) && '' !== $p['border_width']['size'] ) {
						$vars .= '--mpt-bw:' . (float) $p['border_width']['size'] . 'px;';
					}
					$bc = $this->safe_color( isset( $p['border_color'] ) ? $p['border_color'] : '', '' );
					if ( '' !== $bc ) {
						$vars .= '--mpt-bc:' . $bc . ';';
					}
				}
			}

			$col_key = 'col_' . $i;
			$this->add_render_attribute( $col_key, [
				'class' => 'mpt-col elementor-repeater-item-' . $p['_id'] . ( 'yes' === $p['featured'] ? ' mpt-featured' : '' ) . ( $nofill ? ' mpt-nofill' : '' ),
				'style' => $vars,
			] );

			echo '<div ' . $this->get_render_attribute_string( $col_key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<div class="mpt-plan">';

			/* Lo que cambia según el periodo: insignia, texto bajo el precio y características. */
			$por = function ( $campo, $k, $base ) use ( $p ) {
				if ( 'm' === $k ) {
					return $base;
				}
				$x = isset( $p[ $campo . '_' . $k ] ) ? trim( (string) $p[ $campo . '_' . $k ] ) : '';
				return '' === $x ? $base : $x;
			};
			$badge = isset( $p['badge'] ) ? trim( (string) $p['badge'] ) : '';
			echo $this->por_periodo( $variants, function ( $k ) use ( $por, $badge ) { // phpcs:ignore WordPress.Security.EscapeOutput
				$b = $por( 'badge', $k, $badge );
				return ( '' === $b || '-' === $b ) ? '' : '<span class="mpt-badge@C@">' . esc_html( $b ) . '</span>';
			} );

			/* Encabezado */
			echo '<div class="mpt-header"><h3 class="mpt-name">' . esc_html( $name ) . '</h3></div>';

			/* Precios por periodo */
			$price_html = '';
			foreach ( $variants as $k ) {
				if ( 'm' === $k ) {
					$pr = $price;
					$ce = $cents;
					$pe = $period;
				} else {
					$pr = isset( $p[ 'price_' . $k ] ) ? trim( (string) $p[ 'price_' . $k ] ) : '';
					$ce = isset( $p[ 'cents_' . $k ] ) ? trim( (string) $p[ 'cents_' . $k ] ) : '';
					$pe = isset( $p[ 'period_' . $k ] ) ? trim( (string) $p[ 'period_' . $k ] ) : '';
					if ( '' === $pr ) {
						$pr = $price;
						$ce = $cents;
						$pe = $period;
					}
				}
				if ( '' !== $pr ) {
					$price_html .= '<span class="mpt-pv mpt-pv-' . $k . '">' . $this->price_html( $cur, $pr, $ce, $pe ) . '</span>';
				}
			}

			$desc_html = $this->por_periodo( $variants, function ( $k ) use ( $por, $pdesc ) {
				$t = $por( 'price_desc', $k, $pdesc );
				return '' === $t ? '' : '<div class="mpt-pdesc@C@">' . nl2br( esc_html( $t ) ) . '</div>';
			} );
			if ( '' !== $price_html || '' !== $desc_html ) {
				echo '<div class="mpt-pricearea"><div class="mpt-pricecard">';
				if ( '' !== $price_html ) {
					echo '<div class="mpt-price">' . $price_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo $desc_html; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</div></div>';
			}

			/* Cuerpo: características + botón */
			echo '<div class="mpt-body">';

			echo $this->por_periodo( $variants, function ( $k ) use ( $por, $feats ) { // phpcs:ignore WordPress.Security.EscapeOutput
				return '<ul class="mpt-features@C@">' . $this->lista( $por( 'features', $k, $feats ) ) . '</ul>';
			} );


			if ( '' !== $btn && MPTP_Prueba::aplica( $p ) ) {
				$con_formulario = true;
				echo '<div class="mpt-footer"><a class="mpt-btn" href="#" role="button" aria-haspopup="dialog" data-mpt-prueba="' . esc_attr( $name ) . '" data-mpt-ref="' . esc_attr( MPTP_Prueba::referencia( $this->get_id(), $p['_id'] ) ) . '">' . esc_html( $btn ) . '</a>';
				if ( $edit && MPTP_Prueba::separar_correos( isset( $p['form_correos'] ) ? $p['form_correos'] : '' )[1] ) {
					echo '<div class="mpt-aviso">Revisa los correos del formulario: hay alguno que no es válido o pasan de 10.</div>';
				}
				echo '</div>';
			} elseif ( '' !== $btn && '' !== ( $qr = MPTP_QR::plan( $p ) ) ) {
				$con_qr = true;
				echo $this->por_periodo( $variants, function ( $k ) use ( $p, $i, $btn, $show_sel, $name, $period, $qr ) { // phpcs:ignore WordPress.Security.EscapeOutput
					$pe   = 'm' !== $k && ! empty( $p[ 'price_' . $k ] ) ? ( isset( $p[ 'period_' . $k ] ) ? $p[ 'period_' . $k ] : '' ) : ( 'm' === $k ? $period : '' );
					$me   = MPTP_QR::meses( $k, $pe, $name );
					if ( 'profesional' === $qr && 1 === $me ) { // el Profesional no se vende por meses
						return '<div class="mpt-footer@C@"><span class="mpt-btn mpt-btn-off" aria-disabled="true">' . esc_html__( 'Desde 6 meses', 'mp-tabla-de-precios' ) . '</span></div>';
					}
					$link = $this->enlace_periodo( $p, $k, $show_sel )[0];
					$key  = 'btn_' . $i . '_' . $k;
					if ( ! empty( $link['url'] ) ) {
						$this->add_link_attributes( $key, $link );
					} else {
						$this->add_render_attribute( $key, 'href', '#' );
					}
					$this->add_render_attribute( $key, [ 'class' => 'mpt-btn', 'role' => 'button', 'aria-haspopup' => 'dialog', 'data-mpt-qr' => $qr, 'data-mpt-meses' => $me ] );
					return '<div class="mpt-footer@C@"><a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $btn ) . '</a></div>';
				} );
			} elseif ( '' !== $btn ) {
				echo $this->por_periodo( $variants, function ( $k ) use ( $p, $i, $btn, $show_sel, $edit, $labels ) { // phpcs:ignore WordPress.Security.EscapeOutput
					list( $link, $falta ) = $this->enlace_periodo( $p, $k, $show_sel );
					if ( $falta ) {
						$aviso = $edit ? '<div class="mpt-aviso">' . esc_html( sprintf( 'Falta el enlace del botón para el periodo «%s».', $labels[ $k ] ) ) . '</div>' : '';
						return '<div class="mpt-footer@C@"><span class="mpt-btn mpt-btn-off" aria-disabled="true">' . esc_html__( 'No disponible', 'mp-tabla-de-precios' ) . '</span>' . $aviso . '</div>';
					}
					$btn_key = 'btn_' . $i . '_' . $k;
					$tag     = 'span';
					$this->add_render_attribute( $btn_key, 'class', 'mpt-btn' );
					if ( ! empty( $link['url'] ) ) {
						$tag = 'a';
						$this->add_link_attributes( $btn_key, $link );
					}
					return '<div class="mpt-footer@C@"><' . $tag . ' ' . $this->get_render_attribute_string( $btn_key ) . '>' . esc_html( $btn ) . '</' . $tag . '></div>';
				} );
			}

			echo '</div>'; // .mpt-body
			echo '</div></div>'; // .mpt-plan .mpt-col
		}

		echo '</div>'; // .mpt-grid
		if ( $con_formulario ) {
			echo MPTP_Prueba::ventana( $this->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $con_qr ) {
			echo MPTP_QR::ventana( $this->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>'; // .mpt-wrap
	}
}
