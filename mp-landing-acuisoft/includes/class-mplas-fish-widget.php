<?php
/**
 * Widget «MP Landing AcuiSoft Fish» para Elementor: la misma página, con el contenido de AcuiSoft Fish.
 *
 * © mp Landing AcuiSoft · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

defined( 'ABSPATH' ) || exit;

class MPLAS_Fish_Widget extends MPLAS_Widget {

	public function get_name() {
		return 'mp_landing_acuisoft_fish';
	}

	public function get_title() {
		return 'MP Landing AcuiSoft Fish v' . MPLAS_VERSION;
	}

	public function get_keywords() {
		return [ 'landing', 'acuisoft', 'fish', 'pagina', 'presentacion', 'granja', 'peces', 'planes', 'mp' ];
	}

	protected function con_ventana() {
		return false;
	}

	protected function fabrica() {
		static $f = null;
		if ( null === $f ) {
			$funciones = [];
			foreach ( [
				[ 'produccion', 'Lotes y estanques', 'Sabe qué hay en cada estanque', 'Controla tus lotes y estanques: días de cultivo, especie y biomasa.' ],
				[ 'agua', 'Calidad del agua', 'Vigila los parámetros', 'Registra pH, temperatura, oxígeno, amonio, nitrito, nitrato y salinidad de cada estanque.' ],
				[ 'alimentacion', 'Alimentación', 'Cuida cada kilo de alimento', 'Controla las raciones, el inventario por etapa y el factor de conversión.' ],
				[ 'escudo', 'Supervivencia', 'Detecta a tiempo la mortalidad', 'Lleva la cuenta de los peces que se pierden y de los que siguen en cultivo.' ],
				[ 'costos', 'Finanzas', 'Conoce tu utilidad', 'Reúne los costos, las compras, las ventas y las utilidades de la granja.' ],
				[ 'productividad', 'Proyecciones e informes', 'Decide con datos', 'Proyecta tu producción y consulta los informes de tu granja.' ],
			] as $x ) {
				$funciones[] = [ 'simbolo' => $x[0], 'nombre' => $x[1], 'titulo' => $x[2], 'texto' => $x[3] ];
			}
			$f = [
				'por_logo'     => 'acuisoft-fish.png',
				'por_nombre1'  => 'AcuiSoft',
				'por_nombre2'  => ' Fish',
				'por_lema'     => 'Gestión integral de granjas piscícolas',
				'por_titulo'   => 'Tu granja piscícola bajo control, todos los días',
				'por_texto'    => 'Lotes, agua, alimento, mortalidad y cuentas en un mismo tablero, para saber cómo va cada estanque.',
				'por_boton'    => 'Ver planes y precios',
				'por_link'     => '/#planes',
				'por_boton2'   => 'Ver las funciones',
				'por_img'      => 'pantalla-acuisoft-fish.webp',
				'her_titulo'   => 'Qué puedes hacer con AcuiSoft Fish',
				'her_texto'    => 'Lo que pasa en tu granja, registrado y fácil de consultar.',
				'herramientas' => $funciones,
				'pq_icono'     => 'productor',
				'pq_titulo'    => 'Hecho para productores piscícolas',
				'pq_lista'     => "Propietarios de granjas\nAdministradores de producción\nCooperativas y asociaciones\nPequeños y medianos productores\nProyectos productivos y ONG",
				'pq_foto'      => 'tilapia.webp',
				'asi_link'     => '#acuiboot-fish',
				'pasos'        => [
					[ 'titulo' => 'Escoge tu plan', 'texto' => 'Mira cuál se ajusta al número de estanques de tu granja.' ],
					[ 'titulo' => 'Haz el pago', 'texto' => 'Paga con el código QR Bre-B y sube la captura.' ],
					[ 'titulo' => 'Recibe tu acceso', 'texto' => 'Verificamos el pago y te enviamos por correo los datos para entrar.' ],
				],
				'demo_titulo'  => 'Empieza a llevar tu granja con AcuiSoft Fish',
				'demo_texto'   => 'Compara los planes y escoge el de tu granja.',
				'demo_boton'   => 'Ver planes y precios',
				'demo_link'    => '/#planes',
			];
		}
		return $f;
	}
}
