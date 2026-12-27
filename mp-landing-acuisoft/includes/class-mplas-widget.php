<?php
/**
 * Widget «MP Landing AcuiSuite» para Elementor.
 *
 * © mp Landing AcuiSoft · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;

class MPLAS_Widget extends Widget_Base {

	/** Verdadero si algún botón lleva a #prueba-gratis: entonces se agrega el formulario de mp Tabla de Precios. */
	private $con_formulario = false;

	/**
	 * Valores de fábrica que cambian en las páginas de otros productos: [ ajuste => valor ].
	 * Aquí vacío: los de AcuiSuite están escritos en cada control.
	 */
	protected function fabrica() {
		return [];
	}

	/** ¿La página usa la ventana editable de AcuiSuite en el portátil? */
	protected function con_ventana() {
		return true;
	}

	public function get_name() {
		return 'mp_landing_acuisuite';
	}

	public function get_title() {
		return 'MP Landing AcuiSuite v' . MPLAS_VERSION;
	}

	public function get_icon() {
		return 'eicon-laptop';
	}

	public function get_categories() {
		return [ 'mp-widgets', 'general' ];
	}

	public function get_keywords() {
		return [ 'landing', 'acuisuite', 'pagina', 'presentacion', 'herramientas', 'demo', 'acuisoft', 'mp' ];
	}

	public function get_style_depends() {
		return [ 'mp-landing-acuisoft' ];
	}

	/* ------------------------------------------------------------------ */
	/*  CONTROLES                                                         */
	/* ------------------------------------------------------------------ */
	protected function register_controls() {
		$this->controles_secciones();
		$this->controles_portada();
		if ( $this->con_ventana() ) {
			$this->controles_ventana();
		}
		$this->controles_herramientas();
		$this->controles_para_quien();
		$this->controles_asistente();
		$this->controles_pasos();
		$this->controles_demo();
		$this->controles_estilo();
	}

	/** Valor de fábrica de un ajuste, o el de otra página si fabrica() lo cambia. */
	private function de_fabrica( $id, $valor ) {
		$f = $this->fabrica();
		return isset( $f[ $id ] ) ? $f[ $id ] : $valor;
	}

	private function texto( $donde, $id, $label, $default = '', $extra = [] ) {
		$donde->add_control( $id, $extra + [
			'label'       => $label,
			'type'        => Controls_Manager::TEXT,
			'default'     => $donde === $this ? $this->de_fabrica( $id, $default ) : $default,
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
		] );
	}

	private function parrafo( $donde, $id, $label, $default = '', $extra = [] ) {
		$donde->add_control( $id, $extra + [
			'label'   => $label,
			'type'    => Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'default' => $donde === $this ? $this->de_fabrica( $id, $default ) : $default,
			'dynamic' => [ 'active' => true ],
		] );
	}

	private function imagen( $donde, $id, $label, $archivo = '', $extra = [] ) {
		$archivo = $donde === $this ? $this->de_fabrica( $id, $archivo ) : $archivo;
		$donde->add_control( $id, $extra + [
			'label'   => $label,
			'type'    => Controls_Manager::MEDIA,
			'default' => [ 'url' => $archivo ? self::img( $archivo ) : '' ],
			'dynamic' => [ 'active' => true ],
		] );
	}

	private function enlace( $donde, $id, $label, $url = '', $extra = [] ) {
		$url = $donde === $this ? $this->de_fabrica( $id, $url ) : $url;
		$donde->add_control( $id, $extra + [
			'label'       => $label,
			'type'        => Controls_Manager::URL,
			'default'     => [ 'url' => $url ],
			'placeholder' => 'https://tusitio.com',
			'dynamic'     => [ 'active' => true ],
		] );
	}

	private function icono( $donde, $id, $label, $default = '', $extra = [] ) {
		$donde->add_control( $id, $extra + [
			'label'   => $label,
			'type'    => Controls_Manager::SELECT,
			'default' => $donde === $this ? $this->de_fabrica( $id, $default ) : $default,
			'options' => [ '' => 'Ninguno' ] + MPLAS_Iconos::opciones(),
		] );
	}

	private function interruptor( $donde, $id, $label, $default = 'yes', $extra = [] ) {
		$donde->add_control( $id, $extra + [
			'label'   => $label,
			'type'    => Controls_Manager::SWITCHER,
			'default' => $donde === $this ? $this->de_fabrica( $id, $default ) : $default,
		] );
	}

	private function controles_secciones() {
		$this->start_controls_section( 's_secciones', [ 'label' => 'Secciones visibles' ] );
		foreach ( [
			'ver_portada'      => 'Portada',
			'ver_herramientas' => 'Herramientas',
			'ver_para_quien'   => 'Para quién es',
			'ver_asistente'    => 'Asistente (AcuiBoot)',
			'ver_pasos'        => 'Cómo empezar',
			'ver_demo'         => 'Franja de demostración',
		] as $id => $label ) {
			$this->interruptor( $this, $id, $label );
		}
		$this->end_controls_section();
	}

	private function controles_portada() {
		$this->start_controls_section( 's_portada', [ 'label' => 'Portada', 'condition' => [ 'ver_portada' => 'yes' ] ] );
		$this->imagen( $this, 'por_logo', 'Logo', 'acuisuite.png' );
		$this->texto( $this, 'por_nombre1', 'Nombre, primera parte', 'Acui' );
		$this->texto( $this, 'por_nombre2', 'Nombre, segunda parte (en color)', 'Suite' );
		$this->interruptor( $this, 'por_registrada', 'Mostrar el símbolo ®' );
		$this->texto( $this, 'por_lema', 'Lema', 'Suite de herramientas para profesionales' );
		$this->parrafo( $this, 'por_titulo', 'Título', 'Todo tu trabajo técnico en acuicultura, en un solo lugar' );
		$this->parrafo( $this, 'por_texto', 'Texto', 'Presupuestos, visitas, alimento, volúmenes, calidad del agua y formulación: seis herramientas que se abren desde la misma ventana.' );
		$this->texto( $this, 'por_boton', 'Texto del botón principal', 'Prueba gratis 7 días', [ 'separator' => 'before' ] );
		$this->enlace( $this, 'por_link', 'Enlace del botón principal', '/#prueba-gratis', [ 'description' => 'Con #prueba-gratis abre aquí mismo el formulario de prueba gratis de mp Tabla de Precios. Ese plugin debe estar activo; la tabla no tiene que estar en esta página.' ] );
		$this->texto( $this, 'por_boton2', 'Texto del segundo botón', 'Ver las herramientas' );
		$this->enlace( $this, 'por_link2', 'Enlace del segundo botón', '#herramientas' );
		$this->add_control( 'por_pantalla', [
			'label'       => 'Pantalla del portátil',
			'type'        => Controls_Manager::SELECT,
			'default'     => $this->con_ventana() ? 'ventana' : 'imagen',
			'options'     => ( $this->con_ventana() ? [ 'ventana' => 'Ventana de AcuiSuite, editable' ] : [] ) + [
				'imagen' => 'Una imagen (captura)',
				'nada'   => 'Sin portátil',
			],
			'label_block' => true,
			'separator'   => 'before',
		] );
		$this->imagen( $this, 'por_img', 'Imagen de la pantalla', '', [ 'condition' => [ 'por_pantalla' => 'imagen' ] ] );
		$this->end_controls_section();
	}

	/** La ventana de AcuiSuite del portátil: no es una foto, cada texto, ícono y botón se edita. */
	private function controles_ventana() {
		$this->start_controls_section( 's_ventana', [ 'label' => 'Ventana de AcuiSuite (portátil)', 'condition' => [ 'por_pantalla' => 'ventana' ] ] );
		$this->imagen( $this, 'ven_logo', 'Logo', 'acuisuite.png' );
		$this->texto( $this, 'ven_nombre1', 'Nombre, primera parte', 'Acui' );
		$this->texto( $this, 'ven_nombre2', 'Nombre, segunda parte (en color)', 'Suite' );
		$this->texto( $this, 'ven_lema', 'Lema', 'Suite de herramientas para la gestión acuícola' );
		$this->interruptor( $this, 'ven_botones', 'Mostrar los botones de arriba' );
		$this->texto( $this, 'ven_usuario', 'Nombre del usuario', 'Agroguajira' );
		$this->texto( $this, 'ven_saludo', 'Saludo', 'Hola,' );
		$this->texto( $this, 'ven_rol', 'Texto después del nombre', '· Super usuario' );
		$this->imagen( $this, 'ven_foto', 'Foto del usuario', 'acuisuite.png' );
		$r = new Repeater();
		$this->imagen( $r, 'icono', 'Ícono' );
		$this->texto( $r, 'titulo', 'Título' );
		$this->parrafo( $r, 'texto', 'Descripción' );
		$this->texto( $r, 'boton', 'Texto del botón', 'Abrir' );
		$this->enlace( $r, 'link', 'Enlace (opcional)' );
		$mod = [];
		foreach ( [
			[ 'presupuesto', 'Presupuesto y Proyección', 'Realiza presupuestos y proyecciones de tus cultivos.' ],
			[ 'visita', 'Visita', 'Registra y gestiona las visitas técnicas a las unidades de cultivo.' ],
			[ 'feed', 'Feed', 'Formula y calcula el alimento balanceado para tus cultivos.' ],
			[ 'volumen', 'Volumen', 'Calcula el volumen de agua en estanques circulares, rectangulares y artesanales.' ],
			[ 'monitoreo', 'Monitoreo', 'Evalúa la calidad del agua de cada estanque y sigue su evolución en el tiempo.' ],
			[ 'formula', 'Fórmula', 'Calcula y formula embutidos de pescado (chorizo, salchicha, nuggets, entre otros).' ],
		] as $m ) {
			$mod[] = [ 'icono' => [ 'url' => self::img( 'acuisuite/' . $m[0] . '.webp' ) ], 'titulo' => $m[1], 'texto' => $m[2], 'boton' => 'Abrir', 'link' => [ 'url' => '#herramienta-' . ( count( $mod ) + 1 ) ] ];
		}
		$this->add_control( 'modulos', [
			'label'       => 'Herramientas',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ titulo }}}',
			'default'     => $mod,
		] );
		$this->texto( $this, 'ven_pie', 'Pie', '© AcuiSuite 2026 · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados' );
		$this->imagen( $this, 'ven_mascota', 'Imagen de la esquina', 'acuiboot.webp' );
		$this->end_controls_section();
	}

	private function controles_herramientas() {
		$this->start_controls_section( 's_herramientas', [ 'label' => 'Herramientas', 'condition' => [ 'ver_herramientas' => 'yes' ] ] );
		$this->texto( $this, 'her_titulo', 'Título', 'Qué puedes hacer con AcuiSuite' );
		$this->parrafo( $this, 'her_texto', 'Texto', 'Cada herramienta resuelve una parte de tu asesoría.' );
		$r = new Repeater();
		$this->imagen( $r, 'icono', 'Imagen' );
		$this->icono( $r, 'simbolo', 'Ícono (si no hay imagen)' );
		$this->texto( $r, 'titulo', 'Título' );
		$this->parrafo( $r, 'texto', 'Descripción' );
		$this->texto( $r, 'nombre', 'Nombre de la herramienta' );
		$this->enlace( $r, 'link', 'Enlace (opcional)' );
		$items = [];
		foreach ( [
			[ 'presupuesto', 'Proyecta un cultivo antes de sembrar', 'Realiza presupuestos y proyecciones de tus cultivos.', 'Presupuesto y Proyección' ],
			[ 'visita', 'Deja registro de cada visita', 'Registra y gestiona las visitas técnicas a las unidades de cultivo.', 'Visita' ],
			[ 'feed', 'Calcula el alimento', 'Formula y calcula el alimento balanceado para tus cultivos.', 'Feed' ],
			[ 'volumen', 'Mide el agua de cada estanque', 'Calcula el volumen en estanques circulares, rectangulares y artesanales.', 'Volumen' ],
			[ 'monitoreo', 'Sigue la calidad del agua', 'Evalúa la calidad del agua de cada estanque y sigue su evolución en el tiempo.', 'Monitoreo' ],
			[ 'formula', 'Formula embutidos de pescado', 'Calcula y formula chorizo, salchicha, nuggets y otros productos.', 'Fórmula' ],
		] as $h ) {
			$items[] = [ 'icono' => [ 'url' => self::img( 'acuisuite/' . $h[0] . '.webp' ) ], 'titulo' => $h[1], 'texto' => $h[2], 'nombre' => $h[3] ];
		}
		$this->add_control( 'herramientas', [
			'label'       => 'Herramientas',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ nombre }}}',
			'description' => 'Para llevar a una con un enlace, usa su orden: #herramienta-1, #herramienta-2…',
			'default'     => $this->de_fabrica( 'herramientas', $items ),
		] );
		$this->end_controls_section();
	}

	private function controles_para_quien() {
		$this->start_controls_section( 's_para_quien', [ 'label' => 'Para quién es', 'condition' => [ 'ver_para_quien' => 'yes' ] ] );
		$this->icono( $this, 'pq_icono', 'Ícono', 'asesor' );
		$this->texto( $this, 'pq_titulo', 'Título', 'Hecha para asesores y profesionales' );
		$this->parrafo( $this, 'pq_lista', 'Lista (un punto por línea)', "Consultores acuícolas\nExtensionistas y técnicos\nFormuladores de dietas\nEvaluadores de proyectos\nEquipos de asistencia técnica", [ 'rows' => 6 ] );
		$this->imagen( $this, 'pq_foto', 'Foto (opcional)' );
		$this->end_controls_section();
	}

	private function controles_asistente() {
		$this->start_controls_section( 's_asistente', [ 'label' => 'Asistente (AcuiBoot)', 'condition' => [ 'ver_asistente' => 'yes' ] ] );
		$this->imagen( $this, 'asi_img', 'Imagen', 'acuiboot.webp' );
		$this->texto( $this, 'asi_titulo', 'Título', 'AcuiBoot te acompaña' );
		$this->parrafo( $this, 'asi_texto', 'Texto', 'Resuelve dudas, te guía en el uso de la plataforma y te conecta con nuestro equipo de soporte.' );
		$this->texto( $this, 'asi_boton', 'Texto del botón (opcional)', '', [ 'description' => 'Con el enlace #acuiboot-suite abre el chat, si mp-Chat AcuiSoft está activo.' ] );
		$this->enlace( $this, 'asi_link', 'Enlace del botón', '#acuiboot-suite' );
		$this->end_controls_section();
	}

	private function controles_pasos() {
		$this->start_controls_section( 's_pasos', [ 'label' => 'Cómo empezar', 'condition' => [ 'ver_pasos' => 'yes' ] ] );
		$this->texto( $this, 'pas_titulo', 'Título', 'Empieza en tres pasos' );
		$r = new Repeater();
		$this->texto( $r, 'titulo', 'Título' );
		$this->parrafo( $r, 'texto', 'Texto' );
		$this->add_control( 'pasos', [
			'label'       => 'Pasos',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ titulo }}}',
			'default'     => $this->de_fabrica( 'pasos', [
				[ 'titulo' => 'Pide tu prueba', 'texto' => 'Llena el formulario con tus datos de contacto.' ],
				[ 'titulo' => 'Recibe tu acceso', 'texto' => 'Al activar tu cuenta te enviamos por correo la dirección, el usuario y la contraseña.' ],
				[ 'titulo' => 'Explora con datos listos', 'texto' => 'Encuentras una granja de demostración con 6 estanques, 4 especies y alertas reales.' ],
			] ),
		] );
		$this->end_controls_section();
	}

	private function controles_demo() {
		$this->start_controls_section( 's_demo', [ 'label' => 'Franja de demostración', 'condition' => [ 'ver_demo' => 'yes' ] ] );
		$this->texto( $this, 'demo_titulo', 'Título', 'Prueba AcuiSuite completa durante 7 días' );
		$this->texto( $this, 'demo_texto', 'Texto', 'Sin costo y con acceso a todas las herramientas.' );
		$this->texto( $this, 'demo_boton', 'Texto del botón', 'Solicitar mi prueba gratis' );
		$this->enlace( $this, 'demo_link', 'Enlace del botón', '/#prueba-gratis' );
		$this->interruptor( $this, 'demo_peces', 'Mostrar los peces de adorno' );
		$this->end_controls_section();
	}

	private function controles_estilo() {
		$est = Controls_Manager::TAB_STYLE;
		$w   = '{{WRAPPER}} .mpas';

		$this->start_controls_section( 's_colores', [ 'label' => 'Colores', 'tab' => $est ] );
		foreach ( [
			'marino'  => [ 'Títulos', '#0A1650' ],
			'texto'   => [ 'Textos', '#1B2A5C' ],
			'azul'    => [ 'Azul del nombre', '#0B63E5' ],
			'boton'   => [ 'Botones', '#0A56C4' ],
			'oscuro'  => [ 'Azul oscuro (franja)', '#062C74' ],
			'celeste' => [ 'Celeste (líneas y olas)', '#1E9BF0' ],
			'claro'   => [ 'Fondo de la portada y las tarjetas', '#D3E8FC' ],
			'verde'   => [ 'Vistos y botones de prueba', '#23851A' ],
		] as $id => $c ) {
			$this->add_control( 'c_' . $id, [
				'label'     => $c[0],
				'type'      => Controls_Manager::COLOR,
				'default'   => $c[1],
				'selectors' => [ $w => '--mpas-' . $id . ': {{VALUE}};' ],
			] );
		}
		$this->add_control( 'demo_color', [
			'label'     => 'Formulario de prueba gratis',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#FB7316',
			'global'    => [ 'active' => false ],
			'separator' => 'before',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 's_letra', [ 'label' => 'Letra', 'tab' => $est ] );
		$this->interruptor( $this, 'letra_propia', 'Usar la letra del diseño (Noto Sans)', 'yes', [ 'description' => 'Apágalo para usar la letra de tu tema.' ] );
		foreach ( [
			't_portada'   => [ 'Título de la portada', '.mpas-h1' ],
			't_secciones' => [ 'Títulos de sección', '.mpas-h' ],
			't_textos'    => [ 'Textos y listas', '.mpas-p, {{WRAPPER}} .mpas-lista li' ],
			't_botones'   => [ 'Botones', '.mpas-btn' ],
		] as $id => $t ) {
			$this->add_group_control( Group_Control_Typography::get_type(), [
				'name'     => $id,
				'label'    => $t[0],
				'selector' => '{{WRAPPER}} ' . $t[1],
			] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 's_medidas', [ 'label' => 'Anchos y espacios', 'tab' => $est ] );
		$this->interruptor( $this, 'todo_ancho', 'Portada y franja azul a todo el ancho de la pantalla', 'yes', [ 'description' => 'Apágalo si la página tiene barra lateral.' ] );
		foreach ( [
			'ancho'  => [ 'Ancho del contenido', 600, 1600, 1180 ],
			'aire'   => [ 'Espacio entre secciones', 0, 160, 72 ],
			'margen' => [ 'Margen a los lados', 0, 80, 20 ],
			'radio'  => [ 'Redondeo de las tarjetas', 0, 50, 18 ],
		] as $id => $m ) {
			$this->add_responsive_control( 'm_' . $id, [
				'label'          => $m[0],
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => [ 'px' ],
				'range'          => [ 'px' => [ 'min' => $m[1], 'max' => $m[2] ] ],
				'default'        => [ 'size' => $m[3], 'unit' => 'px' ],
				'mobile_default' => 'aire' === $id ? [ 'size' => 48, 'unit' => 'px' ] : [],
				'selectors'      => [ $w => '--mpas-' . $id . ': {{SIZE}}{{UNIT}};' ],
			] );
		}
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/*  AYUDAS                                                            */
	/* ------------------------------------------------------------------ */
	protected static function img( $archivo ) {
		return MPLAS_URL . 'assets/img/' . $archivo;
	}

	private static function si( $a, $k ) {
		return isset( $a[ $k ] ) && 'yes' === $a[ $k ];
	}

	private static function v( $a, $k ) {
		return isset( $a[ $k ] ) && is_scalar( $a[ $k ] ) ? (string) $a[ $k ] : '';
	}

	private static function lista_de( $s, $k ) {
		return isset( $s[ $k ] ) && is_array( $s[ $k ] ) ? $s[ $k ] : [];
	}

	/** Color seguro para un atributo style (#rgb…, rgb(), rgba(), hsl()). */
	private static function tono( $a, $k, $si_no ) {
		$c = self::v( $a, $k );
		return preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([0-9.,%\s\/]+\))$/i', $c ) ? $c : $si_no;
	}

	/** <img> de un control MEDIA. Usa los tamaños de la biblioteca cuando la imagen está en ella. */
	private static function foto( $m, $clase, $alt = null, $pronto = false ) {
		$url = is_array( $m ) && ! empty( $m['url'] ) ? $m['url'] : '';
		if ( ! $url ) {
			return '';
		}
		$carga = $pronto ? 'eager' : 'lazy';
		if ( ! empty( $m['id'] ) ) {
			$at = [ 'class' => $clase, 'loading' => $carga ];
			if ( null !== $alt ) {
				$at['alt'] = $alt;
			}
			$h = wp_get_attachment_image( (int) $m['id'], 'full', false, $at );
			if ( $h ) {
				return $h;
			}
		}
		return '<img class="' . esc_attr( $clase ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( (string) $alt ) . '" loading="' . $carga . '" decoding="async">';
	}

	/** Atributos de un control URL, o vacío si no tiene dirección. */
	private function href( $link, $clave ) {
		if ( empty( $link['url'] ) ) {
			return '';
		}
		$this->add_link_attributes( $clave, $link );
		if ( self::es_prueba( $link['url'] ) && self::hay_formulario() ) {
			$this->con_formulario = true;
			$this->add_render_attribute( $clave, 'data-mpt-prueba', 'mp Landing AcuiSuite' ); // Así figura el origen en la solicitud.
			$this->add_render_attribute( $clave, 'aria-haspopup', 'dialog' );
		}
		return $this->get_render_attribute_string( $clave );
	}

	private static function es_prueba( $url ) {
		return is_string( $url ) && (bool) preg_match( '/#prueba-gratis$/', trim( $url ) );
	}

	/** ¿Está activo mp Tabla de Precios con su formulario de prueba gratis? */
	private static function hay_formulario() {
		return is_callable( [ 'MPTP_Prueba', 'ventana' ] ) && wp_script_is( 'mp-pago-qr', 'registered' );
	}

	/** El formulario de mp Tabla de Precios, con sus textos, correos y envío. Aquí solo se elige el color. */
	private function sale_formulario( $s ) {
		wp_enqueue_style( 'mp-pago-qr' );
		wp_enqueue_script( 'mp-pago-qr' );
		// Estas clases son las que lee mp-pago-qr.js para pintar la ventana.
		echo '<div class="mpt-wrap" style="display:contents;--mpt-ventana:' . esc_attr( self::tono( $s, 'demo_color', '#FB7316' ) ) . '"><div class="mpt-grid" data-mpt-ventana="otro" style="display:none"></div>'
			. \MPTP_Prueba::ventana( 'landing-acuisuite-' . $this->get_id() ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	private function boton( $texto, $link, $clave, $ajuste, $clase = '' ) {
		$at = $this->href( $link, $clave );
		if ( '' === trim( (string) $texto ) || ! $at ) {
			return '';
		}
		return '<a class="mpas-btn ' . esc_attr( $clase ) . '" ' . $at . '>' . $this->ed( $ajuste, $texto ) . '<svg class="mpas-flecha" viewBox="0 0 10 16" aria-hidden="true"><path d="M2 2l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>';
	}

	/** Texto con formato mínimo: al editar sobre la página pueden llegar saltos o negritas. */
	private static function txt( $x ) {
		return wp_kses( (string) $x, [ 'br' => [], 'b' => [], 'strong' => [], 'i' => [], 'em' => [], 'u' => [] ] );
	}

	/** Texto que en el editor de Elementor se cambia haciendo clic sobre él. $clave: ajuste, o [ lista, índice, campo ]. */
	private function ed( $clave, $x, $tag = 'span', $clase = '' ) {
		if ( '' === trim( (string) $x ) ) {
			return '';
		}
		$at = $clase ? ' class="' . esc_attr( $clase ) . '"' : '';
		if ( self::editando() ) {
			$k = is_array( $clave ) ? $this->get_repeater_setting_key( $clave[2], $clave[0], $clave[1] ) : $clave;
			if ( $clase ) {
				$this->add_render_attribute( $k, 'class', $clase );
			}
			$this->add_inline_editing_attributes( $k, 'none' );
			$at = ' ' . $this->get_render_attribute_string( $k );
		}
		return '<' . $tag . $at . '>' . self::txt( $x ) . '</' . $tag . '>';
	}

	private static function puntos( $texto ) {
		$h = '';
		foreach ( preg_split( '/\R/u', (string) $texto ) as $l ) {
			$l = trim( $l );
			if ( '' !== $l ) {
				$h .= '<li>' . self::txt( $l ) . '</li>';
			}
		}
		return $h ? '<ul class="mpas-lista">' . $h . '</ul>' : '';
	}

	/** Verdadero solo dentro del editor de Elementor. */
	private static function editando() {
		$e = \Elementor\Plugin::$instance;
		return $e && isset( $e->editor ) && $e->editor->is_edit_mode();
	}

	/* ------------------------------------------------------------------ */
	/*  SALIDA                                                            */
	/* ------------------------------------------------------------------ */
	protected function render() {
		$s                    = $this->get_settings_for_display();
		$this->con_formulario = false;
		$clases               = 'mpas';
		$clases              .= self::si( $s, 'letra_propia' ) ? ' mpas-noto' : '';
		$clases              .= self::si( $s, 'todo_ancho' ) ? ' mpas-todo' : '';
		echo '<div class="' . esc_attr( $clases ) . '"><div class="mpas-cuerpo">';
		if ( self::si( $s, 'ver_portada' ) ) {
			$this->sale_portada( $s );
		}
		if ( self::si( $s, 'ver_herramientas' ) ) {
			$this->sale_herramientas( $s );
		}
		$pq = self::si( $s, 'ver_para_quien' );
		$as = self::si( $s, 'ver_asistente' );
		if ( $pq || $as ) {
			echo '<div class="mpas-sec mpas-duo' . ( $pq && $as ? '' : ' mpas-solo' ) . '">';
			if ( $pq ) {
				$this->sale_para_quien( $s );
			}
			if ( $as ) {
				$this->sale_asistente( $s );
			}
			echo '</div>';
		}
		if ( self::si( $s, 'ver_pasos' ) ) {
			$this->sale_pasos( $s );
		}
		if ( self::si( $s, 'ver_demo' ) ) {
			$this->sale_demo( $s );
		}
		echo '</div>';
		if ( $this->con_formulario && ! self::editando() ) {
			$this->sale_formulario( $s );
		}
		echo '</div>';
	}

	// Todo lo que sigue sale ya escapado por las funciones de ayuda.
	// phpcs:disable WordPress.Security.EscapeOutput
	private function sale_portada( $s ) {
		$tipo     = self::v( $s, 'por_pantalla' );
		$pantalla = 'ventana' === $tipo ? $this->ventana( $s ) : ( 'imagen' === $tipo ? self::foto( isset( $s['por_img'] ) ? $s['por_img'] : [], 'mpas-pantalla', 'Pantalla de ' . wp_strip_all_tags( self::v( $s, 'por_nombre1' ) . self::v( $s, 'por_nombre2' ) ), true ) : '' );
		$n1       = $this->ed( 'por_nombre1', self::v( $s, 'por_nombre1' ) );
		$n2       = $this->ed( 'por_nombre2', self::v( $s, 'por_nombre2' ) );
		$r        = self::si( $s, 'por_registrada' ) ? '<sup>®</sup>' : '';
		echo '<section class="mpas-por"><div class="mpas-por-in' . ( $pantalla ? '' : ' mpas-solo' ) . '"><div class="mpas-por-txt"><div class="mpas-por-id">'
			. self::foto( isset( $s['por_logo'] ) ? $s['por_logo'] : [], 'mpas-logo', '', true )
			. '<div class="mpas-marca">' . $n1 . '<span class="mpas-n2">' . $n2 . $r . '</span></div>'
			. $this->ed( 'por_lema', self::v( $s, 'por_lema' ), 'p', 'mpas-lema' ) . '</div>'
			. $this->ed( 'por_titulo', self::v( $s, 'por_titulo' ), 'h2', 'mpas-h1' )
			. $this->ed( 'por_texto', self::v( $s, 'por_texto' ), 'p', 'mpas-p' )
			. '<div class="mpas-botones">'
			. $this->boton( self::v( $s, 'por_boton' ), isset( $s['por_link'] ) ? $s['por_link'] : [], 'por1', 'por_boton', 'mpas-demo' )
			. $this->boton( self::v( $s, 'por_boton2' ), isset( $s['por_link2'] ) ? $s['por_link2'] : [], 'por2', 'por_boton2', 'mpas-btn2' )
			. '</div></div>'
			. ( $pantalla ? '<div class="mpas-portatil"><div class="mpas-tapa">' . $pantalla . '</div><div class="mpas-base"></div></div>' : '' )
			. '</div><svg class="mpas-ola mpas-ola0" viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true"><path class="a" d="M0 26C180 58 360 50 600 30s420-24 600 4v26H0z"/><path class="b" d="M0 34C180 64 360 56 600 37s420-22 600 6v17H0z"/></svg></section>';
		if ( self::editando() && self::es_prueba( isset( $s['por_link']['url'] ) ? $s['por_link']['url'] : '' ) && ! is_callable( [ 'MPTP_Prueba', 'ventana' ] ) ) {
			echo '<p class="mpas-aviso-ed">El botón de prueba gratis no abrirá el formulario: activa el plugin mp Tabla de Precios. Los visitantes no ven este aviso.</p>';
		}
	}

	private function ventana( $s ) {
		$g = function ( $k ) use ( $s ) {
			return isset( $s[ $k ] ) ? $s[ $k ] : [];
		};
		$logo = self::foto( $g( 'ven_logo' ), 'mpas-v-logo', '' );
		$h    = '<div class="mpas-ventana"><div class="mpas-v"><div class="mpas-v-cab">' . ( $logo ? '<span class="mpas-v-caja">' . $logo . '</span>' : '' )
			. '<div class="mpas-v-id"><div class="mpas-v-nom">' . $this->ed( 'ven_nombre1', self::v( $s, 'ven_nombre1' ) ) . $this->ed( 'ven_nombre2', self::v( $s, 'ven_nombre2' ), 'span', 'mpas-v-n2' ) . '</div>'
			. $this->ed( 'ven_lema', self::v( $s, 'ven_lema' ), 'div', 'mpas-v-lema' ) . '</div>';
		if ( self::si( $s, 'ven_botones' ) ) {
			$h .= '<div class="mpas-v-bot" aria-hidden="true">';
			foreach ( [ 'uso', 'productividad', 'reloj', 'soporte', 'engranaje' ] as $ic ) {
				$h .= '<span>' . MPLAS_Iconos::svg( $ic ) . '</span>';
			}
			$h .= '</div>';
		}
		$h .= '<svg class="mpas-v-ola" viewBox="0 0 1200 40" preserveAspectRatio="none" aria-hidden="true"><path fill="#1fa9f2" d="M0 0h1200v8C900 0 760 36 560 38S200 12 0 14z"/><path fill="#0b2a63" d="M0 0h1200v1C900-6 760 28 560 30S200 4 0 4z"/></svg></div>';
		$h .= '<div class="mpas-v-hola">' . self::foto( $g( 'ven_foto' ), 'mpas-v-foto', '' ) . '<span>' . $this->ed( 'ven_saludo', self::v( $s, 'ven_saludo' ) ) . ' ' . $this->ed( 'ven_usuario', self::v( $s, 'ven_usuario' ), 'strong' ) . ' ' . $this->ed( 'ven_rol', self::v( $s, 'ven_rol' ) ) . '</span></div><div class="mpas-v-mod">';
		foreach ( self::lista_de( $s, 'modulos' ) as $i => $m ) {
			$btn = $this->ed( [ 'modulos', $i, 'boton' ], self::v( $m, 'boton' ) );
			$at  = $this->href( isset( $m['link'] ) ? $m['link'] : [], 'mod' . $i );
			$tag = $at ? 'a' : 'span';
			$h  .= '<div class="mpas-v-m"><div class="mpas-v-ic">' . self::foto( isset( $m['icono'] ) ? $m['icono'] : [], '', '' ) . '</div><div class="mpas-v-t">'
				. $this->ed( [ 'modulos', $i, 'titulo' ], self::v( $m, 'titulo' ), 'div', 'mpas-v-tit' )
				. $this->ed( [ 'modulos', $i, 'texto' ], self::v( $m, 'texto' ), 'div', 'mpas-v-p' )
				. ( $btn ? '<' . $tag . ' ' . $at . ' class="mpas-v-btn">' . $btn . ' →</' . $tag . '>' : '' ) . '</div></div>';
		}
		return $h . '</div>' . $this->ed( 'ven_pie', self::v( $s, 'ven_pie' ), 'div', 'mpas-v-pie' ) . self::foto( $g( 'ven_mascota' ), 'mpas-v-masc', '' ) . '</div></div>';
	}

	private function sale_herramientas( $s ) {
		echo '<section class="mpas-sec" id="herramientas"><header class="mpas-cab">' . $this->ed( 'her_titulo', self::v( $s, 'her_titulo' ), 'h2', 'mpas-h' )
			. $this->ed( 'her_texto', self::v( $s, 'her_texto' ), 'p', 'mpas-p' ) . '</header><div class="mpas-her">';
		foreach ( self::lista_de( $s, 'herramientas' ) as $i => $x ) {
			$img = self::foto( isset( $x['icono'] ) ? $x['icono'] : [], '', '' );
			$ic  = $img ? '' : MPLAS_Iconos::svg( self::v( $x, 'simbolo' ) );
			$img = $img ? '<div class="mpas-card-ic">' . $img . '</div>' : ( $ic ? '<div class="mpas-card-s">' . $ic . '</div>' : '' );
			$at  = $this->href( isset( $x['link'] ) ? $x['link'] : [], 'her' . $i );
			$tag = $at ? 'a' : 'div';
			echo '<' . $tag . ' ' . $at . ' class="mpas-card" id="herramienta-' . (int) ( $i + 1 ) . '">' . $img . '<div>'
				. $this->ed( [ 'herramientas', $i, 'nombre' ], self::v( $x, 'nombre' ), 'p', 'mpas-card-n' )
				. $this->ed( [ 'herramientas', $i, 'titulo' ], self::v( $x, 'titulo' ), 'h3', 'mpas-card-t' )
				. $this->ed( [ 'herramientas', $i, 'texto' ], self::v( $x, 'texto' ), 'p', 'mpas-p' ) . '</div></' . $tag . '>';
		}
		echo '</div></section>';
	}

	private function sale_para_quien( $s ) {
		$ic = MPLAS_Iconos::svg( self::v( $s, 'pq_icono' ) );
		echo '<section class="mpas-pq">' . ( $ic ? '<span class="mpas-persona">' . $ic . '</span>' : '' ) . '<div>'
			. $this->ed( 'pq_titulo', self::v( $s, 'pq_titulo' ), 'h2', 'mpas-h' ) . self::puntos( self::v( $s, 'pq_lista' ) ) . '</div>' . self::foto( isset( $s['pq_foto'] ) ? $s['pq_foto'] : [], 'mpas-pq-foto', '' ) . '</section>';
	}

	private function sale_asistente( $s ) {
		echo '<section class="mpas-asi">' . self::foto( isset( $s['asi_img'] ) ? $s['asi_img'] : [], 'mpas-asi-img', '' ) . '<div>'
			. $this->ed( 'asi_titulo', self::v( $s, 'asi_titulo' ), 'h2', 'mpas-h' )
			. $this->ed( 'asi_texto', self::v( $s, 'asi_texto' ), 'p', 'mpas-p' )
			. $this->boton( self::v( $s, 'asi_boton' ), isset( $s['asi_link'] ) ? $s['asi_link'] : [], 'asi', 'asi_boton' )
			. '</div></section>';
	}

	private function sale_pasos( $s ) {
		echo '<section class="mpas-sec"><header class="mpas-cab">' . $this->ed( 'pas_titulo', self::v( $s, 'pas_titulo' ), 'h2', 'mpas-h' ) . '</header><ol class="mpas-pasos">';
		foreach ( self::lista_de( $s, 'pasos' ) as $i => $x ) {
			echo '<li><span class="mpas-num" aria-hidden="true">' . (int) ( $i + 1 ) . '</span>' . $this->ed( [ 'pasos', $i, 'titulo' ], self::v( $x, 'titulo' ), 'h3', 'mpas-card-t' )
				. $this->ed( [ 'pasos', $i, 'texto' ], self::v( $x, 'texto' ), 'p', 'mpas-p' ) . '</li>';
		}
		echo '</ol></section>';
	}

	private function sale_demo( $s ) {
		$pez   = '<path d="M2 12c8-12 26-13 36-3l9-7c-2 7-2 11 0 18l-9-7C28 24 10 23 2 12z"/>';
		$peces = self::si( $s, 'demo_peces' ) ? '<svg class="mpas-peces" viewBox="0 0 120 60" fill="currentColor" aria-hidden="true"><g transform="translate(62 2) rotate(-6 24 12)">' . $pez . '</g><g transform="translate(4 32) rotate(5 24 12)">' . $pez . '</g></svg>' : '';
		echo '<section class="mpas-ben"><svg class="mpas-ola mpas-ola1" viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true"><path class="a" d="M0 22C160-6 330 4 520 22s380 26 680-14v52H0z"/><path class="b" d="M0 34C170 0 340 14 540 32s380 18 660-10v38H0z"/></svg><div class="mpas-ben-in">' . $peces . '<div>'
			. $this->ed( 'demo_titulo', self::v( $s, 'demo_titulo' ), 'h2', 'mpas-h' )
			. $this->ed( 'demo_texto', self::v( $s, 'demo_texto' ), 'p', 'mpas-p' )
			. $this->boton( self::v( $s, 'demo_boton' ), isset( $s['demo_link'] ) ? $s['demo_link'] : [], 'demo', 'demo_boton', 'mpas-demo' )
			. '</div>' . $peces . '</div></section>';
	}
	// phpcs:enable
}
