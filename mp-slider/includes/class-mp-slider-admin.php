<?php
/**
 * Panel de configuración de mp Slider.
 *
 * @package mp-slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MP_Slider_Admin {

	const PAGE = 'mp-slider';

	/** @var MP_Slider_Admin|null */
	private static $instance = null;

	/** @var string */
	private $hook = '';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MP_SLIDER_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		add_filter( 'admin_footer_text', array( $this, 'footer_text' ) );
		add_filter( 'update_footer', array( $this, 'footer_version' ), 20 );
	}

	public function menu() {
		// Globo naranja de WordPress cuando hay una versión nueva (como en «Plugins»).
		$menu_title = __( 'mp Slider', 'mp-slider' );
		$nueva      = current_user_can( 'update_plugins' ) && MP_Slider_Updater::instance()->has_update();
		if ( $nueva ) {
			$menu_title .= ' <span class="update-plugins count-1"><span class="plugin-count">1</span></span>';
		}

		// Submenú dentro del menú común «Plugins AG» de la familia Agroindustriales de la Guajira.
		$this->hook = add_submenu_page(
			AGROGUAJIRA_MENU,
			__( 'mp Slider', 'mp-slider' ),
			$menu_title,
			'manage_options',
			self::PAGE,
			array( $this, 'render' )
		);

		agroguajira_menu_anotar(
			array(
				'id'          => self::PAGE,
				'nombre'      => 'mp Slider',
				'version'     => MP_SLIDER_VERSION,
				'url'         => admin_url( 'admin.php?page=' . self::PAGE ),
				'logo'        => MP_Slider_Admin::imagen( 'mp-slider-logo-128.png' ),
				'descripcion' => 'Slider para Elementor con efectos de transición y panel de configuración global.',
				'nueva'       => $nueva,
			)
		);
	}

	/** Dirección de una imagen de assets/images/, con su fecha para que el navegador no muestre una copia vieja. */
	public static function imagen( $archivo ) {
		$ruta = MP_SLIDER_PATH . 'assets/images/' . $archivo;
		$url  = MP_SLIDER_URL . 'assets/images/' . $archivo;
		return is_readable( $ruta ) ? add_query_arg( 'v', MP_SLIDER_VERSION . '-' . filemtime( $ruta ), $url ) : $url;
	}

	/**
	 * Ícono de la barra lateral: silueta AG de la familia Agroindustriales de la Guajira.
	 * SVG de una sola tinta que WordPress colorea solo (normal, al pasar el ratón y activo).
	 *
	 * @return string
	 */
	public static function menu_icon() {
		$file = MP_SLIDER_PATH . 'assets/images/ag-menu.svg';
		$svg  = is_readable( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		return $svg ? 'data:image/svg+xml;base64,' . base64_encode( $svg ) : 'dashicons-images-alt2'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	public function register() {
		register_setting(
			'mp_slider_group',
			MP_SLIDER_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'MP_Slider_Settings', 'sanitize' ),
				'default'           => MP_Slider_Settings::defaults(),
			)
		);
	}

	private function is_our_page() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && $this->hook && $screen->id === $this->hook;
	}

	public function assets( $hook ) {
		if ( $hook !== $this->hook ) {
			return;
		}
		wp_enqueue_style( 'mp-slider-admin', MP_SLIDER_URL . 'assets/css/mp-slider-admin.css', array(), MP_SLIDER_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'mp-slider', MP_SLIDER_URL . 'assets/css/mp-slider.css', array(), MP_SLIDER_VERSION );
		wp_enqueue_script( 'mp-slider', MP_SLIDER_URL . 'assets/js/mp-slider.js', array(), MP_SLIDER_VERSION, true );
		wp_enqueue_script( 'mp-slider-admin', MP_SLIDER_URL . 'assets/js/mp-slider-admin.js', array( 'jquery', 'wp-color-picker', 'mp-slider' ), MP_SLIDER_VERSION, true );
		wp_localize_script(
			'mp-slider-admin',
			'mpSliderAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => array(
					'done'   => __( 'Actualización completada. Recargando el panel…', 'mp-slider' ),
					'failed' => __( 'No se pudo actualizar:', 'mp-slider' ),
					'retry'  => __( 'Puedes intentarlo de nuevo o usar la página de actualizaciones de WordPress.', 'mp-slider' ),
				),
			)
		);
	}

	public function action_links( $links ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Configuración', 'mp-slider' ) . '</a>' );
		return $links;
	}

	public function row_meta( $links, $file ) {
		if ( plugin_basename( MP_SLIDER_FILE ) === $file ) {
			$links[] = esc_html( MP_Slider_Credits::text() );
		}
		return $links;
	}

	public function footer_text( $text ) {
		if ( $this->is_our_page() ) {
			return esc_html( MP_Slider_Credits::text() );
		}
		return $text;
	}

	public function footer_version( $text ) {
		if ( $this->is_our_page() ) {
			return esc_html( MP_Slider_Credits::version_text() );
		}
		return $text;
	}

	/* ------------------------------------------------------------------
	 * Campos
	 * ------------------------------------------------------------------ */

	private function name( $key ) {
		return MP_SLIDER_OPTION . '[' . $key . ']';
	}

	private function field_select( $key, $label, $options, $value, $help = '' ) {
		printf( '<tr><th scope="row"><label for="mp-%1$s">%2$s</label></th><td><select id="mp-%1$s" name="%3$s" data-mp-key="%1$s">', esc_attr( $key ), esc_html( $label ), esc_attr( $this->name( $key ) ) );
		foreach ( $options as $opt_value => $opt_label ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt_value ), selected( $value, $opt_value, false ), esc_html( $opt_label ) );
		}
		echo '</select>';
		$this->help( $help );
		echo '</td></tr>';
	}

	private function field_number( $key, $label, $value, $min, $max, $step, $unit, $help = '' ) {
		printf(
			'<tr><th scope="row"><label for="mp-%1$s">%2$s</label></th><td><input type="number" class="small-text" id="mp-%1$s" name="%3$s" value="%4$s" min="%5$s" max="%6$s" step="%7$s" data-mp-key="%1$s" /> <span class="mp-unit">%8$s</span>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $this->name( $key ) ),
			esc_attr( $value ),
			esc_attr( $min ),
			esc_attr( $max ),
			esc_attr( $step ),
			esc_html( $unit )
		);
		$this->help( $help );
		echo '</td></tr>';
	}

	private function field_toggle( $key, $label, $value, $help = '' ) {
		printf(
			'<tr><th scope="row">%2$s</th><td><label class="mp-switch"><input type="hidden" name="%3$s" value="0" /><input type="checkbox" id="mp-%1$s" name="%3$s" value="1" %4$s data-mp-key="%1$s" /><span class="mp-switch__slider"></span></label>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $this->name( $key ) ),
			checked( $value, 1, false )
		);
		$this->help( $help );
		echo '</td></tr>';
	}

	private function field_color( $key, $label, $value, $alpha = false, $help = '' ) {
		if ( $alpha ) {
			printf(
				'<tr><th scope="row"><label for="mp-%1$s">%2$s</label></th><td><input type="text" class="regular-text" id="mp-%1$s" name="%3$s" value="%4$s" data-mp-key="%1$s" placeholder="rgba(0,0,0,0.35)" />',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( $this->name( $key ) ),
				esc_attr( $value )
			);
		} else {
			printf(
				'<tr><th scope="row"><label for="mp-%1$s">%2$s</label></th><td><input type="text" class="mp-color" id="mp-%1$s" name="%3$s" value="%4$s" data-mp-key="%1$s" />',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( $this->name( $key ) ),
				esc_attr( $value )
			);
		}
		$this->help( $help );
		echo '</td></tr>';
	}

	private function help( $text ) {
		if ( $text ) {
			echo '<p class="description">' . esc_html( $text ) . '</p>';
		}
	}

	/* ------------------------------------------------------------------
	 * Página
	 * ------------------------------------------------------------------ */

	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = MP_Slider_Settings::get();
		?>
		<div class="wrap mp-admin">
			<?php /* Los avisos de WordPress y de otros plugins se colocan aquí, fuera de la cabecera. */ ?>
			<hr class="wp-header-end">


			<?php if ( ! did_action( 'elementor/loaded' ) ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Elementor no está activo. Instálalo y actívalo para usar el widget mp Slider.', 'mp-slider' ); ?></p></div>
			<?php endif; ?>

			<?php settings_errors(); ?>

			<?php if ( isset( $_GET['mp-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					/* translators: %s: versión */
					echo esc_html( sprintf( __( 'mp Slider se actualizó correctamente a la versión %s.', 'mp-slider' ), MP_SLIDER_VERSION ) );
					?>
				</p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['mp-checked'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Se buscaron actualizaciones en GitHub.', 'mp-slider' ); ?></p></div>
			<?php endif; ?>

			<header class="mp-admin__header">
				<img src="<?php echo esc_url( self::imagen( 'mp-slider-logo-256.png' ) ); ?>" alt="<?php esc_attr_e( 'mp Slider', 'mp-slider' ); ?>" width="64" height="64" />
				<div>
					<h1><?php esc_html_e( 'mp Slider', 'mp-slider' ); ?> <span class="mp-badge"><?php echo esc_html( 'v' . MP_SLIDER_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Configuración global. Cada widget de Elementor puede usar estos valores o sobrescribirlos.', 'mp-slider' ); ?></p>
				</div>
			</header>

			<nav class="nav-tab-wrapper mp-tabs" role="tablist">
				<?php
				$tabs = array(
					'transiciones'    => array( 'dashicons-controls-repeat', __( 'Transiciones', 'mp-slider' ) ),
					'reproduccion'    => array( 'dashicons-controls-play', __( 'Reproducción', 'mp-slider' ) ),
					'navegacion'      => array( 'dashicons-leftright', __( 'Navegación', 'mp-slider' ) ),
					'apariencia'      => array( 'dashicons-admin-appearance', __( 'Apariencia', 'mp-slider' ) ),
					'actualizaciones' => array( 'dashicons-update', __( 'Actualizaciones', 'mp-slider' ) ),
				);
				foreach ( $tabs as $tab_id => $tab ) {
					printf(
						'<a href="#%1$s" class="nav-tab" role="tab" data-mp-tab="%1$s"><span class="dashicons %2$s" aria-hidden="true"></span> %3$s</a>',
						esc_attr( $tab_id ),
						esc_attr( $tab[0] ),
						esc_html( $tab[1] )
					);
				}
				?>
			</nav>

			<div class="mp-admin__grid">
				<form method="post" action="options.php" class="mp-admin__form">
					<?php settings_fields( 'mp_slider_group' ); ?>

					<div class="mp-card" data-mp-panel="transiciones">
						<h2><?php esc_html_e( 'Transiciones', 'mp-slider' ); ?></h2>
						<table class="form-table" role="presentation">
							<?php
							$this->field_select( 'effect', __( 'Efecto por defecto', 'mp-slider' ), MP_Slider_Settings::effects(), $s['effect'] );
							$this->field_select( 'text_animation', __( 'Animación del texto', 'mp-slider' ), MP_Slider_Settings::text_animations(), $s['text_animation'] );
							$this->field_number( 'speed', __( 'Duración de la transición', 'mp-slider' ), $s['speed'], 100, 5000, 50, 'ms' );
							?>
						</table>
					</div>

					<div class="mp-card" data-mp-panel="reproduccion">
						<h2><?php esc_html_e( 'Reproducción', 'mp-slider' ); ?></h2>
						<table class="form-table" role="presentation">
							<?php
							$this->field_toggle( 'autoplay', __( 'Reproducción automática', 'mp-slider' ), $s['autoplay'] );
							$this->field_number( 'delay', __( 'Tiempo entre diapositivas', 'mp-slider' ), $s['delay'], 1000, 60000, 500, 'ms' );
							$this->field_toggle( 'pause_on_hover', __( 'Pausar con el cursor encima', 'mp-slider' ), $s['pause_on_hover'], __( 'Apágalo para que el banner siga pasando aunque el cursor esté encima.', 'mp-slider' ) );
							$this->field_toggle( 'loop', __( 'Repetir en bucle', 'mp-slider' ), $s['loop'] );
							?>
						</table>
					</div>

					<div class="mp-card" data-mp-panel="navegacion">
						<h2><?php esc_html_e( 'Navegación', 'mp-slider' ); ?></h2>
						<table class="form-table" role="presentation">
							<?php
							$this->field_toggle( 'arrows', __( 'Flechas', 'mp-slider' ), $s['arrows'] );
							$this->field_toggle( 'dots', __( 'Puntos de paginación', 'mp-slider' ), $s['dots'] );
							$this->field_toggle( 'progress', __( 'Barra de progreso', 'mp-slider' ), $s['progress'] );
							$this->field_toggle( 'keyboard', __( 'Control con teclado', 'mp-slider' ), $s['keyboard'] );
							$this->field_toggle( 'swipe', __( 'Deslizar con el dedo / ratón', 'mp-slider' ), $s['swipe'] );
							?>
						</table>
					</div>

					<div class="mp-card" data-mp-panel="apariencia">
						<h2><?php esc_html_e( 'Apariencia', 'mp-slider' ); ?></h2>
						<table class="form-table" role="presentation">
							<?php
							$this->field_number( 'height', __( 'Altura por defecto', 'mp-slider' ), $s['height'], 100, 2000, 10, 'px' );
							$this->field_color( 'accent_color', __( 'Color de acento', 'mp-slider' ), $s['accent_color'], false, __( 'Flechas, puntos activos, barra de progreso y botones.', 'mp-slider' ) );
							$this->field_toggle( 'overlay', __( 'Capa oscura sobre la imagen', 'mp-slider' ), $s['overlay'], __( 'Apágala para mostrar las imágenes con sus colores originales.', 'mp-slider' ) );
							$this->field_color( 'overlay_color', __( 'Color de la capa', 'mp-slider' ), $s['overlay_color'], true, __( 'Acepta hex, rgb(), rgba() o transparent.', 'mp-slider' ) );
							$this->field_toggle( 'show_credits', __( 'Mostrar créditos bajo el slider', 'mp-slider' ), $s['show_credits'], __( 'Muestra la barra de créditos de Agroindustriales de la Guajira en el sitio público.', 'mp-slider' ) );
							?>
						</table>
					</div>

					<?php submit_button( __( 'Guardar cambios', 'mp-slider' ) ); ?>
				</form>

				<aside class="mp-admin__side">
					<div class="mp-card mp-card--sticky">
						<h2><?php esc_html_e( 'Vista previa', 'mp-slider' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Se actualiza al cambiar los valores (sin guardar).', 'mp-slider' ); ?></p>
						<div id="mp-preview-holder">
							<?php echo $this->preview_markup( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado internamente. ?>
						</div>
						<h3><?php esc_html_e( 'Cómo usarlo', 'mp-slider' ); ?></h3>
						<ol class="mp-steps">
							<li><?php esc_html_e( 'Abre una página con Elementor.', 'mp-slider' ); ?></li>
							<li><?php esc_html_e( 'Busca el widget «mp Slider» en la categoría «mp Plugins».', 'mp-slider' ); ?></li>
							<li><?php esc_html_e( 'Añade tus diapositivas y elige un efecto o deja «Usar configuración global».', 'mp-slider' ); ?></li>
						</ol>
					</div>
				</aside>
			</div>

			<div class="mp-admin__updates" data-mp-panel="actualizaciones">
				<?php MP_Slider_Updater::instance()->render_panel(); ?>
			</div>

			<?php echo MP_Slider_Credits::html( 'admin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado internamente. ?>
		</div>
		<?php
	}

	/**
	 * Slider de demostración para la vista previa.
	 *
	 * @param array $s Configuración.
	 * @return string
	 */
	private function preview_markup( $s ) {
		$slides = array(
			array( 'linear-gradient(135deg,#0f766e,#22c55e)', __( 'Sembramos vida', 'mp-slider' ) ),
			array( 'linear-gradient(135deg,#1e3a8a,#38bdf8)', __( 'Efectos múltiples', 'mp-slider' ) ),
			array( 'linear-gradient(135deg,#9f1239,#f97316)', __( 'Hecho para Elementor', 'mp-slider' ) ),
		);

		$config           = MP_Slider_Elementor::js_config( $s );
		$config['height'] = 220;

		$html  = '<div class="mp-slider' . ( empty( $s['overlay'] ) ? ' mp-no-overlay' : '' ) . '" id="mp-preview" data-mp-slider="' . esc_attr( wp_json_encode( $config ) ) . '" style="--mp-height:220px;--mp-accent:' . esc_attr( $s['accent_color'] ) . ';--mp-overlay:' . esc_attr( $s['overlay_color'] ) . ';">';
		$html .= '<div class="mp-slider__track">';
		foreach ( $slides as $i => $slide ) {
			$html .= '<div class="mp-slide' . ( 0 === $i ? ' is-active' : '' ) . '">';
			$html .= '<div class="mp-slide__bg" style="background-image:' . esc_attr( $slide[0] ) . ';"></div><div class="mp-slide__overlay"></div>';
			$html .= '<div class="mp-slide__content mp-align-center mp-valign-middle"><div class="mp-slide__inner">';
			$html .= '<h3 class="mp-slide__title">' . esc_html( $slide[1] ) . '</h3>';
			$html .= '<div class="mp-slide__desc">' . esc_html( sprintf( /* translators: %d: número */ __( 'Diapositiva %d', 'mp-slider' ), $i + 1 ) ) . '</div>';
			$html .= '</div></div></div>';
		}
		$html .= '</div></div>';

		return $html;
	}
}
