<?php
/**
 * Plugin Name:       mp Equipo
 * Plugin URI:        https://github.com/Agroguajira/wordpress
 * Description:       Gestiona y muestra a los miembros de tu equipo de trabajo con un shortcode [equipo] o con el widget "Equipo" de Elementor.
 * Version:           1.7.4
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Agroindustriales de la Guajira
 * Author URI:        https://agroindustrialesdelaguajira.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       mi-equipo
 * Update URI:        https://github.com/Agroguajira/wordpress
 *
 * © mp Equipo · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MPEQ_VERSION', '1.7.4' );
define( 'MPEQ_FILE', __FILE__ );

/* Créditos, actualizaciones desde GitHub y panel en pestañas (familia Agroindustriales de la Guajira). */
require_once plugin_dir_path( __FILE__ ) . 'includes/familia.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/panel.php';
MPEQ_Familia::iniciar(
	array(
		'archivo'     => MPEQ_FILE,
		'version'     => MPEQ_VERSION,
		'nombre'      => 'mp Equipo',
		'zip'         => 'mp-equipo',
		'pagina'      => 'mp-equipo',
		'descripcion' => 'Miembros de tu equipo de trabajo con el shortcode [equipo] o el widget «MP Equipo» de Elementor.',
		'inicio'      => 'mpeq_panel_inicio',
	)
);

final class Mi_Equipo {

	const CPT      = 'miembro_equipo';
	const TAX      = 'departamento_equipo';
	const NONCE    = 'mi_equipo_guardar';
	const STYLE_ID = 'mi-equipo-estilos';

