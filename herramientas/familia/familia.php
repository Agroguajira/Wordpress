<?php
/**
 * Familia de plugins de Agroindustriales de la Guajira.
 *
 * Lo mismo en todos los plugins de la familia (como mp Slider):
 *  - Créditos con el logo de la familia y «© Plugin año · Desarrollado por …» con la versión.
 *  - Actualizaciones desde GitHub (Agroguajira/wordpress, rama main): se detectan solas,
 *    botón «Buscar actualizaciones ahora», instalación dentro del panel con progreso,
 *    interruptor «Actualizar automáticamente» y globo con el número en el menú lateral.
 *  - Panel de configuración en pestañas (para los plugins que no tienen uno propio).
 *
 * Plantilla: herramientas/familia/familia.php. No la edites dentro de un plugin:
 * cámbiala en la plantilla y cópiala con herramientas/familia/aplicar.py.
 *
 * © Agroindustriales de la Guajira · Todos los derechos reservados.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/familia-menu.php'; // Menú común «Agroguajira».

if ( ! class_exists( 'AGF_PFX_Familia' ) ) :

final class AGF_PFX_Familia {

	const DESARROLLADOR = 'Agroindustriales de la Guajira';
	const REPO          = 'Agroguajira/wordpress';
	const CACHE_TTL     = 6 * HOUR_IN_SECONDS;
	const REVISION      = 15 * MINUTE_IN_SECONDS; // Revisión automática al abrir pantallas del escritorio.

	/** @var AGF_PFX_Familia|null */
	private static $yo = null;

	/** @var array Configuración del plugin. */
	private $c = array();

	/** @var string plugin/archivo.php */
	private $basename = '';

	/** @var string Gancho de la página del panel. */
	private $gancho = '';

	/**
	 * Arranque. Claves de $c:
	 *  archivo   Ruta del archivo principal (__FILE__).
	 *  version   Versión instalada.
	 *  nombre    Nombre visible (mp Tabla de Precios).
	 *  zip       Prefijo del paquete en dist/ (dist/{zip}-{versión}.zip).
	 *  pagina    Slug de la página del panel (admin.php?page=…).
	 *  menu      Slug del elemento del menú lateral que lleva el globo (por defecto, pagina).
	 *  padre     Menú padre del panel. Por defecto AGROGUAJIRA_MENU (menú común de la familia).
 *            Vacío: el panel va como elemento propio del menú lateral.
	 *  panel     true: crea el panel en pestañas de la familia. false: el plugin tiene el suyo.
 *  enlaces   false: no añade «Configuración» y «Actualizaciones» en la lista de plugins (el plugin pone los suyos).
	 *  titulo_menu, icono, posicion, descripcion, inicio (callable), pestanas (array id => [icono, título, callable]).
	 *
	 * @param array $c Configuración.
	 * @return AGF_PFX_Familia
	 */
	public static function iniciar( array $c ) {
		if ( null === self::$yo ) {
			self::$yo = new self( $c );
		}
		return self::$yo;
	}

	/** @return AGF_PFX_Familia|null */
	public static function yo() {
		return self::$yo;
	}

	private function __construct( array $c ) {
		$this->c = wp_parse_args(
			$c,
			array(
				'menu'        => '',
				'padre'       => AGROGUAJIRA_MENU,
				'panel'       => true,
				'titulo_menu' => '',
				'icono'       => '', // Vacío: silueta AG de la familia (marca/ag-menu.svg).
				'posicion'    => 58,
				'descripcion' => '',
				'inicio'      => null,
				'pestanas'    => array(),
				'capacidad'   => 'manage_options',
				'enlaces'     => true,
			)
		);
		if ( '' === $this->c['menu'] ) {
			$this->c['menu'] = $this->c['padre'] ? $this->c['padre'] : $this->c['pagina'];
		}
		if ( '' === $this->c['titulo_menu'] ) {
			$this->c['titulo_menu'] = $this->c['nombre'];
		}
		$this->basename = plugin_basename( $this->c['archivo'] );
		if ( '' === $this->c['icono'] ) {
			$svg                = dirname( $this->c['archivo'] ) . '/assets/familia/ag-menu.svg';
			$this->c['icono']   = is_readable( $svg ) ? 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( $svg ) ) : 'dashicons-admin-plugins'; // phpcs:ignore
		}

		// Actualizador de WordPress.
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inyectar' ) );
		add_filter( 'plugins_api', array( $this, 'info_plugin' ), 20, 3 );
		add_filter( 'upgrader_pre_download', array( $this, 'descargar' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'corregir_carpeta' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( $this, 'despues' ), 10, 2 );
		add_filter( 'auto_update_plugin', array( $this, 'auto' ), 10, 2 );

		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_init', array( $this, 'registrar_ajustes' ) );
		add_action( 'admin_post_' . $this->id( 'buscar' ), array( $this, 'buscar_ahora' ) );
		add_action( 'admin_notices', array( $this, 'aviso_escritorio' ) );

		// Detectar versiones nuevas sin pulsar «Buscar actualizaciones ahora»,
		// antes de dibujar el menú para que el globo salga en la misma carga.
		add_action( 'admin_menu', array( $this, 'quizas_revisar' ), 1 );
		add_action( 'admin_menu', array( $this, 'anotar' ) );
		if ( $this->c['panel'] ) {
			add_action( 'admin_menu', array( $this, 'menu' ) );
		}
		add_action( 'admin_menu', array( $this, 'globo' ), 999 );

		add_action( 'admin_enqueue_scripts', array( $this, 'recursos' ) );
		if ( $this->c['enlaces'] ) {
			add_filter( 'plugin_action_links_' . $this->basename, array( $this, 'enlaces' ) );
		}
		add_filter( 'plugin_row_meta', array( $this, 'meta_fila' ), 10, 2 );
		add_filter( 'admin_footer_text', array( $this, 'pie_izq' ), 20 );
		add_filter( 'update_footer', array( $this, 'pie_der' ), 20 );
	}

	/* ------------------------------------------------------------------
	 * Utilidades
	 * ------------------------------------------------------------------ */

	private function id( $s ) {
		return 'agf_pfx_' . $s;
	}

	private function opcion() {
		return $this->id( 'familia' );
	}

	private function clave_cache() {
		return $this->id( 'familia_info' );
	}

	/** Logo propio del plugin (assets/familia/logo-plugin-*.png) o, si no tiene, el de la familia. */
	public function url_logo( $tam = 256 ) {
		$f = 'logo-plugin-' . (int) $tam . '.png';
		return is_readable( dirname( $this->c['archivo'] ) . '/assets/familia/' . $f ) ? $this->url( $f ) : $this->url( 'logo-familia-256.png' );
	}

	/** Dirección de un archivo de assets/familia/, con su fecha para que el navegador no muestre una copia vieja. */
	public function url( $archivo ) {
		$ruta = dirname( $this->c['archivo'] ) . '/assets/familia/' . $archivo;
		$url  = plugins_url( 'assets/familia/' . $archivo, $this->c['archivo'] );
		return is_readable( $ruta ) ? add_query_arg( 'v', $this->c['version'] . '-' . filemtime( $ruta ), $url ) : $url;
	}

	/** Dirección del panel (con la pestaña opcional). */
	public function url_panel( $pestana = '', $args = array() ) {
		$padre = ( $this->c['padre'] && false !== strpos( $this->c['padre'], '.php' ) ) ? $this->c['padre'] : 'admin.php';
		$base  = admin_url( add_query_arg( 'page', $this->c['pagina'], $padre ) );
		if ( $args ) {
			$base = add_query_arg( $args, $base );
		}
		return $base . ( $pestana ? '#' . $pestana : '' );
	}

	private function es_mi_pagina() {
		return isset( $_GET['page'] ) && $this->c['pagina'] === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification
	}

	/* ------------------------------------------------------------------
	 * Créditos
	 * ------------------------------------------------------------------ */

	public function creditos_texto() {
		return sprintf( '© %1$s %2$s · Desarrollado por %3$s · Todos los derechos reservados', $this->c['nombre'], gmdate( 'Y' ), self::DESARROLLADOR );
	}

	public function version_texto() {
		return 'Versión ' . $this->c['version'];
	}

	/** Barra de créditos con el logo de la familia. */
	public function creditos_html() {
		return sprintf(
			'<div class="agf-creditos"><img src="%1$s" alt="%2$s" width="40" height="40" /><div><span class="agf-creditos__linea">%3$s</span><span class="agf-creditos__version">%4$s</span></div></div>',
			esc_url( $this->url( 'logo-familia-80.png' ) ),
			esc_attr( self::DESARROLLADOR ),
			esc_html( $this->creditos_texto() ),
			esc_html( $this->version_texto() )
		);
	}

	public function meta_fila( $links, $file ) {
		if ( $file === $this->basename ) {
			$links[] = esc_html( $this->creditos_texto() );
		}
		return $links;
	}

	public function enlaces( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( $this->url_panel() ) . '">Configuración</a>',
			'<a href="' . esc_url( $this->url_panel( 'actualizaciones' ) ) . '">Actualizaciones</a>'
		);
		return $links;
	}

	public function pie_izq( $text ) {
		return $this->es_mi_pagina() ? esc_html( $this->creditos_texto() ) : $text;
	}

	public function pie_der( $text ) {
		return $this->es_mi_pagina() ? esc_html( $this->version_texto() ) : $text;
	}

	/* ------------------------------------------------------------------
	 * Menú y panel
	 * ------------------------------------------------------------------ */

	/** Se anota en la página «Inicio» del menú común. */
	public function anotar() {
		if ( AGROGUAJIRA_MENU === $this->c['padre'] ) {
			agroguajira_menu_anotar(
				array(
					'id'          => $this->c['pagina'],
					'nombre'      => $this->c['nombre'],
					'version'     => $this->c['version'],
					'url'         => $this->url_panel(),
					'logo'        => $this->url_logo( 128 ),
					'descripcion' => $this->c['descripcion'],
					'nueva'       => current_user_can( 'update_plugins' ) && $this->hay_nueva(),
				)
			);
		}
	}

	public function menu() {
		if ( $this->c['padre'] ) {
			$this->gancho = add_submenu_page( $this->c['padre'], $this->c['nombre'], $this->c['titulo_menu'], $this->c['capacidad'], $this->c['pagina'], array( $this, 'pagina' ) );
		} else {
			$this->gancho = add_menu_page( $this->c['nombre'], $this->c['titulo_menu'], $this->c['capacidad'], $this->c['pagina'], array( $this, 'pagina' ), $this->c['icono'], $this->c['posicion'] );
		}
	}

	/** Globo naranja de WordPress (como «Plugins 1») en el menú lateral. */
	public function globo() {
		global $menu, $submenu;
		if ( ! current_user_can( 'update_plugins' ) || ! $this->hay_nueva() ) {
			return;
		}
		$globo = ' <span class="update-plugins count-1"><span class="plugin-count">1</span></span>';
		foreach ( $this->c['padre'] ? array() : (array) $menu as $i => $item ) {
			if ( isset( $item[2] ) && $item[2] === $this->c['menu'] && false === strpos( $item[0], 'update-plugins' ) ) {
				$menu[ $i ][0] .= $globo; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
		$padre = $this->c['padre'] ? $this->c['padre'] : $this->c['pagina'];
		if ( isset( $submenu[ $padre ] ) && $this->c['padre'] ) {
			foreach ( $submenu[ $padre ] as $i => $item ) {
				if ( isset( $item[2] ) && $item[2] === $this->c['pagina'] && false === strpos( $item[0], 'update-plugins' ) ) {
					$submenu[ $padre ][ $i ][0] .= $globo; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				}
			}
		}
	}

	public function recursos( $hook ) {
		if ( ! $this->es_mi_pagina() ) {
			return;
		}
		wp_enqueue_style( $this->id( 'familia' ), $this->url( 'familia.css' ), array(), $this->c['version'] );
		wp_enqueue_script( $this->id( 'familia' ), $this->url( 'familia.js' ), array( 'jquery' ), $this->c['version'], true );
		wp_localize_script(
			$this->id( 'familia' ),
			'agfFamilia',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nombre'  => $this->c['nombre'],
				'clave'   => $this->id( 'pestana' ),
			)
		);
	}

	/** Panel en pestañas para los plugins que no tienen uno propio. */
	public function pagina() {
		if ( ! current_user_can( $this->c['capacidad'] ) ) {
			return;
		}
		$pestanas = array( 'inicio' => array( 'dashicons-admin-home', 'Inicio', $this->c['inicio'] ) );
		foreach ( (array) $this->c['pestanas'] as $k => $p ) {
			$pestanas[ $k ] = $p;
		}
		$pestanas['actualizaciones'] = array( 'dashicons-update', 'Actualizaciones', array( $this, 'tarjeta_actualizaciones' ) );
		?>
		<div class="wrap agf-panel">
			<hr class="wp-header-end">
			<header class="agf-cabecera">
				<img src="<?php echo esc_url( $this->url_logo( 256 ) ); ?>" alt="<?php echo esc_attr( $this->c['nombre'] ); ?>" width="64" height="64" />
				<div>
					<h1><?php echo esc_html( $this->c['nombre'] ); ?> <span class="agf-insignia"><?php echo esc_html( 'v' . $this->c['version'] ); ?></span></h1>
					<?php if ( $this->c['descripcion'] ) : ?><p><?php echo esc_html( $this->c['descripcion'] ); ?></p><?php endif; ?>
				</div>
			</header>

			<nav class="nav-tab-wrapper agf-pestanas" role="tablist">
				<?php
				foreach ( $pestanas as $k => $p ) {
					$extra = ( 'actualizaciones' === $k && current_user_can( 'update_plugins' ) && $this->hay_nueva() ) ? ' <span class="agf-globo">1</span>' : '';
					printf(
						'<a href="#%1$s" class="nav-tab" role="tab" data-agf-tab="%1$s"><span class="dashicons %2$s" aria-hidden="true"></span> %3$s%4$s</a>',
						esc_attr( $k ),
						esc_attr( $p[0] ),
						esc_html( $p[1] ),
						$extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					);
				}
				?>
			</nav>

			<?php foreach ( $pestanas as $k => $p ) : ?>
				<div class="agf-pestana" data-agf-panel="<?php echo esc_attr( $k ); ?>">
					<?php
					if ( is_callable( $p[2] ) ) {
						call_user_func( $p[2], $this );
					}
					?>
				</div>
			<?php endforeach; ?>

			<?php echo $this->creditos_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------
	 * Ajustes de actualización
	 * ------------------------------------------------------------------ */

	public static function predeterminados() {
		return array(
			'enabled' => 1,
			'repo'    => self::REPO,
			'branch'  => 'main',
			'token'   => '',
		);
	}

	public function ajustes() {
		$g = get_option( $this->opcion(), array() );
		return wp_parse_args( is_array( $g ) ? $g : array(), self::predeterminados() );
	}

	public function registrar_ajustes() {
		register_setting(
			$this->id( 'familia_grupo' ),
			$this->opcion(),
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'limpiar' ),
				'default'           => self::predeterminados(),
			)
		);
	}

	public function limpiar( $in ) {
		$viejo = $this->ajustes();
		$in    = is_array( $in ) ? $in : array();
		$out   = array();

		$out['enabled'] = empty( $in['enabled'] ) ? 0 : 1;

		$repo        = isset( $in['repo'] ) ? trim( sanitize_text_field( $in['repo'] ) ) : '';
		$out['repo'] = preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) ? $repo : self::REPO;

		$rama          = isset( $in['branch'] ) ? trim( sanitize_text_field( $in['branch'] ) ) : '';
		$out['branch'] = preg_match( '#^[A-Za-z0-9_./-]+$#', $rama ) ? $rama : 'main';

		$token = isset( $in['token'] ) ? trim( sanitize_text_field( $in['token'] ) ) : '';
		if ( ! empty( $in['token_delete'] ) ) {
			$out['token'] = '';
		} elseif ( '' === $token ) {
			$out['token'] = $viejo['token']; // Campo vacío: se conserva el token guardado.
		} else {
			$out['token'] = $token;
		}

		if ( isset( $in['auto'] ) && current_user_can( 'update_plugins' ) ) {
			$this->poner_auto( ! empty( $in['auto'] ) );
		}

		delete_site_transient( $this->clave_cache() );
		return $out;
	}

	/* ------------------------------------------------------------------
	 * GitHub
	 * ------------------------------------------------------------------ */

	private function ruta_repo() {
		return dirname( $this->basename ); // Carpeta del plugin = carpeta en el repositorio.
	}

	private function url_api( $ruta ) {
		$c = $this->ajustes();
		return sprintf( 'https://api.github.com/repos/%s/contents/%s?ref=%s', $c['repo'], ltrim( $ruta, '/' ), rawurlencode( $c['branch'] ) );
	}

	private function url_raw( $ruta ) {
		$c = $this->ajustes();
		return 'https://raw.githubusercontent.com/' . $c['repo'] . '/' . str_replace( '%2F', '/', rawurlencode( $c['branch'] ) ) . '/' . ltrim( $ruta, '/' );
	}

	private function cabeceras( $raw_api = true ) {
		$c = $this->ajustes();
		$h = array( 'User-Agent' => $this->id( 'actualizador' ) );
		if ( $raw_api ) {
			$h['Accept'] = 'application/vnd.github.raw';
		}
		if ( ! empty( $c['token'] ) ) {
			$h['Authorization'] = 'Bearer ' . $c['token'];
		}
		return $h;
	}

	/**
	 * Lee un archivo del repositorio.
	 *
	 * Con $fresco (botón «Buscar actualizaciones ahora» y revisión automática) usa
	 * primero la API de GitHub, que ve al instante lo recién publicado; si falla
	 * (por ejemplo, por el límite de consultas) usa raw.githubusercontent.com,
	 * con un parámetro para saltarse su caché de 5 minutos.
	 * Sin $fresco usa primero raw (sin límite de consultas) y luego la API.
	 *
	 * @param string $ruta   Ruta en el repositorio.
	 * @param bool   $fresco Buscar la versión recién publicada.
	 */
	private function leer( $ruta, $fresco = false ) {
		$c   = $this->ajustes();
		$api = $this->url_api( $ruta );
		$raw = $this->url_raw( $ruta );
		if ( $fresco ) {
			$raw = add_query_arg( 'agf', time(), $raw );
		}
		if ( ! empty( $c['token'] ) ) {
			$urls = array( $api ); // Repositorio privado: solo la API acepta el token.
		} else {
			$urls = $fresco ? array( $api, $raw ) : array( $raw, $api );
		}
		$error = null;
		foreach ( $urls as $u ) {
			$es_api = 0 === strpos( $u, 'https://api.github.com/' );
			$r      = wp_remote_get( $u, array( 'timeout' => 15, 'headers' => $this->cabeceras( $es_api ) ) );
			if ( is_wp_error( $r ) ) {
				$error = $r;
				continue;
			}
			$code = (int) wp_remote_retrieve_response_code( $r );
			if ( 200 === $code ) {
				return wp_remote_retrieve_body( $r );
			}
			$error = new WP_Error( 'agf_http', sprintf( 'GitHub respondió con el código %d.', $code ) );
		}
		return $error;
	}

	/**
	 * Última versión publicada (con caché).
	 *
	 * @param bool $forzar Ignorar la caché.
	 * @return array|WP_Error
	 */
	public function info_remota( $forzar = false ) {
		$c = $this->ajustes();
		if ( empty( $c['enabled'] ) ) {
			return new WP_Error( 'agf_off', 'La búsqueda de actualizaciones está desactivada.' );
		}
		$cache = get_site_transient( $this->clave_cache() );
		if ( ! $forzar && is_array( $cache ) ) {
			return $cache;
		}

		$principal = $this->leer( $this->ruta_repo() . '/' . basename( $this->c['archivo'] ), $forzar );
		if ( is_wp_error( $principal ) ) {
			$info = array( 'error' => $principal->get_error_message(), 'checked' => time() );
			if ( is_array( $cache ) && ! empty( $cache['version'] ) ) {
				$info = array_merge( $cache, $info ); // Conserva la última versión conocida.
			}
			set_site_transient( $this->clave_cache(), $info, HOUR_IN_SECONDS );
			return $principal;
		}

		$version = preg_match( '/^[\s\*]*Version:\s*([0-9][0-9A-Za-z.\-]*)/mi', $principal, $m ) ? $m[1] : '';
		$req_wp  = preg_match( '/^[\s\*]*Requires at least:\s*(\S+)/mi', $principal, $m ) ? $m[1] : '';
		$req_php = preg_match( '/^[\s\*]*Requires PHP:\s*(\S+)/mi', $principal, $m ) ? $m[1] : '';

		// Las novedades solo se vuelven a leer cuando cambia la versión publicada.
		$cambios = ( is_array( $cache ) && isset( $cache['version'], $cache['changelog'] ) && $cache['version'] === $version ) ? $cache['changelog'] : null;
		if ( null === $cambios ) {
			$cambios = '';
			$readme  = $this->leer( $this->ruta_repo() . '/readme.txt', $forzar );
			if ( ! is_wp_error( $readme ) && preg_match( '/==\s*(Changelog|Cambios)\s*==(.*?)(\n==\s|\z)/si', $readme, $m ) ) {
				$cambios = trim( $m[2] );
			}
		}

		$info = array(
			'version'      => $version,
			'package'      => $version ? $this->url_api( 'dist/' . $this->c['zip'] . '-' . $version . '.zip' ) : '',
			'requires'     => $req_wp,
			'requires_php' => $req_php,
			'changelog'    => $cambios,
			'checked'      => time(),
		);
		set_site_transient( $this->clave_cache(), $info, self::CACHE_TTL );
		return $info;
	}

	/** ¿Hay una versión publicada más nueva? (sin consultar GitHub). */
	public function hay_nueva() {
		$info = get_site_transient( $this->clave_cache() );
		if ( is_array( $info ) && ! empty( $info['version'] ) ) {
			return version_compare( $info['version'], $this->c['version'], '>' );
		}
		$up = get_site_transient( 'update_plugins' );
		return is_object( $up ) && isset( $up->response[ $this->basename ] );
	}

	/* ------------------------------------------------------------------
	 * Detección automática
	 * ------------------------------------------------------------------ */

	/**
	 * Al abrir el escritorio, Plugins, Actualizaciones o el panel del plugin, vuelve a
	 * consultar GitHub si la última consulta tiene más de 15 minutos y refresca el aviso.
	 */
	public function quizas_revisar() {
		global $pagenow;
		$inicio = isset( $_GET['page'] ) && AGROGUAJIRA_MENU === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! in_array( $pagenow, array( 'index.php', 'plugins.php', 'update-core.php' ), true ) && ! $this->es_mi_pagina() && ! $inicio ) {
			return;
		}
		if ( ! current_user_can( 'update_plugins' ) || empty( $this->ajustes()['enabled'] ) ) {
			return;
		}
		$cache = get_site_transient( $this->clave_cache() );
		if ( is_array( $cache ) && ! empty( $cache['checked'] ) && ( time() - (int) $cache['checked'] ) < self::REVISION ) {
			return;
		}
		if ( is_wp_error( $this->info_remota( true ) ) ) {
			return;
		}
		$up = get_site_transient( 'update_plugins' );
		if ( ! is_object( $up ) ) {
			$up = new stdClass();
		}
		set_site_transient( 'update_plugins', $up ); // Pasa por inyectar(), que pone o quita el aviso.
	}

	public function aviso_escritorio() {
		$pantalla = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $pantalla || 'dashboard' !== $pantalla->id || ! current_user_can( 'update_plugins' ) || ! $this->hay_nueva() ) {
			return;
		}
		$info = get_site_transient( $this->clave_cache() );
		printf(
			'<div class="notice notice-info"><p>%1$s <a href="%2$s">Actualizar ahora</a></p></div>',
			esc_html( sprintf( 'Hay una nueva versión de %1$s (%2$s).', $this->c['nombre'], is_array( $info ) && ! empty( $info['version'] ) ? $info['version'] : '' ) ),
			esc_url( $this->url_panel( 'actualizaciones' ) )
		);
	}

	/* ------------------------------------------------------------------
	 * Actualización automática (la de WordPress)
	 * ------------------------------------------------------------------ */

	public function auto_activa() {
		return in_array( $this->basename, (array) get_site_option( 'auto_update_plugins', array() ), true );
	}

	private function poner_auto( $si ) {
		$lista = array_values( array_diff( (array) get_site_option( 'auto_update_plugins', array() ), array( $this->basename ) ) );
		if ( $si ) {
			$lista[] = $this->basename;
		}
		update_site_option( 'auto_update_plugins', $lista );
	}

	public function auto( $update, $item ) {
		if ( is_object( $item ) && isset( $item->plugin ) && $item->plugin === $this->basename ) {
			return $this->auto_activa() ? true : $update;
		}
		return $update;
	}

	/* ------------------------------------------------------------------
	 * Integración con el actualizador de WordPress
	 * ------------------------------------------------------------------ */

	public function inyectar( $t ) {
		if ( ! is_object( $t ) ) {
			$t = new stdClass();
		}
		$info = $this->info_remota();
		if ( is_wp_error( $info ) || empty( $info['version'] ) ) {
			return $t;
		}
		$repo = $this->ajustes()['repo'];
		$item = (object) array(
			'id'           => 'github.com/' . $repo . '/' . $this->ruta_repo(),
			'slug'         => $this->ruta_repo(),
			'plugin'       => $this->basename,
			'new_version'  => $info['version'],
			'url'          => 'https://github.com/' . $repo,
			'package'      => $info['package'],
			'requires'     => $info['requires'],
			'requires_php' => $info['requires_php'],
			'icons'        => array( '1x' => $this->url_logo( 128 ), '2x' => $this->url_logo( 256 ) ),
			'tested'       => '',
		);
		if ( version_compare( $info['version'], $this->c['version'], '>' ) ) {
			$t->response[ $this->basename ] = $item;
			unset( $t->no_update[ $this->basename ] );
		} else {
			$t->no_update[ $this->basename ] = $item;
			unset( $t->response[ $this->basename ] );
		}
		return $t;
	}

	public function info_plugin( $res, $accion, $args ) {
		if ( 'plugin_information' !== $accion || empty( $args->slug ) || $this->ruta_repo() !== $args->slug ) {
			return $res;
		}
		$info = $this->info_remota();
		if ( is_wp_error( $info ) ) {
			return $res;
		}
		$cambios = esc_html( $info['changelog'] );
		$cambios = preg_replace( '/^=\s*(.+?)\s*=$/m', '<h4>$1</h4>', $cambios );
		$cambios = preg_replace( '/^\*\s*(.+)$/m', '<li>$1</li>', $cambios );
		$repo    = $this->ajustes()['repo'];
		return (object) array(
			'name'          => $this->c['nombre'],
			'slug'          => $this->ruta_repo(),
			'version'       => $info['version'],
			'author'        => '<a href="https://github.com/' . esc_attr( $repo ) . '">' . esc_html( self::DESARROLLADOR ) . '</a>',
			'homepage'      => 'https://github.com/' . $repo,
			'requires'      => $info['requires'],
			'requires_php'  => $info['requires_php'],
			'download_link' => $info['package'],
			'last_updated'  => gmdate( 'Y-m-d H:i:s', (int) $info['checked'] ),
			'sections'      => array(
				'description' => esc_html( $this->c['descripcion'] ) . '<p>' . esc_html( $this->creditos_texto() ) . '</p>',
				'changelog'   => nl2br( $cambios ),
			),
			'banners'       => array(),
		);
	}

	/**
	 * Descarga el paquete con las cabeceras de GitHub; si falla prueba
	 * raw.githubusercontent.com y, si el aviso era antiguo, la última versión publicada.
	 */
	public function descargar( $reply, $package, $upgrader ) {
		$prefijo = 'https://api.github.com/repos/' . $this->ajustes()['repo'] . '/contents/dist/' . $this->c['zip'] . '-';
		if ( false !== $reply || ! is_string( $package ) || 0 !== strpos( $package, $prefijo ) ) {
			return $reply;
		}
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$r = $this->intentar( $this->espejos( $package ) );
		if ( is_string( $r ) ) {
			return $r;
		}
		$info = $this->info_remota( true );
		if ( ! is_wp_error( $info ) && ! empty( $info['package'] ) && $info['package'] !== $package ) {
			$otra = $this->intentar( $this->espejos( $info['package'] ) );
			if ( is_string( $otra ) ) {
				return $otra;
			}
		}
		return new WP_Error(
			'agf_descarga',
			sprintf( 'No se pudo descargar la actualización (%s). Vuelve a intentarlo en unos minutos o instala el .zip desde la carpeta dist/ del repositorio.', $r->get_error_message() )
		);
	}

	private function espejos( $package ) {
		$urls = array( $package );
		if ( preg_match( '#/contents/([^?]+)#', $package, $m ) ) {
			$urls[] = $this->url_raw( $m[1] );
		}
		return $urls;
	}

	private function intentar( $urls ) {
		$ultimo = 0;
		foreach ( $urls as $u ) {
			$tmp = wp_tempnam( $this->c['zip'] . '.zip' );
			if ( ! $tmp ) {
				return new WP_Error( 'agf_tmp', 'No se pudo crear un archivo temporal.' );
			}
			$r = wp_safe_remote_get(
				$u,
				array(
					'timeout'  => 120,
					'stream'   => true,
					'filename' => $tmp,
					'headers'  => $this->cabeceras( false === strpos( $u, 'raw.githubusercontent.com' ) ),
				)
			);
			if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) && filesize( $tmp ) > 0 ) {
				return $tmp;
			}
			$ultimo = is_wp_error( $r ) ? $r : (int) wp_remote_retrieve_response_code( $r );
			wp_delete_file( $tmp );
		}
		return is_wp_error( $ultimo ) ? $ultimo : new WP_Error( 'agf_http', sprintf( 'código %d', $ultimo ) );
	}

	/** Mantiene el nombre de la carpeta instalada aunque el .zip traiga otro. */
	public function corregir_carpeta( $source, $remote_source, $upgrader, $extra = array() ) {
		global $wp_filesystem;
		if ( empty( $extra['plugin'] ) || $extra['plugin'] !== $this->basename || ! $wp_filesystem ) {
			return $source;
		}
		$quiero = trailingslashit( $remote_source ) . dirname( $this->basename ) . '/';
		if ( trailingslashit( $source ) === $quiero ) {
			return $source;
		}
		return $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $quiero ), true ) ? $quiero : $source;
	}

	public function despues( $upgrader, $opciones ) {
		if ( isset( $opciones['type'] ) && 'plugin' === $opciones['type'] ) {
			delete_site_transient( $this->clave_cache() );
		}
	}

	/** Botón «Buscar actualizaciones ahora». */
	public function buscar_ahora() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( 'No tienes permiso para actualizar plugins.' );
		}
		check_admin_referer( $this->id( 'buscar' ) );
		$this->info_remota( true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		wp_safe_redirect( $this->url_panel( 'actualizaciones', array( 'agf-buscado' => 1 ) ) );
		exit;
	}

	/* ------------------------------------------------------------------
	 * Tarjeta «Actualizaciones» (también la usan los plugins con panel propio)
	 * ------------------------------------------------------------------ */

	public function tarjeta_actualizaciones() {
		$c    = $this->ajustes();
		$info = get_site_transient( $this->clave_cache() );
		$hay  = $this->hay_nueva() && is_array( $info ) && ! empty( $info['version'] );
		$o    = $this->opcion();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		?>
		<div class="agf-tarjeta" id="agf-actualizaciones">
			<h2>Actualizaciones</h2>
			<?php if ( isset( $_GET['agf-actualizado'] ) ) : ?>
				<div class="notice notice-success inline"><p><?php echo esc_html( sprintf( '%1$s se actualizó correctamente a la versión %2$s.', $this->c['nombre'], $this->c['version'] ) ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['agf-buscado'] ) ) : ?>
				<div class="notice notice-success inline"><p>Se buscaron actualizaciones en GitHub.</p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['settings-updated'] ) ) : ?>
				<div class="notice notice-success inline"><p>Ajustes de actualización guardados.</p></div>
			<?php endif; ?>
			<?php // phpcs:enable ?>

			<div class="agf-estado <?php echo $hay ? 'is-available' : ''; ?>">
				<p>
					<?php
					echo esc_html( 'Versión instalada: ' . $this->c['version'] );
					if ( is_array( $info ) && ! empty( $info['version'] ) ) {
						echo esc_html( ' · Última publicada: ' . $info['version'] );
					}
					if ( is_array( $info ) && ! empty( $info['error'] ) ) {
						echo '<br><strong>Error al consultar GitHub:</strong> ' . esc_html( $info['error'] );
					}
					if ( is_array( $info ) && ! empty( $info['checked'] ) ) {
						echo '<br><span class="description">' . esc_html( 'Última comprobación: hace ' . human_time_diff( (int) $info['checked'] ) . '.' ) . '</span>';
					}
					?>
				</p>
				<?php if ( $hay && ! empty( $info['changelog'] ) && preg_match( '/^=\s*' . preg_quote( $info['version'], '/' ) . '\s*=\s*\n(.*?)(?=^=\s|\z)/ms', str_replace( "\r", '', $info['changelog'] ), $m ) ) : ?>
					<ul class="agf-novedades">
						<?php
						foreach ( array_filter( array_map( 'trim', explode( "\n", $m[1] ) ) ) as $linea ) {
							echo '<li>' . esc_html( ltrim( $linea, '*- ' ) ) . '</li>';
						}
						?>
					</ul>
				<?php endif; ?>
				<p>
					<?php if ( $hay && current_user_can( 'update_plugins' ) ) : ?>
						<a class="button button-primary" id="agf-actualizar"
							href="<?php echo esc_url( wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $this->basename ) ), 'upgrade-plugin_' . $this->basename ) ); ?>"
							data-plugin="<?php echo esc_attr( $this->basename ); ?>"
							data-slug="<?php echo esc_attr( $this->ruta_repo() ); ?>"
							data-nonce="<?php echo esc_attr( wp_create_nonce( 'updates' ) ); ?>"
							data-listo="<?php echo esc_url( $this->url_panel( 'actualizaciones', array( 'agf-actualizado' => $info['version'] ) ) ); ?>">
							<?php echo esc_html( 'Actualizar a la versión ' . $info['version'] ); ?>
						</a>
					<?php endif; ?>
					<a class="button" id="agf-buscar" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . $this->id( 'buscar' ) ), $this->id( 'buscar' ) ) ); ?>">Buscar actualizaciones ahora</a>
				</p>
				<div id="agf-progreso" class="agf-progreso" hidden>
					<span class="spinner is-active"></span>
					<span class="agf-progreso__texto"><?php echo esc_html( 'Actualizando ' . $this->c['nombre'] . '… no cierres esta página.' ); ?></span>
					<div class="agf-progreso__barra"><span></span></div>
				</div>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( $this->id( 'familia_grupo' ) ); ?>
				<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( $this->url_panel( 'actualizaciones' ) ); ?>" />
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Buscar actualizaciones</th>
						<td>
							<label class="agf-interruptor"><input type="hidden" name="<?php echo esc_attr( $o ); ?>[enabled]" value="0" /><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[enabled]" value="1" <?php checked( $c['enabled'], 1 ); ?> /><span></span></label>
							<p class="description">Se revisa solo al abrir el escritorio, Plugins, Actualizaciones o este panel (como máximo cada 15 minutos).</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Actualizar automáticamente</th>
						<td>
							<label class="agf-interruptor"><input type="hidden" name="<?php echo esc_attr( $o ); ?>[auto]" value="0" /><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[auto]" value="1" <?php checked( $this->auto_activa() ); ?> /><span></span></label>
							<p class="description">WordPress instalará las versiones nuevas por sí solo, en segundo plano, unas horas después de publicarse.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="agf-repo">Repositorio de GitHub</label></th>
						<td><input type="text" class="regular-text" id="agf-repo" name="<?php echo esc_attr( $o ); ?>[repo]" value="<?php echo esc_attr( $c['repo'] ); ?>" placeholder="usuario/repositorio" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="agf-rama">Rama</label></th>
						<td><input type="text" class="small-text" id="agf-rama" name="<?php echo esc_attr( $o ); ?>[branch]" value="<?php echo esc_attr( $c['branch'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="agf-token">Token de GitHub (opcional)</label></th>
						<td>
							<input type="password" class="regular-text" id="agf-token" name="<?php echo esc_attr( $o ); ?>[token]" value="" autocomplete="new-password" placeholder="<?php echo $c['token'] ? esc_attr( '•••••••• (guardado; déjalo vacío para conservarlo)' ) : 'github_pat_…'; ?>" />
							<?php if ( $c['token'] ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[token_delete]" value="1" /> Borrar token</label>
							<?php endif; ?>
							<p class="description">Solo hace falta si el repositorio es privado. Usa un token con permiso de solo lectura de «Contents» para ese repositorio.</p>
						</td>
					</tr>
				</table>
				<?php submit_button( 'Guardar ajustes de actualización', 'secondary' ); ?>
			</form>
			<p class="description">Instalación manual: descarga <code><?php echo esc_html( 'dist/' . $this->c['zip'] . '-{versión}.zip' ); ?></code> del repositorio y súbelo en Plugins › Añadir nuevo › Subir plugin (elige «Reemplazar el actual con el subido»). Tus ajustes se conservan.</p>
		</div>
		<?php
	}
}

endif;
