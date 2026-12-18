<?php
/**
 * Widget de Elementor: "Equipo".
 * Permite escribir los perfiles directamente en el panel de Contenido.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

class Mi_Equipo_Elementor_Widget extends Widget_Base {

	public function get_name() {
		return 'mi_equipo';
	}

	public function get_title() {
		return 'MP Equipo';
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'mp', 'equipo', 'team', 'miembros', 'perfiles', 'personas' );
	}

	protected function register_controls() {

		/* ----- Perfiles ----- */
		$this->start_controls_section(
			'seccion_perfiles',
			array(
				'label' => 'Perfiles',
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'origen',
			array(
				'label'   => 'Origen de los perfiles',
				'type'    => Controls_Manager::SELECT,
				'default' => 'manual',
				'options' => array(
					'manual' => 'Escribirlos aquí',
					'plugin' => 'Usar los guardados en Equipo',
				),
			)
		);

		$r = new Repeater();
		$r->add_control( 'foto', array( 'label' => 'Foto', 'type' => Controls_Manager::MEDIA, 'default' => array( 'url' => '' ) ) );
		$r->add_control( 'nombre', array( 'label' => 'Nombre', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => 'Nombre Apellido' ) );
		$r->add_control( 'cargo', array( 'label' => 'Cargo', 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'profesion', array( 'label' => 'Perfil de estudio (atrás)', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'placeholder' => 'Ingeniero Industrial' ) );
		$r->add_control( 'depto', array( 'label' => 'Departamento', 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$r->add_control( 'bio', array( 'label' => 'Descripción de la actividad (atrás)', 'type' => Controls_Manager::TEXTAREA, 'rows' => 4 ) );
		$r->add_control( 'email', array( 'label' => 'Correo', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'placeholder' => 'nombre@empresa.com' ) );
		$r->add_control( 'telefono', array( 'label' => 'Teléfono', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'placeholder' => '+57 300 000 0000' ) );
		$r->add_control( 'linkedin', array( 'label' => 'LinkedIn (URL)', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'placeholder' => 'https://' ) );
		$r->add_control( 'x_twitter', array( 'label' => 'X / Twitter (URL)', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'placeholder' => 'https://' ) );
		$r->add_control( 'instagram', array( 'label' => 'Instagram (URL)', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'placeholder' => 'https://' ) );
		$r->add_control( 'sitio_web', array( 'label' => 'Sitio web (URL)', 'type' => Controls_Manager::TEXT, 'label_block' => true, 'placeholder' => 'https://' ) );

		$this->add_control(
			'miembros',
			array(
				'label'       => 'Miembros',
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array( 'nombre' => 'Nombre Apellido', 'cargo' => 'Cargo' ),
				),
				'title_field' => '{{{ nombre }}}',
				'button_text' => 'Añadir miembro',
				'condition'   => array( 'origen' => 'manual' ),
			)
		);

		$this->add_control(
			'departamento',
			array(
				'label'       => 'Filtrar por departamento (slug)',
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'ventas',
				'description' => 'Déjalo vacío para mostrar a todos.',
				'condition'   => array( 'origen' => 'plugin' ),
			)
		);

		$this->add_control(
			'limite',
			array(
				'label'     => 'Máximo de miembros',
				'type'      => Controls_Manager::NUMBER,
				'default'   => -1,
				'min'       => -1,
				'condition' => array( 'origen' => 'plugin' ),
			)
		);

		$this->end_controls_section();

		/* ----- Diseño ----- */
		$this->start_controls_section(
			'seccion_diseno',
			array(
				'label' => 'Diseño y colores',
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'columnas',
			array(
				'label'   => 'Columnas',
				'type'    => Controls_Manager::SELECT,
				'default' => '3',
				'options' => array( '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ),
			)
		);

		$this->add_control(
			'color',
			array(
				'label'   => 'Color principal',
				'type'    => Controls_Manager::COLOR,
				'alpha'   => false,
				'default' => '#6366f1',
			)
		);

		$this->add_control(
			'color2',
			array(
				'label'       => 'Color final del degradado',
				'type'        => Controls_Manager::COLOR,
				'alpha'       => false,
				'description' => 'Si lo dejas vacío se usa un degradado automático. Usa el mismo color que el principal para un fondo sólido.',
			)
		);

		$this->add_control(
			'tema',
			array(
				'label'   => 'Tema de las tarjetas',
				'type'    => Controls_Manager::SELECT,
				'default' => 'claro',
				'options' => array( 'claro' => 'Claro', 'oscuro' => 'Oscuro' ),
			)
		);

		$this->add_control( 'biografia', array( 'label' => 'Mostrar biografía', 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes' ) );
		$this->add_control( 'contacto', array( 'label' => 'Mostrar íconos de contacto', 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes' ) );
		$this->add_control( 'animacion', array( 'label' => 'Animación de entrada', 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes' ) );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$a = array(
			'columnas'  => isset( $s['columnas'] ) ? $s['columnas'] : 3,
			'color'     => ! empty( $s['color'] ) ? $s['color'] : '#6366f1',
			'color2'    => ! empty( $s['color2'] ) ? $s['color2'] : '',
			'tema'      => isset( $s['tema'] ) ? $s['tema'] : 'claro',
			'biografia' => 'yes' === $s['biografia'] ? 'si' : 'no',
			'contacto'  => 'yes' === $s['contacto'] ? 'si' : 'no',
			'animacion' => 'yes' === $s['animacion'] ? 'si' : 'no',
		);

		if ( 'plugin' === $s['origen'] ) {
			$a['departamento'] = ! empty( $s['departamento'] ) ? $s['departamento'] : '';
			$a['limite']       = isset( $s['limite'] ) ? (int) $s['limite'] : -1;
			echo Mi_Equipo::shortcode( $a ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado en la clase.
			return;
		}

		$miembros = array();
		foreach ( (array) $s['miembros'] as $it ) {
			$nombre = isset( $it['nombre'] ) ? $it['nombre'] : '';
			$foto   = '';
			if ( ! empty( $it['foto']['id'] ) ) {
				$foto = wp_get_attachment_image( (int) $it['foto']['id'], 'medium', false, array( 'loading' => 'lazy', 'alt' => $nombre ) );
			} elseif ( ! empty( $it['foto']['url'] ) ) {
				$foto = '<img src="' . esc_url( $it['foto']['url'] ) . '" alt="' . esc_attr( $nombre ) . '" loading="lazy">';
			}
			$m = array( 'nombre' => $nombre, 'foto' => $foto );
			foreach ( array( 'cargo', 'profesion', 'depto', 'bio', 'email', 'telefono', 'linkedin', 'x_twitter', 'instagram', 'sitio_web' ) as $k ) {
				$m[ $k ] = isset( $it[ $k ] ) ? $it[ $k ] : '';
			}
			$miembros[] = $m;
		}

		echo Mi_Equipo::render( $miembros, $a ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado en la clase.
	}
}
