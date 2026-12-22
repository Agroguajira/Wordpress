<?php
/**
 * Actualizaciones automáticas de mp Slider desde GitHub.
 *
 * WordPress muestra «Hay una nueva versión disponible» en Plugins y en el
 * panel de mp Slider, y la instala con un clic, igual que un plugin de
 * wordpress.org.
 *
 * Fuente: el archivo mp-slider/mp-slider.php de la rama configurada indica la
 * versión publicada y el paquete se descarga de dist/mp-slider-{versión}.zip.
 *
 * © mp Slider · Desarrollado por Agroindustriales de la Guajira · Todos los derechos reservados.
 *
 * @package mp-slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MP_Slider_Updater {

	const OPTION      = 'mp_slider_updater';
	const CACHE       = 'mp_slider_update_info';
	const CACHE_TTL   = 6 * HOUR_IN_SECONDS;
	const RECHECK     = 15 * MINUTE_IN_SECONDS; // Revisión automática al abrir pantallas del admin.
	const SLUG        = 'mp-slider';
	const DEFAULT_REPO = 'Agroguajira/wordpress';

	/** @var MP_Slider_Updater|null */
	private static $instance = null;

	/** @var string */
	private $basename;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->basename = plugin_basename( MP_SLIDER_FILE );

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_pre_download', array( $this, 'download_package' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'fix_folder' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( $this, 'after_update' ), 10, 2 );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_post_mp_slider_check_update', array( $this, 'handle_check' ) );

		// Detectar versiones nuevas sin pulsar «Buscar actualizaciones ahora».
		foreach ( array( 'load-plugins.php', 'load-update-core.php', 'load-index.php' ) as $screen_hook ) {
			add_action( $screen_hook, array( $this, 'maybe_refresh' ) );
		}
		// En el panel (Plugins AG › mp Slider) y en el Inicio del menú común, antes de dibujar el menú y su globo.
		add_action( 'admin_menu', array( $this, 'maybe_refresh_panel' ), 1 );
		add_action( 'admin_notices', array( $this, 'dashboard_notice' ) );

		// Actualización automática opcional (usa el sistema de WordPress).
		add_filter( 'auto_update_plugin', array( $this, 'auto_update' ), 10, 2 );
	}

	/* ------------------------------------------------------------------
	 * Configuración
	 * ------------------------------------------------------------------ */

	public static function defaults() {
		return array(
			'enabled' => 1,
			'repo'    => self::DEFAULT_REPO,
			'branch'  => 'main',
			'token'   => '',
		);
	}

	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	public function register() {
		register_setting(
			'mp_slider_updater_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	public function sanitize( $input ) {
		$old   = self::get();
		$input = is_array( $input ) ? $input : array();
		$out   = array();

		$out['enabled'] = empty( $input['enabled'] ) ? 0 : 1;

		$repo        = isset( $input['repo'] ) ? trim( sanitize_text_field( $input['repo'] ) ) : '';
		$out['repo'] = preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) ? $repo : self::DEFAULT_REPO;

		$branch        = isset( $input['branch'] ) ? trim( sanitize_text_field( $input['branch'] ) ) : '';
		$out['branch'] = preg_match( '#^[A-Za-z0-9_./-]+$#', $branch ) ? $branch : 'main';

		$token = isset( $input['token'] ) ? trim( sanitize_text_field( $input['token'] ) ) : '';
		if ( ! empty( $input['token_delete'] ) ) {
			$out['token'] = '';
		} elseif ( '' === $token ) {
			$out['token'] = $old['token']; // Campo vacío: se conserva el token guardado.
		} else {
			$out['token'] = $token;
		}

		if ( isset( $input['auto'] ) && current_user_can( 'update_plugins' ) ) {
			$this->set_auto( ! empty( $input['auto'] ) );
		}

		delete_site_transient( self::CACHE );
		return $out;
	}

	/* ------------------------------------------------------------------
	 * GitHub
	 * ------------------------------------------------------------------ */

	private function api_url( $path ) {
		$c = self::get();
		return sprintf(
			'https://api.github.com/repos/%s/contents/%s?ref=%s',
			$c['repo'],
			ltrim( $path, '/' ),
			rawurlencode( $c['branch'] )
		);
	}

	private function headers() {
		$c       = self::get();
		$headers = array(
			'Accept'     => 'application/vnd.github.raw',
			'User-Agent' => 'mp-slider-updater',
		);
		if ( ! empty( $c['token'] ) ) {
			$headers['Authorization'] = 'Bearer ' . $c['token'];
		}
		return $headers;
	}

	private function fetch( $path ) {
		$response = wp_remote_get(
			$this->api_url( $path ),
			array(
				'timeout' => 15,
				'headers' => $this->headers(),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			/* translators: %d: código HTTP */
			return new WP_Error( 'mp_slider_http', sprintf( __( 'GitHub respondió con el código %d.', 'mp-slider' ), $code ) );
		}
		return wp_remote_retrieve_body( $response );
	}

	/**
	 * Información de la última versión publicada (con caché).
	 *
	 * @param bool $force Ignorar la caché.
	 * @return array|WP_Error
	 */
	public function remote_info( $force = false ) {
		$c = self::get();
		if ( empty( $c['enabled'] ) ) {
			return new WP_Error( 'mp_slider_disabled', __( 'Las actualizaciones automáticas están desactivadas.', 'mp-slider' ) );
		}

		if ( ! $force ) {
			$cached = get_site_transient( self::CACHE );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$main = $this->fetch( 'mp-slider/mp-slider.php' );
		if ( is_wp_error( $main ) ) {
			$info = array(
				'error'   => $main->get_error_message(),
				'checked' => time(),
			);
			set_site_transient( self::CACHE, $info, HOUR_IN_SECONDS );
			return $main;
		}

		$version = '';
		if ( preg_match( '/^[\s\*]*Version:\s*([0-9][0-9A-Za-z.\-]*)/mi', $main, $m ) ) {
			$version = $m[1];
		}
		$requires_wp  = preg_match( '/^[\s\*]*Requires at least:\s*(\S+)/mi', $main, $m ) ? $m[1] : '';
		$requires_php = preg_match( '/^[\s\*]*Requires PHP:\s*(\S+)/mi', $main, $m ) ? $m[1] : '';

		$changelog = '';
		$readme    = $this->fetch( 'mp-slider/readme.txt' );
		if ( ! is_wp_error( $readme ) && preg_match( '/==\s*Changelog\s*==(.*?)(\n==\s|\z)/si', $readme, $m ) ) {
			$changelog = trim( $m[1] );
		}

		$info = array(
			'version'      => $version,
			'package'      => $version ? $this->api_url( 'dist/mp-slider-' . $version . '.zip' ) : '',
			'requires'     => $requires_wp,
			'requires_php' => $requires_php,
			'changelog'    => $changelog,
			'checked'      => time(),
		);
		set_site_transient( self::CACHE, $info, self::CACHE_TTL );
		return $info;
	}

	/**
	 * ¿Hay una versión publicada más nueva que la instalada?
	 * Usa la información ya guardada (no consulta GitHub).
	 */
	public function has_update() {
		$info = get_site_transient( self::CACHE );
		if ( is_array( $info ) && ! empty( $info['version'] ) ) {
			return version_compare( $info['version'], MP_SLIDER_VERSION, '>' );
		}
		$updates = get_site_transient( 'update_plugins' );
		return is_object( $updates ) && isset( $updates->response[ $this->basename ] );
	}

	/* ------------------------------------------------------------------
	 * Detección automática
	 * ------------------------------------------------------------------ */

	/**
	 * Al abrir el escritorio, Plugins, Actualizaciones o el panel de mp Slider,
	 * vuelve a consultar GitHub si la última consulta tiene más de 15 minutos y
	 * refresca el aviso de actualización de WordPress.
	 */
	public function maybe_refresh_panel() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $page, array( MP_Slider_Admin::PAGE, AGROGUAJIRA_MENU ), true ) ) {
			$this->maybe_refresh();
		}
	}

	public function maybe_refresh() {
		if ( ! current_user_can( 'update_plugins' ) || empty( self::get()['enabled'] ) ) {
			return;
		}
		$cached = get_site_transient( self::CACHE );
		if ( is_array( $cached ) && ! empty( $cached['checked'] ) && ( time() - (int) $cached['checked'] ) < self::RECHECK ) {
			return;
		}

		$info = $this->remote_info( true );
		if ( is_wp_error( $info ) ) {
			return;
		}

		$updates = get_site_transient( 'update_plugins' );
		if ( ! is_object( $updates ) ) {
			$updates = new stdClass();
		}
		// set_site_transient pasa por inject_update(), que añade o quita el aviso.
		set_site_transient( 'update_plugins', $updates );
	}

	/**
	 * Aviso en el escritorio cuando hay una versión nueva.
	 */
	public function dashboard_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'dashboard' !== $screen->id || ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		$info = get_site_transient( self::CACHE );
		if ( ! is_array( $info ) || empty( $info['version'] ) || ! version_compare( $info['version'], MP_SLIDER_VERSION, '>' ) ) {
			return;
		}
		$url = admin_url( 'admin.php?page=' . MP_Slider_Admin::PAGE . '#actualizaciones' );
		printf(
			'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			/* translators: %s: versión */
			esc_html( sprintf( __( 'Hay una nueva versión de mp Slider (%s).', 'mp-slider' ), $info['version'] ) ),
			esc_url( $url ),
			esc_html__( 'Actualizar ahora', 'mp-slider' )
		);
	}

	/* ------------------------------------------------------------------
	 * Actualización automática
	 * ------------------------------------------------------------------ */

	/**
	 * ¿Está activada la actualización automática de WordPress para mp Slider?
	 */
	public function auto_enabled() {
		$list = (array) get_site_option( 'auto_update_plugins', array() );
		return in_array( $this->basename, $list, true );
	}

	/**
	 * Sincroniza el interruptor del panel con la lista de WordPress, así
	 * coincide con el enlace «Activar actualizaciones automáticas» de Plugins.
	 *
	 * @param bool $on Activar o desactivar.
	 */
	private function set_auto( $on ) {
		$list = (array) get_site_option( 'auto_update_plugins', array() );
		$list = array_values( array_diff( $list, array( $this->basename ) ) );
		if ( $on ) {
			$list[] = $this->basename;
		}
		update_site_option( 'auto_update_plugins', $list );
	}

	public function auto_update( $update, $item ) {
		if ( is_object( $item ) && isset( $item->plugin ) && $item->plugin === $this->basename ) {
			return $this->auto_enabled() ? true : $update;
		}
		return $update;
	}

	/* ------------------------------------------------------------------
	 * Integración con el actualizador de WordPress
	 * ------------------------------------------------------------------ */

	public function inject_update( $transient ) {
		if ( ! is_object( $transient ) ) {
			$transient = new stdClass();
		}

		$info = $this->remote_info();
		if ( is_wp_error( $info ) || empty( $info['version'] ) ) {
			return $transient;
		}

		$item = (object) array(
			'id'            => 'github.com/' . self::get()['repo'] . '/mp-slider',
			'slug'          => self::SLUG,
			'plugin'        => $this->basename,
			'new_version'   => $info['version'],
			'url'           => 'https://github.com/' . self::get()['repo'],
			'package'       => $info['package'],
			'requires'      => $info['requires'],
			'requires_php'  => $info['requires_php'],
			'icons'         => array(
				'1x'  => MP_SLIDER_URL . 'assets/images/mp-slider-logo-128.png',
				'2x'  => MP_SLIDER_URL . 'assets/images/mp-slider-logo-256.png',
			),
			'tested'        => '',
		);

		if ( version_compare( $info['version'], MP_SLIDER_VERSION, '>' ) ) {
			$transient->response[ $this->basename ] = $item;
			if ( isset( $transient->no_update[ $this->basename ] ) ) {
				unset( $transient->no_update[ $this->basename ] );
			}
		} else {
			$transient->no_update[ $this->basename ] = $item;
		}
		return $transient;
	}

	public function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || self::SLUG !== $args->slug ) {
			return $result;
		}
		$info = $this->remote_info();
		if ( is_wp_error( $info ) ) {
			return $result;
		}

		$changelog = esc_html( $info['changelog'] );
		$changelog = preg_replace( '/^=\s*(.+?)\s*=$/m', '<h4>$1</h4>', $changelog );
		$changelog = preg_replace( '/^\*\s*(.+)$/m', '<li>$1</li>', $changelog );
		$changelog = nl2br( $changelog );

		return (object) array(
			'name'          => 'mp Slider',
			'slug'          => self::SLUG,
			'version'       => $info['version'],
			'author'        => '<a href="https://github.com/' . esc_attr( self::get()['repo'] ) . '">' . esc_html( MP_Slider_Credits::DEVELOPER ) . '</a>',
			'homepage'      => 'https://github.com/' . self::get()['repo'],
			'requires'      => $info['requires'],
			'requires_php'  => $info['requires_php'],
			'download_link' => $info['package'],
			'last_updated'  => gmdate( 'Y-m-d H:i:s', (int) $info['checked'] ),
			'sections'      => array(
				'description' => esc_html__( 'Slider para Elementor con múltiples efectos de transición y panel de configuración.', 'mp-slider' ) . '<p>' . esc_html( MP_Slider_Credits::text() ) . '</p>',
				'changelog'   => $changelog,
			),
			'banners'       => array(),
		);
	}

	/**
	 * Descarga el paquete con las cabeceras de GitHub (necesarias para el
	 * formato «raw» y para repositorios privados con token).
	 */
	public function download_package( $reply, $package, $upgrader ) {
		$prefix = 'https://api.github.com/repos/' . self::get()['repo'] . '/contents/dist/mp-slider-';
		if ( false !== $reply || ! is_string( $package ) || 0 !== strpos( $package, $prefix ) ) {
			return $reply;
		}

		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		// 1) El paquete anunciado, por la API y por raw.githubusercontent.com.
		$result = $this->try_download( $this->mirrors( $package ) );
		if ( is_string( $result ) ) {
			return $result;
		}

		// 2) Si no estaba (por ejemplo, el aviso era antiguo), vuelve a consultar
		//    GitHub y descarga la última versión publicada.
		$info = $this->remote_info( true );
		if ( ! is_wp_error( $info ) && ! empty( $info['package'] ) && $info['package'] !== $package ) {
			$retry = $this->try_download( $this->mirrors( $info['package'] ) );
			if ( is_string( $retry ) ) {
				return $retry;
			}
		}

		$code = $result->get_error_message();
		return new WP_Error(
			'mp_slider_download',
			sprintf(
				/* translators: %s: código o mensaje de error */
				__( 'No se pudo descargar la actualización (%s). Vuelve a intentarlo en unos minutos o instala el .zip desde la carpeta dist/ del repositorio.', 'mp-slider' ),
				$code
			)
		);
	}

	/**
	 * Direcciones alternativas del mismo archivo.
	 *
	 * @param string $package URL de la API de contenidos.
	 * @return array
	 */
	private function mirrors( $package ) {
		$urls = array( $package );
		$c    = self::get();
		if ( preg_match( '#/contents/([^?]+)#', $package, $m ) ) {
			$urls[] = 'https://raw.githubusercontent.com/' . $c['repo'] . '/' . rawurlencode( $c['branch'] ) . '/' . $m[1];
		}
		return $urls;
	}

	/**
	 * Intenta descargar desde cada dirección hasta que una funcione.
	 *
	 * @param array $urls Direcciones.
	 * @return string|WP_Error Ruta del archivo o error.
	 */
	private function try_download( $urls ) {
		$last = 0;
		foreach ( $urls as $url ) {
			$tmp = wp_tempnam( 'mp-slider.zip' );
			if ( ! $tmp ) {
				return new WP_Error( 'mp_slider_tmp', __( 'No se pudo crear un archivo temporal.', 'mp-slider' ) );
			}
			$headers = $this->headers();
			if ( false !== strpos( $url, 'raw.githubusercontent.com' ) ) {
				unset( $headers['Accept'] );
			}
			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'  => 120,
					'stream'   => true,
					'filename' => $tmp,
					'headers'  => $headers,
				)
			);
			if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) && filesize( $tmp ) > 0 ) {
				return $tmp;
			}
			$last = is_wp_error( $response ) ? $response : (int) wp_remote_retrieve_response_code( $response );
			wp_delete_file( $tmp );
		}
		return is_wp_error( $last ) ? $last : new WP_Error( 'mp_slider_http', sprintf( /* translators: %d: código HTTP */ __( 'código %d', 'mp-slider' ), $last ) );
	}

	/**
	 * Mantiene el nombre de la carpeta instalada aunque el .zip traiga otro.
	 */
	public function fix_folder( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( empty( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== $this->basename || ! $wp_filesystem ) {
			return $source;
		}

		$wanted = trailingslashit( $remote_source ) . dirname( $this->basename ) . '/';
		if ( trailingslashit( $source ) === $wanted ) {
			return $source;
		}
		if ( $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $wanted ), true ) ) {
			return $wanted;
		}
		return $source;
	}

	public function after_update( $upgrader, $options ) {
		if ( isset( $options['type'] ) && 'plugin' === $options['type'] ) {
			delete_site_transient( self::CACHE );
		}
	}

	/**
	 * Botón «Buscar actualizaciones ahora».
	 */
	public function handle_check() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'No tienes permiso para actualizar plugins.', 'mp-slider' ) );
		}
		check_admin_referer( 'mp_slider_check_update' );

		$this->remote_info( true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();

		wp_safe_redirect( admin_url( 'admin.php?page=' . MP_Slider_Admin::PAGE . '&mp-checked=1#actualizaciones' ) );
		exit;
	}

	/**
	 * Sección del panel.
	 */
	public function render_panel() {
		$c    = self::get();
		$info = get_site_transient( self::CACHE );
		$has  = is_array( $info ) && ! empty( $info['version'] ) && version_compare( $info['version'], MP_SLIDER_VERSION, '>' );
		?>
		<div class="mp-card" id="mp-updates">
			<h2><?php esc_html_e( 'Actualizaciones', 'mp-slider' ); ?></h2>

			<div class="mp-update-status <?php echo $has ? 'is-available' : ''; ?>">
				<p>
					<?php
					/* translators: %s: versión */
					echo esc_html( sprintf( __( 'Versión instalada: %s', 'mp-slider' ), MP_SLIDER_VERSION ) );
					if ( is_array( $info ) && ! empty( $info['version'] ) ) {
						echo ' · ';
						/* translators: %s: versión */
						echo esc_html( sprintf( __( 'Última publicada: %s', 'mp-slider' ), $info['version'] ) );
					}
					if ( is_array( $info ) && ! empty( $info['error'] ) ) {
						echo '<br><strong>' . esc_html__( 'Error al consultar GitHub:', 'mp-slider' ) . '</strong> ' . esc_html( $info['error'] );
					}
					if ( is_array( $info ) && ! empty( $info['checked'] ) ) {
						echo '<br><span class="description">';
						/* translators: %s: tiempo transcurrido */
						echo esc_html( sprintf( __( 'Última comprobación: hace %s.', 'mp-slider' ), human_time_diff( (int) $info['checked'] ) ) );
						echo '</span>';
					}
					?>
				</p>
				<p>
					<?php if ( $has && current_user_can( 'update_plugins' ) ) : ?>
						<?php
						$url = wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $this->basename ) ), 'upgrade-plugin_' . $this->basename );
						?>
						<a class="button button-primary" id="mp-update-now" href="<?php echo esc_url( $url ); ?>"
							data-plugin="<?php echo esc_attr( $this->basename ); ?>"
							data-slug="<?php echo esc_attr( self::SLUG ); ?>"
							data-nonce="<?php echo esc_attr( wp_create_nonce( 'updates' ) ); ?>"
							data-done="<?php echo esc_url( admin_url( 'admin.php?page=' . MP_Slider_Admin::PAGE . '&mp-updated=' . rawurlencode( $info['version'] ) . '#actualizaciones' ) ); ?>">
							<?php
							/* translators: %s: versión */
							echo esc_html( sprintf( __( 'Actualizar a la versión %s', 'mp-slider' ), $info['version'] ) );
							?>
						</a>
					<?php endif; ?>
					<a class="button" id="mp-check-now" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mp_slider_check_update' ), 'mp_slider_check_update' ) ); ?>"><?php esc_html_e( 'Buscar actualizaciones ahora', 'mp-slider' ); ?></a>
				</p>
				<div id="mp-update-progress" class="mp-update-progress" hidden>
					<span class="spinner is-active"></span>
					<span class="mp-update-progress__text"><?php esc_html_e( 'Actualizando mp Slider… no cierres esta página.', 'mp-slider' ); ?></span>
					<div class="mp-update-progress__bar"><span></span></div>
				</div>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'mp_slider_updater_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Buscar actualizaciones', 'mp-slider' ); ?></th>
						<td>
							<label class="mp-switch"><input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[enabled]" value="0" /><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enabled]" value="1" <?php checked( $c['enabled'], 1 ); ?> /><span class="mp-switch__slider"></span></label>
							<p class="description"><?php esc_html_e( 'Se revisa solo al abrir el escritorio, Plugins, Actualizaciones o este panel (como máximo cada 15 minutos).', 'mp-slider' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Actualizar automáticamente', 'mp-slider' ); ?></th>
						<td>
							<label class="mp-switch"><input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[auto]" value="0" /><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[auto]" value="1" <?php checked( $this->auto_enabled() ); ?> /><span class="mp-switch__slider"></span></label>
							<p class="description"><?php esc_html_e( 'WordPress instalará las versiones nuevas por sí solo, en segundo plano, unas horas después de publicarse.', 'mp-slider' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mp-upd-repo"><?php esc_html_e( 'Repositorio de GitHub', 'mp-slider' ); ?></label></th>
						<td><input type="text" class="regular-text" id="mp-upd-repo" name="<?php echo esc_attr( self::OPTION ); ?>[repo]" value="<?php echo esc_attr( $c['repo'] ); ?>" placeholder="usuario/repositorio" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="mp-upd-branch"><?php esc_html_e( 'Rama', 'mp-slider' ); ?></label></th>
						<td><input type="text" class="small-text" id="mp-upd-branch" name="<?php echo esc_attr( self::OPTION ); ?>[branch]" value="<?php echo esc_attr( $c['branch'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="mp-upd-token"><?php esc_html_e( 'Token de GitHub (opcional)', 'mp-slider' ); ?></label></th>
						<td>
							<input type="password" class="regular-text" id="mp-upd-token" name="<?php echo esc_attr( self::OPTION ); ?>[token]" value="" autocomplete="new-password" placeholder="<?php echo $c['token'] ? esc_attr__( '•••••••• (guardado; déjalo vacío para conservarlo)', 'mp-slider' ) : 'github_pat_…'; ?>" />
							<?php if ( $c['token'] ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[token_delete]" value="1" /> <?php esc_html_e( 'Borrar token', 'mp-slider' ); ?></label>
							<?php endif; ?>
							<p class="description"><?php esc_html_e( 'Solo hace falta si el repositorio es privado. Usa un token de acceso con permiso de solo lectura de «Contents» para ese repositorio.', 'mp-slider' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Guardar ajustes de actualización', 'mp-slider' ), 'secondary' ); ?>
			</form>
		</div>
		<?php
	}
}
