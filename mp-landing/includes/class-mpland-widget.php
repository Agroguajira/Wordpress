<?php
/**
 * Widget «MP Landing» para Elementor.
 *
 * © mp Landing · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;

class MPLAND_Widget extends Widget_Base {

	/** Evita que una plantilla con este mismo widget en su banner se llame a sí misma sin fin. */
	private static $en_banner = false;

	/** Verdadero si algún botón lleva a #prueba-gratis: entonces se agrega el formulario de mp Tabla de Precios. */
	private $con_formulario = false;

	public function get_name() {
		return 'mp_landing';
	}

	public function get_title() {
		return 'MP Landing v' . MPLAND_VERSION;
	}

	public function get_icon() {
		return 'eicon-single-page';
	}

	public function get_categories() {
		return [ 'mp-widgets', 'general' ];
	}

	public function get_keywords() {
		return [ 'landing', 'pagina', 'presentacion', 'soluciones', 'comparacion', 'beneficios', 'banner', 'acuisoft', 'mp' ];
	}

	public function get_style_depends() {
		return [ 'mp-landing' ];
	}

	/** El banner puede llevar un shortcode o una plantilla: Elementor no debe guardar el resultado en caché. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/* ------------------------------------------------------------------ */
	/*  CONTROLES                                                         */
	/* ------------------------------------------------------------------ */
	protected function register_controls() {
		$this->controles_secciones();
		$this->controles_banner();
		$this->controles_soluciones();
		$this->controles_ventana();
		$this->controles_diferencia();
		$this->controles_para_quien();
		$this->controles_asistente();
		$this->controles_ecosistema();
		$this->controles_beneficios();
		$this->controles_estilo();
	}

	private function texto( $donde, $id, $label, $default = '', $extra = [] ) {
		$donde->add_control( $id, $extra + [
			'label'       => $label,
			'type'        => Controls_Manager::TEXT,
			'default'     => $default,
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
		] );
	}

	private function parrafo( $donde, $id, $label, $default = '', $extra = [] ) {
		$donde->add_control( $id, $extra + [
			'label'   => $label,
			'type'    => Controls_Manager::TEXTAREA,
			'rows'    => 3,
			'default' => $default,
			'dynamic' => [ 'active' => true ],
		] );
	}

	private function imagen( $donde, $id, $label, $archivo = '', $extra = [] ) {
		$donde->add_control( $id, $extra + [
			'label'   => $label,
			'type'    => Controls_Manager::MEDIA,
			'default' => [ 'url' => $archivo ? self::img( $archivo ) : '' ],
			'dynamic' => [ 'active' => true ],
		] );
	}

	private function enlace( $donde, $id, $label, $url = '', $extra = [] ) {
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
			'default' => $default,
			'options' => [ '' => 'Ninguno' ] + MPLAND_Iconos::opciones(),
		] );
	}

	private function interruptor( $donde, $id, $label, $default = 'yes', $extra = [] ) {
		$donde->add_control( $id, $extra + [
			'label'   => $label,
			'type'    => Controls_Manager::SWITCHER,
			'default' => $default,
		] );
	}

	/** Color de un elemento de una lista. Sin colores globales: se pinta directo en el HTML. */
	private function color( $donde, $id, $label, $default = '' ) {
		$donde->add_control( $id, [
			'label'   => $label,
			'type'    => Controls_Manager::COLOR,
			'default' => $default,
			'global'  => [ 'active' => false ],
		] );
	}

	/** Nombre en dos colores: «Acui» + «Suite»®. */
	private function nombre( $donde, $dos_lineas = '' ) {
		$this->texto( $donde, 'nombre1', 'Nombre, primera parte' );
		$this->texto( $donde, 'nombre2', 'Nombre, segunda parte (en color)', '', [ 'description' => 'Se escribe pegada a la primera. Para separarlas, deja un espacio al inicio.' ] );
		$this->interruptor( $donde, 'dos_lineas', 'Segunda parte en otra línea', $dos_lineas );
		$this->interruptor( $donde, 'registrada', 'Mostrar el símbolo ®' );
	}

	private function controles_secciones() {
		$this->start_controls_section( 's_secciones', [ 'label' => 'Secciones visibles' ] );
		foreach ( [
			'ver_banner'      => 'Espacio para el banner',
			'ver_soluciones'  => 'Soluciones principales',
			'ver_diferencia'  => 'Tabla de diferencias',
			'ver_para_quien'  => 'Para quién es cada solución',
			'ver_asistente'   => 'Asistente (AcuiBoot)',
			'ver_ecosistema'  => 'Ecosistema',
			'ver_beneficios'  => 'Beneficios y demostración',
		] as $id => $label ) {
			$this->interruptor( $this, $id, $label );
		}
		$this->end_controls_section();
	}

	private function controles_banner() {
		$this->start_controls_section( 's_banner', [ 'label' => 'Banner', 'condition' => [ 'ver_banner' => 'yes' ] ] );
		$this->add_control( 'banner_tipo', [
			'label'       => 'Qué poner en el banner',
			'type'        => Controls_Manager::SELECT,
			'default'     => 'imagen',
			'options'     => [
				'imagen'    => 'Imagen',
				'plantilla' => 'Plantilla de Elementor (por ejemplo, con mp Slider)',
				'shortcode' => 'Shortcode',
			],
			'label_block' => true,
			'description' => 'Si está vacío, los visitantes no ven ningún hueco.',
		] );
		$img = [ 'condition' => [ 'banner_tipo' => 'imagen' ] ];
		$this->imagen( $this, 'banner_img', 'Imagen', '', $img );
		$this->imagen( $this, 'banner_img_cel', 'Imagen para celular (opcional)', '', $img );
		$this->texto( $this, 'banner_alt', 'Descripción de la imagen', '', $img + [ 'description' => 'La leen los buscadores y los lectores de pantalla.' ] );
		$this->enlace( $this, 'banner_link', 'Enlace (opcional)', '', $img );
		$this->add_control( 'banner_plantilla', [
			'label'       => 'Plantilla',
			'type'        => Controls_Manager::SELECT2,
			'options'     => $this->plantillas(),
			'default'     => '',
			'label_block' => true,
			'description' => 'Créala en Plantillas › Añadir nueva, con el widget mp Slider adentro.',
			'condition'   => [ 'banner_tipo' => 'plantilla' ],
		] );
		$this->add_control( 'banner_shortcode', [
			'label'       => 'Shortcode',
			'type'        => Controls_Manager::TEXTAREA,
			'rows'        => 2,
			'placeholder' => '[mi_shortcode]',
			'condition'   => [ 'banner_tipo' => 'shortcode' ],
		] );
		$this->end_controls_section();
	}

	/** Plantillas guardadas de Elementor (solo se consultan dentro del escritorio). */
	private function plantillas() {
		static $lista = null;
		if ( null === $lista ) {
			$lista = [ '' => 'Elige una plantilla' ];
			if ( is_admin() ) {
				foreach ( get_posts( [
					'post_type'      => 'elementor_library',
					'post_status'    => 'publish',
					'posts_per_page' => 100,
					'orderby'        => 'title',
					'order'          => 'ASC',
				] ) as $p ) {
					$lista[ $p->ID ] = $p->post_title;
				}
			}
		}
		return $lista;
	}

	private function controles_soluciones() {
		$this->start_controls_section( 's_soluciones', [ 'label' => 'Soluciones principales' ] );
		$this->texto( $this, 'sol_titulo', 'Título', 'Conoce nuestras soluciones principales' );
		$r = new Repeater();
		$this->imagen( $r, 'logo', 'Logo' );
		$this->nombre( $r );
		$this->texto( $r, 'lema', 'Lema' );
		$r->add_control( 'pantalla_tipo', [
			'label'       => 'Pantalla del portátil',
			'type'        => Controls_Manager::SELECT,
			'default'     => 'imagen',
			'options'     => [
				'imagen'  => 'Una imagen (captura)',
				'ventana' => 'Ventana de AcuiSuite, editable',
				'nada'    => 'Sin portátil',
			],
			'label_block' => true,
			'description' => 'La ventana de AcuiSuite se edita en la sección «Ventana de AcuiSuite».',
		] );
		$this->imagen( $r, 'pantalla', 'Imagen de la pantalla', '', [ 'condition' => [ 'pantalla_tipo' => 'imagen' ] ] );
		$this->parrafo( $r, 'lista', 'Características (una por línea)', '', [ 'rows' => 6 ] );
		$this->texto( $r, 'boton', 'Texto del botón' );
		$this->enlace( $r, 'link', 'Enlace del botón' );
		$this->add_control( 'soluciones', [
			'label'       => 'Soluciones',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ nombre1 }}}{{{ nombre2 }}}',
			'description' => 'Las dos primeras dan el nombre a las columnas de la tabla de diferencias.',
			'default'     => [
				[
					'logo'       => [ 'url' => self::img( 'acuisuite.png' ) ],
					'nombre1'    => 'Acui',
					'nombre2'    => 'Suite',
					'registrada' => 'yes',
					'lema'       => 'Suite de herramientas para profesionales',
					'pantalla_tipo' => 'ventana',
					'lista'      => "Presupuestos y proyecciones\nCálculo de volúmenes\nRegistro de visitas técnicas\nEvaluación de calidad del agua\nCálculos de alimentación (Feed)\nFormulación de dietas",
					'boton'      => 'Conocer AcuiSuite',
					'link'       => [ 'url' => 'https://acuisoft.com/herramientas/' ],
				],
				[
					'logo'       => [ 'url' => self::img( 'acuisoft-fish.png' ) ],
					'nombre1'    => 'AcuiSoft',
					'nombre2'    => ' Fish',
					'dos_lineas' => 'yes',
					'registrada' => 'yes',
					'lema'       => 'Gestión integral de granjas piscícolas',
					'pantalla'   => [ 'url' => self::img( 'pantalla-acuisoft-fish.webp' ) ],
					'lista'      => "Control de lotes y estanques\nCalidad del agua\nAlimentación y raciones\nCompras, ventas y utilidades\nMortalidad y supervivencia\nProyecciones e informes",
					'boton'      => 'Conocer AcuiSoft Fish',
					'link'       => [ 'url' => '#planes' ],
				],
			],
		] );
		$this->end_controls_section();
	}

	/** La ventana de AcuiSuite del portátil: no es una foto, cada texto, ícono y botón se edita. */
	private function controles_ventana() {
		$this->start_controls_section( 's_ventana', [ 'label' => 'Ventana de AcuiSuite (portátil)', 'condition' => [ 'ver_soluciones' => 'yes' ] ] );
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
			$mod[] = [ 'icono' => [ 'url' => self::img( 'acuisuite/' . $m[0] . '.webp' ) ], 'titulo' => $m[1], 'texto' => $m[2], 'boton' => 'Abrir' ];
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

	private function controles_diferencia() {
		$this->start_controls_section( 's_diferencia', [ 'label' => 'Tabla de diferencias', 'condition' => [ 'ver_diferencia' => 'yes' ] ] );
		$this->texto( $this, 'dif_titulo', 'Título', '¿Cuál es la diferencia?' );
		$this->parrafo( $this, 'dif_texto', 'Texto', 'Dos plataformas complementarias, con enfoques diferentes y un mismo propósito: impulsar la acuicultura sostenible.' );
		$this->texto( $this, 'dif_cabeza', 'Título de la primera columna', 'Característica' );
		$r = new Repeater();
		$this->icono( $r, 'icono', 'Ícono' );
		$this->texto( $r, 'nombre', 'Característica' );
		$this->texto( $r, 'col1', 'Primera solución' );
		$this->texto( $r, 'col2', 'Segunda solución' );
		$filas = [];
		foreach ( [
			[ 'publico', 'Público objetivo', 'Asesores y profesionales del sector', 'Productores y administradores de granjas' ],
			[ 'enfoque', 'Enfoque', 'Herramientas técnicas y de planificación', 'Gestión y control de la producción' ],
			[ 'uso', 'Uso', 'Técnico y especializado', 'Diario y permanente' ],
			[ 'alimentacion', 'Alimentación', 'Cálculos y herramientas nutricionales', 'Control de raciones y consumo' ],
			[ 'agua', 'Agua', 'Evaluación y análisis técnico', 'Seguimiento de parámetros' ],
			[ 'finanzas', 'Finanzas', 'Presupuestos y proyecciones', 'Costos, compras, ventas y utilidades' ],
			[ 'produccion', 'Producción', 'Planificación y evaluación de proyectos', 'Control de ciclos productivos' ],
		] as $f ) {
			$filas[] = [ 'icono' => $f[0], 'nombre' => $f[1], 'col1' => $f[2], 'col2' => $f[3] ];
		}
		$this->add_control( 'filas', [
			'label'       => 'Filas',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ nombre }}}',
			'default'     => $filas,
		] );
		$this->end_controls_section();
	}

	private function controles_para_quien() {
		$this->start_controls_section( 's_para_quien', [ 'label' => 'Para quién es cada solución', 'condition' => [ 'ver_para_quien' => 'yes' ] ] );
		$this->texto( $this, 'pq_titulo', 'Título', '¿Para quién es cada solución?' );
		$r = new Repeater();
		$this->icono( $r, 'icono', 'Ícono' );
		$this->nombre( $r );
		$this->texto( $r, 'subtitulo', 'Subtítulo' );
		$this->parrafo( $r, 'lista', 'Lista (un punto por línea)', '', [ 'rows' => 6 ] );
		$this->add_control( 'publicos', [
			'label'       => 'Columnas',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ nombre1 }}}{{{ nombre2 }}}',
			'default'     => [
				[
					'icono'      => 'asesor',
					'nombre1'    => 'Acui',
					'nombre2'    => 'Suite',
					'registrada' => 'yes',
					'subtitulo'  => 'Para asesores y profesionales',
					'lista'      => "Consultores acuícolas\nExtensionistas y técnicos\nFormuladores de dietas\nEvaluadores de proyectos\nEquipos de asistencia técnica",
				],
				[
					'icono'      => 'productor',
					'nombre1'    => 'AcuiSoft',
					'nombre2'    => ' Fish',
					'registrada' => 'yes',
					'subtitulo'  => 'Para productores piscícolas',
					'lista'      => "Propietarios de granjas\nAdministradores de producción\nCooperativas y asociaciones\nPequeños y medianos productores\nProyectos productivos y ONG",
				],
			],
		] );
		$this->end_controls_section();
	}

	private function controles_asistente() {
		$this->start_controls_section( 's_asistente', [ 'label' => 'Asistente (AcuiBoot)', 'condition' => [ 'ver_asistente' => 'yes' ] ] );
		$this->imagen( $this, 'asi_img', 'Imagen', 'acuiboot.webp' );
		$this->texto( $this, 'asi_nombre', 'Nombre', 'AcuiBoot' );
		$this->interruptor( $this, 'asi_registrada', 'Mostrar el símbolo ®' );
		$this->texto( $this, 'asi_subtitulo', 'Subtítulo', 'Tu asistente virtual' );
		$this->parrafo( $this, 'asi_texto', 'Texto', 'Brinda atención inmediata, resuelve dudas, guía en el uso de las plataformas y te conecta con nuestro equipo de soporte.' );
		$this->texto( $this, 'asi_boton', 'Texto del botón (opcional)' );
		$this->enlace( $this, 'asi_link', 'Enlace del botón' );
		$this->end_controls_section();
	}

	private function controles_ecosistema() {
		$this->start_controls_section( 's_ecosistema', [ 'label' => 'Ecosistema', 'condition' => [ 'ver_ecosistema' => 'yes' ] ] );
		$this->texto( $this, 'eco_titulo1', 'Título, primera parte', 'El Ecosistema' );
		$this->texto( $this, 'eco_titulo2', 'Título, segunda parte (en color)', 'AcuiSoft' );
		$this->interruptor( $this, 'eco_registrada', 'Mostrar el símbolo ®' );
		$this->texto( $this, 'eco_texto', 'Texto', 'Un conjunto de soluciones integradas para la producción agropecuaria.' );
		$r = new Repeater();
		$this->imagen( $r, 'logo', 'Logo' );
		$this->icono( $r, 'icono', 'Ícono (si no hay logo)' );
		$this->nombre( $r );
		$this->color( $r, 'color', 'Color del nombre y del ícono', '#0B63E5' );
		$this->color( $r, 'fondo', 'Color de fondo', '#CFE6FC' );
		$this->texto( $r, 'texto', 'Texto' );
		$this->imagen( $r, 'foto', 'Foto (a la derecha)' );
		$this->texto( $r, 'aviso', 'Aviso (opcional)', '', [ 'placeholder' => 'Próximamente' ] );
		$this->enlace( $r, 'link', 'Enlace (opcional)' );
		$this->add_control( 'productos', [
			'label'       => 'Tarjetas',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ nombre1 }}}{{{ nombre2 }}}',
			'default'     => [
				[
					'logo'       => [ 'url' => self::img( 'acuisoft-fish.png' ) ],
					'nombre1'    => 'AcuiSoft',
					'nombre2'    => ' Fish',
					'dos_lineas' => 'yes',
					'registrada' => 'yes',
					'color'      => '#0B63E5',
					'fondo'      => '#CFE6FC',
					'texto'      => 'Gestión de granjas piscícolas.',
					'foto'       => [ 'url' => self::img( 'tilapia.webp' ) ],
				],
				[
					'icono'      => 'pollo',
					'nombre1'    => 'AcuiSoft',
					'nombre2'    => ' Chicken',
					'dos_lineas' => 'yes',
					'registrada' => 'yes',
					'color'      => '#F07C00',
					'fondo'      => '#FDE6CD',
					'texto'      => 'Gestión de producción avícola.',
					'foto'       => [ 'url' => self::img( 'gallo.webp' ) ],
					'aviso'      => 'Próximamente',
				],
				[
					'icono'      => 'cerdo',
					'nombre1'    => 'AcuiSoft',
					'nombre2'    => ' Pig',
					'dos_lineas' => 'yes',
					'registrada' => 'yes',
					'color'      => '#EC4577',
					'fondo'      => '#FBDADD',
					'texto'      => 'Gestión de producción porcina.',
					'foto'       => [ 'url' => self::img( 'cerdo.webp' ) ],
					'aviso'      => 'Próximamente',
				],
				[
					'icono'      => 'robot',
					'nombre1'    => 'AcuiBoot',
					'nombre2'    => '',
					'registrada' => 'yes',
					'color'      => '#2B2FA8',
					'fondo'      => '#DAD9FA',
					'texto'      => 'Asistente virtual para atención de clientes.',
				],
			],
		] );
		$this->end_controls_section();
	}

	private function controles_beneficios() {
		$this->start_controls_section( 's_beneficios', [ 'label' => 'Beneficios y demostración', 'condition' => [ 'ver_beneficios' => 'yes' ] ] );
		$this->texto( $this, 'ben_titulo1', 'Título, primera parte', 'Beneficios de nuestro' );
		$this->texto( $this, 'ben_titulo2', 'Título, segunda parte (en color)', 'ecosistema' );
		$r = new Repeater();
		$this->icono( $r, 'icono', 'Ícono' );
		$this->color( $r, 'color', 'Color del ícono', '#FFFFFF' );
		$this->texto( $r, 'texto', 'Texto' );
		$items = [];
		foreach ( [
			[ 'productividad', '#FFFFFF', 'Mayor productividad' ],
			[ 'costos', '#FFFFFF', 'Reducción de costos' ],
			[ 'hoja', '#4FC92B', 'Decisiones basadas en datos' ],
			[ 'engranaje', '#FFFFFF', 'Gestión técnica y administrativa' ],
			[ 'publico', '#FFFFFF', 'Acompañamiento especializado' ],
		] as $b ) {
			$items[] = [ 'icono' => $b[0], 'color' => $b[1], 'texto' => $b[2] ];
		}
		$this->add_control( 'beneficios', [
			'label'       => 'Beneficios',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $r->get_controls(),
			'title_field' => '{{{ texto }}}',
			'default'     => $items,
		] );
		$this->texto( $this, 'demo_boton', 'Texto del botón', 'Solicita una demostración', [ 'separator' => 'before' ] );
		$this->enlace( $this, 'demo_link', 'Enlace del botón', '/#prueba-gratis', [ 'description' => 'Con #prueba-gratis abre aquí mismo el formulario de prueba gratis de mp Tabla de Precios. Ese plugin debe estar activo; la tabla no tiene que estar en esta página.' ] );
		$this->add_control( 'demo_color', [
			'label'   => 'Color del formulario',
			'type'    => Controls_Manager::COLOR,
			'default' => '#FB7316',
			'global'  => [ 'active' => false ],
		] );
		$this->interruptor( $this, 'ben_peces', 'Mostrar los peces de adorno' );
		$this->end_controls_section();
	}

	private function controles_estilo() {
		$est = Controls_Manager::TAB_STYLE;
		$w   = '{{WRAPPER}} .mpl';

		$this->start_controls_section( 's_colores', [ 'label' => 'Colores', 'tab' => $est ] );
		foreach ( [
			'marino'  => [ 'Títulos', '#0A1650' ],
			'texto'   => [ 'Textos', '#1B2A5C' ],
			'azul'    => [ 'Azul de los nombres', '#0B63E5' ],
			'boton'   => [ 'Botones', '#0A56C4' ],
			'oscuro'  => [ 'Azul oscuro (tabla y franja)', '#062C74' ],
			'celeste' => [ 'Celeste (líneas y detalles)', '#1E9BF0' ],
			'claro'   => [ 'Fondo de las tarjetas', '#D3E8FC' ],
			'verde'   => [ 'Vistos y botón de demostración', '#2A9D1C' ],
			'naranja' => [ 'Aviso «Próximamente»', '#D95F00' ],
		] as $id => $c ) {
			$this->add_control( 'c_' . $id, [
				'label'     => $c[0],
				'type'      => Controls_Manager::COLOR,
				'default'   => $c[1],
				'selectors' => [ $w => '--mpl-' . $id . ': {{VALUE}};' ],
			] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 's_letra', [ 'label' => 'Letra', 'tab' => $est ] );
		$this->interruptor( $this, 'letra_propia', 'Usar la letra del diseño (Noto Sans)', 'yes', [ 'description' => 'Apágalo para usar la letra de tu tema.' ] );
		foreach ( [
			't_secciones' => [ 'Títulos de sección', '.mpl-h' ],
			't_nombres'   => [ 'Nombres de las soluciones', '.mpl-marca' ],
			't_textos'    => [ 'Textos y listas', '.mpl-p, {{WRAPPER}} .mpl-lista li' ],
			't_tabla'     => [ 'Tabla', '.mpl-tabla td, {{WRAPPER}} .mpl-tabla tbody th' ],
			't_botones'   => [ 'Botones', '.mpl-btn' ],
		] as $id => $t ) {
			$this->add_group_control( Group_Control_Typography::get_type(), [
				'name'     => $id,
				'label'    => $t[0],
				'selector' => '{{WRAPPER}} ' . $t[1],
			] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 's_medidas', [ 'label' => 'Anchos y espacios', 'tab' => $est ] );
		$this->interruptor( $this, 'todo_ancho', 'Banner y franja azul a todo el ancho de la pantalla', 'yes', [ 'description' => 'Apágalo si la página tiene barra lateral.' ] );
		foreach ( [
			'ancho'  => [ 'Ancho del contenido', 600, 1600, 1180 ],
			'aire'   => [ 'Espacio entre secciones', 0, 120, 36 ],
			'margen' => [ 'Margen a los lados', 0, 80, 16 ],
			'radio'  => [ 'Redondeo de las tarjetas', 0, 50, 18 ],
		] as $id => $m ) {
			$this->add_responsive_control( 'm_' . $id, [
				'label'      => $m[0],
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => $m[1], 'max' => $m[2] ] ],
				'default'    => [ 'size' => $m[3], 'unit' => 'px' ],
				'selectors'  => [ $w => '--mpl-' . $id . ': {{SIZE}}{{UNIT}};' ],
			] );
		}
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ */
	/*  AYUDAS                                                            */
	/* ------------------------------------------------------------------ */
	private static function img( $archivo ) {
		return MPLAND_URL . 'assets/img/' . $archivo;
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
			$this->add_render_attribute( $clave, 'data-mpt-prueba', 'mp Landing' ); // Así figura el origen en la solicitud.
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
			. \MPTP_Prueba::ventana( 'landing-' . $this->get_id() ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	private function boton( $texto, $link, $clave, $ajuste, $clase = '' ) {
		$at = $this->href( $link, $clave );
		if ( '' === trim( (string) $texto ) || ! $at ) {
			return '';
		}
		return '<a class="mpl-btn ' . esc_attr( $clase ) . '" ' . $at . '>' . $this->ed( $ajuste, $texto ) . '<svg class="mpl-flecha" viewBox="0 0 10 16" aria-hidden="true"><path d="M2 2l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>';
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

	/** Nombre en dos colores, editable sobre la página. */
	private function marca_ed( $a, $lista, $i ) {
		$n1 = self::v( $a, 'nombre1' );
		$n2 = self::v( $a, 'nombre2' );
		$r  = self::si( $a, 'registrada' ) ? '<sup>®</sup>' : '';
		$h  = $this->ed( [ $lista, $i, 'nombre1' ], $n1 );
		if ( '' === trim( $n2 ) ) {
			return $h . $r;
		}
		return $h . ( self::si( $a, 'dos_lineas' ) ? '<br>' : '' ) . '<span class="mpl-n2">' . $this->ed( [ $lista, $i, 'nombre2' ], $n2 ) . $r . '</span>';
	}

	/** Nombre en dos colores, en una línea y sin edición directa (se repite en la tabla). */
	private static function marca( $a ) {
		$n2 = self::v( $a, 'nombre2' );
		$r  = self::si( $a, 'registrada' ) ? '<sup>®</sup>' : '';
		return self::txt( self::v( $a, 'nombre1' ) ) . ( '' !== trim( $n2 ) ? '<span class="mpl-n2">' . self::txt( $n2 ) . $r . '</span>' : $r );
	}

	private static function puntos( $texto ) {
		$h = '';
		foreach ( preg_split( '/\R/u', (string) $texto ) as $l ) {
			$l = trim( $l );
			if ( '' !== $l ) {
				$h .= '<li>' . self::txt( $l ) . '</li>';
			}
		}
		return $h ? '<ul class="mpl-lista">' . $h . '</ul>' : '';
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
		$s      = $this->get_settings_for_display();
		$this->con_formulario = false;
		$clases = 'mpl';
		$clases .= self::si( $s, 'letra_propia' ) ? ' mpl-noto' : '';
		$clases .= self::si( $s, 'todo_ancho' ) ? ' mpl-todo' : '';
		echo '<div class="' . esc_attr( $clases ) . '">';
		if ( self::si( $s, 'ver_banner' ) ) {
			$this->sale_banner( $s );
		}
		// El banner queda fuera de «mpl-cuerpo» para que los estilos de la landing no toquen el slider.
		echo '<div class="mpl-cuerpo">';
		if ( self::si( $s, 'ver_soluciones' ) ) {
			$this->sale_soluciones( $s );
		}
		if ( self::si( $s, 'ver_diferencia' ) ) {
			$this->sale_diferencia( $s );
		}
		$pq = self::si( $s, 'ver_para_quien' );
		$as = self::si( $s, 'ver_asistente' );
		if ( $pq || $as ) {
			echo '<div class="mpl-sec mpl-duo' . ( $pq && $as ? '' : ' mpl-solo' ) . '">';
			if ( $pq ) {
				$this->sale_para_quien( $s );
			}
			if ( $as ) {
				$this->sale_asistente( $s );
			}
			echo '</div>';
		}
		if ( self::si( $s, 'ver_ecosistema' ) ) {
			$this->sale_ecosistema( $s );
		}
		if ( self::si( $s, 'ver_beneficios' ) ) {
			$this->sale_beneficios( $s );
		}
		echo '</div>';
		if ( $this->con_formulario && ! self::editando() ) {
			$this->sale_formulario( $s );
		}
		echo '</div>';
	}

	private function sale_banner( $s ) {
		$h = '';
		switch ( self::v( $s, 'banner_tipo' ) ) {
			case 'plantilla':
				$id = (int) self::v( $s, 'banner_plantilla' );
				if ( $id && ! self::$en_banner && get_the_ID() !== $id && 'publish' === get_post_status( $id ) && 'elementor_library' === get_post_type( $id ) ) {
					self::$en_banner = true;
					$h               = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, true );
					self::$en_banner = false;
				}
				break;
			case 'shortcode':
				$h = do_shortcode( shortcode_unautop( self::v( $s, 'banner_shortcode' ) ) );
				break;
			default:
				$alt = trim( self::v( $s, 'banner_alt' ) );
				$pc  = isset( $s['banner_img'] ) ? $s['banner_img'] : [];
				$cel = isset( $s['banner_img_cel'] ) ? $s['banner_img_cel'] : [];
				if ( empty( $pc['url'] ) ) {
					$pc  = $cel;
					$cel = [];
				}
				$h = self::foto( $pc, 'mpl-banner-img', '' !== $alt ? $alt : ( empty( $pc['id'] ) ? '' : null ), true );
				if ( $h && ! empty( $cel['url'] ) ) {
					$h = '<picture><source media="(max-width: 767px)" srcset="' . esc_url( $cel['url'] ) . '">' . $h . '</picture>';
				}
				$at = $h ? $this->href( isset( $s['banner_link'] ) ? $s['banner_link'] : [], 'banner' ) : '';
				$h  = $at ? '<a ' . $at . '>' . $h . '</a>' : $h;
		}
		if ( false !== strpos( (string) $h, '#prueba-gratis"' ) && self::hay_formulario() ) {
			$this->con_formulario = true;
		}
		if ( '' !== trim( (string) $h ) ) {
			echo '<div class="mpl-banner">' . $h . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( self::editando() ) {
			echo '<div class="mpl-banner mpl-banner-vacio"><strong>Espacio para tu banner</strong><span>Elígelo en Contenido › Banner: una imagen, una plantilla con mp Slider o un shortcode. Los visitantes no ven este aviso.</span></div>';
		}
	}

	// Todo lo que sigue sale ya escapado por las funciones de ayuda.
	// phpcs:disable WordPress.Security.EscapeOutput
	private function sale_soluciones( $s ) {
		echo '<section class="mpl-sec">';
		if ( '' !== self::v( $s, 'sol_titulo' ) ) {
			echo '<h2 class="mpl-h mpl-rayas">' . $this->ed( 'sol_titulo', $s['sol_titulo'] ) . '</h2>';
		}
		echo '<div class="mpl-soluciones">';
		foreach ( self::lista_de( $s, 'soluciones' ) as $i => $x ) {
			$pantalla = $this->pantalla( $s, $x );
			$lema     = self::v( $x, 'lema' );
			echo '<article class="mpl-sol"><header class="mpl-sol-cab">'
				. '<div class="mpl-sol-id">' . self::foto( isset( $x['logo'] ) ? $x['logo'] : [], 'mpl-logo', '' ) . '<h3 class="mpl-marca">' . $this->marca_ed( $x, 'soluciones', $i ) . '</h3></div>'
				. $this->ed( [ 'soluciones', $i, 'lema' ], $lema, 'p', 'mpl-lema' ) . '</header>'
				. ( $pantalla ? '<div class="mpl-portatil"><div class="mpl-tapa">' . $pantalla . '</div><div class="mpl-base"></div></div>' : '' )
				. self::puntos( self::v( $x, 'lista' ) )
				. $this->boton( self::v( $x, 'boton' ), isset( $x['link'] ) ? $x['link'] : [], 'sol' . $i, [ 'soluciones', $i, 'boton' ] )
				. '</article>';
		}
		echo '</div></section>';
	}

	/** Lo que va dentro del portátil: una imagen o la ventana editable. */
	private function pantalla( $s, $x ) {
		$tipo = self::v( $x, 'pantalla_tipo' );
		$img  = isset( $x['pantalla'] ) && is_array( $x['pantalla'] ) ? $x['pantalla'] : [];
		if ( 'nada' === $tipo ) {
			return '';
		}
		// Las páginas hechas con la 1.0.0 guardaron la imagen de muestra: ahora es la ventana editable.
		if ( 'ventana' === $tipo || ( ! empty( $img['url'] ) && 'pantalla-acuisuite.webp' === wp_basename( $img['url'] ) ) ) {
			return $this->ventana( $s );
		}
		return self::foto( $img, 'mpl-pantalla', 'Pantalla de ' . wp_strip_all_tags( trim( self::v( $x, 'nombre1' ) . self::v( $x, 'nombre2' ) ) ) );
	}

	private function ventana( $s ) {
		$g = function ( $k ) use ( $s ) {
			return isset( $s[ $k ] ) ? $s[ $k ] : [];
		};
		$logo = self::foto( $g( 'ven_logo' ), 'mpl-v-logo', '' );
		$h    = '<div class="mpl-ventana"><div class="mpl-v"><div class="mpl-v-cab">' . ( $logo ? '<span class="mpl-v-caja">' . $logo . '</span>' : '' )
			. '<div class="mpl-v-id"><div class="mpl-v-nom">' . $this->ed( 'ven_nombre1', self::v( $s, 'ven_nombre1' ) ) . $this->ed( 'ven_nombre2', self::v( $s, 'ven_nombre2' ), 'span', 'mpl-v-n2' ) . '</div>'
			. $this->ed( 'ven_lema', self::v( $s, 'ven_lema' ), 'div', 'mpl-v-lema' ) . '</div>';
		if ( self::si( $s, 'ven_botones' ) ) {
			$h .= '<div class="mpl-v-bot" aria-hidden="true">';
			foreach ( [ 'uso', 'productividad', 'reloj', 'soporte', 'engranaje' ] as $ic ) {
				$h .= '<span>' . MPLAND_Iconos::svg( $ic ) . '</span>';
			}
			$h .= '</div>';
		}
		$h .= '<svg class="mpl-v-ola" viewBox="0 0 1200 40" preserveAspectRatio="none" aria-hidden="true"><path fill="#1fa9f2" d="M0 0h1200v8C900 0 760 36 560 38S200 12 0 14z"/><path fill="#0b2a63" d="M0 0h1200v1C900-6 760 28 560 30S200 4 0 4z"/></svg></div>';
		$h .= '<div class="mpl-v-hola">' . self::foto( $g( 'ven_foto' ), 'mpl-v-foto', '' ) . '<span>' . $this->ed( 'ven_saludo', self::v( $s, 'ven_saludo' ) ) . ' ' . $this->ed( 'ven_usuario', self::v( $s, 'ven_usuario' ), 'strong' ) . ' ' . $this->ed( 'ven_rol', self::v( $s, 'ven_rol' ) ) . '</span></div><div class="mpl-v-mod">';
		foreach ( self::lista_de( $s, 'modulos' ) as $i => $m ) {
			$btn = $this->ed( [ 'modulos', $i, 'boton' ], self::v( $m, 'boton' ) );
			$at  = $this->href( isset( $m['link'] ) ? $m['link'] : [], 'mod' . $i );
			$tag = $at ? 'a' : 'span';
			$h  .= '<div class="mpl-v-m"><div class="mpl-v-ic">' . self::foto( isset( $m['icono'] ) ? $m['icono'] : [], '', '' ) . '</div><div class="mpl-v-t">'
				. $this->ed( [ 'modulos', $i, 'titulo' ], self::v( $m, 'titulo' ), 'div', 'mpl-v-tit' )
				. $this->ed( [ 'modulos', $i, 'texto' ], self::v( $m, 'texto' ), 'div', 'mpl-v-p' )
				. ( $btn ? '<' . $tag . ' ' . $at . ' class="mpl-v-btn">' . $btn . ' →</' . $tag . '>' : '' ) . '</div></div>';
		}
		return $h . '</div>' . $this->ed( 'ven_pie', self::v( $s, 'ven_pie' ), 'div', 'mpl-v-pie' ) . self::foto( $g( 'ven_mascota' ), 'mpl-v-masc', '' ) . '</div></div>';
	}

	private function sale_diferencia( $s ) {
		$sol   = array_values( self::lista_de( $s, 'soluciones' ) );
		$cab   = '';
		$corto = [];
		for ( $i = 0; $i < 2; $i++ ) {
			$x       = isset( $sol[ $i ] ) ? $sol[ $i ] : [];
			$corto[] = self::marca( $x );
			$cab    .= '<th scope="col" role="columnheader"><span class="mpl-col">' . self::foto( isset( $x['logo'] ) ? $x['logo'] : [], 'mpl-logo', '' ) . '<span class="mpl-marca">' . $corto[ $i ] . '</span></span></th>';
		}
		echo '<section class="mpl-sec mpl-dif"><div class="mpl-dif-txt">'
			. $this->ed( 'dif_titulo', self::v( $s, 'dif_titulo' ), 'h2', 'mpl-h' )
			. $this->ed( 'dif_texto', self::v( $s, 'dif_texto' ), 'p', 'mpl-p' )
			. '</div><table class="mpl-tabla" role="table"><thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">' . $this->ed( 'dif_cabeza', self::v( $s, 'dif_cabeza' ) ) . '</th>' . $cab . '</tr></thead><tbody role="rowgroup">';
		foreach ( self::lista_de( $s, 'filas' ) as $i => $f ) {
			$ic = MPLAND_Iconos::svg( self::v( $f, 'icono' ) );
			echo '<tr role="row"><th scope="row" role="rowheader"><span class="mpl-fila">' . ( $ic ? '<span class="mpl-cuadro">' . $ic . '</span>' : '' ) . $this->ed( [ 'filas', $i, 'nombre' ], self::v( $f, 'nombre' ) ) . '</span></th>'
				. '<td role="cell"><span class="mpl-marca mpl-mini" aria-hidden="true">' . $corto[0] . '</span>' . $this->ed( [ 'filas', $i, 'col1' ], self::v( $f, 'col1' ) ) . '</td>'
				. '<td role="cell"><span class="mpl-marca mpl-mini" aria-hidden="true">' . $corto[1] . '</span>' . $this->ed( [ 'filas', $i, 'col2' ], self::v( $f, 'col2' ) ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
	}

	private function sale_para_quien( $s ) {
		echo '<section class="mpl-pq">';
		if ( '' !== self::v( $s, 'pq_titulo' ) ) {
			echo $this->ed( 'pq_titulo', $s['pq_titulo'], 'h2', 'mpl-pq-tit' );
		}
		echo '<div class="mpl-pq-caja">';
		foreach ( self::lista_de( $s, 'publicos' ) as $i => $x ) {
			$ic = MPLAND_Iconos::svg( self::v( $x, 'icono' ) );
			echo '<div class="mpl-pq-col"><div class="mpl-pq-cab">' . ( $ic ? '<span class="mpl-persona">' . $ic . '</span>' : '' )
				. '<div><h3 class="mpl-marca">' . $this->marca_ed( $x, 'publicos', $i ) . '</h3>'
				. $this->ed( [ 'publicos', $i, 'subtitulo' ], self::v( $x, 'subtitulo' ), 'p', 'mpl-sub' )
				. '</div></div>' . self::puntos( self::v( $x, 'lista' ) ) . '</div>';
		}
		echo '</div></section>';
	}

	private function sale_asistente( $s ) {
		$sub = self::v( $s, 'asi_subtitulo' );
		$txt = self::v( $s, 'asi_texto' );
		echo '<section class="mpl-asi">' . self::foto( isset( $s['asi_img'] ) ? $s['asi_img'] : [], 'mpl-asi-img', '' )
			. '<div class="mpl-asi-txt"><h2 class="mpl-marca">' . $this->ed( 'asi_nombre', self::v( $s, 'asi_nombre' ) ) . ( self::si( $s, 'asi_registrada' ) ? '<sup>®</sup>' : '' ) . '</h2>'
			. $this->ed( 'asi_subtitulo', $sub, 'p', 'mpl-sub' )
			. $this->ed( 'asi_texto', $txt, 'p', 'mpl-p' )
			. $this->boton( self::v( $s, 'asi_boton' ), isset( $s['asi_link'] ) ? $s['asi_link'] : [], 'asi', 'asi_boton' )
			. '</div></section>';
	}

	private function sale_ecosistema( $s ) {
		$t1 = self::v( $s, 'eco_titulo1' );
		$t2 = self::v( $s, 'eco_titulo2' );
		echo '<section class="mpl-sec">';
		if ( '' !== $t1 . $t2 ) {
			echo '<h2 class="mpl-h mpl-rayas"><span class="mpl-h-in">' . $this->ed( 'eco_titulo1', $t1 ) . ( '' !== $t2 ? ' <em>' . $this->ed( 'eco_titulo2', $t2 ) . ( self::si( $s, 'eco_registrada' ) ? '<sup>®</sup>' : '' ) . '</em>' : '' ) . '</span></h2>';
		}
		if ( '' !== self::v( $s, 'eco_texto' ) ) {
			echo $this->ed( 'eco_texto', $s['eco_texto'], 'p', 'mpl-p mpl-eco-p' );
		}
		echo '<div class="mpl-eco">';
		foreach ( self::lista_de( $s, 'productos' ) as $i => $x ) {
			$logo = self::foto( isset( $x['logo'] ) ? $x['logo'] : [], 'mpl-logo', '' );
			$ic   = $logo ? '' : MPLAND_Iconos::svg( self::v( $x, 'icono' ) );
			$foto = self::foto( isset( $x['foto'] ) ? $x['foto'] : [], 'mpl-eco-foto', '' );
			$avi  = self::v( $x, 'aviso' );
			$at   = $this->href( isset( $x['link'] ) ? $x['link'] : [], 'eco' . $i );
			$tag  = $at ? 'a' : 'div';
			echo '<' . $tag . ' ' . $at . ' class="mpl-card' . ( $foto ? ' con-foto' : '' ) . ( '' !== $avi ? ' con-aviso' : '' ) . '" style="--c:' . esc_attr( self::tono( $x, 'color', '#0B63E5' ) ) . ';--f:' . esc_attr( self::tono( $x, 'fondo', '#CFE6FC' ) ) . '">'
				. '<div class="mpl-card-cab">' . $logo . ( $ic ? '<span class="mpl-bola">' . $ic . '</span>' : '' ) . '<h3 class="mpl-marca">' . $this->marca_ed( $x, 'productos', $i ) . '</h3></div>'
				. $this->ed( [ 'productos', $i, 'texto' ], self::v( $x, 'texto' ), 'p', 'mpl-p' ) . $foto
				. $this->ed( [ 'productos', $i, 'aviso' ], $avi, 'span', 'mpl-aviso' )
				. '</' . $tag . '>';
		}
		echo '</div></section>';
	}

	private function sale_beneficios( $s ) {
		$t2   = self::v( $s, 'ben_titulo2' );
		$pez  = '<path d="M2 12c8-12 26-13 36-3l9-7c-2 7-2 11 0 18l-9-7C28 24 10 23 2 12z"/>';
		$peces = '<svg class="mpl-peces" viewBox="0 0 120 60" fill="currentColor" aria-hidden="true"><g transform="translate(62 2) rotate(-6 24 12)">' . $pez . '</g><g transform="translate(4 32) rotate(5 24 12)">' . $pez . '</g></svg>';
		echo '<section class="mpl-ben"><svg class="mpl-ola mpl-ola1" viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true"><path class="a" d="M0 22C160-6 330 4 520 22s380 26 680-14v52H0z"/><path class="b" d="M0 34C170 0 340 14 540 32s380 18 660-10v38H0z"/></svg><div class="mpl-ben-in">';
		echo '<h2 class="mpl-h">' . $this->ed( 'ben_titulo1', self::v( $s, 'ben_titulo1' ) ) . ( '' !== $t2 ? ' ' . $this->ed( 'ben_titulo2', $t2, 'em' ) : '' ) . '</h2><ul class="mpl-ben-lista">';
		foreach ( self::lista_de( $s, 'beneficios' ) as $i => $x ) {
			echo '<li><span class="mpl-ben-ic" style="color:' . esc_attr( self::tono( $x, 'color', '#FFFFFF' ) ) . '">' . MPLAND_Iconos::svg( self::v( $x, 'icono' ) ) . '</span>' . $this->ed( [ 'beneficios', $i, 'texto' ], self::v( $x, 'texto' ) ) . '</li>';
		}
		echo '</ul></div><div class="mpl-mar"><svg class="mpl-ola mpl-ola2" viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true"><path class="a" d="M0 20C140-8 300 6 470 30s400 26 730-16v46H0z"/><path class="b" d="M0 34C160 4 300 18 480 40s420 12 720-22v42H0z"/></svg><div class="mpl-mar-in">'
			. ( self::si( $s, 'ben_peces' ) ? $peces : '' )
			. $this->boton( self::v( $s, 'demo_boton' ), isset( $s['demo_link'] ) ? $s['demo_link'] : [], 'demo', 'demo_boton', 'mpl-demo' )
			. ( self::si( $s, 'ben_peces' ) ? $peces : '' )
			. '</div></div></section>';
		if ( self::editando() && self::es_prueba( isset( $s['demo_link']['url'] ) ? $s['demo_link']['url'] : '' ) && ! self::hay_formulario() ) {
			echo '<p class="mpl-aviso-ed">El botón de demostración no abrirá el formulario: activa el plugin mp Tabla de Precios. Los visitantes no ven este aviso.</p>';
		}
	}
	// phpcs:enable
}