	/** Campos personalizados: clave => [etiqueta, tipo] */
	private static function campos() {
		return array(
			'cargo'     => array( 'Cargo / Puesto', 'text' ),
			'profesion' => array( 'Perfil de estudio (se muestra atrás)', 'text' ),
			'email'     => array( 'Correo electrónico', 'email' ),
			'telefono'  => array( 'Teléfono', 'text' ),
			'linkedin'  => array( 'LinkedIn (URL)', 'url' ),
			'x_twitter' => array( 'X / Twitter (URL)', 'url' ),
			'instagram' => array( 'Instagram (URL)', 'url' ),
			'sitio_web' => array( 'Sitio web (URL)', 'url' ),
		);
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'registrar' ) );
		add_filter( 'parent_file', array( __CLASS__, 'menu_activo' ) );
		add_action( 'admin_init', array( __CLASS__, 'direccion_antigua' ), 1 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'guardar' ) );
		add_shortcode( 'equipo', array( __CLASS__, 'shortcode' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'registrar_widget' ) );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'columnas' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'columna_valor' ), 10, 2 );
		register_activation_hook( __FILE__, array( __CLASS__, 'activar' ) );
		register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
	}

	public static function activar() {
		self::registrar();
		flush_rewrite_rules();
	}

	/* ---------- Registro de tipo de contenido y taxonomía ---------- */

	public static function registrar() {
		register_post_type(
			self::CPT,
			array(
				'labels'       => array(
					'name'          => 'Equipo',
					'singular_name' => 'Miembro',
					'add_new'       => 'Añadir miembro',
					'add_new_item'  => 'Añadir nuevo miembro',
					'edit_item'     => 'Editar miembro',
					'all_items'     => 'Todos los miembros',
					'menu_name'     => 'Equipo',
				),
				'public'       => true,
				'has_archive'  => false,
				// Sin elemento propio en la barra: se entra por Plugins AG › mp Equipo.
				'show_in_menu' => false,
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				'rewrite'      => array( 'slug' => 'equipo' ),
			)
		);

		register_taxonomy(
			self::TAX,
			self::CPT,
			array(
				'labels'       => array(
					'name'          => 'Departamentos',
					'singular_name' => 'Departamento',
					'add_new_item'  => 'Añadir departamento',
				),
				'hierarchical' => true,
				'show_in_rest' => true,
				'show_admin_column' => true,
				'rewrite'      => array( 'slug' => 'departamento' ),
			)
		);
	}

	/** En la lista, el editor y los departamentos queda marcado Plugins AG › mp Equipo. */
	public static function menu_activo( $parent_file ) {
		global $submenu_file;
		$pantalla = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $pantalla && self::CPT === $pantalla->post_type ) {
			$submenu_file = 'mp-equipo'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			return AGROGUAJIRA_MENU;
		}
		return $parent_file;
	}

	/** La dirección de la versión anterior (Equipo › Ajustes y actualizaciones) sigue sirviendo. */
	public static function direccion_antigua() {
		global $pagenow;
		if ( 'edit.php' === $pagenow && isset( $_GET['page'] ) && 'mp-equipo' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( admin_url( 'admin.php?page=mp-equipo' ) );
			exit;
		}
	}

	/* ---------- Campos en el editor ---------- */

	public static function meta_box() {
		add_meta_box(
			'mi_equipo_datos',
			'Datos del miembro',
			array( __CLASS__, 'meta_box_html' ),
			self::CPT,
			'normal',
			'high'
		);
	}

	public static function meta_box_html( $post ) {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		echo '<table class="form-table" role="presentation">';
		foreach ( self::campos() as $clave => $def ) {
			$valor = get_post_meta( $post->ID, '_equipo_' . $clave, true );
			printf(
				'<tr><th><label for="equipo_%1$s">%2$s</label></th><td><input type="%3$s" class="regular-text" id="equipo_%1$s" name="equipo_%1$s" value="%4$s"></td></tr>',
				esc_attr( $clave ),
				esc_html( $def[0] ),
				esc_attr( 'url' === $def[1] || 'email' === $def[1] ? $def[1] : 'text' ),
				esc_attr( $valor )
			);
		}
		echo '</table>';
		echo '<p class="description">El orden se controla con "Orden" en el panel Atributos. La biografía va en el editor principal.</p>';
	}

	public static function guardar( $post_id ) {
		if ( ! isset( $_POST[ self::NONCE . '_nonce' ] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ), self::NONCE ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( self::campos() as $clave => $def ) {
			$campo = 'equipo_' . $clave;
			$bruto = isset( $_POST[ $campo ] ) ? wp_unslash( $_POST[ $campo ] ) : '';
			switch ( $def[1] ) {
				case 'email':
					$valor = sanitize_email( $bruto );
					break;
				case 'url':
					$valor = esc_url_raw( $bruto );
					break;
				default:
					$valor = sanitize_text_field( $bruto );
			}
			if ( '' === $valor ) {
				delete_post_meta( $post_id, '_equipo_' . $clave );
			} else {
				update_post_meta( $post_id, '_equipo_' . $clave, $valor );
			}
		}
	}

	/* ---------- Columnas en el listado del admin ---------- */

	public static function columnas( $cols ) {
		$nuevas = array();
		foreach ( $cols as $k => $v ) {
			$nuevas[ $k ] = $v;
			if ( 'title' === $k ) {
				$nuevas['cargo'] = 'Cargo';
				$nuevas['email'] = 'Correo';
			}
		}
		return $nuevas;
	}

	public static function columna_valor( $col, $post_id ) {
		if ( 'cargo' === $col || 'email' === $col ) {
			echo esc_html( get_post_meta( $post_id, '_equipo_' . $col, true ) );
		}
	}

	/* ---------- Widget de Elementor ---------- */

	public static function registrar_widget( $widgets_manager ) {
		require_once plugin_dir_path( __FILE__ ) . 'includes/widget-elementor.php';
		$widgets_manager->register( new Mi_Equipo_Elementor_Widget() );
	}

	/* ---------- Shortcode y renderizado ---------- */

	private static function opciones() {
		return array(
			'columnas'  => 3,
			'biografia' => 'si',
			'contacto'  => 'si',
			'color'     => '#6366f1',
			'color2'    => '',
			'tema'      => 'claro',
			'animacion' => 'si',
		);
	}

	/**
	 * Uso: [equipo columnas="3" departamento="ventas" limite="-1" biografia="si"
	 *       contacto="si" color="#6366f1" color2="#ec4899" tema="claro|oscuro" animacion="si"]
	 */
	public static function shortcode( $atts ) {
		$a = shortcode_atts(
			array_merge( self::opciones(), array( 'departamento' => '', 'limite' => -1 ) ),
			$atts,
			'equipo'
		);

		$args = array(
			'post_type'      => self::CPT,
			'posts_per_page' => (int) $a['limite'],
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'post_status'    => 'publish',
		);
		if ( ! empty( $a['departamento'] ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => self::TAX,
					'field'    => 'slug',
					'terms'    => array_map( 'sanitize_title', explode( ',', $a['departamento'] ) ),
				),
			);
		}

		$consulta = new WP_Query( $args );
		$miembros = array();
		while ( $consulta->have_posts() ) {
			$consulta->the_post();
			$id     = get_the_ID();
			$deptos = get_the_terms( $id, self::TAX );
			$m      = array(
				'nombre' => get_the_title(),
				'depto'  => ( $deptos && ! is_wp_error( $deptos ) ) ? $deptos[0]->name : '',
				'bio'    => wp_strip_all_tags( get_post_field( 'post_content', $id ) ),
				'foto'   => has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, 'medium', array( 'loading' => 'lazy' ) ) : '',
			);
			foreach ( array_keys( self::campos() ) as $clave ) {
				$m[ $clave ] = get_post_meta( $id, '_equipo_' . $clave, true );
			}
			$miembros[] = $m;
		}
		wp_reset_postdata();

		return self::render( $miembros, $a );
	}

	/**
	 * Dibuja la cuadrícula. Cada miembro es un array con las claves:
	 * nombre, cargo, depto, bio, foto (HTML <img>), email, telefono,
	 * linkedin, x_twitter, instagram, sitio_web.
	 */
	public static function render( array $miembros, array $a ) {
		if ( ! $miembros ) {
			return '<p>' . esc_html__( 'Aún no hay miembros en el equipo.', 'mi-equipo' ) . '</p>';
		}

		$a      = array_merge( self::opciones(), $a );
		$assets = self::assets();

		$columnas = max( 1, min( 6, (int) $a['columnas'] ) );
		$color    = sanitize_hex_color( $a['color'] );
		$color    = $color ? $color : '#6366f1';
		$color2   = sanitize_hex_color( $a['color2'] );
		$extra    = $color2 ? ';--me-accent2:' . $color2 : '';
		$clases   = 'mi-equipo';
		$clases  .= 'oscuro' === $a['tema'] ? ' mi-equipo--oscuro' : '';
		$clases  .= 'no' !== $a['animacion'] ? ' mi-equipo--anim' : '';

		static $css_impreso = false;
		ob_start();
		if ( ! $css_impreso ) {
			echo '<style id="' . esc_attr( self::STYLE_ID ) . '">' . $assets[0] . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- CSS estático.
			$css_impreso = true;
		}
		printf(
			'<div class="%s" style="--me-cols:%d;--me-accent:%s%s">',
			esc_attr( $clases ),
			$columnas,
			esc_attr( $color ),
			esc_attr( $extra )
		);

		foreach ( array_values( $miembros ) as $i => $m ) {
			$g      = function ( $k ) use ( $m ) {
				return isset( $m[ $k ] ) ? $m[ $k ] : '';
			};
			$nombre = $g( 'nombre' );
			$cargo  = $g( 'cargo' );
			$perfil = $g( 'profesion' );

			// Compatibilidad: si no hay "Perfil de estudio", el texto del Cargo se trata como
			// perfil y pasa a la cara trasera; adelante queda solo la etiqueta de Departamento.
			$perfil_atras  = $perfil;
			$cargo_frente  = $cargo;
			if ( ! $perfil && $cargo ) {
				$perfil_atras = $cargo;
				$cargo_frente = '';
			}
			$depto  = $g( 'depto' );
			$foto   = $g( 'foto' );
			$bio    = trim( wp_strip_all_tags( $g( 'bio' ) ) );

			$tiene_dorso = ( 'no' !== $a['biografia'] && ( $bio || $perfil_atras ) );
			printf( '<article class="me-card%s" style="--me-i:%d">', $tiene_dorso ? ' tiene-dorso' : '', (int) $i );
			echo '<div class="me-card__inner">';

			/* Cara frontal */
			echo '<div class="me-card__cara me-card__frente">';
			echo '<div class="me-card__banner"></div>';

			if ( $tiene_dorso ) {
				printf(
					'<div class="me-card__foto" role="button" tabindex="0" aria-pressed="false" aria-label="%s">',
					esc_attr( sprintf( 'Ver descripción de %s', $nombre ) )
				);
			} else {
				echo '<div class="me-card__foto">';
			}
			echo '<span class="me-card__anillo"></span><div class="me-card__img">';
			if ( $foto ) {
				echo wp_kses_post( $foto );
			} else {
				echo '<span class="me-card__inicial" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $nombre, 0, 1 ) ) ) . '</span>';
			}
			echo '</div>';
			if ( $tiene_dorso ) {
				echo '<span class="me-card__voltear" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12a7 7 0 1 1-2-4.9"/><path d="M19 4v4h-4"/></svg></span>';
			}
			echo '</div>';

			echo '<h3 class="me-card__nombre">' . esc_html( $nombre ) . '</h3>';
			if ( $cargo_frente ) {
				echo '<p class="me-card__cargo">' . esc_html( $cargo_frente ) . '</p>';
			}
			if ( $depto ) {
				echo '<span class="me-card__depto">' . esc_html( $depto ) . '</span>';
			}
			if ( 'no' !== $a['contacto'] ) {
				echo self::enlaces( $m ); // phpcs:ignore WordPress.Security.EscapeOutput -- se escapa dentro.
			}
			echo '</div>';

			/* Cara trasera (descripción) */
			if ( $tiene_dorso ) {
				echo '<div class="me-card__cara me-card__dorso" role="button" tabindex="-1" aria-label="Volver">';
				$subtitulo = $perfil_atras;
				if ( $subtitulo ) {
					echo '<p class="me-card__cargo">' . esc_html( $subtitulo ) . '</p>';
				}
				if ( $bio ) {
					echo '<hr>';
					echo '<p class="me-card__texto">' . esc_html( wp_trim_words( $bio, 90 ) ) . '</p>';
				} else {
					echo '<div class="me-card__texto"></div>';
				}
				echo '<span class="me-card__volver">Volver</span>';
				echo '</div>';
			}

			echo '</div>';
			echo '</article>';
		}
		echo '</div>';
		echo '<script>' . $assets[1] . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput -- JS estático.

		return ob_get_clean();
	}

	/** Íconos SVG (estáticos, seguros). */
	private static function icono( $nombre ) {
		$p = array(
			'mail'      => '<path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/>',
			'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
			'linkedin'  => '<path d="M8 11v5"/><path d="M8 8v.01"/><path d="M12 16v-5"/><path d="M16 16v-3a2 2 0 0 0-4 0"/><path d="M3 7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4z"/>',
			'x'         => '<path d="M4 4l11.7 16H20L8.3 4z"/><path d="M4 20l6.8-6.8m2.4-2.4L20 4"/>',
			'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4"/><circle cx="12" cy="12" r="3"/><path d="M16.5 7.5v.01"/>',
			'web'       => '<circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8"/><path d="M11.5 3a17 17 0 0 0 0 18M12.5 3a17 17 0 0 1 0 18"/>',
		);
		return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[ $nombre ] . '</svg>';
	}

	private static function enlaces( array $m ) {
		$items = array();
		$email = isset( $m['email'] ) ? sanitize_email( $m['email'] ) : '';
		$tel   = isset( $m['telefono'] ) ? $m['telefono'] : '';
		if ( $email ) {
			$items[] = '<a class="me-icon" href="mailto:' . esc_attr( antispambot( $email ) ) . '" aria-label="Correo" title="Correo">' . self::icono( 'mail' ) . '</a>';
		}
		if ( $tel ) {
			$items[] = '<a class="me-icon" href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $tel ) ) . '" aria-label="Teléfono" title="Teléfono">' . self::icono( 'phone' ) . '</a>';
		}
		$redes = array(
			'linkedin'  => array( 'LinkedIn', 'linkedin' ),
			'x_twitter' => array( 'X', 'x' ),
			'instagram' => array( 'Instagram', 'instagram' ),
			'sitio_web' => array( 'Sitio web', 'web' ),
		);
		foreach ( $redes as $clave => $def ) {
			$url = isset( $m[ $clave ] ) ? esc_url( $m[ $clave ] ) : '';
			if ( $url ) {
				$items[] = '<a class="me-icon" href="' . $url . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $def[0] ) . '" title="' . esc_attr( $def[0] ) . '">' . self::icono( $def[1] ) . '</a>';
			}
		}
		return $items ? '<div class="me-card__enlaces">' . implode( '', $items ) . '</div>' : '';
	}

	/* ---------- Estilos y efectos ---------- */

	private static function assets() {
		$css = <<<'CSS'
.mi-equipo{--me-accent:#6366f1;--me-bg:#fff;--me-text:#111827;--me-muted:#6b7280;--me-border:#e5e7eb;display:grid;grid-template-columns:repeat(auto-fill,minmax(max(220px,calc((100% - 28px*(var(--me-cols,3) - 1))/var(--me-cols,3))),1fr));gap:28px;margin:2em 0}
.mi-equipo--oscuro{--me-bg:#1f2937;--me-text:#f9fafb;--me-muted:#9ca3af;--me-border:#374151}
.me-card{position:relative;perspective:1200px;transition:transform .35s cubic-bezier(.2,.8,.2,1);will-change:transform}
.me-card:hover{transform:translateY(-8px) perspective(900px) rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg))}
.me-card__inner{position:relative;display:grid;height:100%;transform-style:preserve-3d;transition:transform .8s cubic-bezier(.4,.2,.2,1)}
.me-card.is-flipped .me-card__inner{transform:rotateY(180deg)}
.me-card__cara{position:relative;overflow:hidden;border-radius:20px;border:1px solid var(--me-border);background:var(--me-bg);color:var(--me-text);-webkit-backface-visibility:hidden;backface-visibility:hidden;transition:box-shadow .35s}
.me-card:hover .me-card__cara{box-shadow:0 22px 40px -14px color-mix(in srgb,var(--me-accent) 45%,transparent)}
.me-card__frente{grid-area:1/1;padding:0 22px 24px;text-align:center}
.me-card__frente::before{content:"";position:absolute;inset:0;pointer-events:none;opacity:0;transition:opacity .3s;background:radial-gradient(260px circle at var(--mx,50%) var(--my,0%),color-mix(in srgb,var(--me-accent) 16%,transparent),transparent 70%)}
.me-card:hover .me-card__frente::before{opacity:1}
.me-card__dorso{grid-area:1/1;transform:rotateY(180deg);display:flex;flex-direction:column;padding:28px 22px 20px;text-align:center;color:#fff;border-color:transparent;cursor:pointer;background:linear-gradient(rgba(0,0,0,.16),rgba(0,0,0,.16)),linear-gradient(135deg,var(--me-accent),var(--me-accent2,color-mix(in srgb,var(--me-accent) 35%,#ec4899)))}
.me-card__dorso .me-card__nombre{color:#fff}
.me-card__dorso .me-card__cargo{color:#fff;font-weight:600;font-size:1.05rem;line-height:1.35;margin-bottom:12px}
.me-card__dorso hr{width:100%;height:1px;margin:0 0 12px;border:0;background:rgba(255,255,255,.35)}
.me-card__texto{margin:auto 0;padding:8px 0;text-align:justify;text-justify:inter-word;-webkit-hyphens:auto;hyphens:auto;overflow-wrap:break-word;font-size:.9rem;line-height:1.6;color:rgba(255,255,255,.96)}
.me-card__volver{align-self:center;margin-top:14px;padding:5px 16px;border-radius:999px;font-size:.72rem;font-weight:600;letter-spacing:.05em;text-transform:uppercase;background:rgba(255,255,255,.22);transition:background .25s}
.me-card__dorso:hover .me-card__volver{background:rgba(255,255,255,.38)}
.me-card__banner{height:92px;margin:0 -22px;background:linear-gradient(135deg,var(--me-accent),var(--me-accent2,color-mix(in srgb,var(--me-accent) 35%,#ec4899)));transition:height .35s}
.me-card:hover .me-card__banner{height:104px}
.me-card__foto{position:relative;width:116px;height:116px;margin:-58px auto 14px;transition:margin .35s;outline:none}
.tiene-dorso .me-card__foto{cursor:pointer}
.me-card:hover .me-card__foto{margin-top:-52px}
.me-card__foto:focus-visible .me-card__img{box-shadow:0 0 0 3px var(--me-accent)}
.me-card__anillo{position:absolute;inset:-5px;border-radius:50%;background:conic-gradient(var(--me-accent),#ec4899,#f59e0b,var(--me-accent));opacity:0;transition:opacity .3s}
.me-card:hover .me-card__anillo{opacity:1;animation:me-giro 3s linear infinite}
.me-card__img{position:relative;width:100%;height:100%;border-radius:50%;overflow:hidden;border:4px solid var(--me-bg);background:color-mix(in srgb,var(--me-accent) 14%,var(--me-bg));display:flex;align-items:center;justify-content:center}
.me-card__img img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s}
.me-card:hover .me-card__img img{transform:scale(1.12)}
.me-card__inicial{font-size:44px;font-weight:700;color:var(--me-accent)}
.me-card__voltear{position:absolute;right:-6px;bottom:0;z-index:3;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;background:var(--me-accent);border:3px solid var(--me-bg);transition:transform .5s}
.me-card:hover .me-card__voltear{transform:rotate(180deg) scale(1.1)}
.me-card__nombre{margin:0 0 2px;font-size:1.2rem;color:inherit}
.me-card__cargo{margin:0 0 10px;color:var(--me-muted);font-size:.95rem}
.me-card__depto{display:inline-block;margin-bottom:10px;padding:3px 12px;border-radius:999px;font-size:.7rem;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:var(--me-accent);background:color-mix(in srgb,var(--me-accent) 13%,transparent)}
.me-card__enlaces{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-top:14px}
.me-icon{display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:50%;color:var(--me-accent);background:color-mix(in srgb,var(--me-accent) 12%,transparent);text-decoration:none;transition:transform .25s,background .25s,color .25s}
.me-icon:hover{background:var(--me-accent);color:#fff;transform:translateY(-3px) rotate(-6deg)}
.mi-equipo--anim.is-js .me-card{opacity:0;transform:translateY(34px)}
.mi-equipo--anim.is-js .me-card.is-visible{opacity:1;transform:none;transition:opacity .7s ease calc(var(--me-i,0)*90ms),transform .7s cubic-bezier(.2,.8,.2,1) calc(var(--me-i,0)*90ms)}
.mi-equipo--anim.is-js .me-card.is-done{transition:transform .35s cubic-bezier(.2,.8,.2,1)}
.mi-equipo--anim.is-js .me-card.is-done:hover{transform:translateY(-8px) perspective(900px) rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg))}
@keyframes me-giro{to{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.me-card,.me-card *{transition:none!important;animation:none!important}.mi-equipo--anim.is-js .me-card{opacity:1;transform:none}}
CSS;

		$js = <<<'JS'
(function(){
var calmo=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
var puntero=window.matchMedia&&matchMedia('(hover: hover)').matches;
document.querySelectorAll('.mi-equipo').forEach(function(g){
if(g.dataset.listo){return;}g.dataset.listo=1;
var cs=g.querySelectorAll('.me-card');
g.querySelectorAll('.me-card.tiene-dorso').forEach(function(c){
var f=c.querySelector('.me-card__foto'),d=c.querySelector('.me-card__dorso');
function voltear(on){
if(on){g.querySelectorAll('.me-card.is-flipped').forEach(function(o){if(o!==c){o.classList.remove('is-flipped');var od=o.querySelector('.me-card__dorso'),of=o.querySelector('.me-card__foto');if(od){od.tabIndex=-1;}if(of){of.setAttribute('aria-pressed','false');}}});}
c.classList.toggle('is-flipped',on);
f.setAttribute('aria-pressed',on?'true':'false');
d.tabIndex=on?0:-1;
}
function tecla(fn){return function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();fn();}};}
function alternar(){voltear(!c.classList.contains('is-flipped'));}
function cerrar(){voltear(false);}
f.addEventListener('click',alternar);f.addEventListener('keydown',tecla(alternar));
d.addEventListener('click',cerrar);d.addEventListener('keydown',tecla(cerrar));
});
if(!calmo&&puntero){cs.forEach(function(c){
c.addEventListener('mousemove',function(e){var r=c.getBoundingClientRect(),x=e.clientX-r.left,y=e.clientY-r.top;
c.style.setProperty('--mx',x+'px');c.style.setProperty('--my',y+'px');
c.style.setProperty('--ry',((x/r.width-.5)*8)+'deg');c.style.setProperty('--rx',(-(y/r.height-.5)*8)+'deg');});
c.addEventListener('mouseleave',function(){c.style.setProperty('--rx','0deg');c.style.setProperty('--ry','0deg');});});}
if(!calmo&&g.classList.contains('mi-equipo--anim')&&'IntersectionObserver' in window){
g.classList.add('is-js');
var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){var t=e.target;t.classList.add('is-visible');setTimeout(function(){t.classList.add('is-done');},1500);io.unobserve(t);}});},{threshold:.15});
cs.forEach(function(c){io.observe(c);});}
});
})();
JS;

		return array( $css, $js );
	}
}

Mi_Equipo::init();
