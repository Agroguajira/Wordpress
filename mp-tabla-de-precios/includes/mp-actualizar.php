<?php
/**
 * Actualizar los plugins MP desde WordPress (Plugins › Actualizar plugins MP).
 * Es el mismo archivo en todos los plugins mp-: cada uno se anota con mp_actualizable() y sale con su propia caja.
 * Solo acepta el zip de ese plugin, con una versión más nueva. Guarda copia y vuelve atrás si algo falla.
 */
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'mp_actualizable' ) ) {

	/**
	 * $c: carpeta (mp-tabla-de-precios), archivo (ruta completa del archivo principal), nombre (como empieza "Plugin Name"),
	 *     version (la instalada), constante (MPTP_VERSION), dominio (Text Domain), archivos (los que tiene que traer el zip).
	 */
	function mp_actualizable( array $c ) {
		$GLOBALS['mp_actualizables'][ $c['carpeta'] ] = $c;
	}

	function mp_act_puede() {
		return current_user_can( 'update_plugins' ) && current_user_can( 'install_plugins' );
	}

	function mp_act_no( $t ) {
		wp_send_json( [ 'ok' => false, 'tx' => $t ] );
	}

	function mp_act_plugin() {
		$k = isset( $_POST['plugin'] ) ? sanitize_key( wp_unslash( $_POST['plugin'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$L = isset( $GLOBALS['mp_actualizables'] ) ? $GLOBALS['mp_actualizables'] : [];
		if ( ! isset( $L[ $k ] ) ) {
			mp_act_no( 'Ese plugin no se puede actualizar desde aquí.' );
		}
		return $L[ $k ];
	}

	function mp_act_llave( $c ) {
		return 'mp_act_' . md5( $c['carpeta'] ) . '_' . get_current_user_id();
	}

	function mp_act_guardado( $c ) {
		$g = get_transient( mp_act_llave( $c ) );
		return ( is_array( $g ) && ! empty( $g['f'] ) && is_file( $g['f'] ) ) ? $g : null;
	}

	function mp_act_suelta( $c ) {
		$g = mp_act_guardado( $c );
		if ( $g ) {
			wp_delete_file( $g['f'] );
		}
		delete_transient( mp_act_llave( $c ) );
	}

	/* Mira el zip por dentro sin instalar nada: devuelve la versión y sus novedades, o el motivo del rechazo. */
	function mp_act_revisa( $c, $f ) {
		$no = [ 'error' => 'Este archivo no es una actualización de ' . $c['nombre'] . '. Sube el zip que se llama ' . $c['carpeta'] . '-versión.zip.' ];
		if ( ! class_exists( 'ZipArchive' ) ) {
			return [ 'error' => 'A tu hosting le falta la extensión Zip de PHP. Sube esta actualización por Plugins › Añadir plugin › Subir plugin.' ];
		}
		$z = new ZipArchive();
		if ( true !== $z->open( $f ) ) {
			return $no;
		}
		$pre   = $c['carpeta'] . '/';
		$n     = $z->numFiles;
		$total = 0;
		$hay   = [];
		$mal   = $n < 2 || $n > 400;
		for ( $i = 0; $i < $n && ! $mal; $i++ ) {
			$s      = $z->statIndex( $i );
			$a      = (string) ( isset( $s['name'] ) ? $s['name'] : '' );
			$total += (int) ( isset( $s['size'] ) ? $s['size'] : 0 );
			if ( 0 !== strpos( $a, $pre ) || false !== strpos( $a, '..' ) || false !== strpos( $a, '\\' ) || false !== strpos( $a, "\0" ) || $total > 31457280 ) {
				$mal = true;
			} elseif ( '/' !== substr( $a, -1 ) && ! preg_match( '/\.(php|js|css|png|jpg|jpeg|gif|webp|svg|txt|json|md|pot|po|mo|woff2?|ttf)$/i', $a ) ) {
				$mal = true;
			}
			$hay[ $a ] = 1;
		}
		$principal = basename( $c['archivo'] );
		foreach ( array_merge( [ $principal ], (array) $c['archivos'] ) as $x ) {
			if ( ! isset( $hay[ $pre . $x ] ) ) {
				$mal = true;
			}
		}
		$php = $mal ? '' : (string) $z->getFromName( $pre . $principal );
		$txt = ( $mal || ! isset( $hay[ $pre . 'readme.txt' ] ) ) ? '' : (string) $z->getFromName( $pre . 'readme.txt' );
		$z->close();

		$cab = function ( $k ) use ( $php ) {
			return preg_match( '/^[ \t\/*]*' . preg_quote( $k, '/' ) . ':\s*(.+)$/mi', $php, $m ) ? trim( $m[1] ) : '';
		};
		$v = $cab( 'Version' );
		if ( $mal || 0 !== stripos( $cab( 'Plugin Name' ), $c['nombre'] ) || $cab( 'Text Domain' ) !== $c['dominio'] || ! preg_match( '/^\d+\.\d+\.\d+$/', $v )
			|| ! preg_match( "/define\(\s*'" . preg_quote( $c['constante'], '/' ) . "'\s*,\s*'" . preg_quote( $v, '/' ) . "'\s*\)/", $php ) ) {
			return $no;
		}
		if ( version_compare( $v, $c['version'], '<' ) ) {
			return [ 'error' => 'Ese archivo es la versión ' . $v . ', más vieja que la tuya (' . $c['version'] . '). No se instaló.' ];
		}
		if ( $v === $c['version'] ) {
			return [ 'error' => 'Ya tienes la versión ' . $v . '. No hay nada que actualizar.' ];
		}
		$rp = $cab( 'Requires PHP' );
		$rw = $cab( 'Requires at least' );
		if ( '' !== $rp && version_compare( PHP_VERSION, $rp, '<' ) ) {
			return [ 'error' => 'La versión ' . $v . ' necesita PHP ' . $rp . ' y tu hosting tiene ' . PHP_VERSION . '.' ];
		}
		if ( '' !== $rw && version_compare( get_bloginfo( 'version' ), $rw, '<' ) ) {
			return [ 'error' => 'La versión ' . $v . ' necesita WordPress ' . $rw . ' o más nuevo.' ];
		}
		$txt   = str_replace( "\r", '', $txt );
		$notas = [];
		if ( preg_match( '/^= ' . preg_quote( $v, '/' ) . ' =\s*\n(.*?)(?=^= |^== |\z)/ms', $txt, $m ) ) {
			$notas = array_values( array_filter( array_map( function ( $l ) { return trim( ltrim( trim( $l ), '*-' ) ); }, explode( "\n", $m[1] ) ) ) );
		}
		return [ 'ver' => $v, 'notas' => array_map( 'sanitize_text_field', array_slice( $notas, 0, 12 ) ) ];
	}

	/* Paso 1: recibir y revisar. */
	add_action( 'wp_ajax_mp_act_subir', function () {
		check_ajax_referer( 'mp_act' );
		if ( ! mp_act_puede() ) {
			mp_act_no( 'Tu usuario no tiene permiso para actualizar plugins.' );
		}
		$c = mp_act_plugin();
		mp_act_suelta( $c );
		$f = isset( $_FILES['zip'] ) ? $_FILES['zip'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $f || ! empty( $f['error'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) {
			mp_act_no( ( $f && in_array( (int) $f['error'], [ 1, 2 ], true ) ) ? 'El archivo pesa más de lo que permite tu hosting.' : 'El archivo no llegó completo. Inténtalo otra vez.' );
		}
		if ( $f['size'] > 20971520 ) {
			mp_act_no( 'Este archivo no es una actualización de ' . $c['nombre'] . ': pesa demasiado.' );
		}
		$r = mp_act_revisa( $c, $f['tmp_name'] );
		if ( isset( $r['error'] ) ) {
			mp_act_no( $r['error'] );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$d = wp_tempnam( $c['carpeta'] . '.zip' );
		if ( ! $d || ! move_uploaded_file( $f['tmp_name'], $d ) ) {
			mp_act_no( 'No se pudo guardar el archivo en tu hosting. Revisa el espacio disponible.' );
		}
		set_transient( mp_act_llave( $c ), [ 'f' => $d, 'h' => hash_file( 'sha256', $d ) ], 30 * MINUTE_IN_SECONDS );
		wp_send_json( [ 'ok' => true, 'ver' => $r['ver'], 'tienes' => $c['version'], 'notas' => $r['notas'] ] );
	} );

	add_action( 'wp_ajax_mp_act_soltar', function () {
		check_ajax_referer( 'mp_act' );
		if ( mp_act_puede() ) {
			mp_act_suelta( mp_act_plugin() );
		}
		wp_send_json( [ 'ok' => true ] );
	} );

	/* Paso 2: instalar, con copia de la versión actual por si algo falla. */
	add_action( 'wp_ajax_mp_act_instalar', function () {
		check_ajax_referer( 'mp_act' );
		if ( ! mp_act_puede() ) {
			mp_act_no( 'Tu usuario no tiene permiso para actualizar plugins.' );
		}
		$c = mp_act_plugin();
		$g = mp_act_guardado( $c );
		if ( ! $g || ! hash_equals( (string) $g['h'], (string) hash_file( 'sha256', $g['f'] ) ) ) {
			mp_act_no( 'Pasó mucho tiempo. Sube otra vez el archivo.' );
		}
		$r = mp_act_revisa( $c, $g['f'] );
		if ( isset( $r['error'] ) ) {
			mp_act_suelta( $c );
			mp_act_no( $r['error'] );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		$mia  = untrailingslashit( plugin_dir_path( $c['archivo'] ) );
		$prin = basename( $c['archivo'] );
		$otra = 'WordPress no puede escribir en la carpeta de plugins de tu hosting. Sube esta actualización por Plugins › Añadir plugin › Subir plugin.';
		if ( basename( $mia ) !== $c['carpeta'] ) {
			mp_act_suelta( $c );
			mp_act_no( 'La carpeta del plugin tiene otro nombre (' . basename( $mia ) . '). Sube esta actualización por Plugins › Añadir plugin › Subir plugin.' );
		}
		if ( 'direct' !== get_filesystem_method( [], WP_PLUGIN_DIR ) || ! WP_Filesystem() ) {
			mp_act_suelta( $c );
			mp_act_no( $otra );
		}
		global $wp_filesystem;
		ignore_user_abort( true );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 180 ); // phpcs:ignore
		}
		// Copia fuera de /upgrade: WordPress vacía esa carpeta al instalar.
		$cop = WP_CONTENT_DIR . '/' . $c['carpeta'] . '-copia-' . strtolower( wp_generate_password( 10, false ) );
		if ( ! $wp_filesystem->mkdir( $cop ) || is_wp_error( copy_dir( $mia, $cop ) ) || ! is_file( $cop . '/' . $prin ) ) {
			$wp_filesystem->delete( $cop, true );
			mp_act_suelta( $c );
			mp_act_no( 'No se pudo hacer la copia de seguridad, así que no se cambió nada. Revisa el espacio de tu hosting.' );
		}
		$up = new Plugin_Upgrader( new WP_Ajax_Upgrader_Skin() );
		$ok = $up->install( $g['f'], [ 'overwrite_package' => true, 'clear_update_cache' => true ] );
		mp_act_suelta( $c );
		if ( function_exists( 'wp_opcache_invalidate_directory' ) ) {
			wp_opcache_invalidate_directory( $mia );
		}
		$bien = ( true === $ok ) && is_file( $mia . '/' . $prin )
			&& preg_match( "/define\(\s*'" . preg_quote( $c['constante'], '/' ) . "'\s*,\s*'" . preg_quote( $r['ver'], '/' ) . "'\s*\)/", (string) file_get_contents( $mia . '/' . $prin ) );
		// El sitio tiene que seguir abriendo con la versión nueva. Si el hosting no deja hacer esta prueba, vale la instalación.
		if ( $bien ) {
			$p = wp_remote_get( add_query_arg( 'mp_prueba', time(), home_url( '/' ) ), [ 'timeout' => 20, 'sslverify' => false ] );
			if ( ! is_wp_error( $p ) && wp_remote_retrieve_response_code( $p ) >= 500 ) {
				$bien = false;
			}
		}
		if ( ! $bien ) {
			if ( ! is_file( $cop . '/' . $prin ) ) {
				mp_act_no( 'La actualización falló y no quedó copia para volver atrás. Sube el zip por Plugins › Añadir plugin › Subir plugin. Tus ajustes están guardados.' );
			}
			$wp_filesystem->delete( $mia, true );
			$wp_filesystem->mkdir( $mia );
			$vuelve = copy_dir( $cop, $mia );
			if ( function_exists( 'wp_opcache_invalidate_directory' ) ) {
				wp_opcache_invalidate_directory( $mia );
			}
			if ( is_wp_error( $vuelve ) ) {
				mp_act_no( 'La actualización falló y no se pudo volver a la versión anterior. Sube el zip por Plugins › Añadir plugin › Subir plugin. Tus ajustes están guardados.' );
			}
			$wp_filesystem->delete( $cop, true );
			mp_act_no( 'La actualización falló y ' . $c['nombre'] . ' volvió a la versión ' . $c['version'] . '. No perdiste nada.' );
		}
		$wp_filesystem->delete( $cop, true );
		wp_send_json( [ 'ok' => true, 'ver' => $r['ver'], 'url' => admin_url( 'plugins.php?page=mp-actualizar&hecho=' . rawurlencode( $c['carpeta'] ) ) ] );
	} );

	/* La página: Plugins › Actualizar plugins MP, con una caja por cada plugin mp- instalado. */
	add_action( 'admin_menu', function () {
		add_plugins_page( 'Actualizar plugins MP', 'Actualizar plugins MP', 'update_plugins', 'mp-actualizar', 'mp_act_pagina' );
	} );

	/* Enlace "Actualizar" junto a cada plugin mp- en la lista de plugins. */
	add_action( 'admin_init', function () {
		foreach ( isset( $GLOBALS['mp_actualizables'] ) ? $GLOBALS['mp_actualizables'] : [] as $c ) {
			add_filter( 'plugin_action_links_' . plugin_basename( $c['archivo'] ), function ( $l ) use ( $c ) {
				array_unshift( $l, '<a href="' . esc_url( admin_url( 'plugins.php?page=mp-actualizar#' . $c['carpeta'] ) ) . '">Actualizar</a>' );
				return $l;
			} );
		}
	} );

	function mp_act_pagina() {
		$L = isset( $GLOBALS['mp_actualizables'] ) ? $GLOBALS['mp_actualizables'] : [];
		ksort( $L );
		$hecho = isset( $_GET['hecho'] ) ? sanitize_key( wp_unslash( $_GET['hecho'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="wrap mpa">
		<h1>Actualizar plugins MP</h1>
		<p class="mpa-in">Sube aquí el zip de la versión nueva de cada plugin. Solo acepta el de ese plugin y con una versión más nueva. Antes de instalar guarda una copia, y si algo falla vuelve solo a la versión que tenías. Tus ajustes y tus páginas no se tocan.</p>
		<?php if ( ! mp_act_puede() ) : ?>
			<div class="notice notice-warning"><p>Tu usuario no tiene permiso para actualizar plugins en este sitio.</p></div>
		<?php else : foreach ( $L as $c ) : $k = $c['carpeta']; ?>
			<section class="mpa-c" id="<?php echo esc_attr( $k ); ?>" data-plugin="<?php echo esc_attr( $k ); ?>">
				<div class="mpa-t"><h2><?php echo esc_html( $c['nombre'] ); ?></h2><span>Versión <?php echo esc_html( $c['version'] ); ?></span></div>
				<?php if ( $hecho === $k ) : ?><p class="mpa-msa ok" role="status">✓ Quedó instalada la versión <?php echo esc_html( $c['version'] ); ?>.</p><?php endif; ?>
				<label class="mpa-sue"><input type="file" accept=".zip,application/zip"><span class="dashicons dashicons-upload" aria-hidden="true"></span><b>Escoge el archivo o suéltalo aquí</b><small><?php echo esc_html( $k ); ?>-<i>versión</i>.zip</small></label>
				<div class="mpa-nue" hidden><div class="mpa-vv"><span><small>Tienes</small><b class="va"></b></span><i aria-hidden="true">→</i><span class="n"><small>Nueva</small><b class="vn"></b></span></div><ul></ul><p><button type="button" class="button button-primary mpa-ins">Actualizar ahora</button> <button type="button" class="button mpa-can">Cancelar</button></p></div>
				<p class="mpa-msa" role="status" hidden></p>
			</section>
		<?php endforeach; endif; ?>
		</div>
		<style>
		.mpa{max-width:760px}.mpa-in{font-size:14px;color:#3c434a;max-width:680px}.mpa-c{background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:18px 20px;margin:16px 0}
		.mpa-t{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin-bottom:12px}.mpa-t h2{margin:0;font-size:17px}.mpa-t span{color:#50575e}
		.mpa-sue{display:grid;justify-items:center;gap:3px;text-align:center;border:2px dashed #9cc3ea;border-radius:12px;background:#f5f9fe;padding:18px;cursor:pointer;position:relative}
		.mpa-sue input{position:absolute;opacity:0;width:1px;height:1px}.mpa-sue .dashicons{color:#2271b1;font-size:30px;width:30px;height:30px}.mpa-sue b{font-size:14.5px}.mpa-sue small{color:#50575e}.mpa-sue i{font-style:normal}
		.mpa-sue:hover,.mpa-sue.en{border-color:#2271b1;background:#eaf3fd}.mpa-sue:focus-within{outline:2px solid #2271b1;outline-offset:2px}.mpa-sue.oc{opacity:.55;pointer-events:none}.mpa-sue[hidden],.mpa-nue[hidden],.mpa-msa[hidden]{display:none}
		.mpa-nue{border:1px solid #dcdcde;border-radius:12px;padding:14px 16px}.mpa-vv{display:flex;align-items:center;gap:16px}.mpa-vv small{display:block;color:#50575e}.mpa-vv b{font-size:20px}.mpa-vv i{font-style:normal;font-size:20px;color:#50575e}.mpa-vv .n b{color:#16803f}.mpa-nue ul{list-style:disc;margin:10px 0 12px 18px}
		.mpa-msa{margin:10px 0 0;padding:10px 13px;border-radius:10px;background:#eef3f9;font-weight:600}.mpa-msa.no{background:#fdecea;color:#8f221b}.mpa-msa.ok{background:#e6f5ec;color:#115c30}
		</style>
		<script>
		(function () {
			var url = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, nonce = <?php echo wp_json_encode( wp_create_nonce( 'mp_act' ) ); ?>;
			function pide(a, plugin, f) { var d = new FormData(); d.append('action', a); d.append('_ajax_nonce', nonce); d.append('plugin', plugin); if (f) d.append('zip', f); return fetch(url, { method: 'POST', body: d, credentials: 'same-origin' }).then(function (r) { return r.json(); }).catch(function () { return { ok: false, tx: 'Se perdió la conexión. Inténtalo otra vez.' }; }); }
			document.querySelectorAll('.mpa-c').forEach(function (c) {
				var k = c.dataset.plugin, sue = c.querySelector('.mpa-sue'), inp = sue.querySelector('input'), nue = c.querySelector('.mpa-nue'), msa = c.querySelector('.mpa-msa:not(.ok)'), ok0 = c.querySelector('.mpa-msa.ok');
				function msg(t, cl) { msa.textContent = t; msa.className = 'mpa-msa' + (cl ? ' ' + cl : ''); msa.hidden = !t; }
				function sube(f) { if (!f) return; if (ok0) ok0.remove(); if (!/\.zip$/i.test(f.name)) return msg('Ese archivo no es un zip.', 'no'); sue.classList.add('oc'); msg('Revisando el archivo…');
					pide('mp_act_subir', k, f).then(function (j) { sue.classList.remove('oc'); inp.value = ''; if (!j.ok) return msg(j.tx || 'No se pudo revisar el archivo.', 'no'); msg('');
						c.querySelector('.va').textContent = j.tienes; c.querySelector('.vn').textContent = j.ver; var ul = nue.querySelector('ul'); ul.innerHTML = ''; (j.notas || []).forEach(function (n) { var li = document.createElement('li'); li.textContent = n; ul.appendChild(li); }); sue.hidden = true; nue.hidden = false; }); }
				inp.addEventListener('change', function () { sube(inp.files[0]); });
				['dragenter', 'dragover'].forEach(function (e) { sue.addEventListener(e, function (v) { v.preventDefault(); sue.classList.add('en'); }); });
				['dragleave', 'drop'].forEach(function (e) { sue.addEventListener(e, function (v) { v.preventDefault(); sue.classList.remove('en'); }); });
				sue.addEventListener('drop', function (v) { sube(v.dataTransfer.files[0]); });
				c.querySelector('.mpa-can').addEventListener('click', function () { pide('mp_act_soltar', k); nue.hidden = true; sue.hidden = false; msg(''); });
				c.querySelector('.mpa-ins').addEventListener('click', function () { var b = this; b.disabled = true; c.querySelector('.mpa-can').disabled = true; msg('Instalando… no cierres esta página.');
					pide('mp_act_instalar', k).then(function (j) { if (j.ok) { msg('✓ Listo. Cargando la versión ' + j.ver + '…', 'ok'); location.href = j.url; return; } b.disabled = false; c.querySelector('.mpa-can').disabled = false; nue.hidden = true; sue.hidden = false; msg(j.tx || 'No se pudo instalar.', 'no'); }); });
			});
		})();
		</script>
		<?php
	}
}
